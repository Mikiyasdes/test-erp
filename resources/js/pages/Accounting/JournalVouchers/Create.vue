<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    CheckCircle2,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed } from 'vue';
import CurrencyExchangeFields from '@/components/Accounting/CurrencyExchangeFields.vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import TaxMultiSelect from '@/components/Accounting/TaxMultiSelect.vue';
import {
    addDecimal,
    compareDecimal,
    convertToEtb,
    formatDecimalMoney,
    subDecimal,
} from '@/lib/decimalMoney';
import { calculateVoucherLine } from '@/lib/taxCalculator';
import { dashboard } from '@/routes';
import type {
    CurrencyOption,
    LineTaxSelection,
    TaxBreakdownItem,
    TaxOption,
} from '@/types/accounting';

interface Account {
    id: number;
    code: string;
    name: string;
    type: string;
}

interface JournalVoucherLine {
    account_id: number | '';
    description: string;
    debit: string;
    credit: string;
    cash_flow_activity: '' | 'operating' | 'investing' | 'financing';
    taxes: LineTaxSelection[];
}

const props = defineProps<{
    accounts: Account[];
    currencies: CurrencyOption[];
    taxes: TaxOption[];
}>();

const accountOptions = computed(() =>
    props.accounts.map((account) => ({
        value: account.id,
        label: `${account.code} - ${account.name}`,
        sublabel: account.type,
    })),
);

const accountTypeById = computed(() => {
    const map = new Map<number, string>();
    for (const acc of props.accounts) {
        map.set(acc.id, acc.type);
    }
    return map;
});

const disabledPayableTaxCodes = computed(() =>
    props.taxes
        .filter(
            (t) =>
                t.tax_category === 'excise' ||
                (t.tax_category === 'vat' && Number(t.rate ?? 0) > 0),
        )
        .map((t) => t.code),
);

const form = useForm({
    voucher_date: new Date().toLocaleDateString('en-CA'),
    reference_number: '',
    currency_code: 'ETB',
    exchange_rate: '1',
    narration: '',
    lines: [
        {
            account_id: '',
            description: '',
            debit: '0',
            credit: '0',
            taxes: [],
            cash_flow_activity: '',
        },
        {
            account_id: '',
            description: '',
            debit: '0',
            credit: '0',
            taxes: [],
            cash_flow_activity: '',
        },
    ] as JournalVoucherLine[],
});

function isPayableDebitLine(line: JournalVoucherLine): boolean {
    if (line.account_id === '' || compareDecimal(line.debit, 0) <= 0) {
        return false;
    }

    return accountTypeById.value.get(Number(line.account_id)) === 'liability';
}

function handleLineAccountOrDebitChange(line: JournalVoucherLine) {
    if (isPayableDebitLine(line)) {
        line.taxes = line.taxes.filter(
            (t) => !disabledPayableTaxCodes.value.includes(t.tax_code),
        );
    }
}

const effectiveRate = computed(() =>
    form.currency_code === 'ETB'
        ? '1'
        : compareDecimal(form.exchange_rate, 0) > 0
          ? form.exchange_rate
          : '0',
);

