<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import CurrencyExchangeFields from '@/components/Accounting/CurrencyExchangeFields.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import TaxMultiSelect from '@/components/Accounting/TaxMultiSelect.vue';
import VoucherCalculationSummary from '@/components/Accounting/VoucherCalculationSummary.vue';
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
    type?: string;
}

interface VoucherLine {
    account_id: number | '';
    description: string;
    cash_flow_activity: '' | 'operating' | 'investing' | 'financing';
    amount: string;
    taxes: LineTaxSelection[];
}

const props = defineProps<{
    cashAccounts: Account[];
    accounts: Account[];
    currencies: CurrencyOption[];
    taxes: TaxOption[];
}>();

const form = useForm({
    voucher_date: new Date().toLocaleDateString('en-CA'),
    payee_name: '',
    reference_number: '',
    cash_account_id: '' as number | '',
    payment_method: 'cash',
    payment_type: 'direct_expense',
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
    ] as VoucherLine[],
});

const accountTypeById = computed(() => {
    const map = new Map<number, string>();
    for (const acc of props.accounts) {
        map.set(acc.id, acc.type ?? '');
    }
    return map;
});

const selectableAccounts = computed(() =>
    props.accounts.filter(
        (account) => account.id !== Number(form.cash_account_id),
    ),
);

const cashAccountOptions = computed(() =>
    props.cashAccounts.map((account) => ({
        value: account.id,
        label: `${account.code} - ${account.name}`,
        sublabel: account.type,
    })),
);

const paymentMethodOptions = [
    { value: 'cash', label: 'Cash' },
    { value: 'other', label: 'Other' },
];

const lineAccountOptions = computed(() =>
    selectableAccounts.value.map((account) => ({
        value: account.id,
        label: `${account.code} - ${account.name}`,
        sublabel: account.type,
    })),
);

function isPayableLine(line: VoucherLine): boolean {
    return (
        line.account_id !== '' &&
        accountTypeById.value.get(Number(line.account_id)) === 'liability'
    );
}

const disabledPayableTaxCodes = computed(() =>
    props.taxes
        .filter(
            (t) =>
                t.tax_category === 'excise' ||
                (t.tax_category === 'vat' && Number(t.rate ?? 0) > 0),
        )
        .map((t) => t.code),
);

function handleAccountChange(line: VoucherLine) {
    if (isPayableLine(line)) {
        line.taxes = line.taxes.filter(
            (t) => !disabledPayableTaxCodes.value.includes(t.tax_code),
        );
    }
}

const totals = computed(() =>
    aggregateVoucherTotals(
        form.lines,
        form.currency_code,
        form.exchange_rate,
        props.taxes,
    ),
);

function lineCalc(line: VoucherLine) {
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
    form.post('/cash-payment-vouchers');
}
</script>

