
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
    payment_method: string;
    payment_type?: string;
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
    cash_account: Account;
    lines: VoucherLine[];
    journal_entry: {
        id: number;
        entry_number: string;
        status: string;
    } | null;
    creator: {
        name: string;
    };
    poster: {
        name: string;
    } | null;
    posted_at: string | null;
}

const props = defineProps<{
    voucher: Voucher;
    taxBreakdown?: TaxBreakdownSummary;
}>();

const postForm = useForm({});

const totalAmount = computed(() =>
    props.voucher.lines.reduce(
        (total, line) => total + Number(line.amount || 0),
        0
    )
);

function formatAmount(amount: string | number): string {
    return Number(amount || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatDate(date: string): string {
    return new Date(`${date.slice(0, 10)}T00:00:00`).toLocaleDateString();
}

function formatDateTime(date: string | null): string {
    if (!date) return '-';
    return new Date(date).toLocaleString();
}

function postVoucher() {
    if (!window.confirm(
        'Are you sure you want to post this Cash Payment Voucher? This will generate and post its Journal Entry.'
    )) {
        return;
    }

    postForm.post(
        `/cash-payment-vouchers/${props.voucher.id}/post`
    );
}
</script>

<template>
    <Head :title="`Cash Payment Voucher ${voucher.voucher_number}`" />

    <div class="space-y-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">
                    {{ voucher.voucher_number }}
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Cash Payment Voucher details
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Link
                    href="/cash-payment-vouchers"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-50"
                >
                    Back to Vouchers
                </Link>

                <button
                    v-if="voucher.status === 'draft'"
                    type="button"
                    @click="postVoucher"
                    :disabled="postForm.processing"
                    class="rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800 disabled:opacity-50"
                >
                    {{ postForm.processing ? 'Posting...' : 'Post Voucher' }}
                </button>
            </div>
        </div>

        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold text-gray-900">
                    Voucher Information
                </h2>

                <span
                    class="rounded-full px-3 py-1 text-sm font-medium capitalize"
                    :class="voucher.status === 'posted'
                        ? 'bg-green-100 text-green-800'
                        : 'bg-yellow-100 text-yellow-800'"
                >
                    {{ voucher.status }}
                </span>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-sm text-gray-500">Voucher Number</p>
                    <p class="mt-1 font-medium text-gray-900">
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
                    <p class="text-sm text-gray-500">Cash Account</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ voucher.cash_account.code }} -
                        {{ voucher.cash_account.name }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Payment Method</p>
                    <p class="mt-1 font-medium capitalize text-gray-900">
                        {{ voucher.payment_method.replace('_', ' ') }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Created By</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ voucher.creator.name }}
                    </p>
                </div>

                <div v-if="voucher.status === 'posted'">
                    <p class="text-sm text-gray-500">Posted By</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ voucher.poster?.name || '-' }}
                    </p>
                </div>

                <div v-if="voucher.status === 'posted'">
                    <p class="text-sm text-gray-500">Posted At</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ formatDateTime(voucher.posted_at) }}
                    </p>
                </div>
            </div>

            <div v-if="voucher.narration" class="mt-6 border-t pt-5">
                <p class="text-sm text-gray-500">Narration</p>
                <p class="mt-1 whitespace-pre-wrap text-gray-900">
                    {{ voucher.narration }}
                </p>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
            <div class="border-b p-6">
                <h2 class="text-lg font-semibold text-gray-900">
                    Payment Allocations
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">#</th>
                            <th class="px-6 py-3">Account</th>
                            <th class="px-6 py-3">Description</th>
                            <th class="px-6 py-3">Taxes</th>
                            <th class="px-6 py-3 text-right">Base ({{ voucher.currency_code ?? 'ETB' }})</th>
                            <th class="px-6 py-3 text-right">Net ({{ voucher.currency_code ?? 'ETB' }})</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="line in voucher.lines"
                            :key="line.id"
                        >
                            <td class="px-6 py-4 text-gray-500">
                                {{ line.line_number }}
                            </td>

                            <td class="px-6 py-4 font-medium text-gray-900">
                                {{ line.account.code }} -
                                {{ line.account.name }}
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ line.description || '-' }}
                            </td>

                            <td class="px-6 py-4 text-xs text-gray-600">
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

                            <td class="px-6 py-4 text-right font-mono tabular-nums">
                                {{ formatDecimalMoney(line.amount) }}
                            </td>

                            <td class="px-6 py-4 text-right font-mono font-medium tabular-nums">
                                {{ formatDecimalMoney(line.net_amount ?? line.amount) }}
                            </td>
                        </tr>
                    </tbody>

                    <tfoot class="border-t bg-gray-50">
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-right font-semibold">
                                Total Payment ({{ voucher.currency_code ?? 'ETB' }})
                            </td>
                            <td class="px-6 py-4 text-right text-lg font-bold tabular-nums">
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
        </div>

        <div
            v-if="voucher.journal_entry"
            class="rounded-xl border border-green-200 bg-green-50 p-6"
        >
            <h2 class="font-semibold text-green-900">
                Generated Journal Entry
            </h2>

            <p class="mt-2 text-sm text-green-800">
                This voucher has generated a Journal Entry.
            </p>

            <Link
                :href="`/journal-entries/${voucher.journal_entry.id}`"
                class="mt-3 inline-block font-medium text-green-800 underline"
            >
                View {{ voucher.journal_entry.entry_number }}
            </Link>
        </div>

        <div
            v-else
            class="rounded-xl border border-yellow-200 bg-yellow-50 p-6"
        >
            <p class="font-medium text-yellow-900">
                No Journal Entry has been generated yet.
            </p>
            <p class="mt-1 text-sm text-yellow-800">
                Posting this draft voucher will generate its accounting entry.
            </p>
        </div>
    </div>
</template>
