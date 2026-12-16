<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    ArrowLeft,
    BookOpen,
    CheckCircle,
    Clock,
    Wallet,
} from '@lucide/vue';
import VoucherShowTaxSummary from '@/components/Accounting/VoucherShowTaxSummary.vue';
import { formatDecimalMoney } from '@/lib/decimalMoney';
import type { TaxBreakdownSummary } from '@/types/accounting';

interface Account {
    id: number;
    code: string;
    name: string;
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
    description: string | null;
    amount: string | number;
    net_amount?: string | number;
    taxes?: VoucherLineTax[];
    account: Account;
}

interface Voucher {
    id: number;
    voucher_number: string;
    voucher_date: string;
    payee_name: string;
    reference_number: string | null;
    narration: string | null;
    currency_code?: string;
    exchange_rate?: string;
    subtotal_amount?: string;
    vat_amount?: string;
    excise_amount?: string;
    wht_amount?: string;
    total_amount?: string;
    total_etb?: string;
    status: string;
    posted_at: string | null;
    petty_cash_account: Account;
    journal_entry: {
        id: number;
        entry_number: string;
    } | null;
    creator: {
        name: string;
    } | null;
    poster: {
        name: string;
    } | null;
    lines: VoucherLine[];
}

const props = defineProps<{
    voucher: Voucher;
    taxBreakdown?: TaxBreakdownSummary;
}>();

const totalAmount = computed(() =>
    props.voucher.lines.reduce(
        (total, line) => total + Number(line.amount),
        0
    )
);

const formatAmount = (amount: number | string) =>
    Number(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const formatDate = (date: string | null) =>
    date ? new Date(date).toLocaleDateString() : '-';

const formatDateTime = (date: string | null) =>
    date ? new Date(date).toLocaleString() : '-';

const postVoucher = () => {
    if (
        !confirm(
            'Are you sure you want to post this petty cash voucher? This will generate and post its Journal Entry.'
        )
    ) {
        return;
    }

    router.post(
        `/petty-cash-payment-vouchers/${props.voucher.id}/post`
    );
};
</script>

<template>
    <Head :title="`Petty Cash Voucher ${voucher.voucher_number}`" />

    <AppLayout>
        <div class="mx-auto max-w-6xl space-y-6 p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link
                        href="/petty-cash-payment-vouchers"
                        class="rounded-lg border p-2 hover:bg-muted"
                    >
                        <ArrowLeft class="h-4 w-4" />
                    </Link>

                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">
                            {{ voucher.voucher_number }}
                        </h1>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Petty Cash Payment Voucher
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <span
                        class="rounded-full px-3 py-1.5 text-xs font-semibold capitalize"
                        :class="voucher.status === 'posted'
                            ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                            : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'"
                    >
                        {{ voucher.status }}
                    </span>

                    <button
                        v-if="voucher.status === 'draft'"
                        type="button"
                        @click="postVoucher"
                        class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground hover:opacity-90"
                    >
                        <CheckCircle class="h-4 w-4" />
                        Post Voucher
                    </button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center gap-2 text-sm text-muted-foreground">
                        <Wallet class="h-4 w-4" />
                        Total Expense
                    </div>
                    <p class="mt-2 text-2xl font-bold tabular-nums">
                        {{ formatAmount(totalAmount) }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center gap-2 text-sm text-muted-foreground">
                        <Clock class="h-4 w-4" />
                        Voucher Date
                    </div>
                    <p class="mt-2 text-xl font-semibold">
                        {{ formatDate(voucher.voucher_date) }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center gap-2 text-sm text-muted-foreground">
                        <BookOpen class="h-4 w-4" />
                        Expense Lines
                    </div>
                    <p class="mt-2 text-2xl font-bold">
                        {{ voucher.lines.length }}
                    </p>
                </div>
            </div>

            <section class="rounded-xl border bg-card p-6">
                <h2 class="mb-5 text-lg font-semibold">
                    Voucher Information
                </h2>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs text-muted-foreground">Voucher Number</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.voucher_number }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">Payee</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.payee_name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">Reference Number</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.reference_number || '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">Petty Cash Fund</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.petty_cash_account.code }}
                            · {{ voucher.petty_cash_account.name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">Created By</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.creator?.name || '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">Posted By</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.poster?.name || '-' }}
                        </p>
                    </div>
                </div>

                <div v-if="voucher.narration" class="mt-5 border-t pt-4">
                    <p class="text-xs text-muted-foreground">Narration</p>
                    <p class="mt-1 whitespace-pre-wrap text-sm">
                        {{ voucher.narration }}
                    </p>
                </div>
            </section>

            <section class="overflow-hidden rounded-xl border bg-card">
                <div class="border-b p-6">
                    <h2 class="text-lg font-semibold">
                        Expense Allocations
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Accounts charged for this petty cash payment.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Expense Account</th>
                                <th class="px-4 py-3">Description</th>
                                <th class="px-4 py-3">Taxes</th>
                                <th class="px-4 py-3 text-right">Base ({{ voucher.currency_code ?? 'ETB' }})</th>
                                <th class="px-4 py-3 text-right">Net ({{ voucher.currency_code ?? 'ETB' }})</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="line in voucher.lines"
                                :key="line.id"
                                class="border-t"
                            >
                                <td class="px-4 py-3">
                                    {{ line.line_number }}
                                </td>

                                <td class="px-4 py-3">
                                    <p class="font-medium">
                                        {{ line.account.code }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ line.account.name }}
                                    </p>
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

                                <td class="px-4 py-3 text-right font-mono tabular-nums">
                                    {{ formatDecimalMoney(line.amount) }}
                                </td>

                                <td class="px-4 py-3 text-right font-mono font-medium tabular-nums">
                                    {{ formatDecimalMoney(line.net_amount ?? line.amount) }}
                                </td>
                            </tr>
                        </tbody>

                        <tfoot class="border-t bg-muted/30">
                            <tr>
                                <td colspan="5" class="px-4 py-4 text-right font-semibold">
                                    Total Expense ({{ voucher.currency_code ?? 'ETB' }})
                                </td>
                                <td class="px-4 py-4 text-right text-base font-bold tabular-nums">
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
                            mode-label="Total Payable"
                        />
                    </div>
                </div>
            </section>

            <section
                v-if="voucher.status === 'posted' && voucher.journal_entry"
                class="rounded-xl border border-green-200 bg-green-50/50 p-6 dark:border-green-900 dark:bg-green-900/10"
            >
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 font-semibold">
                            <CheckCircle class="h-5 w-5 text-green-600" />
                            Journal Entry Generated
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            This voucher has been posted to the General Ledger.
                        </p>
                    </div>

                    <Link
                        :href="`/journal-entries/${voucher.journal_entry.id}`"
                        class="inline-flex items-center gap-2 rounded-lg border bg-background px-4 py-2 text-sm font-medium hover:bg-muted"
                    >
                        <BookOpen class="h-4 w-4" />
                        {{ voucher.journal_entry.entry_number }}
                    </Link>
                </div>

                <div class="mt-4 grid gap-3 border-t border-green-200 pt-4 text-sm dark:border-green-900 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Posted By</p>
                        <p class="mt-1 font-medium">
                            {{ voucher.poster?.name || '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">Posted At</p>
                        <p class="mt-1 font-medium">
                            {{ formatDateTime(voucher.posted_at) }}
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>