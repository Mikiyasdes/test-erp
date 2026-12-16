import {
    addDecimal,
    compareDecimal,
    convertToEtb,
    percentageOf,
    roundDecimal,
    subDecimal,
} from './decimalMoney.js';

function formatTaxRateLabel(taxDef) {
    if (taxDef.calculation_type === 'manual_amount') {
        return 'Manual';
    }
    var rawRate = taxDef.rate !== null && taxDef.rate !== undefined ? String(taxDef.rate) : '0';
    var clean = rawRate.replace(/\.?0+$/, '') || '0';
    return clean + '%';
}

export function calculateVoucherLine(
    baseAmountInput,
    exchangeRateInput,
    selections,
    availableTaxes
) {
    var baseAmount = roundDecimal(baseAmountInput, 2);
    var rate = compareDecimal(exchangeRateInput, 0) > 0 ? exchangeRateInput : '1';
    var baseEtb = convertToEtb(baseAmount, rate, 2);

    var taxMap = {};
    for (var i = 0; i < availableTaxes.length; i++) {
        taxMap[availableTaxes[i].code] = availableTaxes[i];
    }

    var seen = {};
    var vatTotal = '0.00';
    var exciseTotal = '0.00';
    var whtTotal = '0.00';
    var vatEtb = '0.00';
    var exciseEtb = '0.00';
    var whtEtb = '0.00';
    var taxes = [];

    var list = selections || [];
    for (var j = 0; j < list.length; j++) {
        var sel = list[j];
        if (!sel || !sel.tax_code || seen[sel.tax_code]) {
            continue;
        }
        seen[sel.tax_code] = true;

        var taxDef = taxMap[sel.tax_code];
        if (!taxDef) {
            continue;
        }

        var taxAmount = '0.00';
        if (taxDef.calculation_type === 'manual_amount') {
            var rawManual =
                sel.manual_amount !== null && sel.manual_amount !== undefined
                    ? sel.manual_amount
                    : '0';
            taxAmount =
                compareDecimal(rawManual, 0) >= 0 ? roundDecimal(rawManual, 2) : '0.00';
        } else {
            var rateVal =
                taxDef.rate !== null && taxDef.rate !== undefined ? taxDef.rate : '0';
            taxAmount = percentageOf(baseAmount, rateVal, 2);
        }

        var taxAmountEtb = convertToEtb(taxAmount, rate, 2);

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

    var netAmount = subDecimal(
        addDecimal(addDecimal(baseAmount, vatTotal, 2), exciseTotal, 2),
        whtTotal,
        2
    );

    var netAmountEtb = subDecimal(
        addDecimal(addDecimal(baseEtb, vatEtb, 2), exciseEtb, 2),
        whtEtb,
        2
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
        taxes: taxes,
    };
}

export function aggregateVoucherTotals(
    lines,
    currencyCode,
    exchangeRateInput,
    availableTaxes
) {
    var rate =
        currencyCode === 'ETB'
            ? '1.000000'
            : compareDecimal(exchangeRateInput, 0) > 0
              ? String(exchangeRateInput)
              : '0';

    var subtotalAmount = '0.00';
    var vatAmount = '0.00';
    var exciseAmount = '0.00';
    var whtAmount = '0.00';
    var totalAmount = '0.00';
    var subtotalEtb = '0.00';
    var vatEtb = '0.00';
    var exciseEtb = '0.00';
    var whtEtb = '0.00';
    var totalEtb = '0.00';

    var groupedByTaxId = {};
    var taxList = availableTaxes || [];

    for (var i = 0; i < lines.length; i++) {
        var line = lines[i];
        var selections = line.taxes || [];
        var calc = calculateVoucherLine(
            line.amount,
            rate === '0' ? '1' : rate,
            selections,
            taxList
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

        for (var k = 0; k < calc.taxes.length; k++) {
            var t = calc.taxes[k];
            var tEtb = rate !== '0' ? t.tax_amount_etb : '0.00';
            if (groupedByTaxId[t.tax_id]) {
                groupedByTaxId[t.tax_id].tax_amount = addDecimal(
                    groupedByTaxId[t.tax_id].tax_amount,
                    t.tax_amount,
                    2
                );
                groupedByTaxId[t.tax_id].tax_amount_etb = addDecimal(
                    groupedByTaxId[t.tax_id].tax_amount_etb,
                    tEtb,
                    2
                );
            } else {
                groupedByTaxId[t.tax_id] = {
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
                };
            }
        }
    }

    var orderIndex = {};
    for (var m = 0; m < taxList.length; m++) {
        orderIndex[taxList[m].id] = m;
    }

    var taxBreakdown = Object.keys(groupedByTaxId)
        .map(function (id) {
            return groupedByTaxId[id];
        })
        .sort(function (a, b) {
            var ia = orderIndex[a.tax_id] !== undefined ? orderIndex[a.tax_id] : 999;
            var ib = orderIndex[b.tax_id] !== undefined ? orderIndex[b.tax_id] : 999;
            return ia - ib;
        });

    var totalTaxAmount = '0.00';
    var totalTaxEtb = '0.00';
    for (var n = 0; n < taxBreakdown.length; n++) {
        totalTaxAmount = addDecimal(totalTaxAmount, taxBreakdown[n].tax_amount, 2);
        totalTaxEtb = addDecimal(totalTaxEtb, taxBreakdown[n].tax_amount_etb, 2);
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
