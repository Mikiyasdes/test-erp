
<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, FileText, BookOpen, CheckCircle, Clock } from '@lucide/vue';
import VoucherShowTaxSummary from '@/components/Accounting/VoucherShowTaxSummary.vue';
import { formatDecimalMoney } from '@/lib/decimalMoney';
import type { TaxBreakdownSummary } from '@/types/accounting';

interface Account {
    id: number;
    code: string;
    name: string;
}

interface InvoiceLineTax {
    id: number;
    tax_name: string;
    tax_amount: string;
    direction: string;
}

interface InvoiceLine {
    id: number;
    line_number: number;
    account_id: number;
    description: string | null;
    amount: string | number;
    net_amount?: string | number;
    taxes?: InvoiceLineTax[];
    account: Account;
}

interface JournalEntry {
    id: number;
    entry_number: string;
}

interface Invoice {
    id: number;
    invoice_number: string;
    invoice_date: string;
    customer_name: string;
    reference_number: string | null;
    payment_method: string;
    currency_code?: string;
    exchange_rate?: string;
    subtotal_amount?: string;
    vat_amount?: string;
    excise_amount?: string;
    wht_amount?: string;
    total_amount?: string;
    total_etb?: string;
    narration: string | null;
    status: string;
    posted_at: string | null;
    lines: InvoiceLine[];
    receiving_account: Account;
    journal_entry: JournalEntry | null;
    creator: { name: string } | null;
    poster: { name: string } | null;
}

const props = defineProps<{
    invoice: Invoice;
    taxBreakdown?: TaxBreakdownSummary;
}>();

const totalAmount = props.invoice.lines.reduce(
    (total, line) => total + Number(line.amount),
    0
);

