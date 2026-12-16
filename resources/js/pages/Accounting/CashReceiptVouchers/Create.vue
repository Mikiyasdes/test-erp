<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import CurrencyExchangeFields from '@/components/Accounting/CurrencyExchangeFields.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import TaxMultiSelect from '@/components/Accounting/TaxMultiSelect.vue';
import VoucherCalculationSummary from '@/components/Accounting/VoucherCalculationSummary.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { compareDecimal, formatDecimalMoney } from '@/lib/decimalMoney';
import {
    aggregateVoucherTotals,
    calculateVoucherLine,
} from '@/lib/taxCalculator';
import type {
    CurrencyOption,
    LineTaxSelection,
    TaxOption,
} from '@/types/accounting';

interface Account {
    id: number;
    code: string;
    name: string;
    type: string;
}

const props = defineProps<{
    accounts: Account[];
    receivingAccounts: Account[];
    currencies: CurrencyOption[];
    taxes: TaxOption[];
}>();

interface ReceiptLine {
    account_id: number | '';
    description: string;
    cash_flow_activity: '' | 'operating' | 'investing' | 'financing';
    amount: string;
    taxes: LineTaxSelection[];
}

const form = useForm({
    voucher_date: new Date().toLocaleDateString('en-CA'),
    received_from: '',
    reference_number: '',
    receiving_account_id: '' as number | '',
    payment_method: 'cash',
    currency_code: 'ETB',
    exchange_rate: '1',
    narration: '',
    lines: [
        {
            account_id: '' as number | '',
            description: '',
            cash_flow_activity: '',
            amount: '',
            taxes: [],
        },
    ] as ReceiptLine[],
});

const totals = computed(() =>
    aggregateVoucherTotals(
        form.lines,
        form.currency_code,
        form.exchange_rate,
        props.taxes,
    ),
);

function lineCalc(line: ReceiptLine) {
    const rate =
        form.currency_code === 'ETB'
            ? '1'
            : compareDecimal(form.exchange_rate, 0) > 0
              ? form.exchange_rate
              : '1';
    return calculateVoucherLine(line.amount, rate, line.taxes, props.taxes);
}

const allocationAccounts = computed(() =>
    props.accounts.filter(
        (account) => account.id !== Number(form.receiving_account_id),
    ),
);

const receivingAccountOptions = computed(() =>
    props.receivingAccounts.map((account) => ({
        value: account.id,
        label: `${account.code} - ${account.name}`,
        sublabel: account.type,
    })),
);

const paymentMethodOptions = [
    { value: 'cash', label: 'Cash' },
    { value: 'bank_transfer', label: 'Bank Transfer' },
    { value: 'cheque', label: 'Cheque' },
    { value: 'other', label: 'Other' },
];

const allocationAccountOptions = computed(() =>
    allocationAccounts.value.map((account) => ({
        value: account.id,
        label: `${account.code} - ${account.name}`,
        sublabel: account.type,
    })),
);

function addLine() {
    form.lines.push({
        account_id: '',
        description: '',
        cash_flow_activity: '',
        amount: '',
        taxes: [],
    });
}

function removeLine(index: number) {
    if (form.lines.length > 1) {
        form.lines.splice(index, 1);
    }
}

function submit() {
    form.post('/cash-receipt-vouchers');
}
</script>

