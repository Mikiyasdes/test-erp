<template>
    <div class="main-content">
        <div class="breadcrumb d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-baseline flex-wrap">
                <h1 class="mr-3 mb-0" style="font-size: 24px; font-weight: 500; color: #05070b;">
                    Create Journal Voucher
                </h1>
                <span class="text-muted" style="font-size: 13px;">
                    Accounting | Journal Vouchers | Create
                </span>
            </div>
            <router-link to="/app/accounting/vouchers/journal_voucher" class="btn btn-sm btn-outline-secondary">
                Back to List
            </router-link>
        </div>

        <div class="row mb-3">
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Total Debit (ETB)</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 20px; color: #10b981;">
                            {{ formatMoney(summary.debit_etb) }} ETB
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Total Credit (ETB)</div>
                        <div class="mt-1 font-weight-bold text-monospace" style="font-size: 20px; color: #3b82f6;">
                            {{ formatMoney(summary.credit_etb) }} ETB
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <div class="card shadow-sm border">
                    <div class="card-body py-3">
                        <div class="small text-muted text-uppercase font-weight-bold">Balance Status</div>
                        <div
                            class="mt-1 font-weight-bold"
                            :style="{ fontSize: '20px', color: summary.is_balanced ? '#10b981' : '#ef4444' }"
                        >
                            {{ summary.is_balanced ? 'Balanced' : 'Unbalanced (' + formatMoney(summary.diff_etb) + ' ETB)' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form @submit.prevent="submit">
            <div class="card shadow-sm border mb-3">
                <div class="card-header bg-white font-weight-bold">Voucher Header &amp; Currency</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Voucher Date *</label>
                            <input v-model="form.voucher_date" type="date" required class="form-control" />
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Reference Number</label>
                            <input v-model="form.reference_number" type="text" class="form-control" />
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Narration</label>
                            <input v-model="form.narration" type="text" class="form-control" placeholder="Adjustment / entry summary" />
                        </div>
                    </div>

                    <currency-exchange-fields
                        :currencies="currencies"
                        :currency-code="form.currency_code"
                        :exchange-rate="form.exchange_rate"
                        @update:currencyCode="form.currency_code = $event"
                        @update:exchangeRate="form.exchange_rate = $event"
                    />
                </div>
            </div>

            <div class="card shadow-sm border mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold">Journal Lines (Debit XOR Credit per Line)</span>
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-primary"
                        style="border-color: #f08109; color: #f08109;"
                        @click="addLine"
                    >
                        + Add Line
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table mb-0" style="font-size: 13px;">
                        <thead class="bg-white">
                            <tr>
                                <th style="min-width: 220px;">Account *</th>
                                <th style="min-width: 170px;">Description &amp; Cash Flow</th>
                                <th style="min-width: 120px;" class="text-right">Debit ({{ form.currency_code }})</th>
                                <th style="min-width: 120px;" class="text-right">Credit ({{ form.currency_code }})</th>
                                <th style="min-width: 240px;">Taxes (Optional)</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(line, idx) in form.lines" :key="idx">
                                <td>
                                    <v-select
                                        v-model="line.account_id"
                                        :options="accountOptions"
                                        :reduce="function (opt) { return opt.value; }"
                                        label="label"
                                        placeholder="Select account..."
                                        @input="handleLineChange(line)"
                                    />
                                </td>
                                <td>
                                    <input v-model="line.description" type="text" class="form-control form-control-sm mb-1" placeholder="Line description" />
                                    <select v-model="line.cash_flow_activity" class="form-control form-control-sm">
                                        <option value="">No Cash Flow Tag</option>
                                        <option value="operating">Operating</option>
                                        <option value="investing">Investing</option>
                                        <option value="financing">Financing</option>
                                    </select>
                                </td>
                                <td>
                                    <input
                                        v-model="line.debit"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="form-control form-control-sm text-right text-monospace"
                                        @input="onDebitInput(line)"
                                    />
                                </td>
                                <td>
                                    <input
                                        v-model="line.credit"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="form-control form-control-sm text-right text-monospace"
                                        @input="onCreditInput(line)"
                                    />
                                </td>
                                <td>
                                    <tax-multi-select
                                        v-model="line.taxes"
                                        :taxes="taxes"
                                        :currency-code="form.currency_code"
                                        :disabled-codes="isPayableDebitLine(line) ? disabledPayableTaxCodes : []"
                                        :disabled-reason="isPayableDebitLine(line) ? 'Input VAT & Excise blocked on payable debits.' : ''"
                                    />
                                </td>
                                <td class="text-right">
                                    <button
                                        v-if="form.lines.length > 2"
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        @click="removeLine(idx)"
                                    >
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button
                    type="submit"
                    class="btn text-white font-weight-bold px-4"
                    style="background-color: #f08109; border-color: #f08109;"
                    :disabled="submitting || !summary.is_balanced"
                >
                    {{ submitting ? 'Saving...' : 'Save Draft Journal Voucher' }}
                </button>
            </div>
        </form>
    </div>
</template>

<script>
import CurrencyExchangeFields from '../../../../components/accounting/CurrencyExchangeFields.vue';
import TaxMultiSelect from '../../../../components/accounting/TaxMultiSelect.vue';
import accountingService from '../../../../services/accountingService';
import { addDecimal, compareDecimal, convertToEtb, formatDecimalMoney, subDecimal } from '../../../../utils/decimalMoney';
import { calculateVoucherLine } from '../../../../utils/taxCalculator';

export default {
    name: 'JournalVoucherCreate',
    components: {
        CurrencyExchangeFields: CurrencyExchangeFields,
        TaxMultiSelect: TaxMultiSelect,
    },
    data: function () {
        return {
            accounts: [],
            currencies: [
                { id: 1, code: 'ETB', name: 'Ethiopian Birr', symbol: 'ETB', decimal_places: 2, is_base: true },
                { id: 2, code: 'USD', name: 'US Dollar', symbol: '$', decimal_places: 2, is_base: false },
                { id: 3, code: 'EUR', name: 'Euro', symbol: '€', decimal_places: 2, is_base: false },
                { id: 4, code: 'GBP', name: 'British Pound', symbol: '£', decimal_places: 2, is_base: false },
            ],
            taxes: [],
            submitting: false,
            form: {
                voucher_date: new Date().toISOString().slice(0, 10),
                reference_number: '',
                currency_code: 'ETB',
                exchange_rate: '1',
                narration: '',
                lines: [this.blankLine(), this.blankLine()],
            },
        };
    },
    computed: {
        accountOptions: function () {
            return this.accounts.map(function (a) {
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
        summary: function () {
            var rate = this.form.currency_code === 'ETB'
                ? '1'
                : (compareDecimal(this.form.exchange_rate, 0) > 0 ? String(this.form.exchange_rate) : '0');
            var hasRate = compareDecimal(rate, 0) > 0;
            var effRate = hasRate ? rate : '1';

            var debitEtb = '0.00';
            var creditEtb = '0.00';

            for (var i = 0; i < this.form.lines.length; i++) {
                var line = this.form.lines[i];
                var isDebit = compareDecimal(line.debit, 0) > 0;
                var baseCurr = isDebit ? line.debit : line.credit;
                var calc = calculateVoucherLine(baseCurr, effRate, line.taxes || [], this.taxes);

                if (hasRate) {
                    debitEtb = addDecimal(debitEtb, convertToEtb(line.debit, effRate, 2), 2);
                    creditEtb = addDecimal(creditEtb, convertToEtb(line.credit, effRate, 2), 2);
                    for (var k = 0; k < calc.taxes.length; k++) {
                        var t = calc.taxes[k];
                        if (isDebit) {
                            if (t.direction === 'deduct') creditEtb = addDecimal(creditEtb, t.tax_amount_etb, 2);
                            else debitEtb = addDecimal(debitEtb, t.tax_amount_etb, 2);
                        } else {
                            if (t.direction === 'deduct') debitEtb = addDecimal(debitEtb, t.tax_amount_etb, 2);
                            else creditEtb = addDecimal(creditEtb, t.tax_amount_etb, 2);
                        }
                    }
                }
            }

            var diffEtb = subDecimal(debitEtb, creditEtb, 2);
            return {
                debit_etb: debitEtb,
                credit_etb: creditEtb,
                diff_etb: diffEtb,
                is_balanced: hasRate && compareDecimal(debitEtb, 0) > 0 && compareDecimal(debitEtb, creditEtb) === 0,
            };
        },
    },
    created: function () {
        this.loadMeta();
    },
    methods: {
        blankLine: function () {
            return {
                account_id: '',
                description: '',
                debit: '0',
                credit: '0',
                cash_flow_activity: '',
                taxes: [],
            };
        },
        formatMoney: function (v) {
            return formatDecimalMoney(v);
        },
        isPayableDebitLine: function (line) {
            if (!line.account_id || compareDecimal(line.debit, 0) <= 0) return false;
            var acc = this.accounts.find(function (a) { return a.id === line.account_id; });
            return acc ? acc.type === 'liability' : false;
        },
        handleLineChange: function (line) {
            if (this.isPayableDebitLine(line)) {
                var blocked = this.disabledPayableTaxCodes;
                line.taxes = (line.taxes || []).filter(function (t) {
                    return blocked.indexOf(t.tax_code) === -1;
                });
            }
        },
        onDebitInput: function (line) {
            if (compareDecimal(line.debit, 0) > 0) line.credit = '0';
            this.handleLineChange(line);
        },
        onCreditInput: function (line) {
            if (compareDecimal(line.credit, 0) > 0) line.debit = '0';
            this.handleLineChange(line);
        },
        addLine: function () {
            this.form.lines.push(this.blankLine());
        },
        removeLine: function (idx) {
            if (this.form.lines.length > 2) this.form.lines.splice(idx, 1);
        },
        loadMeta: function () {
            var self = this;
            accountingService.getVoucherFormMeta('journal-vouchers').then(function (res) {
                var d = res.data || {};
                self.accounts = d.accounts || [];
                if (d.currencies && d.currencies.length) self.currencies = d.currencies;
                self.taxes = d.taxes || [];
            });
        },
        submit: function () {
            var self = this;
            self.submitting = true;
            accountingService
                .createVoucher('journal-vouchers', self.form)
                .then(function (res) {
                    var created = res.data && (res.data.voucher || res.data.data || res.data);
                    if (created && created.id && self.$router) {
                        self.$router.push('/app/accounting/vouchers/journal_voucher/' + created.id);
                    }
                })
                .finally(function () {
                    self.submitting = false;
                });
        },
    },
};
</script>
