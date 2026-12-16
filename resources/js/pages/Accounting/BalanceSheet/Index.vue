
<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { AlertCircle, ArrowUpRight, Calendar, CheckCircle2 } from '@lucide/vue';
import { computed } from 'vue';
import DrongoKpiStrip, { type KpiItem } from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoStatusBadge from '@/components/Accounting/DrongoStatusBadge.vue';
import { formatAmount } from '@/lib/accountingFormat';
import { dashboard } from '@/routes';
import AccountRows from '@/components/Accounting/AccountRows.vue';

interface AccountNode {
    id: number;
    code: string;
    name: string;
    type: string;
    is_group: boolean;
    is_active: boolean;
    balance: string;
    children: AccountNode[];
}

interface BalanceSheetReport {
    as_of_date: string;
    assets: AccountNode[];
    liabilities: AccountNode[];
    equity: AccountNode[];
    total_assets: string;
    total_liabilities: string;
    total_equity: string;
    total_revenue: string;
    total_expenses: string;
    current_earnings: string;
    total_liabilities_and_equity: string;
    difference: string;
    is_balanced: boolean;
}

const props = defineProps<{
    report: BalanceSheetReport;
    asOfDate: string;
}>();

const form = useForm({
    as_of_date: props.asOfDate,
});

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Assets',
        value: formatAmount(props.report.total_assets),
        suffix: 'ETB',
        tone: 'success',
        icon: ArrowUpRight,
    },
    {
        label: 'Total Liabilities',
        value: formatAmount(props.report.total_liabilities),
        suffix: 'ETB',
        tone: 'info',
    },
    {
        label: 'Total Equity',
        value: formatAmount(
            props.report.total_equity
        ),
        suffix: 'ETB',
        tone: 'info',
    },
    {
        label: 'Balance Sheet Status',
        value: props.report.is_balanced ? 'Balanced' : 'Not Balanced',
        tone: props.report.is_balanced ? 'success' : 'danger',
        valueTone: props.report.is_balanced ? 'success' : 'danger',
        icon: props.report.is_balanced ? CheckCircle2 : AlertCircle,
    },
]);

function filterReport() {
    form.get('/balance-sheet', {
        preserveState: true,
        preserveScroll: true,
    });
}

function formatSectionTitle(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1);
}
</script>

<template>
    <Head title="Balance Sheet" />

    <DrongoPageHeader
        title="Balance Sheet"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Balance Sheet' },
        ]"
    />

    <div class="mb-5 flex justify-center">
        <form
            class="flex w-full max-w-[460px] flex-col items-stretch gap-2.5 rounded-[6px] border border-border bg-card p-3 shadow-sm sm:flex-row sm:items-center"
            @submit.prevent="filterReport"
        >
            <div class="flex flex-1 items-center gap-2 rounded-[4px] border border-[#cccccc] bg-card px-3 py-1 dark:border-input">
                <Calendar class="size-4 shrink-0 text-[#606266]" />
                <label class="text-[12px] font-medium whitespace-nowrap text-[#606266] dark:text-muted-foreground">
                    As of
                </label>
                <input
                    v-model="form.as_of_date"
                    type="date"
                    required
                    class="h-[26px] w-full bg-transparent text-[13px] text-foreground focus:outline-none"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="h-[36px] cursor-pointer rounded-[4px] bg-[#f08109] px-5 text-[13px] font-medium whitespace-nowrap text-white transition-colors hover:bg-[#d97307] disabled:opacity-50"
            >
                {{ form.processing ? 'Loading...' : 'Generate Report' }}
            </button>
        </form>
    </div>

    <DrongoKpiStrip :items="kpiItems" />

    <div class="mb-5 rounded-[6px] border border-border bg-card p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[12px] text-muted-foreground">
                    Accounting equation
                </p>
                <p class="mt-1 text-[14px] font-semibold text-card-foreground">
                    Assets = Liabilities + Equity + Unclosed Earnings
                </p>
            </div>

            <DrongoStatusBadge
                :variant="report.is_balanced ? 'success' : 'danger'"
                :solid="!report.is_balanced"
            >
                {{ report.is_balanced ? 'Balanced' : 'Out of Balance' }}
            </DrongoStatusBadge>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 text-[13px] sm:grid-cols-3">
            <div>
                <p class="text-muted-foreground">Total Assets</p>
                <p class="mt-1 font-semibold tabular-nums">
                    {{ formatAmount(report.total_assets) }} ETB
                </p>
            </div>

            <div>
                <p class="text-muted-foreground">Liabilities + Equity + Earnings</p>
                <p class="mt-1 font-semibold tabular-nums">
                    {{ formatAmount(report.total_liabilities_and_equity) }} ETB
                </p>
            </div>

            <div>
                <p class="text-muted-foreground">Difference</p>
                <p
                    class="mt-1 font-semibold tabular-nums"
                    :class="report.is_balanced ? 'text-green-600' : 'text-red-600'"
                >
                    {{ formatAmount(report.difference) }} ETB
                </p>
            </div>
        </div>
    </div>

    <div class="space-y-5">
        <section
            v-for="section in [
                { key: 'assets', title: 'Assets', accounts: report.assets, total: report.total_assets },
                { key: 'liabilities', title: 'Liabilities', accounts: report.liabilities, total: report.total_liabilities },
                { key: 'equity', title: 'Equity', accounts: report.equity, total: report.total_equity },
            ]"
            :key="section.key"
            class="overflow-hidden rounded-[6px] border border-border bg-card"
        >
            <div class="border-b border-border bg-muted/30 px-5 py-3">
                <h2 class="text-[14px] font-bold text-card-foreground">
                    {{ section.title }}
                </h2>
            </div>

            <table class="w-full text-left text-[13px]">
                <thead>
                    <tr class="border-b border-border">
                        <th class="px-5 py-3 font-semibold text-muted-foreground">
                            Account Code
                        </th>
                        <th class="px-5 py-3 font-semibold text-muted-foreground">
                            Account Name
                        </th>
                        <th class="px-5 py-3 text-right font-semibold text-muted-foreground">
                            Balance (ETB)
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <template v-for="account in section.accounts" :key="account.id">
                        <AccountRows :account="account" :depth="0" />
                    </template>

                    <tr v-if="section.accounts.length === 0">
                        <td colspan="3" class="px-5 py-8 text-center text-muted-foreground">
                            No accounts available in this section.
                        </td>
                    </tr>
                </tbody>

                <tfoot>
                    <tr class="bg-muted/30 font-bold">
                        <td colspan="2" class="px-5 py-3 text-right">
                            Total {{ section.title }}
                        </td>
                        <td class="px-5 py-3 text-right tabular-nums">
                            {{ formatAmount(section.total) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </section>
    </div>

    <div class="mt-5 rounded-[6px] border border-border bg-card p-4">
        <h2 class="text-[14px] font-bold text-card-foreground">
            Unclosed Earnings
        </h2>
        <p class="mt-1 text-[12px] text-muted-foreground">
            Cumulative revenue less expenses from posted transactions through the report date.
        </p>
        <p class="mt-3 text-[18px] font-bold tabular-nums text-card-foreground">
            {{ formatAmount(report.current_earnings) }} ETB
        </p>
    </div>
</template>
