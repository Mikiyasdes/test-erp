<template>
    <div class="card drongo-card" data-testid="voucher-calculation-summary">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <h5 class="mb-0 font-weight-bold" style="font-size: 15px; color: #05070b;">
                    Calculation Summary
                </h5>
                <span class="badge badge-light border px-2 py-1" style="font-size: 11px;">
                    Currency: {{ totals.currency_code }}
                    <template v-if="totals.currency_code !== 'ETB'">
                        &middot; Rate: {{ totals.exchange_rate || '—' }} ETB
                    </template>
                </span>
            </div>

            <div class="d-flex justify-content-between mb-2" style="font-size: 13px;">
                <span class="text-muted">Base Amount</span>
                <span class="font-weight-bold text-monospace">
                    {{ formatMoney(totals.subtotal_amount) }} {{ totals.currency_code }}
                </span>
            </div>

            <div
                v-if="totals.tax_breakdown && totals.tax_breakdown.length > 0"
                class="table-responsive border rounded mb-2"
            >
                <table class="table table-sm mb-0" style="font-size: 12px;">
                    <thead class="thead-light">
                        <tr>
                            <th>Tax</th>
                            <th class="text-right">Rate</th>
                            <th class="text-right">Tax ({{ totals.currency_code }})</th>
                            <th v-if="totals.currency_code !== 'ETB'" class="text-right">ETB</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in totals.tax_breakdown" :key="item.tax_id">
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
                                v-if="totals.currency_code !== 'ETB'"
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
                                {{ formatMoney(totals.total_tax_amount) }}
                            </td>
                            <td v-if="totals.currency_code !== 'ETB'" class="text-right text-monospace text-muted">
                                {{ formatMoney(totals.total_tax_etb) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex justify-content-between border-top pt-2 mb-2" style="font-size: 14px; font-weight: 600;">
                <span>{{ modeLabel }} ({{ totals.currency_code }})</span>
                <span class="text-monospace">
                    {{ formatMoney(totals.total_amount) }} {{ totals.currency_code }}
                </span>
            </div>

            <div
                class="d-flex justify-content-between rounded px-3 py-2"
                style="background-color: #f8f9fc; font-size: 14px; font-weight: 700;"
            >
                <span>Total ETB Equivalent</span>
                <span class="text-monospace" style="color: #f08109;">
                    {{ formatMoney(totals.total_etb) }} ETB
                </span>
            </div>
        </div>
    </div>
</template>

<script>
import { formatDecimalMoney } from '../../utils/decimalMoney';

export default {
    name: 'VoucherCalculationSummary',
    props: {
        totals: {
            type: Object,
            required: true,
        },
        modeLabel: {
            type: String,
            default: 'Net Total',
        },
    },
    methods: {
        formatMoney: function (val) {
            return formatDecimalMoney(val);
        },
    },
};
</script>
