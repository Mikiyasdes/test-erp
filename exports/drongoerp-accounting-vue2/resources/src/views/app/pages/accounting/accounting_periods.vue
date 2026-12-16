<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Accounting Periods
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Accounting Periods
                </span>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4 mb-2" v-for="kpi in kpiItems" :key="kpi.label">
                <div class="card shadow-sm border">
                    <div class="card-body py-3 px-3">
                        <div class="text-muted text-uppercase" style="font-size: 11px; font-weight: 600;">
                            {{ kpi.label }}
                        </div>
                        <div class="mt-1 font-weight-bold" :style="{ fontSize: '22px', color: kpi.color }">
                            {{ kpi.value }}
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
                            placeholder="Search period or status..."
                            class="form-control form-control-sm"
                            style="height: 36px; border-color: #dcdfe6;"
                        />
                    </div>
                    <div class="col-md-4">
                        <v-select
                            :value="selectedFiscalYearId"
                            :options="fiscalYearOptions"
                            :reduce="function (opt) { return opt.value; }"
                            label="label"
                            placeholder="All Fiscal Years"
                            @input="handleFiscalYearChange"
                        />
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead class="bg-white">
                            <tr>
                                <th>#</th>
                                <th>Period Name</th>
                                <th>Fiscal Year</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="7" class="text-center text-muted py-4">Loading...</td>
                            </tr>
                            <tr v-else-if="filteredPeriods.length === 0">
                                <td colspan="7" class="text-center text-muted py-4">No accounting periods found.</td>
                            </tr>
                            <tr v-for="period in filteredPeriods" :key="period.id">
                                <td class="text-muted">{{ period.period_number }}</td>
                                <td class="font-weight-bold">{{ period.name }}</td>
                                <td>{{ period.fiscal_year ? period.fiscal_year.code + ' - ' + period.fiscal_year.name : '-' }}</td>
                                <td>{{ formatShort(period.start_date) }}</td>
                                <td>{{ formatShort(period.end_date) }}</td>
                                <td>
                                    <span
                                        class="badge px-2 py-1"
                                        :style="period.status === 'open'
                                            ? { border: '1px solid #10b981', color: '#10b981', backgroundColor: '#ecfdf5' }
                                            : { border: '1px solid #d1d5db', color: '#606266', backgroundColor: '#f3f4f6' }"
                                    >
                                        {{ period.status }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <button
                                        v-if="period.status === 'open' && period.fiscal_year && period.fiscal_year.status === 'open'"
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        :disabled="busyId === period.id"
                                        @click="closePeriod(period)"
                                    >
                                        Close Period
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
import accountingService from '../../../services/accountingService';
import { formatShortDate } from '../../../utils/accountingFormat';

export default {
    name: 'AccountingPeriods',
    metaInfo: { title: 'Accounting Periods' },
    data: function () {
        return {
            periods: [],
            fiscalYears: [],
            selectedFiscalYearId: null,
            search: '',
            loading: false,
            busyId: null,
        };
    },
    computed: {
        fiscalYearOptions: function () {
            return this.fiscalYears.map(function (fy) {
                return { value: fy.id, label: fy.code + ' - ' + fy.name };
            });
        },
        filteredPeriods: function () {
            var q = this.search.trim().toLowerCase();
            if (!q) return this.periods;
            return this.periods.filter(function (p) {
                var fyName = p.fiscal_year ? p.fiscal_year.name + ' ' + p.fiscal_year.code : '';
                return [p.name, fyName, p.status].some(function (v) {
                    return String(v || '').toLowerCase().indexOf(q) !== -1;
                });
            });
        },
        kpiItems: function () {
            var list = this.periods;
            return [
                { label: 'Total Periods', value: list.length, color: '#f08109' },
                {
                    label: 'Open Periods',
                    value: list.filter(function (p) { return p.status === 'open'; }).length,
                    color: '#10b981',
                },
                {
                    label: 'Closed Periods',
                    value: list.filter(function (p) { return p.status === 'closed'; }).length,
                    color: '#606266',
                },
            ];
        },
    },
    created: function () {
        if (this.$route && this.$route.query && this.$route.query.fiscal_year_id) {
            this.selectedFiscalYearId = Number(this.$route.query.fiscal_year_id);
        }
        this.fetchPeriods();
    },
    methods: {
        formatShort: function (d) {
            return formatShortDate(d);
        },
        fetchPeriods: function () {
            var self = this;
            self.loading = true;
            var params = self.selectedFiscalYearId ? { fiscal_year_id: self.selectedFiscalYearId } : {};
            accountingService
                .getAccountingPeriods(params)
                .then(function (res) {
                    var data = res.data || {};
                    self.periods = data.periods || [];
                    self.fiscalYears = data.fiscalYears || [];
                })
                .finally(function () {
                    self.loading = false;
                });
        },
        handleFiscalYearChange: function (val) {
            this.selectedFiscalYearId = val || null;
            this.fetchPeriods();
        },
        closePeriod: function (period) {
            var self = this;
            if (!window.confirm('Close accounting period ' + period.name + '? Posting into this month will be blocked.')) {
                return;
            }
            self.busyId = period.id;
            accountingService
                .closeAccountingPeriod(period.id)
                .then(function () {
                    self.fetchPeriods();
                })
                .finally(function () {
                    self.busyId = null;
                });
        },
    },
};
</script>
