<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Income Statement
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Income Statement
                </span>
            </div>
        </div>

        <div class="d-flex justify-content-center mb-4">
            <form
                class="card shadow-sm border p-2 d-flex flex-row align-items-center flex-wrap"
                style="gap: 10px; max-width: 680px; width: 100%;"
                @submit.prevent="fetchReport"
            >
                <div class="d-flex align-items-center flex-fill">
                    <label class="mb-0 mr-2 small text-muted">From</label>
                    <input v-model="startDate" type="date" required class="form-control form-control-sm" />
                </div>
                <div class="d-flex align-items-center flex-fill">
                    <label class="mb-0 mr-2 small text-muted">To</label>
                    <input v-model="endDate" type="date" :min="startDate" required class="form-control form-control-sm" />
                </div>
                <button
                    type="submit"
                    class="btn btn-sm text-white"
                    style="background-color: #f08109; border-color: #f08109;"
                    :disabled="loading"
                >
                    {{ loading ? 'Loading...' : 'Apply' }}
                </button>
            </form>
        </div>

        <div class="row mb-3">
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="text-muted text-uppercase small font-weight-bold">Total Revenue</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 22px; color: #10b981;">
                            {{ formatAmt(report.total_revenue) }} <small class="text-muted">ETB</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="text-muted text-uppercase small font-weight-bold">Total Expenses</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 22px; color: #3b82f6;">
                            {{ formatAmt(report.total_expenses) }} <small class="text-muted">ETB</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="text-muted text-uppercase small font-weight-bold">
                            {{ report.is_profitable ? 'Net Profit' : 'Net Loss' }}
                        </div>
                        <div
                            class="mt-1 font-weight-bold text-monospace"
                            :style="{ fontSize: '22px', color: report.is_profitable ? '#10b981' : '#ef4444' }"
                        >
                            {{ formatAmt(report.net_income) }} <small class="text-muted">ETB</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card shadow-sm border h-100">
                    <div class="card-header bg-white font-weight-bold">Revenue</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Account</th>
                                    <th class="text-right">Amount (ETB)</th>
                                </tr>
                            </thead>
                            <account-report-rows
                                v-for="node in report.revenue"
                                :key="node.id"
                                :node="node"
                            />
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td>Total Revenue</td>
                                    <td class="text-right text-monospace">{{ formatAmt(report.total_revenue) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <div class="card shadow-sm border h-100">
                    <div class="card-header bg-white font-weight-bold">Expenses</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Account</th>
                                    <th class="text-right">Amount (ETB)</th>
                                </tr>
                            </thead>
                            <account-report-rows
                                v-for="node in report.expenses"
                                :key="node.id"
                                :node="node"
                            />
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td>Total Expenses</td>
                                    <td class="text-right text-monospace">{{ formatAmt(report.total_expenses) }}</td>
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
    name: 'IncomeStatement',
    metaInfo: { title: 'Income Statement' },
    components: {
        AccountReportRows: AccountReportRows,
    },
    data: function () {
        var now = new Date();
        return {
            startDate: now.getFullYear() + '-01-01',
            endDate: now.toISOString().slice(0, 10),
            loading: false,
            report: {
                revenue: [],
                expenses: [],
                total_revenue: '0.00',
                total_expenses: '0.00',
                net_income: '0.00',
                is_profitable: true,
            },
        };
    },
    created: function () {
        this.fetchReport();
    },
    methods: {
        formatAmt: function (val) {
            return formatAmount(val);
        },
        fetchReport: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getIncomeStatement({ start_date: self.startDate, end_date: self.endDate })
                .then(function (res) {
                    var data = res.data || {};
                    if (data.report) {
                        self.report = data.report;
                    }
                })
                .finally(function () {
                    self.loading = false;
                });
        },
    },
};
</script>
