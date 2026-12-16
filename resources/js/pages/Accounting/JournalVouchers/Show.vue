
<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    CheckCircle2,
    Scale,
} from '@lucide/vue';
import { computed } from 'vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoStatusBadge from '@/components/Accounting/DrongoStatusBadge.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import VoucherShowTaxSummary from '@/components/Accounting/VoucherShowTaxSummary.vue';
import { formatAmount, formatDisplayDate } from '@/lib/accountingFormat';
import { dashboard } from '@/routes';
import type { TaxBreakdownSummary } from '@/types/accounting';

interface VoucherLineTaxItem {
    id: number;
    tax_code: string;
    tax_name: string;
    tax_category: string;
    direction: string;
    rate: string | null;
    tax_amount: string;
    tax_amount_etb: string;
}

interface VoucherLine {
    id: number;
    line_number: number;
    description: string | null;
    debit_currency?: string;
    credit_currency?: string;
    debit: string;
    credit: string;
    taxes?: VoucherLineTaxItem[];
    account: {
        id: number;
        code: string;
        name: string;
        type: string;
    };
}

interface JournalEntry {
    id: number;
    entry_number: string;
}

interface JournalVoucher {
    id: number;
    voucher_number: string;
    voucher_date: string;
    reference_number: string | null;
    narration: string | null;
    currency_code?: string;
    exchange_rate?: string;
    total_debit_currency?: string;
    total_credit_currency?: string;
    total_debit_etb?: string;
    total_credit_etb?: string;
    status: string;
    journal_entry_id: number | null;
    journal_entry: JournalEntry | null;
    posted_at: string | null;
    creator: {
        name: string;
    } | null;
    poster: {
        name: string;
    } | null;
    lines: VoucherLine[];
}

const props = defineProps<{
    voucher: JournalVoucher;
    taxBreakdown?: TaxBreakdownSummary | null;
}>();

const form = useForm({});

const totalDebit = computed(() => {
    if (
        props.voucher.total_debit_etb !== undefined &&
        props.voucher.total_debit_etb !== null &&
        Number(props.voucher.total_debit_etb) > 0
    ) {
        return Number(props.voucher.total_debit_etb);
    }

    return props.voucher.lines.reduce(
        (sum, line) => sum + Number(line.debit || 0),
        0,
    );
});

const totalCredit = computed(() => {
    if (
        props.voucher.total_credit_etb !== undefined &&
        props.voucher.total_credit_etb !== null &&
        Number(props.voucher.total_credit_etb) > 0
    ) {
        return Number(props.voucher.total_credit_etb);
    }

    return props.voucher.lines.reduce(
        (sum, line) => sum + Number(line.credit || 0),
        0,
    );
});

const balanceDifference = computed(
    () => totalDebit.value - totalCredit.value,
);

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Debit',
        value: formatAmount(totalDebit.value),
        suffix: 'ETB',
        tone: 'success',
        icon: ArrowUpRight,
    },
    {
        label: 'Total Credit',
        value: formatAmount(totalCredit.value),
        suffix: 'ETB',
        tone: 'info',
        icon: ArrowDownRight,
    },
    {
        label: 'Balance Difference',
        value: formatAmount(balanceDifference.value),
        suffix: 'ETB',
        tone: Math.abs(balanceDifference.value) < 0.005
            ? 'success'
            : 'danger',
        valueTone: Math.abs(balanceDifference.value) < 0.005
            ? 'success'
            : 'danger',
        icon: Scale,
    },
]);

function postVoucher() {
    form.post(`/journal-vouchers/${props.voucher.id}/post`);
}
</script>

