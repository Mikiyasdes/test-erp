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
}

interface Line {
    account_id: string;
    description: string;
    amount: string;
    taxes: LineTaxSelection[];
}

const props = defineProps<{
    receivingAccounts: Account[];
    revenueAccounts: Account[];
    currencies: CurrencyOption[];
    taxes: TaxOption[];
}>();

const form = useForm({
    invoice_date: new Date().toLocaleDateString('en-CA'),
    customer_name: '',
    reference_number: '',
    receiving_account_id: '',
    payment_method: 'cash',
    currency_code: 'ETB',
    exchange_rate: '1',
    narration: '',
    lines: [
        {
            account_id: '',
            description: '',
            amount: '',
            taxes: [],
        },
    ] as Line[],
});

const totals = computed(() =>
    aggregateVoucherTotals(
        form.lines,
        form.currency_code,
        form.exchange_rate,
        props.taxes,
    ),
);

function lineCalc(line: Line) {
    const rate =
        form.currency_code === 'ETB'
            ? '1'
            : compareDecimal(form.exchange_rate, 0) > 0
              ? form.exchange_rate
              : '1';
    return calculateVoucherLine(line.amount, rate, line.taxes, props.taxes);
}

function addLine() {
    form.lines.push({
        account_id: '',
        description: '',
        amount: '',
        taxes: [],
    });
}

function removeLine(index: number) {
    if (form.lines.length > 1) {
        form.lines.splice(index, 1);
    }
}

const availableRevenueAccounts = computed(() => props.revenueAccounts);

const receivingAccountOptions = computed(() =>
    props.receivingAccounts.map((account) => ({
        value: String(account.id),
        label: `${account.code} - ${account.name}`,
    })),
);

const paymentMethodOptions = [
    { value: 'cash', label: 'Cash' },
    { value: 'bank_transfer', label: 'Bank Transfer' },
    { value: 'cheque', label: 'Cheque' },
    { value: 'other', label: 'Other' },
];

const revenueAccountOptions = computed(() =>
    availableRevenueAccounts.value.map((account) => ({
        value: String(account.id),
        label: `${account.code} - ${account.name}`,
    })),
);

function submit() {
    form.post('/cash-sales-invoices');
}
</script>

<template>
    <Head title="Create Cash Sales Invoice" />

    <AppLayout>
        <div class="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <div class="flex items-center gap-3">
                <Link
                    href="/cash-sales-invoices"
                    class="rounded-lg border p-2 hover:bg-muted"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Link>

                <div>
                    <h1 class="text-2xl font-bold">
                        Create Cash Sales Invoice
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Record a sale with immediate payment.
                    </p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <section class="rounded-xl border bg-card p-5">
                    <h2 class="mb-5 text-lg font-semibold">
                        Invoice Information
                    </h2>

                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Invoice Date *
                            </label>
                            <input
                                v-model="form.invoice_date"
                                type="date"
                                required
                                class="w-full rounded-lg border bg-background px-3 py-2"
                            />
                            <p v-if="form.errors.invoice_date" class="mt-1 text-sm text-red-500">
                                {{ form.errors.invoice_date }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Customer Name *
                            </label>
                            <input
                                v-model="form.customer_name"
                                type="text"
                                required
                                maxlength="150"
                                placeholder="Customer or buyer name"
                                class="w-full rounded-lg border bg-background px-3 py-2"
                            />
                            <p v-if="form.errors.customer_name" class="mt-1 text-sm text-red-500">
                                {{ form.errors.customer_name }}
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
                                placeholder="Optional reference"
                                class="w-full rounded-lg border bg-background px-3 py-2"
                            />
                            <p v-if="form.errors.reference_number" class="mt-1 text-sm text-red-500">
                                {{ form.errors.reference_number }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Receiving Account *
                            </label>
                            <SearchableSelect
                                v-model="form.receiving_account_id"
                                :options="receivingAccountOptions"
                                variant="card"
                                required
                                placeholder="Select cash or bank account"
                                search-placeholder="Type receiving account..."
                            />
                            <p v-if="form.errors.receiving_account_id" class="mt-1 text-sm text-red-500">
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
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium">
                                Narration
                            </label>
                            <input
                                v-model="form.narration"
                                type="text"
                                placeholder="Invoice notes"
                                class="w-full rounded-lg border bg-background px-3 py-2"
                            />
                        </div>

                        <div class="md:col-span-2 lg:col-span-3">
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
                    </div>
                </section>

                <section class="rounded-xl border bg-card p-5">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold">
                                Sales Lines
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Add the revenue accounts, base amounts, and applicable taxes for this sale.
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

                    <div class="space-y-4">
                        <div
                            v-for="(line, index) in form.lines"
                            :key="index"
                            class="space-y-3 rounded-lg border p-4"
                        >
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-semibold">
                                    Sales Line {{ index + 1 }}
                                </h3>

                                <button
                                    v-if="form.lines.length > 1"
                                    type="button"
                                    @click="removeLine(index)"
                                    class="rounded-md p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-950"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>

                            <div class="grid gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium">
                                        Revenue Account *
                                    </label>
                                    <SearchableSelect
                                        v-model="line.account_id"
                                        :options="revenueAccountOptions"
                                        variant="card"
                                        required
                                        placeholder="Select revenue account"
                                        search-placeholder="Type revenue account..."
                                    />
                                    <p
                                        v-if="form.errors[`lines.${index}.account_id`]"
                                        class="mt-1 text-sm text-red-500"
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
                                        placeholder="Description of sale"
                                        class="w-full rounded-lg border bg-background px-3 py-2"
                                    />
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
                                        class="w-full rounded-lg border bg-background px-3 py-2 text-right font-mono"
                                    />
                                    <p v-if="form.currency_code !== 'ETB' && compareDecimal(form.exchange_rate, 0) > 0" class="mt-1 text-right text-xs text-muted-foreground">
                                        ≈ {{ formatDecimalMoney(lineCalc(line).base_amount_etb) }} ETB
                                    </p>
                                    <p
                                        v-if="form.errors[`lines.${index}.amount`]"
                                        class="mt-1 text-sm text-red-500"
                                    >
                                        {{ form.errors[`lines.${index}.amount`] }}
                                    </p>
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
                    </div>

                    <div class="mt-6 flex justify-end">
                        <div class="w-full md:w-96">
                            <VoucherCalculationSummary
                                :totals="totals"
                                mode-label="Total Receivable"
                            />
                        </div>
                    </div>

                    <p v-if="form.errors.lines" class="mt-3 text-sm text-red-500">
                        {{ form.errors.lines }}
                    </p>
                </section>

                <div class="flex flex-wrap justify-end gap-3">
                    <Link
                        href="/cash-sales-invoices"
                        class="rounded-lg border px-5 py-2.5 text-sm font-medium hover:bg-muted"
                    >
                        Cancel
                    </Link>

                    <button
                        type="submit"
                        :disabled="form.processing || compareDecimal(totals.total_amount, 0) <= 0"
                        class="rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : 'Save Draft Invoice' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
