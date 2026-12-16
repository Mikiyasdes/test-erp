<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    ChevronsDownUp,
    ChevronsUpDown,
    FolderTree,
    Layers,
    ListChecks,
    PlusCircle,
    Upload,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AccountTree, {
    type TreeAccount,
} from '@/components/Accounting/AccountTree.vue';
import DrongoKpiStrip, {
    type KpiItem,
} from '@/components/Accounting/DrongoKpiStrip.vue';
import DrongoModal from '@/components/Accounting/DrongoModal.vue';
import DrongoPageHeader from '@/components/Accounting/DrongoPageHeader.vue';
import DrongoTableCard from '@/components/Accounting/DrongoTableCard.vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import { dashboard } from '@/routes';
import accountsRoutes from '@/routes/accounts';

interface Account extends TreeAccount {
    description: string | null;
    parent_id: number | null;
    children?: Account[];
}

const props = defineProps<{
    accounts: Account[];
}>();

const filterTypeOptions = [
    { value: 'all', label: 'All Types' },
    { value: 'asset', label: 'Asset' },
    { value: 'liability', label: 'Liability' },
    { value: 'equity', label: 'Equity' },
    { value: 'revenue', label: 'Revenue' },
    { value: 'expense', label: 'Expense' },
];

const accountTypeOptions = filterTypeOptions.slice(1);

const parentAccountOptions = computed(() =>
    parentAccounts.value.map((account) => ({
        value: account.id,
        label: `${account.code} - ${account.name}`,
        sublabel: account.depth > 0 ? `Level ${account.depth + 1} · ${account.type}` : account.type,
    })),
);

const importForm = useForm<{
    file: File | null;
}>({
    file: null,
});

const showImportModal = ref(false);


function submitImport() {
    importForm.post('/accounts/import', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showImportModal.value = false;
            importForm.reset();
            window.alert('Accounts imported successfully!');
        },
        onError: (errors) => {
            const message =
                errors.file ??
                Object.values(errors).join('\n') ??
                'The import failed. Please check your CSV file.';

            window.alert(`Account Import Failed:\n\n${message}`);
        },
    });
}


function handleImportFileChange(event: Event) {
    const target = event.target;

    if (!(target instanceof HTMLInputElement)) {
        return;
    }

    importForm.file = target.files?.[0] ?? null;
}

const search = ref('');
const selectedType = ref('all');
const modalOpen = ref(false);
const expandedIds = ref<Set<number>>(new Set());

function flattenAccounts(
    nodes: Account[],
    depth = 0,
): Array<Account & { depth: number }> {
    const result: Array<Account & { depth: number }> = [];
    for (const node of nodes) {
        result.push({ ...node, depth });
        if (node.children?.length) {
            result.push(...flattenAccounts(node.children, depth + 1));
        }
    }
    return result;
}

const allAccountsFlat = computed(() => flattenAccounts(props.accounts));

watch(
    () => props.accounts,
    (nodes) => {
        const next = new Set<number>();
        for (const acc of flattenAccounts(nodes)) {
            if (acc.is_group) {
                next.add(acc.id);
            }
        }
        expandedIds.value = next;
    },
    { immediate: true },
);

const parentAccounts = computed(() =>
    allAccountsFlat.value.filter((account) => account.is_group),
);

const totalCount = computed(() => allAccountsFlat.value.length);
const groupCount = computed(
    () => allAccountsFlat.value.filter((a) => a.is_group).length,
);
const activeLedgerCount = computed(
    () =>
        allAccountsFlat.value.filter((a) => !a.is_group && a.is_active).length,
);

const kpiItems = computed<KpiItem[]>(() => [
    {
        label: 'Total Accounts',
        value: totalCount.value,
        tone: 'primary',
        icon: Layers,
    },
    {
        label: 'Group Accounts',
        value: groupCount.value,
        tone: 'info',
        icon: FolderTree,
    },
    {
        label: 'Active Ledgers',
        value: activeLedgerCount.value,
        tone: 'success',
        valueTone: 'success',
        icon: ListChecks,
    },
]);

