<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    Database,
    Layers,
    Percent,
    PlusCircle,
    Save,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoModal from '@/components/Accounting/DrongoModal.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoStatusBadge from '@/components/Accounting/DrongoStatusBadge.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import { dashboard } from '@/routes';

interface AccountOption {
    id: number;
    code: string;
    name: string;
    type: string;
}

interface TaxRow {
    id: number;
    code: string;
    name: string;
    tax_category: 'vat' | 'wht' | 'excise';
    calculation_type: 'percentage' | 'manual_amount';
    rate: string | null;
    direction: 'add' | 'deduct';
    input_account_id: number | null;
    output_account_id: number | null;
    is_active: boolean;
}

const props = defineProps<{
    taxes: TaxRow[];
    accounts: AccountOption[];
}>();

const page = usePage();
const savedTaxId = ref<number | null>(null);
const search = ref('');
const createModalOpen = ref(false);
const codeManuallyEdited = ref(false);

const setupDefaultsForm = useForm({});

const flashSuccess = computed(
    () => (page.props.flash as { success?: string | null } | undefined)?.success,
);

const categoryOptions = [
    { value: 'vat', label: 'VAT' },
    { value: 'wht', label: 'WHT' },
    { value: 'excise', label: 'Excise' },
];

const calculationTypeOptions = [
    { value: 'percentage', label: 'Percentage (%)' },
    { value: 'manual_amount', label: 'Manual Amount' },
];

const accountSelectOptions = computed(() =>
    props.accounts.map((acc) => ({
        value: String(acc.id),
        label: `${acc.code} - ${acc.name}`,
        sublabel: acc.type,
    })),
);

function findAccountIdByName(name: string): string {
    const match = props.accounts.find(
        (a) => a.name.toLowerCase() === name.toLowerCase(),
    );
    return match ? String(match.id) : '';
}

function formatRateInput(rate: string | null): string {
    if (rate === null || rate === '') {
        return '0';
    }

    const trimmed = String(rate).replace(/\.?0+$/, '');
    return trimmed === '' ? '0' : trimmed;
}

function buildRowForm(tax: TaxRow) {
    return useForm({
        name: tax.name,
        tax_category: tax.tax_category,
        calculation_type: tax.calculation_type,
        rate: tax.calculation_type === 'manual_amount' ? '' : formatRateInput(tax.rate),
        input_account_id: tax.input_account_id ? String(tax.input_account_id) : '',
        output_account_id: tax.output_account_id ? String(tax.output_account_id) : '',
        is_active: tax.is_active,
    });
}

type RowForm = ReturnType<typeof buildRowForm>;

const formsById = ref<Record<number, RowForm>>(
    Object.fromEntries(props.taxes.map((tax) => [tax.id, buildRowForm(tax)])),
);

watch(
    () => props.taxes,
    (latestTaxes) => {
        formsById.value = Object.fromEntries(
            latestTaxes.map((tax) => [tax.id, buildRowForm(tax)]),
        );
    },
    { deep: true },
);

const filteredTaxes = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) {
        return props.taxes;
    }

    return props.taxes.filter(
        (tax) =>
            tax.name.toLowerCase().includes(q) ||
            tax.code.toLowerCase().includes(q) ||
            tax.tax_category.toLowerCase().includes(q),
    );
});

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Configured Taxes',
        value: props.taxes.length,
        tone: 'primary',
        icon: Percent,
    },
    {
        label: 'Active Taxes',
        value: props.taxes.filter((t) => t.is_active).length,
        tone: 'success',
        valueTone: 'success',
        icon: CheckCircle2,
    },
    {
        label: 'Account Mapped',
        value: props.taxes.filter(
            (t) =>
                Number(t.rate ?? 0) === 0 && t.calculation_type === 'percentage'
                    ? true
                    : Boolean(t.input_account_id && t.output_account_id),
        ).length,
        tone: 'info',
        icon: Layers,
    },
]);

function suggestAccountsForCategory(
    category: 'vat' | 'wht' | 'excise',
    rateValue: string,
): { inputId: string; outputId: string } | null {
    if (category === 'wht') {
        return {
            inputId: findAccountIdByName('WHT Payable'),
            outputId: findAccountIdByName('WHT Receivable'),
        };
    }

    if (category === 'excise') {
        return {
            inputId: findAccountIdByName('Excise Tax Expense'),
            outputId: findAccountIdByName('Excise Tax Payable'),
        };
    }

    if (category === 'vat' && Number(rateValue || 0) > 0) {
        return {
            inputId: findAccountIdByName('Input VAT'),
            outputId: findAccountIdByName('Output VAT'),
        };
    }

    return null;
}

