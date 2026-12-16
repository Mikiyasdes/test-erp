<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BookMarked,
    BookOpenText,
    BookText,
    FolderTree,
    LayoutGrid,
    Maximize2,
    Menu,
    Minimize2,
    Percent,
    Plus,
    Scale,
    Search,
    Settings,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import accountsRoutes from '@/routes/accounts';
import generalLedgerRoutes from '@/routes/general-ledger';
import journalEntriesRoutes from '@/routes/journal-entries';
import { edit as profileEdit } from '@/routes/profile';
import trialBalanceRoutes from '@/routes/trial-balance';

const emit = defineEmits<{
    (e: 'toggleSidebar'): void;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const { getInitials } = useInitials();

const isFullscreen = ref(false);
const searchQuery = ref('');
const searchFocused = ref(false);
const searchInputRef = ref<HTMLInputElement | null>(null);

const searchableLinks = [
    {
        title: 'Dashboard',
        section: 'Workspace',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Chart of Accounts',
        section: 'Accounting',
        href: accountsRoutes.index(),
        icon: FolderTree,
    },
    {
        title: 'Journal Entries',
        section: 'Accounting',
        href: journalEntriesRoutes.index(),
        icon: BookOpenText,
    },
    {
        title: 'Journal Vouchers',
        section: 'Accounting',
        href: '/journal-vouchers',
        icon: BookText,
    },
    {
        title: 'New Journal Voucher',
        section: 'Accounting',
        href: '/journal-vouchers/create',
        icon: Plus,
    },
    {
        title: 'General Ledger',
        section: 'Accounting',
        href: generalLedgerRoutes.index(),
        icon: BookMarked,
    },
    {
        title: 'Trial Balance',
        section: 'Accounting',
        href: trialBalanceRoutes.index(),
        icon: Scale,
    },
    {
        title: 'Tax Configuration',
        section: 'Accounting',
        href: '/taxes',
        icon: Percent,
    },
    {
        title: 'Profile Settings',
        section: 'Settings',
        href: profileEdit(),
        icon: Settings,
    },
];

const filteredSearchLinks = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) {
        return searchableLinks;
    }

    return searchableLinks.filter(
        (item) =>
            item.title.toLowerCase().includes(q) ||
            item.section.toLowerCase().includes(q),
    );
});

function navigateFromSearch(href: string | { url: string }) {
    searchFocused.value = false;
    searchQuery.value = '';
    const target = typeof href === 'string' ? href : href.url;
    router.visit(target);
}

function handleSearchBlur() {
    window.setTimeout(() => {
        searchFocused.value = false;
    }, 150);
}

function toggleFullscreen() {
    if (typeof document === 'undefined') {
        return;
    }

    if (!document.fullscreenElement) {
        void document.documentElement.requestFullscreen?.();
        isFullscreen.value = true;
    } else {
        void document.exitFullscreen?.();
        isFullscreen.value = false;
    }
}

