<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Journal Entries
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Journal Entries
                </span>
            </div>
        </div>

        <div class="card shadow-sm border">
            <div class="card-body">
                <div class="row align-items-end mb-3">
                    <div class="col-md-3 mb-2">
                        <label class="small text-muted mb-1">Search</label>
                        <input
                            v-model="filters.search"
                            type="text"
                            placeholder="Entry no, ref or description..."
                            class="form-control form-control-sm"
                            style="height: 36px;"
                            @keyup.enter="fetchEntries(1)"
                        />
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="small text-muted mb-1">Status</label>
                        <select v-model="filters.status" class="form-control form-control-sm" style="height: 36px;">
                            <option value="all">All Statuses</option>
                            <option value="posted">Posted</option>
                            <option value="draft">Draft</option>
                        </select>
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
                        <label class="small text-muted mb-1">From Date</label>
                        <input v-model="filters.start_date" type="date" class="form-control form-control-sm" style="height: 36px;" />
                    </div>
                    <div class="col-md-2 mb-2 d-flex" style="gap: 6px;">
                        <button
                            type="button"
                            class="btn btn-sm text-white flex-fill"
                            style="background-color: #f08109; border-color: #f08109; height: 36px;"
                            @click="fetchEntries(1)"
                        >
                            Filter
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger"
                            style="height: 36px;"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead class="bg-white">
                            <tr>
                                <th>Entry #</th>
                                <th>Date</th>
                                <th>Reference</th>
                                <th>Taxes</th>
                                <th class="text-right">Debit (ETB)</th>
                                <th class="text-right">Credit (ETB)</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="8" class="text-center text-muted py-4">Loading entries...</td>
                            </tr>
                            <tr v-else-if="entries.length === 0">
                                <td colspan="8" class="text-center text-muted py-4">No journal entries found.</td>
                            </tr>
                            <tr v-for="entry in entries" :key="entry.id">
                                <td class="font-weight-bold text-monospace" style="color: #f08109;">
                                    {{ entry.entry_number }}
                                </td>
                                <td>{{ formatDate(entry.entry_date) }}</td>
                                <td>{{ entry.reference_number || entry.reference || '-' }}</td>
                                <td>
                                    <span
                                        v-for="t in entry.applied_taxes || []"
                                        :key="t.id"
                                        class="badge badge-light border mr-1"
                                        style="font-size: 11px;"
                                    >
                                        {{ t.name }}
                                    </span>
                                    <span v-if="!entry.applied_taxes || entry.applied_taxes.length === 0" class="text-muted">-</span>
                                </td>
                                <td class="text-right text-monospace">{{ formatAmt(entry.total_debit) }}</td>
                                <td class="text-right text-monospace">{{ formatAmt(entry.total_credit) }}</td>
                                <td>
                                    <span
                                        class="badge px-2 py-1"
                                        :style="entry.status === 'posted'
                                            ? { border: '1px solid #10b981', color: '#10b981', backgroundColor: '#ecfdf5' }
                                            : { border: '1px solid #f59e0b', color: '#d97706', backgroundColor: '#fffbeb' }"
                                    >
                                        {{ entry.status }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <router-link
                                        :to="'/app/accounting/journal_entries/' + entry.id"
                                        class="btn btn-sm btn-outline-info mr-1"
                                    >
                                        View
                                    </router-link>
                                    <router-link
                                        v-if="entry.status === 'draft'"
                                        :to="'/app/accounting/journal_entries/' + entry.id + '/edit'"
                                        class="btn btn-sm btn-outline-success"
                                    >
                                        Edit
                                    </router-link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="pagination.last_page > 1" class="d-flex justify-content-between align-items-center mt-3">
                    <small class="text-muted">Page {{ pagination.current_page }} of {{ pagination.last_page }}</small>
                    <div class="btn-group btn-group-sm">
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            :disabled="pagination.current_page <= 1"
                            @click="fetchEntries(pagination.current_page - 1)"
                        >
                            Prev
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            :disabled="pagination.current_page >= pagination.last_page"
                            @click="fetchEntries(pagination.current_page + 1)"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import accountingService from '../../../services/accountingService';
import { formatAmount, formatDisplayDate } from '../../../utils/accountingFormat';

export default {
    name: 'JournalEntries',
    metaInfo: { title: 'Journal Entries' },
    data: function () {
        return {
            entries: [],
            taxes: [],
            loading: false,
            pagination: { current_page: 1, last_page: 1 },
            filters: {
                search: '',
                status: 'all',
                tax_id: null,
                start_date: '',
                end_date: '',
            },
        };
    },
    computed: {
        taxOptions: function () {
            return this.taxes.map(function (t) {
                return { value: t.id, label: t.name + ' (' + t.code + ')' };
            });
        },
    },
    created: function () {
        this.fetchEntries(1);
    },
    methods: {
        formatAmt: function (v) {
            return formatAmount(v);
        },
        formatDate: function (d) {
            return formatDisplayDate(d);
        },
        resetFilters: function () {
            this.filters = { search: '', status: 'all', tax_id: null, start_date: '', end_date: '' };
            this.fetchEntries(1);
        },
        fetchEntries: function (page) {
            var self = this;
            self.loading = true;
            accountingService
                .getJournalEntries({
                    page: page || 1,
                    search: self.filters.search || undefined,
                    status: self.filters.status !== 'all' ? self.filters.status : undefined,
                    tax_id: self.filters.tax_id || undefined,
                    start_date: self.filters.start_date || undefined,
                    end_date: self.filters.end_date || undefined,
                })
                .then(function (res) {
                    var d = res.data || {};
                    var pag = d.entries || d;
                    self.entries = Array.isArray(pag) ? pag : (pag.data || []);
                    self.pagination = {
                        current_page: pag.current_page || 1,
                        last_page: pag.last_page || 1,
                    };
                    if (d.taxes) self.taxes = d.taxes;
                })
                .finally(function () {
                    self.loading = false;
                });
        },
    },
};
</script>