function filterTree(
    nodes: Account[],
    query: string,
    typeFilter: string,
): Account[] {
    const filtered: Account[] = [];

    for (const node of nodes) {
        const filteredChildren = node.children?.length
            ? filterTree(node.children, query, typeFilter)
            : [];

        const matchesType = typeFilter === 'all' || node.type === typeFilter;
        const matchesQuery =
            !query ||
            node.code.toLowerCase().includes(query) ||
            node.name.toLowerCase().includes(query) ||
            node.type.toLowerCase().includes(query);

        if ((matchesType && matchesQuery) || filteredChildren.length > 0) {
            filtered.push({
                ...node,
                children: filteredChildren,
            });
        }
    }

    return filtered;
}

const filteredAccounts = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q && selectedType.value === 'all') {
        return props.accounts;
    }

    return filterTree(props.accounts, q, selectedType.value);
});

const allGroupsExpanded = computed(() => {
    const groupIds = parentAccounts.value.map((g) => g.id);
    return (
        groupIds.length > 0 && groupIds.every((id) => expandedIds.value.has(id))
    );
});

function toggleExpandAll() {
    if (allGroupsExpanded.value) {
        expandedIds.value = new Set();
    } else {
        expandedIds.value = new Set(parentAccounts.value.map((g) => g.id));
    }
}

function toggleExpandNode(accountId: number) {
    const next = new Set(expandedIds.value);
    if (next.has(accountId)) {
        next.delete(accountId);
    } else {
        next.add(accountId);
    }
    expandedIds.value = next;
}

const form = useForm({
    code: '',
    name: '',
    type: 'asset',
    description: '',
    parent_id: null as number | null,
    is_group: true,
    is_active: true,
});

function openCreateModal(parentAccount?: TreeAccount) {
    form.clearErrors();
    form.reset();
    if (parentAccount) {
        form.parent_id = parentAccount.id;
        form.type = parentAccount.type;
        form.is_group = false;
    } else {
        form.parent_id = null;
        form.type = 'asset';
        form.is_group = true;
    }
    form.is_active = true;
    modalOpen.value = true;
}

function submit() {
    form.post(accountsRoutes.store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            form.reset();
            form.type = 'asset';
            form.is_group = true;
            form.is_active = true;
        },
    });
}
</script>


<template>
    <Head title="Chart of Accounts" />

    <DrongoPageHeader
        title="Chart of Accounts"
        :breadcrumbs="[
            { title: 'Accounting', href: dashboard() },
            { title: 'Chart of Accounts' },
        ]"
    />

    <DrongoKpiStrip :items="kpiItems" />

    <DrongoTableCard
        v-model:search="search"
        search-placeholder="Search code or account name"
    >
        <template #toolbar-left>
            <div class="w-[170px]">
                <SearchableSelect
                    v-model="selectedType"
                    :options="filterTypeOptions"
                    aria-label="Filter by account type"
                    search-placeholder="Search type..."
                    trigger-class="h-[32px] border-[#dcdfe6] bg-card px-2.5 text-[13px] text-[#606266] dark:border-input dark:text-foreground"
                />
            </div>
        </template>

        <template #toolbar-right>
            <button
                type="button"
                class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#3b82f6] px-3 text-[12px] font-medium text-[#3b82f6] transition-colors hover:bg-[#3b82f6] hover:text-white"
                @click="toggleExpandAll"
            >
                <ChevronsDownUp v-if="allGroupsExpanded" class="size-3.5" />
                <ChevronsUpDown v-else class="size-3.5" />
                <span>{{
                    allGroupsExpanded ? 'Collapse All' : 'Expand All'
                }}</span>
            </button>

            <button
    type="button"
    class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#16a34a] px-3 text-[12px] font-medium text-[#16a34a] transition-colors hover:bg-[#16a34a] hover:text-white"
    @click="showImportModal = true"
