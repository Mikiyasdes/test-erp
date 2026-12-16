<script setup lang="ts">
import { computed } from 'vue';
import { compareDecimal, formatDecimalMoney } from '@/lib/decimalMoney';
import type { TaxBreakdownSummary } from '@/types/accounting';

const props = withDefaults(
    defineProps<{
        currencyCode?: string;
        exchangeRate?: string | number;
        subtotalAmount?: string | number;
        vatAmount?: string | number;
        exciseAmount?: string | number;
        whtAmount?: string | number;
        totalAmount?: string | number;
        totalEtb?: string | number;
        taxBreakdown?: TaxBreakdownSummary | null;
        modeLabel?: string;
    }>(),
    {
        currencyCode: 'ETB',
        exchangeRate: '1',
        subtotalAmount: '0.00',
        vatAmount: '0.00',
        exciseAmount: '0.00',
        whtAmount: '0.00',
        totalAmount: '0.00',
        totalEtb: '0.00',
        taxBreakdown: null,
        modeLabel: 'Total',
    },
);

const items = computed(() => props.taxBreakdown?.items ?? []);
</script>

<template>
    <div
        class="rounded-lg border border-border bg-muted/30 p-4 text-sm"
        data-testid="voucher-show-tax-summary"
    >
        <div class="mb-2.5 flex items-center justify-between border-b border-border pb-2 text-xs text-muted-foreground">
            <span class="font-semibold uppercase tracking-wide text-foreground">
                Currency &amp; Tax Breakdown
            </span>
            <span>
                {{ currencyCode }}
                <template v-if="currencyCode !== 'ETB'">
                    · 1 {{ currencyCode }} = {{ exchangeRate }} ETB
                </template>
            </span>
        </div>

        <div class="space-y-2.5 text-[13px]">
            <div class="flex justify-between">
                <span class="text-muted-foreground">Base Amount</span>
                <span class="font-mono font-medium text-foreground">
                    {{ formatDecimalMoney(subtotalAmount) }} {{ currencyCode }}
                </span>
            </div>

            <!-- Itemized per-tax breakdown from actual tax records -->
            <div
                v-if="items.length > 0"
                class="overflow-hidden rounded-[4px] border border-border bg-card"
            >
                <table class="w-full text-[12px]">
                    <thead class="bg-muted/50 text-left text-[11px] uppercase text-muted-foreground">
                        <tr>
                            <th class="px-2.5 py-1.5 font-semibold">Tax</th>
                            <th class="px-2.5 py-1.5 text-right font-semibold">Rate</th>
                            <th class="px-2.5 py-1.5 text-right font-semibold">
                                Tax Amount ({{ currencyCode }})
                            </th>
                            <th
                                v-if="currencyCode !== 'ETB'"
                                class="px-2.5 py-1.5 text-right font-semibold"
                            >
                                ETB
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="item in items" :key="item.tax_id">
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
                                v-if="currencyCode !== 'ETB'"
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
                                {{ formatDecimalMoney(taxBreakdown?.total_tax_amount ?? '0.00') }}
                            </td>
                            <td
                                v-if="currencyCode !== 'ETB'"
                                class="px-2.5 py-1.5 text-right font-mono text-muted-foreground"
                            >
                                {{ formatDecimalMoney(taxBreakdown?.total_tax_etb ?? '0.00') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Fallback only if legacy props were passed without taxBreakdown items -->
            <template v-else-if="compareDecimal(vatAmount, 0) > 0 || compareDecimal(exciseAmount, 0) > 0 || compareDecimal(whtAmount, 0) > 0">
                <div v-if="compareDecimal(vatAmount, 0) > 0" class="flex justify-between">
                    <span class="text-muted-foreground">VAT</span>
                    <span class="font-mono">{{ formatDecimalMoney(vatAmount) }} {{ currencyCode }}</span>
                </div>
                <div v-if="compareDecimal(exciseAmount, 0) > 0" class="flex justify-between">
                    <span class="text-muted-foreground">Excise Tax</span>
                    <span class="font-mono">{{ formatDecimalMoney(exciseAmount) }} {{ currencyCode }}</span>
                </div>
                <div v-if="compareDecimal(whtAmount, 0) > 0" class="flex justify-between text-amber-700 dark:text-amber-400">
                    <span>WHT (3%) Deduction</span>
                    <span class="font-mono">-{{ formatDecimalMoney(whtAmount) }} {{ currencyCode }}</span>
                </div>
            </template>

            <div class="flex justify-between border-t border-border pt-2 font-semibold">
                <span>{{ modeLabel }} ({{ currencyCode }})</span>
                <span class="font-mono">
                    {{ formatDecimalMoney(totalAmount) }} {{ currencyCode }}
                </span>
            </div>

            <div class="flex justify-between font-semibold text-[#f08109]">
                <span>ETB Equivalent</span>
                <span class="font-mono">
                    {{ formatDecimalMoney(totalEtb) }} ETB
                </span>
            </div>
        </div>
    </div>
</template>
