<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookOpenText,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    Eye,
    Filter,
    Pencil,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import DrongoFilterDrawer from '@/components/Accounting/DrongoFilterDrawer.vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoStatusBadge from '@/components/Accounting/DrongoStatusBadge.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import { formatAmount, formatDisplayDate } from '@/lib/accountingFormat';
import { dashboard } from '@/routes';
import journalEntriesRoutes from '@/routes/journal-entries';

interface AppliedTaxBadge {
    id: number;
    code: string;
    name: string;
    direction: string;
}

interface JournalEntry {
    id: number;
    entry_number: string;
    entry_date: string;
    reference: string | null;
    reference_number: string | null;
    description: string | null;
    status: string;
    total_debit: string;
    total_credit: string;
    lines_count: number;
    applied_taxes?: AppliedTaxBadge[];
    creator: {
        name: string;
    } | null;
}

interface TaxFilterOption {
    id: number;
    code: string;
    name: string;
    tax_category: string;
    rate: string | null;
    calculation_type: string;
}

interface PaginatedEntries {
    data: JournalEntry[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = withDefaults(
    defineProps<{
        entries: PaginatedEntries;
        taxes?: TaxFilterOption[];
        filters?: {
            search?: string;
            status?: string;
            tax_id?: string;
            start_date?: string;
            end_date?: string;
        };
    }>(),
    {
        taxes: () => [],
        filters: () => ({}),
    },
);

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status || 'all');
const taxFilter = ref(props.filters.tax_id ?? '');
const startDateFilter = ref(props.filters.start_date ?? '');
const endDateFilter = ref(props.filters.end_date ?? '');

const filterDrawerOpen = ref(false);
const draftStatusFilter = ref(statusFilter.value);
const draftTaxFilter = ref(taxFilter.value);
const draftStartDate = ref(startDateFilter.value);
const draftEndDate = ref(endDateFilter.value);

const selectedTaxOption = computed(() =>
    props.taxes.find((t) => String(t.id) === String(taxFilter.value)),
);

const taxFilterOptions = computed(() =>
    props.taxes.map((tax) => ({
        value: String(tax.id),
        label: tax.name,
        sublabel: tax.code,
    })),
);

const statusOptions = [
    { value: 'all', label: 'All Statuses' },
    { value: 'posted', label: 'Posted' },
    { value: 'draft', label: 'Draft' },
];

const activeFilterCount = computed(() => {
    let count = 0;
    if (statusFilter.value !== 'all') count++;
    if (taxFilter.value) count++;
    if (startDateFilter.value) count++;
    if (endDateFilter.value) count++;
    return count;
});

function visitWithFilters() {
    router.get(
        journalEntriesRoutes.index.url(),
        {
            search: search.value.trim() || undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
            tax_id: taxFilter.value || undefined,
            start_date: startDateFilter.value || undefined,
            end_date: endDateFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

let searchTimeout: ReturnType<typeof setTimeout> | undefined;
watch(search, (newVal, oldVal) => {
    if (newVal === oldVal) return;
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        visitWithFilters();
    }, 300);
});

function handleQuickTaxChange() {
    visitWithFilters();
}

function clearTaxFilter() {
    taxFilter.value = '';
    draftTaxFilter.value = '';
    visitWithFilters();
}

const postedCount = computed(
    () => props.entries.data.filter((e) => e.status === 'posted').length,
);
const draftCount = computed(
    () => props.entries.data.filter((e) => e.status === 'draft').length,
);

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Matching Entries',
        value: props.entries.total,
        tone: 'primary',
        icon: BookOpenText,
    },
    {
        label: 'Posted (This Page)',
        value: postedCount.value,
        tone: 'success',
        valueTone: 'success',
        icon: CheckCircle2,
    },
    {
        label: 'Drafts (This Page)',
        value: draftCount.value,
        tone: 'info',
        icon: Clock,
    },
]);

function openFilterDrawer() {
    draftStatusFilter.value = statusFilter.value;
    draftTaxFilter.value = taxFilter.value;
    draftStartDate.value = startDateFilter.value;
    draftEndDate.value = endDateFilter.value;
    filterDrawerOpen.value = true;
}

function applyFilters() {
    statusFilter.value = draftStatusFilter.value;
    taxFilter.value = draftTaxFilter.value;
    startDateFilter.value = draftStartDate.value;
    endDateFilter.value = draftEndDate.value;
    filterDrawerOpen.value = false;
    visitWithFilters();
}

