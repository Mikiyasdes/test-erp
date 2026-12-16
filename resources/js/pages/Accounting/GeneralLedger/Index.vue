<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    BookMarked,
    CalendarRange,
    Filter,
    TrendingDown,
    TrendingUp,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import DrongoFilterDrawer from '@/components/Accounting/DrongoFilterDrawer.vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import { formatShortDate } from '@/lib/accountingFormat';
import { addDecimal, formatDecimalMoney } from '@/lib/decimalMoney';
import { dashboard } from '@/routes';
import generalLedgerRoutes from '@/routes/general-ledger';
import journalEntriesRoutes from '@/routes/journal-entries';

interface Account {
    id: number;
    code: string;
    name: string;
    type: string;
    is_active: boolean;
}

interface Transaction {
    id: number;
    journal_entry_id: number;
    account_id?: number;
    account_code?: string;
    account_name?: string;
    date: string;
    entry_number: string;
    description: string | null;
    debit: string;
    credit: string;
    balance: string;
}

interface AccountLedgerGroup {
    account_id: number;
    account_code: string;
    account_name: string;
    account_type: string;
    is_active: boolean;
    normal_balance: 'debit' | 'credit';
    opening_balance: string;
    period_debit: string;
    period_credit: string;
    closing_balance: string;
    transactions: Transaction[];
}

interface AllAccountsLedgerPaginator {
    data: AccountLedgerGroup[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface AllAccountsSummary {
    account_count: number;
    transaction_count: number;
    total_debit: string;
    total_credit: string;
}

interface TaxFilterOption {
    id: number;
    code: string;
    name: string;
    tax_category: string;
    rate: string | null;
    direction: string;
    is_active: boolean;
}

const props = defineProps<{
    accounts: Account[];
    taxes?: TaxFilterOption[];
    taxId?: number | null;
    transactions: Transaction[];
    selectedAccountId: number;
    accountFilter?: string;
    mode?: 'empty' | 'single' | 'all';
    startDate: string | null;
    endDate: string | null;
    openingBalance: string;
    closingBalance: string;
    allAccountsLedger?: AllAccountsLedgerPaginator | null;
    allAccountsSummary?: AllAccountsSummary | null;
}>();

const search = ref('');
const filterDrawerOpen = ref(false);

const form = useForm({
    account_id:
        props.accountFilter ||
        (props.selectedAccountId ? String(props.selectedAccountId) : ''),
    tax_id: props.taxId ? String(props.taxId) : '',
    start_date: props.startDate ?? '',
    end_date: props.endDate ?? '',
});

watch(
    () => [
        props.accountFilter,
        props.selectedAccountId,
        props.taxId,
        props.startDate,
        props.endDate,
    ],
    () => {
        form.account_id =
            props.accountFilter ||
            (props.selectedAccountId ? String(props.selectedAccountId) : '');
        form.tax_id = props.taxId ? String(props.taxId) : '';
        form.start_date = props.startDate ?? '';
        form.end_date = props.endDate ?? '';
    },
);

const selectedTax = computed(() =>
    (props.taxes ?? []).find((t) => String(t.id) === form.tax_id),
);

const accountFilterOptions = computed(() => [
    { value: 'all', label: 'All Accounts', sublabel: 'Show all ledger accounts' },
    ...props.accounts.map((account) => ({
        value: String(account.id),
        label: `${account.code} - ${account.name}${account.is_active ? '' : ' (Inactive)'}`,
        sublabel: account.type,
    })),
]);

const taxFilterOptions = computed(() =>
    (props.taxes ?? []).map((tax) => ({
        value: String(tax.id),
        label: tax.name,
        sublabel: tax.code,
    })),
);

const currentMode = computed<'empty' | 'single' | 'all'>(() => {
    if (props.mode) {
        return props.mode;
    }

    if (props.accountFilter === 'all') {
        return 'all';
    }

    return props.selectedAccountId ? 'single' : 'empty';
});

const selectedAccount = computed(() =>
    props.accounts.find((a) => a.id === props.selectedAccountId),
);

const filteredTransactions = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) {
        return props.transactions;
    }

    return props.transactions.filter(
        (tx) =>
            tx.entry_number.toLowerCase().includes(q) ||
            (tx.description?.toLowerCase().includes(q) ?? false) ||
            tx.date.toLowerCase().includes(q),
    );
});

