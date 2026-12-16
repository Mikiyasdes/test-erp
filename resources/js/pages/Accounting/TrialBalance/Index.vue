<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowDownRight,
    ArrowUpRight,
    Calendar,
    CheckCircle2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoStatusBadge from '@/components/Accounting/DrongoStatusBadge.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import { formatAmount } from '@/lib/accountingFormat';
import { dashboard } from '@/routes';
import trialBalanceRoutes from '@/routes/trial-balance';

interface Account {
    id: number;
    code: string;
    name: string;
    type: string;
    debit: string;
    credit: string;
}

const filterTypeOptions = [
    { value: 'all', label: 'All Types' },
    { value: 'asset', label: 'Asset' },
    { value: 'liability', label: 'Liability' },
    { value: 'equity', label: 'Equity' },
    { value: 'revenue', label: 'Revenue' },
    { value: 'expense', label: 'Expense' },
];

const props = defineProps<{
    accounts: Account[];
    asOfDate: string;
    totalDebit: string;
    totalCredit: string;
    isBalanced: boolean;
}>();

const form = useForm({
    as_of_date: props.asOfDate,
});

const search = ref('');
const selectedType = ref('all');

const filteredAccounts = computed(() => {
    const q = search.value.trim().toLowerCase();

    return props.accounts.filter((account) => {
        const matchesType =
            selectedType.value === 'all' || account.type === selectedType.value;
        if (!matchesType) {
            return false;
        }

        if (!q) {
            return true;
        }

        return (
            account.code.toLowerCase().includes(q) ||
            account.name.toLowerCase().includes(q) ||
            account.type.toLowerCase().includes(q)
        );
    });
});

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Debit',
        value: formatAmount(props.totalDebit),
        suffix: 'ETB',
        tone: 'success',
        icon: ArrowUpRight,
    },
    {
        label: 'Total Credit',
        value: formatAmount(props.totalCredit),
        suffix: 'ETB',
        tone: 'info',
        icon: ArrowDownRight,
    },
    {
        label: 'Trial Balance Status',
        value: props.isBalanced ? 'Balanced' : 'Not Balanced',
        tone: props.isBalanced ? 'success' : 'danger',
        valueTone: props.isBalanced ? 'success' : 'danger',
        icon: props.isBalanced ? CheckCircle2 : AlertCircle,
    },
]);

function filterReport() {
    form.get(trialBalanceRoutes.index.url(), {
        preserveState: true,
        preserveScroll: true,
    });
}

function formatType(type: string): string {
    return type.charAt(0).toUpperCase() + type.slice(1);
}
</script>

<template>
    <Head title="Trial Balance" />

    <DrongoPageHeader
        title="Trial Balance"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Trial Balance' },
        ]"
    />

    <!-- Centered Date Picker Bar (Matching DrongoERP Report Date Bar) -->
    <div class="mb-5 flex justify-center">
        <form
            class="flex w-full max-w-[460px] flex-col items-stretch gap-2.5 rounded-[6px] border border-border bg-card p-3 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)] sm:flex-row sm:items-center"
            @submit.prevent="filterReport"
        >
            <div
                class="flex flex-1 items-center gap-2 rounded-[4px] border border-[#cccccc] bg-card px-3 py-1 dark:border-input"
            >
                <Calendar class="size-4 shrink-0 text-[#606266]" />
                <label
                    class="text-[12px] font-medium whitespace-nowrap text-[#606266] dark:text-muted-foreground"
                >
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

    <DrongoTableCard
        v-model:search="search"
        search-placeholder="Search this table"
    >
        <template #toolbar-left>
            <div class="w-[170px]">
                <SearchableSelect
                    v-model="selectedType"
                    :options="filterTypeOptions"
                    aria-label="Filter by account type"
                    search-placeholder="Search type..."
                    trigger-class="h-[32px] border-[#dcdfe6] bg-card px-2.5 text-[13px] text-[#606266] dark:border-input dark:text-foreground"
                />
            </div>
        </template>

        <template #toolbar-right>
            <DrongoStatusBadge
                :variant="isBalanced ? 'success' : 'danger'"
                :solid="!isBalanced"
            >
                As of {{ asOfDate }} ·
                {{ isBalanced ? 'Balanced' : 'Unbalanced' }}
            </DrongoStatusBadge>
        </template>

        <table class="w-full min-w-[740px] text-left text-[13px]">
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
                        Account Type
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
                    v-for="account in filteredAccounts"
                    :key="account.id"
                    class="border-b border-[#ebeef5] transition-colors hover:bg-[#f9fafb] dark:border-border dark:hover:bg-muted/40"
                >
                    <td
                        class="px-4 py-3 font-mono font-medium text-card-foreground"
                    >
                        {{ account.code }}
                    </td>
                    <td class="px-4 py-3 text-card-foreground">
                        {{ account.name }}
                    </td>
                    <td
                        class="px-4 py-3 text-[#606266] dark:text-muted-foreground"
                    >
                        {{ formatType(account.type) }}
                    </td>
                    <td
                        class="px-4 py-3 text-right text-card-foreground tabular-nums"
                    >
                        {{ formatAmount(account.debit) }}
                    </td>
                    <td
                        class="px-4 py-3 text-right text-card-foreground tabular-nums"
                    >
                        {{ formatAmount(account.credit) }}
                    </td>
                </tr>

                <tr v-if="filteredAccounts.length === 0">
                    <td
                        colspan="5"
                        class="px-5 py-10 text-center text-[13px] text-[#909399]"
                    >
                        No data for table
                    </td>
                </tr>
            </tbody>

            <tfoot>
                <tr
                    class="bg-[#f9fafb] font-bold text-card-foreground dark:bg-muted/30"
                >
                    <td colspan="3" class="px-4 py-3.5 text-right">TOTAL</td>
                    <td class="px-4 py-3.5 text-right tabular-nums">
                        {{ formatAmount(totalDebit) }}
                    </td>
                    <td class="px-4 py-3.5 text-right tabular-nums">
                        {{ formatAmount(totalCredit) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </DrongoTableCard>
</template>
