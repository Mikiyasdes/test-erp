<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    CheckCircle2,
    Plus,
    Save,
    Trash2,
} from '@lucide/vue';
import { computed } from 'vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoStatusBadge from '@/components/Accounting/DrongoStatusBadge.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import {
    addDecimal,
    compareDecimal,
    formatDecimalMoney,
    subDecimal,
} from '@/lib/decimalMoney';
import { dashboard } from '@/routes';
import journalEntriesRoutes from '@/routes/journal-entries';

interface AccountOption {
    id: number;
    code: string;
    name: string;
    type: string;
    is_active: boolean;
}

interface TaxOption {
    id: number;
    code: string;
    name: string;
    tax_category: string;
    calculation_type: string;
    rate: string | null;
    direction: string;
    is_active: boolean;
}

interface EntryLineInput {
    account_id: number | string;
    tax_id: number | string;
    description: string;
    cash_flow_activity: '' | 'operating' | 'investing' | 'financing';
    debit: string;
    credit: string;
}

interface EditableJournalEntry {
    id: number;
    entry_number: string;
    entry_date: string;
    reference: string | null;
    reference_number: string | null;
    description: string | null;
    status: string;
    lines: Array<{
        id: number;
        line_number: number;
        account_id: number;
        tax_id: number | null;
        description: string | null;
        cash_flow_activity: 'operating' | 'investing' | 'financing' | null;
        debit: string;
        credit: string;
    }>;
}

const props = defineProps<{
    entry: EditableJournalEntry;
    accounts: AccountOption[];
    taxes: TaxOption[];
}>();

const form = useForm({
    entry_date: String(props.entry.entry_date ?? '').split('T')[0],
    reference: props.entry.reference ?? '',
    reference_number: props.entry.reference_number ?? '',
    description: props.entry.description ?? '',
    lines: props.entry.lines.map((line) => ({
        account_id: line.account_id,
        tax_id: line.tax_id ? String(line.tax_id) : '',
        description: line.description ?? '',
        cash_flow_activity: line.cash_flow_activity ?? '',
        debit: String(line.debit ?? '0.00'),
        credit: String(line.credit ?? '0.00'),
    })) as EntryLineInput[],
});

const accountOptions = computed(() =>
    props.accounts.map((acc) => ({
        value: acc.id,
        label: `${acc.code} - ${acc.name}${acc.is_active ? '' : ' (Inactive)'}`,
        sublabel: acc.type,
    })),
);

const taxOptions = computed(() =>
    props.taxes.map((tax) => ({
        value: String(tax.id),
        label: tax.name,
        sublabel: tax.code,
    })),
);

const totalDebit = computed(() =>
    form.lines.reduce(
        (sum, line) => addDecimal(sum, line.debit || '0', 2),
        '0.00',
    ),
);

const totalCredit = computed(() =>
    form.lines.reduce(
        (sum, line) => addDecimal(sum, line.credit || '0', 2),
        '0.00',
    ),
);

const difference = computed(() =>
    subDecimal(totalDebit.value, totalCredit.value, 2),
);

const isBalanced = computed(
    () =>
        compareDecimal(totalDebit.value, '0.00') > 0 &&
        compareDecimal(difference.value, '0.00') === 0,
);

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Debit',
        value: formatDecimalMoney(totalDebit.value),
        suffix: 'ETB',
        tone: 'success',
        icon: ArrowUpRight,
    },
    {
        label: 'Total Credit',
        value: formatDecimalMoney(totalCredit.value),
        suffix: 'ETB',
        tone: 'info',
        icon: ArrowDownRight,
    },
    {
        label: 'Difference',
        value: formatDecimalMoney(difference.value),
        suffix: 'ETB',
        tone: isBalanced.value ? 'success' : 'danger',
        valueTone: isBalanced.value ? 'success' : 'danger',
        icon: isBalanced.value ? CheckCircle2 : AlertCircle,
    },
]);

function addLine() {
    form.lines.push({
        account_id: '',
        tax_id: '',
        description: '',
        cash_flow_activity: '',
        debit: '0.00',
        credit: '0.00',
    });
}

function removeLine(index: number) {
    if (form.lines.length > 2) {
        form.lines.splice(index, 1);
    }
}

