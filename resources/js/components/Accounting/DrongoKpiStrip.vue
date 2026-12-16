<script setup lang="ts">
import type { Component } from 'vue';

export type KpiTone = 'default' | 'success' | 'danger' | 'primary' | 'info';

export interface KpiItem {
    label: string;
    value: string | number;
    prefix?: string;
    suffix?: string;
    tone?: KpiTone;
    valueTone?: KpiTone;
    icon?: Component;
}

defineProps<{
    items: KpiItem[];
}>();

function labelToneClass(tone: KpiTone = 'default'): string {
    switch (tone) {
        case 'success':
            return 'text-[#10b981]';
        case 'danger':
            return 'text-[#ef4444]';
        case 'primary':
            return 'text-[#f08109]';
        case 'info':
            return 'text-[#3b82f6]';
        default:
            return 'text-card-foreground';
    }
}

function valueToneClass(tone: KpiTone = 'default'): string {
    switch (tone) {
        case 'success':
            return 'text-[#10b981]';
        case 'danger':
            return 'text-[#ef4444]';
        case 'primary':
            return 'text-[#f08109]';
        case 'info':
            return 'text-[#3b82f6]';
        default:
            return 'text-card-foreground';
    }
}
</script>

<template>
    <div
        class="mb-5 rounded-[6px] border border-border bg-card shadow-[0_2px_6px_-1px_rgba(0,0,0,0.06),0_1px_4px_-1px_rgba(0,0,0,0.04)]"
    >
        <div
            class="grid divide-y divide-border md:divide-x md:divide-y-0"
            :class="
                items.length === 2
                    ? 'md:grid-cols-2'
                    : items.length >= 4
                      ? 'md:grid-cols-4'
                      : 'md:grid-cols-3'
            "
        >
            <div
                v-for="item in items"
                :key="item.label"
                class="flex items-center justify-center gap-4 px-5 py-4"
            >
                <component
                    :is="item.icon"
                    v-if="item.icon"
                    class="size-5 shrink-0 stroke-[1.75]"
                    :class="labelToneClass(item.tone)"
                />
                <div class="min-w-0">
                    <div
                        class="text-[12px] font-semibold"
                        :class="labelToneClass(item.tone)"
                    >
                        {{ item.label }}
                    </div>
                    <div
                        class="mt-0.5 flex items-baseline gap-1.5 text-[21px] leading-tight font-medium tabular-nums sm:text-[23px]"
                    >
                        <span
                            v-if="item.prefix"
                            class="text-[16px] font-normal text-card-foreground"
                        >
                            {{ item.prefix }}
                        </span>
                        <span
                            :class="valueToneClass(item.valueTone ?? 'default')"
                        >
                            {{ item.value }}
                        </span>
                        <span
                            v-if="item.suffix"
                            class="text-[13px] font-normal text-[#606266] dark:text-muted-foreground"
                        >
                            {{ item.suffix }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
