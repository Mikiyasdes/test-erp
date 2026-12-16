
<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BookMarked,
    BookOpenText,
    BookText,
    CalendarDays,
    ChevronDown,
    ChevronRight,
    FolderTree,
    Landmark,
    LayoutGrid,
    Percent,
    Receipt,
    Scale,
    TrendingUp,
    Wallet,
    Settings,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import accountsRoutes from '@/routes/accounts';
import generalLedgerRoutes from '@/routes/general-ledger';
import journalEntriesRoutes from '@/routes/journal-entries';
import { edit as profileEdit } from '@/routes/profile';
import trialBalanceRoutes from '@/routes/trial-balance';

const props = defineProps<{
    desktopOpen: boolean;
    mobileOpen: boolean;
}>();

const emit = defineEmits<{
    (e: 'closeMobile'): void;
}>();

const { currentUrl, isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const flyoutOpen = ref(false);
const mobileAccountingExpanded = ref(true);

const accountingSubItems = [
    {
        title: 'Chart of Accounts',
        href: accountsRoutes.index(),
        icon: FolderTree,
        matchPrefix: '/accounts',
    },
    {
    title: 'Balance Sheet',
    href: '/balance-sheet',
    icon: Scale,
    matchPrefix: '/balance-sheet',
},
{
    title: 'Income Statement',
    href: '/income-statement',
    icon: TrendingUp,
    matchPrefix: '/income-statement',
},
    {
    title: 'Fiscal Years',
    href: '/fiscal-years',
    icon: CalendarDays,
    matchPrefix: '/fiscal-years',
},
{
    title: 'Accounting Periods',
    href: '/accounting-periods',
    icon: CalendarDays,
    matchPrefix: '/accounting-periods',
},
    {
    title: 'Journal Voucher',
    href: '/journal-vouchers',
    icon: BookText,
    matchPrefix: '/journal-vouchers',
},
    {
        title: 'Journal Entries',
        href: journalEntriesRoutes.index(),
        icon: BookOpenText,
        matchPrefix: '/journal-entries',
    },
    {
        title: 'Payment Voucher',
        href: '/payment-vouchers',
        icon: Receipt,
        matchPrefix: '/payment-vouchers',
    },
    {
        title: 'Cash Payment Voucher',
        href: '/cash-payment-vouchers',
        icon: Receipt,
        matchPrefix: '/cash-payment-vouchers',
    },
    {
    title: 'Cash Receipt Voucher',
    href: '/cash-receipt-vouchers',
    icon: Receipt,
    matchPrefix: '/cash-receipt-vouchers',
},
{
    title: 'Cash Sales Invoice',
    href: '/cash-sales-invoices',
    icon: Receipt,
    matchPrefix: '/cash-sales-invoices',
},
{
    title: 'Petty Cash Payment Voucher',
    href: '/petty-cash-payment-vouchers',
    icon: Wallet,
    matchPrefix: '/petty-cash-payment-vouchers',
},
    {
        title: 'General Ledger',
        href: generalLedgerRoutes.index(),
        icon: BookMarked,
        matchPrefix: '/general-ledger',
    },
    {
        title: 'Trial Balance',
        href: trialBalanceRoutes.index(),
        icon: Scale,
        matchPrefix: '/trial-balance',
    },
    {
        title: 'Tax Configuration',
        href: '/taxes',
        icon: Percent,
        matchPrefix: '/taxes',
    },
];

const isAccountingActive = computed(() =>
    accountingSubItems.some((item) =>
        currentUrl.value.startsWith(item.matchPrefix),
    ),
);

const isDashboardActive = computed(() => isCurrentUrl(dashboard()));
const isSettingsActive = computed(() => isCurrentOrParentUrl('/settings'));

function isSubItemActive(prefix: string): boolean {
    return currentUrl.value.startsWith(prefix);
}

function toggleAccountingFlyout() {
    flyoutOpen.value = !flyoutOpen.value;
}

function closeFlyout() {
    flyoutOpen.value = false;
}
</script>

<template>
    <!-- Desktop / Tablet Navigation -->
    <div class="hidden md:block" @mouseleave="closeFlyout">
        <!-- Primary Sidebar -->
        <aside
            aria-label="Primary navigation"
            class="fixed top-[72px] bottom-0 left-0 z-30 w-[120px] overflow-y-auto border-r border-sidebar-border bg-sidebar shadow-[0_4px_20px_1px_rgba(0,0,0,0.06),0_1px_4px_rgba(0,0,0,0.08)] transition-transform duration-200 ease-out"
            :class="props.desktopOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <ul class="flex flex-col">
                <!-- Dashboard -->
                <li class="relative border-b border-sidebar-border">
                    <Link
                        :href="dashboard()"
                        class="group relative flex w-full flex-col items-center justify-center gap-2 px-2 py-6 text-center transition-colors"
                        :class="
                            isDashboardActive
                                ? 'text-[#f08109]'
                                : 'text-sidebar-foreground hover:text-[#f08109]'
                        "
                        @mouseenter="closeFlyout"
                    >
                        <span
                            v-if="isDashboardActive"
                            class="absolute top-0 bottom-0 left-0 w-[3.5px] bg-[#f08109]"
                        />
                        <LayoutGrid class="size-6 stroke-[1.6]" />
                        <span class="text-[12px] leading-tight font-normal">
                            Dashboard
                        </span>
                    </Link>
                </li>

                <!-- Accounting -->
                <li
                    class="relative border-b border-sidebar-border"
                    @mouseenter="flyoutOpen = true"
                >
                    <button
                        type="button"
                        class="group relative flex w-full cursor-pointer flex-col items-center justify-center gap-2 px-2 py-6 text-center transition-colors"
                        :class="
                            isAccountingActive || flyoutOpen
                                ? 'text-[#f08109]'
                                : 'text-sidebar-foreground hover:text-[#f08109]'
                        "
                        :aria-expanded="flyoutOpen"
                        @click="toggleAccountingFlyout"
                    >
                        <span
                            v-if="isAccountingActive"
                            class="absolute top-0 bottom-0 left-0 w-[3.5px] bg-[#f08109]"
                        />
                        <Landmark class="size-6 stroke-[1.6]" />
                        <span class="text-[12px] leading-tight font-normal">
                            Accounting
                        </span>
                    </button>
                </li>

                <!-- Settings -->
                <li class="relative border-b border-sidebar-border">
                    <Link
                        :href="profileEdit()"
                        class="group relative flex w-full flex-col items-center justify-center gap-2 px-2 py-6 text-center transition-colors"
                        :class="
                            isSettingsActive
                                ? 'text-[#f08109]'
                                : 'text-sidebar-foreground hover:text-[#f08109]'
                        "
                        @mouseenter="closeFlyout"
                    >
                        <span
                            v-if="isSettingsActive"
                            class="absolute top-0 bottom-0 left-0 w-[3.5px] bg-[#f08109]"
                        />
                        <Settings class="size-6 stroke-[1.6]" />
                        <span class="text-[12px] leading-tight font-normal">
                            Settings
                        </span>
                    </Link>
                </li>
            </ul>
        </aside>

        <!-- Accounting Flyout -->
        <aside
            v-if="props.desktopOpen && flyoutOpen"
            aria-label="Accounting submenu"
            class="fixed top-[72px] bottom-0 left-[120px] z-20 w-[220px] overflow-y-auto border-r border-border bg-sidebar py-4 shadow-[0_4px_20px_1px_rgba(0,0,0,0.08)]"
        >
            <div
                class="px-6 pb-2 text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
            >
                Accounting
            </div>

            <ul class="flex flex-col">
                <li v-for="sub in accountingSubItems" :key="sub.title">
                    <Link
                        :href="sub.href"
                        class="flex items-center gap-3 px-6 py-3 text-[13px] transition-colors"
                        :class="
                            isSubItemActive(sub.matchPrefix)
                                ? 'bg-[#fff7ed] font-semibold text-[#f08109] dark:bg-accent'
                                : 'font-normal text-card-foreground hover:bg-[#f3f4f6] dark:hover:bg-muted'
                        "
                        @click="closeFlyout"
                    >
                        <component
                            :is="sub.icon"
                            class="size-4 shrink-0 stroke-[1.75]"
                        />
                        <span>{{ sub.title }}</span>
                    </Link>
                </li>
            </ul>
        </aside>
    </div>

    <!-- Mobile Navigation -->
    <div v-if="props.mobileOpen" class="md:hidden">
        <div
            class="fixed inset-0 top-[72px] z-40 bg-black/35"
            @click="emit('closeMobile')"
        />

        <aside
            aria-label="Mobile navigation"
            class="fixed top-[72px] bottom-0 left-0 z-50 w-[260px] overflow-y-auto border-r border-border bg-sidebar shadow-xl"
        >
            <ul class="flex flex-col divide-y divide-sidebar-border">
                <!-- Dashboard -->
                <li>
                    <Link
                        :href="dashboard()"
                        class="flex items-center gap-3 px-5 py-4 text-[13px]"
                        :class="
                            isDashboardActive
                                ? 'border-l-[3.5px] border-[#f08109] font-semibold text-[#f08109]'
                                : 'text-sidebar-foreground hover:bg-muted/50'
                        "
                        @click="emit('closeMobile')"
                    >
                        <LayoutGrid class="size-5 stroke-[1.6]" />
                        <span>Dashboard</span>
                    </Link>
                </li>

                <!-- Accounting -->
                <li>
                    <button
                        type="button"
                        class="flex w-full items-center justify-between px-5 py-4 text-left text-[13px]"
                        :class="
                            isAccountingActive
                                ? 'border-l-[3.5px] border-[#f08109] font-semibold text-[#f08109]'
                                : 'text-sidebar-foreground hover:bg-muted/50'
                        "
                        @click="
                            mobileAccountingExpanded = !mobileAccountingExpanded
                        "
                    >
                        <span class="flex items-center gap-3">
                            <Landmark class="size-5 stroke-[1.6]" />
                            <span>Accounting</span>
                        </span>

                        <ChevronDown
                            v-if="mobileAccountingExpanded"
                            class="size-4 text-muted-foreground"
                        />

                        <ChevronRight
                            v-else
                            class="size-4 text-muted-foreground"
                        />
                    </button>

                    <ul
                        v-show="mobileAccountingExpanded"
                        class="border-t border-sidebar-border bg-[#f9fafb] py-1 dark:bg-muted/30"
                    >
                        <li v-for="sub in accountingSubItems" :key="sub.title">
                            <Link
                                :href="sub.href"
                                class="flex items-center gap-3 py-2.5 pr-5 pl-11 text-[13px] transition-colors"
                                :class="
                                    isSubItemActive(sub.matchPrefix)
                                        ? 'font-semibold text-[#f08109]'
                                        : 'text-card-foreground hover:text-[#f08109]'
                                "
                                @click="emit('closeMobile')"
                            >
                                <component
                                    :is="sub.icon"
                                    class="size-4 shrink-0"
                                />
                                <span>{{ sub.title }}</span>
                            </Link>
                        </li>
                    </ul>
                </li>

                <!-- Settings -->
                <li>
                    <Link
                        :href="profileEdit()"
                        class="flex items-center gap-3 px-5 py-4 text-[13px]"
                        :class="
                            isSettingsActive
                                ? 'border-l-[3.5px] border-[#f08109] font-semibold text-[#f08109]'
                                : 'text-sidebar-foreground hover:bg-muted/50'
                        "
                        @click="emit('closeMobile')"
                    >
                        <Settings class="size-5 stroke-[1.6]" />
                        <span>Settings</span>
                    </Link>
                </li>
            </ul>
        </aside>
    </div>
</template>
