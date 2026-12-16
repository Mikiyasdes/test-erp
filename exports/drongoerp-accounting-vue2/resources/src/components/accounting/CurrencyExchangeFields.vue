<template>
    <div class="row">
        <div :class="isBaseCurrency ? 'col-md-12' : 'col-md-6'">
            <div class="form-group mb-2">
                <label class="drongo-label">
                    Currency <span class="text-danger">*</span>
                </label>
                <v-select
                    :value="currencyCode"
                    :options="currencyOptions"
                    :reduce="function (opt) { return opt.value; }"
                    :clearable="false"
                    label="label"
                    placeholder="Select currency"
                    class="drongo-vselect"
                    @input="handleCurrencyChange"
                >
                    <template slot="option" slot-scope="option">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ option.label }}</span>
                            <small v-if="option.symbol" class="text-muted ml-2">
                                {{ option.symbol }}
                            </small>
                        </div>
                    </template>
                </v-select>
                <small v-if="currencyError" class="text-danger d-block mt-1">
                    {{ currencyError }}
                </small>
            </div>
        </div>

        <div v-if="!isBaseCurrency" class="col-md-6" data-testid="exchange-rate-wrapper">
            <div class="form-group mb-2">
                <label class="drongo-label">
                    Exchange Rate (1 {{ currencyCode }} = ? ETB)
                    <span class="text-danger">*</span>
                </label>
                <input
                    :value="exchangeRate"
                    type="number"
                    step="0.000001"
                    min="0.000001"
                    required
                    placeholder="e.g. 155.00"
                    class="form-control drongo-input"
                    data-testid="exchange-rate-input"
                    @input="handleRateInput"
                />
                <small class="text-muted d-block mt-1">
                    1 {{ currencyCode }} = {{ exchangeRate || '0' }} ETB
                </small>
                <small v-if="exchangeRateError" class="text-danger d-block mt-1">
                    {{ exchangeRateError }}
                </small>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: 'CurrencyExchangeFields',
    props: {
        currencies: {
            type: Array,
            required: true,
        },
        currencyCode: {
            type: String,
            required: true,
        },
        exchangeRate: {
            type: [String, Number],
            default: '1',
        },
        currencyError: {
            type: String,
            default: '',
        },
        exchangeRateError: {
            type: String,
            default: '',
        },
    },
    computed: {
        selectedCurrency: function () {
            var code = this.currencyCode;
            return this.currencies.find(function (c) {
                return c.code === code;
            });
        },
        isBaseCurrency: function () {
            if (this.selectedCurrency && this.selectedCurrency.is_base !== undefined) {
                return Boolean(this.selectedCurrency.is_base);
            }
            return this.currencyCode === 'ETB';
        },
        currencyOptions: function () {
            return this.currencies.map(function (c) {
                return {
                    value: c.code,
                    label: c.code + ' - ' + c.name,
                    symbol: c.symbol || '',
                };
            });
        },
    },
    methods: {
        handleCurrencyChange: function (nextVal) {
            var nextCode = nextVal ? String(nextVal) : 'ETB';
            this.$emit('update:currencyCode', nextCode);

            var matched = this.currencies.find(function (c) {
                return c.code === nextCode;
            });
            if ((matched && matched.is_base) || nextCode === 'ETB') {
                this.$emit('update:exchangeRate', '1');
            } else if (
                !this.exchangeRate ||
                String(this.exchangeRate) === '1' ||
                String(this.exchangeRate) === '1.000000'
            ) {
                this.$emit('update:exchangeRate', '');
            }
        },
        handleRateInput: function (event) {
            this.$emit('update:exchangeRate', event.target.value);
        },
    },
};
</script>

<style scoped>
.drongo-label {
    font-size: 13px;
    font-weight: 500;
    color: #111827;
    margin-bottom: 4px;
}
.drongo-input {
    height: 36px;
    font-size: 13px;
    background-color: #f3f4f6;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    color: #111827;
}
.drongo-input:focus {
    border-color: #f08109;
    background-color: #ffffff;
    box-shadow: none;
}
.drongo-vselect >>> .vs__dropdown-toggle {
    min-height: 36px;
    background-color: #ededed;
    border: 1px solid transparent;
    border-radius: 4px;
    font-size: 13px;
}
</style>
