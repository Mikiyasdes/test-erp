<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Tax;
use App\Support\Accounting\Money;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class TaxCalculationService
{
    /**
     * @return Collection<int, Tax>
     */
    public function getActiveTaxes(): Collection
    {
        return Tax::query()
            ->active()
            ->ordered()
            ->get([
                'id',
                'code',
                'name',
                'tax_category',
                'calculation_type',
                'rate',
                'direction',
                'output_account_id',
                'input_account_id',
            ]);
    }

    /**
     * Calculate normalized taxes and ETB conversions for a single voucher line.
     *
     * @param  array<int, array<string, mixed>|string>  $selectedTaxes
     * @return array{
     *   base_amount: string,
     *   vat_amount: string,
     *   excise_amount: string,
     *   wht_amount: string,
     *   net_amount: string,
     *   base_amount_etb: string,
     *   vat_amount_etb: string,
     *   excise_amount_etb: string,
     *   wht_amount_etb: string,
     *   net_amount_etb: string,
     *   applied_taxes: array<int, array<string, mixed>>
     * }
     */
    public function calculateLine(
        string|int|float $baseAmount,
        string|int|float $exchangeRate,
        array $selectedTaxes,
        int $lineIndex = 0,
        bool $allowInputVatAndExcise = true
    ): array {
        $base = Money::round($baseAmount, 2);
        $rate = Money::normalize($exchangeRate, 6);
        $baseEtb = Money::convertToBase($base, $rate, 2);

        $activeTaxes = Tax::query()
            ->active()
            ->get();
        $activeTaxesByCode = $activeTaxes->keyBy('code');
        $activeTaxesById = $activeTaxes->keyBy('id');

        $seenTaxIds = [];
        $vatTotal = '0.00';
        $exciseTotal = '0.00';
        $whtTotal = '0.00';
        $vatEtb = '0.00';
        $exciseEtb = '0.00';
        $whtEtb = '0.00';
        $appliedTaxes = [];

        foreach ($selectedTaxes as $selection) {
            $taxId = is_array($selection) && isset($selection['tax_id'])
                ? (int) $selection['tax_id']
                : null;
            $code = is_array($selection)
                ? (string) ($selection['tax_code'] ?? '')
                : (string) $selection;

            if ($code === '' && ! $taxId) {
                continue;
            }

            /** @var Tax|null $tax */
            $tax = ($taxId ? $activeTaxesById->get($taxId) : null)
                ?? ($code !== '' ? $activeTaxesByCode->get($code) : null);

            if (! $tax) {
                $label = $code !== '' ? $code : (string) $taxId;
                throw ValidationException::withMessages([
                    "lines.{$lineIndex}.taxes" => "Invalid or inactive tax code [{$label}].",
                ]);
            }

            if (in_array($tax->id, $seenTaxIds, true)) {
                throw ValidationException::withMessages([
                    "lines.{$lineIndex}.taxes" => "Duplicate tax [{$tax->name}] cannot be applied twice to the same line.",
                ]);
            }
            $seenTaxIds[] = $tax->id;

            $isNonPayableTax = $tax->tax_category === 'excise'
                || ($tax->tax_category === 'vat' && Money::comp((string) ($tax->rate ?? '0'), '0', 4) > 0);

            if (! $allowInputVatAndExcise && $isNonPayableTax) {
                throw ValidationException::withMessages([
                    "lines.{$lineIndex}.taxes" => 'Input VAT and Excise Tax cannot be applied when settling an existing payable or liability account.',
                ]);
            }

            if ($tax->calculation_type === 'manual_amount') {
                $rawManual = is_array($selection) ? ($selection['manual_amount'] ?? null) : null;
                if ($rawManual === null || $rawManual === '') {
                    throw ValidationException::withMessages([
                        "lines.{$lineIndex}.taxes" => "A manual {$tax->name} amount is required.",
                    ]);
                }

                $manualStr = Money::normalize($rawManual, 4);
                if (bccomp($manualStr, '0.0000', 4) < 0) {
                    throw ValidationException::withMessages([
                        "lines.{$lineIndex}.taxes" => "{$tax->name} amount cannot be negative.",
                    ]);
                }

                $taxAmount = Money::round($manualStr, 2);
            } else {
                $taxRate = (string) ($tax->rate ?? '0.0000');
                $taxAmount = Money::percentageOf($base, $taxRate, 2);
            }

            $taxAmountEtb = Money::convertToBase($taxAmount, $rate, 2);

            if ($tax->tax_category === 'vat') {
                $vatTotal = Money::add($vatTotal, $taxAmount, 2);
                $vatEtb = Money::add($vatEtb, $taxAmountEtb, 2);
            } elseif ($tax->tax_category === 'excise') {
                $exciseTotal = Money::add($exciseTotal, $taxAmount, 2);
                $exciseEtb = Money::add($exciseEtb, $taxAmountEtb, 2);
            } elseif ($tax->tax_category === 'wht') {
                $whtTotal = Money::add($whtTotal, $taxAmount, 2);
                $whtEtb = Money::add($whtEtb, $taxAmountEtb, 2);
            }

            $appliedTaxes[] = [
                'tax_id' => $tax->id,
                'tax_code' => $tax->code,
                'tax_name' => $tax->name,
                'tax_category' => $tax->tax_category,
                'calculation_type' => $tax->calculation_type,
                'direction' => $tax->direction,
                'rate' => $tax->rate,
                'base_amount' => $base,
                'tax_amount' => $taxAmount,
                'base_amount_etb' => $baseEtb,
                'tax_amount_etb' => $taxAmountEtb,
            ];
        }

        // Net = Base + VAT + Excise - WHT
        $netAmount = Money::sub(
            Money::add(Money::add($base, $vatTotal, 2), $exciseTotal, 2),
            $whtTotal,
            2
        );

        // Component sum in ETB ensures strict double-entry equality when posted.
        $netAmountEtb = Money::sub(
            Money::add(Money::add($baseEtb, $vatEtb, 2), $exciseEtb, 2),
            $whtEtb,
            2
        );

        return [
            'base_amount' => $base,
            'vat_amount' => $vatTotal,
            'excise_amount' => $exciseTotal,
            'wht_amount' => $whtTotal,
            'net_amount' => $netAmount,
            'base_amount_etb' => $baseEtb,
            'vat_amount_etb' => $vatEtb,
            'excise_amount_etb' => $exciseEtb,
            'wht_amount_etb' => $whtEtb,
            'net_amount_etb' => $netAmountEtb,
            'applied_taxes' => $appliedTaxes,
        ];
    }
}
