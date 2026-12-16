<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\CashSalesInvoice;
use App\Models\Accounting\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashSalesInvoiceService
{
    public function __construct(
        private JournalEntryService $journalEntryService,
        private VoucherTaxPostingHelper $taxPostingHelper
    ) {}

    public function create(array $data, int $userId): CashSalesInvoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->validateAccounts($data);

            if (empty($data['lines'])) {
                throw ValidationException::withMessages([
                    'lines' => 'At least one sales line is required.',
                ]);
            }

            $prepared = $this->taxPostingHelper->prepareSingleAmountVoucher(
                $data,
                isPayableCapable: false
            );

            $invoice = CashSalesInvoice::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'invoice_date' => $data['invoice_date'],
                'customer_name' => $data['customer_name'],
                'reference_number' => $data['reference_number'] ?? null,
                'receiving_account_id' => $data['receiving_account_id'],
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
                $lineModel = $invoice->lines()->create([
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

            return $invoice->load([
                'lines.account',
                'lines.taxes',
                'receivingAccount',
            ]);
        });
    }

    public function post(
        int $invoiceId,
        int $userId
    ): CashSalesInvoice {
        return DB::transaction(function () use ($invoiceId, $userId) {
            $invoice = CashSalesInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoiceId);

            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages([
                    'invoice' => 'Only draft invoices can be posted.',
                ]);
            }

            if ($invoice->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice already has a Journal Entry.',
                ]);
            }

            $invoice->load([
                'lines.account',
                'lines.taxes',
                'receivingAccount',
            ]);

            if ($invoice->lines->isEmpty()) {
                throw ValidationException::withMessages([
                    'lines' => 'The invoice must contain at least one sales line.',
                ]);
            }

            $data = [
                'receiving_account_id' => $invoice->receiving_account_id,
                'lines' => $invoice->lines->map(fn ($line) => [
                    'account_id' => $line->account_id,
                    'amount' => $line->amount,
                ])->all(),
            ];

            $this->validateAccounts($data);

            $posting = $this->taxPostingHelper->buildJournalLinesForPosting(
                voucher: $invoice,
                lines: $invoice->lines,
                side: 'sale',
                settlementAccountId: $invoice->receiving_account_id,
                settlementDescription: 'Cash received from sales invoice ' . $invoice->invoice_number,
                defaultLineDescription: 'Sales revenue from invoice ' . $invoice->invoice_number,
                isPayableCapable: false,
                defaultOperatingCashFlow: true
            );

            $journalEntry = $this->journalEntryService->create([
                'entry_date' => $invoice->invoice_date->format('Y-m-d'),
                'reference' => $invoice->invoice_number,
                'reference_number' => $invoice->reference_number,
                'description' => $invoice->narration
                    ?? 'Cash sale to ' . $invoice->customer_name,
                'currency_code' => $posting['currency_code'],
                'exchange_rate' => $posting['exchange_rate'],
                'lines' => $posting['journal_lines'],
            ], $userId);

            $journalEntry = $this->journalEntryService->post(
                $journalEntry->id,
                $userId
            );

            $invoice->update([
                'journal_entry_id' => $journalEntry->id,
                'status' => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $invoice->fresh([
                'lines.account',
                'lines.taxes',
                'receivingAccount',
                'journalEntry',
                'creator',
                'poster',
            ]);
        });
    }

    private function validateAccounts(array $data): void
    {
        $receivingAccount = Account::query()
            ->lockForUpdate()
            ->find($data['receiving_account_id']);

        if (
            !$receivingAccount ||
            !$receivingAccount->is_active ||
            $receivingAccount->is_group ||
            $receivingAccount->type !== 'asset'
        ) {
            throw ValidationException::withMessages([
                'receiving_account_id' =>
                    'The receiving account must be an active asset ledger account.',
            ]);
        }

        foreach ($data['lines'] as $index => $line) {
            $account = Account::query()
                ->lockForUpdate()
                ->find($line['account_id']);

            if (
                !$account ||
                !$account->is_active ||
                $account->is_group ||
                $account->type !== 'revenue'
            ) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'Each sales line must use an active revenue ledger account.',
                ]);
            }

            if ($account->id === $receivingAccount->id) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'The receiving account cannot also be a revenue account.',
                ]);
            }
        }
    }

    private function generateInvoiceNumber(): string
    {
        return 'CSI-'.now()->format('Ym').'-'.strtoupper(uniqid());
    }
}
