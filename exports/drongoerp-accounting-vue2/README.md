# DrongoERP Vue 2.7 + Laravel Mix 6 Accounting Frontend Package

This export contains the downgraded **Vue 2.7 / Plain ES6 JS / BootstrapVue 4 / `vue-select` / `axios` / `vue-router` 3** frontend modules and calculation engines ported from **MiniBiz ERP** (`C:\dev\mini-biz-erp`), leaving MiniBiz's live Laravel 13 + Vue 3 app untouched.

---

## Stack Alignment (`DrongoERP/package.json`)
- **Zero new npm packages required:** Uses DrongoERP's existing `vue@^2.7.16`, `bootstrap@^4.5.3`, `bootstrap-vue@^2.23.1`, `vue-select@^3.20.3`, `vue-router@^3.6.5`, `axios@^0.19.2`, and `vue-sweetalert2@^3.0.8`.
- **Node 14 / Mix 6 safe:** Replaced all TypeScript annotations, `<script setup>`, Inertia (`useForm`, `Link`), Tailwind utility classes, `@lucide/vue`, `reka-ui`, optional chaining (`?.`), nullish coalescing (`??`), and `0n`/`10n` BigInt literals with ES2018-safe Vue 2 Options API and `BigInt(...)` constructor calls.
- **DrongoERP Visual Tokens Preserved:** Primary `#f08109`, Success `#10b981`, Danger `#ef4444`, Info `#3b82f6`, Warning `#f59e0b`, `#05070b` headings, `#ededed` searchable selects, `#f3f4f6` modal/form inputs, and inline header breadcrumbs.

---

## Exported File Map (Ready for `DrongoERP/resources/src/`)

### 1. Calculation & Formatting Utilities (`resources/src/utils/`)
- `decimalMoney.js` — Fixed-point `BigInt` math (`INTERNAL_SCALE = 8`, `HALF_UP` rounding) matching backend `Money.php`.
- `taxCalculator.js` — Live per-line and aggregated tax breakdown (`VAT 0%`, `VAT 15%`, `WHT 3%`, `WHT 30%`, `Excise` manual amount, and itemized `tax_breakdown` grouped by `tax_id`).
- `accountingFormat.js` — `en-ET` 2-decimal number formatting and UTC date formatting.

### 2. API Adapter (`resources/src/services/`)
- `accountingService.js` — Centralizes all `axios` endpoints (`accounts`, `accounts/import`, `accounts/import-template`, `fiscal-years`, `accounting-periods`, `taxes`, `income-statement`, `balance-sheet`, `general-ledger`, `trial-balance`, `journal-entries`, `payment-vouchers`, `cash-payment-vouchers`, `petty-cash-payment-vouchers`, `cash-receipt-vouchers`, `cash-sales-invoices`, `journal-vouchers`). Adjust URL prefixes or Axios base URL if needed when backend routes are wired.

### 3. Reusable Accounting Components (`resources/src/components/accounting/`)
- `AccountTreeRow.vue` — Recursive collapsible row renderer for Chart of Accounts tree.
- `CurrencyExchangeFields.vue` — Searchable `v-select` currency dropdown; hides rate input on `ETB` and shows `1 CCY = ? ETB` on foreign currencies.
- `TaxMultiSelect.vue` — Multi-tax tag chip selector with duplicate prevention, inline manual Excise input, and `disabledCodes` support (blocking Input VAT / Excise on payable settlement lines).
- `VoucherCalculationSummary.vue` — Live calculation card showing Base, separate per-tax rows, Total Tax, Net Payable/Receivable, and ETB Equivalent.
- `VoucherShowTaxSummary.vue` — Read-only itemized tax breakdown card for Voucher and Journal Entry detail views.
- `AccountReportRows.vue` — Recursive hierarchical table rows for nested Balance Sheet and Income Statement trees.

### 4. Complete Accounting Pages (`resources/src/views/app/pages/accounting/`)
- `chart_of_accounts.vue` — CoA hierarchy tree, Search/Type filter, Create Account modal (including `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`), and 10-col CSV import & template modal.
- `fiscal_years.vue` — Fiscal Year listing, KPIs, Create `b-modal`, Open/Close lifecycle.
- `accounting_periods.vue` — Monthly periods list, Fiscal Year `v-select` filter, Close period control.
- `taxes.vue` — Tax definition table with inline `input_account_id` / `output_account_id` `v-select` mappings, `Setup Default Tax Accounts`, and Custom Tax creation modal.
- `journal_entries.vue`, `journal_entry_show.vue`, `journal_entry_edit.vue` — Journal Entries with Tax Filter (`tax_id`), `applied_taxes` badges, itemized `VoucherShowTaxSummary`, Draft-only edit, Post, and Reverse actions.
- `general_ledger.vue` — Single Account & All Accounts (paginated) General Ledger with `tax_id` filter and per-account ETB running balances.
- `trial_balance.vue` — As-of-date Trial Balance with Balanced/Not Balanced status & totals.
- `balance_sheet.vue` — Hierarchical Assets, Liabilities, Equity + Unclosed Current Year Earnings Balance Sheet.
- `income_statement.vue` — Profit & Loss report (`start_date`..`end_date`), KPI strip, and Revenue/Expense trees.
- `vouchers/VoucherIndex.vue` — Shared paginated list supporting all 6 voucher types (`payment_voucher`, `cash_payment_voucher`, `petty_cash_payment_voucher`, `cash_receipt_voucher`, `cash_sales_invoice`, `journal_voucher`).
- `vouchers/SingleVoucherCreate.vue` — Reusable multi-currency + multi-tax creation form supporting all 5 single-amount vouchers (`PV`, `CPV`, `PCPV`, `CRV`, `CSI`).
- `vouchers/JournalVoucherCreate.vue` — Dual-sided multi-currency + per-line multi-tax Journal Voucher creator (`debit XOR credit`, live ETB balancing, `cash_flow_activity`, payable debit guard).
- `vouchers/VoucherShow.vue` — Voucher detail view with itemized tax summary, Post action, and generated Journal Entry reference.

### 5. Router Fragment
- `router.accounting.example.js` — Complete Vue Router 3 child routes for `/app/accounting/...`.
