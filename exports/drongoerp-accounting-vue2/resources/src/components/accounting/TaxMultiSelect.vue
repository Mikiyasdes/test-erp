<template>
    <div class="tax-multiselect-wrap">
        <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
            <span
                v-for="item in selectedTaxDetails"
                :key="item.selection.tax_code"
                class="tax-chip"
                :class="item.meta && item.meta.direction === 'deduct' ? 'tax-chip-deduct' : 'tax-chip-add'"
            >
                <span>{{ item.meta.name }}</span>
                <button
                    type="button"
                    aria-label="Remove tax"
                    class="tax-chip-remove"
                    @click="removeTax(item.selection.tax_code)"
                >
                    &times;
                </button>
            </span>

            <div class="position-relative d-inline-block">
                <button
                    type="button"
                    class="btn btn-sm tax-add-btn"
                    @click="dropdownOpen = !dropdownOpen"
                >
                    + {{ value && value.length ? 'Taxes' : 'Add Tax' }}
                </button>

                <div
                    v-if="dropdownOpen"
                    class="tax-dropdown-menu shadow-lg"
                >
                    <div class="d-flex justify-content-between align-items-center px-2 py-1 border-bottom mb-1">
                        <small class="font-weight-bold text-uppercase text-muted">
                            Select Taxes
                        </small>
                        <button
                            type="button"
                            class="btn btn-link btn-sm p-0 text-drongo"
                            @click="dropdownOpen = false"
                        >
                            Done
                        </button>
                    </div>

                    <label
                        v-for="tax in taxes"
                        :key="tax.code"
                        class="d-flex justify-content-between align-items-center px-2 py-1 mb-0 rounded tax-option-row"
                        :class="{ 'tax-option-disabled': isDisabled(tax.code) }"
                    >
                        <span class="d-flex align-items-center" style="gap: 6px;">
                            <input
                                type="checkbox"
                                :checked="isSelected(tax.code)"
                                :disabled="isDisabled(tax.code)"
                                @change="toggleTax(tax)"
                            />
                            <span>{{ tax.name }}</span>
                        </span>
                        <small
                            :class="tax.direction === 'deduct' ? 'text-warning font-weight-bold' : 'text-muted'"
                        >
                            {{ tax.direction === 'deduct' ? 'Deduct' : 'Add' }}
                        </small>
                    </label>
                </div>
            </div>
        </div>

        <div
            v-if="exciseSelection"
            class="d-flex align-items-center mt-2 px-2 py-1 rounded excise-box"
            style="gap: 8px;"
        >
            <label class="mb-0 small font-weight-bold text-dark">
                Excise ({{ currencyCode }}) *
            </label>
            <input
                :value="exciseSelection.manual_amount || ''"
                type="number"
                step="0.01"
                min="0"
                required
                placeholder="0.00"
                class="form-control form-control-sm text-right font-monospace excise-input"
                data-testid="excise-amount-input"
                @input="updateExciseAmount"
            />
        </div>

        <small
            v-if="disabledReason && disabledCodes && disabledCodes.length > 0"
            class="d-block mt-1 text-warning"
        >
            {{ disabledReason }}
        </small>

        <small v-if="error" class="d-block mt-1 text-danger">
            {{ error }}
        </small>
    </div>
</template>

<script>
export default {
    name: 'TaxMultiSelect',
    props: {
        taxes: {
            type: Array,
            required: true,
        },
        value: {
            type: Array,
            default: function () {
                return [];
            },
        },
        currencyCode: {
            type: String,
            default: 'ETB',
        },
        disabledCodes: {
            type: Array,
            default: function () {
                return [];
            },
        },
        disabledReason: {
            type: String,
            default: '',
        },
        error: {
            type: String,
            default: '',
        },
    },
    data: function () {
        return {
            dropdownOpen: false,
        };
    },
    computed: {
        selectedTaxDetails: function () {
            var taxes = this.taxes;
            return (this.value || [])
                .map(function (sel) {
                    var meta = taxes.find(function (t) {
                        return t.code === sel.tax_code;
                    });
                    return { selection: sel, meta: meta };
                })
                .filter(function (item) {
                    return Boolean(item.meta);
                });
        },
        exciseSelection: function () {
            return (this.value || []).find(function (item) {
                return item.tax_code === 'excise';
            });
        },
    },
    methods: {
        isSelected: function (code) {
            return (this.value || []).some(function (item) {
                return item.tax_code === code;
            });
        },
        isDisabled: function (code) {
            return (this.disabledCodes || []).indexOf(code) !== -1;
        },
        toggleTax: function (tax) {
            if (this.isDisabled(tax.code)) {
                return;
            }
            if (this.isSelected(tax.code)) {
                this.removeTax(tax.code);
                return;
            }
            var addition =
                tax.calculation_type === 'manual_amount'
                    ? { tax_code: tax.code, manual_amount: '' }
                    : { tax_code: tax.code };
            var next = (this.value || []).concat([addition]);
            this.$emit('input', next);
        },
        removeTax: function (code) {
            var next = (this.value || []).filter(function (item) {
                return item.tax_code !== code;
            });
            this.$emit('input', next);
        },
        updateExciseAmount: function (event) {
            var val = event.target.value;
            var next = (this.value || []).map(function (item) {
                if (item.tax_code === 'excise') {
                    return Object.assign({}, item, { manual_amount: val });
                }
                return item;
            });
            this.$emit('input', next);
        },
    },
};
</script>

<style scoped>
.tax-chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border-radius: 4px;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
}
.tax-chip-add {
    border: 1px solid #93c5fd;
    background-color: #eff6ff;
    color: #1d4ed8;
}
.tax-chip-deduct {
    border: 1px solid #fcd34d;
    background-color: #fffbeb;
    color: #b45309;
}
.tax-chip-remove {
    border: none;
    background: transparent;
    padding: 0 2px;
    font-size: 14px;
    line-height: 1;
    color: inherit;
    cursor: pointer;
}
.tax-add-btn {
    height: 28px;
    border: 1px dashed #d1d5db;
    background-color: #ffffff;
    color: #111827;
    font-size: 12px;
}
.tax-add-btn:hover {
    border-color: #f08109;
    color: #f08109;
}
.tax-dropdown-menu {
    position: absolute;
    left: 0;
    top: 100%;
    z-index: 1050;
    margin-top: 4px;
    width: 230px;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 6px;
}
.tax-option-row {
    font-size: 12px;
    cursor: pointer;
}
.tax-option-row:hover {
    background-color: #f3f4f6;
}
.tax-option-disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.text-drongo {
    color: #f08109;
}
.excise-box {
    border: 1px solid #fde68a;
    background-color: #fffbeb;
}
.excise-input {
    width: 120px;
    height: 28px;
    font-size: 12px;
}
</style>