const computedSummary = computed(() => {
    const rate =
        compareDecimal(effectiveRate.value, 0) > 0 ? effectiveRate.value : '1';
    const hasPositiveRate = compareDecimal(effectiveRate.value, 0) > 0;

    let debitCurr = '0.00';
    let creditCurr = '0.00';
    let debitEtb = '0.00';
    let creditEtb = '0.00';
    let totalTaxCurr = '0.00';
    let totalTaxEtb = '0.00';

    const groupedByTaxId = new Map<
        number,
        TaxBreakdownItem & { accounting_effect: string }
    >();

    for (const line of form.lines) {
        const isDebit = compareDecimal(line.debit, 0) > 0;
        const baseCurr = isDebit ? line.debit : line.credit;

        debitCurr = addDecimal(debitCurr, line.debit, 2);
        creditCurr = addDecimal(creditCurr, line.credit, 2);
        if (hasPositiveRate) {
            debitEtb = addDecimal(debitEtb, convertToEtb(line.debit, rate, 2), 2);
            creditEtb = addDecimal(creditEtb, convertToEtb(line.credit, rate, 2), 2);
        }

        if (!line.taxes || line.taxes.length === 0 || compareDecimal(baseCurr, 0) <= 0) {
            continue;
        }

        const calc = calculateVoucherLine(baseCurr, rate, line.taxes, props.taxes);
        for (const t of calc.taxes) {
            const taxIsDebit =
                (isDebit && t.direction === 'add') ||
                (!isDebit && t.direction === 'deduct');

            if (taxIsDebit) {
                debitCurr = addDecimal(debitCurr, t.tax_amount, 2);
                if (hasPositiveRate) {
                    debitEtb = addDecimal(debitEtb, t.tax_amount_etb, 2);
                }
            } else {
                creditCurr = addDecimal(creditCurr, t.tax_amount, 2);
                if (hasPositiveRate) {
                    creditEtb = addDecimal(creditEtb, t.tax_amount_etb, 2);
                }
            }

            totalTaxCurr = addDecimal(totalTaxCurr, t.tax_amount, 2);
            if (hasPositiveRate) {
                totalTaxEtb = addDecimal(totalTaxEtb, t.tax_amount_etb, 2);
            }

            const existing = groupedByTaxId.get(t.tax_id);
            const effectLabel = taxIsDebit ? 'Debit (Tax)' : 'Credit (Tax)';
            if (existing) {
                existing.tax_amount = addDecimal(existing.tax_amount, t.tax_amount, 2);
                existing.tax_amount_etb = hasPositiveRate
                    ? addDecimal(existing.tax_amount_etb, t.tax_amount_etb, 2)
                    : '0.00';
            } else {
                groupedByTaxId.set(t.tax_id, {
                    ...t,
                    tax_name: t.name,
                    tax_amount_etb: hasPositiveRate ? t.tax_amount_etb : '0.00',
                    accounting_effect: effectLabel,
                });
            }
        }
    }

    return {
        debitCurr,
        creditCurr,
        debitEtb,
        creditEtb,
        totalTaxCurr,
        totalTaxEtb,
        taxItems: Array.from(groupedByTaxId.values()),
    };
});

const totalDebit = computed(() => computedSummary.value.debitCurr);
const totalCredit = computed(() => computedSummary.value.creditCurr);
const totalDebitEtb = computed(() => computedSummary.value.debitEtb);
const totalCreditEtb = computed(() => computedSummary.value.creditEtb);

const difference = computed(() => subDecimal(totalDebit.value, totalCredit.value, 2));

const isBalanced = computed(() => compareDecimal(totalDebit.value, totalCredit.value) === 0);

const isReadyToSave = computed(
    () =>
        isBalanced.value &&
        compareDecimal(totalDebit.value, 0) > 0 &&
        compareDecimal(effectiveRate.value, 0) > 0,
);

const absDifference = computed(() =>
    difference.value.startsWith('-') ? difference.value.slice(1) : difference.value,
);

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: `Total Debit (${form.currency_code})`,
        value: formatDecimalMoney(totalDebit.value),
        suffix: form.currency_code,
        tone: 'success',
        icon: ArrowUpRight,
    },
    {
        label: `Total Credit (${form.currency_code})`,
        value: formatDecimalMoney(totalCredit.value),
        suffix: form.currency_code,
        tone: 'info',
        icon: ArrowDownRight,
    },
    {
        label: 'ETB Equivalent',
        value: formatDecimalMoney(totalDebitEtb.value),
        suffix: 'ETB',
        tone: 'primary',
    },
    {
        label: isBalanced.value && compareDecimal(totalDebit.value, 0) > 0 ? 'Balanced' : 'Difference',
        value: formatDecimalMoney(absDifference.value),
        suffix: form.currency_code,
        tone: isReadyToSave.value ? 'success' : 'danger',
        valueTone: isReadyToSave.value ? 'success' : 'danger',
        icon: isReadyToSave.value ? CheckCircle2 : AlertCircle,
    },
]);

function lineEtb(amount: string): string {
    if (compareDecimal(effectiveRate.value, 0) <= 0) {
        return '0.00';
    }
    return convertToEtb(amount, effectiveRate.value, 2);
}

function addLine() {
    form.lines.push({
        account_id: '',
        description: '',
        debit: '0',
        credit: '0',
        taxes: [],
        cash_flow_activity: '',
    });
}

function removeLine(index: number) {
    if (form.lines.length > 2) {
        form.lines.splice(index, 1);
    }
}

function submit() {
    form.post('/journal-vouchers');
}
</script>

