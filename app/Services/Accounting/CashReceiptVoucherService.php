<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\CashReceiptVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashReceiptVoucherService
{
    public function __construct(
        private JournalEntryService $journalEntryService,
        private VoucherTaxPostingHelper $taxPostingHelper
    ) {}

    public function create(array $data, int $userId): CashReceiptVoucher
    {
        return DB::transaction(function () use ($data, $userId) {
            if (empty($data['lines'])) {
                throw ValidationException::withMessages([
                    'lines' => 'At least one receipt allocation line is required.',
                ]);
            }

            $receivingAccount = Account::findOrFail(
                $data['receiving_account_id']
            );

            $this->validateReceivingAccount($receivingAccount);

            $lineAccountIds = collect($data['lines'])
                ->pluck('account_id')
                ->unique()
                ->values();

            $accounts = Account::whereIn('id', $lineAccountIds)
                ->get()
                ->keyBy('id');

            foreach ($data['lines'] as $line) {
                $account = $accounts->get($line['account_id']);

                if (!$account) {
                    throw ValidationException::withMessages([
                        'lines' => 'One or more allocation accounts do not exist.',
                    ]);
                }

                $this->validateAllocationAccount(
                    $account,
                    $receivingAccount->id
                );

                if (bccomp((string) $line['amount'], '0.00', 2) <= 0) {
                    throw ValidationException::withMessages([
                        'lines' => 'Every receipt allocation amount must be greater than zero.',
                    ]);
                }
            }

            $prepared = $this->taxPostingHelper->prepareSingleAmountVoucher(
                $data,
                isPayableCapable: false
            );

            $voucher = CashReceiptVoucher::create([
                'voucher_number' => $this->generateVoucherNumber(),
                'voucher_date' => $data['voucher_date'],
                'received_from' => $data['received_from'],
                'reference_number' => $data['reference_number'] ?? null,
                'receiving_account_id' => $receivingAccount->id,
                'payment_method' => $data['payment_method'],
                'narration' => $data['narration'] ?? null,
                'currency_code' => $prepared['currency_code'],
                'exchange_rate' => $prepared['exchange_rate'],
                'subtotal_amount' => $prepared['subtotal_amount'],
                'vat_amount' => $prepared['vat_amount'],
                'excise_amount' => $prepared['excise_amount'],
                'wht_amount' => $prepared['wht_amount'],
                'total_amount' => $prepared['total_amount'],
                'subtotal_etb' => $prepared['subtotal_etb'],
                'vat_etb' => $prepared['vat_etb'],
                'excise_etb' => $prepared['excise_etb'],
                'wht_etb' => $prepared['wht_etb'],
                'total_etb' => $prepared['total_etb'],
                'status' => 'draft',
                'created_by' => $userId,
            ]);

            foreach ($prepared['calculated_lines'] as $index => $line) {
                $lineModel = $voucher->lines()->create([
                    'line_number' => $index + 1,
                    'account_id' => $line['account_id'],
                    'description' => $line['description'] ?? null,
                    'cash_flow_activity' => $line['cash_flow_activity'] ?? null,
                    'amount' => $line['base_amount'],
                    'vat_amount' => $line['vat_amount'],
                    'excise_amount' => $line['excise_amount'],
                    'wht_amount' => $line['wht_amount'],
                    'net_amount' => $line['net_amount'],
                    'base_amount_etb' => $line['base_amount_etb'],
                    'vat_amount_etb' => $line['vat_amount_etb'],
                    'excise_amount_etb' => $line['excise_amount_etb'],
                    'wht_amount_etb' => $line['wht_amount_etb'],
                    'net_amount_etb' => $line['net_amount_etb'],
                ]);

                $this->taxPostingHelper->persistLineTaxes($lineModel, $line['applied_taxes']);
            }

            return $voucher->load([
                'lines.account',
                'lines.taxes',
                'receivingAccount',
                'creator',
            ]);
        });
    }

    public function post(int $voucherId, int $userId): CashReceiptVoucher
    {
        return DB::transaction(function () use ($voucherId, $userId) {
            $voucher = CashReceiptVoucher::query()
                ->lockForUpdate()
                ->findOrFail($voucherId);

            if ($voucher->status !== 'draft') {
                throw ValidationException::withMessages([
                    'voucher' => 'Only draft cash receipt vouchers can be posted.',
                ]);
            }

            if ($voucher->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'voucher' => 'This voucher already has a journal entry.',
                ]);
            }

            $voucher->load(['lines.account', 'lines.taxes', 'receivingAccount']);

            if ($voucher->lines->isEmpty()) {
                throw ValidationException::withMessages([
                    'lines' => 'At least one receipt allocation line is required.',
                ]);
            }

            $this->validateReceivingAccount($voucher->receivingAccount);

            foreach ($voucher->lines as $line) {
                $this->validateAllocationAccount(
                    $line->account,
                    $voucher->receiving_account_id
                );
            }

            $posting = $this->taxPostingHelper->buildJournalLinesForPosting(
                voucher: $voucher,
                lines: $voucher->lines,
                side: 'sale',
                settlementAccountId: $voucher->receiving_account_id,
                settlementDescription: 'Money received from ' . $voucher->received_from,
                defaultLineDescription: 'Receipt from ' . $voucher->received_from,
                isPayableCapable: false
            );

            $journalEntry = $this->journalEntryService->create([
                'entry_date' => $voucher->voucher_date->toDateString(),
                'reference' => $voucher->voucher_number,
                'reference_number' => $voucher->reference_number,
                'description' => $voucher->narration
                    ?: 'Cash receipt from ' . $voucher->received_from,
                'currency_code' => $posting['currency_code'],
                'exchange_rate' => $posting['exchange_rate'],
                'lines' => $posting['journal_lines'],
            ], $userId);

            $this->journalEntryService->post(
                $journalEntry->id,
                $userId
            );

            $voucher->update([
                'journal_entry_id' => $journalEntry->id,
                'status' => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $voucher->fresh([
                'lines.account',
                'lines.taxes',
                'receivingAccount',
                'journalEntry',
                'creator',
                'poster',
            ]);
        });
    }

    private function validateReceivingAccount(Account $account): void
    {
        if (
            !$account->is_active ||
            $account->is_group ||
            $account->type !== 'asset'
        ) {
            throw ValidationException::withMessages([
                'receiving_account_id' =>
                    'The receiving account must be an active asset ledger account.',
            ]);
        }
    }

    private function validateAllocationAccount(
        Account $account,
        int $receivingAccountId
    ): void {
        if (!$account->is_active || $account->is_group) {
            throw ValidationException::withMessages([
                'lines' =>
                    'Allocation accounts must be active ledger accounts.',
            ]);
        }

        if ($account->id === $receivingAccountId) {
            throw ValidationException::withMessages([
                'lines' =>
                    'The receiving account cannot also be an allocation account.',
            ]);
        }
    }

    private function generateVoucherNumber(): string
    {
        return 'CRV-' . now()->format('Ym') . '-' . strtoupper(uniqid());
    }
}