>
    <Upload class="size-3.5" />
    <span>Import CSV</span>
</button>

            <button
                type="button"
                class="inline-flex h-[32px] cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#f08109] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307]"
                @click="openCreateModal()"
            >
                <PlusCircle class="size-3.5" />
                <span>Create</span>
            </button>
        </template>

        <table class="w-full min-w-[700px] text-left text-[13px]">
            <thead>
                <tr class="border-y border-[#ebeef5] dark:border-border">
                    <th
                        class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                    >
                        Code
                    </th>
                    <th
                        class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                    >
                        Account Name
                    </th>
                    <th
                        class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                    >
                        Type
                    </th>
                    <th
                        class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                    >
                        Category
                    </th>
                    <th
                        class="px-4 py-3 font-bold text-[#606266] dark:text-muted-foreground"
                    >
                        Status
                    </th>
                    <th
                        class="px-4 py-3 text-right font-bold text-[#606266] dark:text-muted-foreground"
                    >
                        Action
                    </th>
                </tr>
            </thead>

            <tbody>
                <AccountTree
                    :accounts="filteredAccounts"
                    :expanded-ids="expandedIds"
                    @toggle-expand="toggleExpandNode"
                    @create-child="openCreateModal"
                />

                <tr v-if="filteredAccounts.length === 0">
                    <td
                        colspan="6"
                        class="px-5 py-10 text-center text-[13px] text-[#909399]"
                    >
                        {{
                            accounts.length === 0
                                ? 'No data for table'
                                : 'No accounts match your search filter.'
                        }}
                    </td>
                </tr>
            </tbody>
        </table>

        <template #footer>
            <div
                class="flex items-center justify-between text-[13px] text-[#606266] dark:text-muted-foreground"
            >
                <span>
                    {{ totalCount }} accounts registered ({{
                        groupCount
                    }}
                    groups, {{ activeLedgerCount }} active ledgers)
                </span>
                <span class="text-[12px] text-[#909399]">
                    Hierarchical Tree View
                </span>
            </div>
        </template>
    </DrongoTableCard>

<DrongoModal
    :open="showImportModal"
    title="Import Chart of Accounts"
    @close="showImportModal = false"
>
    <form class="space-y-5" @submit.prevent="submitImport">
        <div
            class="rounded-lg border border-dashed border-border bg-muted/30 p-5"
        >
            <div class="mb-3 flex items-center gap-2">
                <Upload class="size-5 text-muted-foreground" />
                <span class="text-sm font-medium">
                    Select CSV file
                </span>
            </div>


<input
    type="file"
    accept=".csv,text/csv"
    class="block w-full text-sm text-muted-foreground file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-foreground"
    @change="handleImportFileChange"
/>

        </div>

        <div class="rounded-lg border border-border p-4">
            <p class="mb-2 text-sm font-semibold">
                Required CSV columns
            </p>

            <p class="text-xs leading-6 text-muted-foreground">
                code, name, type, parent_code, is_group, is_active,
                description
            </p>

            <p class="mt-2 text-xs text-muted-foreground">
                Account types: asset, liability, equity, revenue, expense.
                Use TRUE or FALSE for group and active status.
            </p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="/accounts/import-template"
                class="text-sm font-medium text-primary hover:underline"
            >
                Download CSV Template
            </a>

            <div class="flex gap-2">
                <button
                    type="button"
                    class="rounded-md border border-border px-4 py-2 text-sm"
                    @click="showImportModal = false"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    :disabled="!importForm.file || importForm.processing"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{
                        importForm.processing
                            ? 'Importing...'
                            : 'Import Accounts'
                    }}
                </button>
            </div>
        </div>
    </form>
