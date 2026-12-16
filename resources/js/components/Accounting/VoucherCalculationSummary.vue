<script setup lang="ts">
import { formatDecimalMoney } from '@/lib/decimalMoney';
import type { VoucherTaxTotals } from '@/types/accounting';

withDefaults(
    defineProps<{
        totals: VoucherTaxTotals;
        modeLabel?: 'Total Payable' | 'Total Receivable' | 'Net Total';
    }>(),
    {
        modeLabel: 'Net Total',
    },
);
</script>

<template>
    <div
        class="rounded-[6px] border border-border bg-card p-5 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
        data-testid="voucher-calculation-summary"
    >
        <div class="mb-3 flex items-center justify-between border-b border-border pb-2.5">
            <h3 class="text-[15px] font-semibold text-card-foreground">
                Calculation Summary
            </h3>
            <span
                class="rounded-[4px] bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground"
            >
                Currency: {{ totals.currency_code }}
                <template v-if="totals.currency_code !== 'ETB'">
                    · Rate: {{ totals.exchange_rate || '—' }} ETB
                </template>
            </span>
        </div>

        <div class="space-y-3 text-[13px]">
            <div class="flex items-center justify-between">
                <span class="text-muted-foreground">Base Amount</span>
                <span class="font-mono font-medium text-foreground">
                    {{ formatDecimalMoney(totals.subtotal_amount) }}
                    {{ totals.currency_code }}
                </span>
            </div>

            <!-- Itemized Separate Taxes -->
            <div
                v-if="totals.tax_breakdown.length > 0"
                class="overflow-hidden rounded-[4px] border border-border"
            >
                <table class="w-full text-[12px]">
                    <thead class="bg-muted/50 text-left text-[11px] uppercase text-muted-foreground">
                        <tr>
                            <th class="px-2.5 py-1.5 font-semibold">Tax</th>
                            <th class="px-2.5 py-1.5 text-right font-semibold">Rate</th>
                            <th class="px-2.5 py-1.5 text-right font-semibold">
                                Tax Amount ({{ totals.currency_code }})
                            </th>
                            <th
                                v-if="totals.currency_code !== 'ETB'"
                                class="px-2.5 py-1.5 text-right font-semibold"
                            >
                                ETB
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="item in totals.tax_breakdown"
                            :key="item.tax_id"
                        >
                            <td
                                class="px-2.5 py-1.5 font-medium"
                                :class="
                                    item.direction === 'deduct'
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-foreground'
                                "
                            >
                                {{ item.tax_name }}
                                <span
                                    v-if="item.direction === 'deduct'"
                                    class="text-[10px] font-normal"
                                >
                                    (Deducted)
                                </span>
                            </td>
                            <td class="px-2.5 py-1.5 text-right text-muted-foreground">
                                {{ item.rate_label }}
                            </td>
                            <td
                                class="px-2.5 py-1.5 text-right font-mono"
                                :class="
                                    item.direction === 'deduct'
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-foreground'
                                "
                            >
                                {{ item.direction === 'deduct' ? '-' : '' }}{{ formatDecimalMoney(item.tax_amount) }}
                            </td>
                            <td
                                v-if="totals.currency_code !== 'ETB'"
                                class="px-2.5 py-1.5 text-right font-mono text-muted-foreground"
                            >
                                {{ item.direction === 'deduct' ? '-' : '' }}{{ formatDecimalMoney(item.tax_amount_etb) }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t border-border bg-muted/30 font-semibold">
                        <tr>
                            <td colspan="2" class="px-2.5 py-1.5 text-muted-foreground">
                                Total Tax
                            </td>
                            <td class="px-2.5 py-1.5 text-right font-mono text-foreground">
                                {{ formatDecimalMoney(totals.total_tax_amount) }}
                            </td>
                            <td
                                v-if="totals.currency_code !== 'ETB'"
                                class="px-2.5 py-1.5 text-right font-mono text-muted-foreground"
                            >
                                {{ formatDecimalMoney(totals.total_tax_etb) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div
                class="flex items-center justify-between border-t border-border pt-2.5 text-[14px] font-semibold"
            >
                <span class="text-card-foreground">
                    {{ modeLabel }} ({{ totals.currency_code }})
                </span>
                <span class="font-mono text-card-foreground">
                    {{ formatDecimalMoney(totals.total_amount) }}
                    {{ totals.currency_code }}
                </span>
            </div>

            <div
                class="flex items-center justify-between rounded-[4px] bg-muted/60 px-3 py-2 text-[14px] font-semibold"
            >
                <span class="text-card-foreground">Total ETB Equivalent</span>
                <span class="font-mono text-[#f08109]">
                    {{ formatDecimalMoney(totals.total_etb) }} ETB
                </span>
            </div>
        </div>
    </div>
</template>