function submit() {
    form.transform((data) => ({
        ...data,
        lines: data.lines.map((line) => ({
            account_id: Number(line.account_id),
            tax_id: line.tax_id === '' ? null : Number(line.tax_id),
            description: line.description || null,
            cash_flow_activity: line.cash_flow_activity || null,
            debit: line.debit || '0',
            credit: line.credit || '0',
        })),
    })).put(`/journal-entries/${props.entry.id}`);
}
</script>

<template>
    <Head :title="`Edit ${entry.entry_number}`" />

    <DrongoPageHeader
        :title="`Edit ${entry.entry_number}`"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Journal Entries', href: journalEntriesRoutes.index() },
            {
                title: entry.entry_number,
                href: journalEntriesRoutes.show(entry.id),
            },
            { title: 'Edit' },
        ]"
    >
        <template #actions>
            <DrongoStatusBadge
                :variant="entry.status === 'posted' ? 'success' : 'warning'"
            >
                {{ entry.status.toUpperCase() }}
            </DrongoStatusBadge>

            <Link
                :href="journalEntriesRoutes.show(entry.id)"
                class="inline-flex h-[34px] items-center gap-1.5 rounded-[4px] border border-[#dcdfe6] bg-card px-3.5 text-[13px] font-medium text-[#606266] transition-colors hover:bg-muted dark:border-border dark:text-foreground"
            >
                <ArrowLeft class="size-3.5" />
                <span>Back to Entry</span>
            </Link>
        </template>
    </DrongoPageHeader>

    <div
        v-if="entry.status === 'posted'"
        class="mb-4 rounded-[6px] border border-amber-200 bg-amber-50/80 px-4 py-3 text-[13px] text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200"
    >
        Editing a <strong>posted</strong> journal entry immediately updates the
        General Ledger and Trial Balance. Total debit and total credit must
        remain equal in ETB.
    </div>

    <DrongoKpiStrip :items="kpiItems" />

    <form class="space-y-5" @submit.prevent="submit">
        <section
            class="rounded-[6px] border border-border bg-card p-5 shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
        >
            <h2 class="mb-4 text-[17px] font-medium text-card-foreground">
                Entry Details
            </h2>

            <div class="grid gap-4 md:grid-cols-4">
                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Entry Date <span class="text-[#ef4444]">*</span>
                    </label>
                    <input
                        v-model="form.entry_date"
                        type="date"
                        required
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p
                        v-if="form.errors.entry_date"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ form.errors.entry_date }}
                    </p>
                </div>

                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Reference
                    </label>
                    <input
                        v-model="form.reference"
                        type="text"
                        maxlength="100"
                        placeholder="INV-1001"
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p
                        v-if="form.errors.reference"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ form.errors.reference }}
                    </p>
                </div>

                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Reference Number
                    </label>
                    <input
                        v-model="form.reference_number"
                        type="text"
                        maxlength="100"
                        placeholder="External ref #"
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p
                        v-if="form.errors.reference_number"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ form.errors.reference_number }}
                    </p>
                </div>

                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Description
                    </label>
                    <input
                        v-model="form.description"
                        type="text"
                        placeholder="Transaction summary"
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p
                        v-if="form.errors.description"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ form.errors.description }}
                    </p>
                </div>
            </div>
        </section>

        <DrongoTableCard :searchable="false">
            <template #toolbar-left>
                <div class="flex items-center gap-3">
                    <h2 class="text-[17px] font-medium text-card-foreground">
                        Journal Lines (ETB)
                    </h2>
                    <span
                        class="inline-flex items-center gap-1 rounded-[4px] px-2.5 py-0.5 text-[11px] font-semibold"
                        :class="
                            isBalanced
                                ? 'bg-[#d1fae5] text-[#047857]'
                                : 'bg-[#fee2e2] text-[#b91c1c]'
                        "
                    >
                        {{ isBalanced ? 'Balanced' : 'Out of Balance' }}
                    </span>
                </div>
            </template>

            <template #toolbar-right>
                <button
                    type="button"
                    class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#f08109] px-3 text-[12px] font-medium text-[#f08109] transition-colors hover:bg-[#f08109] hover:text-white"
                    @click="addLine"
                >
                    <Plus class="size-3.5" />
                    <span>Add Line</span>
                </button>
            </template>

            <table class="w-full min-w-[1120px] text-left text-[13px]">
                <thead>
                    <tr class="border-y border-[#ebeef5] dark:border-border">
                        <th
                            class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Account *
                        </th>
                        <th
                            class="w-[180px] px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Tax Tag (Optional)
                        </th>
                        <th
                            class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Description
                        </th>

                        			<th
    			    class="w-[170px] px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
			>
  			   Cash Flow Activity
			</th>

                        <th
                            class="w-[150px] px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Debit (ETB)
                        </th>
                        <th
                            class="w-[150px] px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Credit (ETB)
                        </th>
                        <th
                            class="w-[70px] px-4 py-3 text-center font-bold text-[#606266] dark:text-muted-foreground"
                        >
                            Action
                        </th>

                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="(line, index) in form.lines"
                        :key="index"
                        class="border-b border-[#ebeef5] dark:border-border"
                    >
                        <td class="px-4 py-3">
                            <SearchableSelect
                                v-model="line.account_id"
                                :options="accountOptions"
                                required
                                placeholder="Select account"
                                search-placeholder="Type account code or name..."
                                trigger-class="h-[36px] border-[#d1d5db] bg-[#ededed] dark:border-input dark:bg-muted"
                            />
                            <p
                                v-if="form.errors[`lines.${index}.account_id`]"
                                class="mt-1 text-[11px] text-[#ef4444]"
                            >
                                {{ form.errors[`lines.${index}.account_id`] }}
                            </p>
                        </td>

                        <td class="px-4 py-3">
                            <SearchableSelect
                                v-model="line.tax_id"
                                :options="taxOptions"
                                empty-option-label="None"
                                placeholder="None"
                                search-placeholder="Type tax..."
                                clearable
                                trigger-class="h-[36px] border-[#d1d5db] bg-[#ededed] dark:border-input dark:bg-muted"
                            />
                        </td>

                        <td class="px-4 py-3">
                            <input
                                v-model="line.description"
                                type="text"
                                placeholder="Optional line memo"
                                class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                            />
                        </td>