</DrongoModal>

    <!-- Create Account Modal (DrongoERP Modal Pattern) -->
    <DrongoModal
        :open="modalOpen"
        title="Add Account"
        @close="modalOpen = false"
    >
        <form
            id="create-account-form"
            class="grid gap-4 sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <div>
                <label
                    class="mb-1.5 block text-[13px] font-medium text-foreground"
                >
                    Account Code <span class="text-[#ef4444]">*</span>
                </label>
                <input
                    v-model="form.code"
                    type="text"
                    required
                    placeholder="e.g. 1110"
                    class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                />
                <p
                    v-if="form.errors.code"
                    class="mt-1 text-[12px] text-[#ef4444]"
                >
                    {{ form.errors.code }}
                </p>
            </div>

            <div>
                <label
                    class="mb-1.5 block text-[13px] font-medium text-foreground"
                >
                    Account Name <span class="text-[#ef4444]">*</span>
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="e.g. Cash on Hand"
                    class="h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                />
                <p
                    v-if="form.errors.name"
                    class="mt-1 text-[12px] text-[#ef4444]"
                >
                    {{ form.errors.name }}
                </p>
            </div>

            <div>
                <label
                    class="mb-1.5 block text-[13px] font-medium text-foreground"
                >
                    Account Type <span class="text-[#ef4444]">*</span>
                </label>
                <SearchableSelect
                    v-model="form.type"
                    :options="accountTypeOptions"
                    search-placeholder="Type account type..."
                    trigger-class="h-[36px] border-[#d1d5db] bg-[#ededed] dark:border-input dark:bg-muted"
                />
                <p
                    v-if="form.errors.type"
                    class="mt-1 text-[12px] text-[#ef4444]"
                >
                    {{ form.errors.type }}
                </p>
            </div>

            <div>
                <label
                    class="mb-1.5 block text-[13px] font-medium text-foreground"
                >
                    Parent Account
                </label>
                <SearchableSelect
                    v-model="form.parent_id"
                    :options="parentAccountOptions"
                    empty-option-label="No parent account (Root)"
                    placeholder="No parent account (Root)"
                    search-placeholder="Type code or group name..."
                    clearable
                    trigger-class="h-[36px] border-[#d1d5db] bg-[#ededed] dark:border-input dark:bg-muted"
                />
                <p
                    v-if="form.errors.parent_id"
                    class="mt-1 text-[12px] text-[#ef4444]"
                >
                    {{ form.errors.parent_id }}
                </p>
            </div>

            <div class="sm:col-span-2">
                <label
                    class="mb-1.5 block text-[13px] font-medium text-foreground"
                >
                    Description
                </label>
                <textarea
                    v-model="form.description"
                    rows="2"
                    placeholder="Optional account description"
                    class="w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 py-2 text-[13px] text-foreground placeholder:text-[#909399] focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted"
                />
            </div>

            <div class="flex flex-wrap items-center gap-6 sm:col-span-2">
                <label
                    class="flex cursor-pointer items-center gap-2 text-[13px] text-foreground"
                >
                    <input
                        v-model="form.is_group"
                        type="checkbox"
                        class="size-4 accent-[#f08109]"
                    />
                    <span>Group Account (can contain sub-accounts)</span>
                </label>

                <label
                    class="flex cursor-pointer items-center gap-2 text-[13px] text-foreground"
                >
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 accent-[#f08109]"
                    />
                    <span>Active</span>
                </label>
            </div>
        </form>

        <template #footer>
            <button
                type="button"
                class="h-[36px] cursor-pointer rounded-[4px] border border-[#dcdfe6] bg-card px-4 text-[13px] font-medium text-[#606266] transition-colors hover:bg-muted dark:border-border dark:text-foreground"
                @click="modalOpen = false"
            >
                Cancel
            </button>
            <button
                type="submit"
                form="create-account-form"
                :disabled="form.processing"
                class="h-[36px] cursor-pointer rounded-[4px] bg-[#f08109] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307] disabled:opacity-50"
            >
                {{ form.processing ? 'Saving...' : 'Submit' }}
            </button>
        </template>
    </DrongoModal>
</template>
