<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Chart of Accounts
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Chart of Accounts
                </span>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="toggleExpandAll">
                    {{ allGroupsExpanded ? 'Collapse All' : 'Expand All' }}
                </button>
                <button type="button" class="btn btn-sm btn-outline-info" @click="importModalOpen = true">
                    Import CSV
                </button>
                <button
                    type="button"
                    class="btn btn-sm text-white"
                    style="background-color: #f08109; border-color: #f08109;"
                    @click="openCreateModal(null)"
                >
                    + Create Account
                </button>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Total Accounts</div>
                        <div class="mt-1 font-weight-bold" style="font-size: 22px; color: #f08109;">{{ allFlat.length }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Group Accounts</div>
                        <div class="mt-1 font-weight-bold" style="font-size: 22px; color: #3b82f6;">{{ groupAccounts.length }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Active Ledgers</div>
                        <div class="mt-1 font-weight-bold" style="font-size: 22px; color: #10b981;">{{ activeLedgerCount }}</div>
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
                            placeholder="Search by code, name or type..."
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
                                <th>Name</th>
                                <th>Type</th>
                                <th>Classification</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody v-if="loading">
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Loading accounts...</td>
                            </tr>
                        </tbody>
                        <tbody v-else-if="filteredTree.length === 0">
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No accounts found.</td>
                            </tr>
                        </tbody>
                        <account-tree-row
                            v-for="acc in filteredTree"
                            v-else
                            :key="acc.id"
                            :account="acc"
                            :level="0"
                            :expanded-map="expandedMap"
                            @toggle-expand="toggleNode"
                            @create-child="openCreateModal"
                        />
                    </table>
                </div>
            </div>
        </div>

        <!-- Create Account Modal -->
        <b-modal v-model="createModalOpen" title="Create Account" size="lg" hide-footer>
            <form @submit.prevent="submitCreate">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Code *</label>
                        <input v-model="form.code" type="text" required class="form-control" placeholder="e.g. 1110" />
                    </div>
                    <div class="col-md-8 form-group">
                        <label class="small font-weight-bold">Name *</label>
                        <input v-model="form.name" type="text" required class="form-control" placeholder="e.g. Cash in Bank" />
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Account Type *</label>
                        <select v-model="form.type" required class="form-control">
                            <option value="asset">Asset</option>
                            <option value="liability">Liability</option>
                            <option value="equity">Equity</option>
                            <option value="revenue">Revenue</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Parent Group Account</label>
                        <v-select
                            v-model="form.parent_id"
                            :options="parentOptions"
                            :reduce="function (opt) { return opt.value; }"
                            label="label"
                            placeholder="None (Root Group)"
                        />
                    </div>
                    <div class="col-md-12 form-group">
                        <label class="small font-weight-bold">Description</label>
                        <textarea v-model="form.description" rows="2" class="form-control" />
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="d-flex align-items-center mb-0" style="gap: 6px;">
                            <input v-model="form.is_group" type="checkbox" />
                            <span class="small font-weight-bold">Group Account</span>
                        </label>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="d-flex align-items-center mb-0" style="gap: 6px;">
                            <input v-model="form.is_active" type="checkbox" />
                            <span class="small font-weight-bold">Active</span>
                        </label>
                    </div>
                    <div v-if="!form.is_group && form.type === 'asset'" class="col-md-4 form-group">
                        <label class="d-flex align-items-center mb-0" style="gap: 6px;">
                            <input v-model="form.is_cash_equivalent" type="checkbox" />
                            <span class="small font-weight-bold">Cash / Bank Equivalent</span>
                        </label>
                    </div>
                    <div v-if="!form.is_group && !form.is_cash_equivalent && ['asset','liability','equity'].indexOf(form.type) !== -1" class="col-md-6 form-group">
                        <label class="small font-weight-bold">Cash Flow Category (BS)</label>
                        <select v-model="form.cash_flow_category" class="form-control">
                            <option value="">None</option>
                            <option value="operating">Operating</option>
                            <option value="investing">Investing</option>
                            <option value="financing">Financing</option>
                        </select>
                    </div>
                    <div v-if="!form.is_group && ['revenue','expense'].indexOf(form.type) !== -1" class="col-md-6 form-group">
                        <label class="small font-weight-bold">Non-Cash Cash Flow Adjustment</label>
                        <select v-model="form.cash_flow_adjustment" class="form-control">
                            <option value="">None</option>
                            <option value="add_back">Add Back</option>
                            <option value="deduct">Deduct</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3" style="gap: 8px;">
                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="createModalOpen = false">Cancel</button>
                    <button
                        type="submit"
                        class="btn btn-sm text-white"
                        style="background-color: #f08109; border-color: #f08109;"
                        :disabled="submitting"
                    >
                        {{ submitting ? 'Saving...' : 'Create Account' }}
                    </button>
                </div>
            </form>
        </b-modal>

        <!-- Import CSV Modal -->
        <b-modal v-model="importModalOpen" title="Import Chart of Accounts (CSV)" hide-footer>
            <p class="small text-muted">
                Upload a 7-column or 10-column UTF-8 CSV (including <code>is_cash_equivalent</code>,
                <code>cash_flow_category</code>, <code>cash_flow_adjustment</code>).
            </p>
            <div class="mb-3">
                <a :href="importTemplateUrl" class="btn btn-sm btn-outline-info">
                    Download CSV Import Template
                </a>
            </div>
            <form @submit.prevent="submitImport">
                <div class="form-group">
                    <label class="small font-weight-bold">CSV File *</label>
                    <input type="file" accept=".csv,.txt" required class="form-control-file" @change="onFileSelected" />
                </div>
                <div class="d-flex justify-content-end mt-3" style="gap: 8px;">
                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="importModalOpen = false">Cancel</button>
                    <button
                        type="submit"
                        class="btn btn-sm text-white"
                        style="background-color: #f08109; border-color: #f08109;"
                        :disabled="importing || !importFile"
                    >
                        {{ importing ? 'Importing...' : 'Upload & Import' }}
                    </button>
                </div>
            </form>
        </b-modal>
    </div>
</template>

<script>
import AccountTreeRow from '../../../components/accounting/AccountTreeRow.vue';
import accountingService from '../../../services/accountingService';

function flattenNodes(nodes, depth) {
    if (depth === undefined) depth = 0;
    var out = [];
    for (var i = 0; i < (nodes || []).length; i++) {
        var n = nodes[i];
        out.push(Object.assign({}, n, { depth: depth }));
        if (n.children && n.children.length) {
            out = out.concat(flattenNodes(n.children, depth + 1));
        }
    }
    return out;
}

function filterNodes(nodes, q, typeFilter) {
    var out = [];
    for (var i = 0; i < (nodes || []).length; i++) {
        var n = nodes[i];
        var children = n.children && n.children.length ? filterNodes(n.children, q, typeFilter) : [];
        var matchesType = typeFilter === 'all' || n.type === typeFilter;
        var matchesQ =
            !q ||
            n.code.toLowerCase().indexOf(q) !== -1 ||
            n.name.toLowerCase().indexOf(q) !== -1 ||
            n.type.toLowerCase().indexOf(q) !== -1;

        if ((matchesType && matchesQ) || children.length > 0) {
            out.push(Object.assign({}, n, { children: children }));
        }
    }
    return out;
}

export default {
    name: 'ChartOfAccounts',
    metaInfo: { title: 'Chart of Accounts' },
    components: {
        AccountTreeRow: AccountTreeRow,
    },
    data: function () {
        return {
            accounts: [],
            expandedMap: {},
            search: '',
            selectedType: 'all',
            loading: false,
            submitting: false,
            importing: false,
            createModalOpen: false,
            importModalOpen: false,
            importFile: null,
            importTemplateUrl: accountingService.getAccountImportTemplateUrl(),
            form: {
                code: '',
                name: '',
                type: 'asset',
                parent_id: null,
                description: '',
                is_group: false,
                is_active: true,
                is_cash_equivalent: false,
                cash_flow_category: '',
                cash_flow_adjustment: '',
            },
        };
    },
    computed: {
        allFlat: function () {
            return flattenNodes(this.accounts, 0);
        },
        groupAccounts: function () {
            return this.allFlat.filter(function (a) { return a.is_group; });
        },
        activeLedgerCount: function () {
            return this.allFlat.filter(function (a) { return !a.is_group && a.is_active; }).length;
        },
        parentOptions: function () {
            return this.groupAccounts.map(function (a) {
                return { value: a.id, label: a.code + ' - ' + a.name + ' (' + a.type + ')' };
            });
        },
        filteredTree: function () {
            var q = this.search.trim().toLowerCase();
            if (!q && this.selectedType === 'all') return this.accounts;
            return filterNodes(this.accounts, q, this.selectedType);
        },
        allGroupsExpanded: function () {
            var map = this.expandedMap;
            return (
                this.groupAccounts.length > 0 &&
                this.groupAccounts.every(function (g) { return Boolean(map[g.id]); })
            );
        },
    },
    created: function () {
        this.fetchAccounts();
    },
    methods: {
        fetchAccounts: function () {
            var self = this;
            self.loading = true;
            accountingService
                .getAccounts()
                .then(function (res) {
                    var d = res.data || {};
                    self.accounts = d.accounts || d.data || [];
                    var map = {};
                    flattenNodes(self.accounts, 0).forEach(function (a) {
                        if (a.is_group) map[a.id] = true;
                    });
                    self.expandedMap = map;
                })
                .finally(function () {
                    self.loading = false;
                });
        },
        toggleNode: function (id) {
            this.$set(this.expandedMap, id, !this.expandedMap[id]);
        },
        toggleExpandAll: function () {
            var expand = !this.allGroupsExpanded;
            var map = {};
            if (expand) {
                this.groupAccounts.forEach(function (g) { map[g.id] = true; });
            }
            this.expandedMap = map;
        },
        openCreateModal: function (parentAccount) {
            this.form = {
                code: '',
                name: '',
                type: parentAccount ? parentAccount.type : 'asset',
                parent_id: parentAccount ? parentAccount.id : null,
                description: '',
                is_group: false,
                is_active: true,
                is_cash_equivalent: false,
                cash_flow_category: '',
                cash_flow_adjustment: '',
            };
            this.createModalOpen = true;
        },
        submitCreate: function () {
            var self = this;
            self.submitting = true;
            accountingService
                .createAccount(self.form)
                .then(function () {
                    self.createModalOpen = false;
                    self.fetchAccounts();
                })
                .finally(function () {
                    self.submitting = false;
                });
        },
        onFileSelected: function (e) {
            this.importFile = e.target && e.target.files ? e.target.files[0] : null;
        },
        submitImport: function () {
            var self = this;
            if (!self.importFile) return;
            var fd = new FormData();
            fd.append('file', self.importFile);
            self.importing = true;
            accountingService
                .importAccounts(fd)
                .then(function () {
                    self.importModalOpen = false;
                    self.importFile = null;
                    self.fetchAccounts();
                })
                .finally(function () {
                    self.importing = false;
                });
        },
    },
};
</script>
