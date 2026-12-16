
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';

const statusOptions = [
    { value: 'all', label: 'All Statuses' },
    { value: 'draft', label: 'Draft' },
    { value: 'posted', label: 'Posted' },
];

interface Account {
    id: number;
    code: string;
    name: string;
}

interface Voucher {
    id: number;
    voucher_number: string;
    voucher_date: string;
    payee_name: string;
    reference_number: string | null;
    payment_method: string;
    status: string;
    currency_code?: string;
    total_amount?: string | number;
    total_etb?: string | number;
    lines_count: number;
    lines_sum_amount?: string | number;
    cash_account: Account;
    creator: {
        id: number;
        name: string;
    };
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    vouchers: {
        data: Voucher[];
        links: PaginationLink[];
        total: number;
        current_page: number;
        last_page: number;
    };
}>();

const search = ref('');
const statusFilter = ref('all');

const filteredVouchers = computed(() => {
    return props.vouchers.data.filter((voucher) => {
        const term = search.value.toLowerCase().trim();

        const matchesSearch =
            !term ||
            voucher.voucher_number.toLowerCase().includes(term) ||
            voucher.payee_name.toLowerCase().includes(term) ||
            (voucher.reference_number ?? '').toLowerCase().includes(term) ||
            voucher.cash_account.name.toLowerCase().includes(term);

        const matchesStatus =
            statusFilter.value === 'all' ||
            voucher.status === statusFilter.value;

        return matchesSearch && matchesStatus;
    });
});

function formatAmount(amount: string | number): string {
    return Number(amount || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatDate(date: string): string {
    return new Date(`${date.slice(0, 10)}T00:00:00`).toLocaleDateString();
}

function statusClass(status: string): string {
    switch (status) {
        case 'posted':
            return 'bg-green-100 text-green-800';
        case 'draft':
            return 'bg-yellow-100 text-yellow-800';
        default:
            return 'bg-gray-100 text-gray-700';
    }
}
</script>

<template>
    <Head title="Cash Payment Vouchers" />

    <div class="space-y-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Cash Payment Vouchers
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage payments made directly from cash accounts.
                </p>
            </div>

            <Link
                href="/cash-payment-vouchers/create"
                class="rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-gray-800"
            >
                + Create Cash Payment Voucher
            </Link>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Total Vouchers</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">
                    {{ vouchers.total }}
                </p>
            </div>

            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Vouchers on This Page</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">
                    {{ vouchers.data.length }}
                </p>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b p-4">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search voucher, payee, reference or cash account..."
                    class="w-full rounded-lg border-gray-300 text-sm sm:max-w-md"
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

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Voucher Number</th>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3">Payee</th>
                            <th class="px-5 py-3">Reference</th>
                            <th class="px-5 py-3">Cash Account</th>
                            <th class="px-5 py-3 text-right">Amount (ETB)</th>
                            <th class="px-5 py-3 text-center">Lines</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="voucher in filteredVouchers"
                            :key="voucher.id"
                            class="hover:bg-gray-50"
                        >
                            <td class="whitespace-nowrap px-5 py-4 font-medium text-gray-900">
                                {{ voucher.voucher_number }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-gray-600">
                                {{ formatDate(voucher.voucher_date) }}
                            </td>

                            <td class="px-5 py-4 text-gray-700">
                                {{ voucher.payee_name }}
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ voucher.reference_number || '-' }}
                            </td>

                            <td class="px-5 py-4 text-gray-700">
                                {{ voucher.cash_account.code }} -
                                {{ voucher.cash_account.name }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-medium tabular-nums">
                                <div>
                                    {{ formatAmount(voucher.total_amount ?? voucher.lines_sum_amount ?? 0) }}
                                    {{ voucher.currency_code ?? 'ETB' }}
                                </div>
                                <div v-if="voucher.currency_code && voucher.currency_code !== 'ETB'" class="text-xs text-gray-500">
                                    {{ formatAmount(voucher.total_etb ?? 0) }} ETB
                                </div>
                            </td>

                            <td class="px-5 py-4 text-center text-gray-600">
                                {{ voucher.lines_count }}
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-medium capitalize"
                                    :class="statusClass(voucher.status)"
                                >
                                    {{ voucher.status }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <Link
                                    :href="`/cash-payment-vouchers/${voucher.id}`"
                                    class="font-medium text-blue-600 hover:text-blue-800"
                                >
                                    View
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="filteredVouchers.length === 0">
                            <td
                                colspan="9"
                                class="px-5 py-10 text-center text-gray-500"
                            >
                                No cash payment vouchers found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-4">
                <p class="text-sm text-gray-500">
                    Page {{ vouchers.current_page }} of {{ vouchers.last_page }}
                    · {{ vouchers.total }} total vouchers
                </p>

                <div class="flex flex-wrap gap-1">
                    <template
                        v-for="(link, index) in vouchers.links"
                        :key="index"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="rounded-md border px-3 py-1.5 text-sm"
                            :class="link.active
                                ? 'border-gray-900 bg-gray-900 text-white'
                                : 'border-gray-200 text-gray-700 hover:bg-gray-50'"
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="rounded-md border border-gray-100 px-3 py-1.5 text-sm text-gray-300"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
