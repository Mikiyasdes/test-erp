<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\Tax;
use App\Models\Accounting\VoucherLineTax;
use App\Support\Accounting\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class VoucherTaxPostingHelper
{
    public function __construct(
        protected CurrencyService $currencyService,
        protected TaxCalculationService $taxCalculationService,
        protected TaxAccountResolver $taxAccountResolver
    ) {}

    /**
     * Prepare currency, exchange rate, per-line calculations, and header totals for a single-amount voucher.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *   currency_code: string,
     *   exchange_rate: string,
     *   payment_type: string,
     *   subtotal_amount: string,
     *   vat_amount: string,
     *   excise_amount: string,
     *   wht_amount: string,
     *   total_amount: string,
     *   subtotal_etb: string,
     *   vat_etb: string,
     *   excise_etb: string,
     *   wht_etb: string,
     *   total_etb: string,
     *   calculated_lines: array<int, array<string, mixed>>
     * }
     */
    public function prepareSingleAmountVoucher(
        array $data,
        bool $isPayableCapable = false
    ): array {
        $currencyInfo = $this->currencyService->resolveCurrencyAndRate(
            $data['currency_code'] ?? 'ETB',
            $data['exchange_rate'] ?? null
        );

        $exchangeRate = $currencyInfo['exchange_rate'];
        $paymentType = $isPayableCapable
            ? (string) ($data['payment_type'] ?? 'direct_expense')
            : 'direct_expense';

        $accountIds = collect($data['lines'] ?? [])->pluck('account_id')->unique();
        $accounts = Account::query()->whereIn('id', $accountIds)->get()->keyBy('id');

        $subtotalAmount = '0.00';
        $vatAmount = '0.00';
        $exciseAmount = '0.00';
        $whtAmount = '0.00';
        $totalAmount = '0.00';

        $subtotalEtb = '0.00';
        $vatEtb = '0.00';
        $exciseEtb = '0.00';
        $whtEtb = '0.00';
        $totalEtb = '0.00';

        $calculatedLines = [];

        foreach ($data['lines'] as $index => $lineInput) {
            /** @var Account|null $account */
            $account = $accounts->get($lineInput['account_id']);
            if (! $account) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" => 'Selected account does not exist.',
                ]);
            }

            if ($isPayableCapable && $paymentType === 'payable_settlement' && $account->type !== 'liability') {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" => 'Payable settlement lines must use a liability account (e.g. Accounts Payable).',
                ]);
            }

            $allowInputVatAndExcise = ! (
                $isPayableCapable
                && ($paymentType === 'payable_settlement' || $account->type === 'liability')
            );

            $calc = $this->taxCalculationService->calculateLine(
                baseAmount: $lineInput['amount'],
                exchangeRate: $exchangeRate,
                selectedTaxes: $lineInput['taxes'] ?? [],
                lineIndex: $index,
                allowInputVatAndExcise: $allowInputVatAndExcise
            );

            $subtotalAmount = Money::add($subtotalAmount, $calc['base_amount'], 2);
            $vatAmount = Money::add($vatAmount, $calc['vat_amount'], 2);
            $exciseAmount = Money::add($exciseAmount, $calc['excise_amount'], 2);
            $whtAmount = Money::add($whtAmount, $calc['wht_amount'], 2);
            $totalAmount = Money::add($totalAmount, $calc['net_amount'], 2);

            $subtotalEtb = Money::add($subtotalEtb, $calc['base_amount_etb'], 2);
            $vatEtb = Money::add($vatEtb, $calc['vat_amount_etb'], 2);
            $exciseEtb = Money::add($exciseEtb, $calc['excise_amount_etb'], 2);
            $whtEtb = Money::add($whtEtb, $calc['wht_amount_etb'], 2);
            $totalEtb = Money::add($totalEtb, $calc['net_amount_etb'], 2);

            $calculatedLines[] = array_merge($lineInput, $calc);
        }

        if (Money::comp($totalAmount, '0.00', 2) <= 0 || Money::comp($totalEtb, '0.00', 2) <= 0) {
            throw ValidationException::withMessages([
                'lines' => 'Total voucher payable/receivable amount must be greater than zero after tax deductions.',
            ]);
        }

        return [
            'currency_code' => $currencyInfo['currency_code'],
            'exchange_rate' => $exchangeRate,
            'payment_type' => $paymentType,
            'subtotal_amount' => $subtotalAmount,
            'vat_amount' => $vatAmount,
            'excise_amount' => $exciseAmount,
            'wht_amount' => $whtAmount,
            'total_amount' => $totalAmount,
            'subtotal_etb' => $subtotalEtb,
            'vat_etb' => $vatEtb,
            'excise_etb' => $exciseEtb,
            'wht_etb' => $whtEtb,
            'total_etb' => $totalEtb,
            'calculated_lines' => $calculatedLines,
        ];
    }

    /**
     * Persist calculated tax selections for a created voucher line.
     *
     * @param  array<int, array<string, mixed>>  $appliedTaxes
     */
    public function persistLineTaxes(Model $lineModel, array $appliedTaxes): void
    {
        foreach ($appliedTaxes as $taxItem) {
            $lineModel->taxes()->create([
                'tax_id' => $taxItem['tax_id'],
                'tax_code' => $taxItem['tax_code'],
                'tax_name' => $taxItem['tax_name'],
                'tax_category' => $taxItem['tax_category'],
                'calculation_type' => $taxItem['calculation_type'],
                'direction' => $taxItem['direction'],
                'rate' => $taxItem['rate'],
                'base_amount' => $taxItem['base_amount'],
                'tax_amount' => $taxItem['tax_amount'],
                'base_amount_etb' => $taxItem['base_amount_etb'],
                'tax_amount_etb' => $taxItem['tax_amount_etb'],
            ]);
        }
    }

    /**
     * Recompute line & tax amounts server-side on post(), resolve tax COA accounts,
     * snapshot posted_account_id, and build balanced ETB JournalEntry lines.
     *
     * @param  Collection<int, Model>  $lines
     * @return array{
     *   journal_lines: array<int, array<string, mixed>>,
     *   currency_code: string,
     *   exchange_rate: string
     * }
     */
