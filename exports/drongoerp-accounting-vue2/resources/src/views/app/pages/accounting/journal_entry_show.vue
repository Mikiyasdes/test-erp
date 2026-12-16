<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    {{ entry ? entry.entry_number : 'Journal Entry' }}
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Journal Entries | Details
                </span>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <router-link
                    v-if="entry && entry.status === 'draft'"
                    :to="'/app/accounting/journal_entries/' + entry.id + '/edit'"
                    class="btn btn-sm text-white"
                    style="background-color: #f08109; border-color: #f08109;"
                >
                    Edit Draft
                </router-link>
                <button
                    v-if="entry && entry.status === 'draft'"
                    type="button"
                    class="btn btn-sm btn-outline-success"
                    :disabled="busy"
                    @click="postEntry"
                >
                    Post Entry
                </button>
                <button
                    v-if="entry && entry.status === 'posted' && !entry.reversal && !entry.reverses_entry_id"
                    type="button"
                    class="btn btn-sm btn-outline-danger"
                    :disabled="busy"
                    @click="reverseEntry"
                >
                    Reverse Entry
                </button>
                <router-link to="/app/accounting/journal_entries" class="btn btn-sm btn-outline-secondary">
                    Back
                </router-link>
            </div>
        </div>

        <div v-if="loading" class="text-center text-muted py-5">Loading journal entry...</div>

        <div v-else-if="entry" class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm border mb-3">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="font-weight-bold">Ledger Lines (Base ETB)</span>
                        <span
                            class="badge px-2 py-1"
                            :style="entry.status === 'posted'
                                ? { border: '1px solid #10b981', color: '#10b981', backgroundColor: '#ecfdf5' }
                                : { border: '1px solid #f59e0b', color: '#d97706', backgroundColor: '#fffbeb' }"
                        >
                            {{ entry.status }}
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0" style="font-size: 13px;">
                            <thead class="bg-white">
                                <tr>
                                    <th>#</th>
                                    <th>Account</th>
                                    <th>Tax</th>
                                    <th>Description</th>
                                    <th class="text-right">Debit (ETB)</th>
                                    <th class="text-right">Credit (ETB)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="line in entry.lines || []" :key="line.id">
                                    <td>{{ line.line_number }}</td>
                                    <td>
                                        <span class="text-muted text-monospace mr-1">{{ line.account ? line.account.code : '' }}</span>
                                        {{ line.account ? line.account.name : '-' }}
                                    </td>
                                    <td>
                                        <span v-if="line.tax" class="badge badge-light border" style="font-size: 11px;">
                                            {{ line.tax.name }}
                                        </span>
                                        <span v-else class="text-muted">-</span>
                                    </td>
                                    <td>{{ line.description || '-' }}</td>
                                    <td class="text-right text-monospace">{{ formatAmt(line.debit) }}</td>
                                    <td class="text-right text-monospace">{{ formatAmt(line.credit) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td colspan="4" class="text-right">Totals (ETB)</td>
                                    <td class="text-right text-monospace">{{ formatAmt(entry.total_debit) }}</td>
                                    <td class="text-right text-monospace">{{ formatAmt(entry.total_credit) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm border mb-3">
                    <div class="card-body">
                        <div class="small text-muted">Entry Date</div>
                        <div class="font-weight-bold mb-2">{{ formatDate(entry.entry_date) }}</div>
                        <div class="small text-muted">Reference</div>
                        <div class="mb-2">{{ entry.reference || '-' }}</div>
                        <div class="small text-muted">Description</div>
                        <div class="mb-0">{{ entry.description || '-' }}</div>
                    </div>
                </div>

                <voucher-show-tax-summary
                    v-if="sourceVoucher && taxBreakdown && taxBreakdown.items && taxBreakdown.items.length > 0"
                    :currency-code="sourceVoucher.currency_code || entry.currency_code || 'ETB'"
                    :exchange-rate="sourceVoucher.exchange_rate || entry.exchange_rate || '1'"
                    :subtotal-amount="sourceVoucher.subtotal_amount || '0.00'"
                    :total-amount="sourceVoucher.total_amount || '0.00'"
                    :total-etb="sourceVoucher.total_etb || entry.total_debit"
                    :tax-breakdown="taxBreakdown"
                />
            </div>
        </div>
    </div>
</template>

<script>
import VoucherShowTaxSummary from '../../../components/accounting/VoucherShowTaxSummary.vue';
import accountingService from '../../../services/accountingService';
import { formatAmount, formatDisplayDate } from '../../../utils/accountingFormat';

export default {
    name: 'JournalEntryShow',
    components: {
        VoucherShowTaxSummary: VoucherShowTaxSummary,
    },
    props: {
        id: {
            type: [String, Number],
            required: true,
        },
    },
    data: function () {
        return {
            entry: null,
            sourceVoucher: null,
            taxBreakdown: null,
            loading: false,
            busy: false,
        };
    },
    created: function () {
        this.fetchEntry();
    },
    methods: {
        formatAmt: function (v) {
            return formatAmount(v);
        },
        formatDate: function (d) {
            return formatDisplayDate(d);
        },
        fetchEntry: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getJournalEntry(self.id)
                .then(function (res) {
                    var d = res.data || {};
                    self.entry = d.entry || d;
                    self.sourceVoucher = d.sourceVoucher || null;
                    self.taxBreakdown = d.taxBreakdown || null;
                })
                .finally(function () {
                    self.loading = false;
                });
        },
        postEntry: function () {
            var self = this;
            if (!window.confirm('Post this journal entry? Posted entries cannot be edited.')) return;
            self.busy = true;
            accountingService
                .postJournalEntry(self.id)
                .then(function () {
                    self.fetchEntry();
                })
                .finally(function () {
                    self.busy = false;
                });
        },
        reverseEntry: function () {
            var self = this;
            if (!window.confirm('Create and post a reversal entry for this posted journal entry?')) return;
            self.busy = true;
            accountingService
                .reverseJournalEntry(self.id)
                .then(function (res) {
                    var rev = res.data && (res.data.reversal || res.data.entry || res.data);
                    if (rev && rev.id && self.$router) {
                        self.$router.push('/app/accounting/journal_entries/' + rev.id);
                    } else {
                        self.fetchEntry();
                    }
                })
                .finally(function () {
                    self.busy = false;
                });
        },
    },
};
</script>
