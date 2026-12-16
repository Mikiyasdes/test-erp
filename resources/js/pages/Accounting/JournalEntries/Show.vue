<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    CheckCircle2,
    Pencil,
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
import journalEntriesRoutes from '@/routes/journal-entries';
import type { TaxBreakdownSummary } from '@/types/accounting';

interface JournalLineTax {
    id: number;
    code: string;
    name: string;
    tax_category: string;
    calculation_type: string;
    rate: string | null;
    direction: string;
}

interface JournalLine {
    id: number;
    line_number: number;
    description: string | null;
    debit: string;
    credit: string;
    tax?: JournalLineTax | null;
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
    entry_date: string;
    reference: string | null;
    description: string | null;
    currency_code?: string;
    exchange_rate?: string;
    status: string;
    total_debit: string;
    total_credit: string;
    posted_at: string | null;
    reverses_entry_id: number | null;
    reversal: {
        id: number;
        entry_number: string;
    } | null;
    reversed_entry: {
        id: number;
        entry_number: string;
    } | null;
    creator: {
        name: string;
    } | null;
    poster: {
        name: string;
    } | null;
    lines: JournalLine[];
}

interface SourceVoucherMeta {
    type_label: string;
    number: string;
    url: string;
    currency_code?: string;
    exchange_rate?: string;
    subtotal_amount?: string;
    total_amount?: string;
    total_etb?: string;
}

const props = defineProps<{
    entry: JournalEntry;
    sourceVoucher?: SourceVoucherMeta | null;
    taxBreakdown?: TaxBreakdownSummary | null;
}>();

function formatTaxRate(tax: JournalLineTax): string {
    if (tax.calculation_type === 'manual_amount') {
        return 'Manual';
    }
    const clean = (tax.rate ?? '0').replace(/\.?0+$/, '') || '0';
    return `${clean}%`;
}

const page = usePage();
const flashSuccess = computed(
    () => (page.props.flash as { success?: string | null } | undefined)?.success,
);

const form = useForm({});

const balanceDifference = computed(
    () => Number(props.entry.total_debit) - Number(props.entry.total_credit),
);

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Debit',
        value: formatAmount(props.entry.total_debit),
        suffix: 'ETB',
        tone: 'success',
        icon: ArrowUpRight,
    },
    {
        label: 'Total Credit',
        value: formatAmount(props.entry.total_credit),
        suffix: 'ETB',
        tone: 'info',
        icon: ArrowDownRight,
    },
    {
        label: 'Balance Difference',
        value: formatAmount(balanceDifference.value),
        suffix: 'ETB',
        tone: Math.abs(balanceDifference.value) < 0.005 ? 'success' : 'danger',
        valueTone:
            Math.abs(balanceDifference.value) < 0.005 ? 'success' : 'danger',
        icon: Scale,
    },
]);

function postEntry() {
    form.post(journalEntriesRoutes.post.url(props.entry.id));
}
</script>

