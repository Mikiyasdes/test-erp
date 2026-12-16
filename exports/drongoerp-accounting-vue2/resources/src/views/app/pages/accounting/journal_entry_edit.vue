<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Edit Draft Entry {{ entry ? entry.entry_number : '' }}
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Journal Entries | Edit Draft
                </span>
            </div>
            <router-link :to="'/app/accounting/journal_entries/' + id" class="btn btn-sm btn-outline-secondary">
                Back to Details
            </router-link>
        </div>

        <div v-if="loading" class="text-center text-muted py-5">Loading journal entry...</div>

        <div v-else-if="entry && entry.status !== 'draft'" class="alert alert-warning">
            Only draft journal entries can be edited. Posted entries are immutable and must be reversed instead.
        </div>

        <form v-else-if="entry" @submit.prevent="submitUpdate">
            <div class="row mb-3">
                <div class="col-md-4 mb-2">
                    <div class="card shadow-sm border">
                        <div class="card-body py-3">
                            <div class="small text-muted text-uppercase font-weight-bold">Total Debit (ETB)</div>
                            <div class="mt-1 font-weight-bold text-monospace" style="font-size: 20px; color: #10b981;">
                                {{ formatMoney(totalDebit) }} ETB
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="card shadow-sm border">
                        <div class="card-body py-3">
                            <div class="small text-muted text-uppercase font-weight-bold">Total Credit (ETB)</div>
                            <div class="mt-1 font-weight-bold text-monospace" style="font-size: 20px; color: #3b82f6;">
                                {{ formatMoney(totalCredit) }} ETB
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="card shadow-sm border">
                        <div class="card-body py-3">
                            <div class="small text-muted text-uppercase font-weight-bold">Balance Status</div>
                            <div
                                class="mt-1 font-weight-bold"
                                :style="{ fontSize: '20px', color: isBalanced ? '#10b981' : '#ef4444' }"
                            >
                                {{ isBalanced ? 'Balanced' : 'Difference: ' + formatMoney(diff) + ' ETB' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border mb-3">
                <div class="card-header bg-white font-weight-bold">Header Information</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label class="small font-weight-bold">Entry Date *</label>
                            <input v-model="form.entry_date" type="date" required class="form-control" />
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="small font-weight-bold">Reference</label>
                            <input v-model="form.reference" type="text" class="form-control" />
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="small font-weight-bold">Reference Number</label>
                            <input v-model="form.reference_number" type="text" class="form-control" />
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="small font-weight-bold">Description</label>
                            <input v-model="form.description" type="text" class="form-control" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold">Entry Lines</span>
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-primary"
                        style="border-color: #f08109; color: #f08109;"
                        @click="addLine"
                    >
                        + Add Line
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0" style="font-size: 13px;">
                        <thead class="bg-white">
                            <tr>
                                <th style="min-width: 220px;">Account *</th>
                                <th style="min-width: 150px;">Tax</th>
                                <th style="min-width: 170px;">Description &amp; Cash Flow</th>
                                <th style="min-width: 120px;" class="text-right">Debit (ETB)</th>
                                <th style="min-width: 120px;" class="text-right">Credit (ETB)</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(line, idx) in form.lines" :key="idx">
                                <td>
                                    <v-select
                                        v-model="line.account_id"
                                        :options="accountOptions"
                                        :reduce="function (opt) { return opt.value; }"
                                        label="label"
                                        placeholder="Select account..."
                                    />
                                </td>
                                <td>
                                    <v-select
                                        v-model="line.tax_id"
                                        :options="taxOptions"
                                        :reduce="function (opt) { return opt.value; }"
                                        label="label"
                                        placeholder="None"
                                    />
                                </td>
                                <td>
                                    <input v-model="line.description" type="text" class="form-control form-control-sm mb-1" placeholder="Description" />
                                    <select v-model="line.cash_flow_activity" class="form-control form-control-sm">
                                        <option value="">No Cash Flow</option>
                                        <option value="operating">Operating</option>
                                        <option value="investing">Investing</option>
                                        <option value="financing">Financing</option>
                                    </select>
                                </td>
                                <td>
                                    <input
                                        v-model="line.debit"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="form-control form-control-sm text-right text-monospace"
                                        @input="if (cmp(line.debit, 0) > 0) line.credit = '0';"
                                    />
                                </td>
                                <td>
                                    <input
                                        v-model="line.credit"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="form-control form-control-sm text-right text-monospace"
                                        @input="if (cmp(line.credit, 0) > 0) line.debit = '0';"
                                    />
                                </td>
                                <td class="text-right">
                                    <button
                                        v-if="form.lines.length > 2"
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        @click="form.lines.splice(idx, 1)"
                                    >
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button
                    type="submit"
                    class="btn text-white font-weight-bold px-4"
                    style="background-color: #f08109; border-color: #f08109;"
                    :disabled="submitting || !isBalanced"
                >
                    {{ submitting ? 'Saving...' : 'Update Draft Entry' }}
                </button>
            </div>
        </form>
    </div>
</template>

<script>
import accountingService from '../../../services/accountingService';
import { addDecimal, compareDecimal, formatDecimalMoney, subDecimal } from '../../../utils/decimalMoney';

export default {
    name: 'JournalEntryEdit',
    props: {
        id: {
            type: [String, Number],
            required: true,
        },
    },
    data: function () {
        return {
            entry: null,
            accounts: [],
            taxes: [],
            loading: false,
            submitting: false,
            form: {
                entry_date: '',
                reference: '',
                reference_number: '',
                description: '',
                lines: [],
            },
        };
    },
    computed: {
        accountOptions: function () {
            return this.accounts.map(function (a) {
                return {
                    value: a.id,
                    label: a.code + ' - ' + a.name + (a.is_active ? '' : ' (Inactive)'),
                };
            });
        },
        taxOptions: function () {
            return this.taxes.map(function (t) {
                return { value: t.id, label: t.name + ' (' + t.code + ')' };
            });
        },
        totalDebit: function () {
            return this.form.lines.reduce(function (sum, l) {
                return addDecimal(sum, l.debit || '0', 2);
            }, '0.00');
        },
        totalCredit: function () {
            return this.form.lines.reduce(function (sum, l) {
                return addDecimal(sum, l.credit || '0', 2);
            }, '0.00');
        },
        diff: function () {
            return subDecimal(this.totalDebit, this.totalCredit, 2);
        },
        isBalanced: function () {
            return compareDecimal(this.totalDebit, 0) > 0 && compareDecimal(this.totalDebit, this.totalCredit) === 0;
        },
    },
    created: function () {
        this.loadEditData();
    },
    methods: {
        formatMoney: function (v) {
            return formatDecimalMoney(v);
        },
        cmp: function (a, b) {
            return compareDecimal(a, b);
        },
        addLine: function () {
            this.form.lines.push({
                account_id: '',
                tax_id: null,
                description: '',
                cash_flow_activity: '',
                debit: '0',
                credit: '0',
            });
        },
        loadEditData: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getJournalEntryEditData(self.id)
                .then(function (res) {
                    var d = res.data || {};
                    self.entry = d.entry || null;
                    self.accounts = d.accounts || [];
                    self.taxes = d.taxes || [];
                    if (self.entry) {
                        self.form = {
                            entry_date: String(self.entry.entry_date || '').split('T')[0],
                            reference: self.entry.reference || '',
                            reference_number: self.entry.reference_number || '',
                            description: self.entry.description || '',
                            lines: (self.entry.lines || []).map(function (l) {
                                return {
                                    account_id: l.account_id,
                                    tax_id: l.tax_id || null,
                                    description: l.description || '',
                                    cash_flow_activity: l.cash_flow_activity || '',
                                    debit: String(l.debit || '0.00'),
                                    credit: String(l.credit || '0.00'),
                                };
                            }),
                        };
                    }
                })
                .finally(function () {
                    self.loading = false;
                });
        },
        submitUpdate: function () {
            var self = this;
            self.submitting = true;
            accountingService
                .updateJournalEntry(self.id, self.form)
                .then(function () {
                    if (self.$router) {
                        self.$router.push('/app/accounting/journal_entries/' + self.id);
                    }
                })
                .finally(function () {
                    self.submitting = false;
                });
        },
    },
};
</script>
