
<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowDownRight, ArrowUpRight, Calendar, TrendingUp, TrendingDown } from '@lucide/vue';
import { computed } from 'vue';
import DrongoKpiStrip, { type KpiItem } from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import AccountRows from '@/components/Accounting/AccountRows.vue';
import { formatAmount } from '@/lib/accountingFormat';
import { dashboard } from '@/routes';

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

interface IncomeStatementReport {
    start_date: string;
    end_date: string;
    revenue: AccountNode[];
    expenses: AccountNode[];
    total_revenue: string;
    total_expenses: string;
    net_income: string;
    is_profitable: boolean;
}

const props = defineProps<{
    report: IncomeStatementReport;
    startDate: string;
    endDate: string;
}>();

const form = useForm({
    start_date: props.startDate,
    end_date: props.endDate,
});

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Revenue',
        value: formatAmount(props.report.total_revenue),
        suffix: 'ETB',
        tone: 'success',
        icon: ArrowUpRight,
    },
    {
        label: 'Total Expenses',
        value: formatAmount(props.report.total_expenses),
        suffix: 'ETB',
        tone: 'info',
        icon: ArrowDownRight,
    },
    {
        label: props.report.is_profitable ? 'Net Profit' : 'Net Loss',
        value: formatAmount(props.report.net_income),
        suffix: 'ETB',
        tone: props.report.is_profitable ? 'success' : 'danger',
        icon: props.report.is_profitable ? TrendingUp : TrendingDown,
    },
]);

function filterReport() {
    form.get('/income-statement', {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Income Statement" />

    <DrongoPageHeader
        title="Income Statement"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Income Statement' },
        ]"
    />

    <!-- Reporting period filter -->
    <div class="mb-5 flex justify-center">
        <form
            class="flex w-full max-w-[650px] flex-col items-stretch gap-2.5 rounded-[6px] border border-border bg-card p-3 shadow-sm sm:flex-row sm:items-center"
            @submit.prevent="filterReport"
        >
            <div class="flex flex-1 items-center gap-2 rounded-[4px] border border-[#cccccc] bg-card px-3 py-1 dark:border-input">
                <Calendar class="size-4 shrink-0 text-[#606266]" />
                <label class="text-[12px] font-medium whitespace-nowrap text-[#606266] dark:text-muted-foreground">
                    From
                </label>
                <input
                    v-model="form.start_date"
                    type="date"
                    required
                    class="h-[26px] w-full bg-transparent text-[13px] text-foreground focus:outline-none"
                />
            </div>

            <div class="flex flex-1 items-center gap-2 rounded-[4px] border border-[#cccccc] bg-card px-3 py-1 dark:border-input">
                <Calendar class="size-4 shrink-0 text-[#606266]" />
                <label class="text-[12px] font-medium whitespace-nowrap text-[#606266] dark:text-muted-foreground">
                    To
                </label>
                <input
                    v-model="form.end_date"
                    type="date"
                    required
                    :min="form.start_date"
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

    <!-- Income statement summary -->
    <div class="mb-5 rounded-[6px] border border-border bg-card p-4">
        <div>
            <p class="text-[12px] text-muted-foreground">
                Financial performance
            </p>
            <p class="mt-1 text-[14px] font-semibold text-card-foreground">
                Revenue - Expenses = Net Income
            </p>
            <p class="mt-1 text-[12px] text-muted-foreground">
                Reporting period: {{ report.start_date }} to {{ report.end_date }}
            </p>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 text-[13px] sm:grid-cols-3">
            <div>
                <p class="text-muted-foreground">Total Revenue</p>
                <p class="mt-1 font-semibold tabular-nums">
                    {{ formatAmount(report.total_revenue) }} ETB
                </p>
            </div>

            <div>
                <p class="text-muted-foreground">Total Expenses</p>
                <p class="mt-1 font-semibold tabular-nums">
                    {{ formatAmount(report.total_expenses) }} ETB
                </p>
            </div>

            <div>
                <p class="text-muted-foreground">
                    {{ report.is_profitable ? 'Net Profit' : 'Net Loss' }}
                </p>
                <p
                    class="mt-1 font-semibold tabular-nums"
                    :class="report.is_profitable ? 'text-green-600' : 'text-red-600'"
                >
                    {{ formatAmount(report.net_income) }} ETB
                </p>
            </div>
        </div>
    </div>

    <!-- Revenue and expense account sections -->
    <div class="space-y-5">
        <section
            v-for="section in [
                {
                    key: 'revenue',
                    title: 'Revenue',
                    accounts: report.revenue,
                    total: report.total_revenue,
                },
                {
                    key: 'expenses',
                    title: 'Expenses',
                    accounts: report.expenses,
                    total: report.total_expenses,
                },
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
                            Amount (ETB)
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <template
                        v-for="account in section.accounts"
                        :key="account.id"
                    >
                        <AccountRows :account="account" :depth="0" />
                    </template>

                    <tr v-if="section.accounts.length === 0">
                        <td
                            colspan="3"
                            class="px-5 py-8 text-center text-muted-foreground"
                        >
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

    <!-- Net income calculation -->
    <div class="mt-5 rounded-[6px] border border-border bg-card p-4">
        <h2 class="text-[14px] font-bold text-card-foreground">
            Net Income Calculation
        </h2>

        <div class="mt-3 space-y-3 text-[13px]">
            <div class="flex items-center justify-between gap-3">
                <span class="text-muted-foreground">Total Revenue</span>
                <span class="font-semibold tabular-nums">
                    {{ formatAmount(report.total_revenue) }} ETB
                </span>
            </div>

            <div class="flex items-center justify-between gap-3">
                <span class="text-muted-foreground">Less: Total Expenses</span>
                <span class="font-semibold tabular-nums">
                    ({{ formatAmount(report.total_expenses) }}) ETB
                </span>
            </div>

            <div class="border-t border-border pt-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-bold text-card-foreground">
                        {{ report.is_profitable ? 'Net Profit' : 'Net Loss' }}
                    </span>
                    <span
                        class="text-[18px] font-bold tabular-nums"
                        :class="report.is_profitable ? 'text-green-600' : 'text-red-600'"
                    >
                        {{ formatAmount(report.net_income) }} ETB
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
