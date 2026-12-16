<script setup lang="ts">
import { computed } from 'vue';

export type BadgeVariant =
    | 'success'
    | 'warning'
    | 'danger'
    | 'info'
    | 'neutral';

const props = withDefaults(
    defineProps<{
        variant?: BadgeVariant;
        solid?: boolean;
    }>(),
    {
        variant: 'neutral',
        solid: false,
    },
);

const badgeClasses = computed(() => {
    if (props.solid) {
        switch (props.variant) {
            case 'success':
                return 'border-[#10b981] bg-[#10b981] text-white';
            case 'warning':
                return 'border-[#f59e0b] bg-[#f59e0b] text-white';
            case 'danger':
                return 'border-[#ef4444] bg-[#ef4444] text-white';
            case 'info':
                return 'border-[#3b82f6] bg-[#3b82f6] text-white';
            default:
                return 'border-[#606266] bg-[#606266] text-white';
        }
    }

    switch (props.variant) {
        case 'success':
            return 'border-[#10b981] bg-[#10b981]/5 text-[#10b981]';
        case 'warning':
            return 'border-[#f59e0b] bg-[#f59e0b]/5 text-[#d97706] dark:text-[#fbbf24]';
        case 'danger':
            return 'border-[#ef4444] bg-[#ef4444]/5 text-[#ef4444]';
        case 'info':
            return 'border-[#3b82f6] bg-[#3b82f6]/5 text-[#3b82f6]';
        default:
            return 'border-[#d1d5db] bg-transparent text-[#606266] dark:border-border dark:text-muted-foreground';
    }
});
</script>

<template>
    <span
        class="inline-flex items-center rounded-[4px] border px-2.5 py-1 text-[11px] leading-none font-semibold whitespace-nowrap"
        :class="badgeClasses"
    >
        <slot />
    </span>
</template>
