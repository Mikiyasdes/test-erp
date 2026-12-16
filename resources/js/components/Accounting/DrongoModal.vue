<script setup lang="ts">
import { X } from '@lucide/vue';
import { onMounted, onUnmounted } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        maxWidthClass?: string;
    }>(),
    {
        maxWidthClass: 'max-w-[780px]',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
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
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/45 p-4 pt-12 sm:pt-16"
            role="dialog"
            aria-modal="true"
            @click.self="emit('close')"
        >
            <div
                class="w-full rounded-[5px] bg-card text-foreground shadow-[0_0.5rem_1rem_rgba(0,0,0,0.15)]"
                :class="maxWidthClass"
            >
                <!-- Header -->
                <div
                    class="flex h-[57px] items-center justify-between border-b border-[#e5e7eb] px-6 dark:border-border"
                >
                    <h2 class="text-[17px] font-medium text-card-foreground">
                        {{ title }}
                    </h2>
                    <button
                        type="button"
                        aria-label="Close modal"
                        class="flex size-8 cursor-pointer items-center justify-center rounded-[4px] text-[#606266] transition-colors hover:bg-muted hover:text-card-foreground"
                        @click="emit('close')"
                    >
                        <X class="size-4.5" />
                    </button>
                </div>

                <!-- Body -->
                <div class="p-6">
                    <slot />
                </div>

                <!-- Optional Footer -->
                <div
                    v-if="$slots.footer"
                    class="flex items-center justify-end gap-2.5 border-t border-[#e5e7eb] px-6 py-4 dark:border-border"
                >
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
