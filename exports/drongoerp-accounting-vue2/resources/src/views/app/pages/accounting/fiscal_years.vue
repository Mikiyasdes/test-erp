<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Fiscal Years
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Fiscal Years
                </span>
            </div>
            <button
                type="button"
                class="btn btn-sm text-white"
                style="background-color: #f08109; border-color: #f08109;"
                @click="openCreateModal"
            >
                + New Fiscal Year
            </button>
        </div>

        <div class="row mb-3">
            <div class="col-md-3 col-sm-6 mb-2" v-for="kpi in kpiItems" :key="kpi.label">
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
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 8px;">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search by name, code or status..."
                        class="form-control form-control-sm"
                        style="max-width: 280px; height: 32px; border-color: #dcdfe6;"
                    />
                    <span class="text-muted small">{{ filteredYears.length }} record(s)</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead class="bg-white">
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th class="text-center">Periods</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="7" class="text-center text-muted py-4">Loading...</td>
                            </tr>
                            <tr v-else-if="filteredYears.length === 0">
                                <td colspan="7" class="text-center text-muted py-4">No fiscal years found.</td>
                            </tr>
                            <tr v-for="year in filteredYears" :key="year.id">
                                <td class="font-weight-bold text-monospace">{{ year.code }}</td>
                                <td>{{ year.name }}</td>
                                <td>{{ formatShort(year.start_date) }}</td>
                                <td>{{ formatShort(year.end_date) }}</td>
                                <td class="text-center">{{ year.accounting_periods_count || 0 }}</td>
                                <td>
                                    <span
                                        class="badge px-2 py-1"
                                        :style="badgeStyle(year.status)"
                                    >
                                        {{ year.status }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <button
                                        v-if="year.status === 'draft'"
                                        type="button"
                                        class="btn btn-sm btn-outline-success mr-1"
                                        :disabled="busyId === year.id"
                                        @click="openYear(year)"
                                    >
                                        Open
                                    </button>
                                    <button
                                        v-if="year.status === 'open'"
                                        type="button"
                                        class="btn btn-sm btn-outline-danger mr-1"
                                        :disabled="busyId === year.id"
                                        @click="closeYear(year)"
                                    >
                                        Close
                                    </button>
                                    <router-link
                                        :to="{ path: '/app/accounting/accounting_periods', query: { fiscal_year_id: year.id } }"
                                        class="btn btn-sm btn-outline-info"
                                    >
                                        Periods
                                    </router-link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <b-modal v-model="createModalOpen" title="Create Fiscal Year" hide-footer>
            <form @submit.prevent="submitCreate">
                <div class="form-group">
                    <label class="small font-weight-bold">Name *</label>
                    <input v-model="form.name" type="text" required class="form-control" placeholder="e.g. Fiscal Year 2026" />
                    <small v-if="errors.name" class="text-danger">{{ errors.name[0] }}</small>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Code *</label>
                    <input v-model="form.code" type="text" required class="form-control" placeholder="e.g. FY-2026" />
                    <small v-if="errors.code" class="text-danger">{{ errors.code[0] }}</small>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Start Date *</label>
                        <input v-model="form.start_date" type="date" required class="form-control" />
                        <small v-if="errors.start_date" class="text-danger">{{ errors.start_date[0] }}</small>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">End Date *</label>
                        <input v-model="form.end_date" type="date" required class="form-control" />
                        <small v-if="errors.end_date" class="text-danger">{{ errors.end_date[0] }}</small>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3" style="gap: 8px;">
                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="createModalOpen = false">
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="btn btn-sm text-white"
                        style="background-color: #f08109; border-color: #f08109;"
                        :disabled="submitting"
                    >
                        {{ submitting ? 'Creating...' : 'Create Fiscal Year' }}
                    </button>
                </div>
            </form>
        </b-modal>
    </div>
</template>

<script>
import accountingService from '../../../services/accountingService';
import { formatShortDate } from '../../../utils/accountingFormat';

export default {
    name: 'FiscalYears',
    metaInfo: { title: 'Fiscal Years' },
    data: function () {
        return {
            fiscalYears: [],
            loading: false,
            submitting: false,
            busyId: null,
            search: '',
            createModalOpen: false,
            errors: {},
            form: {
                name: '',
                code: '',
                start_date: '',
                end_date: '',
            },
        };
    },
    computed: {
        filteredYears: function () {
            var q = this.search.trim().toLowerCase();
            if (!q) return this.fiscalYears;
            return this.fiscalYears.filter(function (y) {
                return [y.name, y.code, y.status].some(function (v) {
                    return String(v || '').toLowerCase().indexOf(q) !== -1;
                });
            });
        },
        kpiItems: function () {
            var years = this.fiscalYears;
            return [
                { label: 'Total Fiscal Years', value: years.length, color: '#f08109' },
                {
                    label: 'Open Fiscal Years',
                    value: years.filter(function (y) { return y.status === 'open'; }).length,
                    color: '#10b981',
                },
                {
                    label: 'Draft Fiscal Years',
                    value: years.filter(function (y) { return y.status === 'draft'; }).length,
                    color: '#3b82f6',
                },
                {
                    label: 'Closed Fiscal Years',
                    value: years.filter(function (y) { return y.status === 'closed'; }).length,
                    color: '#606266',
                },
            ];
        },
    },
    created: function () {
        this.fetchFiscalYears();
    },
    methods: {
        formatShort: function (d) {
            return formatShortDate(d);
        },
        badgeStyle: function (status) {
            if (status === 'open') {
                return { border: '1px solid #10b981', color: '#10b981', backgroundColor: '#ecfdf5' };
            }
            if (status === 'draft') {
                return { border: '1px solid #f59e0b', color: '#d97706', backgroundColor: '#fffbeb' };
            }
            return { border: '1px solid #d1d5db', color: '#606266', backgroundColor: '#f3f4f6' };
        },
        fetchFiscalYears: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getFiscalYears()
                .then(function (res) {
                    var data = res.data || {};
                    self.fiscalYears = data.fiscalYears || data.data || [];
                })
                .finally(function () {
                    self.loading = false;
                });
        },
        openCreateModal: function () {
            this.errors = {};
            this.form = { name: '', code: '', start_date: '', end_date: '' };
            this.createModalOpen = true;
        },
        submitCreate: function () {
            var self = this;
            self.submitting = true;
            self.errors = {};
            accountingService
                .createFiscalYear(self.form)
                .then(function () {
                    self.createModalOpen = false;
                    self.fetchFiscalYears();
                    if (self.$swal) {
                        self.$swal('Success', 'Fiscal year created.', 'success');
                    }
                })
                .catch(function (err) {
                    var resp = err && err.response ? err.response : null;
                    self.errors = (resp && resp.data && resp.data.errors) ? resp.data.errors : {};
                })
                .finally(function () {
                    self.submitting = false;
                });
        },
        openYear: function (year) {
            var self = this;
            if (!window.confirm('Open fiscal year ' + year.name + '?')) return;
            self.busyId = year.id;
            accountingService
                .openFiscalYear(year.id)
                .then(function () {
                    self.fetchFiscalYears();
                })
                .finally(function () {
                    self.busyId = null;
                });
        },
        closeYear: function (year) {
            var self = this;
            if (!window.confirm('Close fiscal year ' + year.name + '? All child periods must be closed first.')) return;
            self.busyId = year.id;
            accountingService
                .closeFiscalYear(year.id)
                .then(function () {
                    self.fetchFiscalYears();
                })
                .finally(function () {
                    self.busyId = null;
                });
        },
    },
};
</script>
