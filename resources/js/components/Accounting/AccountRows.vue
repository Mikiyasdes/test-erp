
<script setup lang="ts">
import { formatAmount } from '@/lib/accountingFormat';

interface AccountNode {
    id: number;
    code: string;
    name: string;
    type: string;
    is_group: boolean;
    is_active: boolean;
    balance: string;
    children: AccountNode[];
}

defineProps<{
    account: AccountNode;
    depth: number;
}>();
</script>

<template>
    <tr class="border-b border-[#ebeef5] transition-colors hover:bg-[#f9fafb] dark:border-border dark:hover:bg-muted/40">
        <td class="px-5 py-3 font-mono text-card-foreground">
            {{ account.code }}
        </td>

        <td
            class="px-5 py-3 text-card-foreground"
            :style="{ paddingLeft: `${20 + depth * 24}px` }"
        >
            <span :class="account.is_group ? 'font-bold' : ''">
                {{ account.name }}
            </span>
            <span
                v-if="!account.is_active"
                class="ml-2 text-[11px] text-muted-foreground"
            >
                Inactive
            </span>
        </td>

        <td
            class="px-5 py-3 text-right tabular-nums text-card-foreground"
            :class="account.is_group ? 'font-bold' : ''"
        >
            {{ formatAmount(account.balance) }}
        </td>
    </tr>

    <AccountRows
        v-for="child in account.children"
        :key="child.id"
        :account="child"
        :depth="depth + 1"
    />
</template>
