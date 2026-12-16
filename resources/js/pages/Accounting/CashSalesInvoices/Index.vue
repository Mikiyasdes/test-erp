
<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const statusOptions = [
    { value: '', label: 'All statuses' },
    { value: 'draft', label: 'Draft' },
    { value: 'posted', label: 'Posted' },
];
import { FileText, Plus, Search, Receipt, TrendingUp } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

interface Account {
    id: number;
    code: string;
    name: string;
}

interface Invoice {
    id: number;
    invoice_number: string;
    invoice_date: string;
    customer_name: string;
    reference_number: string | null;
    status: string;
    currency_code?: string;
    lines_count: number;
    total_amount: string | number;
    total_etb?: string | number | null;
    receiving_account?: Account;
}

interface PaginatedInvoices {
    data: Invoice[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

const props = defineProps<{
    invoices: PaginatedInvoices;
    filters: {
        search?: string;
        status?: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

let searchTimer: ReturnType<typeof setTimeout>;

watch([search, status], () => {
    clearTimeout(searchTimer);

    searchTimer = setTimeout(() => {
        router.get(
            '/cash-sales-invoices',
            {
                search: search.value || undefined,
                status: status.value || undefined,
            },
            {
                preserveState: true,
                replace: true,
            }
        );
    }, 300);
});

const totalAmount = computed(() =>
    props.invoices.data.reduce(
        (sum, invoice) => sum + Number(invoice.total_amount ?? 0),
        0
    )
);

function formatAmount(amount: string | number): string {
    return Number(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString();
}

function statusClass(value: string): string {
    return value === 'posted'
        ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
        : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400';
}
</script>

<template>
    <Head title="Cash Sales Invoices" />

    <AppLayout>
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Cash Sales Invoices
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Manage immediate-payment sales invoices.
                    </p>
                </div>

                <Link
                    href="/cash-sales-invoices/create"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                >
                    <Plus class="h-4 w-4" />
                    Create Cash Sales Invoice
                </Link>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">
                            Total Invoices
                        </p>
                        <FileText class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-2xl font-bold">
                        {{ invoices.total }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">
                            Current Page Amount
                        </p>
                        <TrendingUp class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-2xl font-bold">
                        {{ formatAmount(totalAmount) }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">
                            Current Page Records
                        </p>
                        <Receipt class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-2xl font-bold">
                        {{ invoices.data.length }}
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
                        placeholder="Search invoice number, customer, reference..."
                        class="w-full rounded-lg border bg-background py-2 pl-10 pr-4 text-sm"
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
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Invoice Number</th>
                                <th class="px-4 py-3 font-semibold">Date</th>
                                <th class="px-4 py-3 font-semibold">Customer</th>
                                <th class="px-4 py-3 font-semibold">Reference</th>
                                <th class="px-4 py-3 text-right font-semibold">Amount</th>
                                <th class="px-4 py-3 font-semibold">Lines</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="invoice in invoices.data"
                                :key="invoice.id"
                                class="border-b last:border-0 hover:bg-muted/30"
                            >
                                <td class="px-4 py-3 font-medium">
                                    {{ invoice.invoice_number }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ formatDate(invoice.invoice_date) }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ invoice.customer_name }}
                                </td>

                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ invoice.reference_number || '-' }}
                                </td>

                                <td class="px-4 py-3 text-right font-medium">
                                    <div>
                                        {{ formatAmount(invoice.total_amount) }}
                                        {{ invoice.currency_code ?? 'ETB' }}
                                    </div>
                                    <div v-if="invoice.currency_code && invoice.currency_code !== 'ETB'" class="text-xs text-muted-foreground">
                                        {{ formatAmount(invoice.total_etb ?? 0) }} ETB
                                    </div>
                                </td>

                                <td class="px-4 py-3">
                                    {{ invoice.lines_count }}
                                </td>

                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-medium capitalize"
                                        :class="statusClass(invoice.status)"
                                    >
                                        {{ invoice.status }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-right">
                                    <Link
                                        :href="`/cash-sales-invoices/${invoice.id}`"
                                        class="font-medium text-primary hover:underline"
                                    >
                                        View
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="invoices.data.length === 0">
                                <td
                                    colspan="8"
                                    class="px-4 py-12 text-center text-muted-foreground"
                                >
                                    No cash sales invoices found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="invoices.last_page > 1"
                    class="flex flex-wrap items-center justify-between gap-3 border-t p-4"
                >
                    <p class="text-sm text-muted-foreground">
                        Page {{ invoices.current_page }} of {{ invoices.last_page }}
                        ({{ invoices.total }} records)
                    </p>

                    <div class="flex flex-wrap gap-2">
                        <template
                            v-for="link in invoices.links"
                            :key="link.label"
                        >
                            <button
                                v-if="link.url"
                                type="button"
                                class="rounded-md border px-3 py-1.5 text-sm"
                                :class="{
                                    'bg-primary text-primary-foreground': link.active,
                                }"
                                :disabled="link.active"
                                @click="router.visit(link.url)"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
