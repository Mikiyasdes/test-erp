<script setup lang="ts">
import { Search, X } from '@lucide/vue';

withDefaults(
    defineProps<{
        search?: string;
        searchPlaceholder?: string;
        searchable?: boolean;
    }>(),
    {
        search: '',
        searchPlaceholder: 'Search this table',
        searchable: true,
    },
);

const emit = defineEmits<{
    (e: 'update:search', value: string): void;
}>();
</script>

<template>
    <section
        class="rounded-[6px] border border-border bg-card shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
    >
        <!-- Toolbar -->
        <div
            v-if="
                searchable || $slots['toolbar-left'] || $slots['toolbar-right']
            "
            class="flex flex-col gap-3 px-5 pt-5 pb-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-wrap items-center gap-3">
                <div v-if="searchable" class="flex items-center gap-2.5">
                    <Search class="size-4.5 shrink-0 text-card-foreground" />
                    <div class="relative">
                        <input
                            :value="search"
                            type="text"
                            :placeholder="searchPlaceholder"
                            class="h-[32px] w-full rounded-[4px] border border-[#dcdfe6] bg-card px-3 pr-7 text-[13px] text-[#606266] placeholder:text-[#909399] focus:border-[#f08109] focus:outline-none sm:w-[220px] dark:border-input dark:text-foreground"
                            @input="
                                emit(
                                    'update:search',
                                    ($event.target as HTMLInputElement).value,
                                )
                            "
                        />
                        <button
                            v-if="search"
                            type="button"
                            aria-label="Clear search"
                            class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer text-[#909399] hover:text-card-foreground"
                            @click="emit('update:search', '')"
                        >
                            <X class="size-3.5" />
                        </button>
                    </div>
                </div>

                <slot name="toolbar-left" />
            </div>

            <div
                v-if="$slots['toolbar-right']"
                class="flex flex-wrap items-center gap-2"
            >
                <slot name="toolbar-right" />
            </div>
        </div>

        <!-- Table Content -->
        <div class="overflow-x-auto">
            <slot />
        </div>

        <!-- Pagination / Footer -->
        <div
            v-if="$slots.footer"
            class="border-t border-[#ebeef5] px-5 py-3.5 dark:border-border"
        >
            <slot name="footer" />
        </div>
    </section>
</template>
