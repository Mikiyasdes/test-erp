<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    General Ledger
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | General Ledger (ETB)
                </span>
            </div>
        </div>

        <div class="card shadow-sm border mb-3">
            <div class="card-body">
                <form class="row align-items-end" @submit.prevent="fetchLedger(1)">
                    <div class="col-md-4 mb-2">
                        <label class="small text-muted mb-1">Account (Single or All Accounts)</label>
                        <v-select
                            v-model="filters.account_id"
                            :options="accountOptions"
                            :reduce="function (opt) { return opt.value; }"
                            label="label"
                            placeholder="All Accounts / Select Account"
                        />
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small text-muted mb-1">Filter by Tax</label>
                        <v-select
                            v-model="filters.tax_id"
                            :options="taxOptions"
                            :reduce="function (opt) { return opt.value; }"
                            label="label"
                            placeholder="All Taxes"
                        />
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="small text-muted mb-1">Start Date</label>
                        <input v-model="filters.start_date" type="date" class="form-control form-control-sm" style="height: 36px;" />
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="small text-muted mb-1">End Date</label>
                        <input v-model="filters.end_date" type="date" class="form-control form-control-sm" style="height: 36px;" />
                    </div>
                    <div class="col-md-1 mb-2">
                        <button
                            type="submit"
                            class="btn btn-sm btn-block text-white"
                            style="background-color: #f08109; border-color: #f08109; height: 36px;"
                        >
                            Go
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div v-if="loading" class="text-center text-muted py-5">Loading general ledger...</div>

        <!-- Single Account Mode -->
        <div v-else-if="mode === 'single'" class="card shadow-sm border">
            <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                <span class="font-weight-bold">Single Account Ledger</span>
                <div class="small">
                    <span class="mr-3">Opening: <strong class="text-monospace">{{ formatMoney(openingBalance) }} ETB</strong></span>
                    <span>Closing: <strong class="text-monospace" style="color: #f08109;">{{ formatMoney(closingBalance) }} ETB</strong></span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size: 13px;">
                    <thead class="bg-white">
                        <tr>
                            <th>Date</th>
                            <th>Entry #</th>
                            <th>Description</th>
                            <th class="text-right">Debit (ETB)</th>
                            <th class="text-right">Credit (ETB)</th>
                            <th class="text-right">Running Balance (ETB)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="transactions.length === 0">
                            <td colspan="6" class="text-center text-muted py-4">No posted transactions found for this period.</td>
                        </tr>
                        <tr v-for="tx in transactions" :key="tx.id">
                            <td>{{ formatShort(tx.date) }}</td>
                            <td class="text-monospace font-weight-bold">
                                <router-link :to="'/app/accounting/journal_entries/' + tx.journal_entry_id" style="color: #f08109;">
                                    {{ tx.entry_number }}
                                </router-link>
                            </td>
                            <td>{{ tx.description || '-' }}</td>
                            <td class="text-right text-monospace">{{ formatMoney(tx.debit) }}</td>
                            <td class="text-right text-monospace">{{ formatMoney(tx.credit) }}</td>
                            <td class="text-right text-monospace font-weight-bold">{{ formatMoney(tx.balance) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- All Accounts Grouped Mode -->
        <div v-else-if="mode === 'all'">
            <div v-if="allAccountsGroups.length === 0" class="card shadow-sm border p-4 text-center text-muted">
                No ledger accounts with posted transactions match the selected filters.
            </div>

            <div v-for="group in allAccountsGroups" :key="group.account_id" class="card shadow-sm border mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <div>
                        <span class="text-monospace text-muted mr-2">{{ group.account_code }}</span>
                        <strong>{{ group.account_name }}</strong>
                        <span v-if="!group.is_active" class="badge badge-danger ml-2" style="font-size: 10px;">Inactive</span>
                    </div>
                    <div class="small">
                        <span class="mr-3">Opening: <strong class="text-monospace">{{ formatMoney(group.opening_balance) }} ETB</strong></span>
                        <span class="mr-3">Debit: <strong class="text-monospace">{{ formatMoney(group.period_debit) }}</strong></span>
                        <span class="mr-3">Credit: <strong class="text-monospace">{{ formatMoney(group.period_credit) }}</strong></span>
                        <span>Closing: <strong class="text-monospace" style="color: #f08109;">{{ formatMoney(group.closing_balance) }} ETB</strong></span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0" style="font-size: 12.5px;">
                        <thead class="bg-light">
                            <tr>
                                <th>Date</th>
                                <th>Entry #</th>
                                <th>Description</th>
                                <th class="text-right">Debit (ETB)</th>
                                <th class="text-right">Credit (ETB)</th>
                                <th class="text-right">Running Balance (ETB)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="tx in group.transactions" :key="tx.id">
                                <td>{{ formatShort(tx.date) }}</td>
                                <td class="text-monospace font-weight-bold">
                                    <router-link :to="'/app/accounting/journal_entries/' + tx.journal_entry_id" style="color: #f08109;">
                                        {{ tx.entry_number }}
                                    </router-link>
                                </td>
                                <td>{{ tx.description || '-' }}</td>
                                <td class="text-right text-monospace">{{ formatMoney(tx.debit) }}</td>
                                <td class="text-right text-monospace">{{ formatMoney(tx.credit) }}</td>
                                <td class="text-right text-monospace font-weight-bold">{{ formatMoney(tx.balance) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-if="allPagination.last_page > 1" class="d-flex justify-content-between align-items-center mt-2">
                <small class="text-muted">Page {{ allPagination.current_page }} of {{ allPagination.last_page }}</small>
                <div class="btn-group btn-group-sm">
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        :disabled="allPagination.current_page <= 1"
                        @click="fetchLedger(allPagination.current_page - 1)"
                    >
                        Prev
                    </button>
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        :disabled="allPagination.current_page >= allPagination.last_page"
                        @click="fetchLedger(allPagination.current_page + 1)"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import accountingService from '../../../services/accountingService';
import { formatShortDate } from '../../../utils/accountingFormat';
import { formatDecimalMoney } from '../../../utils/decimalMoney';

export default {
    name: 'GeneralLedger',
    metaInfo: { title: 'General Ledger' },
    data: function () {
        return {
            accounts: [],
            taxes: [],
            mode: 'empty',
            transactions: [],
            openingBalance: '0.00',
            closingBalance: '0.00',
            allAccountsGroups: [],
            allPagination: { current_page: 1, last_page: 1 },
            loading: false,
            filters: {
                account_id: 'all',
                tax_id: null,
                start_date: '',
                end_date: '',
            },
        };
    },
    computed: {
        accountOptions: function () {
            var base = [{ value: 'all', label: 'All Accounts' }];
            return base.concat(
                this.accounts.map(function (a) {
                    return {
                        value: String(a.id),
                        label: a.code + ' - ' + a.name + (a.is_active ? '' : ' (Inactive)'),
                    };
                })
            );
        },
        taxOptions: function () {
            return this.taxes.map(function (t) {
                return { value: t.id, label: t.name + ' (' + t.code + ')' };
            });
        },
    },
    created: function () {
        if (this.$route && this.$route.query && this.$route.query.account_id) {
            this.filters.account_id = String(this.$route.query.account_id);
        }
        this.fetchLedger(1);
    },
    methods: {
        formatShort: function (d) {
            return formatShortDate(d);
        },
        formatMoney: function (v) {
            return formatDecimalMoney(v || '0');
        },
        fetchLedger: function (page) {
            var self = this;
            self.loading = true;
            accountingService
                .getGeneralLedger({
                    page: page || 1,
                    account_id: self.filters.account_id || 'all',
                    tax_id: self.filters.tax_id || undefined,
                    start_date: self.filters.start_date || undefined,
                    end_date: self.filters.end_date || undefined,
                })
                .then(function (res) {
                    var d = res.data || {};
                    self.accounts = d.accounts || [];
                    self.taxes = d.taxes || [];
                    self.mode = d.mode || 'empty';
                    self.transactions = d.transactions || [];
                    self.openingBalance = d.openingBalance || '0.00';
                    self.closingBalance = d.closingBalance || '0.00';
                    var pag = d.allAccountsLedger || null;
                    self.allAccountsGroups = pag && pag.data ? pag.data : [];
                    self.allPagination = {
                        current_page: pag ? pag.current_page : 1,
                        last_page: pag ? pag.last_page : 1,
                    };
                })
                .finally(function () {
                    self.loading = false;
                });
        },
    },
};
</script>