<template>
    <Head title="Create Journal Voucher" />

    <DrongoPageHeader
        title="Create Journal Voucher"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Journal Vouchers', href: '/journal-vouchers' },
            { title: 'Create' },
        ]"
    >
        <template #actions>
            <Link
                href="/journal-vouchers"
                class="inline-flex h-[34px] items-center gap-1.5 rounded-[4px] border border-[#dcdfe6] bg-card px-3.5 text-[13px] font-medium text-[#606266] transition-colors hover:bg-muted dark:border-border dark:text-foreground"
            >
                <ArrowLeft class="size-3.5" />
                <span>Back</span>
            </Link>
        </template>
    </DrongoPageHeader>

    <DrongoKpiStrip :items="kpiItems" />

    <form class="space-y-5" @submit.prevent="submit">
        <!-- Voucher Information -->
        <section
            class="rounded-[6px] border border-border bg-card p-5 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
        >
            <h2 class="mb-4 text-[17px] font-medium text-card-foreground">
                Voucher Details
            </h2>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Voucher Date <span class="text-[#ef4444]">*</span>
                    </label>
                    <input
                        v-model="form.voucher_date"
                        type="date"
                        required
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p
                        v-if="form.errors.voucher_date"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ form.errors.voucher_date }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Reference Number
                    </label>
                    <input
                        v-model="form.reference_number"
                        type="text"
                        maxlength="50"
                        placeholder="External document or reference number"
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p
                        v-if="form.errors.reference_number"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ form.errors.reference_number }}
                    </p>
                </div>

                <div class="md:col-span-3">
                    <CurrencyExchangeFields
                        :currencies="currencies"
                        :currency-code="form.currency_code"
                        :exchange-rate="form.exchange_rate"
                        :currency-error="form.errors.currency_code"
                        :exchange-rate-error="form.errors.exchange_rate"
                        variant="drongo"
                        @update:currency-code="form.currency_code = $event"
                        @update:exchange-rate="form.exchange_rate = $event"
                    />
                </div>

                <div class="md:col-span-3">
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Narration
                    </label>
                    <textarea
                        v-model="form.narration"
                        rows="2"
                        maxlength="5000"
                        placeholder="Explain the purpose of this journal voucher"
                        class="w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 py-2 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p
                        v-if="form.errors.narration"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ form.errors.narration }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Voucher Lines -->
        <DrongoTableCard :searchable="false">
            <template #toolbar-left>
                <div>
                    <h2 class="text-[17px] font-medium text-card-foreground">
                        Journal Voucher Lines
                    </h2>
                    <p class="text-[12px] text-[#606266] dark:text-muted-foreground">
                        Add at least two balanced debit and credit lines and select any applicable line taxes.
                    </p>
                </div>
            </template>

            <template #toolbar-right>
                <button
                    type="button"
                    class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#f08109] px-3.5 text-[13px] font-medium text-[#f08109] transition-colors hover:bg-[#f08109] hover:text-white"
                    @click="addLine"
                >
                    <Plus class="size-3.5" />
                    <span>Add Line</span>
                </button>
            </template>

            <table class="w-full min-w-[900px] text-left text-[13px]">
                <thead>
                    <tr class="border-y border-[#ebeef5] dark:border-border">
                        <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                            Account <span class="text-[#ef4444]">*</span>
                        </th>
                        <th class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground">
                            Description
                        </th>
                        <th class="w-[150px] px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground">
                            Debit ({{ form.currency_code }})
                        </th>
                        <th class="w-[150px] px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground">
                            Credit ({{ form.currency_code }})
                        </th>
                        <th
                            v-if="form.currency_code !== 'ETB'"
                            class="w-[160px] px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            ETB Equivalent
                        </th>
                        <th class="w-[70px] px-4 py-3 text-center font-bold text-[#606266] dark:text-muted-foreground">
                            Action
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <template
                        v-for="(line, index) in form.lines"
                        :key="index"
                    >
                        <tr class="border-b border-[#ebeef5]/60 dark:border-border/60">
<td class="px-4 pt-3 pb-2">
    <div class="space-y-2">
        <input
            v-model="line.description"
            type="text"
            maxlength="1000"
            placeholder="Optional line memo"
            class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
        />

        <select
            v-model="line.cash_flow_activity"
            class="h-[32px] w-full rounded-[4px] border border-[#d1d5db] bg-card px-2 text-[12px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input"
        >
            <option value="">No classification</option>
            <option value="operating">Operating</option>
            <option value="investing">Investing</option>
            <option value="financing">Financing</option>
        </select>
    </div>
