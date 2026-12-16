<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    {{ meta.title }}
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | {{ meta.title }}
                </span>
            </div>
            <router-link
                :to="'/app/accounting/vouchers/' + voucherType + '/create'"
                class="btn btn-sm text-white"
                style="background-color: #f08109; border-color: #f08109;"
            >
                + New {{ singularLabel }}
            </router-link>
        </div>

        <div class="card shadow-sm border">
            <div class="card-body">
                <div class="row align-items-center mb-3">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search voucher number or party..."
                            class="form-control form-control-sm"
                            style="height: 34px;"
                            @keyup.enter="fetchRows(1)"
                        />
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <select v-model="statusFilter" class="form-control form-control-sm" style="height: 34px;" @change="fetchRows(1)">
                            <option value="">All Statuses</option>
                            <option value="draft">Draft</option>
                            <option value="posted">Posted</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-sm btn-outline-info" @click="fetchRows(1)">
                            Filter
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead class="bg-white">
                            <tr>
                                <th>Number</th>
                                <th>Date</th>
                                <th v-if="meta.counterpartyField">{{ meta.counterpartyLabel }}</th>
                                <th>Currency</th>
                                <th class="text-right">Total (CCY)</th>
                                <th class="text-right">Total (ETB)</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td :colspan="meta.counterpartyField ? 8 : 7" class="text-center text-muted py-4">Loading...</td>
                            </tr>
                            <tr v-else-if="rows.length === 0">
                                <td :colspan="meta.counterpartyField ? 8 : 7" class="text-center text-muted py-4">No records found.</td>
                            </tr>
                            <tr v-for="row in rows" :key="row.id">
                                <td class="font-weight-bold text-monospace" style="color: #f08109;">
                                    {{ row[meta.numberField] }}
                                </td>
                                <td>{{ formatShort(row[meta.dateField]) }}</td>
                                <td v-if="meta.counterpartyField">{{ row[meta.counterpartyField] || '-' }}</td>
                                <td>{{ row.currency_code || 'ETB' }}</td>
                                <td class="text-right text-monospace">
                                    {{ formatMoney(row.total_amount !== undefined ? row.total_amount : row.total_debit_currency) }}
                                </td>
                                <td class="text-right text-monospace font-weight-bold">
                                    {{ formatMoney(row.total_etb !== undefined ? row.total_etb : row.total_debit_etb) }}
                                </td>
                                <td>
                                    <span
                                        class="badge px-2 py-1"
                                        :style="row.status === 'posted'
                                            ? { border: '1px solid #10b981', color: '#10b981', backgroundColor: '#ecfdf5' }
                                            : { border: '1px solid #f59e0b', color: '#d97706', backgroundColor: '#fffbeb' }"
                                    >
                                        {{ row.status }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <router-link
                                        :to="'/app/accounting/vouchers/' + voucherType + '/' + row.id"
                                        class="btn btn-sm btn-outline-info mr-1"
                                    >
                                        View
                                    </router-link>
                                    <button
                                        v-if="row.status === 'draft'"
                                        type="button"
                                        class="btn btn-sm btn-outline-success"
                                        :disabled="postingId === row.id"
                                        @click="postRow(row)"
                                    >
                                        Post
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import accountingService, { VOUCHER_RESOURCE_MAP } from '../../../../services/accountingService';
import { formatShortDate } from '../../../../utils/accountingFormat';
import { formatDecimalMoney } from '../../../../utils/decimalMoney';

export default {
    name: 'VoucherIndex',
    props: {
        voucherType: {
            type: String,
            required: true,
        },
    },
    data: function () {
        return {
            rows: [],
            search: '',
            statusFilter: '',
            loading: false,
            postingId: null,
        };
    },
    computed: {
        meta: function () {
            return VOUCHER_RESOURCE_MAP[this.voucherType] || VOUCHER_RESOURCE_MAP.payment_voucher;
        },
        singularLabel: function () {
            return this.meta.title.replace(/s$/, '');
        },
    },
    watch: {
        voucherType: function () {
            this.fetchRows(1);
        },
    },
    created: function () {
        this.fetchRows(1);
    },
    methods: {
        formatShort: function (d) {
            return formatShortDate(d);
        },
        formatMoney: function (v) {
            return formatDecimalMoney(v || '0');
        },
        fetchRows: function (page) {
            var self = this;
            self.loading = true;
            accountingService
                .getVouchers(self.meta.endpoint, {
                    page: page || 1,
                    search: self.search || undefined,
                    status: self.statusFilter || undefined,
                })
                .then(function (res) {
                    var data = res.data || {};
                    var listObj = data.vouchers || data.invoices || data;
                    self.rows = Array.isArray(listObj) ? listObj : (listObj.data || []);
                })
                .finally(function () {
                    self.loading = false;
                });
        },
        postRow: function (row) {
            var self = this;
            if (!window.confirm('Post ' + row[self.meta.numberField] + ' to General Ledger?')) return;
            self.postingId = row.id;
            accountingService
                .postVoucher(self.meta.endpoint, row.id)
                .then(function () {
                    self.fetchRows(1);
                })
                .finally(function () {
                    self.postingId = null;
                });
        },
    },
};
</script>
