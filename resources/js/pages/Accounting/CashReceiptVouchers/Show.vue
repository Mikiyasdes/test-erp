<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, FileText, Receipt } from '@lucide/vue';
import VoucherShowTaxSummary from '@/components/Accounting/VoucherShowTaxSummary.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDecimalMoney } from '@/lib/decimalMoney';
import type { TaxBreakdownSummary } from '@/types/accounting';

interface Account {
    id: number;
    code: string;
    name: string;
    type: string;
}

interface VoucherLineTax {
    id: number;
    tax_name: string;
    tax_amount: string;
    direction: string;
}

interface VoucherLine {
    id: number;
    line_number: number;
    account_id: number;
    description: string | null;
    amount: string | number;
    net_amount?: string | number;
    taxes?: VoucherLineTax[];
    account: Account;
}

interface JournalEntry {
    id: number;
    entry_number: string;
    status: string;
}

interface Voucher {
    id: number;
    voucher_number: string;
    voucher_date: string;
    received_from: string;
    reference_number: string | null;
    receiving_account: Account;
    payment_method: string;
    currency_code?: string;
    exchange_rate?: string;
    subtotal_amount?: string;
    vat_amount?: string;
    excise_amount?: string;
    wht_amount?: string;
    narration: string | null;
    status: string;
    total_amount?: string | number;
    total_etb?: string | number;
    journal_entry_id: number | null;
    journal_entry: JournalEntry | null;
    lines: VoucherLine[];
    creator: { name: string } | null;
    poster: { name: string } | null;
    posted_at: string | null;
}

const props = defineProps<{
    voucher: Voucher;
    taxBreakdown?: TaxBreakdownSummary;
}>();

const totalAmount = props.voucher.lines.reduce(
    (sum, line) => sum + Number(line.amount),
    0,
);

const formatMoney = (amount: number | string) =>
    new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(amount));

const formatDate = (date: string) =>
    new Date(date).toLocaleDateString();

function postVoucher() {
    if (
        confirm(
            'Post this cash receipt voucher? This will create and post its Journal Entry.',
        )
    ) {
        router.post(
            `/cash-receipt-vouchers/${props.voucher.id}/post`,
        );
    }
}
</script>