</td>

                            <td class="px-4 pt-3 pb-2">
                                <input
                                    v-model="line.description"
                                    type="text"
                                    maxlength="1000"
                                    placeholder="Optional line memo"
                                    class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                                />
                            </td>

                            <td class="px-4 pt-3 pb-2">
                                <input
                                    v-model="line.debit"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-right font-mono text-[13px] text-foreground tabular-nums focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                                    @input="handleLineAccountOrDebitChange(line)"
                                />
                            </td>

                            <td class="px-4 pt-3 pb-2">
                                <input
                                    v-model="line.credit"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-right font-mono text-[13px] text-foreground tabular-nums focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                                />
                            </td>

                            <td
                                v-if="form.currency_code !== 'ETB'"
                                class="px-4 pt-3 pb-2 text-right font-mono text-[12px] text-muted-foreground tabular-nums"
                            >
                                <span v-if="compareDecimal(line.debit, 0) > 0">
                                    DR {{ formatDecimalMoney(lineEtb(line.debit)) }} ETB
                                </span>
                                <span v-else-if="compareDecimal(line.credit, 0) > 0">
                                    CR {{ formatDecimalMoney(lineEtb(line.credit)) }} ETB
                                </span>
                                <span v-else>—</span>
                            </td>

                            <td class="px-4 pt-3 pb-2 text-center">
                                <button
                                    type="button"
                                    title="Remove line"
                                    :disabled="form.lines.length <= 2"
                                    class="inline-flex size-7 cursor-pointer items-center justify-center rounded-[4px] text-[#ef4444] transition-colors hover:bg-[#ef4444]/10 disabled:cursor-not-allowed disabled:opacity-30"
                                    @click="removeLine(index)"
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </td>
                        </tr>

                        <tr class="border-b border-[#ebeef5] bg-[#f9fafb]/50 dark:border-border dark:bg-muted/15">
                            <td :colspan="form.currency_code !== 'ETB' ? 6 : 5" class="px-4 py-2.5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-[260px] flex-1">
                                        <span class="mb-1 block text-[11px] font-medium text-[#606266] dark:text-muted-foreground">
                                            Line Taxes
                                            <span v-if="compareDecimal(line.debit, 0) > 0" class="text-[10px] text-[#909399]">
                                                (Debit line · Purchase/Input side)
                                            </span>
                                            <span v-else-if="compareDecimal(line.credit, 0) > 0" class="text-[10px] text-[#909399]">
                                                (Credit line · Sales/Output side)
                                            </span>
                                        </span>
                                        <TaxMultiSelect
                                            v-model="line.taxes"
                                            :taxes="taxes"
                                            :currency-code="form.currency_code"
                                            :disabled-codes="isPayableDebitLine(line) ? disabledPayableTaxCodes : []"
                                            disabled-reason="Input VAT and Excise Expense cannot be claimed on a liability debit line."
                                            :error="form.errors[`lines.${index}.taxes`]"
                                        />
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>

                <tfoot>
                    <tr class="bg-[#f9fafb] font-bold text-card-foreground dark:bg-muted/30">
                        <td colspan="2" class="px-4 py-3.5 text-right">
                            Totals
                        </td>
                        <td class="px-4 py-3.5 text-right font-mono tabular-nums">
                            {{ formatDecimalMoney(totalDebit) }} {{ form.currency_code }}
                        </td>
                        <td class="px-4 py-3.5 text-right font-mono tabular-nums">
                            {{ formatDecimalMoney(totalCredit) }} {{ form.currency_code }}
                        </td>
                        <td
                            v-if="form.currency_code !== 'ETB'"
                            class="px-4 py-3.5 text-right font-mono text-[#f08109] tabular-nums"
                        >
                            {{ formatDecimalMoney(totalDebitEtb) }} / {{ formatDecimalMoney(totalCreditEtb) }} ETB
                        </td>
                        <td />
                    </tr>
                </tfoot>
            </table>
        </DrongoTableCard>

        <!-- Itemized Tax Breakdown -->
        <section
            v-if="computedSummary.taxItems.length > 0"
            class="rounded-[6px] border border-border bg-card p-5 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
        >
            <h3 class="mb-3 text-[15px] font-semibold text-card-foreground">
                Separate Tax Breakdown
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[12px]">
                    <thead>
                        <tr class="border-b border-border text-muted-foreground">
                            <th class="py-2 pr-4 font-semibold">Tax</th>
                            <th class="py-2 pr-4 font-semibold">Rate</th>
                            <th class="py-2 pr-4 font-semibold">Posting Side</th>
                            <th class="py-2 text-right font-semibold">
                                Amount ({{ form.currency_code }})
                            </th>
                            <th
                                v-if="form.currency_code !== 'ETB'"
                                class="py-2 pl-4 text-right font-semibold"
                            >
                                Amount (ETB)
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="item in computedSummary.taxItems"
                            :key="item.tax_id"
                        >
                            <td class="py-2 pr-4 font-medium text-card-foreground">
                                {{ item.tax_name }}
                            </td>
                            <td class="py-2 pr-4 text-muted-foreground">
                                {{ item.rate_label }}
                            </td>
                            <td class="py-2 pr-4 text-muted-foreground">
                                {{ item.accounting_effect }}
                            </td>
                            <td class="py-2 text-right font-mono tabular-nums">
                                {{ formatDecimalMoney(item.tax_amount) }}
                            </td>
                            <td
                                v-if="form.currency_code !== 'ETB'"
                                class="py-2 pl-4 text-right font-mono text-[#f08109] tabular-nums"
                            >
                                {{ formatDecimalMoney(item.tax_amount_etb) }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-border font-semibold text-card-foreground">
                            <td colspan="3" class="py-2 pr-4 text-right">
                                Total Tax
                            </td>
                            <td class="py-2 text-right font-mono tabular-nums">
                                {{ formatDecimalMoney(computedSummary.totalTaxCurr) }}
                            </td>
                            <td
                                v-if="form.currency_code !== 'ETB'"
                                class="py-2 pl-4 text-right font-mono text-[#f08109] tabular-nums"
                            >
                                {{ formatDecimalMoney(computedSummary.totalTaxEtb) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <!-- Balance Validation -->
        <div
            class="flex flex-col justify-between gap-2 rounded-[6px] border px-5 py-3.5 sm:flex-row sm:items-center"
            :class="
                isReadyToSave
                    ? 'border-[#10b981]/50 bg-[#10b981]/5 text-[#065f46] dark:text-[#6ee7b7]'
                    : 'border-[#f59e0b]/60 bg-[#f59e0b]/5 text-[#92400e] dark:text-[#fcd34d]'
            "
        >
            <div class="flex items-center gap-2.5 text-[13px]">
                <CheckCircle2
                    v-if="isReadyToSave"
                    class="size-4.5 shrink-0 text-[#10b981]"
                />
                <AlertCircle
                    v-else
                    class="size-4.5 shrink-0 text-[#f59e0b]"
                />
                <span>
                    {{
                        isReadyToSave
                            ? 'Debits and credits are balanced and ready to save.'
                            : 'Total debit must equal total credit, be greater than zero, and have a positive exchange rate.'
                    }}
                </span>
            </div>

            <span class="font-mono text-[13px] font-bold tabular-nums">
                {{ formatDecimalMoney(absDifference) }} {{ form.currency_code }} difference
            </span>
        </div>

        <!-- Validation Errors -->
        <div
            v-if="Object.keys(form.errors).length"
            class="rounded-[6px] border border-[#ef4444]/50 bg-[#ef4444]/5 p-4 text-[13px] text-[#ef4444]"
        >
            <p
                v-for="(error, key) in form.errors"
                :key="key"
            >
                {{ error }}
            </p>
        </div>

        <!-- Footer -->
        <div class="flex items-center justify-end gap-3">
            <Link
                href="/journal-vouchers"
                class="inline-flex h-[37px] items-center rounded-[4px] border border-[#dcdfe6] bg-card px-5 text-[13px] font-medium text-[#606266] transition-colors hover:bg-muted dark:border-border dark:text-foreground"
            >
                Cancel
            </Link>

            <button
                type="submit"
                :disabled="form.processing || !isReadyToSave"
                class="inline-flex h-[37px] cursor-pointer items-center rounded-[4px] bg-[#f08109] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307] disabled:cursor-not-allowed disabled:opacity-50"
            >
                {{ form.processing ? 'Saving...' : 'Save as Draft' }}
            </button>
        </div>
    </form>
</template>