const filteredAccountGroups = computed<AccountLedgerGroup[]>(() => {
    const groups = props.allAccountsLedger?.data ?? [];
    const q = search.value.trim().toLowerCase();
    if (!q) {
        return groups;
    }

    return groups
        .map((group) => {
            const groupMatches =
                group.account_code.toLowerCase().includes(q) ||
                group.account_name.toLowerCase().includes(q) ||
                group.account_type.toLowerCase().includes(q);

            if (groupMatches) {
                return group;
            }

            const matchingTransactions = group.transactions.filter(
                (tx) =>
                    tx.entry_number.toLowerCase().includes(q) ||
                    (tx.description?.toLowerCase().includes(q) ?? false) ||
                    tx.date.toLowerCase().includes(q),
            );

            if (matchingTransactions.length === 0) {
                return null;
            }

            return {
                ...group,
                transactions: matchingTransactions,
            };
        })
        .filter((group): group is AccountLedgerGroup => group !== null);
});

const totalDebit = computed(() =>
    filteredTransactions.value.reduce(
        (sum, tx) => addDecimal(sum, tx.debit || '0.00', 2),
        '0.00',
    ),
);

const totalCredit = computed(() =>
    filteredTransactions.value.reduce(
        (sum, tx) => addDecimal(sum, tx.credit || '0.00', 2),
        '0.00',
    ),
);

const kpiItems = computed<KpiItem[]>(() => {
    if (currentMode.value === 'all') {
        return [
            {
                label: 'Report Scope',
                value: `All Accounts (${props.allAccountsSummary?.account_count ?? 0})`,
                tone: 'primary',
                icon: BookMarked,
            },
            {
                label: 'Total Period Debit',
                value: formatDecimalMoney(
                    props.allAccountsSummary?.total_debit ?? '0.00',
                ),
                suffix: 'ETB',
                tone: 'info',
                icon: TrendingUp,
            },
            {
                label: 'Total Period Credit',
                value: formatDecimalMoney(
                    props.allAccountsSummary?.total_credit ?? '0.00',
                ),
                suffix: 'ETB',
                tone: 'success',
                valueTone: 'success',
                icon: TrendingDown,
            },
        ];
    }

    return [
        {
            label: 'Account',
            value: selectedAccount.value
                ? `${selectedAccount.value.code} · ${selectedAccount.value.name}`
                : '-',
            tone: 'primary',
            icon: BookMarked,
        },
        {
            label: 'Opening Balance',
            value: formatDecimalMoney(props.openingBalance),
            suffix: 'ETB',
            tone: 'info',
            icon: TrendingUp,
        },
        {
            label: 'Closing Balance',
            value: formatDecimalMoney(props.closingBalance),
            suffix: 'ETB',
            tone: 'success',
            valueTone: 'success',
            icon: TrendingDown,
        },
    ];
});

function filterLedger() {
    filterDrawerOpen.value = false;
    form.get(generalLedgerRoutes.index.url(), {
        preserveState: true,
        preserveScroll: true,
    });
}

function clearTaxFilter() {
    form.tax_id = '';
    if (form.account_id) {
        filterLedger();
    }
}

