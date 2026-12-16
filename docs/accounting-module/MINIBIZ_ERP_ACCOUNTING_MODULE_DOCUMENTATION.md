# MiniBiz ERP — Accounting Module Complete Technical Documentation & Integration Manual

> **Repository:** `C:\dev\mini-biz-erp`  
> **Consolidated Reference Edition:** Combines all 16 Accounting Module technical guides ([README.md](./README.md) and Chapters 01–15) into one unified, self-contained document.  
> **Stack:** Laravel 13 · PHP 8.5 · MySQL / SQLite · Vue 3 · TypeScript · Inertia.js v3 · Tailwind CSS v4 · Pest  
> **Verified Baseline (`2026-12-14`):** `37` Migrations `Ran` · `92` Routes · `83` Pest Tests (`945` Assertions) Passed · `vue-tsc` `0` Errors

---

## Master Table of Contents

1. **Overview:** [MiniBiz ERP — Accounting Module Technical Documentation & Integration Manual](#minibiz-erp-accounting-module-technical-documentation-integration-manual)
2. **Chapter 01:** [01 — Project Architecture](#01-project-architecture)
3. **Chapter 02:** [02 — Accounting Module Overview](#02-accounting-module-overview)
4. **Chapter 03:** [03 — Database Architecture & Schema Reference](#03-database-architecture-schema-reference)
5. **Chapter 04:** [04 — Eloquent Models & Relationships](#04-eloquent-models-relationships)
6. **Chapter 05:** [05 — Accounting Services & Business Logic](#05-accounting-services-business-logic)
7. **Chapter 06:** [06 — Controllers, Routes & Form Requests](#06-controllers-routes-form-requests)
8. **Chapter 07:** [07 — Frontend Implementation (Vue 3, Inertia v3, TypeScript)](#07-frontend-implementation-vue-3-inertia-v3-typescript)
9. **Chapter 08:** [08 — End-to-End Accounting & ERP Workflows](#08-end-to-end-accounting-erp-workflows)
10. **Chapter 09:** [09 — Terminal Commands & Implementation History](#09-terminal-commands-implementation-history)
11. **Chapter 10:** [10 — Testing & Quality Assurance](#10-testing-quality-assurance)
12. **Chapter 11:** [11 — Guide: Integrating This Accounting Module into an Existing ERP](#11-guide-integrating-this-accounting-module-into-an-existing-erp)
13. **Chapter 12:** [12 — Accounting Rules, Invariants & Technical Enforcement](#12-accounting-rules-invariants-technical-enforcement)
14. **Chapter 13:** [13 — Cash Flow Statement: Current Status & Implementation Blueprint](#13-cash-flow-statement-current-status-implementation-blueprint)
15. **Chapter 14:** [14 — Complete Accounting File Reference Inventory](#14-complete-accounting-file-reference-inventory)
16. **Chapter 15:** [15 — Deployment, Migration & Operational Maintenance](#15-deployment-migration-operational-maintenance)


---

# MiniBiz ERP — Accounting Module Technical Documentation & Integration Manual

> **Repository:** `C:\dev\mini-biz-erp`  
> **Documentation Scope:** Evidence-based technical reference and existing-ERP integration guide covering the MiniBiz ERP Accounting Module in its current state (`2026-12-14`), including Chart of Accounts, Fiscal Years & Accounting Periods, Journal Entries, all six Voucher modules, Multi-Currency & Multi-Tax engine, General Ledger, Trial Balance, Balance Sheet, Income Statement, and the partial Cash Flow Statement groundwork.

---

## 1. Executive Summary & Project Status

MiniBiz ERP is a Laravel 13 + Vue 3 + TypeScript + Inertia.js v3 + Tailwind CSS v4 application backed by MySQL (SQLite `:memory:` in automated tests). Rather than storing raw operational documents directly in financial reports, every financial transaction flows through a **two-layer accounting architecture**:

1. **Operational Document Layer:** Six voucher modules (`PaymentVoucher`, `CashPaymentVoucher`, `JournalVoucher`, `CashReceiptVoucher`, `CashSalesInvoice`, `PettyCashPaymentVoucher`) manage business metadata, foreign-currency inputs, line allocations, and polymorphic per-line taxes (`voucher_line_taxes`).
2. **Double-Entry General Ledger Layer:** Posting any draft voucher invokes `App\Services\Accounting\JournalEntryService` (`create()` followed by `post()`), which converts all values into the base reporting currency (**ETB**), enforces debit = credit equality via `App\Support\Accounting\Money` (BCMath fixed-point arithmetic), attaches the entry to an `open` `FiscalYear` and `open` `AccountingPeriod`, and locks ledger figures for reporting (`GeneralLedgerController`, `TrialBalanceController`, `FinancialReportService`).

### Submodule Implementation Matrix (Verified `2026-12-14`)

| Submodule | Backend | Frontend | Tests | Live Status |
|---|---|---|---|---|
| Chart of Accounts & Hierarchy | `Account`, `AccountService`, `AccountController` | `Accounting/Accounts/Index.vue`, `AccountTree.vue` | `AccountingModuleTest`, `AccountImportTest` | **Implemented & Tested** |
| Account CSV Import & Template | `AccountImportService`, `AccountImportController`, `ImportAccountsRequest` | Modal in `Accounts/Index.vue` | `AccountImportTest` (7 tests) | **Implemented & Tested** |
| Fiscal Years & Monthly Periods | `FiscalYear`, `AccountingPeriod`, `FiscalYearService`, `AccountingPeriodService` | `Accounting/FiscalYears/Index.vue`, `Accounting/AccountingPeriods/Index.vue` | Covered as prerequisite across `BalanceSheetTest`, `IncomeStatementTest`, `AccountingModuleTest`, `VoucherMultiCurrencyAndTaxTest` | **Implemented & Tested** (no dedicated controller validation test suite) |
| Journal Entries (View/Edit/Post) | `JournalEntry`, `JournalEntryLine`, `JournalEntryService`, `JournalEntryController` | `JournalEntries/Index.vue`, `Show.vue`, `Edit.vue` | `AccountingModuleTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** (Note: `reverse()` exists on service only; UI `Edit` button shown on posted entries even though `update()` rejects non-drafts) |
| Payment Voucher (PV) | `PaymentVoucher*`, `PaymentVoucherService`, `PaymentVoucherController` | `PaymentVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `SeparateTaxBreakdownTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Cash Payment Voucher (CPV) | `CashPaymentVoucher*`, `CashPaymentVoucherService`, `CashPaymentVoucherController` | `CashPaymentVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Journal Voucher (JV) | `JournalVoucher*`, `JournalVoucherService`, `JournalVoucherController` | `JournalVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Cash Receipt Voucher (CRV) | `CashReceiptVoucher*`, `CashReceiptVoucherService`, `CashReceiptVoucherController` | `CashReceiptVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Cash Sales Invoice (CSI) | `CashSalesInvoice*`, `CashSalesInvoiceService`, `CashSalesInvoiceController` | `CashSalesInvoices/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Petty Cash Payment Voucher (PCPV) | `PettyCashPaymentVoucher*`, `PettyCashPaymentVoucherService`, `PettyCashPaymentVoucherController` | `PettyCashPaymentVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Multi-Currency (`ETB`, `USD`, `EUR`, `GBP`) | `App\Enums\Currency`, `Currency`, `CurrencyService`, `CurrencySeeder` | `CurrencyExchangeFields.vue`, `decimalMoney.ts` | `MoneyAndCurrencyTest`, `VoucherMultiCurrencyAndTaxTest` | **Implemented & Tested** |
| Multi-Tax & Configuration | `Tax`, `VoucherLineTax`, `TaxCalculationService`, `TaxAccountResolver`, `VoucherTaxPostingHelper`, `TaxConfigurationController` | `Taxes/Index.vue`, `TaxMultiSelect.vue`, `VoucherCalculationSummary.vue`, `VoucherShowTaxSummary.vue`, `taxCalculator.ts` | `TaxCalculationAndSeederTest`, `VoucherMultiCurrencyAndTaxTest`, `SeparateTaxBreakdownTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| General Ledger (Single + All Accounts + Tax Filter) | `GeneralLedgerController` | `Accounting/GeneralLedger/Index.vue` | `AccountingModuleTest`, `GeneralLedgerAllAccountsTest` | **Implemented & Tested** |
| Trial Balance | `TrialBalanceController` | `Accounting/TrialBalance/Index.vue` | `AccountingModuleTest`, `VoucherMultiCurrencyAndTaxTest` | **Implemented & Tested** |
| Balance Sheet | `FinancialReportService::balanceSheet()`, `BalanceSheetController` | `Accounting/BalanceSheet/Index.vue` | `BalanceSheetTest` (3 tests) | **Implemented & Tested** |
| Income Statement | `FinancialReportService::incomeStatement()`, `IncomeStatementController` | `Accounting/IncomeStatement/Index.vue` | `IncomeStatementTest` (3 tests) | **Implemented & Tested** |
| Cash Flow Statement | Account columns + line `cash_flow_activity` columns on 5 tables + import validation + service passthrough | Inputs on `PV`, `CPV`, `CRV`, `JV`, `JE Edit` | `AccountImportTest`, `JournalEntryTaxFilterTest`, `VoucherMultiCurrencyAndTaxTest` (storage/propagation only) | **Partial Infrastructure ONLY — NO report service, controller, route, or UI exists** |

---

## 2. Recommended Reading Order

1. **[01-project-architecture.md](#01-project-architecture)** — Overall MiniBiz ERP stack, Laravel/Inertia/Vue/Wayfinder wiring, authentication, and application layout.
2. **[02-accounting-module-overview.md](#02-accounting-module-overview)** — Submodule map, two-layer ledger philosophy, and how vouchers, taxes, fiscal periods, and reports fit together.
3. **[03-database-schema.md](#03-database-architecture-schema-reference)** — All 29 accounting/supporting migrations (`37` total migrations in project), exact columns, constraints, indexes, and ER diagrams.
4. **[04-models-and-relationships.md](#04-eloquent-models-relationships)** — Eloquent models, traits, casts, scopes, immutability boot guards, and polymorphic relationships.
5. **[05-services-and-business-logic.md](#05-accounting-services-business-logic)** — Deep dive into `JournalEntryService`, `VoucherTaxPostingHelper`, `TaxCalculationService`, `FinancialReportService`, `FiscalYearService`, `AccountImportService`, and `Money`.
6. **[06-controllers-routes-and-requests.md](#06-controllers-routes-form-requests)** — All routes (`routes/web.php`), controllers, Form Requests, and server-side validation rules.
7. **[07-frontend-implementation.md](#07-frontend-implementation-vue-3-inertia-v3-typescript)** — Vue 3 pages, DrongoERP reusable components, `SearchableSelect`, live decimal math (`decimalMoney.ts`, `taxCalculator.ts`), and layout divergence.
8. **[08-accounting-workflows.md](#08-end-to-end-accounting-erp-workflows)** — End-to-end accounting (debit/credit) and software execution flows with Mermaid sequence diagrams.
9. **[09-terminal-commands-and-implementation-history.md](#09-terminal-commands-implementation-history)** — Chronological implementation stages (`2026-12-02` to `2026-12-13`), recovered vs. inferred commands, and missing-git-repo disclosures.
10. **[10-testing-and-quality-assurance.md](#10-testing-quality-assurance)** — Pest test suite (`83` tests / `945` assertions passing), Vue TypeScript checks, fixtures, and coverage gaps.
11. **[11-existing-erp-integration-guide.md](#11-guide-integrating-this-accounting-module-into-an-existing-erp)** — Step-by-step guide to porting and adapting this Accounting Module into another already-existing Laravel/Vue ERP.
12. **[12-accounting-rules-and-design-decisions.md](#12-accounting-rules-invariants-technical-enforcement)** — Financial invariants, why each rule exists, and exact technical enforcement (plus observed inconsistencies).
13. **[13-cash-flow-statement-status-and-implementation.md](#13-cash-flow-statement-current-status-implementation-blueprint)** — Exact audit of what Cash Flow groundwork exists vs. what is missing, and how to build the Indirect Method report.
14. **[14-complete-file-reference.md](#14-complete-accounting-file-reference-inventory)** — Master inventory of every accounting backend file, migration, seeder, Vue component/page, TypeScript utility, and test.
15. **[15-deployment-and-maintenance.md](#15-deployment-migration-operational-maintenance)** — Production/new-machine deployment, seeders, period closing, backups, and operational caveats.

---

## 3. Baseline Verification Snapshot (Observed `2026-12-14`)

- `php artisan migrate:status`: All **37** migrations (`0001_01_01_000000` through `2026_12_13_204444`) show `Ran` across batches `1–29`.
- `php artisan route:list`: **92** routes registered (`routes/web.php` + `routes/settings.php` + framework/Fortify routes).
- `php artisan test`: **83 passed (83 tests, 945 assertions)** using SQLite `:memory:` (`phpunit.xml`).
- `npm run types:check` (`vue-tsc --noEmit`): **0 errors**.


---

# 01 — Project Architecture

> **Related Docs:** [README.md](#minibiz-erp-accounting-module-technical-documentation-integration-manual) · [02-accounting-module-overview.md](#02-accounting-module-overview) · [06-controllers-routes-and-requests.md](#06-controllers-routes-form-requests) · [07-frontend-implementation.md](#07-frontend-implementation-vue-3-inertia-v3-typescript)

---

## 1. Verified Technology Stack

Based on direct inspection of `composer.json`, `package.json`, `vite.config.ts`, `phpstan.neon`, `phpunit.xml`, and `bootstrap/app.php`:

### Backend
- **PHP:** `^8.3` (`composer.json` constraint; developed on Windows with PHP `8.5.12` per project configuration, requires `ext-bcmath` and `ext-pdo_mysql` for MySQL financial operations).
- **Framework:** `laravel/framework` `^13.17` (`Laravel 13`).
- **Authentication & 2FA:** `laravel/fortify` `^1.37.2` (registered via `App\Providers\FortifyServiceProvider`, email verification enforced on `User implements MustVerifyEmail`, rate limiting on `login` and `two-factor`).
- **SSR / Inertia Bridge:** `inertiajs/inertia-laravel` `^3.0` (`App\Http\Middleware\HandleInertiaRequests`).
- **Type-Safe Route Generation:** `laravel/wayfinder` `^0.1.14` + `@laravel/vite-plugin-wayfinder` `^0.1.3` (`formVariants: true` in `vite.config.ts`, generating TypeScript route helpers under `resources/js/routes/` and `resources/js/actions/`).
- **Development / QA Tooling:**
  - `pestphp/pest` `^5.3`
  - `larastan/larastan` `^3.9` (`phpstan.neon`, `level: 7` covering `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/`)
  - `laravel/pint` `^1.27` (`pint.json`)
  - `laravel/tinker` `^3.0`, `laravel/pail` `^1.2.5`, `laravel/boost` `^2.2`, `laravel/sail` `^1.53`, `laravel/chisel` `^0.1.0`, `laravel/pao` `^1.0.6`.

### Frontend
- **UI Framework:** `vue` `^3.5.13` with `<script setup lang="ts">` SFCs.
- **SPA / Protocol:** `@inertiajs/vue3` `^3.0.0`.
- **Styling:** `tailwindcss` `^4.1.1` via `@tailwindcss/vite`, configured for a DrongoERP-inspired visual design system (`#f08109` primary accent, `#10b981` success, `#ef4444` danger, `#3b82f6` info, compact tables, `Drongo*` wrapper components).
- **UI Primitives & Icons:** `reka-ui` `^2.9.8`, `@lucide/vue` `^1.17.0`, `@vueuse/core` `^12.8.2`, `vue-sonner` `^2.0.0`, `class-variance-authority` `^0.7.1`, `clsx`, `tailwind-merge`, `tw-animate-css`.
- **Type Checking & Build Tooling:** `vite-plus` `1.4.0` (`vp dev`, `vp build`, `vp check`), `laravel-vite-plugin` `^3.0.0`, `vue-tsc` `^3.3.13`, `typescript` `^5.2.2`.

### Database Configuration
- **Production / Local Runtime (`config/database.php`):** MySQL (`127.0.0.1:3306`, strict mode `true`, `utf8mb4` / `utf8mb4_unicode_ci`).
- **Automated Test Runtime (`phpunit.xml`):** SQLite `:memory:` (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`). Note that `create_journal_entry_lines_table` only adds MySQL `CHECK` constraints conditionally when `DB::getDriverName() === 'mysql'`.

---

## 2. Directory & Layer Architecture

```text
C:\dev\mini-biz-erp
├── app/
│   ├── Actions/Fortify/                # Starter user registration & password reset
│   ├── Enums/Currency.php              # Backed string enum: ETB, USD, EUR, GBP
│   ├── Http/
│   │   ├── Controllers/Accounting/     # 16 thin controllers orchestrating Inertia/redirects
│   │   ├── Middleware/                 # HandleAppearance, HandleInertiaRequests
│   │   └── Requests/Accounting/        # 9 FormRequests + Concerns/HasCurrencyAndTaxRules
│   ├── Models/
│   │   ├── User.php                    # Authenticatable + MustVerifyEmail + TwoFactorAuthenticatable
│   │   └── Accounting/                 # 19 models + Concerns/HasVoucherTaxes
│   ├── Providers/                      # AppServiceProvider, FortifyServiceProvider
│   └── Support/Accounting/Money.php    # BCMath arbitrary-precision decimal helper (INTERNAL_SCALE=8)
├── bootstrap/app.php                   # Middleware web stack & exception JSON handling
├── database/
│   ├── migrations/                     # 37 migrations (4 framework/auth + 33 accounting)
│   └── seeders/                        # DatabaseSeeder, CurrencySeeder, TaxAccountSeeder
├── resources/js/
│   ├── app.ts                          # createInertiaApp + default AppLayout resolution
│   ├── components/
│   │   ├── AppSidebar.vue              # Fixed dark navigation rail + 15 Accounting menu links
│   │   ├── AppSidebarHeader.vue        # Top fixed header bar (72px height)
│   │   └── Accounting/                 # 13 reusable Accounting & Drongo* UI components
│   ├── layouts/
│   │   ├── AppLayout.vue               # Delegates to layouts/app/AppSidebarLayout.vue
│   │   └── app/AppSidebarLayout.vue    # Shell managing desktopOpen/mobileOpen + fallback breadcrumbs
│   ├── lib/
│   │   ├── accountingFormat.ts         # en-ET number formatting & UTC date formatting
│   │   ├── decimalMoney.ts             # BigInt fixed-point browser math (INTERNAL_SCALE=8)
│   │   ├── flashToast.ts               # Inertia flash.toast -> vue-sonner listener
│   │   └── taxCalculator.ts            # Live browser line & summary tax calculator
│   ├── pages/Accounting/               # 30 Vue pages across 15 accounting folders
│   └── types/accounting.ts             # Shared TS interfaces for Currency, Tax, Breakdowns
├── routes/
│   ├── web.php                         # Root, dashboard, and all Accounting routes
│   └── settings.php                    # User profile, security, appearance routes
└── tests/
    ├── Unit/Accounting/                # MoneyAndCurrencyTest, TaxCalculationAndSeederTest
    └── Feature/Accounting/             # 8 accounting feature test suites
```

---

## 3. High-Level Request & Data Flow

MiniBiz ERP keeps controllers thin and places transactional and accounting invariants inside dedicated services under `App\Services\Accounting\`.

```mermaid
flowchart TB
    User["Authenticated Verified User (Browser)"] -->|Inertia Visit / Form Submit| Routes["routes/web.php (auth, verified)"]
    Routes -->|Optional Validation| FR["FormRequest (app/Http/Requests/Accounting/*)"]
    FR --> Ctrl["Accounting Controller (app/Http/Controllers/Accounting/*)"]
    Routes -->|GET / Simple POST| Ctrl

    Ctrl -->|Read Queries / Paginated Lists| DB[(MySQL / SQLite)]
    Ctrl -->|Writes & Posting| Svc["Domain Service (PV, CPV, CRV, CSI, PCPV, JV, FY, Account)"]

    Svc -->|Prepare & Recalculate Currency + Taxes| TaxHelp["VoucherTaxPostingHelper & TaxCalculationService"]
    TaxHelp --> CurrencySvc["CurrencyService + Money (BCMath)"]
    TaxHelp --> TaxResolver["TaxAccountResolver -> accounts"]

    Svc -->|Post to Ledger| JESvc["JournalEntryService::create() & post()"]
    JESvc -->|Enforce Open Period| FY["FiscalYear & AccountingPeriod"]
    JESvc --> DB

    Ctrl -->|Inertia::render| View["Vue 3 Page + Drongo* Components"]
    View -->|Wayfinder URLs & Props| User
```

---

## 4. Inertia & Layout Integration Mechanics

### Server-Side Shared Props (`App\Http\Middleware\HandleInertiaRequests`)
Every Inertia response receives:
- `name`: `config('app.name')`
- `auth.user`: Authenticated `App\Models\User` instance (or `null`)
- `flash`: `{ success, error }` (lazy closures reading session flash keys)
- `sidebarOpen`: Boolean driven by the `sidebar_state` cookie (`true` unless `'false'`).

> **Important Note on `flashToast.ts` vs Controllers:** `resources/js/lib/flashToast.ts` listens for `flash.toast` (`{ type, message }`), whereas Accounting controllers redirect with `->with('success', '...')`. Pages such as `Accounting/FiscalYears/Index.vue`, `Accounting/AccountingPeriods/Index.vue`, `Accounting/Taxes/Index.vue`, and `Accounting/JournalEntries/Show.vue` render `(page.props.flash as { success?: string })?.success` directly inline rather than relying on `vue-sonner` toast events.

### Client-Side Persistent Layout (`resources/js/app.ts`)
`createInertiaApp` configures a default `layout` callback:
- `'Welcome'` -> `null` (no shell)
- `'auth/*'` -> `AuthLayout`
- `'settings/*'` -> `[AppLayout, SettingsLayout]`
- Everything else (all `Accounting/*` pages) -> `AppLayout` (`resources/js/layouts/AppLayout.vue` -> `AppSidebarLayout.vue`).

Because `AppLayout` is attached automatically by `app.ts`, newer Drongo-styled pages omit `<AppLayout>` inside their template. However, three voucher page groups (`CashReceiptVouchers/*`, `CashSalesInvoices/*`, `PettyCashPaymentVouchers/*`) explicitly wrap their templates in `<AppLayout>`, which results in **nested `AppLayout` wrappers** if rendered via `app.ts`'s default resolver (see [07-frontend-implementation.md](#07-frontend-implementation-vue-3-inertia-v3-typescript)).

### Authentication & Authorization Model
- **Authentication:** Laravel Fortify with email verification (`MustVerifyEmail` on `User`).
- **Route Protection:** Every accounting route in `routes/web.php` sits inside `Route::middleware(['auth', 'verified'])->group(...)`.
- **Authorization Granularity:** There is **no** RBAC, role, permission, or Laravel Policy class anywhere in the Accounting module. Every FormRequest's `authorize()` method returns `true`, and `TaxConfigurationController`, `FiscalYearController`, and `AccountingPeriodController` rely solely on being an authenticated, verified user. Any ERP integration must add its own permission middleware or policies (see [11-existing-erp-integration-guide.md](#11-guide-integrating-this-accounting-module-into-an-existing-erp)).

---

## 5. Sidebar Navigation Structure (`AppSidebar.vue`)

`resources/js/components/AppSidebar.vue` defines an `accountingSubItems` array containing **15 top-level accounting links** inside the collapsible `Accounting` group:

1. Chart of Accounts (`/accounts`)
2. Balance Sheet (`/balance-sheet`)
3. Income Statement (`/income-statement`)
4. Fiscal Years (`/fiscal-years`)
5. Accounting Periods (`/accounting-periods`)
6. Journal Voucher (`/journal-vouchers`)
7. Journal Entries (`/journal-entries`)
8. Payment Voucher (`/payment-vouchers`)
9. Cash Payment Voucher (`/cash-payment-vouchers`)
10. Cash Receipt Voucher (`/cash-receipt-vouchers`)
11. Cash Sales Invoice (`/cash-sales-invoices`)
12. Petty Cash Payment Voucher (`/petty-cash-payment-vouchers`)
13. General Ledger (`/general-ledger`)
14. Trial Balance (`/trial-balance`)
15. Tax Configuration (`/taxes`)

Notice that **Cash Flow Statement** does **not** appear in `AppSidebar.vue` or `routes/web.php`.


---

# 02 — Accounting Module Overview

> **Related Docs:** [01-project-architecture.md](#01-project-architecture) · [03-database-schema.md](#03-database-architecture-schema-reference) · [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [08-accounting-workflows.md](#08-end-to-end-accounting-erp-workflows)

---

## 1. Core Architectural Philosophy

The MiniBiz ERP Accounting Module is designed around **strict separation between operational source documents and the immutable General Ledger**, combined with **single-base-currency ledger reporting (ETB)**:

1. **Chart of Accounts as the Structural Spine:** Every line item on a voucher, tax mapping, or journal entry must reference an active, non-group (`is_group = false`) ledger `Account` classified under one of the five fundamental types (`asset`, `liability`, `equity`, `revenue`, `expense`).
2. **Draft-Then-Post Lifecycle Across Vouchers & Journal Entries:**
   - Creating any of the 6 voucher types saves a `draft` document (no ledger impact yet).
   - Posting the voucher builds balanced ETB journal lines server-side, calls `JournalEntryService::create()` + `JournalEntryService::post()` inside a database transaction (`DB::transaction`), links `journal_entry_id`, and stamps `status = 'posted'`, `posted_by`, and `posted_at`.
3. **Single Posting Gateway (`JournalEntryService`):** No voucher service writes directly to `journal_entries` or `journal_entry_lines`. All postings pass through `JournalEntryService`, guaranteeing uniform entry numbering (`JE-YYYYMM-XXXX`), debit = credit balance checks, active ledger validation, open Fiscal Year & Accounting Period assignment, and BCMath rounding.
4. **Transaction Currency vs. Base Accounting Currency (`ETB`):** Vouchers accept transactions in `ETB`, `USD`, `EUR`, or `GBP` (`App\Enums\Currency`) with an exchange rate (`1 CCY = X ETB`). Operational tables retain both transaction-currency columns and converted `*_etb` columns; the General Ledger (`journal_entry_lines`) records **only ETB** values.

---

## 2. Implemented Submodules Map

| # | Submodule | Business Document / Purpose | Accounting Impact on Post | Key Tables |
|---|---|---|---|---|
| 1 | **Chart of Accounts & CSV Import** | Hierarchical CoA tree, manual creation, bulk 7-col or 10-col CSV upload | Defines valid accounts, hierarchy (`parent_id`), cash equivalents (`is_cash_equivalent`), and cash-flow classifications | `accounts` |
| 2 | **Fiscal Years & Accounting Periods** | Defines fiscal year spans (`draft -> open -> closed`) and auto-generated monthly periods (`open -> closed`) | Mandatory gate: `JournalEntryService::post()` refuses posting unless `entry_date` falls inside an `open` period of an `open` fiscal year | `fiscal_years`, `accounting_periods` |
| 3 | **Tax & Currency Configuration** | Configures active currencies and tax definitions (`vat_0`, `vat_15`, `wht_3`, `wht_30`, `excise`, plus custom taxes) & COA input/output mappings | Resolves ledger accounts for Output/Input VAT, WHT Payable/Receivable, and Excise Expense/Payable | `currencies`, `taxes`, `voucher_line_taxes` |
| 4 | **Payment Voucher (PV)** | Bank/cheque vendor payments (`direct_expense` or `payable_settlement`) | `DR` Expense/Asset/Payable + `DR` Input VAT/Excise; `CR` WHT Payable + `CR` Bank (net ETB) | `payment_vouchers`, `payment_voucher_lines` |
| 5 | **Cash Payment Voucher (CPV)** | Cash-box disbursements (`direct_expense` or `payable_settlement`) | `DR` Expense/Asset/Payable + `DR` Input VAT/Excise; `CR` WHT Payable + `CR` Cash Account (net ETB) | `cash_payment_vouchers`, `cash_payment_voucher_lines` |
| 6 | **Petty Cash Payment Voucher (PCPV)** | Small disbursements strictly from a cash asset fund to **expense** accounts | `DR` Expense lines + `DR` Input VAT/Excise; `CR` WHT Payable + `CR` Petty Cash Account (net ETB) | `petty_cash_payment_vouchers`, `petty_cash_payment_voucher_lines` |
| 7 | **Cash Receipt Voucher (CRV)** | Cash/bank inflows from customers or other allocations (`cash`, `bank_transfer`, `cheque`, `other`) | `DR` Receiving Account (net) + `DR` WHT Receivable; `CR` Allocation accounts + `CR` Output VAT/Excise Payable | `cash_receipt_vouchers`, `cash_receipt_voucher_lines` |
| 8 | **Cash Sales Invoice (CSI)** | Point-of-sale / cash customer invoices allocated strictly to **revenue** accounts | `DR` Receiving Account (net) + `DR` WHT Receivable; `CR` Revenue accounts + `CR` Output VAT/Excise Payable | `cash_sales_invoices`, `cash_sales_invoice_lines` |
| 9 | **Journal Voucher (JV)** | Multi-line balanced debit/credit adjustments or complex entries with optional per-line taxes & cash flow tags | `DR`/`CR` base lines in ETB + separated aggregated tax lines (`<= 0.05` ETB rounding reconciliation) | `journal_vouchers`, `journal_voucher_lines` |
| 10 | **Journal Entries Ledger** | Central immutable ledger entries (`draft`/`posted`), source voucher back-links, draft editor (`edit`/`update`), tax filter, post action | Source of truth for GL, TB, BS, IS. `reverse()` implemented in service (`reverses_entry_id`) | `journal_entries`, `journal_entry_lines` |
| 11 | **General Ledger Report** | Single-account or **All Accounts** paginated ledger with opening, running, closing ETB balances and tax filter | Read-only aggregation over `posted` `journal_entry_lines` (includes inactive accounts with historical postings) | `accounts`, `journal_entries`, `journal_entry_lines`, `taxes` |
| 12 | **Trial Balance Report** | As-of-date balance check across active ledger accounts | Read-only check verifying total debits = total credits (`isBalanced`) | `accounts`, `journal_entries`, `journal_entry_lines` |
| 13 | **Balance Sheet** | Recursive Asset, Liability, Equity hierarchy as of a date plus unclosed Current Year Earnings (`Revenue - Expenses`) | Verifies `Assets = Liabilities + Equity + CurrentEarnings` | `accounts`, `journal_entries`, `journal_entry_lines` |
| 14 | **Income Statement** | Recursive Revenue and Expense hierarchy for a date range (`start_date`..`end_date`) | Computes `total_revenue`, `total_expenses`, and `net_income` | `accounts`, `journal_entries`, `journal_entry_lines` |
| 15 | **Cash Flow Statement (Partial)** | **Groundwork only:** account flags (`is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`) + `cash_flow_activity` column on 5 line tables | **Not implemented yet** — no report service, controller, route, or UI (see [13](#13-cash-flow-statement-current-status-implementation-blueprint)) | `accounts`, `journal_entry_lines`, voucher line tables |

---

## 3. Dependency Graph Across Accounting Modules

```mermaid
flowchart LR
    CoA["Chart of Accounts (accounts)"] --> Taxes["Tax Configuration (taxes)"]
    CoA --> Vouchers["6 Voucher Modules"]
    CoA --> JESvc["JournalEntryService"]

    Curr["Currencies (ETB/USD/EUR/GBP)"] --> Vouchers
    Taxes --> Vouchers

    Vouchers -->|Uses| TaxHelper["VoucherTaxPostingHelper & TaxCalculationService"]
    TaxHelper -->|Build balanced ETB lines| JESvc

    FY["FiscalYears & AccountingPeriods"] -->|"assignOpenAccountingPeriod()"| JESvc

    JESvc -->|Writes posted ETB entries| GLDB[("journal_entries + journal_entry_lines")]

    GLDB --> GL["General Ledger Report"]
    GLDB --> TB["Trial Balance"]
    GLDB --> BS["Balance Sheet"]
    GLDB --> IS["Income Statement"]
    GLDB -.->|Planned Only| CF["Cash Flow Statement (Not Implemented)"]
```

---

## 4. Voucher Comparison Matrix

| Feature | PV (`PaymentVoucher`) | CPV (`CashPaymentVoucher`) | PCPV (`PettyCashPaymentVoucher`) | CRV (`CashReceiptVoucher`) | CSI (`CashSalesInvoice`) | JV (`JournalVoucher`) |
|---|---|---|---|---|---|---|
| **Accounting Side** | Purchase (`purchase`) | Purchase (`purchase`) | Purchase (`purchase`) | Sale (`sale`) | Sale (`sale`) | Mixed (`isDebit ? purchase : sale`) |
| **Settlement Account** | `bank_account_id` (asset) | `cash_account_id` (asset) | `petty_cash_account_id` (asset) | `receiving_account_id` (asset) | `receiving_account_id` (asset) | None (manual balanced lines) |
| **Requires `is_cash_equivalent` on post?** | **Yes** (`VoucherTaxPostingHelper`) | **Yes** (`VoucherTaxPostingHelper`) | **Yes** (`VoucherTaxPostingHelper`) | **Yes** (`VoucherTaxPostingHelper`) | **Yes** (`VoucherTaxPostingHelper`) | **No** (arbitrary ledger accounts) |
| **Allowed Line Accounts** | Any active ledger (`liability` required if `payable_settlement`) | Any active ledger (`liability` required if `payable_settlement`) | Active `expense` ledger only | Any active ledger | Active `revenue` ledger only | Any active ledger (`>= 2` lines) |
| **Supports `payable_settlement`?** | Yes | Yes | No | No | No | Blocks Input VAT/Excise on debit to `liability` |
| **Supports Multi-Currency & Multi-Tax?** | Yes | Yes | Yes | Yes | Yes | Yes (both base line currencies + per-line taxes) |
| **Line `cash_flow_activity` column** | Yes (Required in `StorePaymentVoucherRequest`) | Yes (Optional in UI, **omitted in FormRequest validation**) | **No DB column** (defaults `'operating'` on post!) | Yes (UI optional/required, **omitted in FormRequest validation**) | **No DB column** (defaults `'operating'` on post!) | Yes (`nullable|in:operating,investing,financing`) |
| **URL Prefix** | `/payment-vouchers` | `/cash-payment-vouchers` | `/petty-cash-payment-vouchers` | `/cash-receipt-vouchers` | `/cash-sales-invoices` | `/journal-vouchers` |

> **Important Cross-Module Nuance:** Inspecting `VoucherTaxPostingHelper::buildJournalLinesForPosting()` reveals that all five single-amount vouchers (`PV`, `CPV`, `PCPV`, `CRV`, `CSI`) require the settlement account (`bank_account_id`, `cash_account_id`, `petty_cash_account_id`, or `receiving_account_id`) to have `accounts.is_cash_equivalent = true` before posting! If an active asset bank/cash account is created via UI without enabling `is_cash_equivalent` (note: the `Accounts/Index.vue` create modal currently does NOT expose `is_cash_equivalent`, only CSV import does!), posting will fail with `ValidationException`.


---

# 03 — Database Architecture & Schema Reference

> **Related Docs:** [04-models-and-relationships.md](#04-eloquent-models-relationships) · [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [09-terminal-commands-and-implementation-history.md](#09-terminal-commands-implementation-history)

---

## 1. Schema Design Principles

1. **Foreign-Key Referential Integrity (`restrictOnDelete` / `cascadeOnDelete`):** Master records (`accounts`, `users`, `taxes`, `journal_entries`) use `restrictOnDelete()` to prevent orphaned ledger lines; child line tables (`*_lines`) cascade on parent document delete (`cascadeOnDelete()`).
2. **High-Precision Decimal Storage:** Monetary columns use `decimal(20, 2)`; exchange rates use `decimal(18, 6)`; tax percentages use `decimal(8, 4)`. No `FLOAT` or `DOUBLE` financial columns exist.
3. **Immutable Tax Snapshots (`voucher_line_taxes`):** When a voucher is created or posted, tax definitions (`tax_code`, `tax_name`, `tax_category`, `calculation_type`, `direction`, `rate`) and `posted_account_id` are copied onto `voucher_line_taxes`, isolating historical financial records from future edits on `taxes`.
4. **Operational vs. Accounting Currency Split:** Voucher tables store original currency amounts (`subtotal_amount`, `vat_amount`, `excise_amount`, `wht_amount`, `total_amount` / `*_currency`) alongside ETB equivalents (`*_etb`), while `journal_entries.total_debit` / `total_credit` and `journal_entry_lines.debit` / `credit` always store **ETB**.

---

## 2. Entity-Relationship Diagrams

### A. Core General Ledger, Fiscal Calendar & Accounts

```mermaid
erDiagram
    USERS ||--o{ FISCAL_YEARS : "created_by / closed_by"
    USERS ||--o{ ACCOUNTING_PERIODS : "closed_by"
    USERS ||--o{ JOURNAL_ENTRIES : "created_by / posted_by"
    ACCOUNTS ||--o{ ACCOUNTS : "parent_id"
    ACCOUNTS ||--o{ JOURNAL_ENTRY_LINES : "account_id"
    TAXES ||--o{ JOURNAL_ENTRY_LINES : "tax_id"
    FISCAL_YEARS ||--|{ ACCOUNTING_PERIODS : "fiscal_year_id"
    FISCAL_YEARS ||--o{ JOURNAL_ENTRIES : "fiscal_year_id"
    ACCOUNTING_PERIODS ||--o{ JOURNAL_ENTRIES : "accounting_period_id"
    JOURNAL_ENTRIES ||--o| JOURNAL_ENTRIES : "reverses_entry_id"
    JOURNAL_ENTRIES ||--|{ JOURNAL_ENTRY_LINES : "journal_entry_id"

    ACCOUNTS {
        bigint id PK
        string code UK
        string name
        enum type
        bigint parent_id FK
        boolean is_group
        boolean is_active
        boolean is_cash_equivalent
        enum cash_flow_category
        enum cash_flow_adjustment
    }
    FISCAL_YEARS {
        bigint id PK
        string name
        string code UK
        date start_date
        date end_date
        enum status
    }
    ACCOUNTING_PERIODS {
        bigint id PK
        bigint fiscal_year_id FK
        string name
        tinyint period_number
        date start_date
        date end_date
        enum status
    }
    JOURNAL_ENTRIES {
        bigint id PK
        string entry_number UK
        date entry_date
        string currency_code
        decimal exchange_rate
        string status
        decimal total_debit
        decimal total_credit
        bigint reverses_entry_id FK
        bigint fiscal_year_id FK
        bigint accounting_period_id FK
    }
    JOURNAL_ENTRY_LINES {
        bigint id PK
        bigint journal_entry_id FK
        int line_number
        bigint account_id FK
        bigint tax_id FK
        decimal debit
        decimal credit
        enum cash_flow_activity
    }
```

### B. Vouchers, Lines & Polymorphic Taxes

```mermaid
erDiagram
    TAXES ||--o{ VOUCHER_LINE_TAXES : "tax_id"
    ACCOUNTS ||--o{ TAXES : "input_account_id / output_account_id"
    ACCOUNTS ||--o{ VOUCHER_LINE_TAXES : "posted_account_id"
    JOURNAL_ENTRIES ||--o| PAYMENT_VOUCHERS : "journal_entry_id"
    JOURNAL_ENTRIES ||--o| CASH_PAYMENT_VOUCHERS : "journal_entry_id"
    JOURNAL_ENTRIES ||--o| JOURNAL_VOUCHERS : "journal_entry_id"
    JOURNAL_ENTRIES ||--o| CASH_RECEIPT_VOUCHERS : "journal_entry_id"
    JOURNAL_ENTRIES ||--o| CASH_SALES_INVOICES : "journal_entry_id"
    JOURNAL_ENTRIES ||--o| PETTY_CASH_PAYMENT_VOUCHERS : "journal_entry_id"

    PAYMENT_VOUCHERS ||--|{ PAYMENT_VOUCHER_LINES : "payment_voucher_id"
    PAYMENT_VOUCHER_LINES ||--o{ VOUCHER_LINE_TAXES : "morphMany(taxable)"
    CASH_PAYMENT_VOUCHERS ||--|{ CASH_PAYMENT_VOUCHER_LINES : "cash_payment_voucher_id"
    CASH_PAYMENT_VOUCHER_LINES ||--o{ VOUCHER_LINE_TAXES : "morphMany(taxable)"
    JOURNAL_VOUCHERS ||--|{ JOURNAL_VOUCHER_LINES : "journal_voucher_id"
    JOURNAL_VOUCHER_LINES ||--o{ VOUCHER_LINE_TAXES : "morphMany(taxable)"
    CASH_RECEIPT_VOUCHERS ||--|{ CASH_RECEIPT_VOUCHER_LINES : "cash_receipt_voucher_id"
    CASH_RECEIPT_VOUCHER_LINES ||--o{ VOUCHER_LINE_TAXES : "morphMany(taxable)"
    CASH_SALES_INVOICES ||--|{ CASH_SALES_INVOICE_LINES : "cash_sales_invoice_id"
    CASH_SALES_INVOICE_LINES ||--o{ VOUCHER_LINE_TAXES : "morphMany(taxable)"
    PETTY_CASH_PAYMENT_VOUCHERS ||--|{ PETTY_CASH_PAYMENT_VOUCHER_LINES : "petty_cash_payment_voucher_id"
    PETTY_CASH_PAYMENT_VOUCHER_LINES ||--o{ VOUCHER_LINE_TAXES : "morphMany(taxable)"
```

---

## 3. Complete Migration History & Corrective Reconciliation

All **37 migrations** in `database/migrations/` have status `Ran`. Notable historical artifacts in migration order:

| Migration Filename | Action & Notes |
|---|---|
| `2026_12_02_111003_create_accounts_table.php` | Base `accounts` table |
| `2026_12_03_140934_create_journal_entries_table.php` | Base `journal_entries` table |
| `2026_12_03_141013_create_journal_entry_lines_table.php` | **Migration ordering subtlety:** Declares `tax_id -> constrained('taxes')` even though `taxes` is created in `2026_12_10_000003`. Works in SQLite / MySQL with deferred or added column, **WAIT** — in a fresh MySQL run without disabling FK checks, creating `journal_entry_lines` referencing `taxes` before `2026_12_10_000003_create_taxes_and_voucher_line_taxes_tables` creates `taxes` **will fail on MySQL with errno 150 (`Foreign key constraint is incorrectly formed`)**! Because this file was modified later when `tax_id` was added directly into the create migration rather than a `2026_12_10` alter migration. See [15-deployment-and-maintenance.md](#15-deployment-migration-operational-maintenance). Also adds 4 MySQL-only `CHECK` constraints (`chk_journal_lines_*`). |
| `2026_12_04_114718_add_reversal_reference_to_journal_entries_table.php` | Adds unique nullable `reverses_entry_id` self-FK |
| `2026_12_07_084523_add_reference_number_to_journal_entries_table.php` | Adds indexed `reference_number` (`varchar(50)`) |
| `2026_12_07_090932_create_payment_vouchers_table.php` | Empty skeleton `payment_vouchers` (`id`, `timestamps`) |
| `2026_12_07_090933_create_payment_voucher_lines_table.php` | Creates `payment_voucher_lines` |
| `2026_12_07_132736_add_missing_columns_to_payment_vouchers_table.php` | **No-op** corrective placeholder |
| `2026_12_07_135601_complete_payment_vouchers_table.php` | **No-op** corrective placeholder |
| `2026_12_07_140057_add_payment_voucher_fields.php` | Adds all business/FK columns to `payment_vouchers` |
| `2026_12_07_115659` & `115700` | `cash_payment_vouchers` and `cash_payment_voucher_lines` |
| `2026_12_08_083705` & `083715` | `journal_vouchers` and `journal_voucher_lines` |
| `2026_12_08_110424` & `110429` | `cash_receipt_vouchers` and `cash_receipt_voucher_lines` |
| `2026_12_08_125128` & `125129` | `cash_sales_invoices` and `cash_sales_invoice_lines` |
| `2026_12_08_133008` & `133009` | `petty_cash_payment_vouchers` and `petty_cash_payment_voucher_lines` |
| `2026_12_10_000001_reconcile_petty_cash_payment_voucher_lines_constraints.php` | Safely inspects `Schema::getIndexes()` / `Schema::getForeignKeys()` and adds only missing indexes/FKs on `petty_cash_payment_voucher_lines` |
| `2026_12_10_000002_create_currencies_table.php` | Creates `currencies` & seeds `ETB`, `USD`, `EUR`, `GBP` via `insertOrIgnore` |
| `2026_12_10_000003_create_taxes_and_voucher_line_taxes_tables.php` | Creates `taxes` (inserts `vat_0`, `vat_15`, `wht_3`, `vat_30`, `excise`) and `voucher_line_taxes` |
| `2026_12_10_000004_add_currency_and_tax_columns_to_vouchers.php` | Adds currency/tax columns to `journal_entries`, all 6 voucher headers, all 6 line tables, and **non-destructively backfills historical ETB records** |
| `2026_12_10_000005_add_tax_id_to_journal_entry_lines_and_tax_filter_index.php` | Adds composite index `vlt_tax_taxable_idx` (`tax_id`, `taxable_type`, `taxable_id`) on `voucher_line_taxes` |
| `2026_12_10_000006_update_vat_30_tax_to_wht_30.php` | Data migration converting `vat_30` to `wht_30` (`WHT (30%)`, category `'wht'`, direction `'deduct'`) and pointing FKs to `WHT Payable` / `WHT Receivable` if present |
| `2026_12_11_073646_create_fiscal_years_table.php` | Creates `fiscal_years` |
| `2026_12_11_080626_create_accounting_periods_table.php` | Creates `accounting_periods` |
| `2026_12_11_082646_add_fiscal_year_and_accounting_period_to_journal_entries_table.php` | Adds `fiscal_year_id` & `accounting_period_id` nullable FKs + `journal_entries_fiscal_period_index` |
| `2026_12_11_185800_add_cash_flow_classifications_to_accounts_table.php` | Adds `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment` + index on `accounts` |
| `2026_12_12_074014_add_cash_flow_activity_to_journal_entry_lines_table.php` | Adds `cash_flow_activity` enum + index on `journal_entry_lines` |
| `2026_12_13_191925_add_cash_flow_activity_to_journal_voucher_lines_table.php` | Adds `cash_flow_activity` enum + index on `journal_voucher_lines` |
| `2026_12_13_204444_add_cash_flow_activity_to_payment_voucher_lines.php` | Adds `cash_flow_activity` enum + index on `payment_voucher_lines`, `cash_payment_voucher_lines`, and `cash_receipt_voucher_lines` |

---

## 4. Detailed Table Dictionary

### `accounts`
| Column | Type | Nullable | Default | Constraints / Indexes |
|---|---|---|---|---|
| `id` | `bigint unsigned` | No | Auto | PK |
| `code` | `varchar(30)` | No | — | Unique |
| `name` | `varchar(150)` | No | — | — |
| `type` | `enum('asset','liability','equity','revenue','expense')` | No | — | Index `['type', 'is_active']` |
| `description` | `text` | Yes | `null` | — |
| `parent_id` | `bigint unsigned` | Yes | `null` | FK -> `accounts.id` (`restrictOnDelete`), Index |
| `is_group` | `boolean` | No | `true` | — |
| `is_active` | `boolean` | No | `true` | — |
| `is_cash_equivalent` | `boolean` | No | `false` | Added `2026_12_11_185800` |
| `cash_flow_category` | `enum('operating','investing','financing')` | Yes | `null` | Index `accounts_cash_flow_category_type_index` (`cash_flow_category`, `type`) |
| `cash_flow_adjustment` | `enum('add_back','deduct')` | Yes | `null` | Added `2026_12_11_185800` |
| `created_at` / `updated_at` | `timestamp` | Yes | `null` | — |

### `fiscal_years` & `accounting_periods`
- **`fiscal_years`:** `id` (PK), `name` (`varchar(100)`), `code` (`varchar(30)`, unique), `start_date` (`date`), `end_date` (`date`), `status` (`enum('draft','open','closed')`, default `'draft'`), `created_by` (FK `users`, restrict), `closed_by` (nullable FK `users`, restrict), `closed_at` (`timestamp` nullable), `timestamps`. Index `['status', 'start_date', 'end_date']`.
- **`accounting_periods`:** `id` (PK), `fiscal_year_id` (FK `fiscal_years`, cascade), `name` (`varchar(100)`), `period_number` (`tinyint unsigned`), `start_date` (`date`), `end_date` (`date`), `status` (`enum('open','closed')`, default `'open'`), `closed_by` (nullable FK `users`, restrict), `closed_at` (`timestamp` nullable), `timestamps`. Unique `accounting_period_year_number_unique` (`fiscal_year_id`, `period_number`); Index `accounting_period_lookup_index` (`fiscal_year_id`, `status`, `start_date`, `end_date`).

### `journal_entries` & `journal_entry_lines`
- **`journal_entries`:** `id` (PK), `entry_number` (`varchar(30)` unique), `entry_date` (`date`), `reference` (`varchar(100)` nullable), `reference_number` (`varchar(50)` nullable, indexed), `description` (`text` nullable), `currency_code` (`varchar(3)` default `'ETB'`), `exchange_rate` (`decimal(18,6)` default `1`), `status` (`varchar(20)` default `'draft'`, indexed), `total_debit` (`decimal(20,2)` default `0`), `total_credit` (`decimal(20,2)` default `0`), `reverses_entry_id` (nullable unique FK `journal_entries`, restrict), `fiscal_year_id` (nullable FK `fiscal_years`, restrict), `accounting_period_id` (nullable FK `accounting_periods`, restrict), `created_by` (FK `users`, restrict), `posted_by` (nullable FK `users`, restrict), `posted_at` (`timestamp` nullable), `timestamps`. Composite indexes: `['entry_date', 'status']`, `journal_entries_fiscal_period_index` (`fiscal_year_id`, `accounting_period_id`, `status`).
- **`journal_entry_lines`:** `id` (PK), `journal_entry_id` (FK `journal_entries`, cascade), `line_number` (`int unsigned`), `account_id` (FK `accounts`, restrict), `tax_id` (nullable FK `taxes`, restrict), `description` (`text` nullable), `cash_flow_activity` (`enum('operating','investing','financing')` nullable, indexed), `debit` (`decimal(20,2)` default `0`), `credit` (`decimal(20,2)` default `0`), `timestamps`. Unique `['journal_entry_id', 'line_number']`, index `account_id`. MySQL `CHECK` constraints ensure `debit >= 0`, `credit >= 0`, strictly one-sided non-zero (`(debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0)`), and `line_number > 0`.

### `currencies`, `taxes`, & `voucher_line_taxes`
- **`currencies`:** `id` (PK), `code` (`varchar(3)` unique), `name` (`varchar(100)`), `symbol` (`varchar(10)` default `''`), `decimal_places` (`tinyint unsigned` default `2`), `is_base` (`boolean` default `false`), `is_active` (`boolean` default `true`, indexed), `sort_order` (`int unsigned` default `0`), `timestamps`.
- **`taxes`:** `id` (PK), `code` (`varchar(30)` unique), `name` (`varchar(100)`), `tax_category` (`varchar(20)`: `'vat'`, `'wht'`, `'excise'`), `calculation_type` (`varchar(20)`: `'percentage'`, `'manual_amount'`), `rate` (`decimal(8,4)` nullable), `direction` (`varchar(10)` default `'add'`: `'add'` or `'deduct'`), `output_account_id` (nullable FK `accounts`, `nullOnDelete`), `input_account_id` (nullable FK `accounts`, `nullOnDelete`), `is_active` (`boolean` default `true`, indexed), `sort_order` (`int unsigned` default `0`), `timestamps`.
- **`voucher_line_taxes`:** `id` (PK), `taxable_type` (`varchar(150)`), `taxable_id` (`bigint unsigned`), `tax_id` (FK `taxes`, restrict), `tax_code` (`varchar(30)`), `tax_name` (`varchar(100)`), `tax_category` (`varchar(20)`), `calculation_type` (`varchar(20)`), `direction` (`varchar(10)`), `rate` (`decimal(8,4)` nullable), `base_amount` (`decimal(20,2)`), `tax_amount` (`decimal(20,2)`), `base_amount_etb` (`decimal(20,2)`), `tax_amount_etb` (`decimal(20,2)`), `posted_account_id` (nullable FK `accounts`, restrict), `timestamps`. Indexes: `vlt_taxable_idx` (`taxable_type`, `taxable_id`), `vlt_tax_taxable_idx` (`tax_id`, `taxable_type`, `taxable_id`), unique `vlt_taxable_tax_unique` (`taxable_type`, `taxable_id`, `tax_id`).

### Single-Amount Voucher Headers & Lines (`PV`, `CPV`, `CRV`, `CSI`, `PCPV`)
All 5 share the following common currency/tax/audit columns:
- Currency & Totals: `currency_code` (`varchar(3)` default `'ETB'`), `exchange_rate` (`decimal(18,6)` default `1`), `subtotal_amount`, `vat_amount`, `excise_amount`, `wht_amount`, `total_amount`, `subtotal_etb`, `vat_etb`, `excise_etb`, `wht_etb`, `total_etb` (all `decimal(20,2)` default `0`).
- Lifecycle: `status` (`varchar(20)` default `'draft'`, indexed), `journal_entry_id` (nullable unique FK `journal_entries`, restrict), `created_by` (FK `users`, restrict), `posted_by` (nullable FK `users`, restrict), `posted_at` (`timestamp` nullable), `timestamps`.
- Module-specific header columns:
  - `payment_vouchers`: `voucher_number` (unique), `voucher_date` (indexed with `status`), `payee_name`, `reference_number` (nullable), `bank_account_id` (FK `accounts`), `payment_method` (default `'bank_transfer'`), `payment_type` (default `'direct_expense'`), `narration`.
  - `cash_payment_vouchers`: `voucher_number` (unique), `voucher_date` (indexed with `status`), `payee_name`, `reference_number` (nullable), `cash_account_id` (FK `accounts`), `payment_method` (default `'cash'`), `payment_type` (default `'direct_expense'`), `narration`.
  - `cash_receipt_vouchers`: `voucher_number` (unique), `voucher_date` (indexed with `status`), `received_from`, `reference_number` (nullable), `receiving_account_id` (FK `accounts`), `payment_method` (default `'cash'`), `narration`.
  - `cash_sales_invoices`: `invoice_number` (unique), `invoice_date` (indexed with `status`), `customer_name`, `reference_number` (nullable), `receiving_account_id` (FK `accounts`), `payment_method` (default `'cash'`), `narration`.
  - `petty_cash_payment_vouchers`: `voucher_number` (unique), `voucher_date` (indexed with `status`), `payee_name`, `reference_number` (nullable), `petty_cash_account_id` (FK `accounts`), `narration`.

All 5 single-amount voucher line tables share: `id`, parent FK (`cascadeOnDelete`), `line_number` (unique with parent FK), `account_id` (FK `accounts`, restrict, indexed), `description`, `amount` (`decimal(20,2)`), `vat_amount`, `excise_amount`, `wht_amount`, `net_amount`, `base_amount_etb`, `vat_amount_etb`, `excise_amount_etb`, `wht_amount_etb`, `net_amount_etb`, `timestamps`. Additionally, `payment_voucher_lines`, `cash_payment_voucher_lines`, and `cash_receipt_voucher_lines` have nullable indexed `cash_flow_activity` (`enum('operating','investing','financing')`), whereas `cash_sales_invoice_lines` and `petty_cash_payment_voucher_lines` do **not**.

### Dual-Sided Voucher (`journal_vouchers` & `journal_voucher_lines`)
- **`journal_vouchers`:** `id`, `voucher_number` (unique), `voucher_date`, `reference_number`, `narration`, `currency_code`, `exchange_rate`, `total_debit_currency`, `total_credit_currency`, `total_debit_etb`, `total_credit_etb` (all `decimal(20,2)`), `status` (default `'draft'`), `journal_entry_id` (nullable unique FK `journal_entries`), `created_by`, `posted_by`, `posted_at`, `timestamps`.
- **`journal_voucher_lines`:** `id`, `journal_voucher_id` (FK cascade), `line_number` (unique `jv_lines_voucher_line_unique`), `account_id` (FK `accounts`, restrict), `description`, `debit_currency`, `credit_currency`, `debit`, `credit` (all `decimal(20,2)` default `0`), `cash_flow_activity` (`enum('operating','investing','financing')` nullable, indexed), `timestamps`.


---

# 04 — Eloquent Models & Relationships

> **Related Docs:** [03-database-schema.md](#03-database-architecture-schema-reference) · [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [12-accounting-rules-and-design-decisions.md](#12-accounting-rules-invariants-technical-enforcement)

All 19 accounting models reside under `app/Models/Accounting/`, with one shared polymorphic trait (`app/Models/Accounting/Concerns/HasVoucherTaxes.php`).

---

## 1. Core Accounting & Calendar Models

### `Account` (`app/Models/Accounting/Account.php`)
- **Fillable (`10` attributes):** `code`, `name`, `type`, `description`, `parent_id`, `is_group`, `is_active`, `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`.
- **Default Attributes:** `is_group => true`, `is_active => true`, `is_cash_equivalent => false`.
- **Casts:** `is_group => boolean`, `is_active => boolean`, `is_cash_equivalent => boolean`.
- **Relationships:**
  - `parent(): BelongsTo` -> `Account` (`parent_id`)
  - `children(): HasMany` -> `Account` (`parent_id`, ordered by `code`)
  - `journalEntryLines(): HasMany` -> `JournalEntryLine`
  - `paymentVoucherLines(): HasMany` -> `PaymentVoucherLine`

### `FiscalYear` (`app/Models/Accounting/FiscalYear.php`)
- **Fillable:** `name`, `code`, `start_date`, `end_date`, `status` (`draft|open|closed`), `created_by`, `closed_by`, `closed_at`.
- **Casts:** `start_date => date`, `end_date => date`, `closed_at => datetime`.
- **Relationships:**
  - `accountingPeriods(): HasMany` -> `AccountingPeriod` (ordered by `period_number`)
  - `creator(): BelongsTo` -> `User` (`created_by`)
  - `closer(): BelongsTo` -> `User` (`closed_by`)

### `AccountingPeriod` (`app/Models/Accounting/AccountingPeriod.php`)
- **Fillable:** `fiscal_year_id`, `name`, `period_number`, `start_date`, `end_date`, `status` (`open|closed`), `closed_by`, `closed_at`.
- **Casts:** `period_number => integer`, `start_date => date`, `end_date => date`, `closed_at => datetime`.
- **Relationships:**
  - `fiscalYear(): BelongsTo` -> `FiscalYear`
  - `closer(): BelongsTo` -> `User` (`closed_by`)

---

## 2. Journal Entry Models & Immutability Guards

### `JournalEntry` (`app/Models/Accounting/JournalEntry.php`)
- **Static Controlled Edit Bypass:** `public static bool $allowControlledEdit = false;`
- **Fillable:** `entry_number`, `entry_date`, `reference`, `reference_number`, `description`, `currency_code`, `exchange_rate`, `status`, `total_debit`, `total_credit`, `reverses_entry_id`, `fiscal_year_id`, `accounting_period_id`, `created_by`, `posted_by`, `posted_at`.
- **Casts:** `entry_date => date`, `posted_at => datetime`, `exchange_rate => decimal:6`, `total_debit => decimal:2`, `total_credit => decimal:2`.
- **Immutability Boot Hooks (`booted()`):**
  - `updating`: Unless `$allowControlledEdit` is `true`, blocks modifying entries whose original status (`getOriginal('status')`) is `'posted'`, throwing `ValidationException::withMessages(['status' => 'Posted journal entries are immutable and must be reversed instead.'])`.
  - `deleting`: Unconditionally blocks deleting posted entries.
- **Relationships:**
  - `lines(): HasMany` -> `JournalEntryLine` (ordered by `line_number`)
  - `fiscalYear(): BelongsTo` -> `FiscalYear`
  - `accountingPeriod(): BelongsTo` -> `AccountingPeriod`
  - `creator(): BelongsTo` (`created_by`), `poster(): BelongsTo` (`posted_by`)
  - `reversedEntry(): BelongsTo` -> `self` (`reverses_entry_id`)
  - `reversal(): HasOne` -> `self` (`reverses_entry_id`)
  - Reverse `hasOne` source-voucher links (`journal_entry_id`): `paymentVoucher()`, `cashPaymentVoucher()`, `cashReceiptVoucher()`, `cashSalesInvoice()`, `pettyCashPaymentVoucher()`, `journalVoucher()`.
- **Helper Methods & Scopes:**
  - `resolveSourceVoucher(): ?Model` — Returns the first non-null related source voucher across the 6 voucher `hasOne` relationships.
  - `scopeFilterByTax(Builder $query, int $taxId): Builder` — Filters `JournalEntry` rows that match `$taxId` either directly via `journal_entry_lines.tax_id` OR via `whereIn('id', ...)` across all 6 voucher headers -> `lines` -> `voucher_line_taxes` (`tax_id = $taxId`). Notice: this uses indexed subqueries and avoids matching tax names inside descriptions.

### `JournalEntryLine` (`app/Models/Accounting/JournalEntryLine.php`)
- **Fillable:** `journal_entry_id`, `line_number`, `account_id`, `tax_id`, `description`, `cash_flow_activity`, `debit`, `credit`.
- **Casts:** `debit => decimal:2`, `credit => decimal:2`.
- **Boot Guard (`ensureParentIsDraft()`):** On `creating`, `updating`, and `deleting`, loads parent `JournalEntry` (`lockForUpdate()`) and throws `ValidationException` if parent is `posted` and `!JournalEntry::$allowControlledEdit`.
- **Relationships:** `journalEntry()`, `account()`, `tax()`.

---

## 3. Currency, Tax & Polymorphic Tax Models

### `Currency` (`app/Models/Accounting/Currency.php`)
- **Fillable:** `code`, `name`, `symbol`, `decimal_places`, `is_base`, `is_active`, `sort_order`.
- **Methods & Scopes:** `toEnum(): ?App\Enums\Currency`, `scopeActive()`, `scopeOrdered()`.

### `Tax` (`app/Models/Accounting/Tax.php`)
- **Fillable:** `code`, `name`, `tax_category` (`vat|wht|excise`), `calculation_type` (`percentage|manual_amount`), `rate` (`decimal:4`), `direction` (`add|deduct`), `output_account_id`, `input_account_id`, `is_active`, `sort_order`.
- **Relationships:** `outputAccount()`, `inputAccount()`.
- **Scopes:** `scopeActive()`, `scopeOrdered()`.

### `VoucherLineTax` (`app/Models/Accounting/VoucherLineTax.php`)
- **Fillable:** `taxable_type`, `taxable_id`, `tax_id`, `tax_code`, `tax_name`, `tax_category`, `calculation_type`, `direction`, `rate`, `base_amount`, `tax_amount`, `base_amount_etb`, `tax_amount_etb`, `posted_account_id`.
- **Relationships:** `taxable(): MorphTo`, `tax(): BelongsTo`, `postedAccount(): BelongsTo`.

### `HasVoucherTaxes` (`app/Models/Accounting/Concerns/HasVoucherTaxes.php`)
Attached to all **6** voucher line models (`PaymentVoucherLine`, `CashPaymentVoucherLine`, `CashReceiptVoucherLine`, `CashSalesInvoiceLine`, `PettyCashPaymentVoucherLine`, `JournalVoucherLine`):
```php
public function taxes(): MorphMany
{
    return $this->morphMany(VoucherLineTax::class, 'taxable')->orderBy('id');
}
```

---

## 4. Voucher Models Summary

| Header Model | Line Model | Settlement / Main FKs | Currency/Tax Casts | Notable Difference |
|---|---|---|---|---|
| `PaymentVoucher` | `PaymentVoucherLine` | `bank_account_id`, `journal_entry_id`, `creator`, `poster` | `voucher_date` (`date`), `posted_at` (`datetime`), `exchange_rate` (`decimal:6`), `*_amount` / `*_etb` (`decimal:2`) | Has `payment_type`; line fillable has `cash_flow_activity` |
| `CashPaymentVoucher` | `CashPaymentVoucherLine` | `cash_account_id`, `journal_entry_id`, `creator`, `poster` | Same | Has `payment_type`; line fillable has `cash_flow_activity` |
| `CashReceiptVoucher` | `CashReceiptVoucherLine` | `receiving_account_id`, `journal_entry_id`, `creator`, `poster` | Same | Counterparty field is `received_from`; line fillable has `cash_flow_activity` |
| `CashSalesInvoice` | `CashSalesInvoiceLine` | `receiving_account_id`, `journal_entry_id`, `creator`, `poster` | Same | Date/Number fields are `invoice_date`, `invoice_number`, `customer_name`; line does **not** have `cash_flow_activity` |
| `PettyCashPaymentVoucher` | `PettyCashPaymentVoucherLine` | `petty_cash_account_id`, `journal_entry_id`, `creator`, `poster` | Same | Line does **not** have `cash_flow_activity` |
| `JournalVoucher` | `JournalVoucherLine` | `journal_entry_id`, `creator`, `poster` | `total_debit_currency`, `total_credit_currency`, `total_debit_etb`, `total_credit_etb` | Dual-sided (`debit_currency`, `credit_currency`, `debit`, `credit`, `cash_flow_activity`) |


---

# 05 — Accounting Services & Business Logic

> **Related Docs:** [04-models-and-relationships.md](#04-eloquent-models-relationships) · [08-accounting-workflows.md](#08-end-to-end-accounting-erp-workflows) · [12-accounting-rules-and-design-decisions.md](#12-accounting-rules-invariants-technical-enforcement)

---

## 1. Arithmetic & Currency Foundation

### `App\Support\Accounting\Money` (`app/Support/Accounting/Money.php`)
All monetary math uses PHP `ext-bcmath` (`INTERNAL_SCALE = 8`) with string outputs so binary floating-point drift (e.g., `0.1 + 0.2 = 0.30000000000000004`) never enters ledger lines.

- **`normalize(string|int|float|null $value, int $scale = 8): string`** — Strips whitespace, handles `null`/`''` as `0`, formats floats or validates `/^[+-]?\d+(\.\d+)?$/`, and normalizes via `bcadd`.
- **`add($a, $b, $scale = 2)`, `sub($a, $b, $scale = 2)`, `mul($a, $b, $scale = 8)`, `div($a, $b, $scale = 8)`, `comp($a, $b, $scale = 2)`** — Arithmetic computed at `INTERNAL_SCALE = 8` before scaling to output precision.
- **`round($value, $scale = 2): string`** — Implements deterministic **HALF_UP** decimal rounding using string addition of half-unit (`0.005`) at scale `+ 4` (fixes negative numbers symmetrically).
- **`convertToBase($amount, $exchangeRate, $scale = 2): string`** — Multiplies `$amount * $exchangeRate` at scale `8`, then applies HALF_UP `round(..., $scale)`.
- **`percentageOf($base, $ratePercent, $scale = 2): string`** — Computes `($base * $ratePercent) / 100` at scale `8`, then applies HALF_UP rounding.

### `App\Services\Accounting\CurrencyService` (`app/Services/Accounting/CurrencyService.php`)
Synchronizes `App\Models\Accounting\Currency` records with `App\Enums\Currency` (`ETB`, `USD`, `EUR`, `GBP`):
- **`getActiveCurrencies(): Collection`** — Queries active DB currencies matching `CurrencyEnum::codes()`, ordered by `sort_order`; falls back to `CurrencyEnum::options()` if unseeded.
- **`resolveCurrencyAndRate(?string $currencyCode, string|int|float|null $exchangeRate): array`**
  1. Upper-cases code (defaults `'ETB'`) and resolves `CurrencyEnum::tryFromNormalized()`. Throws `ValidationException` on `'currency_code'` if unsupported or inactive in `currencies`.
  2. If `ETB` (`$currencyEnum->isBase()`), **ignores any user-supplied exchange rate** and locks `'exchange_rate' => '1.000000'`.
  3. For foreign currencies, requires positive rate > `0`, normalized to 6 decimals.

---

## 2. Central Ledger Engine (`JournalEntryService`)

**File:** `app/Services/Accounting/JournalEntryService.php` (`423` lines).

### Public Methods
1. **`create(array $data, int $userId): JournalEntry`**
   - Runs inside `DB::transaction`.
   - Resolves `currency_code` and `exchange_rate` via `CurrencyService`.
   - Validates `>= 2` lines, each referencing an **active ledger account** (`is_active = true`, `is_group = false`) via `validateLinesAndComputeTotals()`.
   - Enforces optional `cash_flow_activity` in `['operating', 'investing', 'financing']`.
   - Enforces strictly one-sided non-zero line (`debit > 0 XOR credit > 0`).
   - Enforces `total_debit == total_credit` and `> 0.00` via `Money::comp()`.
   - Generates `JE-YYYYMM-{uniqid}` (`generateEntryNumber()`) and creates `'status' => 'draft'` header + `lines`.
2. **`post(int $entryId, int $userId): JournalEntry`**
   - Acquires pessimistic row lock (`lockForUpdate()`).
   - Verifies `$entry->status === 'draft'`, `lines->count() >= 2`, all line accounts remain active non-group accounts, `total_debit == total_credit > 0`.
   - **Mandatory Period Enforcement (`assignOpenAccountingPeriod($entry->entry_date)`):**
     - Queries `FiscalYear` where `status = 'open'` and `start_date <= entry_date <= end_date`. Throws `ValidationException` (`entry_date`) if missing/draft/closed.
     - Queries child `AccountingPeriod` where `status = 'open'` and `start_date <= entry_date <= end_date`. Throws `ValidationException` (`entry_date`) if missing or closed.
     - Attaches `fiscal_year_id` and `accounting_period_id` alongside `status = 'posted'`, `posted_by`, `posted_at`.
3. **`update(int $entryId, array $data, int $userId): JournalEntry`**
   - Locks entry (`lockForUpdate()`).
   - **Rejects non-draft entries:** `if ($entry->status !== 'draft') throw ValidationException::withMessages(['status' => 'Only draft journal entries can be edited. Posted journal entries must be reversed instead.'])`.
   - Note: `JournalEntryController` routes (`edit`, `update`) still allow opening the Edit page for posted entries, making this service check the final security guard.
   - Replaces header attributes (`entry_date`, `reference`, `reference_number`, `description`) and recreates all `lines` (preserving `tax_id` and `cash_flow_activity`) cleanly inside the transaction.
4. **`reverse(int $entryId, int $userId): JournalEntry`**
   - Locks original entry (`lockForUpdate()`), verifies `status === 'posted'` and `$entry->reversal === null` (`exists()` check on `reverses_entry_id`).
   - Builds mirrored lines swapping `debit` <-> `credit` while preserving `tax_id`, `cash_flow_activity`, `description`, `currency_code`, `exchange_rate`.
   - Calls `$this->create(...)` then `$this->post(...)` on the reversal entry, ensuring the reversal date also falls in an open Fiscal Year & Period, and writes `reverses_entry_id = $entry->id` via `JournalEntry::$allowControlledEdit = true`.
   - *Note:* `reverse()` is not currently exposed in `routes/web.php` or `JournalEntryController`, though it is actively tested in `JournalEntryTaxFilterTest`.

---

## 3. Tax & Voucher Calculation Services

### `TaxCalculationService` (`app/Services/Accounting/TaxCalculationService.php`)
Calculates tax amounts **independently on the server** (`calculateLine(...)`):
- Queries active `Tax` definitions (`vat_0`, `vat_15`, `wht_3`, `wht_30`, `excise`, or custom configured taxes).
- Prevents duplicate selection of the same `tax_id` on one line.
- **Payable Settlement Guard:** When `$allowInputVatAndExcise === false`, blocks any `excise` tax or `vat` tax with `rate > 0%` (prevents double-claiming Input VAT on AP settlement payments), while permitting `WHT` and `0% VAT`.
- Calculates taxes independently against `base_amount` (`percentageOf($base, $rate, 2)`) or validates non-negative `manual_amount` for `calculation_type = 'manual_amount'`.
- Converts every tax amount individually to ETB via `Money::convertToBase($taxAmount, $rate, 2)`.
- **Net Formula:** `net_amount = base_amount + vat_amount + excise_amount - wht_amount` (and symmetrically `net_amount_etb = base_amount_etb + vat_amount_etb + excise_amount_etb - wht_amount_etb`, ensuring the posted journal entry lines strictly balance in ETB!).

### `TaxAccountResolver` (`app/Services/Accounting/TaxAccountResolver.php`)
- **`resolveAccountForTax(Tax $tax, string $side): Account`** — Selects `output_account_id` (`$side === 'sale'`) or `input_account_id` (`$side === 'purchase'`). Throws explicit `ValidationException` pointing the user to Accounting Tax Configuration if null, inactive, missing, or a group account.

### `VoucherTaxPostingHelper` (`app/Services/Accounting/VoucherTaxPostingHelper.php`, `558` lines)
Shared orchestrator used by **PV, CPV, CRV, CSI, and PCPV**:
1. **`prepareSingleAmountVoucher(array $data, bool $isPayableCapable = false)`:** Validates currency, checks `payable_settlement` lines use `'liability'` accounts, calls `TaxCalculationService::calculateLine()` per line, sums header totals in transaction currency and ETB, rejects `total_amount <= 0`.
2. **`persistLineTaxes(Model $lineModel, array $appliedTaxes)`:** Creates `voucher_line_taxes` snapshot rows.
3. **`buildJournalLinesForPosting(...)`:**
   - **Cash-Equivalent Gate:** Locks settlement account (`bank_account_id`, `cash_account_id`, `petty_cash_account_id`, or `receiving_account_id`), confirms active Asset ledger AND checks `if (!$settlementAccount->is_cash_equivalent) throw ValidationException`! *(Note: lines 206–225 in the source repeat this lock/check block unnecessarily).*
   - Recomputes every line and tax from stored DB inputs (never trusts frontend totals!), updates line and header totals, snapshots `posted_account_id` onto `voucher_line_taxes`, and groups non-zero tax postings by `tax_id:account_id:direction` (so VAT 15%, VAT 30%/WHT 30%, Excise, and WHT 3% remain separate identifiable `JournalEntryLine`s with `tax_id` populated!).
   - Constructs balanced ETB lines:
     - `purchase` side (`PV`, `CPV`, `PCPV`): `DR` Base lines -> `DR` Input VAT / Excise (`direction === 'add'`) -> `CR` WHT Payable (`direction === 'deduct'`) -> `CR` Cash/Bank settlement lines (with `cash_flow_activity` or `defaultOperatingCashFlow ? 'operating' : null`).
     - `sale` side (`CRV`, `CSI`): `DR` Cash/Bank net settlement lines -> `DR` WHT Receivable (`direction === 'deduct'`) -> `CR` Revenue/Allocation lines -> `CR` Output VAT / Excise Payable (`direction === 'add'`).
4. **`summarizeTaxBreakdownFromLines(Collection $lines)`:** Groups `voucher_line_taxes` by `tax_id`, ordered by `Tax::sort_order`, returning itemized tax breakdown items for `Show` pages.

---

## 4. Voucher Services Summary

| Service | Specific Rules Beyond Shared Tax Helper |
|---|---|
| `PaymentVoucherService` | Settlement (`bank_account_id`) active asset; `direct_expense` vs `payable_settlement` |
| `CashPaymentVoucherService` | Settlement (`cash_account_id`) active asset; line account != `cash_account_id` |
| `CashReceiptVoucherService` | Settlement (`receiving_account_id`) active asset; line account != `receiving_account_id` |
| `CashSalesInvoiceService` | Settlement (`receiving_account_id`) active asset; every line account MUST be `type === 'revenue'`; passes `defaultOperatingCashFlow: true` |
| `PettyCashPaymentVoucherService` | Settlement (`petty_cash_account_id`) active asset; every line account MUST be `type === 'expense'`; passes `defaultOperatingCashFlow: true` |
| `JournalVoucherService` | Dual-sided (`debit_currency` XOR `credit_currency`); optional per-line taxes (`isDebit` -> `'purchase'`, else `'sale'`, blocks Input VAT/Excise on debit to `liability`); reconciles minor per-line ETB rounding drift `<= 0.05` ETB onto the last credit line (`lastBaseCreditIdx`); aggregates tax postings into separated `JournalEntryLine`s with `tax_id`. |

---

## 5. Fiscal Calendar, Accounts, CSV Import & Reporting Services

- **`FiscalYearService` (`app/Services/Accounting/FiscalYearService.php`):**
  - `create($data, $userId)`: Prevents overlapping date ranges with existing fiscal years, wraps creation of `FiscalYear` (`status = 'draft'`) and 1+ sequential monthly `AccountingPeriod` rows (`status = 'open'`) generated by iterating `CarbonImmutable` month boundaries (`generateMonthlyPeriods()`).
  - `open(FiscalYear $fy)`: Transitions `draft -> open`.
  - `close(FiscalYear $fy, $userId)`: Transitions `open -> closed` only if zero periods remain `'open'`.
- **`AccountingPeriodService` (`app/Services/Accounting/AccountingPeriodService.php`):**
  - `close(AccountingPeriod $period, $userId)`: Closes an `'open'` period only if parent `FiscalYear` is `'open'`.
- **`AccountService` (`app/Services/Accounting/AccountService.php`):**
  - `getTree()`: Loads all accounts ordered by `code`, builds nested `children` recursively in memory.
  - `create(array $data)`: Enforces parent exists, `parent->is_group === true`, `parent->is_active === true`, and `parent->type === $data['type']`.
- **`AccountImportService` (`app/Services/Accounting/AccountImportService.php`):**
  - Parses UTF-8/BOM CSV in two formats: **legacy 7-column** (`code,name,type,parent_code,is_group,is_active,description`) or **extended 10-column** (`...,is_cash_equivalent,cash_flow_category,cash_flow_adjustment`).
  - Rejects duplicate DB or in-file codes, validates booleans (`true/false/1/0/yes/no`), validates strict Cash Flow rules (groups cannot set any CF flags; `is_cash_equivalent` only on active asset ledgers with no category/adjustment; `cash_flow_category` only on `asset`/`liability`/`equity`; `cash_flow_adjustment` only on `revenue`/`expense`).
  - Resolves parent-child dependencies iteratively regardless of CSV row order inside `DB::transaction`.
- **`FinancialReportService` (`app/Services/Accounting/FinancialReportService.php`):**
  - **`balanceSheet(string $asOfDate): array`**: Aggregates posted `journal_entry_lines` `<= $asOfDate` per ledger account (assets = `debit - credit`, liabilities/equity = `credit - debit`; includes inactive accounts that have posted history), builds hierarchical Asset/Liability/Equity trees recursively, and computes **unclosed `current_earnings = totalRevenue - totalExpenses`** (`<= $asOfDate`) via `Money::sub`. Checks `is_balanced` (`Assets == Liabilities + Equity + CurrentEarnings`).
  - **`incomeStatement(string $startDate, string $endDate): array`**: Aggregates posted `journal_entry_lines` between `$startDate` and `$endDate` for Revenue (`credit - debit`) and Expense (`debit - credit`) trees, returning `total_revenue`, `total_expenses`, and `net_income`. **Does NOT implement a Cash Flow Statement method.**


---

# 06 — Controllers, Routes & Form Requests

> **Related Docs:** [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [07-frontend-implementation.md](#07-frontend-implementation-vue-3-inertia-v3-typescript) · [14-complete-file-reference.md](#14-complete-accounting-file-reference-inventory)

---

## 1. Complete Accounting Route Reference (`routes/web.php`)

All routes below reside inside `Route::middleware(['auth', 'verified'])->group(...)`. Verified against `php artisan route:list` (`92` total routes across auth, settings, dashboard, and accounting).

### Core Accounting Setup & Calendar
| Method | URI | Route Name | Controller Action | Related Vue Page |
|---|---|---|---|---|
| `GET` | `/accounts` | `accounts.index` | `AccountController@index` | `Accounting/Accounts/Index` |
| `POST` | `/accounts` | `accounts.store` | `AccountController@store` | Redirect (`accounts.index`) |
| `GET` | `/accounts/import-template` | `accounts.import-template` | `AccountImportController@template` | CSV stream download |
| `POST` | `/accounts/import` | `accounts.import` | `AccountImportController@store` | Redirect (`accounts.index`) |
| `GET` | `/taxes` | `taxes.index` | `TaxConfigurationController@index` | `Accounting/Taxes/Index` |
| `POST` | `/taxes` | `taxes.store` | `TaxConfigurationController@store` | Redirect (`taxes.index`) |
| `POST` | `/taxes/setup-defaults` | `taxes.setup-defaults` | `TaxConfigurationController@setupDefaults` | Redirect (`taxes.index`) |
| `PATCH` | `/taxes/{tax}` | `taxes.update` | `TaxConfigurationController@update` | Redirect (`taxes.index`) |
| `GET` | `/fiscal-years` | `fiscal-years.index` | `FiscalYearController@index` | `Accounting/FiscalYears/Index` |
| `POST` | `/fiscal-years` | `fiscal-years.store` | `FiscalYearController@store` | Redirect (`fiscal-years.index`) |
| `POST` | `/fiscal-years/{fiscalYear}/open` | `fiscal-years.open` | `FiscalYearController@open` | Redirect (`fiscal-years.index`) |
| `POST` | `/fiscal-years/{fiscalYear}/close` | `fiscal-years.close` | `FiscalYearController@close` | Redirect (`fiscal-years.index`) |
| `GET` | `/accounting-periods` | `accounting-periods.index` | `AccountingPeriodController@index` | `Accounting/AccountingPeriods/Index` |
| `POST` | `/accounting-periods/{accountingPeriod}/close` | `accounting-periods.close` | `AccountingPeriodController@close` | Redirect back |

### Journal Entries & All Six Vouchers
| Prefix / Group | Actions Exposed (`index`, `create`, `store`, `show`, `post`, etc.) | Controller |
|---|---|---|
| `/journal-entries` | `index`, `show`, `edit` (`/journal-entries/{journalEntry}/edit`), `update` (`PUT`), `post` (`POST`) — **NO `create`, `store`, or `reverse` routes** | `JournalEntryController` |
| `/journal-vouchers` | `index`, `create`, `store`, `show`, `post` | `JournalVoucherController` |
| `/payment-vouchers` | `index`, `create`, `store`, `show`, `post` | `PaymentVoucherController` |
| `/cash-payment-vouchers` | `index`, `create`, `store`, `show`, `post` | `CashPaymentVoucherController` |
| `/cash-receipt-vouchers` | `index`, `create`, `store`, `show`, `post` | `CashReceiptVoucherController` |
| `/cash-sales-invoices` | `index`, `create`, `store`, `show`, `post` | `CashSalesInvoiceController` |
| `/petty-cash-payment-vouchers` | `index`, `create`, `store`, `show`, `post` | `PettyCashPaymentVoucherController` |

### Accounting Reports
| Method | URI | Route Name | Controller Action | Related Vue Page |
|---|---|---|---|---|
| `GET` | `/general-ledger` | `general-ledger.index` | `GeneralLedgerController@index` | `Accounting/GeneralLedger/Index` |
| `GET` | `/trial-balance` | `trial-balance.index` | `TrialBalanceController@index` | `Accounting/TrialBalance/Index` |
| `GET` | `/balance-sheet` | `balance-sheet.index` | `BalanceSheetController@index` | `Accounting/BalanceSheet/Index` |
| `GET` | `/income-statement` | `income-statement.index` | `IncomeStatementController@index` | `Accounting/IncomeStatement/Index` |

*(No route exists for a Cash Flow Statement.)*

---

## 2. Controller Deep-Dive

1. **`AccountController` & `AccountImportController`:**
   - `index()` renders `Accounting/Accounts/Index` with recursive `accounts` tree.
   - `template()` streams UTF-8 BOM CSV with 10 columns (`code,name,type,parent_code,is_group,is_active,description,is_cash_equivalent,cash_flow_category,cash_flow_adjustment`) and sample rows (`1000`, `1110`).
2. **Voucher Controllers (`PaymentVoucherController`, `CashPaymentVoucherController`, `CashReceiptVoucherController`, `CashSalesInvoiceController`, `PettyCashPaymentVoucherController`, `JournalVoucherController`):**
   - `index()`: Paginates 15 records (`latest(date)` -> `latest('id')`). Notice `CRV`, `CSI`, `PCPV`, and `JV` implement server-side `search` and `status` filtering with `->withQueryString()`; `PV` and `CPV` paginate without server-side filters (relying on client-side page filtering on `Index.vue`).
   - `create()`: Supplies scoped active ledger account lists (`type='asset'`, `type='revenue'`, `type='expense'`, or all), `currencies` (`CurrencyService::getActiveCurrencies()`), and `taxes` (`TaxCalculationService::getActiveTaxes()`).
   - `store()`: Passes `$request->validated()` + user ID to the voucher service; redirects to `*.show`.
   - `show()`: Eager-loads lines, line accounts, `lines.taxes`, settlement account, `journalEntry`, `creator`, `poster`, and passes `'taxBreakdown' => $taxPostingHelper->summarizeTaxBreakdownFromLines($voucher->lines)`.
   - `post()`: Invokes service `post()`, redirects to `*.show`.
3. **`JournalEntryController`:**
   - `index()`: Filters by `search`, `status` (`all|draft|posted`), `start_date`, `end_date`, and **`tax_id`** (`JournalEntry::scopeFilterByTax()`), eager-loads `lines.tax` and all 6 polymorphic source vouchers + `lines.taxes`, and appends `applied_taxes` attribute per entry.
   - `show()`: Resolves `sourceVoucher` metadata (`resolveSourceVoucher()`), builds `taxBreakdown` from source voucher lines when present, renders `Accounting/JournalEntries/Show`.
   - `edit()` / `update()` / `post()`: `edit()` returns `entry`, `accounts` (active ledgers plus any currently referenced inactive line accounts), and `taxes`; `update()` delegates to `JournalEntryService::update()`, which enforces `status === 'draft'`.
4. **`TaxConfigurationController`:**
   - `index()` lists all `taxes` (ordered) with mapped `inputAccount`/`outputAccount` + active ledger `accounts`.
   - `store()` validates unique lowercase `code`, `tax_category` (`vat|wht|excise`), `calculation_type` (`percentage|manual_amount`), rate (`0..100`), nullable active ledger account FKs; derives `direction` automatically (`wht` => `'deduct'`, else `'add'`).
   - `setupDefaults()` runs `TaxAccountSeeder` on-demand.
   - `update()` allows updating `name`, `tax_category`, `calculation_type`, `rate`, accounts, and `is_active` while syncing `direction`.
5. **Reporting Controllers:**
   - **`GeneralLedgerController`:** Supports `'empty'`, `'single'` (`account_id`), and `'all'` (`account_id=all` or defaulted to `'all'` when `tax_id` is supplied without `account_id`). In `'all'` mode, paginates 20 accounts per page, aggregates opening balances (`< start_date`) via `DB::table('journal_entry_lines')`, fetches period lines ordered deterministically (`account_id`, `entry_date`, `journal_entry_id`, `line_number`, `id`), computes independent running/closing ETB balances via `Money`, and attaches `allAccountsSummary`.
   - **`TrialBalanceController`:** Queries active ledger accounts (`is_group=false`, `is_active=true`) with posted lines `<= as_of_date`, uses `(float)` arithmetic to compute normal-side debit/credit columns and `$totalDebit` / `$totalCredit` (`abs($totalDebit - $totalCredit) < 0.01`). Note this differs from `FinancialReportService` and `GeneralLedgerController` (see [12](#12-accounting-rules-invariants-technical-enforcement)).
   - **`BalanceSheetController` & `IncomeStatementController`:** Validate query date inputs and delegate to `FinancialReportService`.

---

## 3. Form Requests & Shared Trait Inventory

| Request Class | File Path | Key Validation Rules & Custom Hooks |
|---|---|---|
| `HasCurrencyAndTaxRules` | `app/Http/Requests/Accounting/Concerns/HasCurrencyAndTaxRules.php` | `currencyRules()` (`Rule::enum(Currency::class)`, `exists:currencies,code`), `lineTaxRules()` (`lines.*.taxes.*.tax_code`, `manual_amount >= 0`), `validateCurrencyExchangeRate()` (positive rate required when currency != `ETB`). |
| `StoreAccountRequest` | `app/Http/Requests/Accounting/StoreAccountRequest.php` | Unique `code` (max 30), `name` (max 150), `type` in 5 account types, `parent_id` exists in `accounts`, `is_group`, `is_active`. (Does not expose cash-flow columns.) |
| `ImportAccountsRequest` | `app/Http/Requests/Accounting/ImportAccountsRequest.php` | `file` required, `mimes:csv,txt`, `max:5120`. |
| `StorePaymentVoucherRequest` | `app/Http/Requests/Accounting/StorePaymentVoucherRequest.php` | `bank_account_id` active asset ledger, `payment_method` (`bank_transfer|cheque|other`), `payment_type` (`direct_expense|payable_settlement`), `lines.*.amount > 0`, **`lines.*.cash_flow_activity` REQUIRED** (`operating|investing|financing`), blocks `bank_account_id` on lines, enforces `liability` on `payable_settlement`. |
| `StoreCashPaymentVoucherRequest` | `app/Http/Requests/Accounting/StoreCashPaymentVoucherRequest.php` | `cash_account_id` active asset ledger, `payment_method` (`cash|other`), `payment_type`, `lines.*.amount > 0`, blocks `cash_account_id` on lines. *Omits `lines.*.cash_flow_activity` rule!* |
| `StoreCashReceiptVoucherRequest` | `app/Http/Requests/Accounting/StoreCashReceiptVoucherRequest.php` | `receiving_account_id` active asset ledger, `payment_method` (`cash|bank_transfer|cheque|other`), `lines.*.amount > 0`, blocks `receiving_account_id` on lines. *Omits `lines.*.cash_flow_activity` rule!* |
| `StoreCashSalesInvoiceRequest` | `app/Http/Requests/Accounting/StoreCashSalesInvoiceRequest.php` | `receiving_account_id` active asset ledger, `lines.*.account_id` active `revenue` ledger, `lines.*.amount > 0`. |
| `StorePettyCashPaymentVoucherRequest` | `app/Http/Requests/Accounting/StorePettyCashPaymentVoucherRequest.php` | `petty_cash_account_id` active asset ledger, `lines.*.account_id` active `expense` ledger, `lines.*.amount > 0`, blocks `petty_cash_account_id` on lines. |
| `StoreJournalVoucherRequest` | `app/Http/Requests/Accounting/StoreJournalVoucherRequest.php` | `lines` `min:2`, `lines.*.cash_flow_activity` (`nullable|in:operating,investing,financing`), `debit` XOR `credit > 0`, validates currency & taxes, checks balanced totals using `TaxCalculationService::calculateLine()`. |
| `UpdateJournalEntryRequest` | `app/Http/Requests/Accounting/UpdateJournalEntryRequest.php` | `lines` `min:2`, `lines.*.tax_id` nullable exists, `lines.*.cash_flow_activity` (`nullable|in:operating,investing,financing`), `debit` XOR `credit > 0`, checks `totalDebit == totalCredit`. |


---

# 07 — Frontend Implementation (Vue 3, Inertia v3, TypeScript)

> **Related Docs:** [01-project-architecture.md](#01-project-architecture) · [06-controllers-routes-and-requests.md](#06-controllers-routes-form-requests) · [08-accounting-workflows.md](#08-end-to-end-accounting-erp-workflows)

---

## 1. Frontend Stack, Type Safety & Utilities

- **Framework:** Vue 3 (`<script setup lang="ts">`) + Inertia.js v3 (`useForm`, `usePage`, `Link`, `router`) + Wayfinder typed route imports (`@/routes`, `@/routes/accounts`, `@/routes/journal-entries`, `@/routes/general-ledger`, `@/routes/trial-balance`).
- **Type Definitions (`resources/js/types/accounting.ts`):** Defines `CurrencyOption`, `TaxCategory`, `TaxCalculationType`, `TaxDirection`, `TaxOption`, `LineTaxSelection`, `CalculatedTaxItem`, `TaxBreakdownItem`, `TaxBreakdownSummary`, `LineTaxCalculation`, and `VoucherTaxTotals`.
- **Precision Browser Money (`resources/js/lib/decimalMoney.ts`):** Uses native JavaScript `BigInt` (`INTERNAL_SCALE = 8`, `SCALE_FACTOR = 10n ** 8n`) with HALF_UP rounding (`divideAndRoundHalfUp`) for `roundDecimal`, `addDecimal`, `subDecimal`, `convertToEtb`, `percentageOf`, `compareDecimal`, and `formatDecimalMoney`. Matches backend `App\Support\Accounting\Money` without external JS decimal dependencies.
- **Live Browser Tax Engine (`resources/js/lib/taxCalculator.ts`):**
  - `calculateVoucherLine(baseAmountInput, exchangeRateInput, selections, availableTaxes)` mirrors backend `TaxCalculationService::calculateLine()` (`net = base + VAT + Excise - WHT`, preventing duplicates and validating non-negative manual amounts).
  - `aggregateVoucherTotals(lines, currencyCode, exchangeRateInput, availableTaxes)` mirrors `VoucherTaxPostingHelper::prepareSingleAmountVoucher()` and builds `tax_breakdown` grouped by `tax_id`.
- **Display Formatting (`resources/js/lib/accountingFormat.ts`):** `formatAmount` (`en-ET`, 2 decimals), `formatShortDate` (`YYYY-MM-DD`), `formatDisplayDate` (`en-GB`, UTC).

---

## 2. Reusable Accounting & DrongoERP Components (`resources/js/components/Accounting/`)

| Component | Purpose & Reusable API | Consumers |
|---|---|---|
| `DrongoPageHeader.vue` | Page title (`24px`), pipe-delimited breadcrumbs, `#actions` slot, subtle bottom border | `Accounts`, `FY`, `Periods`, `Taxes`, `JE/*`, `JV/*`, `GL`, `TB`, `BS`, `IS` |
| `DrongoKpiStrip.vue` | Horizontal 2/3/4-column KPI bar (`tone`, `valueTone`, `prefix`, `suffix`, Lucide icon) | Core accounting pages, reports, `JE`, `JV` |
| `DrongoTableCard.vue` | White card with integrated search input (`v-model:search`), `#toolbar-left`, `#toolbar-right`, overflow table, `#footer` | Same |
| `DrongoStatusBadge.vue` | Outlined/solid status pills (`success`, `warning`, `danger`, `info`, `neutral`) | CoA, FY, Periods, Taxes, JE, JV, TB |
| `DrongoModal.vue` | Accessible `Teleport` dialog with Escape key handler, `#footer` slot | `Accounts/Index`, `Taxes/Index`, `FiscalYears/Index` |
| `DrongoFilterDrawer.vue` | Right-hand `320px` slide-over drawer with `Filter` (`#f08109`) & `Reset` (`#ef4444`) actions | `GeneralLedger/Index`, `JournalEntries/Index` |
| `SearchableSelect.vue` | Keyboard-navigable, filterable combobox supporting `drongo` and `card` variants, sublabels, disabled options, clearable mode | **Used across CoA, all vouchers, reports, Taxes, Currency** |
| `CurrencyExchangeFields.vue` | Renders Currency `SearchableSelect`; hides exchange rate when `is_base` (`ETB`), renders `1 CCY = ? ETB` numeric input otherwise | All 6 voucher `Create.vue` pages |
| `TaxMultiSelect.vue` | Multi-select dropdown with tag chips, duplicate prevention, inline manual `excise` amount input, and `disabledCodes` support (e.g., blocking Input VAT on payable lines) | All 6 voucher `Create.vue` pages |
| `VoucherCalculationSummary.vue` | Live sticky/card breakdown table showing Base, per-tax rows (`rate_label`, transaction currency, ETB), Total Tax, Net Payable/Receivable, and ETB Equivalent | `PV`, `CPV`, `CRV`, `CSI`, `PCPV` `Create.vue` pages |
| `VoucherShowTaxSummary.vue` | Read-only itemized tax breakdown rendered on all 6 voucher `Show.vue` pages and `JournalEntries/Show.vue` | All 6 voucher `Show.vue` + `JE/Show.vue` |
| `AccountTree.vue` | Recursive table-row component for Chart of Accounts (`toggleExpand`, `createChild`, GL deep link) | `Accounting/Accounts/Index.vue` |
| `AccountRows.vue` | Recursive hierarchical row renderer (`20 + depth * 24px` indent) for nested financial report trees | `BalanceSheet/Index.vue`, `IncomeStatement/Index.vue` |

---

## 3. Page Inventory & Styling / Layout Divergence

All **30 pages** live under `resources/js/pages/Accounting/`. However, inspecting them reveals **three distinct layout eras** coexisting in the repository:

1. **DrongoERP Persistent-Layout Pages (16 pages):** Do not import `AppLayout` (relying on `resources/js/app.ts` to wrap automatically) and use `DrongoPageHeader`, `DrongoKpiStrip`, `DrongoTableCard`, `SearchableSelect`:
   - `Accounts/Index.vue` (Note: Create modal supports `code`, `name`, `type`, `parent_id`, `description`, `is_group`, `is_active`, plus CSV import modal, **not** `is_cash_equivalent`/`cash_flow_*` UI inputs)
   - `BalanceSheet/Index.vue`, `IncomeStatement/Index.vue`, `TrialBalance/Index.vue`, `GeneralLedger/Index.vue`
   - `FiscalYears/Index.vue`, `AccountingPeriods/Index.vue`, `Taxes/Index.vue`
   - `JournalEntries/{Index,Show,Edit}.vue`
   - `JournalVouchers/{Index,Create,Show}.vue` (Note: `JournalVouchers/Create.vue` lines 467–497 render **two** `description` `<input>` elements in adjacent columns, with the first `<td>` bundling `line.description` + `line.cash_flow_activity` above a second `<td>` `line.description` input!)
2. **Tailored Card-Style Pages Without Explicit `AppLayout` (6 pages):** `PaymentVouchers/{Index,Create,Show}.vue` and `CashPaymentVouchers/{Index,Create,Show}.vue` rely on `app.ts` for the outer `AppLayout`, while using Tailwind utility cards (`rounded-xl border bg-white`) and `variant="card"` on `CurrencyExchangeFields` and `SearchableSelect`.
3. **Explicit `<AppLayout>` Wrapped Pages (9 pages):** `CashReceiptVouchers/{Index,Create,Show}.vue`, `CashSalesInvoices/{Index,Create,Show}.vue`, `PettyCashPaymentVouchers/{Index,Create,Show}.vue` wrap `<AppLayout>` inside their `<template>` even though `resources/js/app.ts` already assigns `AppLayout` as the Inertia layout.

### Cash Flow Inputs in Voucher Creation UIs
- **Included in UI:** `PaymentVouchers/Create.vue` (`required` select), `CashPaymentVouchers/Create.vue` (`required` select), `CashReceiptVouchers/Create.vue` (`required` select), `JournalVouchers/Create.vue` (optional select), `JournalEntries/Edit.vue` (optional select).
- **Absent in UI (and DB):** `CashSalesInvoices/Create.vue`, `PettyCashPaymentVouchers/Create.vue`.

### Journal Entry Details (`JournalEntries/Show.vue`) Caveat
`JournalEntries/Show.vue` renders an orange **Edit Entry** `<Link href="/journal-entries/${entry.id}/edit">` button unconditionally without `v-if="entry.status === 'draft'"`, even though `JournalEntryService::update()` rejects posted entries on submit. There is no Reverse button in the UI.


---

# 08 — End-to-End Accounting & ERP Workflows

> **Related Docs:** [02-accounting-module-overview.md](#02-accounting-module-overview) · [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [06-controllers-routes-and-requests.md](#06-controllers-routes-form-requests) · [12-accounting-rules-and-design-decisions.md](#12-accounting-rules-invariants-technical-enforcement)

Every workflow below documents both the **Accounting Perspective** (business trigger, DR/CR entries, tax treatment, financial statement effect) and the **Developer Execution Flow** (Vue -> Route -> FormRequest -> Controller -> Service -> DB).

---

## 1. Overall Multi-Currency Voucher-to-Ledger Posting Flow

```mermaid
sequenceDiagram
    actor User
    participant Vue as Voucher Create.vue + taxCalculator.ts
    participant Req as Store*VoucherRequest
    participant Ctrl as VoucherController
    participant Svc as VoucherService
    participant Helper as VoucherTaxPostingHelper
    participant JESvc as JournalEntryService
    participant DB as MySQL / SQLite

    User->>Vue: Select CCY, rate, accounts, amounts, taxes
    Vue-->>User: Live BigInt preview (Base, per-tax rows, Net, ETB)
    User->>Ctrl: POST /payment-vouchers (draft)
    Ctrl->>Req: Validate currency, rate > 0, active ledger accounts, taxes
    Req->>Svc: create(validated, userId)
    Svc->>Helper: prepareSingleAmountVoucher(data)
    Helper-->>Svc: Independent server-side totals (CCY + ETB)
    Svc->>DB: Insert voucher header + lines + voucher_line_taxes (status=draft)
    Svc-->>Ctrl: Redirect to show page

    User->>Ctrl: POST /payment-vouchers/{id}/post
    Ctrl->>Svc: post(id, userId)
    Svc->>DB: lockForUpdate() voucher
    Svc->>Helper: buildJournalLinesForPosting(side, settlementAccountId)
    Helper->>DB: Check settlement account is_cash_equivalent=true
    Helper->>Helper: Recompute taxes, snapshot posted_account_id, build balanced ETB lines
    Svc->>JESvc: create(entry_date, lines in ETB)
    Svc->>JESvc: post(entry_id, userId)
    JESvc->>DB: Require OPEN FiscalYear + OPEN AccountingPeriod for entry_date
    JESvc->>DB: Mark JE posted + stamp fiscal_year_id & accounting_period_id
    Svc->>DB: Update voucher status=posted, journal_entry_id, posted_at
```

---

## 2. Voucher Accounting Treatments (DR / CR Breakdown)

### A. Purchase-Side Vouchers (`PaymentVoucher`, `CashPaymentVoucher`, `PettyCashPaymentVoucher`)
- **Business Event:** Purchasing goods/services via bank (`PV`), cash box (`CPV`), or petty cash (`PCPV`), OR settling an existing Accounts Payable liability (`PV`/`CPV` with `payment_type = 'payable_settlement'`).
- **Illustrative Multi-Currency + Multi-Tax Scenario (`PV` / `CPV`):** `1,000.00 USD` (`1 USD = 155 ETB`), `15% VAT` (`150.00 USD`), `Excise` (`50.00 USD`), `WHT 3%` (`30.00 USD`):
  - **Transaction Currency:** `Base 1,000.00 + VAT 150.00 + Excise 50.00 - WHT 30.00 = 1,170.00 USD` Net Payable.
  - **Posted ETB Journal Entry (`JournalEntry`):**
    - `DR` Allocation Expense Account: `155,000.00 ETB` (`1,000 * 155`)
    - `DR` Input VAT (`vat_15` `input_account_id`, `tax_id` set): `23,250.00 ETB` (`150 * 155`)
    - `DR` Excise Tax Expense (`excise` `input_account_id`, `tax_id` set): `7,750.00 ETB` (`50 * 155`)
    - `CR` WHT Payable (`wht_3` `input_account_id`, `tax_id` set): `4,650.00 ETB` (`30 * 155`)
    - `CR` Bank / Cash Account (`settlementAccount`, `cash_flow_activity` attached): `181,350.00 ETB` (`1,170 * 155`)
    - *Total DR = `186,000.00 ETB`; Total CR = `186,000.00 ETB` (strictly balanced).*
- **Payable Settlement Guard:** When `payment_type === 'payable_settlement'` or allocation account is `liability`, `TaxCalculationService` blocks `vat` (`rate > 0`) and `excise` so input taxes already recognized on vendor bills cannot be double-deducted, while still allowing `WHT` deduction (`DR AP 100%, CR WHT Payable 3%, CR Bank 97%`).

### B. Sale / Receipt Vouchers (`CashReceiptVoucher`, `CashSalesInvoice`)
- **Business Event:** Collecting customer payment (`CRV`) or recording direct cash sale (`CSI` — line accounts restricted to `revenue`).
- **Posted ETB Journal Entry (`side = 'sale'`):**
  - `DR` Receiving Bank/Cash Account (net ETB received, `cash_flow_activity` or `'operating'` default on `CSI`)
  - `DR` WHT Receivable (`wht_3` / `wht_30` `output_account_id`, withheld by customer)
  - `CR` Revenue / Allocation Accounts (`base_amount_etb`)
  - `CR` Output VAT (`vat_15` `output_account_id`)
  - `CR` Excise Tax Payable (`excise` `output_account_id`)

### C. Dual-Sided Journal Voucher (`JournalVoucher`)
- Supports arbitrary balanced `DR`/`CR` lines in transaction currency with optional per-line taxes (`isDebit ? purchase : sale`) and `cash_flow_activity`.
- On `post()` (`JournalVoucherService`), aggregates taxes by `tax_id:account_id:side`, validates debit = credit in transaction currency, and absorbs `<= 0.05 ETB` multi-line currency rounding drift into `lastBaseCreditIdx`.

---

## 3. Journal Entry Lifecycle & Draft Editing Workflow

```mermaid
flowchart LR
    Draft["Draft Journal Entry (via Service / Voucher Post)"] -->|Edit View / Update| Updated["Updated Draft (UpdateJournalEntryRequest + JournalEntryService::update)"]
    Draft -->|POST /journal-entries/id/post| OpenCheck{"Open FiscalYear & Open AccountingPeriod?"}
    OpenCheck -->|No| Err["ValidationException (entry_date)"]
    OpenCheck -->|Yes| Posted["Posted Journal Entry (Immutable; FK fiscal_year_id & accounting_period_id)"]
    Posted -->|Direct Edit Attempt| Block["Blocked by JournalEntryService::update() & Model booted()"]
    Posted -->|Service Reverse Only| Reversal["Reversal JE (status=posted, reverses_entry_id set)"]
```

---

## 4. Reporting Data Flows (`GL`, `TB`, `BS`, `IS`)

```mermaid
flowchart TD
    JE[("journal_entries (status='posted')")] --> JEL[("journal_entry_lines (ETB)")]
    JEL -->|By account + tax_id + < start_date / range| GL["GeneralLedgerController (Single or All Accounts 20/page)"]
    JEL -->|Active ledgers <= as_of_date| TB["TrialBalanceController (Float math, active accounts only)"]
    JEL -->|All ledgers <= as_of_date + Revenue-Expense earnings| BS["FinancialReportService::balanceSheet() (BCMath Money, recursive trees)"]
    JEL -->|Revenue/Expense ledgers in start_date..end_date| IS["FinancialReportService::incomeStatement() (BCMath Money, net_income)"]
```

- **General Ledger Calculation (`GeneralLedgerController`):**
  - `Opening Balance` = posted sum (`< start_date`) normalized by normal balance (`Asset`/`Expense` -> `debit - credit`; `Liability`/`Equity`/`Revenue` -> `credit - debit`).
  - `Period Lines` ordered strictly by `account_id`, `entry_date`, `journal_entry_id`, `line_number`, `id`. Running balance updates deterministically per row inside each account's isolated bucket; in `All Accounts` mode, accounts are paginated `20` per page and each group exposes its own `opening_balance`, `period_debit`, `period_credit`, and `closing_balance`.
- **Balance Sheet Unclosed Earnings (`FinancialReportService::balanceSheet()`):**
  - Computes cumulative `Revenue (credit - debit)` minus `Expenses (debit - credit)` `<= as_of_date` as `current_earnings` so the Balance Sheet balances continuously without needing an annual closing entry.


---

# 09 — Terminal Commands & Implementation History

> **Related Docs:** [03-database-schema.md](#03-database-architecture-schema-reference) · [10-testing-and-quality-assurance.md](#10-testing-quality-assurance) · [15-deployment-and-maintenance.md](#15-deployment-migration-operational-maintenance)

> [!IMPORTANT]
> **Evidence Transparency Notice:** `C:\dev\mini-biz-erp` is **not** a Git repository (no `.git/` folder exists), and live terminal access to external OS PSReadLine history files outside the project directory was blocked by sandbox permissions during this session. Therefore:
> - **Section A** reproduces historical commands up to `2026-12-08` previously documented in `docs/handover/09-terminal-commands.md`.
> - **Section B** documents commands **inferred from repository artifacts** (`database/migrations/`, `composer.json`, `package.json`) for the `2026-12-10` through `2026-12-13` phases.
> - **Section C** gives recommended equivalent Artisan/npm commands for reproducing these stages. No inferred command is presented as verified historical execution.

---

## 1. Chronological Implementation Timeline (From Repository Migrations & Evidence)

| Stage & Date | Implemented Scope | Migrations / Key Files Created | Evidence Status |
|---|---|---|---|
| **Stage 1 (`2026-12-02`)** | Chart of Accounts foundation & hierarchy UI | `2026_12_02_111003_create_accounts_table.php`, `Account`, `AccountService`, `AccountController`, `Accounts/Index.vue`, `AccountTree.vue` | Recovered via `docs/handover/09-terminal-commands.md` + files |
| **Stage 2 (`2026-12-03`–`07`)** | Journal Entries, Reversal FK, Reference Number, General Ledger, Trial Balance | `2026_12_03_140934`, `141013`, `2026_12_04_114718`, `2026_12_07_084523`, `JournalEntryService`, `GeneralLedgerController`, `TrialBalanceController` | Recovered + files |
| **Stage 3 (`2026-12-07`–`08`)** | 6 Operational Vouchers (PV, CPV, JV, CRV, CSI, PCPV) + CSV Account Import | `2026_12_07_090932`..`2026_12_08_133009` (`create_payment_vouchers_table` through `create_petty_cash_payment_voucher_lines_table` + 3 corrective PV migrations) | Recovered + files |
| **Stage 4 (`2026-12-10`)** | Pending PCPV constraint reconciliation + Multi-Currency (`ETB/USD/EUR/GBP`), Multi-Tax (`taxes`, `voucher_line_taxes`), Separate Tax Breakdown, JE Tax Filter, All-Accounts GL, `wht_30` rename, DrongoERP UI Redesign | `2026_12_10_000001` through `2026_12_10_000006`, `Money`, `Currency` enum, `CurrencyService`, `TaxCalculationService`, `TaxAccountResolver`, `VoucherTaxPostingHelper`, `TaxConfigurationController`, `CurrencySeeder`, `TaxAccountSeeder`, `Drongo*` components, `decimalMoney.ts`, `taxCalculator.ts` | **Inferred from timestamps, seeders & tests** (`2026-12-10`) |
| **Stage 5 (`2026-12-11`–`13`)** | Fiscal Years & Monthly Accounting Periods + Balance Sheet + Income Statement + Cash Flow Statement groundwork (Account flags + `cash_flow_activity` columns + extended 10-col CSV import + `GL` tax filter) | `2026_12_11_073646`, `080626`, `082646`, `185800`, `2026_12_12_074014`, `2026_12_13_191925`, `2026_12_13_204444`, `FiscalYear*`, `AccountingPeriod*`, `FinancialReportService`, `BalanceSheet*`, `IncomeStatement*`, `AccountImportTest`, `BalanceSheetTest`, `IncomeStatementTest` | **Inferred from timestamps & tests** (`2026-12-11`–`13`) |

---

## A. Recovered Historical Commands (Up to `2026-12-08`, via `docs/handover/09-terminal-commands.md`)

*(These commands were recorded in `docs/handover/09-terminal-commands.md` from PSReadLine history lines `16–144` and `1312–2117`.)*

```powershell
# Stage 1 (CoA rebuild after rolling back earlier draft migrations)
php artisan make:migration create_accounts_table
php artisan migrate
php artisan make:model Accounting/Account
php artisan make:request Accounting\StoreAccountRequest
composer dump-autoload
php artisan optimize:clear
php artisan make:controller Accounting/AccountController
npm run build

# Stage 2 (Journal Entries, GL, TB)
php artisan make:migration create_journal_entries_table
php artisan make:migration create_journal_entry_lines_table
php artisan make:model Accounting/JournalEntry
php artisan make:model Accounting/JournalEntryLine
php artisan make:class Services/Accounting/JournalEntryService
php artisan make:controller Accounting/JournalEntryController
php artisan migrate
php artisan make:migration add_reversal_reference_to_journal_entries_table
php artisan make:controller Accounting/GeneralLedgerController
php artisan make:controller Accounting/TrialBalanceController
php artisan make:migration add_reference_number_to_journal_entries_table --table=journal_entries
php artisan migrate

# Stage 3 (Vouchers & Import)
php artisan make:migration create_payment_vouchers_table
php artisan make:migration create_payment_voucher_lines_table
php artisan make:migration add_missing_columns_to_payment_vouchers_table
php artisan make:migration complete_payment_vouchers_table
php artisan make:migration add_payment_voucher_fields
php artisan make:migration create_cash_payment_vouchers_table
php artisan make:migration create_cash_payment_voucher_lines_table
php artisan make:migration create_journal_vouchers_table
php artisan make:migration create_journal_voucher_lines_table
php artisan make:migration create_cash_receipt_vouchers_table
php artisan make:migration create_cash_receipt_voucher_lines_table
php artisan make:migration create_cash_sales_invoices_table
php artisan make:migration create_cash_sales_invoice_lines_table
php artisan make:migration create_petty_cash_payment_vouchers_table
php artisan make:migration create_petty_cash_payment_voucher_lines_table
php artisan migrate
php artisan migrate:status
```

---

## B. Commands Inferred from Project Configuration & Recent Files (`2026-12-10`–`2026-12-13`)

- **Database seeding:** `php artisan db:seed --class=CurrencySeeder`, `php artisan db:seed --class=TaxAccountSeeder`
- **Verification scripts defined in `composer.json` and `package.json`:**
  - `php artisan test` (Pest runner)
  - `npm run types:check` (`vue-tsc --noEmit`)
  - `npm run build` (`vp build`)
  - `composer run test` (`config:clear`, `pint --test`, `phpstan analyse`, `php artisan test`)
  - `composer run lint` (`pint --parallel`)

---

## C. Recommended Equivalent Commands to Reproduce Stage 4 & Stage 5 on a New Implementation

```powershell
# Create Currency, Tax, Fiscal Year, Period, and Cash-Flow Migrations
php artisan make:migration create_currencies_table
php artisan make:migration create_taxes_and_voucher_line_taxes_tables
php artisan make:migration add_currency_and_tax_columns_to_vouchers
php artisan make:migration create_fiscal_years_table
php artisan make:migration create_accounting_periods_table
php artisan make:migration add_fiscal_year_and_accounting_period_to_journal_entries_table --table=journal_entries
php artisan make:migration add_cash_flow_classifications_to_accounts_table --table=accounts
php artisan make:migration add_cash_flow_activity_to_journal_entry_lines_table --table=journal_entry_lines
php artisan make:migration add_cash_flow_activity_to_journal_voucher_lines_table --table=journal_voucher_lines
php artisan make:migration add_cash_flow_activity_to_payment_voucher_lines

# Create Enum, Seeders, Controllers & Requests (note: Artisan has no built-in make:service; make:class creates classes)
php artisan make:enum Enums/Currency --string
php artisan make:seeder CurrencySeeder
php artisan make:seeder TaxAccountSeeder
php artisan make:controller Accounting/FiscalYearController
php artisan make:controller Accounting/AccountingPeriodController
php artisan make:controller Accounting/TaxConfigurationController
php artisan make:controller Accounting/BalanceSheetController
php artisan make:controller Accounting/IncomeStatementController
php artisan make:request Accounting/UpdateJournalEntryRequest

# Execute Migrations, Seed Tax Chart of Accounts, Inspect Routes & Verify Build
php artisan migrate
php artisan db:seed --class=TaxAccountSeeder
php artisan route:list
npm run types:check
npm run build
php artisan test
```


---

# 10 — Testing & Quality Assurance

> **Related Docs:** [08-accounting-workflows.md](#08-end-to-end-accounting-erp-workflows) · [12-accounting-rules-and-design-decisions.md](#12-accounting-rules-invariants-technical-enforcement) · [14-complete-file-reference.md](#14-complete-accounting-file-reference-inventory)

---

## 1. Live Verification Results (Executed `2026-12-14`)

All checks below were executed directly against the unmodified repository in this session:

| Check / Command | Scope | Result | Details |
|---|---|---|---|
| `php artisan test` | Full Pest test suite (Auth, Dashboard, Settings, Unit Accounting, Feature Accounting) | **PASSED** (`exit 0`) | **83 passed (83 tests, 945 assertions)** in `44.26s` on SQLite `:memory:` (`phpunit.xml`). |
| `npm run types:check` | `vue-tsc --noEmit` across Vue 3 + TypeScript frontend | **PASSED** (`exit 0`) | **0 errors** (`18s`). |
| `php vendor/bin/phpstan analyse` | Larastan static analysis (`phpstan.neon`, `level: 7`) on `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/` | **FAILED** (`exit 1`) | **290 errors** (primarily missing `@property` annotations on Eloquent models for dynamically added currency/tax/fiscal attributes, generic `Builder<TModel>` parameters, and resource/nullable type narrowing). Note `composer run test` runs `pint --test` and `phpstan analyse` before `php artisan test`, so `composer run test` will currently fail at the PHPStan step. |

---

## 2. Test Architecture & Fiscal Year Fixture Requirement

All tests inherit from `Tests\TestCase` and use `Illuminate\Foundation\Testing\RefreshDatabase` against **SQLite `:memory:`** (`phpunit.xml`).
Because `JournalEntryService::post()` mandates that `entry_date` fall inside an **`open` `FiscalYear` and `open` `AccountingPeriod`**, every feature test that posts entries or vouchers prepares `FY-2026` in `setUp()` (or inline):

```php
$fiscalYear = app(FiscalYearService::class)->create([
    'name' => 'Fiscal Year 2026',
    'code' => 'FY-2026',
    'start_date' => '2026-01-01',
    'end_date' => '2026-12-31',
], $this->user->id);

app(FiscalYearService::class)->open($fiscalYear);
```

Additionally, voucher tests set `'is_cash_equivalent' => true` on settlement asset accounts and invoke `$this->seed(TaxAccountSeeder::class)` so tax account mappings resolve cleanly.

---

## 3. Accounting Test Suites Inventory (`41` Accounting Tests across `10` Files)

| Test File | Tests | Key Verified Behaviors |
|---|---|---|
| `tests/Unit/Accounting/MoneyAndCurrencyTest.php` | 4 | BCMath anti-float-drift (`0.10 + 0.20 === 0.30`), percentage/FX math, `HALF_UP` rounding (`15.495 -> 15.50`), `Currency` enum helpers, rejecting zero/negative FX rate or unknown currency. |
| `tests/Unit/Accounting/TaxCalculationAndSeederTest.php` | 6 | Idempotent `TaxAccountSeeder`, `1000 USD * 155` + `15% VAT` + `3% WHT` + `50 USD Excise` calculation (`1,170 USD / 181,350 ETB`), `vat_0`, `wht_30`, duplicate/negative excise rejection, payable Input VAT block, `taxes.store`/`update`/`setup-defaults`. |
| `tests/Feature/Accounting/AccountImportTest.php` | 7 | Extended 10-col CSV import with `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`; backward-compatible 7-col CSV; rejecting `is_cash_equivalent` on group/inactive/liability accounts; rejecting `cash_flow_adjustment` on asset accounts; invalid category rejection; template download headers. |
| `tests/Feature/Accounting/AccountingModuleTest.php` | 2 | Authenticated rendering of CoA, JE Index, GL, TB; confirms `journal-entries.create`/`.store`/`.reverse` routes are absent while `.edit`/`.update` exist; end-to-end CoA -> JE draft -> unbalanced rejection -> balanced update -> post -> GL & TB verification -> posted JE edit rejection. |
| `tests/Feature/Accounting/BalanceSheetTest.php` | 3 | Recursive group totals (`Assets`, `Liabilities`, `Equity`), unclosed `current_earnings = Revenue - Expenses`, `is_balanced = true`, default current date, invalid `as_of_date` validation redirect. |
| `tests/Feature/Accounting/IncomeStatementTest.php` | 3 | Hierarchical `Revenue` & `Expenses` totals over date range, `net_income`, default YTD range, rejecting `end_date < start_date`. |
| `tests/Feature/Accounting/GeneralLedgerAllAccountsTest.php` | 4 | `account_id=all` excludes group accounts, includes inactive accounts with historical postings, excludes unused inactive accounts, isolates opening/running/closing ETB balances per account, foreign-currency ETB reporting, `tax_id` filtering in single & all modes, invalid parameter rejection. |
| `tests/Feature/Accounting/JournalEntryTaxFilterTest.php` | 2 | Service `update()` & `reverse()` preserve `cash_flow_activity`; filtering JE index by individual `tax_id` (`vat_15`, `wht_3`, `wht_30`, `excise`) across all 6 voucher modules while preserving pagination query params. |
| `tests/Feature/Accounting/SeparateTaxBreakdownTest.php` | 1 | PV with `vat_0`, `vat_15`, `wht_3`, `wht_30`, `excise` displays separate tax rows on `PaymentVouchers/Show` and `JournalEntries/Show` and generates distinct `JournalEntryLine`s with `tax_id`. |
| `tests/Feature/Accounting/VoucherMultiCurrencyAndTaxTest.php` | 9 | All 6 voucher `Create` Inertia props; USD/EUR multi-tax posting & GL/TB impact for PV, CPV, PCPV, CRV, CSI, and JV; payable settlement Input VAT guard on PV; JV `cash_flow_activity` passthrough & multi-tax balancing; invalid FX / negative excise / unmapped tax rejection. |

---

## 4. Running Targeted Tests & Coverage Gaps

```powershell
# Run all accounting tests only
php artisan test tests/Unit/Accounting tests/Feature/Accounting

# Run a single test file
php artisan test tests/Feature/Accounting/VoucherMultiCurrencyAndTaxTest.php

# Run frontend TypeScript check
npm run types:check
```

### Known Coverage Gaps
1. **No MySQL-specific test execution:** `phpunit.xml` runs exclusively on SQLite `:memory:`, so MySQL `CHECK` constraints (`chk_journal_lines_*`) and strict MySQL FK creation ordering are not exercised by CI/Pest tests.
2. **No dedicated `FiscalYearController` / `AccountingPeriodController` HTTP tests:** Opening, closing, overlapping-year HTTP errors, and closing-with-open-periods HTTP endpoints are exercised only at the service layer or via test setup helpers rather than HTTP controller tests.
3. **No UI E2E browser suite (Playwright/Dusk):** Vue component interactions (`TaxMultiSelect`, `SearchableSelect`, `CurrencyExchangeFields`) are verified only statically by `vue-tsc`.
4. **No Cash Flow Statement tests** beyond CSV import & column storage, because the Cash Flow report itself is not implemented.
5. **PHPStan (`phpstan analyse`) fails with 290 errors** at Level 7 and needs PHPDoc `@property` / generic typing cleanup before `composer run test` can pass end-to-end.


---

# 11 — Guide: Integrating This Accounting Module into an Existing ERP

> **Related Docs:** [01-project-architecture.md](#01-project-architecture) · [03-database-schema.md](#03-database-architecture-schema-reference) · [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [12-accounting-rules-and-design-decisions.md](#12-accounting-rules-invariants-technical-enforcement) · [15-deployment-and-maintenance.md](#15-deployment-migration-operational-maintenance)

This guide explains how to introduce the MiniBiz ERP Accounting Module into an **already-existing** Laravel + Vue/Inertia ERP without rewriting existing operational modules (Sales, Inventory, Procurement, HR, CRM) or causing table/route/layout collisions.

---

## 1. Portability Classification Matrix

| Category | Components from MiniBiz | Adaptation Strategy in Target ERP |
|---|---|---|
| **A. Directly Reusable (Minimal Changes)** | `App\Support\Accounting\Money`, `App\Enums\Currency`, `Account`, `FiscalYear`, `AccountingPeriod`, `JournalEntry`, `JournalEntryLine`, `Currency`, `Tax`, `VoucherLineTax`, `HasVoucherTaxes`, `CurrencyService`, `TaxCalculationService`, `TaxAccountResolver`, `JournalEntryService`, `FinancialReportService`, `decimalMoney.ts`, `taxCalculator.ts`, `types/accounting.ts` | Copy namespaces cleanly; only adjust `User::class` FK namespace if your user model differs, and check `Money` requires `ext-bcmath`. |
| **B. Needs Schema / Service Adaptation** | Six standalone voucher modules (`PV`, `CPV`, `JV`, `CRV`, `CSI`, `PCPV`), `VoucherTaxPostingHelper`, `JournalEntry::resolveSourceVoucher()`, `scopeFilterByTax()`, migrations | Fix MySQL `tax_id` migration ordering before running fresh migrations (`taxes` BEFORE `journal_entry_lines`). Add/map polymorphic or FK references if your ERP already has Invoices/Purchase Orders/Vendor Bills. |
| **C. Depends on Target ERP Architecture** | Route middleware (`auth`, `verified`), FormRequest `authorize()`, sidebar menu (`AppSidebar.vue`), Inertia shared props (`HandleInertiaRequests`), UI design tokens (`Drongo*` styling) | Wire into your ERP's RBAC (`spatie/laravel-permission` or Laravel Policies), replace `Drongo*` Tailwind shell with your existing layout, and add permission checks to every controller/request. |
| **D. MiniBiz-Specific Patterns NOT to Copy Blindly** | `uniqid()` temporary voucher numbers, hardcoded ETB as base currency, missing authorization (`authorize(): true`), `TrialBalanceController` float arithmetic & active-only filtering, missing `cash_flow_activity` column on `CSI`/`PCPV` and missing validation on `CPV`/`CRV` requests, unexposed `JournalEntryService::reverse()` route | Replace `uniqid()` with gapless/locking sequence counters (`fiscal_year + seq`), make base currency configurable, unify `TrialBalanceController` to use `Money` (BCMath), and expose `JournalEntryService::reverse()` UI/route cleanly. |

---

## 2. Step-by-Step Integration Sequence

### Stage 1: Assessment & Collision Audit
1. Check existing tables for name collisions: `accounts`, `journal_entries`, `journal_entry_lines`, `currencies`, `taxes`, `fiscal_years`, `accounting_periods`, `payment_vouchers`, `cash_sales_invoices`, etc. Prefix tables (`acc_*`) ONLY if collisions exist — otherwise keep names consistent with Eloquent models.
2. Verify PHP extensions (`ext-bcmath`, `ext-pdo_mysql`) and verify `User` model table (`users`) and primary key type (`bigint unsigned`).
3. Map your ERP's base currency (MiniBiz assumes `'ETB'` inside `Currency::isBase()`, `CurrencyService`, `TaxCalculationService`, `JournalEntryService`, and `VoucherTaxPostingHelper`). Extract a `config('accounting.base_currency', 'ETB')` constant if integrating into a non-ETB ERP.

### Stage 2: Migrations Ordering Fix (Critical!)
In MiniBiz, `2026_12_03_141013_create_journal_entry_lines_table.php` declares `$table->foreignId('tax_id')->constrained('taxes')` BEFORE `2026_12_10_000003_create_taxes_and_voucher_line_taxes_tables.php` creates `taxes`.
When copying migrations into an existing MySQL ERP, consolidate or reorder them into strict topological dependency order:
1. `accounts` (with `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`)
2. `currencies` & `taxes`
3. `fiscal_years` -> `accounting_periods`
4. `journal_entries` (with `currency_code`, `exchange_rate`, `reverses_entry_id`, `fiscal_year_id`, `accounting_period_id`)
5. `journal_entry_lines` (with `tax_id`, `cash_flow_activity`, and MySQL `CHECK` constraints)
6. Voucher header & line tables + `voucher_line_taxes`.

### Stage 3: Models, Enums & Core Services
1. Port `App\Enums\Currency`, `App\Support\Accounting\Money`, and `App\Models\Accounting\*`.
2. Port `CurrencyService`, `TaxCalculationService`, `TaxAccountResolver`, `FiscalYearService`, `AccountingPeriodService`, `AccountService`, `AccountImportService`, `JournalEntryService`, `FinancialReportService`, and `VoucherTaxPostingHelper`.
3. Run `CurrencySeeder` and `TaxAccountSeeder` (or adapt `TaxAccountSeeder` account codes `1140`, `1150`, `2110`, `2120`, `2130`, `5210` if your target ERP's Chart of Accounts uses a different numbering scheme!).

### Stage 4: Connecting Target ERP Operational Modules (Sales, Purchases, Payroll, Inventory)
Do **not** allow external ERP modules to write rows directly to `journal_entries`. Instead:
- Treat external ERP modules (e.g., `PurchaseOrder`, `VendorBill`, `SalesOrder`, `PayrollRun`) as **voucher producers** that assemble balanced ETB lines and call:
  1. `TaxCalculationService::calculateLine()` / `TaxAccountResolver` (if taxed),
  2. `JournalEntryService::create($payload, $userId)`,
  3. `JournalEntryService::post($entry->id, $userId)`.
- Store `journal_entry_id` FK on the operational document table and add a `hasOne` relation on `JournalEntry` plus a match arm inside `JournalEntry::resolveSourceVoucher()` and `JournalEntry::scopeFilterByTax()`.
- **Note for Inventory/COGS:** MiniBiz currently posts purchases directly to Expense (`PCPV`) or arbitrary ledger accounts (`PV`/`CPV`), and sales directly to Revenue (`CSI`) without Inventory/COGS valuation lines. Existing ERP Inventory modules should pass both Revenue (`DR Cash / CR Sales`) and COGS (`DR COGS / CR Inventory`) lines when calling `JournalEntryService::create()`.

### Stage 5: Routes, Security & Permissions
1. Wrap routes in a dedicated prefix/group (e.g., `routes/accounting.php`) loaded by `bootstrap/app.php` to avoid polluting `routes/web.php`.
2. Replace `authorize(): bool { return true; }` on every `app/Http/Requests/Accounting/*` class and add middleware/Policy checks differentiating at least:
   - **Bookkeeper / Clerk:** Create & view draft vouchers (`*.create`, `*.store`, `*.index`, `*.show`).
   - **Accountant / Supervisor:** Post vouchers & journal entries (`*.post`), manage CoA (`accounts.*`).
   - **Finance Controller / Admin:** Manage Fiscal Years (`fiscal-years.*`), close Accounting Periods (`accounting-periods.close`), edit Tax Configuration (`taxes.*`), and reverse posted entries (`journal-entries.reverse`).

### Stage 6: Frontend Integration
1. Port `resources/js/lib/decimalMoney.ts`, `resources/js/lib/taxCalculator.ts`, and `resources/js/types/accounting.ts` (note these have zero CSS/UI coupling and can be dropped into any Vite + TypeScript setup).
2. Port functional widgets (`CurrencyExchangeFields.vue`, `TaxMultiSelect.vue`, `SearchableSelect.vue`, `VoucherCalculationSummary.vue`, `VoucherShowTaxSummary.vue`), swapping the `Drongo*` presentational wrappers (`DrongoPageHeader`, `DrongoTableCard`, `DrongoModal`, etc.) for your target ERP's design system if you already have one.
3. Ensure your main persistent Inertia layout does **not** double-wrap pages (avoid nesting `<AppLayout>` inside pages when `createInertiaApp({ layout })` already applies it).

---

## 3. Common Integration Pitfalls

1. **Forgetting to Create & Open a Fiscal Year Before Posting:** Any test or production posting via `JournalEntryService::post()` will fail with `ValidationException('entry_date')` until an `open` `FiscalYear` and `open` `AccountingPeriod` cover `entry_date`.
2. **Forgetting `is_cash_equivalent = true` on Bank/Cash Accounts:** `VoucherTaxPostingHelper::buildJournalLinesForPosting()` blocks posting any `PV`, `CPV`, `CRV`, `CSI`, or `PCPV` whose settlement account has `is_cash_equivalent = false` — even though the current `Accounts/Index.vue` modal does not expose that checkbox! Ensure your CoA UI allows setting `is_cash_equivalent`.
3. **Mixing Float & BCMath Reporting:** Do not copy `TrialBalanceController`'s `(float)` rounding pattern; use `Money::add`/`sub`/`comp` uniformly across all reports.
4. **Exposing Edit Instead of Reversal on Posted Entries:** Expose a `POST /journal-entries/{id}/reverse` endpoint wired to `JournalEntryService::reverse()`, and hide Edit links whenever `status === 'posted'`.


---

# 12 — Accounting Rules, Invariants & Technical Enforcement

> **Related Docs:** [04-models-and-relationships.md](#04-eloquent-models-relationships) · [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [10-testing-and-quality-assurance.md](#10-testing-quality-assurance)

---

## 1. Double-Entry & Ledger Integrity Rules

| Accounting Rule | Why It Exists | How MiniBiz Enforces It Technically |
|---|---|---|
| **Balanced Debits = Credits** | Fundamental accounting equation (`Assets = Liabilities + Equity`) breaks if one-sided postings exist. | `JournalEntryService::validateLinesAndComputeTotals()` sums debits & credits via `Money::add()` and rejects mismatch (`Money::comp($totalDebit, $totalCredit, 2) !== 0`). `UpdateJournalEntryRequest` and `StoreJournalVoucherRequest` repeat this check pre-controller. |
| **Strict One-Sided Line (`DR > 0 XOR CR > 0`)** | Prevents ambiguous dual-value lines and zero-value noise in ledgers. | Enforced in `JournalEntryService`, `JournalVoucherService`, `UpdateJournalEntryRequest`, `StoreJournalVoucherRequest`, AND at DB level via MySQL `CHECK` constraints (`chk_journal_lines_one_sided`, `chk_journal_lines_debit_nonnegative`, `chk_journal_lines_credit_nonnegative`). |
| **Leaf Ledger Posting Only (`is_group = false`, `is_active = true`)** | Group accounts are reporting rollups; posting directly to a group corrupts hierarchical parent totals. | Checked across `JournalEntryService`, `AccountService`, all 6 voucher services, `TaxAccountResolver`, `TaxConfigurationController`, and FormRequest `Rule::exists('accounts', 'id')->where(...)`. |
| **Posted Journal Entry Immutability** | Audit trail integrity requires that historical posted ledgers never be silently altered or deleted. | 1) `JournalEntryService::update()` rejects `status !== 'draft'`; 2) `JournalEntry::booted()` blocks `updating` (unless `JournalEntry::$allowControlledEdit === true` during `reverse()`) and unconditionally blocks `deleting`; 3) `JournalEntryLine::booted()` (`ensureParentIsDraft()`) locks the parent header and blocks `creating`, `updating`, and `deleting` when parent is `posted`. |
| **Reversal-Based Correction** | Corrections must leave both original entry and offsetting entry visible in audit history. | `JournalEntryService::reverse()` creates a mirrored entry (`debit <-> credit`), copies `tax_id` & `cash_flow_activity`, posts it in an open period, and enforces one-time reversal via unique `reverses_entry_id` FK (`2026_12_04_114718`). *Gap: Not wired to a controller route/UI button yet.* |
| **Open Fiscal Year & Accounting Period Gate** | Prevents back-dating or modifying closed financial reporting periods. | `JournalEntryService::post()` calls `assignOpenAccountingPeriod()`, requiring an `open` `FiscalYear` and `open` `AccountingPeriod` covering `entry_date`. Closing a `FiscalYear` fails if any child period remains `'open'`; closing a period requires its parent FY to be `'open'`. |

---

## 2. Multi-Currency, Tax & Voucher Rules

| Rule | Why It Exists | Technical Enforcement |
|---|---|---|
| **Base Currency (`ETB`) Uniformity in Reports** | Cross-currency balances cannot be meaningfully summed without translation to a single functional currency. | `CurrencyService` locks `ETB` rate to `1.000000` and mandates positive rate for foreign currencies; `TaxCalculationService`, `VoucherTaxPostingHelper`, and `JournalVoucherService` store ETB amounts (`convertToBase` via BCMath) and generate `JournalEntryLine`s solely in ETB. |
| **Server-Side Recalculation** | Prevents DOM tampering or client JS rounding divergence from reaching the ledger. | Both `create()` and `post()` in `VoucherTaxPostingHelper` and `JournalVoucherService` ignore browser-calculated totals and recompute every line, tax, and ETB total from stored rates/definitions using `Money`. |
| **Payable Settlement Input VAT / Excise Block** | Settling an AP liability repays an obligation whose Input VAT/Expense was already recognized when the vendor bill was recorded; claiming VAT again would double-count tax recovery. | `TaxCalculationService::calculateLine()` receives `$allowInputVatAndExcise = false` whenever `PV`/`CPV` has `payment_type === 'payable_settlement'`, line account is `'liability'`, or a `JV` debit line targets a `'liability'` account; blocks `excise` and `vat` (`rate > 0`) while allowing `WHT`. |
| **Transaction-Side Specific Tax Treatment** | `WHT (3% / 30%)` is a liability withheld on purchases (`WHT Payable`, `CR`) vs. an asset withheld by customers on sales (`WHT Receivable`, `DR`); VAT is `Input VAT` (`DR`) vs `Output VAT` (`CR`); Excise is `Excise Tax Expense` (`DR`) vs `Excise Tax Payable` (`CR`). | `Tax` stores separate `input_account_id` and `output_account_id`; `TaxAccountResolver::resolveAccountForTax($tax, $side)` picks the account based on `'purchase'` vs `'sale'`, and `VoucherTaxPostingHelper` routes `direction === 'add'` vs `'deduct'` accordingly. |
| **Cash-Equivalent Settlement Account Rule** | Ensures single-amount vouchers (`PV`, `CPV`, `PCPV`, `CRV`, `CSI`) only credit/debit true cash or bank equivalents for cash-flow consistency. | `VoucherTaxPostingHelper::buildJournalLinesForPosting()` locks the settlement asset account and rejects posting unless `is_cash_equivalent === true`. |
| **Historical Inactive Account Retention in Reports** | Deactivating a legacy account must not erase prior period balances from Balance Sheet or General Ledger. | `FinancialReportService` and `GeneralLedgerController` include inactive accounts that have posted transactions (`has('journalEntryLines')` / `whereExists`). *Note inconsistency: `TrialBalanceController` filters `where('is_active', true)` and omits inactive historical accounts!* |

---

## 3. Observed Architectural Inconsistencies & Known Technical Debt

1. **`TrialBalanceController` Floating-Point Math & Inactive Exclusion:** Unlike `FinancialReportService` and `GeneralLedgerController` (which use BCMath `Money` and preserve inactive historical accounts), `TrialBalanceController` casts sums to PHP `(float)` and restricts queries to `where('is_active', true)`.
2. **Temporary `uniqid()` Document Numbers:** `JE-YYYYMM-{uniqid()}`, `PV-`, `CPV-`, `CRV-`, `CSI-`, `PCPV-`, and `JV-` numbers are non-sequential hex strings and lack database-locked incremental numbering.
3. **Draft Voucher Edit / Delete Missing:** While vouchers stay `'draft'` until posted, there are no `edit`, `update`, or `destroy` routes/methods for any of the 6 vouchers.
4. **Posted `JournalEntries/Show.vue` Shows `Edit Entry` Button:** `JournalEntryController` exposes `edit` & `update` routes and `Show.vue` renders `Edit Entry` even for `posted` entries, even though `JournalEntryService::update()` rejects posted updates. Meanwhile `JournalEntryService::reverse()` has no UI or route.
5. **Duplicated Settlement Check in `VoucherTaxPostingHelper`:** Lines `206–225` of `VoucherTaxPostingHelper.php` duplicate lines `185–204` (`Account::lockForUpdate()->find($settlementAccountId)` + `is_cash_equivalent` check).
6. **Duplicate Description Input in `JournalVouchers/Create.vue`:** Lines `467–497` render two `<input v-model="line.description">` controls in consecutive table cells.
7. **Asymmetric `cash_flow_activity` Coverage:** Validated `'required'` in `StorePaymentVoucherRequest`, `'nullable'` in `StoreJournalVoucherRequest` & `UpdateJournalEntryRequest`, present in UI but **unvalidated** in `StoreCashPaymentVoucherRequest` & `StoreCashReceiptVoucherRequest` (though their services still read `$line['cash_flow_activity'] ?? null`), and **absent from schema/UI** on `CashSalesInvoice` and `PettyCashPaymentVoucher` (where their services hardcode `defaultOperatingCashFlow: true` inside `VoucherTaxPostingHelper`).
8. **Tax Policy Assumptions Documented:** Tax percentages are calculated independently on `base_amount` (non-compounding), purchase-side Excise posts to `Excise Tax Expense` (not capitalized into asset/inventory cost), and `vat_30` was converted to `wht_30` via migration `2026_12_10_000006` (while `TaxAccountSeeder` still maps both `wht_30` and legacy `vat_30` codes defensively).
9. **No Authorization Roles & No Automated Audit Log Table:** Only `auth` + `verified` middleware and `created_by`/`posted_by`/`closed_by` columns exist; no Spatie permissions, Policies, or change-history audit log.


---

# 13 — Cash Flow Statement: Current Status & Implementation Blueprint

> **Related Docs:** [03-database-schema.md](#03-database-architecture-schema-reference) · [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [08-accounting-workflows.md](#08-end-to-end-accounting-erp-workflows) · [12-accounting-rules-and-design-decisions.md](#12-accounting-rules-invariants-technical-enforcement)

> [!CAUTION]
> **Implementation Status:** **NOT IMPLEMENTED AS A REPORT.** Only schema groundwork, Chart of Accounts import metadata, and partial voucher-line activity tagging exist in `C:\dev\mini-biz-erp` as of `2026-12-14`. No Cash Flow Statement service method, controller, route, UI page, or report calculation test exists yet.

---

## 1. Exact Audit: What Already Exists vs. What Is Missing

### Existing Infrastructure (Verified in Repository)

1. **Database Columns & Indexes:**
   - `accounts` (`2026_12_11_185800_add_cash_flow_classifications_to_accounts_table.php`):
     - `is_cash_equivalent` (`boolean`, default `false`)
     - `cash_flow_category` (`enum('operating', 'investing', 'financing')`, nullable, indexed with `type`)
     - `cash_flow_adjustment` (`enum('add_back', 'deduct')`, nullable)
   - `journal_entry_lines` (`2026_12_12_074014`): `cash_flow_activity` (`enum('operating', 'investing', 'financing')`, nullable, indexed)
   - `journal_voucher_lines` (`2026_12_13_191925`): `cash_flow_activity` (enum, nullable, indexed)
   - `payment_voucher_lines`, `cash_payment_voucher_lines`, `cash_receipt_voucher_lines` (`2026_12_13_204444`): `cash_flow_activity` (enum, nullable, indexed)
2. **Models & Validation Support:**
   - `Account::$fillable` includes all 3 columns; `Account::$attributes` defaults `is_cash_equivalent => false`.
   - `JournalEntryLine`, `JournalVoucherLine`, `PaymentVoucherLine`, `CashPaymentVoucherLine`, `CashReceiptVoucherLine` all expose `cash_flow_activity` in `$fillable`.
   - `AccountImportService` & `AccountImportController::template()` validate and import the 10-column CSV with rules: group accounts cannot have any CF attributes; `is_cash_equivalent` must be active `asset` ledger without `cash_flow_category`/`cash_flow_adjustment`; `cash_flow_category` only on `asset`/`liability`/`equity`; `cash_flow_adjustment` only on `revenue`/`expense`. (Tested in `AccountImportTest`.)
   - `VoucherTaxPostingHelper::buildJournalLinesForPosting()` enforces `$settlementAccount->is_cash_equivalent === true` before posting `PV`, `CPV`, `PCPV`, `CRV`, `CSI`, and copies `$line->cash_flow_activity` (or `'operating'` when `$defaultOperatingCashFlow === true`) onto the **settlement cash/bank `JournalEntryLine`**!
   - `JournalEntryService::create()`, `update()`, `reverse()`, and `JournalVoucherService` propagate `cash_flow_activity` to `journal_entry_lines`. (Tested in `JournalEntryTaxFilterTest` and `VoucherMultiCurrencyAndTaxTest`.)
3. **Frontend Support:**
   - `PaymentVouchers/Create.vue`, `CashPaymentVouchers/Create.vue`, `CashReceiptVouchers/Create.vue` (required select), `JournalVouchers/Create.vue` (optional select), `JournalEntries/Edit.vue` (optional select).

### What Is Missing (Observed Gaps)

1. **No Report Calculation Logic:** `FinancialReportService` only has `balanceSheet()` and `incomeStatement()`. There is **no** `cashFlowStatement(string $startDate, string $endDate)` method.
2. **No Controller, Route, Sidebar Entry, or Vue Page:** `routes/web.php` and `AppSidebar.vue` contain no Cash Flow route or menu item; `resources/js/pages/Accounting/` has no Cash Flow view.
3. **Missing Validation Rules on `CPV` & `CRV` FormRequests:** `StoreCashPaymentVoucherRequest` and `StoreCashReceiptVoucherRequest` do **not** declare `'lines.*.cash_flow_activity'` validation rules (unlike `StorePaymentVoucherRequest` which requires it and `StoreJournalVoucherRequest` which validates `'nullable|in:operating,investing,financing'`), meaning `$request->validated()` **drops** `cash_flow_activity` on `CPV` and `CRV` submissions! (Note: `CashPaymentVoucherService` and `CashReceiptVoucherService` attempt to read `$line['cash_flow_activity'] ?? null`, which evaluates to `null` when passed `$request->validated()`!)
4. **Missing DB Column & UI on `CSI` & `PCPV`:** `cash_sales_invoice_lines` and `petty_cash_payment_voucher_lines` have no `cash_flow_activity` column; instead `CashSalesInvoiceService` and `PettyCashPaymentVoucherService` pass `defaultOperatingCashFlow: true` so settlement lines default to `'operating'`.
5. **Missing Cash Flow Fields on `Accounts/Index.vue` Create Modal & `StoreAccountRequest`:** Accounts created through the UI modal cannot set `is_cash_equivalent`, `cash_flow_category`, or `cash_flow_adjustment` (only CSV import or DB seeding sets them!).

---

## 2. Recommended Indirect-Method Implementation Architecture

### Core Accounting Principle (Avoiding Double Counting)
In MiniBiz ERP, **Direct Cash Movement** (tagged on cash-equivalent `journal_entry_lines.cash_flow_activity`) and **Indirect Working Capital / Non-Cash Adjustments** (derived from Net Income + `accounts.cash_flow_category` + `accounts.cash_flow_adjustment`) are two different views of the same ledger. **Never sum both together**, or cash changes will be counted twice!

Under the **Indirect Method**:

1. **Starting Point (`Net Income`):** Reuse `FinancialReportService::incomeStatement($startDate, $endDate)['net_income']` (computed from posted `revenue` and `expense` lines between `$startDate` and `$endDate`).
2. **Non-Cash Adjustments (`accounts.cash_flow_adjustment`):**
   - For active/historical `expense` or `revenue` accounts with `cash_flow_adjustment = 'add_back'` (e.g., Depreciation Expense), add back period net expense (`debit - credit`).
   - For non-cash gains (`cash_flow_adjustment = 'deduct'`), subtract net revenue/gain.
3. **Working Capital, Investing & Financing Changes (`accounts.cash_flow_category`, excluding `is_cash_equivalent = true` accounts):**
   - Compute balance change (`closing_balance_as_of_endDate - opening_balance_before_startDate`) for every non-cash-equivalent `asset`, `liability`, and `equity` account using asset sign convention:
     - Increase in Asset -> **Cash Outflow (`-ΔAsset`)**
     - Increase in Liability / Equity -> **Cash Inflow (`+ΔLiability / +ΔEquity`)**
   - Group each account's signed cash impact into `operating`, `investing`, or `financing` using `accounts.cash_flow_category`.
   - *(Note on Direct Activity Override vs. Pure Indirect Balance Sheet Delta: Reserve `journal_entry_lines.cash_flow_activity` for drill-down reconciliation / Direct Method reporting rather than mixing it into Indirect Balance Sheet deltas unless explicitly reconciled per account to avoid double-counting.)*
4. **Cash Reconciliation Check (`Opening Cash + Net Change in Cash === Closing Cash`):**
   - Query sum of `(debit - credit)` across all accounts where `is_cash_equivalent = true`:
     - `Opening Cash` (`entry_date < $startDate`)
     - `Closing Cash` (`entry_date <= $endDate`)
     - `Actual Cash Change = Closing Cash - Opening Cash`
     - Verify `Operating + Investing + Financing === Actual Cash Change` (expose `unclassified_difference` or `is_reconciled` warning if any non-cash-equivalent balance-sheet account lacks `cash_flow_category`).

---

## 3. Recommended Implementation Sequence

1. **Fix `Account` UI & FormRequests first:**
   - Expose `is_cash_equivalent`, `cash_flow_category`, and `cash_flow_adjustment` in `StoreAccountRequest`, `AccountService`, and `Accounts/Index.vue` (with edit support if needed).
   - Add `'lines.*.cash_flow_activity' => ['nullable', 'in:operating,investing,financing']` (or `'required'` for `CPV`/`CRV`) in `StoreCashPaymentVoucherRequest` and `StoreCashReceiptVoucherRequest` so `$request->validated()` stops stripping the UI selection!
2. **Implement `FinancialReportService::cashFlowStatement(string $startDate, string $endDate): array`:** Using BCMath `Money`, returning Operating, Investing, Financing sections, `net_cash_change`, `opening_cash`, `closing_cash`, `is_reconciled`, and `unclassified_accounts` diagnostic list.
3. **Add Controller, Route, Sidebar Item & Vue Page:** `CashFlowStatementController`, `/cash-flow-statement` (`cash-flow-statement.index`), `AppSidebar.vue` link, `resources/js/pages/Accounting/CashFlowStatement/Index.vue` using Drongo components.
4. **Add Feature Tests (`tests/Feature/Accounting/CashFlowStatementTest.php`):** Cover Depreciation add-back, AR/AP working-capital movements, Equipment purchase (`investing`), Loan/Equity issuance (`financing`), cash-equivalent reconciliation equality, and unclassified balance-sheet warnings.


---

# 14 — Complete Accounting File Reference Inventory

> **Related Docs:** [README.md](#minibiz-erp-accounting-module-technical-documentation-integration-manual) · [04-models-and-relationships.md](#04-eloquent-models-relationships) · [05-services-and-business-logic.md](#05-accounting-services-business-logic) · [06-controllers-routes-and-requests.md](#06-controllers-routes-form-requests) · [07-frontend-implementation.md](#07-frontend-implementation-vue-3-inertia-v3-typescript)

Every file verified to belong to or directly power the Accounting Module in `C:\dev\mini-biz-erp`.

---

## 1. Enums, Support Utilities & Core Providers

| File Path | Purpose & Key Symbols | Dependencies / Consumers |
|---|---|---|
| `app/Enums/Currency.php` | Backed string enum (`ETB`, `USD`, `EUR`, `GBP`) with `label()`, `symbol()`, `isBase()`, `sortOrder()`, `options()`, `tryFromNormalized()`. | Used by `CurrencyService`, `Currency` model, `HasCurrencyAndTaxRules`. |
| `app/Support/Accounting/Money.php` | BCMath decimal engine (`INTERNAL_SCALE = 8`, HALF_UP `round()`, `add()`, `sub()`, `mul()`, `div()`, `comp()`, `convertToBase()`, `percentageOf()`). | Used across `JournalEntryService`, `TaxCalculationService`, `JournalVoucherService`, `FinancialReportService`, `GeneralLedgerController`, `TaxConfigurationController`. |
| `app/Http/Middleware/HandleInertiaRequests.php` | Shares `auth.user`, `flash.success`, `flash.error`, `sidebarOpen`. | Global web middleware in `bootstrap/app.php`. |
| `routes/web.php` | Registers all accounting routes inside `auth` + `verified`. | Target for Wayfinder TypeScript route codegen. |

---

## 2. Models & Traits (`app/Models/Accounting/`)

| File Path | Table | Key Relations & Business Rules |
|---|---|---|
| `app/Models/Accounting/Account.php` | `accounts` | `parent()`, `children()`, `journalEntryLines()`, `paymentVoucherLines()`; includes `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`. |
| `app/Models/Accounting/FiscalYear.php` | `fiscal_years` | `accountingPeriods()`, `creator()`, `closer()`. |
| `app/Models/Accounting/AccountingPeriod.php` | `accounting_periods` | `fiscalYear()`, `closer()`. |
| `app/Models/Accounting/JournalEntry.php` | `journal_entries` | `lines()`, `fiscalYear()`, `accountingPeriod()`, `reversedEntry()`, `reversal()`, 6 source-voucher `hasOne` links, `resolveSourceVoucher()`, `scopeFilterByTax()`, `booted()` immutability guard. |
| `app/Models/Accounting/JournalEntryLine.php` | `journal_entry_lines` | `journalEntry()`, `account()`, `tax()`, `ensureParentIsDraft()` guard. |
| `app/Models/Accounting/Currency.php` | `currencies` | `toEnum()`, `scopeActive()`, `scopeOrdered()`. |
| `app/Models/Accounting/Tax.php` | `taxes` | `outputAccount()`, `inputAccount()`, `scopeActive()`, `scopeOrdered()`. |
| `app/Models/Accounting/VoucherLineTax.php` | `voucher_line_taxes` | `taxable()` (`MorphTo`), `tax()`, `postedAccount()`. |
| `app/Models/Accounting/Concerns/HasVoucherTaxes.php` | — | Shared `taxes(): MorphMany` trait for all 6 voucher line models. |
| `app/Models/Accounting/PaymentVoucher.php` & `PaymentVoucherLine.php` | `payment_vouchers`, `payment_voucher_lines` | `bankAccount()`, `lines()`, `taxes()`, `cash_flow_activity` fillable. |
| `app/Models/Accounting/CashPaymentVoucher.php` & `CashPaymentVoucherLine.php` | `cash_payment_vouchers`, `cash_payment_voucher_lines` | `cashAccount()`, `lines()`, `taxes()`, `cash_flow_activity` fillable. |
| `app/Models/Accounting/CashReceiptVoucher.php` & `CashReceiptVoucherLine.php` | `cash_receipt_vouchers`, `cash_receipt_voucher_lines` | `receivingAccount()`, `lines()`, `taxes()`, `cash_flow_activity` fillable. |
| `app/Models/Accounting/CashSalesInvoice.php` & `CashSalesInvoiceLine.php` | `cash_sales_invoices`, `cash_sales_invoice_lines` | `receivingAccount()`, `lines()`, `taxes()` (no `cash_flow_activity`). |
| `app/Models/Accounting/PettyCashPaymentVoucher.php` & `PettyCashPaymentVoucherLine.php` | `petty_cash_payment_vouchers`, `petty_cash_payment_voucher_lines` | `pettyCashAccount()`, `lines()`, `taxes()` (no `cash_flow_activity`). |
| `app/Models/Accounting/JournalVoucher.php` & `JournalVoucherLine.php` | `journal_vouchers`, `journal_voucher_lines` | Dual-sided (`debit_currency`, `credit_currency`, `debit`, `credit`, `cash_flow_activity`), `taxes()`. |

---

## 3. Services (`app/Services/Accounting/`)

| File Path | Responsibilities & Core Public Methods |
|---|---|
| `AccountService.php` | `getTree()`, `create()` (hierarchy & parent validation). |
| `AccountImportService.php` | `importCsv()` (7-col & 10-col CSV parser, topological parent resolution, CF classification validation). |
| `CurrencyService.php` | `getActiveCurrencies()`, `resolveCurrencyAndRate()`. |
| `TaxCalculationService.php` | `getActiveTaxes()`, `calculateLine()` (independent percentage/manual calc, duplicate/payable-settlement guard, ETB conversion). |
| `TaxAccountResolver.php` | `resolveAccountForTax()` (`sale` -> `output_account_id`, `purchase` -> `input_account_id`). |
| `VoucherTaxPostingHelper.php` | `prepareSingleAmountVoucher()`, `persistLineTaxes()`, `buildJournalLinesForPosting()`, `summarizeTaxBreakdownFromLines()`. |
| `FiscalYearService.php` | `create()` (overlap guard + auto monthly periods), `open()`, `close()`. |
| `AccountingPeriodService.php` | `close()`. |
| `JournalEntryService.php` | `create()`, `post()` (open FY/Period gate), `update()` (draft only), `reverse()`. |
| `PaymentVoucherService.php` | `create()`, `post()` (`purchase`, `isPayableCapable: true`). |
| `CashPaymentVoucherService.php` | `create()`, `post()` (`purchase`, `isPayableCapable: true`). |
| `CashReceiptVoucherService.php` | `create()`, `post()` (`sale`, `isPayableCapable: false`). |
| `CashSalesInvoiceService.php` | `create()`, `post()` (`sale`, `defaultOperatingCashFlow: true`). |
| `PettyCashPaymentVoucherService.php` | `create()`, `post()` (`purchase`, `defaultOperatingCashFlow: true`). |
| `JournalVoucherService.php` | `create()`, `post()` (dual-sided, tax-capable, `0.05 ETB` rounding diff tolerance). |
| `FinancialReportService.php` | `balanceSheet($asOfDate)`, `incomeStatement($startDate, $endDate)`. |

---

## 4. Controllers & Form Requests (`app/Http/`)

- **Controllers (`app/Http/Controllers/Accounting/`):** `AccountController`, `AccountImportController`, `FiscalYearController`, `AccountingPeriodController`, `TaxConfigurationController`, `JournalEntryController`, `JournalVoucherController`, `PaymentVoucherController`, `CashPaymentVoucherController`, `CashReceiptVoucherController`, `CashSalesInvoiceController`, `PettyCashPaymentVoucherController`, `GeneralLedgerController`, `TrialBalanceController`, `BalanceSheetController`, `IncomeStatementController`.
- **Form Requests (`app/Http/Requests/Accounting/`):** `Concerns/HasCurrencyAndTaxRules`, `StoreAccountRequest`, `ImportAccountsRequest`, `UpdateJournalEntryRequest`, `StoreJournalVoucherRequest`, `StorePaymentVoucherRequest`, `StoreCashPaymentVoucherRequest`, `StoreCashReceiptVoucherRequest`, `StoreCashSalesInvoiceRequest`, `StorePettyCashPaymentVoucherRequest`.

---

## 5. Migrations & Seeders (`database/`)

- **Migrations (`database/migrations/`):** `33` accounting migrations spanning `2026_12_02_111003_create_accounts_table.php` through `2026_12_13_204444_add_cash_flow_activity_to_payment_voucher_lines.php` (full table & history in [03-database-schema.md](#03-database-architecture-schema-reference)).
- **Seeders (`database/seeders/`):** `DatabaseSeeder.php`, `CurrencySeeder.php` (`ETB`, `USD`, `EUR`, `GBP`), `TaxAccountSeeder.php` (creates `1000`, `1100`, `2000`, `2100`, `5000`, `1140` Input VAT, `1150` WHT Receivable, `2110` Output VAT, `2120` WHT Payable, `2130` Excise Tax Payable, `5210` Excise Tax Expense and maps `vat_0`, `vat_15`, `wht_3`, `wht_30`, `vat_30`, `excise`).

---

## 6. Frontend Assets (`resources/js/`)

- **Shell & Sidebar:** `app.ts`, `layouts/AppLayout.vue`, `layouts/app/AppSidebarLayout.vue`, `components/AppSidebar.vue`, `components/AppSidebarHeader.vue`.
- **Utilities & Types:** `types/accounting.ts`, `lib/decimalMoney.ts`, `lib/taxCalculator.ts`, `lib/accountingFormat.ts`, `lib/flashToast.ts`.
- **Reusable Accounting Components (`components/Accounting/`):** `AccountRows.vue`, `AccountTree.vue`, `CurrencyExchangeFields.vue`, `DrongoFilterDrawer.vue`, `DrongoKpiStrip.vue`, `DrongoModal.vue`, `DrongoPageHeader.vue`, `DrongoStatusBadge.vue`, `DrongoTableCard.vue`, `SearchableSelect.vue`, `TaxMultiSelect.vue`, `VoucherCalculationSummary.vue`, `VoucherShowTaxSummary.vue`.
- **Accounting Pages (`pages/Accounting/`):**
  - `Accounts/Index.vue`, `Taxes/Index.vue`, `FiscalYears/Index.vue`, `AccountingPeriods/Index.vue`
  - `BalanceSheet/Index.vue`, `IncomeStatement/Index.vue`, `GeneralLedger/Index.vue`, `TrialBalance/Index.vue`
  - `JournalEntries/{Index,Show,Edit}.vue`
  - `JournalVouchers/{Index,Create,Show}.vue`
  - `PaymentVouchers/{Index,Create,Show}.vue`
  - `CashPaymentVouchers/{Index,Create,Show}.vue`
  - `CashReceiptVouchers/{Index,Create,Show}.vue`
  - `CashSalesInvoices/{Index,Create,Show}.vue`
  - `PettyCashPaymentVouchers/{Index,Create,Show}.vue`

---

## 7. Automated Tests (`tests/`)

- **Unit (`tests/Unit/Accounting/`):** `MoneyAndCurrencyTest.php`, `TaxCalculationAndSeederTest.php`.
- **Feature (`tests/Feature/Accounting/`):** `AccountImportTest.php`, `AccountingModuleTest.php`, `BalanceSheetTest.php`, `GeneralLedgerAllAccountsTest.php`, `IncomeStatementTest.php`, `JournalEntryTaxFilterTest.php`, `SeparateTaxBreakdownTest.php`, `VoucherMultiCurrencyAndTaxTest.php`.


---

# 15 — Deployment, Migration & Operational Maintenance

> **Related Docs:** [01-project-architecture.md](#01-project-architecture) · [03-database-schema.md](#03-database-architecture-schema-reference) · [10-testing-and-quality-assurance.md](#10-testing-quality-assurance) · [11-existing-erp-integration-guide.md](#11-guide-integrating-this-accounting-module-into-an-existing-erp)

---

## 1. Environment & Extension Prerequisites

- **PHP `^8.3`** (developed on PHP `8.5.12`) with mandatory extensions:
  - **`ext-bcmath`** — Required by `App\Support\Accounting\Money` (`bcadd`, `bcsub`, `bcmul`, `bcdiv`, `bccomp`); application financial calculations will throw fatal undefined-function errors if disabled.
  - **`ext-pdo_mysql`** — Required for live MySQL connectivity (`config/database.php`).
  - Standard Laravel extensions (`openssl`, `mbstring`, `ctype`, `json`, `tokenizer`, `xml`, `fileinfo`).
- **Database:** MySQL (`strict => true`, `charset => utf8mb4`, `collation => utf8mb4_unicode_ci`) or MariaDB.
- **Node.js & npm:** Required to run `vite-plus` (`vp build`) + `@laravel/vite-plugin-wayfinder` (which invokes `php artisan wayfinder:generate` during builds).

---

## 2. Database Migration Caveat on Clean MySQL Installs

> [!WARNING]
> Do **not** run `php artisan migrate:fresh` against an existing database containing financial records (it drops all tables and data). Furthermore, on a **brand-new empty MySQL database**, inspect `database/migrations/2026_12_03_141013_create_journal_entry_lines_table.php` before migrating!

`2026_12_03_141013_create_journal_entry_lines_table.php` defines:
```php
$table->foreignId('tax_id')->nullable()->constrained('taxes')->restrictOnDelete();
```
However, `taxes` is created later in `2026_12_10_000003_create_taxes_and_voucher_line_taxes_tables.php`.
- **Why live MiniBiz works:** On live MySQL (`minibiz_erp`), the database had already been migrated incrementally before `2026_12_10` or had data restored, and in SQLite `:memory:` foreign key creation ordering is lenient during schema setup.
- **If migrating a brand-new MySQL instance from scratch:** Either extract `tax_id` out into an alter migration after `2026_12_10_000003` OR restore the MySQL dump (`.sql`) from the source database instead of re-running historical migrations from zero.

---

## 3. Initial Production / New-PC Bootstrap Procedure

### Option A: Restoring an Existing Production Database (Recommended for MiniBiz Transfers)
1. Configure `.env` with `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=minibiz_erp`, and valid credentials.
2. Import the exported `.sql` dump (`mysqldump -u root -p minibiz_erp > minibiz_erp.sql` -> `mysql -u root -p minibiz_erp < minibiz_erp.sql`).
3. Verify migration table parity (`BypassSandbox` / CLI):
   ```powershell
   php artisan migrate:status
   php artisan optimize:clear
   npm ci
   npm run build
   ```
4. Never run `migrate:fresh` or `db:wipe`.

### Option B: Fresh Accounting Initialization (New Environment)
1. Run dependencies and build:
   ```powershell
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```
2. Run migrations (resolving the `tax_id` migration ordering first if using strict MySQL).
3. Run the two idempotent seeders to populate currencies (`ETB`, `USD`, `EUR`, `GBP`) and default Tax Chart of Accounts (`Input VAT`, `Output VAT`, `WHT Receivable`, `WHT Payable`, `Excise Tax Payable`, `Excise Tax Expense`):
   ```powershell
   php artisan db:seed --class=CurrencySeeder
   php artisan db:seed --class=TaxAccountSeeder
   ```
4. **Operational Prerequisite Before First Posting:**
   - Log in with a verified user (`email_verified_at` non-null).
   - Navigate to **Accounting -> Fiscal Years** (`/fiscal-years`), create a Fiscal Year (which auto-generates monthly `AccountingPeriod` rows), and click **Open**! Without an `open` Fiscal Year and matching `open` Period, every `JournalEntryService::post()` and voucher `Post` action will fail validation.
   - Ensure every Bank / Cash / Petty Cash asset account in `accounts` has `is_cash_equivalent = true` (currently configurable via CSV import with `is_cash_equivalent = TRUE`, or DB update), otherwise posting single-amount vouchers (`PV`, `CPV`, `PCPV`, `CRV`, `CSI`) will be rejected.

---

## 4. Ongoing Operational & Backup Routine

- **Monthly Period Closing:** At month-end, review all draft vouchers/journal entries, then navigate to **Accounting -> Accounting Periods** (`/accounting-periods`) and close the completed month (`POST /accounting-periods/{id}/close`). Once closed, no historical posting or back-dated reversal can target that month.
- **Year-End Closing:** Close all 12 monthly periods first, then close the Fiscal Year (`/fiscal-years/{id}/close`). Note that MiniBiz's Balance Sheet calculates unclosed `current_earnings = Revenue - Expenses` dynamically (`<= as_of_date`), so Retained Earnings transfer entries (closing Revenue/Expense to Retained Earnings) must be prepared manually via `JournalVoucher` if formal year-end zeroing is required by company policy.
- **Backup Scope:** Back up **both** the MySQL database (`minibiz_erp`, storing all ledger, voucher, tax, and fiscal tables) and `.env` (`APP_KEY`, DB credentials), as neither is tracked in source control.
