<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    CheckCircle2,
    Clock,
    Lock,
    Plus,
    Unlock,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoModal from '@/components/Accounting/DrongoModal.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoStatusBadge, {
    type BadgeVariant,
} from '@/components/Accounting/DrongoStatusBadge.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import { dashboard } from '@/routes';


interface FiscalYearRow {
    id: number;
    name: string;
    code: string;
    start_date: string;
    end_date: string;
    status: 'draft' | 'open' | 'closed';
    accounting_periods_count: number;
    created_at: string;
    closed_at: string | null;
    creator?: { id: number; name: string } | null;
    closer?: { id: number; name: string } | null;
}

const props = defineProps<{
    fiscalYears: FiscalYearRow[];
}>();

const page = usePage();
const search = ref('');
const createModalOpen = ref(false);

const flashSuccess = computed(
    () => (page.props.flash as { success?: string | null } | undefined)?.success,
);

const createForm = useForm({
    name: '',
    code: '',
    start_date: '',
    end_date: '',
});

const actionForm = useForm({});

const filteredYears = computed(() => {
    const query = search.value.trim().toLowerCase();

    if (!query) {
        return props.fiscalYears;
    }

    return props.fiscalYears.filter((year) =>
        [year.name, year.code, year.status].some((value) =>
            value.toLowerCase().includes(query),
        ),
    );
});

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Fiscal Years',
        value: props.fiscalYears.length,
        icon: CalendarDays,
        tone: 'primary',
    },
    {
        label: 'Open Fiscal Years',
        value: props.fiscalYears.filter((year) => year.status === 'open').length,
        icon: Unlock,
        tone: 'success',
        valueTone: 'success',
    },
    {
        label: 'Draft Fiscal Years',
        value: props.fiscalYears.filter((year) => year.status === 'draft').length,
        icon: Clock,
        tone: 'info',
    },
    {
        label: 'Closed Fiscal Years',
        value: props.fiscalYears.filter((year) => year.status === 'closed').length,
        icon: Lock,
        tone: 'default',
    },
]);

function submitCreate(): void {
    createForm.post('/fiscal-years', {
        preserveScroll: true,
        onSuccess: () => {
            createModalOpen.value = false;
            createForm.reset();
        },
    });
}

function openYear(year: FiscalYearRow): void {
    if (!window.confirm(`Open fiscal year ${year.name}?`)) {
        return;
    }

    actionForm.post(`/fiscal-years/${year.id}/open`, {
        preserveScroll: true,
    });
}

function closeYear(year: FiscalYearRow): void {
    if (
        !window.confirm(
            `Close fiscal year ${year.name}? All accounting periods must already be closed.`,
        )
    ) {
        return;
    }

    actionForm.post(`/fiscal-years/${year.id}/close`, {
        preserveScroll: true,
    });
}