<template>
    <Head title="Create Cash Receipt Voucher" />

    <AppLayout>
        <div class="mx-auto max-w-6xl space-y-6 p-6">
            <div class="flex items-center gap-3">
                <Link
                    href="/cash-receipt-vouchers"
                    class="rounded-lg border p-2 hover:bg-muted"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Link>

                <div>
                    <h1 class="text-2xl font-bold">
                        Create Cash Receipt Voucher
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Record money received from customers or other sources.
                    </p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <div class="rounded-xl border bg-card p-5">
                    <h2 class="mb-4 text-lg font-semibold">
                        Receipt Information
                    </h2>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Voucher Date *
                            </label>
                            <input
                                v-model="form.voucher_date"
                                type="date"
                                required
                                class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                            />
                            <p v-if="form.errors.voucher_date" class="mt-1 text-sm text-red-600">
                                {{ form.errors.voucher_date }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Received From *
                            </label>
                            <input
                                v-model="form.received_from"
                                type="text"
                                maxlength="150"
                                required
                                placeholder="Customer or payer name"
                                class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                            />
                            <p v-if="form.errors.received_from" class="mt-1 text-sm text-red-600">
                                {{ form.errors.received_from }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Reference Number
                            </label>
                            <input
                                v-model="form.reference_number"
                                type="text"
                                maxlength="50"
                                placeholder="Bank reference, receipt reference..."
                                class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                            />
                            <p v-if="form.errors.reference_number" class="mt-1 text-sm text-red-600">
                                {{ form.errors.reference_number }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Receiving Cash / Bank Account *
                            </label>
                            <SearchableSelect
                                v-model="form.receiving_account_id"
                                :options="receivingAccountOptions"
                                variant="card"
                                required
                                placeholder="Select receiving account"
                                search-placeholder="Type cash or bank account..."
                            />
                            <p v-if="form.errors.receiving_account_id" class="mt-1 text-sm text-red-600">
                                {{ form.errors.receiving_account_id }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Payment Method *
                            </label>
                            <SearchableSelect
                                v-model="form.payment_method"
                                :options="paymentMethodOptions"
                                variant="card"
                                required
                                search-placeholder="Type payment method..."
                            />
                            <p v-if="form.errors.payment_method" class="mt-1 text-sm text-red-600">
                                {{ form.errors.payment_method }}
                            </p>
                        </div>

                        <div class="md:col-span-2">
                            <CurrencyExchangeFields
                                :currencies="currencies"
                                :currency-code="form.currency_code"
                                :exchange-rate="form.exchange_rate"
                                :currency-error="form.errors.currency_code"
                                :exchange-rate-error="form.errors.exchange_rate"
                                variant="card"
                                @update:currency-code="form.currency_code = $event"
                                @update:exchange-rate="form.exchange_rate = $event"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium">
                                Narration
                            </label>
                            <textarea
                                v-model="form.narration"
                                rows="2"
                                maxlength="5000"
                                placeholder="Explain the purpose of this receipt..."
                                class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                            />
                            <p v-if="form.errors.narration" class="mt-1 text-sm text-red-600">
                                {{ form.errors.narration }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border bg-card">
                    <div class="flex items-center justify-between border-b p-5">
                        <div>
                            <h2 class="text-lg font-semibold">
                                Receipt Allocations
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                Select the accounts explaining why the money was received and any applicable taxes.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="addLine"
                            class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium hover:bg-muted"
                        >
                            <Plus class="h-4 w-4" />
                            Add Line
                        </button>
                    </div>

                    <div class="space-y-4 p-5">
                        <div
                            v-for="(line, index) in form.lines"
                            :key="index"
                            class="space-y-3 rounded-lg border p-4"
                        >
                            <div class="grid gap-4 md:grid-cols-[1.2fr_1.5fr_1fr_auto]">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium">
                                        Account *
                                    </label>
                                    <SearchableSelect
                                        v-model="line.account_id"
                                        :options="allocationAccountOptions"
                                        variant="card"
                                        required
                                        placeholder="Select account"
                                        search-placeholder="Type account code or name..."
                                    />
                                    <p
                                        v-if="form.errors[`lines.${index}.account_id`]"
                                        class="mt-1 text-xs text-red-600"
                                    >
                                        {{ form.errors[`lines.${index}.account_id`] }}
                                    </p>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium">
                                        Description
                                    </label>
                                    <input
                                        v-model="line.description"
                                        type="text"
                                        maxlength="1000"
                                        placeholder="Allocation details"
                                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                                    />
                                </div>

                                <div>
    <label class="mb-1.5 block text-sm font-medium">
        Cash Flow Classification *
    </label>

    <select
        v-model="line.cash_flow_activity"
        required
        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
    >
        <option value="operating">Operating</option>
        <option value="investing">Investing</option>
        <option value="financing">Financing</option>
        <option value="" disabled>Select cash flow classification</option>
    </select>

    <p
        v-if="form.errors[`lines.${index}.cash_flow_activity`]"
        class="mt-1 text-xs text-red-600"
    >
        {{ form.errors[`lines.${index}.cash_flow_activity`] }}
    </p>
</div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium">
                                        Base Amount ({{ form.currency_code }}) *
                                    </label>
                                    <input
                                        v-model="line.amount"
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        required
                                        placeholder="0.00"
                                        class="w-full rounded-lg border bg-background px-3 py-2 text-right font-mono text-sm"
                                    />
                                    <p v-if="form.currency_code !== 'ETB' && compareDecimal(form.exchange_rate, 0) > 0" class="mt-1 text-right text-xs text-muted-foreground">
                                        ≈ {{ formatDecimalMoney(lineCalc(line).base_amount_etb) }} ETB
                                    </p>
                                    <p
                                        v-if="form.errors[`lines.${index}.amount`]"
                                        class="mt-1 text-xs text-red-600"
                                    >
                                        {{ form.errors[`lines.${index}.amount`] }}
                                    </p>
                                </div>

                                <div class="flex items-end">
                                    <button
                                        type="button"
                                        @click="removeLine(index)"
                                        :disabled="form.lines.length === 1"
                                        class="rounded-lg border p-2 text-red-600 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-30"
                                        title="Remove line"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-start justify-between gap-4 border-t pt-3">
                                <div class="flex-1">
                                    <span class="mb-1 block text-xs font-medium text-muted-foreground">
                                        Taxes
                                    </span>
                                    <TaxMultiSelect
                                        v-model="line.taxes"
                                        :taxes="taxes"
                                        :currency-code="form.currency_code"
                                        :error="form.errors[`lines.${index}.taxes`]"
                                    />
                                </div>

                                <div class="text-right text-xs text-muted-foreground">
                                    <div>
                                        Line Net Receivable:
                                        <strong class="font-mono text-foreground">
                                            {{ formatDecimalMoney(lineCalc(line).net_amount) }} {{ form.currency_code }}
                                        </strong>
                                    </div>
                                    <div v-if="form.currency_code !== 'ETB' && compareDecimal(form.exchange_rate, 0) > 0" class="text-[#f08109]">
                                        {{ formatDecimalMoney(lineCalc(line).net_amount_etb) }} ETB
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p v-if="form.errors.lines" class="text-sm text-red-600">
                            {{ form.errors.lines }}
                        </p>
                    </div>

                    <div class="flex justify-end border-t bg-muted/30 p-5">
                        <div class="w-full md:w-96">
                            <VoucherCalculationSummary
                                :totals="totals"
                                mode-label="Total Receivable"
                            />
                        </div>
                    </div>
                </div>

                <div
                    v-if="Object.keys(form.errors).length"
                    class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-700"
                >
                    Please correct the validation errors before submitting.
                </div>

                <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                    <Link
                        href="/cash-receipt-vouchers"
                        class="rounded-lg border px-5 py-2.5 text-center text-sm font-medium hover:bg-muted"
                    >
                        Cancel
                    </Link>

                    <button
                        type="submit"
                        :disabled="form.processing || compareDecimal(totals.total_amount, 0) <= 0"
                        class="rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : 'Save Draft Voucher' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
