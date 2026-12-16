
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';

const statusOptions = [
    { value: 'all', label: 'All Statuses' },
    { value: 'draft', label: 'Draft' },
    { value: 'posted', label: 'Posted' },
];

interface JournalVoucher {
    id: number;
    voucher_number: string;
    voucher_date: string;
    reference_number: string | null;
    narration: string | null;
    status: string;
    currency_code?: string;
    total_debit_currency?: string | number | null;
    total_credit_currency?: string | number | null;
    total_debit_etb?: string | number | null;
    total_credit_etb?: string | number | null;
    lines_count: number;
    total_debit: string | number | null;
    total_credit: string | number | null;
    creator: {
        name: string;
    } | null;
    journal_entry: {
        id: number;
        entry_number: string;
    } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedVouchers {
    data: JournalVoucher[];
    current_page: number;
    last_page: number;
    total: number;
    links: PaginationLink[];
}

const props = defineProps<{
    vouchers: PaginatedVouchers;
    filters: {
        search?: string;
        status?: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? 'all');

const filteredVouchers = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.vouchers.data.filter((voucher) => {
        const matchesStatus =
            statusFilter.value === 'all' ||
            voucher.status === statusFilter.value;

        if (!matchesStatus) return false;

        if (!query) return true;

        return (
            voucher.voucher_number.toLowerCase().includes(query) ||
            (voucher.reference_number?.toLowerCase().includes(query) ?? false) ||
            (voucher.narration?.toLowerCase().includes(query) ?? false)
        );
    });
});

const draftCount = computed(
    () => props.vouchers.data.filter((v) => v.status === 'draft').length,
);

const postedCount = computed(
    () => props.vouchers.data.filter((v) => v.status === 'posted').length,
);

function formatAmount(amount: string | number | null): string {
    return new Intl.NumberFormat('en-ET', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(amount ?? 0));
}

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function statusClass(status: string): string {
    switch (status) {
        case 'posted':
            return 'bg-green-100 text-green-700';
        case 'draft':
            return 'bg-amber-100 text-amber-700';
        default:
            return 'bg-gray-100 text-gray-700';
    }
}
</script>

<template>
    <Head title="Journal Vouchers" />

    <div class="space-y-6 p-6">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="mb-2 text-sm text-gray-500">
                    Accounting / Payment
                </div>

                <h1 class="text-2xl font-semibold text-gray-900">
                    Journal Vouchers
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Record accounting adjustments and transactions using debit and credit entries.
                </p>
            </div>

            <Link
                href="/journal-vouchers/create"
                class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
            >
                + Create Journal Voucher
            </Link>
        </div>

        <!-- Summary -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Total Vouchers</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">
                    {{ vouchers.total }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Drafts on This Page</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">
                    {{ draftCount }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Posted on This Page</p>
                <p class="mt-2 text-2xl font-bold text-green-600">
                    {{ postedCount }}
                </p>
            </div>
        </div>

        <!-- Voucher table -->
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-5">
                <div>
                    <h2 class="font-semibold text-gray-900">
                        All Journal Vouchers
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ filteredVouchers.length }} vouchers displayed on this page
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search vouchers..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm sm:w-64"
                    />

                    <div class="w-40">
                        <SearchableSelect
                            v-model="statusFilter"
                            :options="statusOptions"
                            variant="card"
                            search-placeholder="Filter status..."
                        />
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1100px] text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-4 font-semibold">Voucher Number</th>
                            <th class="px-5 py-4 font-semibold">Date</th>
                            <th class="px-5 py-4 font-semibold">Reference Number</th>
                            <th class="px-5 py-4 font-semibold">Narration</th>
                            <th class="px-5 py-4 text-right font-semibold">Debit</th>
                            <th class="px-5 py-4 text-right font-semibold">Credit</th>
                            <th class="px-5 py-4 text-center font-semibold">Lines</th>
                            <th class="px-5 py-4 font-semibold">Status</th>
                            <th class="px-5 py-4 text-right font-semibold">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="voucher in filteredVouchers"
                            :key="voucher.id"
                            class="hover:bg-gray-50"
                        >
                            <td class="whitespace-nowrap px-5 py-4 font-medium text-blue-600">
                                {{ voucher.voucher_number }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-gray-600">
                                {{ formatDate(voucher.voucher_date) }}
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ voucher.reference_number || '-' }}
                            </td>

                            <td class="max-w-xs truncate px-5 py-4 text-gray-600">
                                {{ voucher.narration || '-' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-gray-900">
                                <div>{{ formatAmount(voucher.total_debit_etb ?? voucher.total_debit ?? 0) }} ETB</div>
                                <div v-if="voucher.currency_code && voucher.currency_code !== 'ETB'" class="text-xs font-normal text-gray-500">
                                    {{ formatAmount(voucher.total_debit_currency ?? 0) }} {{ voucher.currency_code }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-gray-900">
                                <div>{{ formatAmount(voucher.total_credit_etb ?? voucher.total_credit ?? 0) }} ETB</div>
                                <div v-if="voucher.currency_code && voucher.currency_code !== 'ETB'" class="text-xs font-normal text-gray-500">
                                    {{ formatAmount(voucher.total_credit_currency ?? 0) }} {{ voucher.currency_code }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-center text-gray-600">
                                {{ voucher.lines_count }}
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                    :class="statusClass(voucher.status)"
                                >
                                    {{ voucher.status }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <Link
                                    :href="`/journal-vouchers/${voucher.id}`"
                                    class="font-medium text-blue-600 hover:text-blue-800"
                                >
                                    View
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="filteredVouchers.length === 0">
                            <td
                                colspan="9"
                                class="px-5 py-12 text-center text-gray-500"
                            >
                                No journal vouchers found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-5 py-4">
                <p class="text-sm text-gray-500">
                    Page {{ vouchers.current_page }} of {{ vouchers.last_page }}
                    ({{ vouchers.total }} total records)
                </p>

                <div class="flex flex-wrap gap-1">
                    <template
                        v-for="(link, index) in vouchers.links"
                        :key="index"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded-lg border px-3 py-2 text-sm"
                            :class="link.active
                                ? 'border-blue-600 bg-blue-600 text-white'
                                : 'border-gray-300 text-gray-700 hover:bg-gray-50'"
                        >
                            <span v-html="link.label"></span>
                        </Link>

                        <span
                            v-else
                            class="rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-400"
                        >
                            <span v-html="link.label"></span>
                        </span>
                    </template>
                </div>
            </div>
        </section>
    </div>
</template>