<template>
    <Head :title="`Journal Voucher ${voucher.voucher_number}`" />

    <DrongoPageHeader
        :title="voucher.voucher_number"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Journal Vouchers', href: '/journal-vouchers' },
            { title: voucher.voucher_number },
        ]"
    >
        <template #actions>
            <DrongoStatusBadge
                :variant="voucher.status === 'posted' ? 'success' : 'warning'"
            >
                {{ voucher.status.toUpperCase() }}
            </DrongoStatusBadge>

            <Link
                href="/journal-vouchers"
                class="inline-flex h-[34px] items-center gap-1.5 rounded-[4px] border border-[#dcdfe6] bg-card px-3.5 text-[13px] font-medium text-[#606266] transition-colors hover:bg-muted dark:border-border dark:text-foreground"
            >
                <ArrowLeft class="size-3.5" />
                <span>Back</span>
            </Link>

            <button
                v-if="voucher.status === 'draft'"
                type="button"
                :disabled="form.processing"
                class="inline-flex h-[34px] cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#10b981] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#059669] disabled:opacity-50"
                @click="postVoucher"
            >
                <CheckCircle2 class="size-3.5" />
                <span>
                    {{ form.processing ? 'Posting...' : 'Post Journal Voucher' }}
                </span>
            </button>
        </template>
    </DrongoPageHeader>

    <DrongoKpiStrip :items="kpiItems" />

    <div class="space-y-5">
        <!-- Voucher Information -->
        <section
            class="rounded-[6px] border border-border bg-card p-5 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
        >
            <h2 class="mb-4 text-[17px] font-medium text-card-foreground">
                Voucher Information
            </h2>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground">
                        Voucher Date
                    </p>
                    <p class="mt-1 text-[13px] font-medium text-card-foreground">
                        {{ formatDisplayDate(voucher.voucher_date) }}
                    </p>
                </div>

                <div>
                    <p class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground">
                        Reference Number
                    </p>
                    <p class="mt-1 text-[13px] font-medium text-card-foreground">
                        {{ voucher.reference_number || '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground">
                        Currency &amp; Exchange Rate
                    </p>
                    <p class="mt-1 text-[13px] font-medium text-card-foreground">
                        {{ voucher.currency_code ?? 'ETB' }}
                        <template v-if="(voucher.currency_code ?? 'ETB') !== 'ETB'">
                            (1 {{ voucher.currency_code }} = {{ voucher.exchange_rate }} ETB)
                        </template>
                    </p>
                </div>

                <div>
                    <p class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground">
                        Created By
                    </p>
                    <p class="mt-1 text-[13px] font-medium text-card-foreground">
                        {{ voucher.creator?.name || '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground">
                        Posted By
                    </p>
                    <p class="mt-1 text-[13px] font-medium text-card-foreground">
                        {{ voucher.poster?.name || '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground">
                        Posted At
                    </p>
                    <p class="mt-1 text-[13px] font-medium text-card-foreground">
                        {{
                            voucher.posted_at
                                ? formatDisplayDate(voucher.posted_at)
                                : 'Not posted'
                        }}
                    </p>
                </div>

                <div>
                    <p class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground">
                        Generated Journal Entry
                    </p>

                    <Link
                        v-if="voucher.journal_entry"
                        :href="`/journal-entries/${voucher.journal_entry.id}`"
                        class="mt-1 inline-block text-[13px] font-medium text-[#f08109] hover:underline"
                    >
                        {{ voucher.journal_entry.entry_number }}
                    </Link>

                    <p
                        v-else
                        class="mt-1 text-[13px] text-card-foreground"
                    >
                        Not generated
                    </p>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground">
                        Narration
                    </p>
                    <p class="mt-1 text-[13px] text-card-foreground">
                        {{ voucher.narration || '-' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Voucher Accounting Lines -->
        <DrongoTableCard :searchable="false">
            <template #toolbar-left>
                <div>
                    <h2 class="text-[17px] font-medium text-card-foreground">
                        Journal Voucher Lines
                    </h2>

                    <p class="text-[12px] text-[#606266] dark:text-muted-foreground">
                        Debit and credit accounts recorded in this voucher.
                    </p>
                </div>
            </template>

            <table class="w-full min-w-[700px] text-left text-[13px]">
                <thead>
                    <tr class="border-y border-[#ebeef5] dark:border-border">
                        <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                            Account Code
                        </th>

                        <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                            Account Name
                        </th>

                        <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                            Description
                        </th>

                        <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                            Taxes
                        </th>

                        <th class="px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground">
                            Debit (ETB)
                        </th>

                        <th class="px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground">
                            Credit (ETB)
                        </th>

                        <th
                            v-if="(voucher.currency_code ?? 'ETB') !== 'ETB'"
                            class="px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Original ({{ voucher.currency_code }})
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="line in voucher.lines"
                        :key="line.id"
                        class="border-b border-[#ebeef5] transition-colors hover:bg-[#f9fafb] dark:border-border dark:hover:bg-muted/40"
                    >
                        <td class="px-4 py-3 font-mono font-medium text-card-foreground">
                            {{ line.account.code }}
                        </td>

                        <td class="px-4 py-3 font-medium text-card-foreground">
                            {{ line.account.name }}
                        </td>

                        <td class="px-4 py-3 text-[#606266] dark:text-muted-foreground">
                            {{ line.description || '-' }}
                        </td>

                        <td class="px-4 py-3">
                            <div
                                v-if="line.taxes && line.taxes.length"
                                class="space-y-0.5 text-[11px]"
                            >
                                <div
                                    v-for="t in line.taxes"
                                    :key="t.id"
                                    class="font-mono whitespace-nowrap"
                                    :class="
                                        t.direction === 'deduct'
                                            ? 'text-[#f08109]'
                                            : 'text-foreground'
                                    "
                                >
                                    {{ t.tax_name }}:
                                    {{ t.direction === 'deduct' ? '-' : ''
                                    }}{{ formatAmount(t.tax_amount) }}
                                </div>
                            </div>
                            <span v-else class="text-[#909399]">-</span>
                        </td>

                        <td class="px-4 py-3 text-right text-card-foreground tabular-nums">
                            {{ formatAmount(line.debit) }}
                        </td>

                        <td class="px-4 py-3 text-right text-card-foreground tabular-nums">
                            {{ formatAmount(line.credit) }}
                        </td>

                        <td
                            v-if="(voucher.currency_code ?? 'ETB') !== 'ETB'"
                            class="px-4 py-3 text-right font-mono text-xs text-muted-foreground tabular-nums"
                        >
                            <span v-if="Number(line.debit_currency || 0) > 0">
                                DR {{ formatAmount(line.debit_currency || 0) }}
                            </span>
                            <span v-else-if="Number(line.credit_currency || 0) > 0">
                                CR {{ formatAmount(line.credit_currency || 0) }}
                            </span>
                            <span v-else>-</span>
                        </td>
                    </tr>
                </tbody>

                <tfoot>
                    <tr class="bg-[#f9fafb] font-bold text-card-foreground dark:bg-muted/30">
                        <td colspan="4" class="px-4 py-3.5 text-right">
                            Total (ETB)
                        </td>

                        <td class="px-4 py-3.5 text-right tabular-nums">
                            {{ formatAmount(totalDebit) }}
                        </td>

                        <td class="px-4 py-3.5 text-right tabular-nums">
                            {{ formatAmount(totalCredit) }}
                        </td>

                        <td
                            v-if="(voucher.currency_code ?? 'ETB') !== 'ETB'"
                            class="px-4 py-3.5 text-right font-mono text-xs tabular-nums"
                        >
                            {{ formatAmount(voucher.total_debit_currency || 0) }} {{ voucher.currency_code }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </DrongoTableCard>

        <section
            v-if="taxBreakdown && taxBreakdown.items.length > 0"
            class="rounded-[6px] border border-border bg-card p-5 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
        >
            <h2 class="mb-3 text-[17px] font-medium text-card-foreground">
                Tax Breakdown ({{ voucher.currency_code ?? 'ETB' }})
            </h2>
            <VoucherShowTaxSummary
                :currency-code="voucher.currency_code"
                :exchange-rate="voucher.exchange_rate"
                :subtotal-amount="voucher.total_debit_currency"
                :total-amount="voucher.total_debit_currency"
                :total-etb="voucher.total_debit_etb"
                :tax-breakdown="taxBreakdown"
                mode-label="Total Voucher Balance"
            />
        </section>
    </div>
</template>
