<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\PaymentVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentVoucherService
{
    public function __construct(
        protected JournalEntryService $journalEntryService,
        protected VoucherTaxPostingHelper $taxPostingHelper
    ) {}

    /**
     * Create a draft payment voucher.
     */
    public function create(array $data, int $userId): PaymentVoucher
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->validateAccounts($data);
            $prepared = $this->taxPostingHelper->prepareSingleAmountVoucher(
                $data,
                isPayableCapable: true
            );

            $voucher = PaymentVoucher::create([
                'voucher_number' => $this->generateVoucherNumber(),
                'voucher_date' => $data['voucher_date'],
                'payee_name' => $data['payee_name'],
                'reference_number' => $data['reference_number'] ?? null,
                'bank_account_id' => $data['bank_account_id'],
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
                'bankAccount',
                'creator',
            ]);
        });
    }

    /**
     * Post a payment voucher and automatically generate its journal entry.
     */
    public function post(int $voucherId, int $userId): PaymentVoucher
    {
        return DB::transaction(function () use ($voucherId, $userId) {
            $voucher = PaymentVoucher::query()
                ->lockForUpdate()
                ->findOrFail($voucherId);

            if ($voucher->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft payment vouchers can be posted.',
                ]);
            }

            if ($voucher->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'journal_entry_id' => 'This voucher already has a journal entry.',
                ]);
            }

            $voucher->load(['lines.account', 'lines.taxes', 'bankAccount']);

            $this->validateAccounts([
                'bank_account_id' => $voucher->bank_account_id,
                'lines' => $voucher->lines->map(fn ($line) => [
                    'account_id' => $line->account_id,
                    'amount' => $line->amount,
                ])->all(),
            ]);

            if ($voucher->lines->isEmpty()) {
                throw ValidationException::withMessages([
                    'lines' => 'A payment voucher must contain at least one payment line.',
                ]);
            }

            $posting = $this->taxPostingHelper->buildJournalLinesForPosting(
                voucher: $voucher,
                lines: $voucher->lines,
                side: 'purchase',
                settlementAccountId: $voucher->bank_account_id,
                settlementDescription: 'Payment to ' . $voucher->payee_name,
                defaultLineDescription: 'Payment to ' . $voucher->payee_name,
                isPayableCapable: true
            );

            // Create the journal entry automatically in ETB.
            $journalEntry = $this->journalEntryService->create([
                'entry_date' => $voucher->voucher_date->toDateString(),
                'reference' => $voucher->voucher_number,
                'reference_number' => $voucher->reference_number,
                'description' => $voucher->narration
                    ?? 'Payment to ' . $voucher->payee_name,
                'currency_code' => $posting['currency_code'],
                'exchange_rate' => $posting['exchange_rate'],
                'lines' => $posting['journal_lines'],
            ], $userId);

            // Post the generated journal entry.
            $journalEntry = $this->journalEntryService->post(
                $journalEntry->id,
                $userId
            );

            // Link the posted journal entry to the voucher.
            $voucher->update([
                'journal_entry_id' => $journalEntry->id,
                'status' => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $voucher->fresh([
                'lines.account',
                'lines.taxes',
                'bankAccount',
                'journalEntry',
                'creator',
                'poster',
            ]);
        });
    }

    /**
     * Validate bank and allocation accounts.
     */
    private function validateAccounts(array $data): void
    {
        $bankAccount = Account::query()
            ->lockForUpdate()
            ->find($data['bank_account_id']);

        if (
            !$bankAccount ||
            !$bankAccount->is_active ||
            $bankAccount->is_group ||
            $bankAccount->type !== 'asset'
        ) {
            throw ValidationException::withMessages([
                'bank_account_id' => 'Select an active bank ledger account.',
            ]);
        }

        foreach ($data['lines'] as $index => $line) {
            $account = Account::query()
                ->lockForUpdate()
                ->find($line['account_id']);

            if (
                !$account ||
                !$account->is_active ||
                $account->is_group
            ) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'Each payment line must use an active ledger account.',
                ]);
            }

            if ($account->id === $bankAccount->id) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'The bank account cannot also be a payment allocation account.',
                ]);
            }
        }
    }

    /**
     * Temporary voucher number generator.
     */
    private function generateVoucherNumber(): string
    {
        return 'PV-' . now()->format('Ym') . '-' . strtoupper(uniqid());
    }
}