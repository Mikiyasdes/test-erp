<template>
    <div class="border rounded p-3 bg-light" data-testid="voucher-show-tax-summary">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
            <small class="font-weight-bold text-uppercase text-dark">
                Currency &amp; Tax Breakdown
            </small>
            <small class="text-muted">
                {{ currencyCode }}
                <template v-if="currencyCode !== 'ETB'">
                    &middot; 1 {{ currencyCode }} = {{ exchangeRate }} ETB
                </template>
            </small>
        </div>

        <div class="d-flex justify-content-between mb-2" style="font-size: 13px;">
            <span class="text-muted">Base Amount</span>
            <span class="font-weight-bold text-monospace">
                {{ formatMoney(subtotalAmount) }} {{ currencyCode }}
            </span>
        </div>

        <div v-if="items.length > 0" class="table-responsive bg-white border rounded mb-2">
            <table class="table table-sm mb-0" style="font-size: 12px;">
                <thead class="thead-light">
                    <tr>
                        <th>Tax</th>
                        <th class="text-right">Rate</th>
                        <th class="text-right">Tax Amount ({{ currencyCode }})</th>
                        <th v-if="currencyCode !== 'ETB'" class="text-right">ETB</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in items" :key="item.tax_id">
                        <td :class="item.direction === 'deduct' ? 'text-warning font-weight-bold' : 'font-weight-bold'">
                            {{ item.tax_name }}
                            <small v-if="item.direction === 'deduct'">(Deducted)</small>
                        </td>
                        <td class="text-right text-muted">{{ item.rate_label }}</td>
                        <td
                            class="text-right text-monospace"
                            :class="item.direction === 'deduct' ? 'text-warning' : ''"
                        >
                            {{ item.direction === 'deduct' ? '-' : '' }}{{ formatMoney(item.tax_amount) }}
                        </td>
                        <td
                            v-if="currencyCode !== 'ETB'"
                            class="text-right text-monospace text-muted"
                        >
                            {{ item.direction === 'deduct' ? '-' : '' }}{{ formatMoney(item.tax_amount_etb) }}
                        </td>
                    </tr>
                </tbody>
                <tfoot class="bg-light font-weight-bold">
                    <tr>
                        <td colspan="2">Total Tax</td>
                        <td class="text-right text-monospace">
                            {{ formatMoney(totalTaxAmount) }}
                        </td>
                        <td v-if="currencyCode !== 'ETB'" class="text-right text-monospace text-muted">
                            {{ formatMoney(totalTaxEtb) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <template v-else-if="hasLegacyTaxTotals">
            <div v-if="cmp(vatAmount, 0) > 0" class="d-flex justify-content-between mb-1" style="font-size: 13px;">
                <span class="text-muted">VAT</span>
                <span class="text-monospace">{{ formatMoney(vatAmount) }} {{ currencyCode }}</span>
            </div>
            <div v-if="cmp(exciseAmount, 0) > 0" class="d-flex justify-content-between mb-1" style="font-size: 13px;">
                <span class="text-muted">Excise Tax</span>
                <span class="text-monospace">{{ formatMoney(exciseAmount) }} {{ currencyCode }}</span>
            </div>
            <div v-if="cmp(whtAmount, 0) > 0" class="d-flex justify-content-between mb-1 text-warning" style="font-size: 13px;">
                <span>WHT Deduction</span>
                <span class="text-monospace">-{{ formatMoney(whtAmount) }} {{ currencyCode }}</span>
            </div>
        </template>

        <div class="d-flex justify-content-between border-top pt-2 mt-2 font-weight-bold" style="font-size: 13px;">
            <span>{{ modeLabel }} ({{ currencyCode }})</span>
            <span class="text-monospace">{{ formatMoney(totalAmount) }} {{ currencyCode }}</span>
        </div>

        <div class="d-flex justify-content-between mt-1 font-weight-bold" style="font-size: 13px; color: #f08109;">
            <span>ETB Equivalent</span>
            <span class="text-monospace">{{ formatMoney(totalEtb) }} ETB</span>
        </div>
    </div>
</template>

<script>
import { compareDecimal, formatDecimalMoney } from '../../utils/decimalMoney';

export default {
    name: 'VoucherShowTaxSummary',
    props: {
        currencyCode: { type: String, default: 'ETB' },
        exchangeRate: { type: [String, Number], default: '1' },
        subtotalAmount: { type: [String, Number], default: '0.00' },
        vatAmount: { type: [String, Number], default: '0.00' },
        exciseAmount: { type: [String, Number], default: '0.00' },
        whtAmount: { type: [String, Number], default: '0.00' },
        totalAmount: { type: [String, Number], default: '0.00' },
        totalEtb: { type: [String, Number], default: '0.00' },
        taxBreakdown: { type: Object, default: null },
        modeLabel: { type: String, default: 'Total' },
    },
    computed: {
        items: function () {
            return (this.taxBreakdown && this.taxBreakdown.items) ? this.taxBreakdown.items : [];
        },
        totalTaxAmount: function () {
            return (this.taxBreakdown && this.taxBreakdown.total_tax_amount) ? this.taxBreakdown.total_tax_amount : '0.00';
        },
        totalTaxEtb: function () {
            return (this.taxBreakdown && this.taxBreakdown.total_tax_etb) ? this.taxBreakdown.total_tax_etb : '0.00';
        },
        hasLegacyTaxTotals: function () {
            return (
                compareDecimal(this.vatAmount, 0) > 0 ||
                compareDecimal(this.exciseAmount, 0) > 0 ||
                compareDecimal(this.whtAmount, 0) > 0
            );
        },
    },
    methods: {
        formatMoney: function (val) {
            return formatDecimalMoney(val);
        },
        cmp: function (a, b) {
            return compareDecimal(a, b);
        },
    },
};
</script>
