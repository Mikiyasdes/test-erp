import {
    addDecimal,
    compareDecimal,
    convertToEtb,
    percentageOf,
    roundDecimal,
    subDecimal,
    type DecimalInput,
} from '@/lib/decimalMoney';
import type {
    CalculatedTaxItem,
    LineTaxCalculation,
    LineTaxSelection,
    TaxBreakdownItem,
    TaxOption,
    VoucherTaxTotals,
} from '@/types/accounting';

function formatTaxRateLabel(taxDef: TaxOption): string {
    if (taxDef.calculation_type === 'manual_amount') {
        return 'Manual';
    }
    const clean = (taxDef.rate ?? '0').replace(/\.?0+$/, '') || '0';
    return `${clean}%`;
}

export function calculateVoucherLine(
    baseAmountInput: DecimalInput,
    exchangeRateInput: DecimalInput,
    selections: LineTaxSelection[],
    availableTaxes: TaxOption[],
): LineTaxCalculation {
    const baseAmount = roundDecimal(baseAmountInput, 2);
    const rate = compareDecimal(exchangeRateInput, 0) > 0 ? exchangeRateInput : '1';
    const baseEtb = convertToEtb(baseAmount, rate, 2);

    const taxMap = new Map<string, TaxOption>(
        availableTaxes.map((t) => [t.code, t]),
    );

    const seen = new Set<string>();
    let vatTotal = '0.00';
    let exciseTotal = '0.00';
    let whtTotal = '0.00';
    let vatEtb = '0.00';
    let exciseEtb = '0.00';
    let whtEtb = '0.00';
    const taxes: CalculatedTaxItem[] = [];

    for (const sel of selections) {
        if (!sel.tax_code || seen.has(sel.tax_code)) {
            continue;
        }
        seen.add(sel.tax_code);

        const taxDef = taxMap.get(sel.tax_code);
        if (!taxDef) {
            continue;
        }

        let taxAmount = '0.00';
        if (taxDef.calculation_type === 'manual_amount') {
            const rawManual = sel.manual_amount ?? '0';
            taxAmount =
                compareDecimal(rawManual, 0) >= 0
                    ? roundDecimal(rawManual, 2)
                    : '0.00';
        } else {
            taxAmount = percentageOf(baseAmount, taxDef.rate ?? '0', 2);
        }

        const taxAmountEtb = convertToEtb(taxAmount, rate, 2);

        if (taxDef.tax_category === 'vat') {
            vatTotal = addDecimal(vatTotal, taxAmount, 2);
            vatEtb = addDecimal(vatEtb, taxAmountEtb, 2);
        } else if (taxDef.tax_category === 'excise') {
            exciseTotal = addDecimal(exciseTotal, taxAmount, 2);
            exciseEtb = addDecimal(exciseEtb, taxAmountEtb, 2);
        } else if (taxDef.tax_category === 'wht') {
            whtTotal = addDecimal(whtTotal, taxAmount, 2);
            whtEtb = addDecimal(whtEtb, taxAmountEtb, 2);
        }

        taxes.push({
            tax_id: taxDef.id,
            tax_code: taxDef.code,
            name: taxDef.name,
            tax_category: taxDef.tax_category,
            calculation_type: taxDef.calculation_type,
            direction: taxDef.direction,
            rate: taxDef.rate,
            rate_label: formatTaxRateLabel(taxDef),
            tax_amount: taxAmount,
            tax_amount_etb: taxAmountEtb,
        });
    }

    const netAmount = subDecimal(
        addDecimal(addDecimal(baseAmount, vatTotal, 2), exciseTotal, 2),
        whtTotal,
        2,
    );

    const netAmountEtb = subDecimal(
        addDecimal(addDecimal(baseEtb, vatEtb, 2), exciseEtb, 2),
        whtEtb,
        2,
    );

    return {
        base_amount: baseAmount,
        vat_total: vatTotal,
        excise_amount: exciseTotal,
        wht_amount: whtTotal,
        net_amount: netAmount,
        base_amount_etb: baseEtb,
        vat_total_etb: vatEtb,
        excise_amount_etb: exciseEtb,
        wht_amount_etb: whtEtb,
        net_amount_etb: netAmountEtb,
        taxes,
    };
}