function resetFilters() {
    form.tax_id = '';
    form.start_date = '';
    form.end_date = '';
    filterDrawerOpen.value = false;
    if (form.account_id) {
        form.get(generalLedgerRoutes.index.url(), {
            preserveState: true,
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="General Ledger" />

    <DrongoPageHeader
        title="General Ledger"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'General Ledger' },
        ]"
    />

    <!-- Filter Bar (DrongoERP Report Selection Bar) -->
    <section
        class="mb-5 rounded-[6px] border border-border bg-card p-4 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
    >
        <form
            class="grid items-end gap-3 md:grid-cols-12"
            @submit.prevent="filterLedger"
        >
            <div class="md:col-span-4">
                <label
                    class="mb-1.5 block text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                >
                    Account <span class="text-[#ef4444]">*</span>
                </label>
                <SearchableSelect
                    v-model="form.account_id"
                    :options="accountFilterOptions"
                    placeholder="Select an account"
                    search-placeholder="Type account code or name..."
                    required
                    aria-label="Account"
                    trigger-class="h-[36px] border-[#cccccc] bg-[#ededed] dark:border-input dark:bg-muted"
                />
            </div>

            <div class="md:col-span-2">
                <label
                    class="mb-1.5 block text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                >
                    Tax
                </label>
                <SearchableSelect
                    v-model="form.tax_id"
                    :options="taxFilterOptions"
                    empty-option-label="All Taxes"
                    placeholder="All Taxes"
                    search-placeholder="Type tax name..."
                    clearable
                    aria-label="Tax"
                    trigger-class="h-[36px] border-[#cccccc] bg-[#ededed] dark:border-input dark:bg-muted"
                />
            </div>

            <div class="md:col-span-2">
                <label
                    class="mb-1.5 block text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                >
                    Start Date
                </label>
                <input
                    v-model="form.start_date"
                    type="date"
                    class="h-[36px] w-full rounded-[4px] border border-[#cccccc] bg-card px-3 text-[13px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input"
                />
            </div>

            <div class="md:col-span-2">
                <label
                    class="mb-1.5 block text-[12px] font-semibold text-[#606266] dark:text-muted-foreground"
                >
                    End Date
                </label>
                <input
                    v-model="form.end_date"
                    type="date"
                    class="h-[36px] w-full rounded-[4px] border border-[#cccccc] bg-card px-3 text-[13px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input"
                />
            </div>

            <div class="flex items-center gap-2 md:col-span-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-[36px] flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-[4px] bg-[#f08109] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307] disabled:opacity-50"
                >
                    <CalendarRange class="size-3.5" />
                    <span>{{
                        form.processing ? 'Loading...' : 'View Ledger'
                    }}</span>
                </button>
            </div>
        </form>

        <div
            v-if="selectedTax"
            class="mt-3 flex flex-wrap items-center gap-2 border-t border-border/60 pt-3 text-[12px]"
        >
            <span class="text-[#606266] dark:text-muted-foreground">
                Active Tax Filter:
            </span>
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-[#f08109]/10 px-2.5 py-1 font-medium text-[#c26705]"
            >
                <span>{{ selectedTax.name }}</span>
                <button
                    type="button"
                    class="cursor-pointer rounded-full p-0.5 hover:bg-[#f08109]/20"
                    title="Clear tax filter"
                    @click="clearTaxFilter"
                >
                    <X class="size-3" />
                </button>
            </span>
        </div>
    </section>

    <template v-if="currentMode === 'single'">
        <DrongoKpiStrip :items="kpiItems" />

        <DrongoTableCard
            v-model:search="search"
            search-placeholder="Search this table"
        >
            <template #toolbar-right>
                <button
                    type="button"
                    class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#3b82f6] px-3 text-[12px] font-medium text-[#3b82f6] transition-colors hover:bg-[#3b82f6] hover:text-white"
                    @click="filterDrawerOpen = true"
                >
                    <Filter class="size-3.5" />
                    <span>Filter</span>
                </button>
            </template>

            <table class="w-full min-w-[820px] text-left text-[13px]">
                <thead>
                    <tr class="border-y border-[#ebeef5] dark:border-border">
                        <th
                            class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Date
                        </th>
                        <th
                            class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Entry Number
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
                        <th
                            class="px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Balance (ETB)
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="transaction in filteredTransactions"
                        :key="transaction.id"
                        class="border-b border-[#ebeef5] transition-colors hover:bg-[#f9fafb] dark:border-border dark:hover:bg-muted/40"
                    >
                        <td
                            class="px-4 py-3 whitespace-nowrap text-[#606266] dark:text-muted-foreground"
                        >
                            {{ formatShortDate(transaction.date) }}
                        </td>

                        <td class="px-4 py-3 font-medium">
                            <Link
                                :href="
                                    journalEntriesRoutes.show(
                                        transaction.journal_entry_id,
                                    )
                                "
                                class="text-[#f08109] hover:underline"
                            >
                                {{ transaction.entry_number }}
                            </Link>
                        </td>

                        <td
                            class="px-4 py-3 text-[#606266] dark:text-muted-foreground"
                        >
                            {{ transaction.description || '-' }}
                        </td>

                        <td
                            class="px-4 py-3 text-right text-card-foreground tabular-nums"
                        >
                            {{ formatDecimalMoney(transaction.debit) }}
                        </td>

                        <td
                            class="px-4 py-3 text-right text-card-foreground tabular-nums"
                        >
                            {{ formatDecimalMoney(transaction.credit) }}
                        </td>

                        <td
                            class="px-4 py-3 text-right font-semibold text-card-foreground tabular-nums"
                        >
                            {{ formatDecimalMoney(transaction.balance) }}
                        </td>
                    </tr>

                    <tr v-if="filteredTransactions.length === 0">
                        <td
                            colspan="6"
                            class="px-5 py-10 text-center text-[13px] text-[#909399]"
                        >
                            No posted transactions found for this account and
                            date range.
                        </td>
                    </tr>
                </tbody>

                <tfoot v-if="filteredTransactions.length > 0">
                    <tr
                        class="bg-[#f9fafb] font-bold text-card-foreground dark:bg-muted/30"
                    >
                        <td colspan="3" class="px-4 py-3.5 text-right">
                            Period Totals
                        </td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            {{ formatDecimalMoney(totalDebit) }}
                        </td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            {{ formatDecimalMoney(totalCredit) }}
                        </td>
                        <td
                            class="px-4 py-3.5 text-right text-[#10b981] tabular-nums"
                        >
                            {{ formatDecimalMoney(closingBalance) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </DrongoTableCard>
    </template>

    <template v-else-if="currentMode === 'all' && allAccountsLedger">
        <DrongoKpiStrip :items="kpiItems" />

        <DrongoTableCard
            v-model:search="search"
            search-placeholder="Search account code, name, entry #"
        >
            <template #toolbar-right>
                <button
                    type="button"
                    class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#3b82f6] px-3 text-[12px] font-medium text-[#3b82f6] transition-colors hover:bg-[#3b82f6] hover:text-white"
                    @click="filterDrawerOpen = true"
                >
                    <Filter class="size-3.5" />
                    <span>Filter</span>
                </button>
            </template>

            <div
                v-if="filteredAccountGroups.length === 0"
                class="px-5 py-12 text-center text-[13px] text-[#909399]"
            >
                No matching ledger accounts or posted transactions found.
            </div>

            <div v-else class="divide-y divide-[#ebeef5] dark:divide-border">
                <section
                    v-for="group in filteredAccountGroups"
                    :key="group.account_id"
                    class="bg-card"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-[#ebeef5] bg-[#f9fafb] px-4 py-3 dark:border-border dark:bg-muted/30"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded bg-[#f08109]/10 px-2 py-0.5 font-mono text-[12px] font-semibold text-[#f08109]"
                            >
                                {{ group.account_code }}
                            </span>
                            <h3 class="text-[14px] font-semibold text-card-foreground">
                                {{ group.account_name }}
                            </h3>
                            <span
                                class="rounded bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground capitalize"
                            >
                                {{ group.account_type }} · {{ group.normal_balance }} normal
                            </span>
                            <span
                                v-if="!group.is_active"
                                class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-200"
                            >
                                Inactive (Historical)
                            </span>
                        </div>

                        <div class="flex items-center gap-4 text-[12px]">
                            <div>
                                <span class="text-[#606266] dark:text-muted-foreground">
                                    Opening Balance:
                                </span>
                                <span class="ml-1 font-semibold text-card-foreground tabular-nums">
                                    {{ formatDecimalMoney(group.opening_balance) }} ETB
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-[13px]">
                            <thead>
                                <tr class="border-b border-[#ebeef5] dark:border-border">
                                    <th class="px-4 py-2.5 font-bold text-[#606266] dark:text-muted-foreground">
                                        Account
                                    </th>
                                    <th class="px-4 py-2.5 font-bold text-[#606266] dark:text-muted-foreground">
                                        Date
                                    </th>
                                    <th class="px-4 py-2.5 font-bold text-[#606266] dark:text-muted-foreground">
                                        Entry Number
                                    </th>
                                    <th class="px-4 py-2.5 font-bold text-[#606266] dark:text-muted-foreground">
                                        Description
                                    </th>
                                    <th class="px-4 py-2.5 text-right font-bold text-[#606266] dark:text-muted-foreground">
                                        Debit (ETB)
                                    </th>
                                    <th class="px-4 py-2.5 text-right font-bold text-[#606266] dark:text-muted-foreground">
                                        Credit (ETB)
                                    </th>
                                    <th class="px-4 py-2.5 text-right font-bold text-[#606266] dark:text-muted-foreground">
                                        Balance (ETB)
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="transaction in group.transactions"
                                    :key="transaction.id"
                                    class="border-b border-[#ebeef5] transition-colors hover:bg-[#f9fafb] dark:border-border dark:hover:bg-muted/40"
                                >
                                    <td class="px-4 py-2.5 whitespace-nowrap text-[#606266] dark:text-muted-foreground">
                                        <span class="font-mono text-[12px]">{{ group.account_code }}</span>
                                        <span class="mx-1">·</span>
                                        <span>{{ group.account_name }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap text-[#606266] dark:text-muted-foreground">
                                        {{ formatShortDate(transaction.date) }}
                                    </td>
                                    <td class="px-4 py-2.5 font-medium">
                                        <Link
                                            :href="
                                                journalEntriesRoutes.show(
                                                    transaction.journal_entry_id,
                                                )
                                            "
                                            class="text-[#f08109] hover:underline"
                                        >
                                            {{ transaction.entry_number }}
                                        </Link>
                                    </td>
                                    <td class="px-4 py-2.5 text-[#606266] dark:text-muted-foreground">
                                        {{ transaction.description || '-' }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-card-foreground tabular-nums">
                                        {{ formatDecimalMoney(transaction.debit) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-card-foreground tabular-nums">
                                        {{ formatDecimalMoney(transaction.credit) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-semibold text-card-foreground tabular-nums">
                                        {{ formatDecimalMoney(transaction.balance) }}
                                    </td>
                                </tr>

                                <tr v-if="group.transactions.length === 0">
                                    <td
                                        colspan="7"
                                        class="px-4 py-4 text-center text-[12px] text-[#909399]"
                                    >
                                        No posted transactions for this account in the selected date range.
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="bg-[#f9fafb]/80 font-semibold text-card-foreground dark:bg-muted/20">
                                    <td colspan="4" class="px-4 py-2.5 text-right text-[12px]">
                                        Account Totals &amp; Closing Balance ({{ group.account_code }} · {{ group.account_name }})
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">
                                        {{ formatDecimalMoney(group.period_debit) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">
                                        {{ formatDecimalMoney(group.period_credit) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-[#10b981] tabular-nums">
                                        {{ formatDecimalMoney(group.closing_balance) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            <div
                v-if="allAccountsLedger.last_page > 1"
                class="flex flex-wrap items-center justify-between gap-3 border-t border-[#ebeef5] px-4 py-3 text-[12px] text-[#606266] dark:border-border dark:text-muted-foreground"
            >
                <span>
                    Showing accounts {{ allAccountsLedger.from ?? 0 }}-{{
                        allAccountsLedger.to ?? 0
                    }}
                    of {{ allAccountsLedger.total }} (Page
                    {{ allAccountsLedger.current_page }} of
                    {{ allAccountsLedger.last_page }})
                </span>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="allAccountsLedger.prev_page_url"
                        :href="allAccountsLedger.prev_page_url"
                        preserve-scroll
                        class="rounded-[4px] border border-[#d1d5db] px-3 py-1.5 text-[12px] font-medium text-foreground hover:bg-muted"
                    >
                        Previous
                    </Link>
                    <Link
                        v-if="allAccountsLedger.next_page_url"
                        :href="allAccountsLedger.next_page_url"
                        preserve-scroll
                        class="rounded-[4px] border border-[#d1d5db] px-3 py-1.5 text-[12px] font-medium text-foreground hover:bg-muted"
                    >
                        Next
                    </Link>
                </div>
            </div>
        </DrongoTableCard>
    </template>

    <div
        v-else
        class="rounded-[6px] border border-border bg-card px-6 py-14 text-center shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
    >
        <BookMarked class="mx-auto mb-3 size-8 text-[#f08109]/70" />
        <p class="text-[14px] font-medium text-card-foreground">
            Select an account to inspect its ledger
        </p>
        <p class="mt-1 text-[13px] text-[#909399]">
            Choose an active ledger account and optional date range above, then
            click View Ledger.
        </p>
    </div>

    <!-- DrongoERP Slide-Over Filter Drawer -->
    <DrongoFilterDrawer
        :open="filterDrawerOpen"
        title="Filter"
        @close="filterDrawerOpen = false"
        @apply="filterLedger"
        @reset="resetFilters"
    >
        <div>
            <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                Account
            </label>
            <SearchableSelect
                v-model="form.account_id"
                :options="accountFilterOptions"
                placeholder="Select an account"
                search-placeholder="Type account code or name..."
                trigger-class="h-[38px] border-[#d1d5db] bg-[#ededed] dark:border-input dark:bg-muted"
            />
        </div>

        <div>
            <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                Tax
            </label>
            <SearchableSelect
                v-model="form.tax_id"
                :options="taxFilterOptions"
                empty-option-label="All Taxes"
                placeholder="All Taxes"
                search-placeholder="Type tax name..."
                clearable
                trigger-class="h-[38px] border-[#d1d5db] bg-[#ededed] dark:border-input dark:bg-muted"
            />
        </div>

        <div>
            <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                Start Date
            </label>
            <input
                v-model="form.start_date"
                type="date"
                class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input dark:bg-muted"
            />
        </div>

        <div>
            <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                End Date
            </label>
            <input
                v-model="form.end_date"
                type="date"
                class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input dark:bg-muted"
            />
        </div>
    </DrongoFilterDrawer>
</template>
