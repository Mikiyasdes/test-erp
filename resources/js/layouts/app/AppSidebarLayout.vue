
<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const desktopOpen = ref<boolean>(page.props.sidebarOpen ?? true);
const mobileOpen = ref<boolean>(false);

function toggleSidebar() {
    if (typeof window !== 'undefined' && window.innerWidth < 768) {
        mobileOpen.value = !mobileOpen.value;
        return;
    }

    desktopOpen.value = !desktopOpen.value;

    if (typeof document !== 'undefined') {
        document.cookie = `sidebar_state=${desktopOpen.value}; path=/; max-age=${60 * 60 * 24 * 7}; SameSite=Lax`;
    }
}

let removeNavigateListener: (() => void) | null = null;

onMounted(() => {
    removeNavigateListener = router.on('navigate', () => {
        mobileOpen.value = false;
    });
});

onUnmounted(() => {
    removeNavigateListener?.();
});
</script>

<template>
    <div class="min-h-screen bg-background text-foreground">
        <AppSidebarHeader @toggle-sidebar="toggleSidebar" />

        <AppSidebar
            :desktop-open="desktopOpen"
            :mobile-open="mobileOpen"
            @close-mobile="mobileOpen = false"
        />

        <div
            class="flex min-h-screen flex-col pt-[72px] transition-[padding] duration-200 ease-out"
            :class="desktopOpen ? 'md:pl-[120px]' : 'md:pl-0'"
        >
            <main class="w-full min-w-0 flex-1 px-4 py-5 sm:px-7 sm:py-6">
                <!-- Fallback inline DrongoERP breadcrumb header -->
                <div
                    v-if="breadcrumbs && breadcrumbs.length > 0"
                    class="mb-5 flex flex-wrap items-baseline gap-3 border-b border-[#d1d5db]/80 pb-3.5 dark:border-border"
                >
                    <h1
                        class="text-[24px] leading-none font-medium text-card-foreground"
                    >
                        {{ breadcrumbs[breadcrumbs.length - 1].title }}
                    </h1>

                    <nav
                        aria-label="Breadcrumb"
                        class="flex items-center gap-2 text-[13px]"
                    >
                        <template
                            v-for="(item, idx) in breadcrumbs"
                            :key="item.title"
                        >
                            <span v-if="idx > 0" class="text-[#909399]">
                                |
                            </span>

                            <Link
                                v-if="idx < breadcrumbs.length - 1"
                                :href="item.href"
                                class="text-card-foreground transition-colors hover:text-[#f08109]"
                            >
                                {{ item.title }}
                            </Link>

                            <span
                                v-else
                                class="text-[#4b5563] dark:text-muted-foreground"
                            >
                                {{ item.title }}
                            </span>
                        </template>
                    </nav>
                </div>

                <slot />
            </main>

            <footer class="px-4 pb-5 sm:px-7">
                <div
                    class="flex flex-col justify-between gap-2 rounded-lg border border-border/70 bg-[#e5e7eb]/65 px-5 py-3.5 text-[12px] text-[#4b5563] sm:flex-row sm:items-center dark:bg-card dark:text-muted-foreground"
                >
                    <span class="font-semibold text-card-foreground">
                        {{ page.props.name || 'Mini-Biz ERP' }} — Accounting
                        Module
                    </span>

                    <span>
                        Double-Entry Financial Management System
                    </span>
                </div>
            </footer>
        </div>

        <Toaster />
    </div>
</template>
