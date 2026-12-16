<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Trial Balance
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Trial Balance (ETB)
                </span>
            </div>
        </div>

        <div class="d-flex justify-content-center mb-4">
            <form
                class="card shadow-sm border p-2 d-flex flex-row align-items-center flex-wrap"
                style="gap: 10px; max-width: 460px; width: 100%;"
                @submit.prevent="fetchTrialBalance"
            >
                <label class="mb-0 small text-muted">As of Date</label>
                <input v-model="asOfDate" type="date" required class="form-control form-control-sm flex-fill" />
                <button
                    type="submit"
                    class="btn btn-sm text-white"
                    style="background-color: #f08109; border-color: #f08109;"
                    :disabled="loading"
                >
                    Apply
                </button>
            </form>
        </div>

        <div class="row mb-3">
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Total Debit</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 22px; color: #10b981;">
                            {{ formatAmt(totalDebit) }} <small class="text-muted">ETB</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Total Credit</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 22px; color: #3b82f6;">
                            {{ formatAmt(totalCredit) }} <small class="text-muted">ETB</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Status</div>
                        <div
                            class="mt-1 font-weight-bold"
                            :style="{ fontSize: '22px', color: isBalanced ? '#10b981' : '#ef4444' }"
                        >
                            {{ isBalanced ? 'Balanced' : 'Not Balanced' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border">
            <div class="card-body">
                <div class="row align-items-center mb-3">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search account code or name..."
                            class="form-control form-control-sm"
                            style="height: 36px;"
                        />
                    </div>
                    <div class="col-md-3">
                        <select v-model="selectedType" class="form-control form-control-sm" style="height: 36px;">
                            <option value="all">All Types</option>
                            <option value="asset">Asset</option>
                            <option value="liability">Liability</option>
                            <option value="equity">Equity</option>
                            <option value="revenue">Revenue</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead class="bg-white">
                            <tr>
                                <th>Code</th>
                                <th>Account</th>
                                <th>Type</th>
                                <th class="text-right">Debit (ETB)</th>
                                <th class="text-right">Credit (ETB)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="5" class="text-center text-muted py-4">Loading trial balance...</td>
                            </tr>
                            <tr v-else-if="filteredAccounts.length === 0">
                                <td colspan="5" class="text-center text-muted py-4">No accounts found.</td>
                            </tr>
                            <tr v-for="acc in filteredAccounts" :key="acc.id">
                                <td class="text-monospace font-weight-bold">{{ acc.code }}</td>
                                <td>{{ acc.name }}</td>
                                <td class="text-capitalize text-muted">{{ acc.type }}</td>
                                <td class="text-right text-monospace">{{ formatAmt(acc.debit) }}</td>
                                <td class="text-right text-monospace">{{ formatAmt(acc.credit) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="3" class="text-right">Totals (ETB)</td>
                                <td class="text-right text-monospace">{{ formatAmt(totalDebit) }}</td>
                                <td class="text-right text-monospace">{{ formatAmt(totalCredit) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import accountingService from '../../../services/accountingService';
import { formatAmount } from '../../../utils/accountingFormat';

export default {
    name: 'TrialBalance',
    metaInfo: { title: 'Trial Balance' },
    data: function () {
        return {
            asOfDate: new Date().toISOString().slice(0, 10),
            accounts: [],
            totalDebit: '0.00',
            totalCredit: '0.00',
            isBalanced: true,
            search: '',
            selectedType: 'all',
            loading: false,
        };
    },
    computed: {
        filteredAccounts: function () {
            var q = this.search.trim().toLowerCase();
            var t = this.selectedType;
            return this.accounts.filter(function (acc) {
                if (t !== 'all' && acc.type !== t) return false;
                if (!q) return true;
                return (
                    acc.code.toLowerCase().indexOf(q) !== -1 ||
                    acc.name.toLowerCase().indexOf(q) !== -1 ||
                    acc.type.toLowerCase().indexOf(q) !== -1
                );
            });
        },
    },
    created: function () {
        this.fetchTrialBalance();
    },
    methods: {
        formatAmt: function (v) {
            return formatAmount(v);
        },
        fetchTrialBalance: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getTrialBalance({ as_of_date: self.asOfDate })
                .then(function (res) {
                    var d = res.data || {};
                    self.accounts = d.accounts || [];
                    self.totalDebit = d.totalDebit || '0.00';
                    self.totalCredit = d.totalCredit || '0.00';
                    self.isBalanced = d.isBalanced !== undefined ? Boolean(d.isBalanced) : true;
                })
                .finally(function () {
                    self.loading = false;
                });
        },
    },
};
</script>
