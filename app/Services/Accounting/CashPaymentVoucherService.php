<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\CashPaymentVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashPaymentVoucherService
{
    public function __construct(
        protected JournalEntryService $journalEntryService,
        protected VoucherTaxPostingHelper $taxPostingHelper
    ) {}

    /**
     * Create a new draft Cash Payment Voucher.
     */
    public function create(array $data, int $userId): CashPaymentVoucher
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->validateAccounts(
                $data['cash_account_id'],
                $data['lines']
            );

            $prepared = $this->taxPostingHelper->prepareSingleAmountVoucher(
                $data,
                isPayableCapable: true
            );

            $voucher = CashPaymentVoucher::create([
                'voucher_number' => $this->generateVoucherNumber(),
                'voucher_date' => $data['voucher_date'],
                'payee_name' => $data['payee_name'],
                'reference_number' => $data['reference_number'] ?? null,
                'cash_account_id' => $data['cash_account_id'],
                'payment_method' => $data['payment_method'],
                'payment_type' => $prepared['payment_type'],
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
                'cashAccount',
                'creator',
            ]);
        });
    }

    /**
     * Post the voucher and generate its Journal Entry.
     */
    public function post(
        int $voucherId,
        int $userId
    ): CashPaymentVoucher {
        return DB::transaction(function () use ($voucherId, $userId) {
            $voucher = CashPaymentVoucher::query()
                ->lockForUpdate()
                ->findOrFail($voucherId);

            if ($voucher->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft Cash Payment Vouchers can be posted.',
                ]);
            }

            if ($voucher->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'This voucher already has a Journal Entry.',
                ]);
            }

            $voucher->load([
                'lines.account',
                'lines.taxes',
                'cashAccount',
            ]);

            if ($voucher->lines->isEmpty()) {
                throw ValidationException::withMessages([
                    'lines' => 'A Cash Payment Voucher must contain at least one allocation line.',
                ]);
            }

            $this->validateAccounts(
                $voucher->cash_account_id,
                $voucher->lines->toArray()
            );

            $posting = $this->taxPostingHelper->buildJournalLinesForPosting(
                voucher: $voucher,
                lines: $voucher->lines,
                side: 'purchase',
                settlementAccountId: $voucher->cash_account_id,
                settlementDescription: 'Cash payment to ' . $voucher->payee_name,
                defaultLineDescription: 'Cash payment to ' . $voucher->payee_name,
                isPayableCapable: true
            );

            // Generate the accounting entry in ETB.
            $journalEntry = $this->journalEntryService->create([
                'entry_date' => $voucher->voucher_date->format('Y-m-d'),
                'reference' => $voucher->voucher_number,
                'reference_number' => $voucher->reference_number,
                'description' => $voucher->narration
                    ?: 'Cash payment to ' . $voucher->payee_name,
                'currency_code' => $posting['currency_code'],
                'exchange_rate' => $posting['exchange_rate'],
                'lines' => $posting['journal_lines'],
            ], $userId);

            // Post the generated Journal Entry.
            $this->journalEntryService->post(
                $journalEntry->id,
                $userId
            );

            // Update the source voucher.
            $voucher->update([
                'journal_entry_id' => $journalEntry->id,
                'status' => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $voucher->fresh([
                'lines.account',
                'lines.taxes',
                'cashAccount',
                'journalEntry',
                'creator',
                'poster',
            ]);
        });
    }

    /**
     * Validate cash and allocation accounts.
     */
    protected function validateAccounts(
        int $cashAccountId,
        array $lines
    ): void {
        $cashAccount = Account::query()
            ->whereKey($cashAccountId)
            ->where('type', 'asset')
            ->where('is_active', true)
            ->where('is_group', false)
            ->first();

        if (! $cashAccount) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'The selected cash account must be an active Asset ledger account.',
            ]);
        }

        foreach ($lines as $index => $line) {
            $accountId = $line['account_id'];

            if ((int) $accountId === (int) $cashAccountId) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'The cash account cannot also be used as an allocation account.',
                ]);
            }

            $account = Account::query()
                ->whereKey($accountId)
                ->where('is_active', true)
                ->where('is_group', false)
                ->first();

            if (! $account) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'Each allocation must use an active ledger account.',
                ]);
            }
        }
    }

    /**
     * Generate a temporary voucher number.
     */
    protected function generateVoucherNumber(): string
    {
        return 'CPV-' . now()->format('Ym') . '-'
            . strtoupper(uniqid());
    }
}