<template>
    <Head title="Create Cash Payment Voucher" />

    <div class="space-y-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Create Cash Payment Voucher
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Record a payment made directly from a cash account.
                </p>
            </div>

            <Link
                href="/cash-payment-vouchers"
                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-50"
            >
                Back to Vouchers
            </Link>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="rounded-xl border bg-white p-6 shadow-sm">
                <h2 class="mb-5 text-lg font-semibold text-gray-900">
                    Voucher Information
                </h2>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Voucher Date *
                        </label>
                        <input
                            v-model="form.voucher_date"
                            type="date"
                            required
                            class="w-full rounded-lg border-gray-300"
                        />
                        <p v-if="form.errors.voucher_date" class="mt-1 text-sm text-red-600">
                            {{ form.errors.voucher_date }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Payee Name *
                        </label>
                        <input
                            v-model="form.payee_name"
                            type="text"
                            required
                            maxlength="150"
                            placeholder="Enter recipient name"
                            class="w-full rounded-lg border-gray-300"
                        />
                        <p v-if="form.errors.payee_name" class="mt-1 text-sm text-red-600">
                            {{ form.errors.payee_name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Reference Number
                        </label>
                        <input
                            v-model="form.reference_number"
                            type="text"
                            maxlength="50"
                            placeholder="External reference number"
                            class="w-full rounded-lg border-gray-300"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Cash Account *
                        </label>
                        <SearchableSelect
                            v-model="form.cash_account_id"
                            :options="cashAccountOptions"
                            variant="card"
                            required
                            placeholder="Select cash account"
                            search-placeholder="Type cash account..."
                        />
                        <p v-if="form.errors.cash_account_id" class="mt-1 text-sm text-red-600">
                            {{ form.errors.cash_account_id }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Payment Method *
                        </label>
                        <SearchableSelect
                            v-model="form.payment_method"
                            :options="paymentMethodOptions"
                            variant="card"
                            search-placeholder="Type payment method..."
                        />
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
                </div>
            </div>

            <div class="rounded-xl border bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">
                            Payment Allocations
                        </h2>
                        <p class="text-sm text-gray-500">
                            Specify the accounts being paid and any applicable taxes.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="addLine"
                        class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800"
                    >
                        + Add Line
                    </button>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="(line, index) in form.lines"
                        :key="index"
                        class="space-y-3 rounded-lg border p-4"
                    >
                        <div class="grid gap-4 md:grid-cols-12">
                            <div class="md:col-span-3">
                                <label class="mb-1 block text-sm font-medium">
                                    Account *
                                </label>
                                <SearchableSelect
                                    v-model="line.account_id"
                                    :options="lineAccountOptions"
                                    variant="card"
                                    required
                                    placeholder="Select account"
                                    search-placeholder="Type account code or name..."
                                    @change="handleAccountChange(line)"
                                />
                                <p
                                    v-if="form.errors[`lines.${index}.account_id`]"
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{ form.errors[`lines.${index}.account_id`] }}
                                </p>
                            </div>

                            <div class="md:col-span-4">
                                <label class="mb-1 block text-sm font-medium">
                                    Description
                                </label>
                                <input
                                    v-model="line.description"
                                    type="text"
                                    maxlength="1000"
                                    placeholder="Payment description"
                                    class="w-full rounded-lg border-gray-300"
                                />
                            </div>

                            <div class="md:col-span-3">
    <label class="mb-1 block text-sm font-medium">
        Cash Flow Classification *
    </label>

    <select
        v-model="line.cash_flow_activity"
        required
        class="w-full rounded-lg border-gray-300"
    >
        <option value="" disabled>
            Select cash flow classification
        </option>
        <option value="operating">Operating</option>
        <option value="investing">Investing</option>
        <option value="financing">Financing</option>
    </select>

    <p
        v-if="form.errors[`lines.${index}.cash_flow_activity`]"
        class="mt-1 text-sm text-red-600"
    >
        {{ form.errors[`lines.${index}.cash_flow_activity`] }}
    </p>
</div>

                            <div class="md:col-span-3">
                                <label class="mb-1 block text-sm font-medium">
                                    Base Amount ({{ form.currency_code }}) *
                                </label>
                                <input
                                    v-model="line.amount"
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    required
                                    placeholder="0.00"
                                    class="w-full rounded-lg border-gray-300 text-right font-mono"
                                />
                                <p v-if="form.currency_code !== 'ETB' && compareDecimal(form.exchange_rate, 0) > 0" class="mt-1 text-right text-xs text-gray-500">
                                    ≈ {{ formatDecimalMoney(lineCalc(line).base_amount_etb) }} ETB
                                </p>
                                <p
                                    v-if="form.errors[`lines.${index}.amount`]"
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{ form.errors[`lines.${index}.amount`] }}
                                </p>
                            </div>

                            <div class="flex items-end justify-end md:col-span-1">
                                <button
                                    type="button"
                                    @click="removeLine(index)"
                                    :disabled="form.lines.length === 1"
                                    class="rounded-lg px-3 py-2 text-sm text-red-600 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-30"
                                >
                                    Remove
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-start justify-between gap-4 border-t border-gray-100 pt-3">
                            <div class="flex-1">
                                <span class="mb-1 block text-xs font-medium text-gray-600">
                                    Taxes
                                </span>
                                <TaxMultiSelect
                                    v-model="line.taxes"
                                    :taxes="taxes"
                                    :currency-code="form.currency_code"
                                    :disabled-codes="isPayableLine(line) ? disabledPayableTaxCodes : []"
                                    disabled-reason="Input VAT and Excise Expense cannot be claimed when settling an existing payable."
                                    :error="form.errors[`lines.${index}.taxes`]"
                                />
                            </div>

                            <div class="text-right text-xs text-gray-600">
                                <div>
                                    Line Net Payable:
                                    <strong class="font-mono text-gray-900">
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

                <div class="mt-6 flex justify-end border-t pt-5">
                    <div class="w-full md:w-96">
                        <VoucherCalculationSummary
                            :totals="totals"
                            mode-label="Total Payable"
                        />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border bg-white p-6 shadow-sm">
                <label class="mb-2 block text-sm font-medium">
                    Narration
                </label>
                <textarea
                    v-model="form.narration"
                    rows="3"
                    maxlength="5000"
                    placeholder="Explain the reason for this cash payment..."
                    class="w-full rounded-lg border-gray-300"
                />
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/cash-payment-vouchers"
                    class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium hover:bg-gray-50"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-50"
                >
                    {{ form.processing ? 'Saving...' : 'Save Draft' }}
                </button>
            </div>
        </form>
    </div>
</template>
