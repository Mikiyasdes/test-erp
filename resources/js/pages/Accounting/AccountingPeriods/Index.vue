
<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    CheckCircle2,
    Clock,
    Lock,
    Unlock,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoStatusBadge, {
    type BadgeVariant,
} from '@/components/Accounting/DrongoStatusBadge.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import { dashboard } from '@/routes';

interface FiscalYearOption {
    id: number;
    name: string;
    code: string;
    status: 'draft' | 'open' | 'closed';
}

interface PeriodRow {
    id: number;
    fiscal_year_id: number;
    name: string;
    period_number: number;
    start_date: string;
    end_date: string;
    status: 'open' | 'closed';
    closed_at: string | null;
    fiscal_year: FiscalYearOption;
    closer?: { id: number; name: string } | null;
}

const props = defineProps<{
    periods: PeriodRow[];
    fiscalYears: FiscalYearOption[];
    selectedFiscalYearId: number | null;
}>();

const page = usePage();
const search = ref('');
const actionForm = useForm({});

const flashSuccess = computed(
    () => (page.props.flash as { success?: string | null } | undefined)?.success,
);

const filteredPeriods = computed(() => {
    const query = search.value.trim().toLowerCase();

    if (!query) return props.periods;

    return props.periods.filter((period) =>
        [
            period.name,
            period.fiscal_year?.name ?? '',
            period.fiscal_year?.code ?? '',
            period.status,
        ].some((value) => value.toLowerCase().includes(query)),
    );
});

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Periods',
        value: props.periods.length,
        icon: CalendarDays,
        tone: 'primary',
    },
    {
        label: 'Open Periods',
        value: props.periods.filter((period) => period.status === 'open').length,
        icon: Unlock,
        tone: 'success',
        valueTone: 'success',
    },
    {
        label: 'Closed Periods',
        value: props.periods.filter((period) => period.status === 'closed').length,
        icon: Lock,
        tone: 'default',
    },
]);

function filterByFiscalYear(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    router.get(
        '/accounting-periods',
        value ? { fiscal_year_id: value } : {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function closePeriod(period: PeriodRow): void {
    if (period.status !== 'open' || period.fiscal_year.status !== 'open') {
        return;
    }

    if (!window.confirm(`Close accounting period ${period.name}? Posting transactions to this period will no longer be allowed.`)) {
        return;
    }

    actionForm.post(`/accounting-periods/${period.id}/close`, {
        preserveScroll: true,
    });
}

function statusVariant(status: string): BadgeVariant {
    switch (status) {
        case 'open':
            return 'success';
        case 'closed':
            return 'neutral';
        default:
            return 'neutral';
    }
}

function formatDate(value: string): string {
    if (!value) return '-';

    return new Date(`${value.slice(0, 10)}T00:00:00`).toLocaleDateString(
        'en-GB',
        {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        },
    );
}
</script>

<template>
    <Head title="Accounting Period Management" />

    <DrongoPageHeader
        title="Accounting Period Management"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Accounting Periods' },
        ]"
    />

    <div
        v-if="flashSuccess"
        class="mb-4 flex items-center gap-2 rounded-[6px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-200"
    >
        <CheckCircle2 class="size-4 shrink-0" />
        <span>{{ flashSuccess }}</span>
    </div>

    <DrongoKpiStrip :items="kpiItems" />

    <div
        class="mb-4 rounded-[6px] border border-sky-200 bg-sky-50/70 px-4 py-3 text-[13px] text-sky-900 dark:border-sky-800 dark:bg-sky-950/30 dark:text-sky-200"
    >
        Accounting periods divide a fiscal year into monthly reporting periods.
        Closing a period prevents new accounting transactions from being posted
        within its date range.
    </div>

    <DrongoTableCard
        v-model:search="search"
        search-placeholder="Search period, fiscal year, or status..."
    >
        <template #actions>
            <select
                :value="selectedFiscalYearId ?? ''"
                class="h-[36px] min-w-[190px] rounded-[4px] border border-[#d1d5db] bg-card px-3 text-[13px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input"
                @change="filterByFiscalYear"
            >
                <option value="">All Fiscal Years</option>
                <option
                    v-for="year in fiscalYears"
                    :key="year.id"
                    :value="year.id"
                >
                    {{ year.code }} · {{ year.name }}
                </option>
            </select>
        </template>

        <table class="w-full min-w-[950px] text-left text-[13px]">
            <thead
                class="border-b border-border bg-[#f9fafb] text-[11px] font-semibold tracking-wide text-[#606266] uppercase dark:bg-muted/50 dark:text-muted-foreground"
            >
                <tr>
                    <th class="px-4 py-3">Accounting Period</th>
                    <th class="px-4 py-3">Fiscal Year</th>
                    <th class="px-4 py-3">Date Range</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Closed By</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-border">
                <tr
                    v-for="period in filteredPeriods"
                    :key="period.id"
                    class="align-middle hover:bg-muted/30"
                >
                    <td class="px-4 py-3">
                        <div class="font-semibold text-foreground">
                            {{ period.name }}
                        </div>
                        <div class="mt-1 text-[11px] text-muted-foreground">
                            Period {{ period.period_number }}
                        </div>
                    </td>

                    <td class="px-4 py-3">
                        <div class="font-medium text-foreground">
                            {{ period.fiscal_year?.name ?? '-' }}
                        </div>
                        <div class="mt-1 font-mono text-[11px] text-muted-foreground">
                            {{ period.fiscal_year?.code ?? '-' }}
                        </div>
                    </td>

                    <td class="px-4 py-3 whitespace-nowrap text-card-foreground">
                        <div>{{ formatDate(period.start_date) }}</div>
                        <div class="mt-1 text-[11px] text-muted-foreground">
                            to {{ formatDate(period.end_date) }}
                        </div>
                    </td>

                    <td class="px-4 py-3">
                        <DrongoStatusBadge :variant="statusVariant(period.status)">
                            {{ period.status.charAt(0).toUpperCase() + period.status.slice(1) }}
                        </DrongoStatusBadge>
                    </td>

                    <td class="px-4 py-3">
                        <div class="text-card-foreground">
                            {{ period.closer?.name ?? '-' }}
                        </div>
                        <div
                            v-if="period.closed_at"
                            class="mt-1 text-[11px] text-muted-foreground"
                        >
                            {{ formatDate(period.closed_at) }}
                        </div>
                    </td>

                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-2">
                            <button
                                v-if="period.status === 'open' && period.fiscal_year?.status === 'open'"
                                type="button"
                                :disabled="actionForm.processing"
                                class="inline-flex h-[30px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-red-300 px-2.5 text-[11px] font-medium text-red-700 hover:bg-red-50 disabled:opacity-50 dark:border-red-800 dark:text-red-300"
                                @click="closePeriod(period)"
                            >
                                <Lock class="size-3.5" />
                                Close Period
                            </button>

                            <span
                                v-else-if="period.status === 'closed'"
                                class="text-[11px] text-muted-foreground"
                            >
                                Closed
                            </span>

                            <span
                                v-else
                                class="text-[11px] text-muted-foreground"
                            >
                                Fiscal year not open
                            </span>
                        </div>
                    </td>
                </tr>

                <tr v-if="filteredPeriods.length === 0">
                    <td
                        colspan="6"
                        class="px-5 py-12 text-center text-[13px] text-muted-foreground"
                    >
                        No accounting periods found.
                    </td>
                </tr>
            </tbody>
        </table>
    </DrongoTableCard>
</template>
