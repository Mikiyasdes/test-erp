
<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    ArrowDownLeft,
    Eye,
    Plus,
    Search,
    Wallet,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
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
    type: string;
}

interface Voucher {
    id: number;
    voucher_number: string;
    voucher_date: string;
    received_from: string;
    reference_number: string | null;
    payment_method: string;
    narration: string | null;
    status: string;
    currency_code?: string;
    lines_count: number;
    total_amount: string | number | null;
    total_etb?: string | number | null;
    receiving_account: Account;
}

interface PaginatedVouchers {
    data: Voucher[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: {
        url: string | null;
        label: string;
        active: boolean;
    }[];
}

const props = defineProps<{
    vouchers: PaginatedVouchers;
    filters: {
        search?: string;
        status?: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? 'all');

let searchTimeout: ReturnType<typeof setTimeout> | undefined;

watch([search, status], () => {
    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(() => {
        router.get(
            '/cash-receipt-vouchers',
            {
                search: search.value || undefined,
                status: status.value === 'all' ? undefined : status.value,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 300);
});

const totalAmount = computed(() =>
    props.vouchers.data.reduce(
        (sum, voucher) => sum + Number(voucher.total_amount ?? 0),
        0,
    ),
);

const formatMoney = (amount: string | number | null) =>
    new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(amount ?? 0));

const formatDate = (date: string) =>
    new Date(date).toLocaleDateString();

const statusClass = (value: string) => {
    switch (value) {
        case 'posted':
            return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400';
        case 'draft':
            return 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400';
        default:
            return 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300';
    }
};
</script>

<template>
    <Head title="Cash Receipt Vouchers" />

    <AppLayout>
        <div class="space-y-6 p-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <ArrowDownLeft class="h-6 w-6 text-primary" />
                        <h1 class="text-2xl font-bold tracking-tight">
                            Cash Receipt Vouchers
                        </h1>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Record and manage incoming cash and bank receipts.
                    </p>
                </div>

                <Link
                    href="/cash-receipt-vouchers/create"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground hover:opacity-90"
                >
                    <Plus class="h-4 w-4" />
                    Create Cash Receipt
                </Link>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">
                            Receipts on This Page
                        </p>
                        <Wallet class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="mt-2 text-2xl font-bold">
                        {{ vouchers.data.length }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <p class="text-sm text-muted-foreground">
                        Page Total Amount
                    </p>
                    <p class="mt-2 text-2xl font-bold">
                        {{ formatMoney(totalAmount) }}
                    </p>
                </div>
            </div>

            <div class="rounded-xl border bg-card">
                <div class="flex flex-col gap-3 border-b p-4 sm:flex-row">
                    <div class="relative flex-1">
                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search voucher number, recipient, reference..."
                            class="w-full rounded-lg border bg-background py-2 pl-9 pr-3 text-sm outline-none focus:ring-2 focus:ring-primary"
                        />
                    </div>

                    <div class="w-40">
                        <SearchableSelect
                            v-model="status"
                            :options="statusOptions"
                            variant="card"
                            search-placeholder="Filter status..."
                        />
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Voucher Number</th>
                                <th class="px-4 py-3 font-medium">Date</th>
                                <th class="px-4 py-3 font-medium">Received From</th>
                                <th class="px-4 py-3 font-medium">Reference</th>
                                <th class="px-4 py-3 font-medium">Receiving Account</th>
                                <th class="px-4 py-3 text-right font-medium">Amount</th>
                                <th class="px-4 py-3 text-center font-medium">Lines</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="voucher in vouchers.data"
                                :key="voucher.id"
                                class="border-t transition-colors hover:bg-muted/30"
                            >
                                <td class="whitespace-nowrap px-4 py-3 font-medium">
                                    {{ voucher.voucher_number }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ formatDate(voucher.voucher_date) }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ voucher.received_from }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ voucher.reference_number || '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">
                                        {{ voucher.receiving_account?.name }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ voucher.receiving_account?.code }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums">
                                    <div>
                                        {{ formatMoney(voucher.total_amount) }}
                                        {{ voucher.currency_code ?? 'ETB' }}
                                    </div>
                                    <div v-if="voucher.currency_code && voucher.currency_code !== 'ETB'" class="text-xs text-muted-foreground">
                                        {{ formatMoney(voucher.total_etb ?? 0) }} ETB
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ voucher.lines_count }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-medium capitalize"
                                        :class="statusClass(voucher.status)"
                                    >
                                        {{ voucher.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Link
                                        :href="`/cash-receipt-vouchers/${voucher.id}`"
                                        class="inline-flex items-center gap-1 rounded-md border px-3 py-1.5 text-xs font-medium hover:bg-muted"
                                    >
                                        <Eye class="h-3.5 w-3.5" />
                                        View
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="vouchers.data.length === 0">
                                <td
                                    colspan="9"
                                    class="px-4 py-12 text-center text-muted-foreground"
                                >
                                    No cash receipt vouchers found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col justify-between gap-3 border-t p-4 sm:flex-row sm:items-center">
                    <p class="text-sm text-muted-foreground">
                        Showing {{ vouchers.data.length }} of
                        {{ vouchers.total }} vouchers
                    </p>

                    <div class="flex flex-wrap items-center gap-1">
                        <template
                            v-for="(link, index) in vouchers.links"
                            :key="index"
                        >
                            <button
                                v-if="link.url"
                                type="button"
                                :disabled="link.active"
                                @click="router.get(link.url, {}, {
                                    preserveState: true,
                                    preserveScroll: true,
                                })"
                                class="min-w-9 rounded-md border px-3 py-1.5 text-sm hover:bg-muted disabled:cursor-default disabled:bg-primary disabled:text-primary-foreground"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="min-w-9 rounded-md border px-3 py-1.5 text-center text-sm text-muted-foreground opacity-50"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