function handleKeydown(e: KeyboardEvent) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        searchInputRef.value?.focus();
    } else if (e.key === 'Escape' && searchFocused.value) {
        searchFocused.value = false;
        searchInputRef.value?.blur();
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
    <header
        class="fixed top-0 right-0 left-0 z-40 flex h-[72px] items-center justify-between border-b border-border/70 bg-card pr-4 shadow-[0_1px_15px_rgba(0,0,0,0.04),0_1px_6px_rgba(0,0,0,0.04)] sm:pr-6"
    >
        <!-- Left Cluster: Brand Logo (120px rail align) + Hamburger + Quick Add -->
        <div class="flex items-center gap-3">
            <Link
                :href="dashboard()"
                class="flex h-[72px] w-[104px] shrink-0 items-center justify-center sm:w-[120px]"
            >
                <AppLogo />
            </Link>

            <button
                type="button"
                aria-label="Toggle sidebar"
                class="flex size-9 cursor-pointer items-center justify-center rounded-[4px] text-card-foreground transition-colors hover:bg-muted"
                @click="emit('toggleSidebar')"
            >
                <Menu class="size-5 stroke-[1.75]" />
            </button>

            <!-- Quick-Add + Circle Button -->
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <button
                        type="button"
                        aria-label="Quick create"
                        class="flex size-7 cursor-pointer items-center justify-center rounded-full border-[1.5px] border-card-foreground text-card-foreground transition-colors hover:border-[#f08109] hover:text-[#f08109]"
                    >
                        <Plus class="size-4 stroke-[2]" />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-52 rounded-[4px]">
                    <DropdownMenuLabel
                        class="text-xs font-semibold text-muted-foreground"
                    >
                        Quick Actions
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem as-child>
                        <Link
                            href="/journal-vouchers/create"
                            class="flex cursor-pointer items-center gap-2 text-[13px]"
                        >
                            <BookText class="size-4 text-[#f08109]" />
                            <span>New Journal Voucher</span>
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem as-child>
                        <Link
                            :href="accountsRoutes.index()"
                            class="flex cursor-pointer items-center gap-2 text-[13px]"
                        >
                            <FolderTree class="size-4 text-[#3b82f6]" />
                            <span>Chart of Accounts</span>
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem as-child>
                        <Link
                            :href="trialBalanceRoutes.index()"
                            class="flex cursor-pointer items-center gap-2 text-[13px]"
                        >
                            <Scale class="size-4 text-[#10b981]" />
                            <span>Trial Balance</span>
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem as-child>
                        <Link
                            href="/taxes"
                            class="flex cursor-pointer items-center gap-2 text-[13px]"
                        >
                            <Percent class="size-4 text-[#f08109]" />
                            <span>Tax Configuration</span>
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <!-- Center Cluster: Global Search Input with Shortcut Pill -->
        <div class="relative hidden w-[260px] md:block lg:w-[300px]">
            <div
                class="flex h-[40px] items-center rounded-[4px] border border-[#cccccc] bg-card px-3 transition-colors focus-within:border-[#f08109] dark:border-input"
            >
                <Search class="mr-2 size-4 shrink-0 text-muted-foreground" />
                <input
                    ref="searchInputRef"
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search ERP modules..."
                    class="w-full bg-transparent text-[13px] text-foreground placeholder:text-[#909399] focus:outline-none"
                    @focus="searchFocused = true"
                    @blur="handleSearchBlur"
                />
                <kbd
                    class="ml-2 shrink-0 rounded-[4px] bg-[#f1f1f1] px-2 py-0.5 font-sans text-[11px] font-medium text-[#555555] dark:bg-muted dark:text-muted-foreground"
                >
                    ⌘ + K
                </kbd>
            </div>

            <div
                v-if="searchFocused"
                class="absolute top-[44px] right-0 left-0 z-50 max-h-72 overflow-y-auto rounded-[4px] border border-border bg-card py-1.5 shadow-[0_0.5rem_1rem_rgba(0,0,0,0.15)]"
            >
                <div
                    v-if="filteredSearchLinks.length === 0"
                    class="px-4 py-3 text-center text-[13px] text-[#909399]"
                >
                    No matching modules
                </div>
                <button
                    v-for="item in filteredSearchLinks"
                    :key="item.title"
                    type="button"
                    class="flex w-full cursor-pointer items-center justify-between px-3.5 py-2 text-left text-[13px] transition-colors hover:bg-[#f3f4f6] dark:hover:bg-muted"
                    @mousedown.prevent="navigateFromSearch(item.href)"
                >
                    <span
                        class="flex items-center gap-2.5 text-card-foreground"
                    >
                        <component
                            :is="item.icon"
                            class="size-4 text-[#f08109]"
                        />
                        <span>{{ item.title }}</span>
                    </span>
                    <span class="text-[11px] text-[#909399]">{{
                        item.section
                    }}</span>
                </button>
            </div>
        </div>

        <!-- Right Cluster: Primary Outline CTA + Fullscreen + User Avatar -->
        <div class="flex items-center gap-2.5 sm:gap-3">
            <Link
                href="/journal-vouchers/create"
                class="inline-flex h-[37px] items-center gap-1.5 rounded-[4px] border-[1.5px] border-[#f08109] px-4 text-[13px] font-medium text-[#f08109] transition-colors hover:bg-[#f08109] hover:text-white"
            >
                <Plus class="size-3.5 stroke-[2.2]" />
                <span class="hidden sm:inline">Journal Voucher</span>
                <span class="sm:hidden">Voucher</span>
            </Link>

            <button
                type="button"
                aria-label="Toggle fullscreen"
                class="hidden size-9 cursor-pointer items-center justify-center rounded-[4px] text-card-foreground transition-colors hover:bg-muted sm:flex"
                @click="toggleFullscreen"
            >
                <Minimize2 v-if="isFullscreen" class="size-4.5 stroke-[1.75]" />
                <Maximize2 v-else class="size-4.5 stroke-[1.75]" />
            </button>

            <DropdownMenu v-if="user">
                <DropdownMenuTrigger as-child>
                    <button
                        type="button"
                        aria-label="User menu"
                        class="flex cursor-pointer items-center rounded-full ring-offset-background transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#f08109]"
                        data-test="header-user-button"
                    >
                        <Avatar class="size-9 border border-border">
                            <AvatarImage
                                v-if="user.avatar"
                                :src="user.avatar"
                                :alt="user.name"
                            />
                            <AvatarFallback
                                class="bg-[#fff7ed] text-xs font-bold text-[#f08109]"
                            >
                                {{ getInitials(user.name) }}
                            </AvatarFallback>
                        </Avatar>
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56 rounded-[4px]">
                    <UserMenuContent :user="user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </header>
</template>
