<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\JournalEntry;
use App\Models\Accounting\PettyCashPaymentVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PettyCashPaymentVoucherService
{
    public function __construct(
        private readonly JournalEntryService $journalEntryService,
        private readonly VoucherTaxPostingHelper $taxPostingHelper
    ) {}

    public function create(array $data, int $userId): PettyCashPaymentVoucher
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->validateAccounts(
                $data['petty_cash_account_id'],
                $data['lines']
            );

            if (empty($data['lines'])) {
                throw ValidationException::withMessages([
                    'lines' => 'At least one expense line is required.',
                ]);
            }

            $prepared = $this->taxPostingHelper->prepareSingleAmountVoucher(
                $data,
                isPayableCapable: false
            );

            $voucher = PettyCashPaymentVoucher::create([
                'voucher_number' => $this->generateVoucherNumber(),
                'voucher_date' => $data['voucher_date'],
                'payee_name' => $data['payee_name'],
                'reference_number' => $data['reference_number'] ?? null,
                'petty_cash_account_id' => $data['petty_cash_account_id'],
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
                'pettyCashAccount',
            ]);
        });
    }

    public function post(
        int $voucherId,
        int $userId
    ): PettyCashPaymentVoucher {
        return DB::transaction(function () use ($voucherId, $userId) {
            $voucher = PettyCashPaymentVoucher::query()
                ->lockForUpdate()
                ->findOrFail($voucherId);

            if ($voucher->status !== 'draft') {
                throw ValidationException::withMessages([
                    'voucher' => 'Only draft petty cash vouchers can be posted.',
                ]);
            }

            if ($voucher->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'voucher' => 'This voucher already has a journal entry.',
                ]);
            }

            $voucher->load([
                'lines.account',
                'lines.taxes',
                'pettyCashAccount',
            ]);

            if ($voucher->lines->isEmpty()) {
                throw ValidationException::withMessages([
                    'lines' => 'The voucher must contain at least one expense line.',
                ]);
            }

            $this->validateAccounts(
                $voucher->petty_cash_account_id,
                $voucher->lines->map(fn ($line) => [
                    'account_id' => $line->account_id,
                    'amount' => $line->amount,
                ])->all()
            );

            $posting = $this->taxPostingHelper->buildJournalLinesForPosting(
                voucher: $voucher,
                lines: $voucher->lines,
                side: 'purchase',
                settlementAccountId: $voucher->petty_cash_account_id,
                settlementDescription: 'Petty cash payment to ' . $voucher->payee_name,
                defaultLineDescription: 'Petty cash disbursement',
                isPayableCapable: false,
                defaultOperatingCashFlow: true
            );

            $journalEntry = $this->journalEntryService->create([
                'entry_date' => $voucher->voucher_date->toDateString(),
                'reference' => $voucher->voucher_number,
                'reference_number' => $voucher->reference_number,
                'description' => $voucher->narration
                    ?: 'Petty cash payment to ' . $voucher->payee_name,
                'currency_code' => $posting['currency_code'],
                'exchange_rate' => $posting['exchange_rate'],
                'lines' => $posting['journal_lines'],
            ], $userId);

            $journalEntry = $this->journalEntryService->post(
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
                'pettyCashAccount',
                'journalEntry',
                'creator',
                'poster',
            ]);
        });
    }

    private function validateAccounts(
        int $pettyCashAccountId,
        array $lines
    ): void {
        $pettyCashAccount = Account::query()
            ->lockForUpdate()
            ->find($pettyCashAccountId);

        if (
            !$pettyCashAccount ||
            !$pettyCashAccount->is_active ||
            $pettyCashAccount->is_group ||
            $pettyCashAccount->type !== 'asset'
        ) {
            throw ValidationException::withMessages([
                'petty_cash_account_id' =>
                    'The petty cash fund must be an active Asset ledger account.',
            ]);
        }

        foreach ($lines as $index => $line) {
            $account = Account::query()
                ->lockForUpdate()
                ->find($line['account_id']);

            if (
                !$account ||
                !$account->is_active ||
                $account->is_group ||
                $account->type !== 'expense'
            ) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'Every allocation must use an active Expense ledger account.',
                ]);
            }

            if ($account->id === $pettyCashAccount->id) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'The petty cash fund cannot also be an expense account.',
                ]);
            }
        }
    }

    private function generateVoucherNumber(): string
    {
        return 'PCPV-' . now()->format('Ym') . '-'
            . strtoupper(uniqid());
    }
}