public function buildJournalLinesForPosting(
    Model $voucher,
    Collection $lines,
    string $side,
    int $settlementAccountId,
    string $settlementDescription,
    string $defaultLineDescription,
    bool $isPayableCapable = false,
    bool $defaultOperatingCashFlow = false
): array {
    $settlementAccount = Account::query()
    ->lockForUpdate()
    ->find($settlementAccountId);

if (
    ! $settlementAccount ||
    ! $settlementAccount->is_active ||
    $settlementAccount->is_group ||
    $settlementAccount->type !== 'asset'
) {
    throw ValidationException::withMessages([
        'settlement_account' => 'The settlement account must be an active asset ledger account.',
    ]);
}

if (! $settlementAccount->is_cash_equivalent) {
    throw ValidationException::withMessages([
        'settlement_account' => 'The settlement account must be marked as a cash equivalent before posting.',
    ]);
}

    $settlementAccount = Account::query()
    ->lockForUpdate()
    ->find($settlementAccountId);

if (
    ! $settlementAccount ||
    ! $settlementAccount->is_active ||
    $settlementAccount->is_group ||
    $settlementAccount->type !== 'asset'
) {
    throw ValidationException::withMessages([
        'settlement_account' => 'The settlement account must be an active asset ledger account.',
    ]);
}

if (! $settlementAccount->is_cash_equivalent) {
    throw ValidationException::withMessages([
        'settlement_account' => 'The settlement account must be marked as a cash equivalent before posting.',
    ]);
}
        $currencyInfo = $this->currencyService->resolveCurrencyAndRate(
            $voucher->currency_code ?? 'ETB',
            $voucher->exchange_rate ?? '1.000000'
        );

        $exchangeRate = $currencyInfo['exchange_rate'];
        $paymentType = $isPayableCapable ? ($voucher->payment_type ?? 'direct_expense') : 'direct_expense';

        $taxesById = Tax::query()->get()->keyBy('id');

        $subtotalAmount = '0.00';
        $vatAmount = '0.00';
        $exciseAmount = '0.00';
        $whtAmount = '0.00';
        $totalAmount = '0.00';

        $subtotalEtb = '0.00';
        $vatEtb = '0.00';
        $exciseEtb = '0.00';
        $whtEtb = '0.00';
        $totalEtb = '0.00';

        $baseJournalLines = [];
        $settlementJournalLines = [];
        /** @var array<string, array{account_id: int, label: string, category: string, direction: string, amount_etb: string}> $aggregatedTaxLines */
        $aggregatedTaxLines = [];

        foreach ($lines as $index => $line) {
            if (Money::comp((string) $line->amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Every line amount must be greater than zero.',
                ]);
            }

            $allowInputVatAndExcise = ! (
                $isPayableCapable
                && ($paymentType === 'payable_settlement' || $line->account?->type === 'liability')
            );

            $line->loadMissing('taxes');

            $selectedTaxes = $line->taxes->map(fn (VoucherLineTax $t) => [
                'tax_id' => $t->tax_id,
                'tax_code' => $t->tax_code,
                'manual_amount' => $t->tax_amount,
            ])->all();

            $recalc = $this->taxCalculationService->calculateLine(
                baseAmount: (string) $line->amount,
                exchangeRate: $exchangeRate,
                selectedTaxes: $selectedTaxes,
                lineIndex: $index,
                allowInputVatAndExcise: $allowInputVatAndExcise
            );

            $line->update([
                'vat_amount' => $recalc['vat_amount'],
                'excise_amount' => $recalc['excise_amount'],
                'wht_amount' => $recalc['wht_amount'],
                'net_amount' => $recalc['net_amount'],
                'base_amount_etb' => $recalc['base_amount_etb'],
                'vat_amount_etb' => $recalc['vat_amount_etb'],
                'excise_amount_etb' => $recalc['excise_amount_etb'],
                'wht_amount_etb' => $recalc['wht_amount_etb'],
                'net_amount_etb' => $recalc['net_amount_etb'],
            ]);

            $subtotalAmount = Money::add($subtotalAmount, $recalc['base_amount'], 2);
            $vatAmount = Money::add($vatAmount, $recalc['vat_amount'], 2);
            $exciseAmount = Money::add($exciseAmount, $recalc['excise_amount'], 2);
            $whtAmount = Money::add($whtAmount, $recalc['wht_amount'], 2);
            $totalAmount = Money::add($totalAmount, $recalc['net_amount'], 2);

            $subtotalEtb = Money::add($subtotalEtb, $recalc['base_amount_etb'], 2);
            $vatEtb = Money::add($vatEtb, $recalc['vat_amount_etb'], 2);
            $exciseEtb = Money::add($exciseEtb, $recalc['excise_amount_etb'], 2);
            $whtEtb = Money::add($whtEtb, $recalc['wht_amount_etb'], 2);
            $totalEtb = Money::add($totalEtb, $recalc['net_amount_etb'], 2);

            $baseJournalLines[] = [
                'account_id' => $line->account_id,
                'description' => $line->description ?: $defaultLineDescription,
                'debit' => $side === 'purchase' ? $recalc['base_amount_etb'] : '0.00',
                'credit' => $side === 'sale' ? $recalc['base_amount_etb'] : '0.00',
            ];

            $cashFlowActivity = $line->cash_flow_activity
    ?? ($defaultOperatingCashFlow ? 'operating' : null);

$settlementJournalLines[] = [
    'account_id' => $settlementAccountId,
    'description' => $settlementDescription,
    'debit' => $side === 'sale' ? $recalc['net_amount_etb'] : '0.00',
    'credit' => $side === 'purchase' ? $recalc['net_amount_etb'] : '0.00',
    'cash_flow_activity' => $cashFlowActivity,
];

            $appliedByTaxId = collect($recalc['applied_taxes'])->keyBy('tax_id');

            foreach ($line->taxes as $lineTax) {
                $applied = $appliedByTaxId->get($lineTax->tax_id);
                if (! $applied) {
                    continue;
                }

                if (Money::comp($applied['tax_amount_etb'], '0.00', 2) === 0) {
                    $lineTax->update([
                        'tax_amount' => $applied['tax_amount'],
                        'base_amount_etb' => $applied['base_amount_etb'],
                        'tax_amount_etb' => $applied['tax_amount_etb'],
                        'posted_account_id' => null,
                    ]);
                    continue;
                }

                /** @var Tax|null $taxDef */
                $taxDef = $taxesById->get($lineTax->tax_id);
                if (! $taxDef) {
                    throw ValidationException::withMessages([
                        'taxes' => "Tax definition [{$lineTax->tax_name}] no longer exists.",
                    ]);
                }

                $taxAccount = $this->taxAccountResolver->resolveAccountForTax($taxDef, $side);

                $lineTax->update([
                    'tax_code' => $applied['tax_code'],
                    'tax_name' => $applied['tax_name'],
                    'tax_category' => $applied['tax_category'],
                    'direction' => $applied['direction'],
                    'rate' => $applied['rate'],
                    'tax_amount' => $applied['tax_amount'],
                    'base_amount_etb' => $applied['base_amount_etb'],
                    'tax_amount_etb' => $applied['tax_amount_etb'],
                    'posted_account_id' => $taxAccount->id,
                ]);

                $aggKey = $taxDef->id . ':' . $taxAccount->id . ':' . $taxDef->direction;
                if (! isset($aggregatedTaxLines[$aggKey])) {
                    $aggregatedTaxLines[$aggKey] = [
                        'tax_id' => $taxDef->id,
                        'account_id' => $taxAccount->id,
                        'label' => "{$taxDef->name} ({$taxAccount->name})",
                        'category' => $taxDef->tax_category,
                        'direction' => $taxDef->direction,
                        'amount_etb' => '0.00',
                    ];
                }

                $aggregatedTaxLines[$aggKey]['amount_etb'] = Money::add(
                    $aggregatedTaxLines[$aggKey]['amount_etb'],
                    $applied['tax_amount_etb'],
                    2
                );
            }
        }

        if (Money::comp($totalAmount, '0.00', 2) <= 0 || Money::comp($totalEtb, '0.00', 2) <= 0) {
            throw ValidationException::withMessages([
                'lines' => 'Voucher total must be greater than zero after tax deductions.',
            ]);
        }

        $voucher->update([
            'currency_code' => $currencyInfo['currency_code'],
            'exchange_rate' => $exchangeRate,
            'subtotal_amount' => $subtotalAmount,
            'vat_amount' => $vatAmount,
            'excise_amount' => $exciseAmount,
            'wht_amount' => $whtAmount,
            'total_amount' => $totalAmount,
            'subtotal_etb' => $subtotalEtb,
            'vat_etb' => $vatEtb,
            'excise_etb' => $exciseEtb,
            'wht_etb' => $whtEtb,
            'total_etb' => $totalEtb,
        ]);

        $journalLines = [];

        if ($side === 'purchase') {
            // 1. DR Base Expense / Asset / Payable lines
            foreach ($baseJournalLines as $jl) {
                $journalLines[] = $jl;
            }

            // 2. DR Input VAT / Excise; CR WHT Payable
            foreach ($aggregatedTaxLines as $taxLine) {
                $isDebit = $taxLine['direction'] === 'add';

                $journalLines[] = [
                    'account_id' => $taxLine['account_id'],
                    'tax_id' => $taxLine['tax_id'],
                    'description' => $taxLine['label'] . ' - ' . $settlementDescription,
                    'debit' => $isDebit ? $taxLine['amount_etb'] : '0.00',
                    'credit' => $isDebit ? '0.00' : $taxLine['amount_etb'],
                ];
            }

            // 3. CR Cash / Bank for each allocation's net settlement
            foreach ($settlementJournalLines as $settlementLine) {
                $journalLines[] = $settlementLine;
            }
        } else {
            // side === 'sale' (CRV, CSI)

            // 1. DR Cash / Bank for each allocation's net receipt
            foreach ($settlementJournalLines as $settlementLine) {
                $journalLines[] = $settlementLine;
            }

            // 2. DR WHT Receivable for tax deducted by the customer
            foreach ($aggregatedTaxLines as $taxLine) {
                if ($taxLine['direction'] === 'deduct') {
                    $journalLines[] = [
                        'account_id' => $taxLine['account_id'],
                        'tax_id' => $taxLine['tax_id'],
                        'description' => $taxLine['label'] . ' - ' . $settlementDescription,
                        'debit' => $taxLine['amount_etb'],
                        'credit' => '0.00',
                    ];
                }
            }

            // 3. CR Revenue / Allocation lines
            foreach ($baseJournalLines as $jl) {
                $journalLines[] = $jl;
            }

            // 4. CR Output VAT / Excise Tax Payable
            foreach ($aggregatedTaxLines as $taxLine) {
                if ($taxLine['direction'] === 'add') {
                    $journalLines[] = [
                        'account_id' => $taxLine['account_id'],
                        'tax_id' => $taxLine['tax_id'],
                        'description' => $taxLine['label'] . ' - ' . $settlementDescription,
                        'debit' => '0.00',
                        'credit' => $taxLine['amount_etb'],
                    ];
                }
            }
        }

        return [
            'journal_lines' => $journalLines,
            'currency_code' => $currencyInfo['currency_code'],
            'exchange_rate' => $exchangeRate,
        ];
    }

    /**
     * Build an itemized per-tax breakdown grouped strictly by actual Tax IDs.
     *
     * @param  Collection<int, Model>  $lines
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   total_tax_amount: string,
     *   total_tax_etb: string
     * }
     */
    public function summarizeTaxBreakdownFromLines(Collection $lines): array
    {
        $taxDefinitions = Tax::query()->ordered()->get()->keyBy('id');
        /** @var array<int, array<string, mixed>> $grouped */
        $grouped = [];

        foreach ($lines as $line) {
            if (! method_exists($line, 'taxes')) {
                continue;
            }

            $line->loadMissing('taxes');

            foreach ($line->taxes as $lineTax) {
                $taxId = (int) $lineTax->tax_id;
                /** @var Tax|null $taxDef */
                $taxDef = $taxDefinitions->get($taxId);

                if (! isset($grouped[$taxId])) {
                    $calcType = $taxDef?->calculation_type ?? $lineTax->calculation_type;
                    $rateVal = $taxDef?->rate ?? $lineTax->rate;
                    $rateLabel = $calcType === 'manual_amount'
                        ? 'Manual'
                        : (preg_replace('/\.?0+$/', '', (string) ($rateVal ?? '0')) ?: '0') . '%';

                    $grouped[$taxId] = [
                        'tax_id' => $taxId,
                        'tax_code' => $taxDef?->code ?? $lineTax->tax_code,
                        'tax_name' => $taxDef?->name ?? $lineTax->tax_name,
                        'tax_category' => $taxDef?->tax_category ?? $lineTax->tax_category,
                        'calculation_type' => $calcType,
                        'rate' => $rateVal,
                        'rate_label' => $rateLabel,
                        'direction' => $taxDef?->direction ?? $lineTax->direction,
                        'sort_order' => $taxDef?->sort_order ?? 999,
                        'tax_amount' => '0.00',
                        'tax_amount_etb' => '0.00',
                    ];
                }

                $grouped[$taxId]['tax_amount'] = Money::add(
                    $grouped[$taxId]['tax_amount'],
                    (string) $lineTax->tax_amount,
                    2
                );
                $grouped[$taxId]['tax_amount_etb'] = Money::add(
                    $grouped[$taxId]['tax_amount_etb'],
                    (string) $lineTax->tax_amount_etb,
                    2
                );
            }
        }

        usort(
            $grouped,
            static fn (array $a, array $b): int => [$a['sort_order'], $a['tax_id']] <=> [$b['sort_order'], $b['tax_id']]
        );

        $totalTaxAmount = '0.00';
        $totalTaxEtb = '0.00';

        foreach ($grouped as $item) {
            $totalTaxAmount = Money::add($totalTaxAmount, $item['tax_amount'], 2);
            $totalTaxEtb = Money::add($totalTaxEtb, $item['tax_amount_etb'], 2);
        }

        return [
            'items' => array_values($grouped),
            'total_tax_amount' => $totalTaxAmount,
            'total_tax_etb' => $totalTaxEtb,
        ];
    }
}