<template>
    <Head :title="`Journal Entry ${entry.entry_number}`" />

    <DrongoPageHeader
        :title="entry.entry_number"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Journal Entries', href: journalEntriesRoutes.index() },
            { title: entry.entry_number },
        ]"
    >
        <template #actions>
            <DrongoStatusBadge
                :variant="entry.status === 'posted' ? 'success' : 'warning'"
            >
                {{ entry.status.toUpperCase() }}
            </DrongoStatusBadge>

            <Link
                :href="journalEntriesRoutes.index()"
                class="inline-flex h-[34px] items-center gap-1.5 rounded-[4px] border border-[#dcdfe6] bg-card px-3.5 text-[13px] font-medium text-[#606266] transition-colors hover:bg-muted dark:border-border dark:text-foreground"
            >
                <ArrowLeft class="size-3.5" />
                <span>Back</span>
            </Link>

            <button
                v-if="entry.status === 'draft'"
                type="button"
                :disabled="form.processing"
                class="inline-flex h-[34px] cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#10b981] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#059669] disabled:opacity-50"
                @click="postEntry"
            >
                <CheckCircle2 class="size-3.5" />
                <span>{{
                    form.processing ? 'Posting...' : 'Post Journal Entry'
                }}</span>
            </button>

            <Link
                :href="`/journal-entries/${entry.id}/edit`"
                class="inline-flex h-[34px] items-center gap-1.5 rounded-[4px] bg-[#f08109] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307]"
            >
                <Pencil class="size-3.5" />
                <span>Edit Entry</span>
            </Link>
        </template>
    </DrongoPageHeader>

    <div
        v-if="flashSuccess"
        class="mb-4 flex items-center gap-2 rounded-[6px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-200"
    >
        <CheckCircle2 class="size-4 shrink-0" />
        <span>{{ flashSuccess }}</span>
    </div>

    <DrongoKpiStrip :items="kpiItems" />

    <div class="space-y-5">
        <!-- Entry Metadata Card -->
        <section
            class="rounded-[6px] border border-border bg-card p-5 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
        >
            <h2 class="mb-4 text-[17px] font-medium text-card-foreground">
                Entry Information
            </h2>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Entry Date
                    </p>
                    <p
                        class="mt-1 text-[13px] font-medium text-card-foreground"
                    >
                        {{ formatDisplayDate(entry.entry_date) }}
                    </p>
                </div>

                <div>
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Reference
                    </p>
                    <p
                        class="mt-1 text-[13px] font-medium text-card-foreground"
                    >
                        {{ entry.reference || '-' }}
                    </p>
                </div>

                <div>
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Created By
                    </p>
                    <p
                        class="mt-1 text-[13px] font-medium text-card-foreground"
                    >
                        {{ entry.creator?.name || '-' }}
                    </p>
                </div>

                <div>
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Posted By
                    </p>
                    <p
                        class="mt-1 text-[13px] font-medium text-card-foreground"
                    >
                        {{ entry.poster?.name || '-' }}
                    </p>
                </div>

                <div>
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Posted At
                    </p>
                    <p
                        class="mt-1 text-[13px] font-medium text-card-foreground"
                    >
                        {{
                            entry.posted_at
                                ? formatDisplayDate(entry.posted_at)
                                : 'Not posted'
                        }}
                    </p>
                </div>

                <div v-if="entry.reversal">
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Reversed By
                    </p>
                    <Link
                        :href="journalEntriesRoutes.show(entry.reversal.id)"
                        class="mt-1 inline-block text-[13px] font-medium text-[#f08109] hover:underline"
                    >
                        {{ entry.reversal.entry_number }}
                    </Link>
                </div>

                <div v-if="entry.reversed_entry">
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Reverses Entry
                    </p>
                    <Link
                        :href="
                            journalEntriesRoutes.show(entry.reversed_entry.id)
                        "
                        class="mt-1 inline-block text-[13px] font-medium text-[#f08109] hover:underline"
                    >
                        {{ entry.reversed_entry.entry_number }}
                    </Link>
                </div>

                <div v-if="sourceVoucher">
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Source Voucher
                    </p>
                    <Link
                        :href="sourceVoucher.url"
                        class="mt-1 inline-block text-[13px] font-medium text-[#f08109] hover:underline"
                    >
                        {{ sourceVoucher.type_label }} · {{ sourceVoucher.number }}
                    </Link>
                </div>

                <div>
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Transaction Currency
                    </p>
                    <p
                        class="mt-1 text-[13px] font-medium text-card-foreground"
                    >
                        {{ entry.currency_code ?? 'ETB' }}
                        <template v-if="(entry.currency_code ?? 'ETB') !== 'ETB'">
                            (1 {{ entry.currency_code }} = {{ entry.exchange_rate }} ETB)
                        </template>
                    </p>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <p
                        class="text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                    >
                        Description
                    </p>
                    <p class="mt-1 text-[13px] text-card-foreground">
                        {{ entry.description || '-' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Accounting Lines Table -->
        <DrongoTableCard :searchable="false">
            <template #toolbar-left>
                <div>
                    <h2 class="text-[17px] font-medium text-card-foreground">
                        Accounting Lines
                    </h2>
                    <p
                        class="text-[12px] text-[#606266] dark:text-muted-foreground"
                    >
                        Accounts affected by this journal entry.
                    </p>
                </div>
            </template>

            <table class="w-full min-w-[700px] text-left text-[13px]">
                <thead>
                    <tr class="border-y border-[#ebeef5] dark:border-border">
                        <th
                            class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Account Code
                        </th>
                        <th
                            class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Account Name
                        </th>
                        <th
                            class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Tax
                        </th>
                        <th
                            class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Description
                        </th>
                        <th
                            class="px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Debit (ETB)
                        </th>
                        <th
                            class="px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Credit (ETB)
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="line in entry.lines"
                        :key="line.id"
                        class="border-b border-[#ebeef5] transition-colors hover:bg-[#f9fafb] dark:border-border dark:hover:bg-muted/40"
                    >
                        <td
                            class="px-4 py-3 font-mono font-medium text-card-foreground"
                        >
                            {{ line.account.code }}
                        </td>
                        <td class="px-4 py-3 font-medium text-card-foreground">
                            {{ line.account.name }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                v-if="line.tax"
                                class="inline-flex items-center gap-1 rounded-[4px] border px-2 py-0.5 text-[11px] font-medium"
                                :class="
                                    line.tax.direction === 'deduct'
                                        ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200'
                                        : 'border-sky-300 bg-sky-50 text-sky-800 dark:border-sky-700 dark:bg-sky-950/40 dark:text-sky-200'
                                "
                            >
                                <span>{{ line.tax.name }}</span>
                                <span class="opacity-75">({{ formatTaxRate(line.tax) }})</span>
                            </span>
                            <span v-else class="text-[#909399]">—</span>
                        </td>
                        <td
                            class="px-4 py-3 text-[#606266] dark:text-muted-foreground"
                        >
                            {{ line.description || '-' }}
                        </td>
                        <td
                            class="px-4 py-3 text-right text-card-foreground tabular-nums"
                        >
                            {{ formatAmount(line.debit) }}
                        </td>
                        <td
                            class="px-4 py-3 text-right text-card-foreground tabular-nums"
                        >
                            {{ formatAmount(line.credit) }}
                        </td>
                    </tr>
                </tbody>

                <tfoot>
                    <tr
                        class="bg-[#f9fafb] font-bold text-card-foreground dark:bg-muted/30"
                    >
                        <td colspan="4" class="px-4 py-3.5 text-right">
                            Total
                        </td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            {{ formatAmount(entry.total_debit) }}
                        </td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            {{ formatAmount(entry.total_credit) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </DrongoTableCard>

        <!-- Source Voucher Tax Breakdown (itemized per tax record) -->
        <section
            v-if="taxBreakdown && taxBreakdown.items.length > 0 && sourceVoucher"
            class="rounded-[6px] border border-border bg-card p-5 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
        >
            <h2 class="mb-3 text-[17px] font-medium text-card-foreground">
                Source Voucher Tax Breakdown ({{ sourceVoucher.number }})
            </h2>
            <VoucherShowTaxSummary
                :currency-code="sourceVoucher.currency_code"
                :exchange-rate="sourceVoucher.exchange_rate"
                :subtotal-amount="sourceVoucher.subtotal_amount"
                :total-amount="sourceVoucher.total_amount"
                :total-etb="sourceVoucher.total_etb"
                :tax-breakdown="taxBreakdown"
                mode-label="Voucher Net Total"
            />
        </section>
    </div>
</template>
