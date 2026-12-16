<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';

export interface DrongoBreadcrumb {
    title: string;
    href?: NonNullable<InertiaLinkProps['href']>;
}

defineProps<{
    title: string;
    breadcrumbs?: DrongoBreadcrumb[];
}>();
</script>

<template>
    <div
        class="mb-5 flex flex-col gap-3 border-b border-[#d1d5db]/80 pb-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-border"
    >
        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <h1
                class="text-[24px] leading-tight font-medium text-card-foreground"
            >
                {{ title }}
            </h1>

            <nav
                v-if="breadcrumbs && breadcrumbs.length > 0"
                aria-label="Breadcrumb"
                class="flex flex-wrap items-center gap-2 text-[13px]"
            >
                <template
                    v-for="(crumb, index) in breadcrumbs"
                    :key="crumb.title"
                >
                    <span v-if="index > 0" class="text-[#909399]">|</span>
                    <Link
                        v-if="crumb.href && index < breadcrumbs.length - 1"
                        :href="crumb.href"
                        class="text-card-foreground transition-colors hover:text-[#f08109]"
                    >
                        {{ crumb.title }}
                    </Link>
                    <span
                        v-else
                        class="text-[#4b5563] dark:text-muted-foreground"
                    >
                        {{ crumb.title }}
                    </span>
                </template>
            </nav>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
