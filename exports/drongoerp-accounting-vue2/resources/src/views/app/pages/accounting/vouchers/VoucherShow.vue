<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    {{ voucher ? voucher[meta.numberField] : meta.title }}
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | {{ meta.title }} | Details
                </span>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <button
                    v-if="voucher && voucher.status === 'draft'"
                    type="button"
                    class="btn btn-sm btn-outline-success"
                    :disabled="posting"
                    @click="postVoucher"
                >
                    {{ posting ? 'Posting...' : 'Post to Ledger' }}
                </button>
                <router-link :to="'/app/accounting/vouchers/' + voucherType" class="btn btn-sm btn-outline-secondary">
                    Back
                </router-link>
            </div>
        </div>

        <div v-if="loading" class="text-center text-muted py-5">Loading voucher...</div>

        <div v-else-if="voucher" class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm border mb-3">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="font-weight-bold">Allocations &amp; Line Taxes</span>
                        <span
                            class="badge px-2 py-1"
                            :style="voucher.status === 'posted'
                                ? { border: '1px solid #10b981', color: '#10b981', backgroundColor: '#ecfdf5' }
                                : { border: '1px solid #f59e0b', color: '#d97706', backgroundColor: '#fffbeb' }"
                        >
                            {{ voucher.status }}
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0" style="font-size: 13px;">
                            <thead class="bg-white">
                                <tr>
                                    <th>#</th>
                                    <th>Account</th>
                                    <th>Description</th>
                                    <th>Applied Taxes</th>
                                    <th class="text-right">Base ({{ voucher.currency_code || 'ETB' }})</th>
                                    <th class="text-right">Net ({{ voucher.currency_code || 'ETB' }})</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="line in voucher.lines || []" :key="line.id">
                                    <td>{{ line.line_number }}</td>
                                    <td>
                                        <span class="text-muted text-monospace mr-1">{{ line.account ? line.account.code : '' }}</span>
                                        {{ line.account ? line.account.name : '-' }}
                                    </td>
                                    <td>{{ line.description || '-' }}</td>
                                    <td>
                                        <div v-for="lt in line.taxes || []" :key="lt.id" style="font-size: 11px;">
                                            {{ lt.tax_name }}:
                                            <span class="text-monospace">
                                                {{ lt.direction === 'deduct' ? '-' : '' }}{{ formatMoney(lt.tax_amount) }}
                                            </span>
                                        </div>
                                        <span v-if="!line.taxes || line.taxes.length === 0" class="text-muted">-</span>
                                    </td>
                                    <td class="text-right text-monospace">
                                        {{ formatMoney(line.amount !== undefined ? line.amount : line.debit_currency) }}
                                    </td>
                                    <td class="text-right text-monospace font-weight-bold">
                                        {{ formatMoney(line.net_amount !== undefined ? line.net_amount : line.credit_currency) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <voucher-show-tax-summary
                    :currency-code="voucher.currency_code || 'ETB'"
                    :exchange-rate="voucher.exchange_rate || '1'"
                    :subtotal-amount="voucher.subtotal_amount || voucher.total_debit_currency || '0.00'"
                    :vat-amount="voucher.vat_amount || '0.00'"
                    :excise-amount="voucher.excise_amount || '0.00'"
                    :wht-amount="voucher.wht_amount || '0.00'"
                    :total-amount="voucher.total_amount || voucher.total_debit_currency || '0.00'"
                    :total-etb="voucher.total_etb || voucher.total_debit_etb || '0.00'"
                    :tax-breakdown="taxBreakdown"
                    :mode-label="meta.modeLabel || 'Total'"
                />

                <div v-if="voucher.journal_entry" class="card shadow-sm border mt-3">
                    <div class="card-body">
                        <div class="small text-muted">Generated Journal Entry</div>
                        <div class="font-weight-bold text-monospace mt-1">
                            {{ voucher.journal_entry.entry_number }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import VoucherShowTaxSummary from '../../../../components/accounting/VoucherShowTaxSummary.vue';
import accountingService, { VOUCHER_RESOURCE_MAP } from '../../../../services/accountingService';
import { formatDecimalMoney } from '../../../../utils/decimalMoney';

export default {
    name: 'VoucherShow',
    components: {
        VoucherShowTaxSummary: VoucherShowTaxSummary,
    },
    props: {
        voucherType: {
            type: String,
            required: true,
        },
        id: {
            type: [String, Number],
            required: true,
        },
    },
    data: function () {
        return {
            voucher: null,
            taxBreakdown: null,
            loading: false,
            posting: false,
        };
    },
    computed: {
        meta: function () {
            return VOUCHER_RESOURCE_MAP[this.voucherType] || VOUCHER_RESOURCE_MAP.payment_voucher;
        },
    },
    created: function () {
        this.fetchVoucher();
    },
    methods: {
        formatMoney: function (v) {
            return formatDecimalMoney(v);
        },
        fetchVoucher: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getVoucher(self.meta.endpoint, self.id)
                .then(function (res) {
                    var d = res.data || {};
                    self.voucher = d.voucher || d.invoice || d.data || null;
                    self.taxBreakdown = d.taxBreakdown || null;
                })
                .finally(function () {
                    self.loading = false;
                });
        },
        postVoucher: function () {
            var self = this;
            if (!window.confirm('Post this voucher to the General Ledger?')) return;
            self.posting = true;
            accountingService
                .postVoucher(self.meta.endpoint, self.id)
                .then(function () {
                    self.fetchVoucher();
                })
                .finally(function () {
                    self.posting = false;
                });
        },
    },
};
</script>
