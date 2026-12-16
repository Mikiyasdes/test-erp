<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import type { LineTaxSelection, TaxOption } from '@/types/accounting';

const props = withDefaults(
    defineProps<{
        taxes: TaxOption[];
        modelValue: LineTaxSelection[];
        currencyCode: string;
        disabledCodes?: string[];
        disabledReason?: string;
        error?: string;
    }>(),
    {
        disabledCodes: () => [],
        disabledReason: '',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: LineTaxSelection[]): void;
}>();

const dropdownOpen = ref(false);

const selectedCodes = computed(
    () => new Set(props.modelValue.map((item) => item.tax_code)),
);

const selectedTaxDetails = computed(() =>
    props.modelValue
        .map((sel) => ({
            selection: sel,
            meta: props.taxes.find((t) => t.code === sel.tax_code),
        }))
        .filter((item) => Boolean(item.meta)),
);

const exciseSelection = computed(() =>
    props.modelValue.find((item) => item.tax_code === 'excise'),
);

function isDisabled(code: string): boolean {
    return props.disabledCodes.includes(code);
}

function toggleTax(tax: TaxOption) {
    if (isDisabled(tax.code)) {
        return;
    }

    if (selectedCodes.value.has(tax.code)) {
        removeTax(tax.code);
        return;
    }

    const next: LineTaxSelection[] = [
        ...props.modelValue,
        tax.calculation_type === 'manual_amount'
            ? { tax_code: tax.code, manual_amount: '' }
            : { tax_code: tax.code },
    ];
    emit('update:modelValue', next);
}

function removeTax(code: string) {
    emit(
        'update:modelValue',
        props.modelValue.filter((item) => item.tax_code !== code),
    );
}

function updateExciseAmount(event: Event) {
    const val = (event.target as HTMLInputElement).value;
    emit(
        'update:modelValue',
        props.modelValue.map((item) =>
            item.tax_code === 'excise' ? { ...item, manual_amount: val } : item,
        ),
    );
}
</script>

<template>
    <div class="space-y-2">
        <!-- Selected chips & Add Tax toggle -->
        <div class="flex flex-wrap items-center gap-1.5">
            <span
                v-for="item in selectedTaxDetails"
                :key="item.selection.tax_code"
                class="inline-flex items-center gap-1 rounded-[4px] border px-2 py-0.5 text-[11px] font-medium"
                :class="
                    item.meta?.direction === 'deduct'
                        ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200'
                        : 'border-sky-300 bg-sky-50 text-sky-800 dark:border-sky-700 dark:bg-sky-950/50 dark:text-sky-200'
                "
            >
                <span>{{ item.meta?.name }}</span>
                <button
                    type="button"
                    aria-label="Remove tax"
                    class="cursor-pointer rounded-full p-0.5 hover:bg-black/10"
                    @click="removeTax(item.selection.tax_code)"
                >
                    <X class="size-3" />
                </button>
            </span>

            <div class="relative">
                <button
                    type="button"
                    class="inline-flex h-[28px] cursor-pointer items-center gap-1 rounded-[4px] border border-dashed border-[#d1d5db] bg-card px-2.5 text-[12px] font-medium text-foreground hover:border-[#f08109] hover:text-[#f08109] dark:border-border"
                    @click="dropdownOpen = !dropdownOpen"
                >
                    <Plus class="size-3.5" />
                    <span>{{ modelValue.length ? 'Taxes' : 'Add Tax' }}</span>
                </button>

                <div
                    v-if="dropdownOpen"
                    class="absolute left-0 z-30 mt-1 w-56 rounded-[6px] border border-border bg-card p-1.5 shadow-lg"
                >
                    <div class="mb-1 flex items-center justify-between px-2 py-1 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                        <span>Select Taxes</span>
                        <button
                            type="button"
                            class="cursor-pointer text-[11px] text-[#f08109] hover:underline"
                            @click="dropdownOpen = false"
                        >
                            Done
                        </button>
                    </div>

                    <label
                        v-for="tax in taxes"
                        :key="tax.code"
                        class="flex items-center justify-between rounded-[4px] px-2 py-1.5 text-[12px]"
                        :class="
                            isDisabled(tax.code)
                                ? 'cursor-not-allowed opacity-50'
                                : 'cursor-pointer hover:bg-muted'
                        "
                    >
                        <span class="flex items-center gap-2">
                            <input
                                type="checkbox"
                                :checked="selectedCodes.has(tax.code)"
                                :disabled="isDisabled(tax.code)"
                                class="rounded border-gray-300 text-[#f08109] focus:ring-[#f08109]"
                                @change="toggleTax(tax)"
                            />
                            <span>{{ tax.name }}</span>
                        </span>
                        <span
                            class="text-[10px] font-medium"
                            :class="
                                tax.direction === 'deduct'
                                    ? 'text-amber-600'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ tax.direction === 'deduct' ? 'Deduct' : 'Add' }}
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Manual Excise input -->
        <div
            v-if="exciseSelection"
            class="flex items-center gap-2 rounded-[4px] border border-amber-200 bg-amber-50/60 px-2.5 py-1.5 dark:border-amber-800 dark:bg-amber-950/30"
        >
            <label class="shrink-0 text-[11px] font-medium text-foreground">
                Excise ({{ currencyCode }}) *
            </label>
            <input
                :value="exciseSelection.manual_amount ?? ''"
                type="number"
                step="0.01"
                min="0"
                required
                placeholder="0.00"
                class="h-[28px] w-32 rounded-[4px] border border-[#d1d5db] bg-card px-2 text-right font-mono text-[12px] text-foreground focus:border-[#f08109] focus:outline-none dark:border-input"
                data-testid="excise-amount-input"
                @input="updateExciseAmount"
            />
        </div>

        <p
            v-if="disabledReason && disabledCodes.length > 0"
            class="text-[11px] text-amber-700 dark:text-amber-400"
        >
            {{ disabledReason }}
        </p>

        <p v-if="error" class="text-xs text-[#ef4444]">
            {{ error }}
        </p>
    </div>
</template>