<template>
    <Head :title="`CRV ${voucher.voucher_number}`" />

    <AppLayout>
        <div class="mx-auto max-w-6xl space-y-6 p-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <Link
                        href="/cash-receipt-vouchers"
                        class="rounded-lg border p-2 hover:bg-muted"
                    >
                        <ArrowLeft class="h-4 w-4" />
                    </Link>

                    <div>
                        <h1 class="text-2xl font-bold">
                            {{ voucher.voucher_number }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            Cash Receipt Voucher Details
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="rounded-full px-3 py-1.5 text-sm font-medium capitalize"
                        :class="
                            voucher.status === 'posted'
                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'
                        "
                    >
                        {{ voucher.status }}
                    </span>

                    <button
                        v-if="voucher.status === 'draft'"
                        type="button"
                        @click="postVoucher"
                        class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        Post Voucher
                    </button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border bg-card p-5">
                    <p class="text-sm text-muted-foreground">
                        Total Receipt
                    </p>
                    <p class="mt-2 text-2xl font-bold tabular-nums">
                        {{ formatMoney(totalAmount) }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <p class="text-sm text-muted-foreground">
                        Allocation Lines
                    </p>
                    <p class="mt-2 text-2xl font-bold">
                        {{ voucher.lines.length }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <p class="text-sm text-muted-foreground">
                        Payment Method
                    </p>
                    <p class="mt-2 text-xl font-semibold capitalize">
                        {{ voucher.payment_method.replace('_', ' ') }}
                    </p>
                </div>
            </div>

            <div class="rounded-xl border bg-card p-5">
                <div class="mb-5 flex items-center gap-2">
                    <Receipt class="h-5 w-5 text-muted-foreground" />
                    <h2 class="text-lg font-semibold">
                        Receipt Information
                    </h2>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-sm text-muted-foreground">Voucher Number</p>
                        <p class="mt-1 font-medium">{{ voucher.voucher_number }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Voucher Date</p>
                        <p class="mt-1 font-medium">{{ formatDate(voucher.voucher_date) }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Received From</p>
                        <p class="mt-1 font-medium">{{ voucher.received_from }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Reference Number</p>
                        <p class="mt-1 font-medium">{{ voucher.reference_number || '—' }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Receiving Account</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.receiving_account.code }} -
                            {{ voucher.receiving_account.name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-muted-foreground">Created By</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.creator?.name || '—' }}
                        </p>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-sm text-muted-foreground">Narration</p>
                        <p class="mt-1 whitespace-pre-wrap font-medium">
                            {{ voucher.narration || '—' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border bg-card">
                <div class="border-b p-5">
                    <h2 class="text-lg font-semibold">
                        Receipt Allocation Lines
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Accounts credited when this receipt is posted.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">#</th>
                                <th class="px-4 py-3 font-medium">Account</th>
                                <th class="px-4 py-3 font-medium">Description</th>
                                <th class="px-4 py-3 font-medium">Taxes</th>
                                <th class="px-4 py-3 text-right font-medium">Base ({{ voucher.currency_code ?? 'ETB' }})</th>
                                <th class="px-4 py-3 text-right font-medium">Net ({{ voucher.currency_code ?? 'ETB' }})</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="line in voucher.lines"
                                :key="line.id"
                                class="border-t"
                            >
                                <td class="px-4 py-3">{{ line.line_number }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ line.account.name }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ line.account.code }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    {{ line.description || '—' }}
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
                                    <span v-else>—</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums">
                                    {{ formatDecimalMoney(line.amount) }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-medium tabular-nums">
                                    {{ formatDecimalMoney(line.net_amount ?? line.amount) }}
                                </td>
                            </tr>
                        </tbody>

                        <tfoot>
                            <tr class="border-t bg-muted/30">
                                <td colspan="5" class="px-4 py-4 text-right font-semibold">
                                    Total Receipt ({{ voucher.currency_code ?? 'ETB' }})
                                </td>
                                <td class="px-4 py-4 text-right font-bold tabular-nums">
                                    {{ formatDecimalMoney(voucher.total_amount ?? totalAmount) }} {{ voucher.currency_code ?? 'ETB' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="flex justify-end border-t p-5">
                    <div class="w-full md:w-96">
                        <VoucherShowTaxSummary
                            :currency-code="voucher.currency_code"
                            :exchange-rate="voucher.exchange_rate"
                            :subtotal-amount="voucher.subtotal_amount ?? totalAmount"
                            :vat-amount="voucher.vat_amount"
                            :excise-amount="voucher.excise_amount"
                            :wht-amount="voucher.wht_amount"
                            :total-amount="voucher.total_amount ?? totalAmount"
                            :total-etb="voucher.total_etb ?? totalAmount"
                            :tax-breakdown="taxBreakdown"
                            mode-label="Total Receivable"
                        />
                    </div>
                </div>
            </div>

            <div
                v-if="voucher.status === 'posted'"
                class="rounded-xl border bg-card p-5"
            >
                <div class="mb-4 flex items-center gap-2">
                    <FileText class="h-5 w-5 text-muted-foreground" />
                    <h2 class="text-lg font-semibold">
                        Accounting Record
                    </h2>
                </div>

                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-sm text-muted-foreground">
                            Generated Journal Entry
                        </p>
                        <p class="mt-1 font-semibold">
                            {{ voucher.journal_entry?.entry_number || `Journal Entry #${voucher.journal_entry_id}` }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Posted by {{ voucher.poster?.name || '—' }}
                            <span v-if="voucher.posted_at">
                                on {{ formatDate(voucher.posted_at) }}
                            </span>
                        </p>
                    </div>

                    <Link
                        v-if="voucher.journal_entry_id"
                        :href="`/journal-entries/${voucher.journal_entry_id}`"
                        class="inline-flex items-center justify-center rounded-lg border px-4 py-2 text-sm font-medium hover:bg-muted"
                    >
                        View Journal Entry
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
