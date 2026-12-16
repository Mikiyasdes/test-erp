<template>
    <tbody>
        <tr>
            <td class="text-monospace font-weight-bold" :style="{ paddingLeft: (16 + level * 20) + 'px' }">
                <button
                    v-if="account.is_group && account.children && account.children.length"
                    type="button"
                    class="btn btn-link btn-sm p-0 mr-1 text-dark"
                    style="text-decoration: none;"
                    @click="$emit('toggle-expand', account.id)"
                >
                    {{ isExpanded(account.id) ? '▼' : '▶' }}
                </button>
                <span v-else class="d-inline-block mr-1" style="width: 14px;"></span>
                {{ account.code }}
            </td>
            <td>
                <span :class="account.is_group ? 'font-weight-bold' : ''">
                    {{ account.name }}
                </span>
            </td>
            <td class="text-muted text-capitalize">{{ account.type }}</td>
            <td>
                <span
                    class="badge px-2 py-1"
                    :style="account.is_group
                        ? { border: '1px solid #3b82f6', color: '#3b82f6', backgroundColor: '#eff6ff' }
                        : { border: '1px solid #d1d5db', color: '#606266', backgroundColor: '#f9fafb' }"
                >
                    {{ account.is_group ? 'Group' : 'Ledger' }}
                </span>
            </td>
            <td>
                <span
                    class="badge px-2 py-1"
                    :style="account.is_active
                        ? { border: '1px solid #10b981', color: '#10b981', backgroundColor: '#ecfdf5' }
                        : { border: '1px solid #ef4444', color: '#ffffff', backgroundColor: '#ef4444' }"
                >
                    {{ account.is_active ? 'Active' : 'Inactive' }}
                </span>
            </td>
            <td class="text-right">
                <router-link
                    v-if="!account.is_group"
                    :to="{ path: '/app/accounting/general_ledger', query: { account_id: account.id } }"
                    class="btn btn-sm btn-outline-info mr-1"
                >
                    Ledger
                </router-link>
                <button
                    v-if="account.is_group"
                    type="button"
                    class="btn btn-sm btn-outline-primary"
                    style="border-color: #f08109; color: #f08109;"
                    @click="$emit('create-child', account)"
                >
                    + Child
                </button>
            </td>
        </tr>

        <template v-if="account.is_group && isExpanded(account.id) && account.children && account.children.length">
            <account-tree-row
                v-for="child in account.children"
                :key="child.id"
                :account="child"
                :level="level + 1"
                :expanded-map="expandedMap"
                @toggle-expand="$emit('toggle-expand', $event)"
                @create-child="$emit('create-child', $event)"
            />
        </template>
    </tbody>
</template>

<script>
export default {
    name: 'AccountTreeRow',
    props: {
        account: {
            type: Object,
            required: true,
        },
        level: {
            type: Number,
            default: 0,
        },
        expandedMap: {
            type: Object,
            required: true,
        },
    },
    methods: {
        isExpanded: function (id) {
            return Boolean(this.expandedMap[id]);
        },
    },
};
</script>
