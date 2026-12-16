<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Trash2, Wallet } from '@lucide/vue';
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

interface PettyCashLine {
    account_id: string;
    description: string;
    amount: string;
    taxes: LineTaxSelection[];
}

const props = defineProps<{
    pettyCashAccounts: Account[];
    expenseAccounts: Account[];
    currencies: CurrencyOption[];
    taxes: TaxOption[];
}>();

const form = useForm({
    voucher_date: new Date().toLocaleDateString('en-CA'),
    payee_name: '',
    reference_number: '',
    petty_cash_account_id: '',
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
    ] as PettyCashLine[],
});

const pettyCashAccountOptions = computed(() =>
    props.pettyCashAccounts.map((account) => ({
        value: String(account.id),
        label: `${account.code} - ${account.name}`,
        sublabel: account.type,
    })),
);

const expenseAccountOptions = computed(() =>
    props.expenseAccounts.map((account) => ({
        value: String(account.id),
        label: `${account.code} - ${account.name}`,
        sublabel: account.type,
    })),
);

const totals = computed(() =>
    aggregateVoucherTotals(
        form.lines,
        form.currency_code,
        form.exchange_rate,
        props.taxes,
    ),
);

function lineCalc(line: PettyCashLine) {
    const rate =
        form.currency_code === 'ETB'
            ? '1'
            : compareDecimal(form.exchange_rate, 0) > 0
              ? form.exchange_rate
              : '1';
    return calculateVoucherLine(line.amount, rate, line.taxes, props.taxes);
}

const addLine = () => {
    form.lines.push({
        account_id: '',
        description: '',
        amount: '',
        taxes: [],
    });
};

const removeLine = (index: number) => {
    if (form.lines.length > 1) {
        form.lines.splice(index, 1);
    }
};

const submit = () => {
    form.post('/petty-cash-payment-vouchers');
};
</script>

<template>
    <Head title="Create Petty Cash Payment Voucher" />

    <AppLayout>
        <div class="mx-auto max-w-6xl space-y-6 p-6">
            <div class="flex items-center gap-3">
                <Link
                    href="/petty-cash-payment-vouchers"
                    class="rounded-lg border p-2 hover:bg-muted"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Link>

                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Create Petty Cash Payment Voucher
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Record a small expense paid from the petty cash fund.
                    </p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <section class="rounded-xl border bg-card p-6">
                    <h2 class="mb-5 text-lg font-semibold">
                        Voucher Information
                    </h2>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium">
                                Voucher Date *
                            </label>
                            <input
                                v-model="form.voucher_date"
                                type="date"
                                required
                                class="w-full rounded-lg border bg-background px-3 py-2.5 text-sm"
                            />
                            <p v-if="form.errors.voucher_date" class="text-xs text-red-500">
                                {{ form.errors.voucher_date }}
                            </p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">
                                Payee Name *
                            </label>
                            <input
                                v-model="form.payee_name"
                                type="text"
                                required
                                maxlength="150"
                                placeholder="Who received the petty cash?"
                                class="w-full rounded-lg border bg-background px-3 py-2.5 text-sm"
                            />
                            <p v-if="form.errors.payee_name" class="text-xs text-red-500">
                                {{ form.errors.payee_name }}
                            </p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">
                                Reference Number
                            </label>
                            <input
                                v-model="form.reference_number"
                                type="text"
                                maxlength="50"
                                placeholder="Receipt or supporting document number"
                                class="w-full rounded-lg border bg-background px-3 py-2.5 text-sm"
                            />
                            <p v-if="form.errors.reference_number" class="text-xs text-red-500">
                                {{ form.errors.reference_number }}
                            </p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">
                                Petty Cash Fund *
                            </label>
                            <SearchableSelect
                                v-model="form.petty_cash_account_id"
                                :options="pettyCashAccountOptions"
                                variant="card"
                                required
                                placeholder="Select petty cash account"
                                search-placeholder="Type petty cash fund..."
                            />
                            <p v-if="form.errors.petty_cash_account_id" class="text-xs text-red-500">
                                {{ form.errors.petty_cash_account_id }}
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

                        <div class="space-y-2 md:col-span-2">
                            <label class="text-sm font-medium">
                                Narration
                            </label>
                            <textarea
                                v-model="form.narration"
                                rows="2"
                                maxlength="5000"
                                placeholder="Explain the purpose of this petty cash payment..."
                                class="w-full rounded-lg border bg-background px-3 py-2.5 text-sm"
                            />
                            <p v-if="form.errors.narration" class="text-xs text-red-500">
                                {{ form.errors.narration }}
                            </p>
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border bg-card">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b p-6">
                        <div>
                            <h2 class="text-lg font-semibold">
                                Expense Allocations
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Select the expense accounts and any applicable taxes.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="addLine"
                            class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium hover:bg-muted"
                        >
                            <Plus class="h-4 w-4" />
                            Add Expense
                        </button>
                    </div>

                    <div class="space-y-4 p-6">
                        <div
                            v-for="(line, index) in form.lines"
                            :key="index"
                            class="space-y-3 rounded-lg border p-4"
                        >
                            <div class="grid gap-4 md:grid-cols-12">
                                <div class="md:col-span-4">
                                    <label class="mb-1 block text-sm font-medium">
                                        Expense Account *
                                    </label>
                                    <SearchableSelect
                                        v-model="line.account_id"
                                        :options="expenseAccountOptions"
                                        variant="card"
                                        required
                                        placeholder="Select expense account"
                                        search-placeholder="Type expense account..."
                                    />
                                    <p
                                        v-if="form.errors[`lines.${index}.account_id`]"
                                        class="mt-1 text-xs text-red-500"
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
                                        placeholder="Expense description"
                                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                                    />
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
                                        class="w-full rounded-lg border bg-background px-3 py-2 text-right font-mono text-sm"
                                    />
                                    <p v-if="form.currency_code !== 'ETB' && compareDecimal(form.exchange_rate, 0) > 0" class="mt-1 text-right text-xs text-muted-foreground">
                                        ≈ {{ formatDecimalMoney(lineCalc(line).base_amount_etb) }} ETB
                                    </p>
                                    <p
                                        v-if="form.errors[`lines.${index}.amount`]"
                                        class="mt-1 text-xs text-red-500"
                                    >
                                        {{ form.errors[`lines.${index}.amount`] }}
                                    </p>
                                </div>

                                <div class="flex items-end justify-end md:col-span-1">
                                    <button
                                        type="button"
                                        @click="removeLine(index)"
                                        :disabled="form.lines.length === 1"
                                        class="rounded-md p-2 text-red-500 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-30"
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
                                        Line Net Payable:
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

                    <div
                        v-if="form.errors.lines"
                        class="border-t px-6 py-3 text-sm text-red-500"
                    >
                        {{ form.errors.lines }}
                    </div>

                    <div class="flex justify-end border-t bg-muted/20 p-6">
                        <div class="w-full md:w-96">
                            <VoucherCalculationSummary
                                :totals="totals"
                                mode-label="Total Payable"
                            />
                        </div>
                    </div>
                </section>

                <div class="flex flex-wrap justify-end gap-3">
                    <Link
                        href="/petty-cash-payment-vouchers"
                        class="rounded-lg border px-5 py-2.5 text-sm font-medium hover:bg-muted"
                    >
                        Cancel
                    </Link>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:opacity-50"
                    >
                        <Wallet class="h-4 w-4" />
                        {{ form.processing ? 'Saving...' : 'Save Draft Voucher' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
