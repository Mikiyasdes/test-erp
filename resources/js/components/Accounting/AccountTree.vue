<script setup lang="ts">
import {
    ChevronDown,
    ChevronRight,
    Eye,
    Folder,
    FileText,
    Plus,
} from '@lucide/vue';
import { computed } from 'vue';
import DrongoStatusBadge from '@/components/Accounting/DrongoStatusBadge.vue';
import generalLedgerRoutes from '@/routes/general-ledger';
import { Link } from '@inertiajs/vue3';

export interface TreeAccount {
    id: number;
    code: string;
    name: string;
    type: string;
    description?: string | null;
    parent_id?: number | null;
    is_group: boolean;
    is_active: boolean;
    children?: TreeAccount[];
}

const props = withDefaults(
    defineProps<{
        accounts: TreeAccount[];
        level?: number;
        expandedIds?: Set<number>;
    }>(),
    {
        level: 0,
    },
);

const emit = defineEmits<{
    (e: 'toggleExpand', accountId: number): void;
    (e: 'createChild', account: TreeAccount): void;
}>();

const depthIndentClasses = ['pl-0', 'pl-5', 'pl-10', 'pl-14', 'pl-18', 'pl-22'];

const indentClass = computed(
    () =>
        depthIndentClasses[
            Math.min(props.level, depthIndentClasses.length - 1)
        ],
);

function isExpanded(id: number): boolean {
    return props.expandedIds ? props.expandedIds.has(id) : true;
}

function accountTypeLabel(type: string): string {
    return type.charAt(0).toUpperCase() + type.slice(1);
}
</script>

<template>
    <template v-for="account in accounts" :key="account.id">
        <tr
            class="border-b border-[#ebeef5] transition-colors hover:bg-[#f9fafb] dark:border-border dark:hover:bg-muted/40"
        >
            <td
                class="px-4 py-3 font-mono text-[13px] font-medium text-card-foreground"
            >
                <div class="flex items-center gap-1.5" :class="indentClass">
                    <button
                        v-if="account.is_group && account.children?.length"
                        type="button"
                        :aria-label="
                            isExpanded(account.id)
                                ? 'Collapse group'
                                : 'Expand group'
                        "
                        class="flex size-5 cursor-pointer items-center justify-center rounded text-[#606266] hover:bg-muted hover:text-[#f08109]"
                        @click="emit('toggleExpand', account.id)"
                    >
                        <ChevronDown
                            v-if="isExpanded(account.id)"
                            class="size-3.5"
                        />
                        <ChevronRight v-else class="size-3.5" />
                    </button>
                    <span v-else class="inline-block w-5 shrink-0" />
                    <span>{{ account.code }}</span>
                </div>
            </td>

            <td class="px-4 py-3 text-[13px] text-card-foreground">
                <div class="flex items-center gap-2">
                    <Folder
                        v-if="account.is_group"
                        class="size-4 shrink-0 text-[#f08109]"
                    />
                    <FileText v-else class="size-4 shrink-0 text-[#909399]" />
                    <span
                        :class="
                            account.is_group ? 'font-semibold' : 'font-normal'
                        "
                    >
                        {{ account.name }}
                    </span>
                </div>
            </td>

            <td
                class="px-4 py-3 text-[13px] text-[#606266] dark:text-muted-foreground"
            >
                {{ accountTypeLabel(account.type) }}
            </td>

            <td class="px-4 py-3">
                <DrongoStatusBadge
                    :variant="account.is_group ? 'info' : 'neutral'"
                >
                    {{ account.is_group ? 'Group' : 'Ledger' }}
                </DrongoStatusBadge>
            </td>

            <td class="px-4 py-3">
                <DrongoStatusBadge
                    :variant="account.is_active ? 'success' : 'danger'"
                    :solid="!account.is_active"
                >
                    {{ account.is_active ? 'Active' : 'Inactive' }}
                </DrongoStatusBadge>
            </td>

            <td class="px-4 py-3 text-right">
                <div class="inline-flex items-center justify-end gap-2">
                    <button
                        v-if="account.is_group"
                        type="button"
                        title="Add child account"
                        class="inline-flex size-7 cursor-pointer items-center justify-center rounded-[4px] text-[#10b981] transition-colors hover:bg-[#10b981]/10"
                        @click="emit('createChild', account)"
                    >
                        <Plus class="size-4" />
                    </button>
                    <Link
                        v-if="!account.is_group"
                        :href="
                            generalLedgerRoutes.index({
                                query: { account_id: account.id },
                            })
                        "
                        title="View General Ledger"
                        class="inline-flex size-7 items-center justify-center rounded-[4px] text-[#3b82f6] transition-colors hover:bg-[#3b82f6]/10"
                    >
                        <Eye class="size-4" />
                    </Link>
                </div>
            </td>
        </tr>

        <AccountTree
            v-if="account.children?.length && isExpanded(account.id)"
            :accounts="account.children"
            :level="level + 1"
            :expanded-ids="expandedIds"
            @toggle-expand="emit('toggleExpand', $event)"
            @create-child="emit('createChild', $event)"
        />
    </template>
</template>