function handleCategoryChange(taxId: number) {
    const f = formsById.value[taxId];
    if (!f) {
        return;
    }

    const suggestion = suggestAccountsForCategory(f.tax_category, f.rate);
    if (suggestion) {
        if (suggestion.inputId) {
            f.input_account_id = suggestion.inputId;
        }
        if (suggestion.outputId) {
            f.output_account_id = suggestion.outputId;
        }
    }
}

function saveTax(tax: TaxRow) {
    const f = formsById.value[tax.id];
    if (!f) {
        return;
    }

    savedTaxId.value = null;

    f.transform((data) => ({
        name: data.name.trim(),
        tax_category: data.tax_category,
        calculation_type: data.calculation_type,
        rate:
            data.calculation_type === 'manual_amount'
                ? null
                : data.rate === ''
                  ? '0'
                  : data.rate,
        input_account_id:
            data.input_account_id === '' ? null : Number(data.input_account_id),
        output_account_id:
            data.output_account_id === '' ? null : Number(data.output_account_id),
        is_active: data.is_active,
    })).patch(`/taxes/${tax.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            savedTaxId.value = tax.id;
        },
    });
}

// Create Tax Modal Form
const createForm = useForm({
    name: '',
    code: '',
    tax_category: 'vat' as 'vat' | 'wht' | 'excise',
    calculation_type: 'percentage' as 'percentage' | 'manual_amount',
    rate: '15',
    input_account_id: '',
    output_account_id: '',
    is_active: true,
});

function openCreateModal() {
    createForm.reset();
    createForm.clearErrors();
    codeManuallyEdited.value = false;
    const suggestion = suggestAccountsForCategory('vat', '15');
    if (suggestion) {
        createForm.input_account_id = suggestion.inputId;
        createForm.output_account_id = suggestion.outputId;
    }
    createModalOpen.value = true;
}

function handleCreateNameInput() {
    if (codeManuallyEdited.value) {
        return;
    }

    createForm.code = createForm.name
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '')
        .slice(0, 30);
}

function handleCreateCategoryChange() {
    if (createForm.tax_category === 'excise') {
        createForm.calculation_type = 'manual_amount';
        createForm.rate = '';
    }
    const suggestion = suggestAccountsForCategory(
        createForm.tax_category,
        createForm.rate || '1',
    );
    if (suggestion) {
        if (suggestion.inputId) {
            createForm.input_account_id = suggestion.inputId;
        }
        if (suggestion.outputId) {
            createForm.output_account_id = suggestion.outputId;
        }
    }
}

function submitCreateTax() {
    createForm
        .transform((data) => ({
            name: data.name.trim(),
            code: data.code.trim().toLowerCase(),
            tax_category: data.tax_category,
            calculation_type: data.calculation_type,
            rate:
                data.calculation_type === 'manual_amount'
                    ? null
                    : data.rate === ''
                      ? '0'
                      : data.rate,
            input_account_id:
                data.input_account_id === ''
                    ? null
                    : Number(data.input_account_id),
            output_account_id:
                data.output_account_id === ''
                    ? null
                    : Number(data.output_account_id),
            is_active: data.is_active,
        }))
        .post('/taxes', {
            preserveScroll: true,
            onSuccess: () => {
                createModalOpen.value = false;
                createForm.reset();
            },
        });
}

function runDefaultSetup() {
    setupDefaultsForm.post('/taxes/setup-defaults', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Tax Configuration & Setup" />

    <DrongoPageHeader
        title="Tax Configuration & Setup"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Tax Configuration' },
        ]"
    >
        <template #actions>
            <button
                type="button"
                :disabled="setupDefaultsForm.processing"
                class="inline-flex h-[34px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#3b82f6] bg-card px-3.5 text-[13px] font-medium text-[#3b82f6] transition-colors hover:bg-[#3b82f6] hover:text-white disabled:opacity-60"
                @click="runDefaultSetup"
            >
                <Database class="size-3.5" />
                <span>{{
                    setupDefaultsForm.processing
                        ? 'Setting up...'
                        : 'Setup Default Accounts'
                }}</span>
            </button>

            <button
                type="button"
                data-testid="open-create-tax-modal"
                class="inline-flex h-[34px] cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#f08109] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307]"
                @click="openCreateModal"
            >
                <PlusCircle class="size-3.5" />
                <span>Create Tax</span>
            </button>
        </template>
    </DrongoPageHeader>

    <div
        v-if="flashSuccess"
        class="mb-4 flex items-center gap-2 rounded-[6px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-200"
    >
        <CheckCircle2 class="size-4 shrink-0" />
        <span>{{ flashSuccess }}</span>
    </div>

    <DrongoKpiStrip :items="kpiItems" />

    <div
        class="mb-4 rounded-[6px] border border-sky-200 bg-sky-50/70 px-4 py-3 text-[13px] text-sky-900 dark:border-sky-800 dark:bg-sky-950/30 dark:text-sky-200"
    >
        Create and configure tax rules and their Chart of Accounts ledger
        accounts. <strong>VAT &amp; Excise</strong> add to voucher totals;
        <strong>WHT</strong> deducts from payable/receivable and posts to WHT
        Payable (purchase) or WHT Receivable (sale). Use
        <strong>Setup Default Accounts</strong> if default tax ledger accounts
        need to be initialized.
    </div>

    <DrongoTableCard
        v-model:search="search"
        search-placeholder="Search tax name, code, or category..."
    >
        <table class="w-full min-w-[1040px] text-left text-[13px]">
            <thead
                class="border-b border-border bg-[#f9fafb] text-[11px] font-semibold tracking-wide text-[#606266] uppercase dark:bg-muted/50 dark:text-muted-foreground"
            >
                <tr>
                    <th class="px-4 py-3">Tax Name</th>
                    <th class="px-4 py-3">Category &amp; Rate</th>
                    <th class="px-4 py-3">Purchase / Input Account</th>
                    <th class="px-4 py-3">Sales / Output Account</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                <tr
                    v-for="tax in filteredTaxes"
                    :key="tax.id"
                    class="align-top hover:bg-muted/30"
                >
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <Percent class="size-3.5 shrink-0 text-[#f08109]" />
                            <input
                                v-model="formsById[tax.id].name"
                                type="text"
                                maxlength="100"
                                class="h-[34px] w-[160px] rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-2.5 text-[12px] font-medium text-foreground focus:border-[#f08109] focus:outline-none dark:border-input dark:bg-muted"
                            />
                        </div>
                        <div class="mt-1 pl-5 text-[11px] text-muted-foreground">
                            Code: {{ tax.code }}
                        </div>
                        <p
                            v-if="formsById[tax.id].errors.name"
                            class="mt-1 pl-5 text-[11px] text-red-600"
                        >
                            {{ formsById[tax.id].errors.name }}
                        </p>
                    </td>

                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-[100px]">
                                <SearchableSelect
                                    v-model="formsById[tax.id].tax_category"
                                    :options="categoryOptions"
                                    :disabled="
                                        formsById[tax.id].calculation_type ===
                                        'manual_amount'
                                    "
                                    search-placeholder="Type..."
                                    trigger-class="h-[34px] border-[#d1d5db] bg-[#f3f4f6] px-2 text-[12px] dark:border-input dark:bg-muted"
                                    @change="handleCategoryChange(tax.id)"
                                />
                            </div>

                            <div
                                v-if="
                                    formsById[tax.id].calculation_type ===
                                    'percentage'
                                "
                                class="flex items-center gap-1"
                            >
                                <input
                                    v-model="formsById[tax.id].rate"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    class="h-[34px] w-[72px] rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-2 text-right text-[12px] text-foreground tabular-nums focus:border-[#f08109] focus:outline-none dark:border-input dark:bg-muted"
                                />
                                <span class="text-[12px] text-muted-foreground">
                                    %
                                </span>
                            </div>
                            <span
                                v-else
                                class="text-[12px] text-muted-foreground"
                            >
                                Manual
                            </span>
                        </div>
                        <div class="mt-1 text-[11px] text-muted-foreground">
                            {{
                                formsById[tax.id].tax_category === 'wht'
                                    ? 'Deducted from payable/receivable'
                                    : 'Added to total'
                            }}
                        </div>
                        <p
                            v-if="
                                formsById[tax.id].errors.tax_category ||
                                formsById[tax.id].errors.rate
                            "
                            class="mt-1 text-[11px] text-red-600"
                        >
                            {{
                                formsById[tax.id].errors.tax_category ||
                                formsById[tax.id].errors.rate
                            }}
                        </p>
                    </td>

                    <td class="px-4 py-3">
                        <div class="min-w-[200px]">
                            <SearchableSelect
                                v-model="formsById[tax.id].input_account_id"
                                :options="accountSelectOptions"
                                :empty-option-label="
                                    formsById[tax.id].calculation_type ===
                                        'percentage' &&
                                    Number(formsById[tax.id].rate || 0) === 0
                                        ? 'Not required (0%)'
                                        : 'Select ledger account'
                                "
                                placeholder="Select ledger account"
                                search-placeholder="Type account code or name..."
                                :disabled="
                                    formsById[tax.id].calculation_type ===
                                        'percentage' &&
                                    Number(formsById[tax.id].rate || 0) === 0
                                "
                                clearable
                                trigger-class="h-[34px] border-[#d1d5db] bg-[#f3f4f6] px-2.5 text-[12px] dark:border-input dark:bg-muted"
                            />
                        </div>
                        <p
                            v-if="formsById[tax.id].errors.input_account_id"
                            class="mt-1 text-[11px] text-red-600"
                        >
                            {{ formsById[tax.id].errors.input_account_id }}
                        </p>
                    </td>

                    <td class="px-4 py-3">
                        <div class="min-w-[200px]">
                            <SearchableSelect
                                v-model="formsById[tax.id].output_account_id"
                                :options="accountSelectOptions"
                                :empty-option-label="
                                    formsById[tax.id].calculation_type ===
                                        'percentage' &&
                                    Number(formsById[tax.id].rate || 0) === 0
                                        ? 'Not required (0%)'
                                        : 'Select ledger account'
                                "
                                placeholder="Select ledger account"
                                search-placeholder="Type account code or name..."
                                :disabled="
                                    formsById[tax.id].calculation_type ===
                                        'percentage' &&
                                    Number(formsById[tax.id].rate || 0) === 0
                                "
                                clearable
                                trigger-class="h-[34px] border-[#d1d5db] bg-[#f3f4f6] px-2.5 text-[12px] dark:border-input dark:bg-muted"
                            />
                        </div>
                        <p
                            v-if="formsById[tax.id].errors.output_account_id"
                            class="mt-1 text-[11px] text-red-600"
                        >
                            {{ formsById[tax.id].errors.output_account_id }}
                        </p>
                    </td>

                    <td class="px-4 py-3 pt-4">
                        <label
                            class="inline-flex cursor-pointer items-center gap-2"
                        >
                            <input
                                v-model="formsById[tax.id].is_active"
                                type="checkbox"
                                class="rounded border-gray-300 text-[#f08109] focus:ring-[#f08109]"
                            />
                            <DrongoStatusBadge
                                :variant="
                                    formsById[tax.id].is_active
                                        ? 'success'
                                        : 'neutral'
                                "
                            >
                                {{
                                    formsById[tax.id].is_active
                                        ? 'Active'
                                        : 'Inactive'
                                }}
                            </DrongoStatusBadge>
                        </label>
                    </td>

                    <td class="px-4 py-3 text-right">
                        <div class="flex flex-col items-end gap-1">
                            <button
                                type="button"
                                :disabled="formsById[tax.id].processing"
                                class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#f08109] px-3 text-[12px] font-medium text-white transition-colors hover:bg-[#e17707] disabled:opacity-60"
                                @click="saveTax(tax)"
                            >
                                <Save class="size-3.5" />
                                <span>{{
                                    formsById[tax.id].processing
                                        ? 'Saving...'
                                        : 'Save'
                                }}</span>
                            </button>
                            <span
                                v-if="savedTaxId === tax.id"
                                class="text-[11px] font-medium text-emerald-600"
                            >
                                Saved
                            </span>
                            <span
                                v-else-if="formsById[tax.id].hasErrors"
                                class="inline-flex items-center gap-1 text-[11px] text-red-600"
                            >
                                <AlertCircle class="size-3" />
                                Fix errors
                            </span>
                        </div>
                    </td>
                </tr>

                <tr v-if="filteredTaxes.length === 0">
                    <td
                        colspan="6"
                        class="px-5 py-10 text-center text-[13px] text-[#909399]"
                    >
                        <p>No taxes found.</p>
                        <div class="mt-3 flex justify-center gap-2">
                            <button
                                type="button"
                                class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#3b82f6] px-3 text-[12px] font-medium text-[#3b82f6] hover:bg-[#3b82f6] hover:text-white"
                                @click="runDefaultSetup"
                            >
                                <Database class="size-3.5" />
                                <span>Setup Default Accounts</span>
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#f08109] px-3 text-[12px] font-medium text-white hover:bg-[#d97307]"
                                @click="openCreateModal"
                            >
                                <PlusCircle class="size-3.5" />
                                <span>Create Tax</span>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </DrongoTableCard>

    <!-- Create Tax Modal -->
    <DrongoModal
        :open="createModalOpen"
        title="Create Tax Configuration"
        max-width-class="max-w-[560px]"
        @close="createModalOpen = false"
    >
        <form id="create-tax-form" class="space-y-4" @submit.prevent="submitCreateTax">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Tax Name <span class="text-[#ef4444]">*</span>
                    </label>
                    <input
                        v-model="createForm.name"
                        type="text"
                        required
                        maxlength="100"
                        placeholder="e.g. VAT 10% or WHT (2%)"
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                        @input="handleCreateNameInput"
                    />
                    <p
                        v-if="createForm.errors.name"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ createForm.errors.name }}
                    </p>
                </div>

                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Code <span class="text-[#ef4444]">*</span>
                    </label>
                    <input
                        v-model="createForm.code"
                        type="text"
                        required
                        maxlength="30"
                        placeholder="e.g. vat_10"
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 font-mono text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                        @input="codeManuallyEdited = true"
                    />
                    <p class="mt-1 text-[11px] text-muted-foreground">
                        Lowercase letters, numbers, underscores only
                    </p>
                    <p
                        v-if="createForm.errors.code"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ createForm.errors.code }}
                    </p>
                </div>

                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Tax Category <span class="text-[#ef4444]">*</span>
                    </label>
                    <SearchableSelect
                        v-model="createForm.tax_category"
                        :options="categoryOptions"
                        search-placeholder="Type category..."
                        @change="handleCreateCategoryChange"
                    />
                    <p
                        v-if="createForm.errors.tax_category"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ createForm.errors.tax_category }}
                    </p>
                </div>

                <div>
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Calculation Method <span class="text-[#ef4444]">*</span>
                    </label>
                    <SearchableSelect
                        v-model="createForm.calculation_type"
                        :options="calculationTypeOptions"
                        search-placeholder="Type method..."
                    />
                    <p
                        v-if="createForm.errors.calculation_type"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ createForm.errors.calculation_type }}
                    </p>
                </div>

                <div v-if="createForm.calculation_type === 'percentage'">
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Rate (%) <span class="text-[#ef4444]">*</span>
                    </label>
                    <input
                        v-model="createForm.rate"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        required
                        class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground tabular-nums focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                    />
                    <p
                        v-if="createForm.errors.rate"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ createForm.errors.rate }}
                    </p>
                </div>

                <div class="flex items-end pb-2">
                    <label
                        class="inline-flex cursor-pointer items-center gap-2 text-[13px] font-medium text-foreground"
                    >
                        <input
                            v-model="createForm.is_active"
                            type="checkbox"
                            class="rounded border-gray-300 text-[#f08109] focus:ring-[#f08109]"
                        />
                        <span>Active (available on vouchers)</span>
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Purchase / Input Ledger Account
                    </label>
                    <SearchableSelect
                        v-model="createForm.input_account_id"
                        :options="accountSelectOptions"
                        empty-option-label="Optional (configure later)"
                        placeholder="Select purchase/input ledger account"
                        search-placeholder="Type account code or name..."
                        clearable
                    />
                    <p
                        v-if="createForm.errors.input_account_id"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ createForm.errors.input_account_id }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <label
                        class="mb-1.5 block text-[13px] font-medium text-foreground"
                    >
                        Sales / Output Ledger Account
                    </label>
                    <SearchableSelect
                        v-model="createForm.output_account_id"
                        :options="accountSelectOptions"
                        empty-option-label="Optional (configure later)"
                        placeholder="Select sales/output ledger account"
                        search-placeholder="Type account code or name..."
                        clearable
                    />
                    <p
                        v-if="createForm.errors.output_account_id"
                        class="mt-1 text-[12px] text-[#ef4444]"
                    >
                        {{ createForm.errors.output_account_id }}
                    </p>
                </div>
            </div>
        </form>

        <template #footer>
            <button
                type="button"
                class="h-[36px] cursor-pointer rounded-[4px] border border-[#dcdfe6] bg-card px-4 text-[13px] font-medium text-[#606266] transition-colors hover:bg-muted dark:border-border dark:text-foreground"
                @click="createModalOpen = false"
            >
                Cancel
            </button>
            <button
                type="submit"
                form="create-tax-form"
                :disabled="createForm.processing"
                class="h-[36px] cursor-pointer rounded-[4px] bg-[#f08109] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307] disabled:opacity-50"
            >
                {{ createForm.processing ? 'Creating...' : 'Create Tax' }}
            </button>
        </template>
    </DrongoModal>
</template>
