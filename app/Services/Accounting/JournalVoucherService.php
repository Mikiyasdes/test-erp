<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\JournalVoucher;
use App\Models\Accounting\Tax;
use App\Models\Accounting\VoucherLineTax;
use App\Support\Accounting\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalVoucherService
{
    public function __construct(
        protected JournalEntryService $journalEntryService,
        protected CurrencyService $currencyService,
        protected TaxCalculationService $taxCalculationService,
        protected VoucherTaxPostingHelper $taxPostingHelper,
        protected TaxAccountResolver $taxAccountResolver
    ) {}

    /**
     * Create a draft journal voucher and its lines (with currency conversion & optional line taxes).
     */
    public function create(array $data, int $userId): JournalVoucher
    {
        return DB::transaction(function () use ($data, $userId) {
            $accounts = $this->validateAccounts($data['lines']);
            $currencyInfo = $this->currencyService->resolveCurrencyAndRate(
                $data['currency_code'] ?? 'ETB',
                $data['exchange_rate'] ?? null
            );
            $rate = $currencyInfo['exchange_rate'];

            $totalDebitCurrency = '0.00';
            $totalCreditCurrency = '0.00';
            $totalDebitEtb = '0.00';
            $totalCreditEtb = '0.00';
            $preparedLines = [];
            $lastCreditIdx = null;

            foreach ($data['lines'] as $index => $line) {
                $drCurr = Money::round($line['debit'] ?? 0, 2);
                $crCurr = Money::round($line['credit'] ?? 0, 2);
                $drEtb = Money::convertToBase($drCurr, $rate, 2);
                $crEtb = Money::convertToBase($crCurr, $rate, 2);

                $isDebit = Money::comp($drCurr, '0.00', 2) > 0;
                $baseCurr = $isDebit ? $drCurr : $crCurr;

                /** @var Account $account */
                $account = $accounts->get($line['account_id']);
                $allowInputVatAndExcise = ! ($isDebit && $account->type === 'liability');

                $calc = $this->taxCalculationService->calculateLine(
                    baseAmount: $baseCurr,
                    exchangeRate: $rate,
                    selectedTaxes: $line['taxes'] ?? [],
                    lineIndex: $index,
                    allowInputVatAndExcise: $allowInputVatAndExcise
                );

                $totalDebitCurrency = Money::add($totalDebitCurrency, $drCurr, 2);
                $totalCreditCurrency = Money::add($totalCreditCurrency, $crCurr, 2);
                $totalDebitEtb = Money::add($totalDebitEtb, $drEtb, 2);
                $totalCreditEtb = Money::add($totalCreditEtb, $crEtb, 2);

                foreach ($calc['applied_taxes'] as $appliedTax) {
                    $taxOnDebitSide = ($isDebit && $appliedTax['direction'] === 'add')
                        || (! $isDebit && $appliedTax['direction'] === 'deduct');

                    if ($taxOnDebitSide) {
                        $totalDebitCurrency = Money::add($totalDebitCurrency, $appliedTax['tax_amount'], 2);
                        $totalDebitEtb = Money::add($totalDebitEtb, $appliedTax['tax_amount_etb'], 2);
                    } else {
                        $totalCreditCurrency = Money::add($totalCreditCurrency, $appliedTax['tax_amount'], 2);
                        $totalCreditEtb = Money::add($totalCreditEtb, $appliedTax['tax_amount_etb'], 2);
                    }
                }

                if (Money::comp($crEtb, '0.00', 2) > 0) {
                    $lastCreditIdx = $index;
                }

                $preparedLines[] = [
'attrs' => [
    'line_number' => $index + 1,
    'account_id' => $line['account_id'],
    'description' => $line['description'] ?? null,
    'debit_currency' => $drCurr,
    'credit_currency' => $crCurr,
    'debit' => $drEtb,
    'credit' => $crEtb,
    'cash_flow_activity' => $line['cash_flow_activity'] ?? null,
],
                    'applied_taxes' => $calc['applied_taxes'],
                ];
            }

            if (Money::comp($totalDebitCurrency, $totalCreditCurrency, 2) !== 0 || Money::comp($totalDebitCurrency, '0.00', 2) <= 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Total debit must equal total credit (including applied taxes) and be greater than zero.',
                ]);
            }

            // Reconcile minor per-line rounding residual (<= 0.05 ETB) when foreign currency is strictly balanced.
            $etbDiff = Money::sub($totalDebitEtb, $totalCreditEtb, 2);
            if (Money::comp($etbDiff, '0.00', 2) !== 0 && $lastCreditIdx !== null) {
                if (bccomp(ltrim($etbDiff, '-'), '0.05', 2) <= 0) {
                    $preparedLines[$lastCreditIdx]['attrs']['credit'] = Money::add(
                        $preparedLines[$lastCreditIdx]['attrs']['credit'],
                        $etbDiff,
                        2
                    );
                    $totalCreditEtb = Money::add($totalCreditEtb, $etbDiff, 2);
                }
            }

            $voucher = JournalVoucher::create([
                'voucher_number' => $this->generateVoucherNumber(),
                'voucher_date' => $data['voucher_date'],
                'reference_number' => $data['reference_number'] ?? null,
                'narration' => $data['narration'] ?? null,
                'currency_code' => $currencyInfo['currency_code'],
                'exchange_rate' => $rate,
                'total_debit_currency' => $totalDebitCurrency,
                'total_credit_currency' => $totalCreditCurrency,
                'total_debit_etb' => $totalDebitEtb,
                'total_credit_etb' => $totalCreditEtb,
                'status' => 'draft',
                'created_by' => $userId,
            ]);

            foreach ($preparedLines as $lineRow) {
                $createdLine = $voucher->lines()->create($lineRow['attrs']);
                if ($lineRow['applied_taxes'] !== []) {
                    $this->taxPostingHelper->persistLineTaxes($createdLine, $lineRow['applied_taxes']);
                }
            }

            return $voucher->load('lines.account', 'lines.taxes', 'creator');
        });
    }

    /**
     * Post the voucher and generate its balanced ETB journal entry (with separate tax lines).
     */
    public function post(int $voucherId, int $userId): JournalVoucher
    {
        return DB::transaction(function () use ($voucherId, $userId) {
            $voucher = JournalVoucher::whereKey($voucherId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($voucher->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft journal vouchers can be posted.',
                ]);
            }

            if ($voucher->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'This voucher already has a linked journal entry.',
                ]);
            }

            $voucher->load(['lines.account', 'lines.taxes']);

            if ($voucher->lines->count() < 2) {
                throw ValidationException::withMessages([
                    'lines' => 'A journal voucher must have at least two lines.',
                ]);
            }

            $accounts = $this->validateAccounts(
                $voucher->lines->map(fn ($line) => [
                    'account_id' => $line->account_id,
                ])->all()
            );

            $currencyInfo = $this->currencyService->resolveCurrencyAndRate(
                $voucher->currency_code ?? 'ETB',
                $voucher->exchange_rate ?? '1.000000'
            );
            $rate = $currencyInfo['exchange_rate'];
            $taxesById = Tax::query()->get()->keyBy('id');

            $totalDebitCurrency = '0.00';
            $totalCreditCurrency = '0.00';
            $totalDebitEtb = '0.00';
            $totalCreditEtb = '0.00';
            $baseJournalLines = [];
            /** @var array<string, array{tax_id: int, account_id: int, label: string, is_debit: bool, amount_etb: string}> $aggregatedTaxLines */
            $aggregatedTaxLines = [];
            $lastBaseCreditIdx = null;

            foreach ($voucher->lines as $index => $line) {
                $drCurr = Money::comp((string) $line->debit_currency, '0.00', 2) > 0
                    || Money::comp((string) $line->credit_currency, '0.00', 2) > 0
                    ? Money::round((string) $line->debit_currency, 2)
                    : Money::round((string) $line->debit, 2);

                $crCurr = Money::comp((string) $line->debit_currency, '0.00', 2) > 0
                    || Money::comp((string) $line->credit_currency, '0.00', 2) > 0
                    ? Money::round((string) $line->credit_currency, 2)
                    : Money::round((string) $line->credit, 2);

                if (
                    (Money::comp($drCurr, '0.00', 2) > 0 && Money::comp($crCurr, '0.00', 2) > 0) ||
                    (Money::comp($drCurr, '0.00', 2) <= 0 && Money::comp($crCurr, '0.00', 2) <= 0)
                ) {
                    throw ValidationException::withMessages([
                        'lines' => 'Each line must contain either a debit or credit amount, but not both.',
                    ]);
                }

                $isDebit = Money::comp($drCurr, '0.00', 2) > 0;
                $baseCurr = $isDebit ? $drCurr : $crCurr;
                $side = $isDebit ? 'purchase' : 'sale';

                $drEtb = Money::convertToBase($drCurr, $rate, 2);
                $crEtb = Money::convertToBase($crCurr, $rate, 2);

                $line->update([
                    'debit_currency' => $drCurr,
                    'credit_currency' => $crCurr,
                    'debit' => $drEtb,
                    'credit' => $crEtb,
                ]);

                $totalDebitCurrency = Money::add($totalDebitCurrency, $drCurr, 2);
                $totalCreditCurrency = Money::add($totalCreditCurrency, $crCurr, 2);
                $totalDebitEtb = Money::add($totalDebitEtb, $drEtb, 2);
                $totalCreditEtb = Money::add($totalCreditEtb, $crEtb, 2);

                if (Money::comp($crEtb, '0.00', 2) > 0) {
                    $lastBaseCreditIdx = count($baseJournalLines);
                }

                $baseJournalLines[] = [
                    'account_id' => $line->account_id,
                    'description' => $line->description,
                    'debit' => $drEtb,
                    'credit' => $crEtb,
                    'cash_flow_activity' => $line->cash_flow_activity,
                ];

                if ($line->taxes->isEmpty()) {
                    continue;
                }

                /** @var Account $account */
                $account = $accounts->get($line->account_id);
                $allowInputVatAndExcise = ! ($isDebit && $account->type === 'liability');

                $selectedTaxes = $line->taxes->map(fn (VoucherLineTax $t) => [
                    'tax_id' => $t->tax_id,
                    'tax_code' => $t->tax_code,
                    'manual_amount' => $t->tax_amount,
                ])->all();

                $recalc = $this->taxCalculationService->calculateLine(
                    baseAmount: $baseCurr,
                    exchangeRate: $rate,
                    selectedTaxes: $selectedTaxes,
                    lineIndex: $index,
                    allowInputVatAndExcise: $allowInputVatAndExcise
                );

                $appliedByTaxId = collect($recalc['applied_taxes'])->keyBy('tax_id');

                foreach ($line->taxes as $lineTax) {
                    $applied = $appliedByTaxId->get($lineTax->tax_id);
                    if (! $applied) {
                        continue;
                    }

                    if (Money::comp($applied['tax_amount_etb'], '0.00', 2) === 0) {
                        $lineTax->update([
                            'tax_code' => $applied['tax_code'],
                            'tax_name' => $applied['tax_name'],
                            'tax_category' => $applied['tax_category'],
                            'direction' => $applied['direction'],
                            'rate' => $applied['rate'],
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

                    $taxIsDebit = ($side === 'purchase' && $taxDef->direction === 'add')
                        || ($side === 'sale' && $taxDef->direction === 'deduct');

                    if ($taxIsDebit) {
                        $totalDebitCurrency = Money::add($totalDebitCurrency, $applied['tax_amount'], 2);
                        $totalDebitEtb = Money::add($totalDebitEtb, $applied['tax_amount_etb'], 2);
                    } else {
                        $totalCreditCurrency = Money::add($totalCreditCurrency, $applied['tax_amount'], 2);
                        $totalCreditEtb = Money::add($totalCreditEtb, $applied['tax_amount_etb'], 2);
                    }

                    $aggKey = $taxDef->id . ':' . $taxAccount->id . ':' . ($taxIsDebit ? 'debit' : 'credit');
                    if (! isset($aggregatedTaxLines[$aggKey])) {
                        $aggregatedTaxLines[$aggKey] = [
                            'tax_id' => $taxDef->id,
                            'account_id' => $taxAccount->id,
                            'label' => "{$taxDef->name} ({$taxAccount->name})",
                            'is_debit' => $taxIsDebit,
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

            if (Money::comp($totalDebitCurrency, $totalCreditCurrency, 2) !== 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Total debit must equal total credit (including applied taxes) before posting.',
                ]);
            }

            $journalLines = $baseJournalLines;
            foreach ($aggregatedTaxLines as $taxLine) {
                $journalLines[] = [
                    'account_id' => $taxLine['account_id'],
                    'tax_id' => $taxLine['tax_id'],
                    'description' => $taxLine['label'] . ' - ' . ($voucher->narration ?: $voucher->voucher_number),
                    'debit' => $taxLine['is_debit'] ? $taxLine['amount_etb'] : '0.00',
                    'credit' => $taxLine['is_debit'] ? '0.00' : $taxLine['amount_etb'],
                ];
            }

            $etbDiff = Money::sub($totalDebitEtb, $totalCreditEtb, 2);
            if (Money::comp($etbDiff, '0.00', 2) !== 0 && $lastBaseCreditIdx !== null) {
                if (bccomp(ltrim($etbDiff, '-'), '0.05', 2) <= 0) {
                    $journalLines[$lastBaseCreditIdx]['credit'] = Money::add(
                        $journalLines[$lastBaseCreditIdx]['credit'],
                        $etbDiff,
                        2
                    );
                    $totalCreditEtb = Money::add($totalCreditEtb, $etbDiff, 2);
                }
            }

            if (Money::comp($totalDebitEtb, $totalCreditEtb, 2) !== 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Total ETB debit must equal total ETB credit before posting.',
                ]);
            }

            $voucher->update([
                'currency_code' => $currencyInfo['currency_code'],
                'exchange_rate' => $rate,
                'total_debit_currency' => $totalDebitCurrency,
                'total_credit_currency' => $totalCreditCurrency,
                'total_debit_etb' => $totalDebitEtb,
                'total_credit_etb' => $totalCreditEtb,
            ]);

            // Generate the accounting entry through the shared service in ETB.
            $journalEntry = $this->journalEntryService->create([
                'entry_date' => $voucher->voucher_date->toDateString(),
                'reference' => $voucher->voucher_number,
                'reference_number' => $voucher->reference_number,
                'description' => $voucher->narration,
                'currency_code' => $currencyInfo['currency_code'],
                'exchange_rate' => $rate,
                'lines' => $journalLines,
            ], $userId);

            // Post the generated accounting entry.
            $this->journalEntryService->post(
                $journalEntry->id,
                $userId
            );

            // Link the posted entry to the source voucher.
            $voucher->update([
                'journal_entry_id' => $journalEntry->id,
                'status' => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $voucher->fresh([
                'lines.account',
                'lines.taxes',
                'journalEntry',
                'creator',
                'poster',
            ]);
        });
    }

    /**
     * Ensure all accounts are active ledger accounts and return them keyed by ID.
     *
     * @return Collection<int, Account>
     */
    private function validateAccounts(array $lines): Collection
    {
        $accounts = Account::query()
            ->whereIn('id', collect($lines)->pluck('account_id')->unique()->filter())
            ->get()
            ->keyBy('id');

        foreach ($lines as $line) {
            /** @var Account|null $account */
            $account = $accounts->get($line['account_id']);

            if (! $account || ! $account->is_active) {
                throw ValidationException::withMessages([
                    'lines' => 'All selected accounts must be active.',
                ]);
            }

            if ($account->is_group) {
                throw ValidationException::withMessages([
                    'lines' => 'Journal vouchers can only use ledger accounts, not group accounts.',
                ]);
            }
        }

        return $accounts;
    }

    /**
     * Generate a temporary voucher number.
     */
    private function generateVoucherNumber(): string
    {
        return 'JV-' . now()->format('Ym') . '-' . strtoupper(uniqid());
    }
}
