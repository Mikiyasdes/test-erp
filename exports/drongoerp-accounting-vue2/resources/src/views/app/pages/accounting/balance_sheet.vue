<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Balance Sheet
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Balance Sheet (ETB)
                </span>
            </div>
        </div>

        <div class="d-flex justify-content-center mb-4">
            <form
                class="card shadow-sm border p-2 d-flex flex-row align-items-center flex-wrap"
                style="gap: 10px; max-width: 460px; width: 100%;"
                @submit.prevent="fetchReport"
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
            <div class="col-md-3 col-sm-6 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Total Assets</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 20px; color: #10b981;">
                            {{ formatAmt(report.total_assets) }} <small class="text-muted">ETB</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Total Liabilities</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 20px; color: #3b82f6;">
                            {{ formatAmt(report.total_liabilities) }} <small class="text-muted">ETB</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Total Equity (incl. Earnings)</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 20px; color: #3b82f6;">
                            {{ formatAmt(report.total_liabilities_and_equity) }} <small class="text-muted">ETB</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Equation Status</div>
                        <div
                            class="mt-1 font-weight-bold"
                            :style="{ fontSize: '20px', color: report.is_balanced ? '#10b981' : '#ef4444' }"
                        >
                            {{ report.is_balanced ? 'Balanced' : 'Diff: ' + formatAmt(report.difference) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card shadow-sm border h-100">
                    <div class="card-header bg-white font-weight-bold">Assets</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Account</th>
                                    <th class="text-right">Balance (ETB)</th>
                                </tr>
                            </thead>
                            <account-report-rows
                                v-for="node in report.assets"
                                :key="node.id"
                                :node="node"
                            />
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td>Total Assets</td>
                                    <td class="text-right text-monospace">{{ formatAmt(report.total_assets) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <div class="card shadow-sm border h-100">
                    <div class="card-header bg-white font-weight-bold">Liabilities &amp; Equity</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Account</th>
                                    <th class="text-right">Balance (ETB)</th>
                                </tr>
                            </thead>
                            <account-report-rows
                                v-for="node in report.liabilities"
                                :key="'l-' + node.id"
                                :node="node"
                            />
                            <account-report-rows
                                v-for="node in report.equity"
                                :key="'e-' + node.id"
                                :node="node"
                            />
                            <tbody>
                                <tr class="table-light font-weight-bold">
                                    <td>Current Year Earnings (Unclosed Revenue - Expenses)</td>
                                    <td class="text-right text-monospace">{{ formatAmt(report.current_earnings) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td>Total Liabilities &amp; Equity</td>
                                    <td class="text-right text-monospace">{{ formatAmt(report.total_liabilities_and_equity) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import AccountReportRows from '../../../components/accounting/AccountReportRows.vue';
import accountingService from '../../../services/accountingService';
import { formatAmount } from '../../../utils/accountingFormat';

export default {
    name: 'BalanceSheet',
    metaInfo: { title: 'Balance Sheet' },
    components: {
        AccountReportRows: AccountReportRows,
    },
    data: function () {
        return {
            asOfDate: new Date().toISOString().slice(0, 10),
            loading: false,
            report: {
                assets: [],
                liabilities: [],
                equity: [],
                total_assets: '0.00',
                total_liabilities: '0.00',
                total_equity: '0.00',
                current_earnings: '0.00',
                total_liabilities_and_equity: '0.00',
                difference: '0.00',
                is_balanced: true,
            },
        };
    },
    created: function () {
        this.fetchReport();
    },
    methods: {
        formatAmt: function (v) {
            return formatAmount(v);
        },
        fetchReport: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getBalanceSheet({ as_of_date: self.asOfDate })
                .then(function (res) {
                    var d = res.data || {};
                    if (d.report) {
                        self.report = d.report;
                    }
                })
                .finally(function () {
                    self.loading = false;
                });
        },
    },
};
</script>