function statusVariant(status: string): BadgeVariant {
    switch (status) {
        case 'open':
            return 'success';
        case 'draft':
            return 'warning';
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
    <Head title="Fiscal Year Management" />

    <DrongoPageHeader
        title="Fiscal Year Management"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Fiscal Years' },
        ]"
    >
        <template #actions>
            <button
                type="button"
                class="inline-flex h-[36px] cursor-pointer items-center gap-2 rounded-[4px] bg-[#f08109] px-4 text-[13px] font-medium text-white hover:bg-[#d97307]"
                @click="createModalOpen = true"
            >
                <Plus class="size-4" />
                Create Fiscal Year
            </button>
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

    <div
        class="mb-4 rounded-[6px] border border-sky-200 bg-sky-50/70 px-4 py-3 text-[13px] text-sky-900 dark:border-sky-800 dark:bg-sky-950/30 dark:text-sky-200"
    >
        Fiscal years define the financial reporting cycle of your organization.
        Creating a fiscal year automatically generates its monthly accounting
        periods. Open a draft year before posting accounting transactions.
    </div>

    <DrongoTableCard
        v-model:search="search"
        search-placeholder="Search fiscal year name, code, or status..."
    >
        <table class="w-full min-w-[900px] text-left text-[13px]">
            <thead
                class="border-b border-border bg-[#f9fafb] text-[11px] font-semibold tracking-wide text-[#606266] uppercase dark:bg-muted/50 dark:text-muted-foreground"
            >
                <tr>
                    <th class="px-4 py-3">Fiscal Year</th>
                    <th class="px-4 py-3">Date Range</th>
                    <th class="px-4 py-3 text-center">Periods</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Created By</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-border">
                <tr
                    v-for="year in filteredYears"
                    :key="year.id"
                    class="align-middle hover:bg-muted/30"
                >
                    <td class="px-4 py-3">
                        <div class="font-semibold text-foreground">
                            {{ year.name }}
                        </div>
                        <div class="mt-1 font-mono text-[11px] text-muted-foreground">
                            {{ year.code }}
                        </div>
                    </td>

                    <td class="px-4 py-3 whitespace-nowrap text-card-foreground">
                        <div>{{ formatDate(year.start_date) }}</div>
                        <div class="mt-1 text-[11px] text-muted-foreground">
                            to {{ formatDate(year.end_date) }}
                        </div>
                    </td>

                    <td class="px-4 py-3 text-center tabular-nums">
                        {{ year.accounting_periods_count }}
                    </td>

                    <td class="px-4 py-3">
                        <DrongoStatusBadge :variant="statusVariant(year.status)">
                            {{ year.status.charAt(0).toUpperCase() + year.status.slice(1) }}
                        </DrongoStatusBadge>
                    </td>

                    <td class="px-4 py-3 text-card-foreground">
                        {{ year.creator?.name ?? '-' }}
                    </td>

                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-2">
                            <button
                                v-if="year.status === 'draft'"
                                type="button"
                                :disabled="actionForm.processing"
                                class="inline-flex h-[30px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-emerald-300 px-2.5 text-[11px] font-medium text-emerald-700 hover:bg-emerald-50 disabled:opacity-50 dark:border-emerald-800 dark:text-emerald-300"
                                @click="openYear(year)"
                            >
                                <Unlock class="size-3.5" />
                                Open
                            </button>

                            <button
                                v-if="year.status === 'open'"
                                type="button"
                                :disabled="actionForm.processing"
                                class="inline-flex h-[30px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-red-300 px-2.5 text-[11px] font-medium text-red-700 hover:bg-red-50 disabled:opacity-50 dark:border-red-800 dark:text-red-300"
                                @click="closeYear(year)"
                            >
                                <Lock class="size-3.5" />
                                Close
                            </button>

                            <span
                                v-if="year.status === 'closed'"
                                class="text-[11px] text-muted-foreground"
                            >
                                Closed {{ formatDate(year.closed_at ?? '') }}
                            </span>
                        </div>
                    </td>
                </tr>

                <tr v-if="filteredYears.length === 0">
                    <td
                        colspan="6"
                        class="px-5 py-12 text-center text-[13px] text-muted-foreground"
                    >
                        No fiscal years found.
                    </td>
                </tr>
            </tbody>
        </table>
    </DrongoTableCard>

    <DrongoModal
        :open="createModalOpen"
        title="Create Fiscal Year"
        max-width-class="max-w-[560px]"
        @close="createModalOpen = false"
    >
        <form
            id="create-fiscal-year-form"
            class="space-y-4"
            @submit.prevent="submitCreate"
        >
            <div>
                <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                    Fiscal Year Name <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="createForm.name"
                    type="text"
                    required
                    maxlength="100"
                    placeholder="e.g. Fiscal Year 2026"
                    class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                />
                <p v-if="createForm.errors.name" class="mt-1 text-[12px] text-red-600">
                    {{ createForm.errors.name }}
                </p>
            </div>

            <div>
                <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                    Fiscal Year Code <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="createForm.code"
                    type="text"
                    required
                    maxlength="30"
                    placeholder="e.g. FY-2026"
                    class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 font-mono text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                />
                <p class="mt-1 text-[11px] text-muted-foreground">
                    Must be unique within your organization.
                </p>
                <p v-if="createForm.errors.code" class="mt-1 text-[12px] text-red-600">
                    {{ createForm.errors.code }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                        Start Date <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="createForm.start_date"
                        type="date"
                        required
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p v-if="createForm.errors.start_date" class="mt-1 text-[12px] text-red-600">
                        {{ createForm.errors.start_date }}
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block text-[13px] font-medium text-foreground">
                        End Date <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="createForm.end_date"
                        type="date"
                        required
                        :min="createForm.start_date || undefined"
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p v-if="createForm.errors.end_date" class="mt-1 text-[12px] text-red-600">
                        {{ createForm.errors.end_date }}
                    </p>
                </div>
            </div>
        </form>

        <template #footer>
            <button
                type="button"
                class="h-[36px] cursor-pointer rounded-[4px] border border-[#dcdfe6] bg-card px-4 text-[13px] font-medium text-[#606266] hover:bg-muted dark:border-border dark:text-foreground"
                @click="createModalOpen = false"
            >
                Cancel
            </button>

            <button
                type="submit"
                form="create-fiscal-year-form"
                :disabled="createForm.processing"
                class="h-[36px] cursor-pointer rounded-[4px] bg-[#f08109] px-5 text-[13px] font-medium text-white hover:bg-[#d97307] disabled:opacity-50"
            >
                {{ createForm.processing ? 'Creating...' : 'Create Fiscal Year' }}
            </button>
        </template>
    </DrongoModal>
</template>
