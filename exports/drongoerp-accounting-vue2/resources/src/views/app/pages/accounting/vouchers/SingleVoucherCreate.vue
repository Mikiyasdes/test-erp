<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    {{ meta.createTitle }}
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | {{ meta.title }} | Create
                </span>
            </div>
            <router-link
                :to="'/app/accounting/vouchers/' + voucherType"
                class="btn btn-sm btn-outline-secondary"
            >
                Back to List
            </router-link>
        </div>

        <form @submit.prevent="submit">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow-sm border mb-3">
                        <div class="card-header bg-white font-weight-bold">
                            Voucher Details &amp; Currency
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label class="small font-weight-bold">Date *</label>
                                    <input v-model="form.transaction_date" type="date" required class="form-control" />
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="small font-weight-bold">{{ meta.counterpartyLabel }} *</label>
                                    <input v-model="form.counterparty_name" type="text" required class="form-control" />
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="small font-weight-bold">Reference No.</label>
                                    <input v-model="form.reference_number" type="text" class="form-control" />
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label class="small font-weight-bold">{{ meta.settlementLabel }} *</label>
                                    <v-select
                                        v-model="form.settlement_account_id"
                                        :options="settlementOptions"
                                        :reduce="function (opt) { return opt.value; }"
                                        label="label"
                                        placeholder="Type to search cash/bank account"
                                    />
                                </div>
                                <div v-if="meta.paymentMethods.length > 0" class="col-md-3 form-group">
                                    <label class="small font-weight-bold">Method *</label>
                                    <select v-model="form.payment_method" class="form-control">
                                        <option v-for="m in meta.paymentMethods" :key="m.value" :value="m.value">
                                            {{ m.label }}
                                        </option>
                                    </select>
                                </div>
                                <div v-if="meta.supportsPaymentType" class="col-md-3 form-group">
                                    <label class="small font-weight-bold">Payment Type *</label>
                                    <select v-model="form.payment_type" class="form-control">
                                        <option value="direct_expense">Direct Expense</option>
                                        <option value="payable_settlement">Payable Settlement</option>
                                    </select>
                                </div>
                            </div>

                            <currency-exchange-fields
                                :currencies="currencies"
                                :currency-code="form.currency_code"
                                :exchange-rate="form.exchange_rate"
                                :currency-error="firstErr('currency_code')"
                                :exchange-rate-error="firstErr('exchange_rate')"
                                @update:currencyCode="form.currency_code = $event"
                                @update:exchangeRate="form.exchange_rate = $event"
                            />

                            <div class="form-group mt-2 mb-0">
                                <label class="small font-weight-bold">Narration</label>
                                <textarea v-model="form.narration" rows="2" class="form-control" placeholder="Optional description..." />
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm border mb-3">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <span class="font-weight-bold">Line Allocations &amp; Taxes</span>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-primary"
                                style="border-color: #f08109; color: #f08109;"
                                @click="addLine"
                            >
                                + Add Line
                            </button>
                        </div>
                        <div class="card-body p-2">
                            <div v-for="(line, idx) in form.lines" :key="idx" class="border rounded p-3 mb-2 bg-white">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="small text-muted">Line #{{ idx + 1 }}</strong>
                                    <button
                                        v-if="form.lines.length > 1"
                                        type="button"
                                        class="btn btn-sm btn-outline-danger py-0 px-2"
                                        @click="removeLine(idx)"
                                    >
                                        Remove
                                    </button>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Account *</label>
                                        <v-select
                                            v-model="line.account_id"
                                            :options="lineAccountOptions"
                                            :reduce="function (opt) { return opt.value; }"
                                            label="label"
                                            placeholder="Search ledger account..."
                                            @input="handleAccountChange(line)"
                                        />
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label class="small font-weight-bold">Amount ({{ form.currency_code }}) *</label>
                                        <input
                                            v-model="line.amount"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            required
                                            placeholder="0.00"
                                            class="form-control text-right text-monospace"
                                        />
                                    </div>
                                    <div v-if="meta.hasCashFlowActivity" class="col-md-3 form-group">
                                        <label class="small font-weight-bold">
                                            Cash Flow Activity <span v-if="meta.requireCashFlowActivity" class="text-danger">*</span>
                                        </label>
                                        <select
                                            v-model="line.cash_flow_activity"
                                            :required="meta.requireCashFlowActivity"
                                            class="form-control"
                                        >
                                            <option value="">Select activity</option>
                                            <option value="operating">Operating</option>
                                            <option value="investing">Investing</option>
                                            <option value="financing">Financing</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-5 form-group mb-md-0">
                                        <label class="small font-weight-bold">Description</label>
                                        <input v-model="line.description" type="text" class="form-control" placeholder="Line details..." />
                                    </div>
                                    <div class="col-md-7 form-group mb-0">
                                        <label class="small font-weight-bold">Taxes (Multi-Select)</label>
                                        <tax-multi-select
                                            v-model="line.taxes"
                                            :taxes="taxes"
                                            :currency-code="form.currency_code"
                                            :disabled-codes="isPayableLine(line) ? disabledPayableTaxCodes : []"
                                            :disabled-reason="isPayableLine(line) ? 'Input VAT and Excise are disabled on payable settlement lines (WHT allowed).' : ''"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div style="position: sticky; top: 90px;">
                        <voucher-calculation-summary
                            :totals="totals"
                            :mode-label="meta.modeLabel"
                        />

                        <button
                            type="submit"
                            class="btn btn-block text-white font-weight-bold mt-3"
                            style="background-color: #f08109; border-color: #f08109; height: 42px;"
                            :disabled="submitting"
                        >
                            {{ submitting ? 'Saving Draft...' : 'Save Draft Voucher' }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</template>

<script>
import CurrencyExchangeFields from '../../../../components/accounting/CurrencyExchangeFields.vue';
import TaxMultiSelect from '../../../../components/accounting/TaxMultiSelect.vue';
import VoucherCalculationSummary from '../../../../components/accounting/VoucherCalculationSummary.vue';
import accountingService, { VOUCHER_RESOURCE_MAP } from '../../../../services/accountingService';
import { aggregateVoucherTotals } from '../../../../utils/taxCalculator';

export default {
    name: 'SingleVoucherCreate',
    components: {
        CurrencyExchangeFields: CurrencyExchangeFields,
        TaxMultiSelect: TaxMultiSelect,
        VoucherCalculationSummary: VoucherCalculationSummary,
    },
    props: {
        voucherType: {
            type: String,
            required: true,
        },
    },
    data: function () {
        var meta = VOUCHER_RESOURCE_MAP[this.voucherType] || VOUCHER_RESOURCE_MAP.payment_voucher;
        return {
            settlementAccounts: [],
            accounts: [],
            currencies: [
                { id: 1, code: 'ETB', name: 'Ethiopian Birr', symbol: 'ETB', decimal_places: 2, is_base: true },
                { id: 2, code: 'USD', name: 'US Dollar', symbol: '$', decimal_places: 2, is_base: false },
                { id: 3, code: 'EUR', name: 'Euro', symbol: '€', decimal_places: 2, is_base: false },
                { id: 4, code: 'GBP', name: 'British Pound', symbol: '£', decimal_places: 2, is_base: false },
            ],
            taxes: [],
            submitting: false,
            errors: {},
            form: {
                transaction_date: new Date().toISOString().slice(0, 10),
                counterparty_name: '',
                reference_number: '',
                settlement_account_id: '',
                payment_method: meta.defaultMethod,
                payment_type: 'direct_expense',
                currency_code: 'ETB',
                exchange_rate: '1',
                narration: '',
                lines: [this.blankLine()],
            },
        };
    },
    computed: {
        meta: function () {
            return VOUCHER_RESOURCE_MAP[this.voucherType] || VOUCHER_RESOURCE_MAP.payment_voucher;
        },
        settlementOptions: function () {
            return this.settlementAccounts.map(function (a) {
                return { value: a.id, label: a.code + ' - ' + a.name };
            });
        },
        lineAccountOptions: function () {
            var filterType = this.meta.lineAccountFilter;
            var settlementId = this.form.settlement_account_id;
            return this.accounts
                .filter(function (a) {
                    if (filterType && a.type !== filterType) return false;
                    return a.id !== settlementId;
                })
                .map(function (a) {
                    return { value: a.id, label: a.code + ' - ' + a.name + ' (' + a.type + ')' };
                });
        },
        disabledPayableTaxCodes: function () {
            return this.taxes
                .filter(function (t) {
                    return t.tax_category === 'excise' || (t.tax_category === 'vat' && Number(t.rate || 0) > 0);
                })
                .map(function (t) {
                    return t.code;
                });
        },
        totals: function () {
            return aggregateVoucherTotals(
                this.form.lines,
                this.form.currency_code,
                this.form.exchange_rate,
                this.taxes
            );
        },
    },
    watch: {
        voucherType: function () {
            this.loadFormMeta();
        },
    },
    created: function () {
        this.loadFormMeta();
    },
    methods: {
        blankLine: function () {
            return {
                account_id: '',
                description: '',
                cash_flow_activity: '',
                amount: '',
                taxes: [],
            };
        },
        firstErr: function (key) {
            return this.errors[key] && this.errors[key][0] ? this.errors[key][0] : '';
        },
        isPayableLine: function (line) {
            if (this.meta.supportsPaymentType && this.form.payment_type === 'payable_settlement') {
                return true;
            }
            var acc = this.accounts.find(function (a) {
                return a.id === line.account_id;
            });
            return acc ? acc.type === 'liability' : false;
        },
        handleAccountChange: function (line) {
            if (this.isPayableLine(line)) {
                var blocked = this.disabledPayableTaxCodes;
                line.taxes = (line.taxes || []).filter(function (t) {
                    return blocked.indexOf(t.tax_code) === -1;
                });
            }
        },
        addLine: function () {
            this.form.lines.push(this.blankLine());
        },
        removeLine: function (idx) {
            if (this.form.lines.length > 1) {
                this.form.lines.splice(idx, 1);
            }
        },
        loadFormMeta: function () {
            var self = this;
            accountingService.getVoucherFormMeta(self.meta.endpoint).then(function (res) {
                var d = res.data || {};
                self.settlementAccounts =
                    d.bankAccounts || d.cashAccounts || d.pettyCashAccounts || d.receivingAccounts || [];
                self.accounts = d.accounts || [];
                if (d.currencies && d.currencies.length) self.currencies = d.currencies;
                self.taxes = d.taxes || [];
            });
        },
        submit: function () {
            var self = this;
            self.submitting = true;
            self.errors = {};

            var payload = {
                reference_number: self.form.reference_number || null,
                currency_code: self.form.currency_code,
                exchange_rate: self.form.currency_code === 'ETB' ? '1' : self.form.exchange_rate,
                narration: self.form.narration || null,
                lines: self.form.lines,
            };
            payload[self.meta.dateField] = self.form.transaction_date;
            payload[self.meta.counterpartyField] = self.form.counterparty_name;
            payload[self.meta.settlementField] = self.form.settlement_account_id;
            if (self.meta.paymentMethods.length > 0) {
                payload.payment_method = self.form.payment_method;
            }
            if (self.meta.supportsPaymentType) {
                payload.payment_type = self.form.payment_type;
            }

            accountingService
                .createVoucher(self.meta.endpoint, payload)
                .then(function (res) {
                    var created = res.data && (res.data.voucher || res.data.invoice || res.data.data || res.data);
                    if (created && created.id && self.$router) {
                        self.$router.push('/app/accounting/vouchers/' + self.voucherType + '/' + created.id);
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
    },
};
</script>
