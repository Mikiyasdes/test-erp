<template>
    <tbody>
        <tr :class="{ 'table-light font-weight-bold': node.is_group }">
            <td :style="{ paddingLeft: (16 + depth * 22) + 'px' }">
                <span class="text-muted mr-2 text-monospace" style="font-size: 12px;">
                    {{ node.code }}
                </span>
                <span>{{ node.name }}</span>
                <span
                    v-if="!node.is_active"
                    class="badge badge-danger ml-2"
                    style="font-size: 10px;"
                >
                    Inactive
                </span>
            </td>
            <td class="text-right text-monospace">
                {{ formatAmt(node.balance) }}
            </td>
        </tr>
        <account-report-rows
            v-for="child in node.children"
            :key="child.id"
            :node="child"
            :depth="depth + 1"
        />
    </tbody>
</template>

<script>
import { formatAmount } from '../../utils/accountingFormat';

export default {
    name: 'AccountReportRows',
    props: {
        node: {
            type: Object,
            required: true,
        },
        depth: {
            type: Number,
            default: 0,
        },
    },
    methods: {
        formatAmt: function (val) {
            return formatAmount(val);
        },
    },
};
</script>
