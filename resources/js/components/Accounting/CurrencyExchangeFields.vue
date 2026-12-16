<script setup lang="ts">
import { computed } from 'vue';
import SearchableSelect from '@/components/Accounting/SearchableSelect.vue';
import type { CurrencyOption } from '@/types/accounting';

const props = withDefaults(
    defineProps<{
        currencies: CurrencyOption[];
        currencyCode: string;
        exchangeRate: string | number;
        currencyError?: string;
        exchangeRateError?: string;
        variant?: 'drongo' | 'card';
    }>(),
    {
        variant: 'drongo',
    },
);

const emit = defineEmits<{
    (e: 'update:currencyCode', value: string): void;
    (e: 'update:exchangeRate', value: string): void;
}>();

const selectedCurrency = computed(() =>
    props.currencies.find((c) => c.code === props.currencyCode),
);

const isBaseCurrency = computed(
    () => selectedCurrency.value?.is_base ?? props.currencyCode === 'ETB',
);

const inputClass = computed(() =>
    props.variant === 'drongo'
        ? 'h-[36px] w-full rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:bg-card focus:outline-none dark:border-input dark:bg-muted'
        : 'w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:border-primary focus:outline-none',
);

const labelClass = computed(() =>
    props.variant === 'drongo'
        ? 'mb-1.5 block text-[13px] font-medium text-foreground'
        : 'mb-1.5 block text-sm font-medium text-foreground',
);

const currencyOptions = computed(() =>
    props.currencies.map((currency) => ({
        value: currency.code,
        label: `${currency.code} - ${currency.name}`,
        sublabel: currency.symbol ? `Symbol: ${currency.symbol}` : undefined,
    })),
);

function handleCurrencyChange(nextVal: string | number) {
    const nextCode = String(nextVal);
    emit('update:currencyCode', nextCode);

    const matched = props.currencies.find((c) => c.code === nextCode);
    if (matched?.is_base || nextCode === 'ETB') {
        emit('update:exchangeRate', '1');
    } else if (
        !props.exchangeRate ||
        props.exchangeRate === '1' ||
        props.exchangeRate === '1.000000'
    ) {
        emit('update:exchangeRate', '');
    }
}

function handleRateInput(event: Event) {
    emit('update:exchangeRate', (event.target as HTMLInputElement).value);
}
</script>

<template>
    <div class="grid gap-4" :class="isBaseCurrency ? 'grid-cols-1' : 'sm:grid-cols-2'">
        <div>
            <label :class="labelClass">
                Currency <span class="text-[#ef4444]">*</span>
            </label>
            <SearchableSelect
                :model-value="currencyCode"
                :options="currencyOptions"
                :variant="variant"
                placeholder="Select currency"
                search-placeholder="Type currency code or name..."
                test-id="currency-select"
                aria-label="Currency"
                @update:model-value="handleCurrencyChange"
            />
            <p v-if="currencyError" class="mt-1 text-xs text-[#ef4444]">
                {{ currencyError }}
            </p>
        </div>

        <div v-if="!isBaseCurrency" data-testid="exchange-rate-wrapper">
            <label :class="labelClass">
                Exchange Rate (1 {{ currencyCode }} = ? ETB)
                <span class="text-[#ef4444]">*</span>
            </label>
            <input
                :value="exchangeRate"
                type="number"
                step="0.000001"
                min="0.000001"
                required
                placeholder="e.g. 155.00"
                :class="inputClass"
                data-testid="exchange-rate-input"
                @input="handleRateInput"
            />
            <p class="mt-1 text-[11px] text-muted-foreground">
                1 {{ currencyCode }} = {{ exchangeRate || '0' }} ETB
            </p>
            <p v-if="exchangeRateError" class="mt-1 text-xs text-[#ef4444]">
                {{ exchangeRateError }}
            </p>
        </div>
    </div>
</template>