function resetFilters() {
    draftStatusFilter.value = 'all';
    draftTaxFilter.value = '';
    draftStartDate.value = '';
    draftEndDate.value = '';
    statusFilter.value = 'all';
    taxFilter.value = '';
    startDateFilter.value = '';
    endDateFilter.value = '';
    search.value = '';
    filterDrawerOpen.value = false;
    visitWithFilters();
}

function statusLabel(status: string): string {
    return status.charAt(0).toUpperCase() + status.slice(1);
}
</script>

<template>
    <Head title="Journal Entries" />

    <DrongoPageHeader
        title="Journal Entries"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Journal Entries' },
        ]"
    />

    <DrongoKpiStrip :items="kpiItems" />

    <DrongoTableCard
        v-model:search="search"
        search-placeholder="Search number, ref, description..."
    >
        <template #toolbar-left>
            <div class="flex flex-wrap items-center gap-2">
                <div class="w-[180px]">
                    <SearchableSelect
                        v-model="taxFilter"
                        :options="taxFilterOptions"
                        empty-option-label="All Taxes"
                        placeholder="All Taxes"
                        search-placeholder="Type tax name..."
                        clearable
                        test-id="journal-entries-tax-filter"
                        aria-label="Filter by tax"
                        trigger-class="h-[32px] border-[#dcdfe6] bg-card px-2.5 text-[12px] dark:border-input"
                        @change="handleQuickTaxChange"
                    />
                </div>

                <button
                    v-if="selectedTaxOption"
                    type="button"
                    data-testid="clear-tax-filter-btn"
                    class="inline-flex h-[28px] cursor-pointer items-center gap-1 rounded-[4px] border border-sky-300 bg-sky-50 px-2.5 text-[11px] font-medium text-sky-800 hover:bg-sky-100 dark:border-sky-700 dark:bg-sky-950/40 dark:text-sky-200"
                    @click="clearTaxFilter"
                >
                    <span>Tax: {{ selectedTaxOption.name }}</span>
                    <X class="size-3" />
                </button>
            </div>
        </template>

        <template #toolbar-right>
            <button
                type="button"
                class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#3b82f6] px-3 text-[12px] font-medium transition-colors"
                :class="
                    activeFilterCount > 0
                        ? 'bg-[#3b82f6] text-white'
                        : 'text-[#3b82f6] hover:bg-[#3b82f6] hover:text-white'
                "
                @click="openFilterDrawer"
            >
                <Filter class="size-3.5" />
                <span>Filter{{ activeFilterCount > 0 ? ` (${activeFilterCount})` : '' }}</span>
            </button>
        </template>

        <table class="w-full min-w-[940px] text-left text-[13px]">
            <thead>
                <tr class="border-y border-[#ebeef5] dark:border-border">
                    <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                        Entry Number
                    </th>
                    <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                        Date
                    </th>
                    <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                        Reference Number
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
                    <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                        Status
                    </th>
                    <th class="px-4 py-3 text-center font-bold text-[#606266] dark:text-muted-foreground">
                        Lines
                    </th>
                    <th class="px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground">
                        Action
                    </th>
                </tr>
            </thead>

            <tbody>
                <tr
                    v-for="entry in entries.data"
                    :key="entry.id"
                    class="border-b border-[#ebeef5] transition-colors hover:bg-[#f9fafb] dark:border-border dark:hover:bg-muted/40"
                >
                    <td class="px-4 py-3 font-medium">
                        <Link
                            :href="journalEntriesRoutes.show(entry.id)"
                            class="text-[#f08109] hover:underline"
                        >
                            {{ entry.entry_number }}
                        </Link>
                    </td>

                    <td class="px-4 py-3 whitespace-nowrap text-[#606266] dark:text-muted-foreground">
                        {{ formatDisplayDate(entry.entry_date) }}
                    </td>

                    <td class="px-4 py-3">
                        <span class="font-medium text-card-foreground">
                            {{ entry.reference_number || '-' }}
                        </span>
                    </td>

                    <td class="max-w-[240px] truncate px-4 py-3 text-[#606266] dark:text-muted-foreground">
                        {{ entry.description || '-' }}
                    </td>

                    <td class="px-4 py-3">
                        <div v-if="entry.applied_taxes && entry.applied_taxes.length" class="flex flex-wrap gap-1">
                            <span
                                v-for="t in entry.applied_taxes"
                                :key="t.id"
                                class="inline-flex rounded-[3px] border px-1.5 py-0.5 text-[10px] font-medium"
                                :class="
                                    t.direction === 'deduct'
                                        ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200'
                                        : 'border-sky-300 bg-sky-50 text-sky-800 dark:border-sky-700 dark:bg-sky-950/40 dark:text-sky-200'
                                "
                            >
                                {{ t.name }}
                            </span>
                        </div>
                        <span v-else class="text-[#909399]">—</span>
                    </td>

                    <td class="px-4 py-3 text-right font-medium text-card-foreground tabular-nums">
                        {{ formatAmount(entry.total_debit) }}
                    </td>

                    <td class="px-4 py-3 text-right font-medium text-card-foreground tabular-nums">
                        {{ formatAmount(entry.total_credit) }}
                    </td>

                    <td class="px-4 py-3">
                        <DrongoStatusBadge
                            :variant="entry.status === 'posted' ? 'success' : 'warning'"
                        >
                            {{ statusLabel(entry.status) }}
                        </DrongoStatusBadge>
                    </td>

                    <td class="px-4 py-3 text-center text-[#606266] tabular-nums dark:text-muted-foreground">
                        {{ entry.lines_count }}
                    </td>

                    <td class="px-4 py-3 text-right">
                        <div class="inline-flex items-center justify-end gap-1">
                            <Link
                                :href="`/journal-entries/${entry.id}/edit`"
                                title="Edit journal entry"
                                class="inline-flex size-7 items-center justify-center rounded-[4px] text-[#f08109] transition-colors hover:bg-[#f08109]/10"
                            >
                                <Pencil class="size-4" />
                            </Link>
                            <Link
                                :href="journalEntriesRoutes.show(entry.id)"
                                title="View journal entry"
                                class="inline-flex size-7 items-center justify-center rounded-[4px] text-[#3b82f6] transition-colors hover:bg-[#3b82f6]/10"
                            >
                                <Eye class="size-4" />
                            </Link>
                        </div>
                    </td>
                </tr>

                <tr v-if="entries.data.length === 0">
                    <td
                        colspan="10"
                        class="px-5 py-10 text-center text-[13px] text-[#909399]"
                    >
                        No journal entries match the selected filters.
                    </td>
                </tr>
            </tbody>
        </table>

        <template #footer>
            <div class="flex flex-col items-center justify-between gap-3 text-[13px] text-[#606266] sm:flex-row dark:text-muted-foreground">
                <span>
                    Total entries:
                    <strong class="font-bold text-card-foreground">{{ entries.total }}</strong>
                </span>

                <div class="flex items-center gap-4">
                    <span class="text-[12px]">
                        Page {{ entries.current_page }} of {{ entries.last_page }}
                    </span>

                    <div class="flex items-center gap-3 font-bold">
                        <Link
                            v-if="entries.prev_page_url"
                            :href="entries.prev_page_url"
                            class="inline-flex items-center gap-1 text-[#606266] transition-colors hover:text-[#f08109] dark:text-foreground"
                        >
                            <ChevronLeft class="size-3.5" />
                            <span>prev</span>
                        </Link>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 text-[#909399] opacity-50"
                        >
                            <ChevronLeft class="size-3.5" />
                            <span>prev</span>
                        </span>

                        <Link
                            v-if="entries.next_page_url"
                            :href="entries.next_page_url"
                            class="inline-flex items-center gap-1 text-[#606266] transition-colors hover:text-[#f08109] dark:text-foreground"
                        >
                            <span>next</span>
                            <ChevronRight class="size-3.5" />
                        </Link>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 text-[#909399] opacity-50"
                        >
                            <span>next</span>
                            <ChevronRight class="size-3.5" />
                        </span>
                    </div>
                </div>
            </div>
        </template>
    </DrongoTableCard>

    <DrongoFilterDrawer
        :open="filterDrawerOpen"
        title="Filter Journal Entries"
        @close="filterDrawerOpen = false"
        @apply="applyFilters"
        @reset="resetFilters"
    >
        <div>
            <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                Tax
            </label>
            <SearchableSelect
                v-model="draftTaxFilter"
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
                Entry Status
            </label>
            <SearchableSelect
                v-model="draftStatusFilter"
                :options="statusOptions"
                search-placeholder="Type status..."
                trigger-class="h-[38px] border-[#d1d5db] bg-[#ededed] dark:border-input dark:bg-muted"
            />
        </div>

        <div>
            <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                Start Date
            </label>
            <input
                v-model="draftStartDate"
                type="date"
                class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input dark:bg-muted"
            />
        </div>

        <div>
            <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                End Date
            </label>
            <input
                v-model="draftEndDate"
                type="date"
                class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input dark:bg-muted"
            />
        </div>
    </DrongoFilterDrawer>
</template>
