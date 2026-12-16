
<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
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
    amount: string;
    vat_amount?: string;
    excise_amount?: string;
    wht_amount?: string;
    net_amount?: string;
    net_amount_etb?: string;
    taxes?: VoucherLineTax[];
    account: Account;
}

interface JournalEntry {
    id: number;
    entry_number: string;
    status: string;
}

interface User {
    id: number;
    name: string;
}

interface PaymentVoucher {
    id: number;
    voucher_number: string;
    voucher_date: string;
    payee_name: string;
    reference_number: string | null;
    payment_method: string;
    payment_type?: string;
    currency_code?: string;
    exchange_rate?: string;
    subtotal_amount?: string;
    vat_amount?: string;
    excise_amount?: string;
    wht_amount?: string;
    total_amount?: string;
    subtotal_etb?: string;
    vat_etb?: string;
    excise_etb?: string;
    wht_etb?: string;
    total_etb?: string;
    narration: string | null;
    status: string;
    posted_at: string | null;
    lines: VoucherLine[];
    bank_account: Account;
    journal_entry: JournalEntry | null;
    creator: User | null;
    poster: User | null;
}

const props = defineProps<{
    voucher: PaymentVoucher;
    taxBreakdown?: TaxBreakdownSummary;
}>();

const postForm = useForm({});

const totalAmount = computed(() =>
    props.voucher.lines.reduce(
        (total, line) => total + Number(line.amount || 0),
        0,
    ),
);

function formatAmount(amount: number | string): string {
    return new Intl.NumberFormat('en-ET', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(amount));
}

function formatDate(date: string | null): string {
    if (!date) return '-';

    return new Date(date).toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function formatDateTime(date: string | null): string {
    if (!date) return '-';

    return new Date(date).toLocaleString('en-GB');
}

function postVoucher() {
    if (!window.confirm(
        'Are you sure you want to post this Payment Voucher? This will generate and post its accounting journal entry.',
    )) {
        return;
    }

    postForm.post(`/payment-vouchers/${props.voucher.id}/post`);
}

const statusClass = computed(() =>
    props.voucher.status === 'posted'
        ? 'bg-green-100 text-green-700'
        : 'bg-amber-100 text-amber-700',
);
</script>

<template>
    <Head :title="`Payment Voucher ${voucher.voucher_number}`" />

    <div class="space-y-6 p-6">
        <!-- Header -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 text-sm text-gray-500">
                    Accounting / Payment / Payment Vouchers
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold text-gray-900">
                        {{ voucher.voucher_number }}
                    </h1>

                    <span
                        class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                        :class="statusClass"
                    >
                        {{ voucher.status }}
                    </span>
                </div>

                <p class="mt-1 text-sm text-gray-500">
                    Payment Voucher details and accounting information.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Link
                    href="/payment-vouchers"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Back to vouchers
                </Link>

                <button
                    v-if="voucher.status === 'draft'"
                    type="button"
                    @click="postVoucher"
                    :disabled="postForm.processing"
                    class="rounded-lg bg-green-600 px-5 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50"
                >
                    {{ postForm.processing ? 'Posting...' : 'Post Voucher' }}
                </button>
            </div>
        </div>

        <!-- Voucher information -->
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-semibold text-gray-900">
                Voucher Information
            </h2>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div>
                    <p class="text-sm text-gray-500">Voucher Number</p>
                    <p class="mt-1 font-semibold text-gray-900">
                        {{ voucher.voucher_number }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Voucher Date</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ formatDate(voucher.voucher_date) }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Payee</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ voucher.payee_name }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Reference Number</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ voucher.reference_number || '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Payment Method</p>
                    <p class="mt-1 font-medium capitalize text-gray-900">
                        {{ voucher.payment_method.replaceAll('_', ' ') }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Bank Account</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ voucher.bank_account.code }} -
                        {{ voucher.bank_account.name }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Created By</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ voucher.creator?.name || '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Posted By</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ voucher.poster?.name || '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Posted At</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ formatDateTime(voucher.posted_at) }}
                    </p>
                </div>

                <div class="md:col-span-3">
                    <p class="text-sm text-gray-500">Narration</p>
                    <p class="mt-1 whitespace-pre-wrap text-gray-900">
                        {{ voucher.narration || '-' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Payment lines -->
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 p-5">
                <h2 class="text-lg font-semibold text-gray-900">
                    Payment Allocations
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Accounts and amounts allocated to this payment.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[750px] text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-4 font-semibold">Line</th>
                            <th class="px-5 py-4 font-semibold">Account</th>
                            <th class="px-5 py-4 font-semibold">Description</th>
                            <th class="px-5 py-4 font-semibold">Taxes</th>
                            <th class="px-5 py-4 text-right font-semibold">Base ({{ voucher.currency_code ?? 'ETB' }})</th>
                            <th class="px-5 py-4 text-right font-semibold">Net ({{ voucher.currency_code ?? 'ETB' }})</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="line in voucher.lines"
                            :key="line.id"
                        >
                            <td class="px-5 py-4 text-gray-600">
                                {{ line.line_number }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-medium text-gray-900">
                                    {{ line.account.name }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ line.account.code }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ line.description || '-' }}
                            </td>

                            <td class="px-5 py-4 text-xs text-gray-600">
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

                            <td class="whitespace-nowrap px-5 py-4 text-right font-mono text-gray-900">
                                {{ formatDecimalMoney(line.amount) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-mono font-medium text-gray-900">
                                {{ formatDecimalMoney(line.net_amount ?? line.amount) }}
                            </td>
                        </tr>

                        <tr v-if="voucher.lines.length === 0">
                            <td colspan="6" class="px-5 py-8 text-center text-gray-500">
                                No payment lines found.
                            </td>
                        </tr>
                    </tbody>

                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="5" class="px-5 py-4 text-right font-semibold text-gray-700">
                                Total Payment ({{ voucher.currency_code ?? 'ETB' }})
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right text-base font-bold text-gray-900">
                                {{ formatDecimalMoney(voucher.total_amount ?? totalAmount) }} {{ voucher.currency_code ?? 'ETB' }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex justify-end border-t border-gray-200 p-5">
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

        <!-- Generated journal entry -->
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">
                Accounting Journal Entry
            </h2>

            <div v-if="voucher.journal_entry">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500">
                            Generated Journal Entry
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">
                            {{ voucher.journal_entry.entry_number }}
                        </p>
                    </div>

                    <Link
                        :href="`/journal-entries/${voucher.journal_entry.id}`"
                        class="rounded-lg border border-blue-600 px-4 py-2 text-sm font-medium text-blue-600 hover:bg-blue-50"
                    >
                        View Journal Entry
                    </Link>
                </div>

                <p class="mt-3 text-sm text-green-700">
                    This voucher has an automatically generated accounting entry.
                </p>
            </div>

            <div v-else class="rounded-lg bg-amber-50 p-4">
                <p class="text-sm font-medium text-amber-800">
                    No journal entry has been generated yet.
                </p>

                <p class="mt-1 text-sm text-amber-700">
                    The journal entry will be generated automatically when this voucher is posted.
                </p>
            </div>
        </section>
    </div>
</template>

