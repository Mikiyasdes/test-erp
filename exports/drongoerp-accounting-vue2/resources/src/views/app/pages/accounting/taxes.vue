<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Tax Configuration
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Tax Configuration
                </span>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <button
                    type="button"
                    class="btn btn-sm btn-outline-info"
                    :disabled="settingDefaults"
                    @click="setupDefaults"
                >
                    {{ settingDefaults ? 'Configuring...' : 'Setup Default Tax Accounts' }}
                </button>
                <button
                    type="button"
                    class="btn btn-sm text-white"
                    style="background-color: #f08109; border-color: #f08109;"
                    @click="openCreateModal"
                >
                    + Create Tax
                </button>
            </div>
        </div>

        <div class="card shadow-sm border">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 8px;">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search tax code, name or category..."
                        class="form-control form-control-sm"
                        style="max-width: 280px; height: 32px;"
                    />
                    <span class="text-muted small">{{ filteredTaxes.length }} tax rule(s)</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead class="bg-white">
                            <tr>
                                <th>Code</th>
                                <th style="min-width: 170px;">Name</th>
                                <th style="min-width: 120px;">Category</th>
                                <th style="min-width: 140px;">Calculation</th>
                                <th style="min-width: 90px;">Rate (%)</th>
                                <th style="min-width: 220px;">Input / Purchase Account</th>
                                <th style="min-width: 220px;">Output / Sale Account</th>
                                <th class="text-center">Active</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="9" class="text-center text-muted py-4">Loading...</td>
                            </tr>
                            <tr v-else-if="filteredTaxes.length === 0">
                                <td colspan="9" class="text-center text-muted py-4">No taxes configured.</td>
                            </tr>
                            <tr v-for="tax in filteredTaxes" :key="tax.id">
                                <td class="font-weight-bold text-monospace">{{ tax.code }}</td>
                                <td>
                                    <input v-model="drafts[tax.id].name" type="text" class="form-control form-control-sm" />
                                </td>
                                <td>
                                    <select v-model="drafts[tax.id].tax_category" class="form-control form-control-sm">
                                        <option value="vat">VAT</option>
                                        <option value="wht">WHT</option>
                                        <option value="excise">Excise</option>
                                    </select>
                                </td>
                                <td>
                                    <select v-model="drafts[tax.id].calculation_type" class="form-control form-control-sm">
                                        <option value="percentage">Percentage (%)</option>
                                        <option value="manual_amount">Manual Amount</option>
                                    </select>
                                </td>
                                <td>
                                    <input
                                        v-if="drafts[tax.id].calculation_type === 'percentage'"
                                        v-model="drafts[tax.id].rate"
                                        type="number"
                                        step="0.0001"
                                        min="0"
                                        max="100"
                                        class="form-control form-control-sm text-right"
                                    />
                                    <span v-else class="text-muted small">Manual</span>
                                </td>
                                <td>
                                    <v-select
                                        v-model="drafts[tax.id].input_account_id"
                                        :options="accountOptions"
                                        :reduce="function (opt) { return opt.value; }"
                                        label="label"
                                        placeholder="Select account"
                                    />
                                </td>
                                <td>
                                    <v-select
                                        v-model="drafts[tax.id].output_account_id"
                                        :options="accountOptions"
                                        :reduce="function (opt) { return opt.value; }"
                                        label="label"
                                        placeholder="Select account"
                                    />
                                </td>
                                <td class="text-center">
                                    <input v-model="drafts[tax.id].is_active" type="checkbox" />
                                </td>
                                <td class="text-right">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-success"
                                        :disabled="savingId === tax.id"
                                        @click="saveTax(tax.id)"
                                    >
                                        {{ savingId === tax.id ? 'Saving...' : 'Save' }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <b-modal v-model="createModalOpen" title="Create Tax Definition" size="lg" hide-footer>
            <form @submit.prevent="submitCreate">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Name *</label>
                        <input v-model="createForm.name" type="text" required class="form-control" placeholder="e.g. WHT (2%)" />
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Code *</label>
                        <input v-model="createForm.code" type="text" required class="form-control" placeholder="e.g. wht_2" />
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Category *</label>
                        <select v-model="createForm.tax_category" class="form-control">
                            <option value="vat">VAT (Add)</option>
                            <option value="wht">WHT (Deduct)</option>
                            <option value="excise">Excise (Add)</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Calculation Type *</label>
                        <select v-model="createForm.calculation_type" class="form-control">
                            <option value="percentage">Percentage (%)</option>
                            <option value="manual_amount">Manual Amount</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Rate (%)</label>
                        <input
                            v-model="createForm.rate"
                            :disabled="createForm.calculation_type === 'manual_amount'"
                            type="number"
                            step="0.0001"
                            min="0"
                            max="100"
                            class="form-control"
                        />
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Input / Purchase Account</label>
                        <v-select
                            v-model="createForm.input_account_id"
                            :options="accountOptions"
                            :reduce="function (opt) { return opt.value; }"
                            label="label"
                            placeholder="Select account"
                        />
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Output / Sale Account</label>
                        <v-select
                            v-model="createForm.output_account_id"
                            :options="accountOptions"
                            :reduce="function (opt) { return opt.value; }"
                            label="label"
                            placeholder="Select account"
                        />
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
                        :disabled="creating"
                    >
                        {{ creating ? 'Creating...' : 'Create Tax' }}
                    </button>
                </div>
            </form>
        </b-modal>
    </div>
</template>

<script>
import accountingService from '../../../services/accountingService';

export default {
    name: 'TaxConfiguration',
    metaInfo: { title: 'Tax Configuration' },
    data: function () {
        return {
            taxes: [],
            accounts: [],
            drafts: {},
            search: '',
            loading: false,
            savingId: null,
            settingDefaults: false,
            creating: false,
            createModalOpen: false,
            createForm: {
                name: '',
                code: '',
                tax_category: 'vat',
                calculation_type: 'percentage',
                rate: '15',
                input_account_id: null,
                output_account_id: null,
                is_active: true,
            },
        };
    },
    computed: {
        accountOptions: function () {
            return this.accounts.map(function (a) {
                return { value: a.id, label: a.code + ' - ' + a.name + ' (' + a.type + ')' };
            });
        },
        filteredTaxes: function () {
            var q = this.search.trim().toLowerCase();
            if (!q) return this.taxes;
            return this.taxes.filter(function (t) {
                return [t.code, t.name, t.tax_category].some(function (v) {
                    return String(v || '').toLowerCase().indexOf(q) !== -1;
                });
            });
        },
    },
    created: function () {
        this.fetchTaxes();
    },
    methods: {
        buildDrafts: function () {
            var next = {};
            for (var i = 0; i < this.taxes.length; i++) {
                var t = this.taxes[i];
                next[t.id] = {
                    name: t.name,
                    tax_category: t.tax_category,
                    calculation_type: t.calculation_type,
                    rate: t.rate !== null && t.rate !== undefined ? String(t.rate).replace(/\.?0+$/, '') : '0',
                    input_account_id: t.input_account_id || null,
                    output_account_id: t.output_account_id || null,
                    is_active: Boolean(t.is_active),
                };
            }
            this.drafts = next;
        },
        fetchTaxes: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getTaxes()
                .then(function (res) {
                    var data = res.data || {};
                    self.taxes = data.taxes || [];
                    self.accounts = data.accounts || [];
                    self.buildDrafts();
                })
                .finally(function () {
                    self.loading = false;
                });
        },
        saveTax: function (taxId) {
            var self = this;
            self.savingId = taxId;
            accountingService
                .updateTax(taxId, self.drafts[taxId])
                .then(function () {
                    self.fetchTaxes();
                    if (self.$swal) self.$swal('Saved', 'Tax configuration updated.', 'success');
                })
                .finally(function () {
                    self.savingId = null;
                });
        },
        setupDefaults: function () {
            var self = this;
            self.settingDefaults = true;
            accountingService
                .setupDefaultTaxes()
                .then(function () {
                    self.fetchTaxes();
                    if (self.$swal) self.$swal('Configured', 'Default tax accounts created & mapped.', 'success');
                })
                .finally(function () {
                    self.settingDefaults = false;
                });
        },
        openCreateModal: function () {
            this.createForm = {
                name: '',
                code: '',
                tax_category: 'vat',
                calculation_type: 'percentage',
                rate: '15',
                input_account_id: null,
                output_account_id: null,
                is_active: true,
            };
            this.createModalOpen = true;
        },
        submitCreate: function () {
            var self = this;
            self.creating = true;
            accountingService
                .createTax(self.createForm)
                .then(function () {
                    self.createModalOpen = false;
                    self.fetchTaxes();
                })
                .finally(function () {
                    self.creating = false;
                });
        },
    },
};
</script>