export function aggregateVoucherTotals(
    lines: Array<{
        amount: DecimalInput;
        taxes?: LineTaxSelection[];
    }>,
    currencyCode: string,
    exchangeRateInput: DecimalInput,
    availableTaxes: TaxOption[],
): VoucherTaxTotals {
    const rate =
        currencyCode === 'ETB'
            ? '1.000000'
            : compareDecimal(exchangeRateInput, 0) > 0
              ? String(exchangeRateInput)
              : '0';

    let subtotalAmount = '0.00';
    let vatAmount = '0.00';
    let exciseAmount = '0.00';
    let whtAmount = '0.00';
    let totalAmount = '0.00';
    let subtotalEtb = '0.00';
    let vatEtb = '0.00';
    let exciseEtb = '0.00';
    let whtEtb = '0.00';
    let totalEtb = '0.00';

    const groupedByTaxId = new Map<number, TaxBreakdownItem>();

    for (const line of lines) {
        const selections = line.taxes ?? [];
        const calc = calculateVoucherLine(
            line.amount,
            rate === '0' ? '1' : rate,
            selections,
            availableTaxes,
        );

        subtotalAmount = addDecimal(subtotalAmount, calc.base_amount, 2);
        vatAmount = addDecimal(vatAmount, calc.vat_total, 2);
        exciseAmount = addDecimal(exciseAmount, calc.excise_amount, 2);
        whtAmount = addDecimal(whtAmount, calc.wht_amount, 2);
        totalAmount = addDecimal(totalAmount, calc.net_amount, 2);

        if (rate !== '0') {
            subtotalEtb = addDecimal(subtotalEtb, calc.base_amount_etb, 2);
            vatEtb = addDecimal(vatEtb, calc.vat_total_etb, 2);
            exciseEtb = addDecimal(exciseEtb, calc.excise_amount_etb, 2);
            whtEtb = addDecimal(whtEtb, calc.wht_amount_etb, 2);
            totalEtb = addDecimal(totalEtb, calc.net_amount_etb, 2);
        }

        for (const t of calc.taxes) {
            const existing = groupedByTaxId.get(t.tax_id);
            const tEtb = rate !== '0' ? t.tax_amount_etb : '0.00';
            if (existing) {
                existing.tax_amount = addDecimal(existing.tax_amount, t.tax_amount, 2);
                existing.tax_amount_etb = addDecimal(existing.tax_amount_etb, tEtb, 2);
            } else {
                groupedByTaxId.set(t.tax_id, {
                    tax_id: t.tax_id,
                    tax_code: t.tax_code,
                    tax_name: t.name,
                    tax_category: t.tax_category,
                    calculation_type: t.calculation_type,
                    rate: t.rate,
                    rate_label: t.rate_label,
                    direction: t.direction,
                    tax_amount: t.tax_amount,
                    tax_amount_etb: tEtb,
                });
            }
        }
    }

    // Preserve catalog display order from availableTaxes
    const orderIndex = new Map<number, number>(
        availableTaxes.map((t, idx) => [t.id, idx]),
    );
    const taxBreakdown = Array.from(groupedByTaxId.values()).sort(
        (a, b) => (orderIndex.get(a.tax_id) ?? 999) - (orderIndex.get(b.tax_id) ?? 999),
    );

    let totalTaxAmount = '0.00';
    let totalTaxEtb = '0.00';
    for (const item of taxBreakdown) {
        totalTaxAmount = addDecimal(totalTaxAmount, item.tax_amount, 2);
        totalTaxEtb = addDecimal(totalTaxEtb, item.tax_amount_etb, 2);
    }

    return {
        currency_code: currencyCode || 'ETB',
        exchange_rate: rate,
        subtotal_amount: subtotalAmount,
        vat_amount: vatAmount,
        excise_amount: exciseAmount,
        wht_amount: whtAmount,
        total_tax_amount: totalTaxAmount,
        total_tax_etb: totalTaxEtb,
        total_amount: totalAmount,
        subtotal_etb: subtotalEtb,
        vat_etb: vatEtb,
        excise_etb: exciseEtb,
        wht_etb: whtEtb,
        total_etb: totalEtb,
        tax_breakdown: taxBreakdown,
    };
}
