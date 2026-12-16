<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const statusOptions = [
    { value: '', label: 'All statuses' },
    { value: 'draft', label: 'Draft' },
    { value: 'posted', label: 'Posted' },
];
import { computed, ref, watch } from 'vue';
import { Plus, Search, Eye, Wallet } from '@lucide/vue';

interface Voucher {
    id: number;
    voucher_number: string;
    voucher_date: string;
    payee_name: string;
    reference_number: string | null;
    status: string;
    currency_code?: string;
    lines_count: number;
    total_amount: string | number | null;
    total_etb?: string | number | null;
    petty_cash_account: {
        code: string;
        name: string;
    };
}

interface PaginatedVouchers {
    data: Voucher[];
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
    current_page: number;
    last_page: number;
    total: number;
}

const props = defineProps<{
    vouchers: PaginatedVouchers;
    filters: {
        search: string;
        status: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

let searchTimeout: ReturnType<typeof setTimeout>;

watch([search, status], () => {
    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(() => {
        router.get(
            '/petty-cash-payment-vouchers',
            {
                search: search.value || undefined,
                status: status.value || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            }
        );
    }, 300);
});

const totalAmount = computed(() =>
    props.vouchers.data.reduce(
        (total, voucher) => total + Number(voucher.total_amount ?? 0),
        0
    )
);

const formatAmount = (amount: number | string | null) =>
    Number(amount ?? 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const formatDate = (date: string) =>
    new Date(date).toLocaleDateString();

const statusClass = (value: string) => {
    if (value === 'posted') {
        return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400';
    }

    return 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400';
};
</script>

<template>
    <Head title="Petty Cash Payment Vouchers" />

    <AppLayout>
        <div class="space-y-6 p-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Petty Cash Payment Vouchers
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Manage small cash expenses paid from the petty cash fund.
                    </p>
                </div>

                <Link
                    href="/petty-cash-payment-vouchers/create"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                >
                    <Plus class="h-4 w-4" />
                    New Petty Cash Voucher
                </Link>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border bg-card p-5">
                    <p class="text-sm text-muted-foreground">Total Vouchers</p>
                    <p class="mt-2 text-2xl font-bold">
                        {{ vouchers.total }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <p class="text-sm text-muted-foreground">Current Page Amount</p>
                    <p class="mt-2 text-2xl font-bold">
                        {{ formatAmount(totalAmount) }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <p class="text-sm text-muted-foreground">Current Page Vouchers</p>
                    <p class="mt-2 text-2xl font-bold">
                        {{ vouchers.data.length }}
                    </p>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="relative flex-1">
                    <Search
                        class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search voucher number, payee or reference..."
                        class="w-full rounded-lg border bg-background py-2.5 pl-10 pr-4 text-sm outline-none focus:ring-2 focus:ring-primary"
                    />
                </div>

                <div class="w-full sm:w-44">
                    <SearchableSelect
                        v-model="status"
                        :options="statusOptions"
                        variant="card"
                        search-placeholder="Filter status..."
                    />
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Voucher Number</th>
                                <th class="px-4 py-3 font-semibold">Date</th>
                                <th class="px-4 py-3 font-semibold">Payee</th>
                                <th class="px-4 py-3 font-semibold">Petty Cash Fund</th>
                                <th class="px-4 py-3 text-right font-semibold">Amount</th>
                                <th class="px-4 py-3 text-center font-semibold">Lines</th>
                                <th class="px-4 py-3 text-center font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="voucher in vouchers.data"
                                :key="voucher.id"
                                class="border-t transition-colors hover:bg-muted/30"
                            >
                                <td class="px-4 py-3 font-medium">
                                    {{ voucher.voucher_number }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ formatDate(voucher.voucher_date) }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ voucher.payee_name }}
                                </td>

                                <td class="px-4 py-3">
                                    <div class="font-medium">
                                        {{ voucher.petty_cash_account?.code }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ voucher.petty_cash_account?.name }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-right font-medium tabular-nums">
                                    <div>
                                        {{ formatAmount(voucher.total_amount) }}
                                        {{ voucher.currency_code ?? 'ETB' }}
                                    </div>
                                    <div v-if="voucher.currency_code && voucher.currency_code !== 'ETB'" class="text-xs text-muted-foreground">
                                        {{ formatAmount(voucher.total_etb ?? 0) }} ETB
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-center">
                                    {{ voucher.lines_count }}
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-medium capitalize"
                                        :class="statusClass(voucher.status)"
                                    >
                                        {{ voucher.status }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-right">
                                    <Link
                                        :href="`/petty-cash-payment-vouchers/${voucher.id}`"
                                        class="inline-flex items-center gap-1 rounded-md border px-3 py-1.5 text-xs font-medium hover:bg-muted"
                                    >
                                        <Eye class="h-3.5 w-3.5" />
                                        View
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="vouchers.data.length === 0">
                                <td colspan="8" class="px-4 py-12 text-center">
                                    <Wallet class="mx-auto mb-3 h-8 w-8 text-muted-foreground" />
                                    <p class="font-medium">No petty cash vouchers found</p>
                                    <p class="mt-1 text-sm text-muted-foreground">
                                        Create a voucher to record a petty cash expense.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="vouchers.last_page > 1"
                    class="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3"
                >
                    <p class="text-xs text-muted-foreground">
                        Page {{ vouchers.current_page }} of {{ vouchers.last_page }}
                        · {{ vouchers.total }} records
                    </p>

                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, index) in vouchers.links" :key="index">
                            <button
                                v-if="link.url"
                                type="button"
                                class="rounded-md border px-3 py-1.5 text-xs"
                                :class="link.active
                                    ? 'bg-primary text-primary-foreground'
                                    : 'hover:bg-muted'"
                                @click="router.visit(link.url, {
                                    preserveScroll: true,
                                    preserveState: true,
                                })"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="rounded-md border px-3 py-1.5 text-xs opacity-40"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>