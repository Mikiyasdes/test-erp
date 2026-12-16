<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name || 'MiniERP';
</script>

<template>
    <div class="flex flex-col items-center justify-center leading-none">
        <div class="flex items-center gap-1.5">
            <AppLogoIcon class="size-6 text-[#f08109]" />
            <span
                class="text-[15px] font-black tracking-tight text-card-foreground uppercase"
            >
                {{ String(name).slice(0, 10) }}
            </span>
        </div>
        <span
            class="mt-0.5 text-[9px] font-bold tracking-[0.14em] text-muted-foreground uppercase"
        >
            Enterprise
        </span>
    </div>
</template>
