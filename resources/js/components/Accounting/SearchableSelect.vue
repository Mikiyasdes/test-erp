<script setup lang="ts">
import { Check, ChevronDown, Search, X } from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';

export interface SearchableOption {
    value: string | number;
    label: string;
    sublabel?: string;
    keywords?: string;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue: string | number | null | undefined;
        options: SearchableOption[];
        placeholder?: string;
        searchPlaceholder?: string;
        emptyOptionLabel?: string;
        emptyOptionValue?: string | number;
        clearable?: boolean;
        disabled?: boolean;
        required?: boolean;
        variant?: 'drongo' | 'card';
        triggerClass?: string;
        testId?: string;
        ariaLabel?: string;
        noResultsText?: string;
    }>(),
    {
        placeholder: 'Select option...',
        searchPlaceholder: 'Type to search...',
        emptyOptionValue: '',
        clearable: false,
        disabled: false,
        required: false,
        variant: 'drongo',
        noResultsText: 'No matching options found.',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | number): void;
    (e: 'change', value: string | number): void;
}>();

const open = ref(false);
const query = ref('');
const highlightedIndex = ref(0);

const triggerRef = ref<HTMLButtonElement | null>(null);
const menuRef = ref<HTMLDivElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);

const menuStyle = ref<Record<string, string>>({});

const normalizedValue = computed(() =>
    props.modelValue === null || props.modelValue === undefined
        ? ''
        : String(props.modelValue),
);

const allOptions = computed<SearchableOption[]>(() => {
    if (!props.emptyOptionLabel) {
        return props.options;
    }

    return [
        {
            value: props.emptyOptionValue,
            label: props.emptyOptionLabel,
        },
        ...props.options,
    ];
});

const selectedOption = computed(() =>
    allOptions.value.find(
        (opt) => String(opt.value) === normalizedValue.value,
    ),
);

const hasNonEmptySelection = computed(() => {
    const val = normalizedValue.value;
    return val !== '' && val !== String(props.emptyOptionValue);
});

const filteredOptions = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) {
        return allOptions.value;
    }

    return allOptions.value.filter((opt) => {
        const haystack = [opt.label, opt.sublabel ?? '', opt.keywords ?? '']
            .join(' ')
            .toLowerCase();
        return haystack.includes(q);
    });
});

watch(filteredOptions, (list) => {
    if (highlightedIndex.value >= list.length) {
        highlightedIndex.value = Math.max(0, list.length - 1);
    }
});

function updatePosition() {
    if (!triggerRef.value) {
        return;
    }

    const rect = triggerRef.value.getBoundingClientRect();
    const viewportHeight = window.innerHeight;
    const viewportWidth = window.innerWidth;
    const spaceBelow = viewportHeight - rect.bottom;
    const menuMaxHeight = 280;
    const openUpward = spaceBelow < 220 && rect.top > spaceBelow;

    const minWidth = Math.max(rect.width, 220);
    const maxWidth = Math.min(Math.max(rect.width, 320), viewportWidth - 16);
    const left = Math.max(
        8,
        Math.min(rect.left, viewportWidth - minWidth - 8),
    );

    menuStyle.value = {
        position: 'fixed',
        left: `${left}px`,
        minWidth: `${minWidth}px`,
        maxWidth: `${maxWidth}px`,
        zIndex: '9999',
        ...(openUpward
            ? {
                  bottom: `${viewportHeight - rect.top + 4}px`,
                  maxHeight: `${Math.min(menuMaxHeight, rect.top - 12)}px`,
              }
            : {
                  top: `${rect.bottom + 4}px`,
                  maxHeight: `${Math.min(menuMaxHeight, spaceBelow - 12)}px`,
              }),
    };
}

async function openDropdown(initialQuery: string = '') {
    if (props.disabled) {
        return;
    }

    query.value = initialQuery;
    open.value = true;
    updatePosition();

    const currentIdx = filteredOptions.value.findIndex(
        (opt) => String(opt.value) === normalizedValue.value,
    );
    highlightedIndex.value = currentIdx >= 0 ? currentIdx : 0;

    await nextTick();
    updatePosition();
    searchInputRef.value?.focus();
}

function closeDropdown() {
    open.value = false;
    query.value = '';
}

function toggleDropdown() {
    if (open.value) {
        closeDropdown();
    } else {
        openDropdown();
    }
}

function selectOption(option: SearchableOption) {
    if (option.disabled) {
        return;
    }

    emit('update:modelValue', option.value);
    emit('change', option.value);
    closeDropdown();
    triggerRef.value?.focus();
}

function clearSelection() {
    if (props.disabled) {
        return;
    }

    emit('update:modelValue', props.emptyOptionValue);
    emit('change', props.emptyOptionValue);
    closeDropdown();
}

function handleTriggerKeydown(event: KeyboardEvent) {
    if (props.disabled) {
        return;
    }

    if (
        event.key === 'ArrowDown' ||
        event.key === 'ArrowUp' ||
        event.key === 'Enter' ||
        event.key === ' '
    ) {
        event.preventDefault();
        openDropdown();
        return;
    }

    if (
        event.key.length === 1 &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.altKey
    ) {
        event.preventDefault();
        openDropdown(event.key);
    }
}

function handleSearchKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        event.preventDefault();
        closeDropdown();
        triggerRef.value?.focus();
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (filteredOptions.value.length > 0) {
            highlightedIndex.value =
                (highlightedIndex.value + 1) % filteredOptions.value.length;
        }
        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (filteredOptions.value.length > 0) {
            highlightedIndex.value =
                (highlightedIndex.value - 1 + filteredOptions.value.length) %
                filteredOptions.value.length;
        }
        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        const option = filteredOptions.value[highlightedIndex.value];
        if (option && !option.disabled) {
            selectOption(option);
        }
    }
}

function handleDocumentClick(event: MouseEvent) {
    if (!open.value) {
        return;
    }

    const target = event.target as Node;
    if (
        triggerRef.value?.contains(target) ||
        menuRef.value?.contains(target)
    ) {
        return;
    }

    closeDropdown();
}

function handleWindowViewportChange() {
    if (open.value) {
        updatePosition();
    }
}

onMounted(() => {
    document.addEventListener('mousedown', handleDocumentClick);
    window.addEventListener('resize', handleWindowViewportChange);
    window.addEventListener('scroll', handleWindowViewportChange, true);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleDocumentClick);
    window.removeEventListener('resize', handleWindowViewportChange);
    window.removeEventListener('scroll', handleWindowViewportChange, true);
});

const defaultTriggerClass = computed(() =>
    props.variant === 'drongo'
        ? 'h-[36px] rounded-[4px] border border-[#d1d5db] bg-[#f3f4f6] px-3 text-[13px] text-foreground focus:border-[#f08109] focus:bg-card dark:border-input dark:bg-muted'
        : 'h-[38px] rounded-lg border border-input bg-background px-3 text-sm text-foreground focus:border-primary',
);
</script>

<template>
    <div class="relative w-full">
        <input
            v-if="required && !disabled"
            tabindex="-1"
            aria-hidden="true"
            required
            :value="hasNonEmptySelection ? '1' : ''"
            class="pointer-events-none absolute inset-x-0 bottom-0 h-0 opacity-0"
            @focus="openDropdown()"
        />

        <button
            ref="triggerRef"
            type="button"
            role="combobox"
            :aria-expanded="open"
            :aria-label="ariaLabel"
            :data-testid="testId"
            :disabled="disabled"
            class="flex w-full cursor-pointer items-center justify-between gap-2 text-left transition-colors focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
            :class="[defaultTriggerClass, triggerClass]"
            @click="toggleDropdown"
            @keydown="handleTriggerKeydown"
        >
            <span
                class="truncate"
                :class="
                    selectedOption
                        ? 'text-foreground'
                        : 'text-[#909399] dark:text-muted-foreground'
                "
            >
                {{ selectedOption ? selectedOption.label : placeholder }}
            </span>

            <span class="flex shrink-0 items-center gap-1">
                <span
                    v-if="clearable && hasNonEmptySelection && !disabled"
                    role="button"
                    aria-label="Clear selection"
                    class="rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                    @click.stop="clearSelection"
                >
                    <X class="size-3.5" />
                </span>
                <ChevronDown
                    class="size-3.5 text-muted-foreground transition-transform"
                    :class="open ? 'rotate-180' : ''"
                />
            </span>
        </button>

        <Teleport to="body">
            <div
                v-if="open"
                ref="menuRef"
                :style="menuStyle"
                class="flex flex-col overflow-hidden rounded-[6px] border border-border bg-card shadow-[0_10px_25px_-5px_rgba(0,0,0,0.15),0_4px_10px_-2px_rgba(0,0,0,0.08)]"
            >
                <div
                    class="flex items-center gap-2 border-b border-border bg-[#f9fafb] px-2.5 py-2 dark:bg-muted/40"
                >
                    <Search class="size-3.5 shrink-0 text-muted-foreground" />
                    <input
                        ref="searchInputRef"
                        v-model="query"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="w-full bg-transparent text-[12px] text-foreground placeholder:text-[#909399] focus:outline-none"
                        @keydown="handleSearchKeydown"
                    />
                    <button
                        v-if="query"
                        type="button"
                        class="cursor-pointer text-muted-foreground hover:text-foreground"
                        @click="query = ''"
                    >
                        <X class="size-3" />
                    </button>
                </div>

                <ul class="max-h-[220px] overflow-y-auto py-1">
                    <li v-if="filteredOptions.length === 0" class="px-3 py-3 text-center text-[12px] text-[#909399]">
                        {{ noResultsText }}
                    </li>

                    <li
                        v-for="(option, idx) in filteredOptions"
                        :key="`${option.value}-${idx}`"
                    >
                        <button
                            type="button"
                            :disabled="option.disabled"
                            class="flex w-full cursor-pointer items-center justify-between gap-2 px-3 py-2 text-left text-[12px] transition-colors disabled:cursor-not-allowed disabled:opacity-45"
                            :class="[
                                idx === highlightedIndex
                                    ? 'bg-[#f08109]/10 text-foreground'
                                    : 'text-foreground hover:bg-muted/60',
                                String(option.value) === normalizedValue
                                    ? 'font-semibold text-[#f08109]'
                                    : '',
                            ]"
                            @mouseenter="highlightedIndex = idx"
                            @click="selectOption(option)"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="truncate">{{ option.label }}</div>
                                <div
                                    v-if="option.sublabel"
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    {{ option.sublabel }}
                                </div>
                            </div>

                            <Check
                                v-if="String(option.value) === normalizedValue"
                                class="size-3.5 shrink-0 text-[#f08109]"
                            />
                        </button>
                    </li>
                </ul>
            </div>
        </Teleport>
    </div>
</template>
