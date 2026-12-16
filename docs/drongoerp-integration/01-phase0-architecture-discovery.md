# Phase Zero: Architecture Discovery Report

## 1. Source Application: MiniBiz ERP (`C:\dev\mini-biz-erp`) — Verified Inspection

### 1.1 Exact Dependency & Runtime Profile
Verified from [composer.json](file:///c:/dev/mini-biz-erp/composer.json) and [package.json](file:///c:/dev/mini-biz-erp/package.json):
- **PHP Constraint:** `^8.3` (requires `ext-bcmath` and `ext-pdo_mysql`).
- **Laravel Stack:** `laravel/framework: ^13.17`, `laravel/fortify: ^1.37.2`, `inertiajs/inertia-laravel: ^3.0`, `laravel/wayfinder: ^0.1.14`.
- **QA Tooling:** `pestphp/pest: ^5.3`, `pestphp/pest-plugin-laravel: ^5.0`, `larastan/larastan: ^3.9`, `laravel/pint: ^1.27`.
- **Frontend Stack:** `vue: ^3.5.13` (`<script setup lang="ts">`), `@inertiajs/vue3: ^3.0.0`, `reka-ui: ^2.9.8`, `@lucide/vue: ^1.17.0`, `@vueuse/core: ^12.8.2`, `tailwindcss: ^4.1.1`, `vite-plus: 1.4.0`, `typescript: ^5.2.2`, `vue-tsc: ^3.3.13`.

### 1.2 Verified Accounting Inventory in MiniBiz ERP
- **Enums (`1`):** `app/Enums/Currency.php` (`ETB`, `USD`, `EUR`, `GBP` backed string enum).
- **Support Utilities (`1`):** `app/Support/Accounting/Money.php` (`BCMath`, `INTERNAL_SCALE = 8`, `HALF_UP` rounding, zero float drift).
- **Models & Traits (`20`):**
  - Core: `Account`, `FiscalYear`, `AccountingPeriod`, `JournalEntry`, `JournalEntryLine`, `Currency`, `Tax`, `VoucherLineTax`.
  - Shared Polymorphic Trait: `app/Models/Accounting/Concerns/HasVoucherTaxes.php`.
  - Vouchers & Lines (`12`): `PaymentVoucher`/`Line`, `CashPaymentVoucher`/`Line`, `JournalVoucher`/`Line`, `CashReceiptVoucher`/`Line`, `CashSalesInvoice`/`Line`, `PettyCashPaymentVoucher`/`Line`.
- **Services (`15`):** `AccountService`, `AccountImportService`, `CurrencyService`, `TaxCalculationService`, `TaxAccountResolver`, `VoucherTaxPostingHelper`, `FiscalYearService`, `AccountingPeriodService`, `JournalEntryService`, `PaymentVoucherService`, `CashPaymentVoucherService`, `CashReceiptVoucherService`, `CashSalesInvoiceService`, `PettyCashPaymentVoucherService`, `JournalVoucherService`, `FinancialReportService` (16 total — 15 domain services + shared `VoucherTaxPostingHelper`).
- **Controllers (`16`) & Form Requests (`10`):** `HasCurrencyAndTaxRules` trait + 9 FormRequest classes; 15 Inertia-rendering controllers + `AccountImportController`.
- **Database Migrations (`33` accounting / `37` total):** `2026_12_02_111003` through `2026_12_13_204444`.
- **Seeders:** `CurrencySeeder`, `TaxAccountSeeder`.
- **Frontend (`48` files):** `resources/js/lib/decimalMoney.ts` (`BigInt` fixed-point), `resources/js/lib/taxCalculator.ts`, `resources/js/lib/accountingFormat.ts`, `resources/js/types/accounting.ts`, 13 `components/Accounting/*` components, 30 `pages/Accounting/*` Vue views.

### 1.3 Verified PHP 8.x & Laravel 11–13 Constructs Used in MiniBiz Accounting
Automated scan of MiniBiz accounting PHP files identified the exact language/framework constructs that **will break** if copied blindly into older PHP/Laravel targets:

| Construct / API | Minimum Requirement | Files Affected in MiniBiz |
|---|---|---|
| Backed `enum Currency: string` | PHP 8.1+ | `app/Enums/Currency.php` |
| `private readonly` promoted properties | PHP 8.1+ | `PettyCashPaymentVoucherService.php` (plus constructor promotion in 9 services/controllers) |
| `match (...)` expression | PHP 8.0+ | `Currency.php`, `AccountImportService.php`, `JournalEntryController.php` |
| Union parameter/return types (`string\|int\|float\|null`) | PHP 8.0+ | `Money.php`, `CurrencyService.php`, `TaxCalculationService.php` |
| Named arguments (`isPayableCapable: false`) | PHP 8.0+ | `VoucherTaxPostingHelper` calls (e.g., `PettyCashPaymentVoucherService.php`) |
| Nullsafe operator (`?->`) & `str_starts_with()` | PHP 8.0+ | `VoucherTaxPostingHelper.php`, `Money.php` |
| `protected function casts(): array` | **Laravel 11+** | **All 20** accounting models under `app/Models/Accounting/` (ignored silently in Laravel <=10!) |
| `Rule::enum(Currency::class)` | **Laravel 9+** & PHP 8.1+ | `app/Http/Requests/Accounting/Concerns/HasCurrencyAndTaxRules.php` |
| `'decimal:0,2'` / `'decimal:0,6'` validator rule | **Laravel 9.x / 10+** | `HasCurrencyAndTaxRules.php` + all 6 `Store*VoucherRequest` classes (throws `BadMethodCallException` in Laravel <=8!) |
| `Schema::getIndexes()` / `Schema::getForeignKeys()` | **Laravel 11+** | `2026_12_10_000001_reconcile_petty_cash_payment_voucher_lines_constraints.php` |
| `Inertia::render()` + `@inertiajs/vue3` + Wayfinder | Inertia v3 / Vite | All 15 UI controllers and all 30 Vue 3 pages |

### 1.4 Known Technical Debt in MiniBiz (Must NOT Be Ported As-Is)
From codebase audit (see `docs/accounting-module/12-accounting-rules-and-design-decisions.md`):
1. `TrialBalanceController` uses PHP `(float)` math and excludes inactive accounts (`where('is_active', true)`), contradicting `FinancialReportService` and `GeneralLedgerController` (which use BCMath `Money` and preserve inactive accounts with posted lines).
2. Voucher/JE numbers use `uniqid()` instead of sequential locking per company/fiscal year.
3. No multi-company (`company_id` / `business_id`) or branch (`branch_id`) scoping exists in MiniBiz.
4. No RBAC/Policy enforcement (`authorize()` returns `true` on every FormRequest).
5. `2026_12_03_141013_create_journal_entry_lines_table` declares FK `tax_id -> taxes` before `2026_12_10_000003` creates `taxes` (fails strict fresh MySQL migrations unless reordered).
6. Cash Flow Statement report (`cashFlowStatement()`) is **not implemented** — only account columns and partial line columns exist.
7. `JournalEntryService::reverse()` is implemented and tested, but has no controller route or UI button (and `Show.vue` displays Edit even on posted entries).

---

## 2. Target Application: DrongoERP — Observed Evidence vs. Unverified Gaps

### 2.1 Confirmed Evidence from Target Mac Terminal (`DrongoERP/` Inspection), Live Demo & User Specs
1. **Verified Root Directory Structure (Target Terminal `ls`):**
   - Root items: `README.md`, `app/`, `artisan`, `bootstrap/`, `config/`, `database/`, `engine/`, `modules_statuses.json`, `node_modules/`, `package.json`, `package-lock.json`, `phpunit.xml`, `postman/`, `public/`, `resources/`, `routes/`, `server.php`, `storage/`, `tests/`, `vendor/`, `version.txt`, `webpack.mix.js`.
   - **Important Structural Finding:** There is **no** root `modules/` folder in the `ls` output despite `modules_statuses.json` existing alongside `engine/` and `app/`. Backend code organization between `app/` and `engine/` **[REQUIRES VERIFICATION]**.
   - **Frontend SPA Architecture Confirmed (`resources/src/`):**
     - `resources/` contains `js/`, `src/`, `views/`.
     - `resources/src/` is a full **Vue SPA** built with **Laravel Mix (`webpack.mix.js`)**: `App.vue`, `main.js`, `router.js`, `public_router.js`, `store/` (Vuex), `plugins/`, `translations/`, `components/`, `containers/`, `auth/`, `services/`, `utils/`, `login.js`, `public.js`, and `views/app/`.
     - `resources/src/views/app/pages/` contains `50+` ERP domains including `sales`, `sale_return`, `purchases`, `purchase_return`, `quotations`, `products`, `adjustment`, `transfers`, `people`, `expense`, `manufacturing`, `hrm`, `crm`, `projects`, `fleet`, `hotel`, `medical_center`, `core_banking_system`, `reports`, `settings`, `pos.vue`, and `accounting/`.
2. **Existing DrongoERP Accounting Pages Confirmed (`resources/src/views/app/pages/accounting/`):**
   - Already present: `index.vue`, `chart_of_accounts.vue`, `accounting_types/`, `journal_entries.vue`, `general_ledger.vue`, `trial_balance.vue`, `balance_sheet.vue`, `bank_account/`, `cash_on_hand/`, `cash_vaults.vue`, `monetary_transactions.vue`, `category_monetary_transactions.vue`, `payment_methods.vue`, `dividends.vue`, `interests/`.
   - **Missing Compared to MiniBiz Accounting (High-Value Additions Required):**
     - **Fiscal Years & Monthly Accounting Periods** (open/close period enforcement)
     - **Six Voucher Workflows** (`Payment Voucher`, `Cash Payment Voucher`, `Journal Voucher`, `Cash Receipt Voucher`, `Cash Sales Invoice` where distinct from POS/Sales, `Petty Cash Payment Voucher`) with draft-to-post controls
     - **Multi-Tax Configuration & Line-Level Polymorphic Tax Breakdown** (`VAT 0%`, `VAT 15%`, `WHT 3%`, `WHT 30%`, `Excise`, separated per-tax JE lines & Tax Filter in JE/GL)
     - **Multi-Currency Transaction + Base-Currency (`ETB`) Conversion** (`CurrencyExchangeFields` + BCMath `Money` precision)
     - **Income Statement (`Profit & Loss`)** & **Cash Flow Statement** (plus All-Accounts paginated General Ledger and Reversal-based JE immutability — subject to verifying what DrongoERP's current `journal_entries.vue`, `general_ledger.vue`, `trial_balance.vue`, and `balance_sheet.vue` actually implement!).
3. **Environment & Ethiopian Business Signals (User Prompt):**
   - MySQL database, Redis, Pusher.
   - Locale `amh`, timezone `Africa/Addis_Ababa`, country `Ethiopia`, city `Addis Ababa`, plan/industry `Factory`.
   - Company profile and TIN settings already exist.
   - Ethiopian Ministry of Revenue e-invoice integration present via `MOR_USE_EIMS` and `MOR_API_BASE_URL`.
4. **Observed UI & Styling System (`https://demo.drongoerp.com`, v7.0.0 — [drongoerp-ui-specification.md](file:///c:/dev/mini-biz-erp/docs/drongoerp-ui-specification.md)):**
   - **Gull Admin `.layout-sidebar-large`** SPA shell: `120px` left white icon rail, `220px` secondary flyout panel, `72px–80px` top bar with `⌘ + K` command search, Lato font (`13px` body, `24px` page header + pipe breadcrumb), `#f08109` primary orange, `#10b981` success, `#ef4444` danger, `#3b82f6` info, `#f59e0b` warning.
   - Observed SPA libraries: `.vgt-table.tableOne` (`vue-good-table`), `.vgt-input`, `v-select` (`vue-select`), right-hand `320px` filter drawer.

### 2.2 Confirmed Frontend Dependency Stack (`DrongoERP/package.json`)
Inspected directly from user-supplied `DrongoERP/package.json`:
- **Vue Core & Build:** `vue ^2.7.16`, `vue-template-compiler ^2.7.16`, `@vue/composition-api ^1.7.2`, `laravel-mix ^6.0.41`, `vue-loader ^15.11.1`, `sass ^1.77.2` (`watch` script uses `nvm use 14`).
- **SPA Routing, State, Auth & Validation:** `vue-router ^3.6.5`, `vuex ^3.6.0`, `vue-i18n ^8.28.2`, `axios ^0.19.2`, `nprogress ^0.2.0`, `vee-validate ^3.4.15`.
- **UI, Tables, Selects, Exports & Pickers:** `bootstrap ^4.5.3`, `bootstrap-vue ^2.23.1`, `vue-good-table ^2.21.11`, `vue-select ^3.20.3`, `@trevoreyre/autocomplete-vue ^2.4.1`, `@johmun/vue-tags-input ^2.1.0`, `vuejs-datepicker ^1.6.2`, `vue2-daterange-picker ^0.6.8`, `vue-sweetalert2 ^3.0.8`, `jspdf ^2.3.0`, `jspdf-autotable ^3.8.2`, `vue-excel-xlsx ^1.2.2`, `vue-html-to-paper ^1.4.5`.
- **Confirmed Absent (Do NOT Install):** No Inertia, no Vite, no Tailwind CSS, no Reka UI, no TypeScript (`vue-tsc`), no Wayfinder, no Lucide Vue (`vue-sonner` replaced by `vue-sweetalert2` / Bootstrap Toast).

### 2.3 Remaining Discovery Checklist **[REQUIRES DRONGOERP BACKEND CODE INSPECTION]**
Before generating final compatible backend code, inspect from `DrongoERP/`:
- [ ] `composer.json` & `version.txt` & `modules_statuses.json` & `php -v` (exact Laravel version, PHP version, `spatie/laravel-permission`, Money/PDF libs).
- [ ] `ls app app/Models app/Http/Controllers engine routes` (backend architecture between `app/` and `engine/`).
- [ ] Existing accounting migrations/models (`accounts`, `journal_entries`, `transactions`, `taxes`, `currencies`, `companies`/`branches`, `sales`, `purchases`, `payments`).
- [ ] Sample existing Vue component (`resources/src/views/app/pages/accounting/journal_entries.vue`) + matching backend controller + `MOR_USE_EIMS` handler.
