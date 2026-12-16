/**
 * Complete Vue Router 3 route definitions for DrongoERP's resources/src/router.js.
 * Covers all MiniBiz Accounting modules (Core Ledger, Fiscal Calendar, Tax Setup,
 * Financial Reports, and all 6 Multi-Currency/Multi-Tax Voucher workflows).
 */

export default [
    {
        path: 'chart_of_accounts',
        name: 'accounting_chart_of_accounts',
        component: function () {
            return import('./views/app/pages/accounting/chart_of_accounts.vue');
        },
    },
    {
        path: 'fiscal_years',
        name: 'accounting_fiscal_years',
        component: function () {
            return import('./views/app/pages/accounting/fiscal_years.vue');
        },
    },
    {
        path: 'accounting_periods',
        name: 'accounting_periods',
        component: function () {
            return import('./views/app/pages/accounting/accounting_periods.vue');
        },
    },
    {
        path: 'taxes',
        name: 'accounting_taxes',
        component: function () {
            return import('./views/app/pages/accounting/taxes.vue');
        },
    },
    {
        path: 'journal_entries',
        name: 'accounting_journal_entries',
        component: function () {
            return import('./views/app/pages/accounting/journal_entries.vue');
        },
    },
    {
        path: 'journal_entries/:id/edit',
        name: 'accounting_journal_entry_edit',
        props: true,
        component: function () {
            return import('./views/app/pages/accounting/journal_entry_edit.vue');
        },
    },
    {
        path: 'journal_entries/:id',
        name: 'accounting_journal_entry_show',
        props: true,
        component: function () {
            return import('./views/app/pages/accounting/journal_entry_show.vue');
        },
    },
    {
        path: 'general_ledger',
        name: 'accounting_general_ledger',
        component: function () {
            return import('./views/app/pages/accounting/general_ledger.vue');
        },
    },
    {
        path: 'trial_balance',
        name: 'accounting_trial_balance',
        component: function () {
            return import('./views/app/pages/accounting/trial_balance.vue');
        },
    },
    {
        path: 'balance_sheet',
        name: 'accounting_balance_sheet',
        component: function () {
            return import('./views/app/pages/accounting/balance_sheet.vue');
        },
    },
    {
        path: 'income_statement',
        name: 'accounting_income_statement',
        component: function () {
            return import('./views/app/pages/accounting/income_statement.vue');
        },
    },
    {
        path: 'vouchers/journal_voucher/create',
        name: 'accounting_journal_voucher_create',
        component: function () {
            return import('./views/app/pages/accounting/vouchers/JournalVoucherCreate.vue');
        },
    },
    {
        path: 'vouchers/:voucherType',
        name: 'accounting_vouchers_index',
        props: true,
        component: function () {
            return import('./views/app/pages/accounting/vouchers/VoucherIndex.vue');
        },
    },
    {
        path: 'vouchers/:voucherType/create',
        name: 'accounting_vouchers_create',
        props: true,
        component: function () {
            return import('./views/app/pages/accounting/vouchers/SingleVoucherCreate.vue');
        },
    },
    {
        path: 'vouchers/:voucherType/:id',
        name: 'accounting_vouchers_show',
        props: true,
        component: function () {
            return import('./views/app/pages/accounting/vouchers/VoucherShow.vue');
        },
    },
];