<td class="px-4 py-3">
    <select
        v-model="line.cash_flow_activity"
        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-2 text-[12px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
    >
        <option value="">None</option>
        <option value="operating">Operating</option>
        <option value="investing">Investing</option>
        <option value="financing">Financing</option>
    </select>
    <p
        v-if="form.errors[`lines.${index}.cash_flow_activity`]"
        class="mt-1 text-[11px] text-[#ef4444]"
    >
        {{ form.errors[`lines.${index}.cash_flow_activity`] }}
    </p>
</td>

                        <td class="px-4 py-3">
                            <input
                                v-model="line.debit"
                                type="number"
                                min="0"
                                step="0.01"
                                class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-right text-[13px] text-foreground tabular-nums focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                            />
                        </td>

                        <td class="px-4 py-3">
                            <input
                                v-model="line.credit"
                                type="number"
                                min="0"
                                step="0.01"
                                class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-right text-[13px] text-foreground tabular-nums focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                            />
                        </td>

                        <td class="px-4 py-3 text-center">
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
                </tbody>

                <tfoot>
                    <tr
                        class="bg-[#f9fafb] font-bold text-card-foreground dark:bg-muted/30"
                    >
                        <td colspan="4" class="px-4 py-3.5 text-right">
                            Totals
                        </td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            {{ formatDecimalMoney(totalDebit) }}
                        </td>
                        <td class="px-4 py-3.5 text-right tabular-nums">
                            {{ formatDecimalMoney(totalCredit) }}
                        </td>
                        <td class="px-4 py-3.5" />
                    </tr>
                </tfoot>
            </table>

            <p
                v-if="form.errors.lines"
                class="border-t border-border px-4 py-3 text-[13px] text-[#ef4444]"
            >
                {{ form.errors.lines }}
            </p>
        </DrongoTableCard>

        <div class="flex items-center justify-end gap-3">
            <Link
                :href="journalEntriesRoutes.show(entry.id)"
                class="inline-flex h-[38px] items-center rounded-[4px] border border-[#dcdfe6] bg-card px-4 text-[13px] font-medium text-[#606266] transition-colors hover:bg-muted dark:border-border dark:text-foreground"
            >
                Cancel
            </Link>
            <button
                type="submit"
                :disabled="form.processing || !isBalanced"
                class="inline-flex h-[38px] cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#f08109] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307] disabled:cursor-not-allowed disabled:opacity-50"
            >
                <Save class="size-4" />
                <span>{{
                    form.processing ? 'Saving...' : 'Save Changes'
                }}</span>
            </button>
        </div>
    </form>
</template>