function formatAmount(amount: number | string): string {
    return Number(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString();
}

function formatDateTime(date: string | null): string {
    return date ? new Date(date).toLocaleString() : '-';
}

function postInvoice() {
    if (
        confirm(
            'Are you sure you want to post this invoice? This will generate and post its Journal Entry.'
        )
    ) {
        router.post(`/cash-sales-invoices/${props.invoice.id}/post`);
    }
}
</script>

<template>
    <Head :title="`Invoice ${invoice.invoice_number}`" />

    <AppLayout>
        <div class="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link
                        href="/cash-sales-invoices"
                        class="rounded-lg border p-2 hover:bg-muted"
                    >
                        <ArrowLeft class="h-4 w-4" />
                    </Link>

                    <div>
                        <h1 class="text-2xl font-bold">
                            {{ invoice.invoice_number }}
                        </h1>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Cash Sales Invoice Details
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium capitalize"
                        :class="
                            invoice.status === 'posted'
                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'
                        "
                    >
                        <CheckCircle v-if="invoice.status === 'posted'" class="h-4 w-4" />
                        <Clock v-else class="h-4 w-4" />
                        {{ invoice.status }}
                    </span>

                    <button
                        v-if="invoice.status === 'draft'"
                        type="button"
                        @click="postInvoice"
                        class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    >
                        Post Invoice
                    </button>
                </div>
            </div>

            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Invoice Date</p>
                    <p class="mt-2 font-semibold">
                        {{ formatDate(invoice.invoice_date) }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Customer</p>
                    <p class="mt-2 font-semibold">
                        {{ invoice.customer_name }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Payment Method</p>
                    <p class="mt-2 font-semibold capitalize">
                        {{ invoice.payment_method.replace('_', ' ') }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Invoice Total</p>
                    <p class="mt-2 text-xl font-bold">
                        {{ formatAmount(totalAmount) }}
                    </p>
                </div>
            </section>

            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-4 text-lg font-semibold">
                    Invoice Information
                </h2>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-sm text-muted-foreground">Invoice Number</p>
                        <p class="mt-1 font-medium">{{ invoice.invoice_number }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Reference Number</p>
                        <p class="mt-1 font-medium">
                            {{ invoice.reference_number || '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Receiving Account</p>
                        <p class="mt-1 font-medium">
                            {{ invoice.receiving_account.code }} -
                            {{ invoice.receiving_account.name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Created By</p>
                        <p class="mt-1 font-medium">
                            {{ invoice.creator?.name || '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Posted By</p>
                        <p class="mt-1 font-medium">
                            {{ invoice.poster?.name || '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Posted At</p>
                        <p class="mt-1 font-medium">
                            {{ formatDateTime(invoice.posted_at) }}
                        </p>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-sm text-muted-foreground">Narration</p>
                        <p class="mt-1 font-medium">
                            {{ invoice.narration || '-' }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-xl border bg-card">
                <div class="border-b p-5">
                    <h2 class="text-lg font-semibold">Sales Lines</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Revenue Account</th>
                                <th class="px-4 py-3">Description</th>
                                <th class="px-4 py-3">Taxes</th>
                                <th class="px-4 py-3 text-right">Base ({{ invoice.currency_code ?? 'ETB' }})</th>
                                <th class="px-4 py-3 text-right">Net ({{ invoice.currency_code ?? 'ETB' }})</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="line in invoice.lines"
                                :key="line.id"
                                class="border-b last:border-0"
                            >
                                <td class="px-4 py-3">{{ line.line_number }}</td>
                                <td class="px-4 py-3 font-medium">
                                    {{ line.account.code }} - {{ line.account.name }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ line.description || '-' }}
                                </td>
                                <td class="px-4 py-3 text-xs text-muted-foreground">
                                    <div v-if="line.taxes && line.taxes.length" class="space-y-0.5">
                                        <div v-for="t in line.taxes" :key="t.id">
                                            {{ t.tax_name }}:
                                            <span class="font-mono">
                                                {{ t.direction === 'deduct' ? '-' : '' }}{{ formatDecimalMoney(t.tax_amount) }}
                                            </span>
                                        </div>
                                    </div>
                                    <span v-else>-</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono">
                                    {{ formatDecimalMoney(line.amount) }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-medium">
                                    {{ formatDecimalMoney(line.net_amount ?? line.amount) }}
                                </td>
                            </tr>
                        </tbody>

                        <tfoot class="bg-muted/30">
                            <tr>
                                <td colspan="5" class="px-4 py-4 text-right font-semibold">
                                    Invoice Total ({{ invoice.currency_code ?? 'ETB' }})
                                </td>
                                <td class="px-4 py-4 text-right text-lg font-bold">
                                    {{ formatDecimalMoney(invoice.total_amount ?? totalAmount) }} {{ invoice.currency_code ?? 'ETB' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="flex justify-end border-t p-5">
                    <div class="w-full md:w-96">
                        <VoucherShowTaxSummary
                            :currency-code="invoice.currency_code"
                            :exchange-rate="invoice.exchange_rate"
                            :subtotal-amount="invoice.subtotal_amount ?? totalAmount"
                            :vat-amount="invoice.vat_amount"
                            :excise-amount="invoice.excise_amount"
                            :wht-amount="invoice.wht_amount"
                            :total-amount="invoice.total_amount ?? totalAmount"
                            :total-etb="invoice.total_etb ?? totalAmount"
                            :tax-breakdown="taxBreakdown"
                            mode-label="Total Receivable"
                        />
                    </div>
                </div>
            </section>

            <section
                v-if="invoice.journal_entry"
                class="rounded-xl border bg-card p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <BookOpen class="h-5 w-5 text-muted-foreground" />
                        <div>
                            <h2 class="font-semibold">Generated Journal Entry</h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ invoice.journal_entry.entry_number }}
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="`/journal-entries/${invoice.journal_entry.id}`"
                        class="font-medium text-primary hover:underline"
                    >
                        View Journal Entry
                    </Link>
                </div>
            </section>

            <div class="flex justify-end">
                <Link
                    href="/cash-sales-invoices"
                    class="inline-flex items-center gap-2 rounded-lg border px-4 py-2 text-sm font-medium hover:bg-muted"
                >
                    <FileText class="h-4 w-4" />
                    Back to Invoices
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
