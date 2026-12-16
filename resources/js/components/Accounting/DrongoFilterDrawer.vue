<script setup lang="ts">
import { Filter, RotateCcw, X } from '@lucide/vue';
import { onMounted, onUnmounted } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title?: string;
    }>(),
    {
        title: 'Filter',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'apply'): void;
    (e: 'reset'): void;
}>();

function handleKeydown(e: KeyboardEvent) {
    if (e.key === 'Escape' && props.open) {
        emit('close');
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-50">
            <div class="fixed inset-0 bg-black/25" @click="emit('close')" />
            <aside
                role="dialog"
                aria-modal="true"
                class="fixed top-0 right-0 bottom-0 flex w-[320px] max-w-full flex-col bg-card shadow-[0_0.5rem_1rem_rgba(0,0,0,0.15)]"
            >
                <!-- Header: X on left, bold Filter title on right (matching DrongoERP #sidebar-right) -->
                <div
                    class="flex items-center justify-between border-b border-border px-5 py-4"
                >
                    <button
                        type="button"
                        aria-label="Close filter drawer"
                        class="flex size-7 cursor-pointer items-center justify-center rounded-[4px] text-[#606266] hover:bg-muted hover:text-card-foreground"
                        @click="emit('close')"
                    >
                        <X class="size-4.5" />
                    </button>
                    <h2 class="text-[19px] font-bold text-card-foreground">
                        {{ title }}
                    </h2>
                </div>

                <!-- Fields -->
                <div class="flex-1 space-y-4 overflow-y-auto px-5 py-5">
                    <slot />

                    <!-- Action row matching DrongoERP -->
                    <div class="grid grid-cols-2 gap-3 pt-2">
                        <button
                            type="button"
                            class="inline-flex h-[36px] cursor-pointer items-center justify-center gap-1.5 rounded-[4px] bg-[#f08109] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#d97307]"
                            @click="emit('apply')"
                        >
                            <Filter class="size-3.5" />
                            <span>Filter</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex h-[36px] cursor-pointer items-center justify-center gap-1.5 rounded-[4px] bg-[#ef4444] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#dc2626]"
                            @click="emit('reset')"
                        >
                            <RotateCcw class="size-3.5" />
                            <span>Reset</span>
                        </button>
                    </div>
                </div>
            </aside>
        </div>
    </Teleport>
</template>
