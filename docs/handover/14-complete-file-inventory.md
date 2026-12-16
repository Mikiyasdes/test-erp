# 14. Complete File & Folder Inventory

This document catalogs every verified directory and source file in **MiniBiz ERP** (`C:\dev\mini-biz-erp`), excluding generated or dependency directories (`/vendor`, `/node_modules`, `/public/build`, `/resources/js/actions`, `/resources/js/routes`, `/resources/js/wayfinder`, `.git` [absent]). All file paths, class names, method signatures, database tables, routes, and frontend components listed below were verified directly against disk files.

---

## 1. Root-Level Folders & Files

### Root Directories

| Directory | Tracked in `.gitignore`? | Purpose |
| :--- | :--- | :--- |
| `.github/` | Tracked | GitHub configuration (`dependabot.yml`, `workflows/`) |
| `app/` | Tracked | Laravel backend PHP source (`Actions`, `Concerns`, `Http`, `Models`, `Providers`, `Services`) |
| `bootstrap/` | Partial (`bootstrap/cache/*.php` except `.gitignore`) | Laravel application bootstrap (`app.php`, `providers.php`) and cached manifest files |
| `config/` | Tracked | Application, Auth, Database, Fortify, Inertia, Session, Mail, Queue, Filesystem configs |
| `database/` | Partial (`*.sqlite` ignored except `.gitignore`) | Migrations, factories, seeders, and local `database.sqlite` |
| `docs/` | Tracked | Reference DrongoERP UI spec (`docs/drongoerp-ui-specification.md`) and handover docs (`docs/handover/`) |
| `node_modules/` | Ignored (`/node_modules`) | Installed npm dependencies |
| `public/` | Partial (`/public/build`, `/public/hot` ignored) | Web entry point (`index.php`), `.htaccess`, favicons, fonts manifest, Vite `build/` |
| `resources/` | Partial (`actions`, `routes`, `wayfinder` ignored) | Blade root view (`app.blade.php`), CSS (`app.css`), Vue 3 + TS frontend (`js/`) |
| `routes/` | Tracked | Route definitions (`web.php`, `settings.php`, `console.php`) |
| `storage/` | Partial | Logs, framework cache, sessions, Inertia devtools storage |
| `tests/` | Tracked | Pest/PHPUnit feature and unit test suites |
| `vendor/` | Ignored (`/vendor`) | Installed Composer PHP packages |

> **Verified Stray Root / App Artifacts:**
> - `write-test.txt` exists at project root (likely scratch test file; should be reviewed before committing).
> - `app/Services/AccountService.php/` exists as an **empty directory** alongside `app/Services/Accounting/AccountService.php`.

### Root Configuration & Manifest Files

| Relative Path | Purpose | Key Contents Verified |
| :--- | :--- | :--- |
| `artisan` | Laravel CLI entry point | Standard Symfony/Laravel console kernel runner |
| `composer.json` | PHP dependencies & scripts | Laravel `^13.0` (`13.43.0` installed), Fortify `^1.30`, Inertia `^3.0`, Wayfinder `^0.1.9`; dev: Pest `^4.4`, Larastan `^3.0`, Pint `^1.24`, Sail, Pail |
| `composer.lock` | Locked Composer dependency tree | Exact locked versions for `vendor/` |
| `package.json` | Node/npm dependencies & scripts | Vue `^3.5.13`, `@inertiajs/vue3` `^3.0.0`, Tailwind CSS `^4.1.1`, `@lucide/vue`, `reka-ui`, `vue-sonner`, Vite `^8.0.0`; scripts `dev`, `build`, `build:ssr`, `lint`, `types:check` |
| `package-lock.json` | Locked npm dependency tree | Exact locked versions for `node_modules/` |
| `vite.config.ts` | Vite bundler & Laravel/Inertia/Wayfinder config | Configures `laravel-vite-plugin`, `@inertiajs/vite`, `@tailwindcss/vite`, `@laravel/vite-plugin-wayfinder`, `@vitejs/plugin-vue` |
| `tsconfig.json` | TypeScript compiler options | `strict: true`, path alias `@/*` -> `./resources/js/*`, `vue-tsc` compatibility |
| `phpstan.neon` | Static analysis config | Uses Larastan extension, `level: 7`, scans `app/` (excludes `bootstrap/cache`) |
| `pint.json` | Laravel Pint code style config | `{"preset": "laravel"}` |
| `phpunit.xml` | Test runner configuration | Uses SQLite `:memory:` (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) for tests |
| `components.json` | shadcn-vue registry configuration | Style `new-york`, Tailwind v4 (`resources/css/app.css`), `lucide` icon library, `@/` aliases |
| `.env` | Environment config (**IGNORED — DO NOT COMMIT**) | Holds `APP_KEY`, `DB_CONNECTION=mysql`, `DB_DATABASE=minibiz_erp`, DB credentials |
| `.env.example` | Environment template | Baseline template without secrets |
| `.gitignore` | Git exclusion rules | Ignores `.env`, `/vendor`, `/node_modules`, `/public/build`, `/resources/js/actions`, `/resources/js/routes`, `/resources/js/wayfinder`, IDE/AI folders |
| `.editorconfig` / `.gitattributes` / `.npmrc` / `pnpm-workspace.yaml` | Tooling & workspace metadata | Standard formatting/git attributes/package manager config |

---

## 2. Backend Files: Bootstrap, Config, Core Auth & Settings

### `bootstrap/` & `config/`

| Relative Path | Purpose | Main Responsibilities |
| :--- | :--- | :--- |
| `bootstrap/app.php` | Application wiring | Configures routing (`web.php`, `console.php`, `/up`), registers `HandleAppearance` and `HandleInertiaRequests` middleware on `web`, encrypts `appearance` and `sidebar_state` exclusions |
| `bootstrap/providers.php` | Service provider manifest | Registers `AppServiceProvider` and `FortifyServiceProvider` |
| `config/app.php` | Core app settings | App name, env, debug, URL, timezone, locale (`APP_NAME`, `APP_URL`, etc.) |
| `config/auth.php` | Auth guards & providers | `web` session guard using Eloquent `App\Models\User` provider |
| `config/database.php` | DB connection definitions | `sqlite`, `mysql` (`127.0.0.1:3306`, `laravel` fallback unless overridden by `.env`), `mariadb`, `pgsql`, `sqlsrv` |
| `config/filesystems.php` | Disk definitions | `local` (`storage/app/private`), `public` (`storage/app/public`), `s3` |
| `config/fortify.php` | Fortify authentication config | Email+password auth, registration, password reset, email verification, two-factor authentication (`confirm`, `confirmPassword`) |
| `config/inertia.php` | Inertia SSR & testing | `ssr.enabled => true` (`127.0.0.1:13714`), pages root `resources/js/pages`, `ensure_pages_exist => true` |
| `config/session.php` | Session storage config | Defaults to `database` driver (`sessions` table), lifetime 120 mins |
| `config/cache.php`, `logging.php`, `mail.php`, `queue.php`, `services.php` | Framework infrastructure configs | Standard Laravel driver configs |

### Core Backend (`app/Actions`, `app/Concerns`, `app/Models`, `app/Providers`, Non-Accounting `Http`)

| Relative Path | Purpose & Responsibilities | Key Methods / Traits / Hooks |
| :--- | :--- | :--- |
| `app/Actions/Fortify/CreateNewUser.php` | Fortify user registration action | `create(array $input): User` — validates via `ProfileValidationRules` & `PasswordValidationRules` |
| `app/Actions/Fortify/ResetUserPassword.php` | Fortify forgotten password reset | `reset(User $user, array $input): void` |
| `app/Concerns/PasswordValidationRules.php` | Shared password validation rules | `passwordRules()`, `currentPasswordRules()` |
| `app/Concerns/ProfileValidationRules.php` | Shared user name/email validation | `profileRules()`, `nameRules()`, `emailRules()` |
| `app/Http/Controllers/Controller.php` | Abstract Laravel base controller | Empty base class extended by all controllers |
| `app/Http/Controllers/Settings/ProfileController.php` | Profile management | `edit()`, `update()` (resets `email_verified_at` on email change + Inertia flash toast), `destroy()` |
| `app/Http/Controllers/Settings/SecurityController.php` | Password & 2FA settings | `edit()`, `update()` (updates password + Inertia flash toast) |
| `app/Http/Middleware/HandleAppearance.php` | Theme cookie reader | `handle()` — shares `appearance` view variable (defaults `'light'`) |
| `app/Http/Middleware/HandleInertiaRequests.php` | Global Inertia shared props | `version()`, `share()` — exposes `name`, `auth.user`, `sidebarOpen` |
| `app/Http/Requests/Settings/*` | Settings validation requests | `PasswordUpdateRequest`, `ProfileDeleteRequest`, `ProfileUpdateRequest`, `TwoFactorAuthenticationRequest` |
| `app/Models/User.php` | Authenticated user model | Uses `HasFactory`, `Notifiable`, `TwoFactorAuthenticatable`; casts `email_verified_at` and `password => 'hashed'` |
| `app/Providers/AppServiceProvider.php` | Global app bootstrapping | Sets `Password::defaults()` and strict model rules if configured |
| `app/Providers/FortifyServiceProvider.php` | Fortify view & rate-limit wiring | Binds Inertia `auth/*` views (`Login`, `Register`, `ForgotPassword`, `ResetPassword`, `VerifyEmail`, `TwoFactorChallenge`, `ConfirmPassword`) and rate limiters |

---

## 3. Accounting Module Files (Detailed Architecture Inventory)

All accounting business logic resides under `app/Models/Accounting`, `app/Services/Accounting`, `app/Http/Controllers/Accounting`, and `app/Http/Requests/Accounting`. Every voucher/invoice posting delegates GL creation to `JournalEntryService`.

### 3.1 Accounting Models (`app/Models/Accounting/`)

| Relative Path | Purpose | Responsibilities & Key Methods | Relationships & Related DB Tables |
| :--- | :--- | :--- | :--- |
| `app/Models/Accounting/Account.php` | Chart of Accounts entity | Represents asset, liability, equity, revenue, expense group and ledger accounts; casts `is_group`, `is_active` as booleans | **Table:** `accounts`<br>**Methods:** `casts()`, `parent()`, `children()`<br>**Used by:** All voucher/JE services, GL, Trial Balance, COA |
| `app/Models/Accounting/JournalEntry.php` | Core General Ledger header | Stores manual and auto-posted double-entry headers, `draft`/`posted` status, reversal links (`reverses_entry_id`), totals (`decimal:2`) | **Table:** `journal_entries`<br>**Methods:** `casts()`, `lines()`, `creator()`, `poster()`, `reversedEntry()`, `reversal()`<br>**Related routes:** `journal-entries.*` |
| `app/Models/Accounting/JournalEntryLine.php` | Core General Ledger lines | Stores account debits/credits (`decimal:2`); enforces model-level immutability (`booted()` deleting/saving guard `ensureParentIsDraft()`) | **Table:** `journal_entry_lines`<br>**Methods:** `casts()`, `journalEntry()`, `account()`, `ensureParentIsDraft()`<br>**Tables referenced:** `journal_entries`, `accounts` |
| `app/Models/Accounting/PaymentVoucher.php` | Payment Voucher (Bank/Supplier) header | Stores voucher header (`pv_number`, `bank_account_id`, `payee_name`, `payment_method`, `cheque_number`, `reference`, `total_amount`, `status`, `journal_entry_id`) | **Table:** `payment_vouchers`<br>**Methods:** `casts()`, `lines()`, `bankAccount()`, `journalEntry()`, `creator()`, `poster()`<br>**Related routes:** `payment-vouchers.*` |
| `app/Models/Accounting/PaymentVoucherLine.php` | Payment Voucher line item | Stores target expense/liability/asset allocation lines | **Table:** `payment_voucher_lines`<br>**Methods:** `casts()`, `paymentVoucher()`, `account()` |
| `app/Models/Accounting/CashPaymentVoucher.php` | Cash Payment Voucher header | Stores cash-disbursement voucher header (`cpv_number`, `cash_account_id`, `paid_to`, `total_amount`, `status`, `journal_entry_id`) | **Table:** `cash_payment_vouchers`<br>**Methods:** `casts()`, `lines()`, `cashAccount()`, `journalEntry()`, `creator()`, `poster()`<br>**Related routes:** `cash-payment-vouchers.*` |
| `app/Models/Accounting/CashPaymentVoucherLine.php` | Cash Payment Voucher line item | Stores allocation account and amount per disbursement line | **Table:** `cash_payment_voucher_lines`<br>**Methods:** `casts()`, `cashPaymentVoucher()`, `account()` |
| `app/Models/Accounting/JournalVoucher.php` | Journal Voucher header | Stores multi-line adjustment voucher header (`jv_number`, `voucher_date`, `reference`, `description`, `total_debit`, `total_credit`, `status`, `journal_entry_id`) | **Table:** `journal_vouchers`<br>**Methods:** `casts()`, `lines()`, `journalEntry()`, `creator()`, `poster()`<br>**Related routes:** `journal-vouchers.*` |
| `app/Models/Accounting/JournalVoucherLine.php` | Journal Voucher line item | Stores explicit debit & credit per line | **Table:** `journal_voucher_lines`<br>**Methods:** `casts()`, `journalVoucher()`, `account()` |
| `app/Models/Accounting/CashReceiptVoucher.php` | Cash Receipt Voucher header | Stores incoming cash/bank receipt voucher (`crv_number`, `receiving_account_id`, `received_from`, `receipt_method`, `total_amount`, `status`, `journal_entry_id`) | **Table:** `cash_receipt_vouchers`<br>**Methods:** `casts()`, `lines()`, `receivingAccount()`, `journalEntry()`, `creator()`, `poster()`<br>**Related routes:** `cash-receipt-vouchers.*` |
| `app/Models/Accounting/CashReceiptVoucherLine.php` | Cash Receipt Voucher line item | Stores credit allocation accounts (revenue, receivables, etc.) | **Table:** `cash_receipt_voucher_lines`<br>**Methods:** `casts()`, `cashReceiptVoucher()`, `account()` |
| `app/Models/Accounting/CashSalesInvoice.php` | Cash Sales Invoice header | Stores point-of-sale / cash invoice header (`invoice_number`, `customer_name`, `receiving_account_id`, `subtotal_amount`, `tax_amount`, `total_amount`, `status`, `journal_entry_id`) | **Table:** `cash_sales_invoices`<br>**Methods:** `casts()`, `lines()`, `receivingAccount()`, `journalEntry()`, `creator()`, `poster()`<br>**Related routes:** `cash-sales-invoices.*` |
| `app/Models/Accounting/CashSalesInvoiceLine.php` | Cash Sales Invoice line item | Stores `item_name`, `quantity` (`decimal:2`), `unit_price` (`decimal:2`), `line_total` (`decimal:2`), revenue `account_id` | **Table:** `cash_sales_invoice_lines`<br>**Methods:** `casts()`, `cashSalesInvoice()`, `account()` |
| `app/Models/Accounting/PettyCashPaymentVoucher.php` | Petty Cash Payment Voucher header | Stores petty-cash disbursement voucher (`pcpv_number`, `petty_cash_account_id`, `paid_to`, `total_amount`, `status`, `journal_entry_id`) | **Table:** `petty_cash_payment_vouchers`<br>**Methods:** `casts()`, `lines()`, `pettyCashAccount()`, `journalEntry()`, `creator()`, `poster()`<br>**Related routes:** `petty-cash-payment-vouchers.*` |
| `app/Models/Accounting/PettyCashPaymentVoucherLine.php` | Petty Cash Payment Voucher line item | Stores petty cash expense/asset allocation line | **Table:** `petty_cash_payment_voucher_lines`<br>**Methods:** `casts()`, `pettyCashPaymentVoucher()`, `account()` |

---

### 3.2 Accounting Services (`app/Services/Accounting/`)

| Relative Path | Purpose | Main Responsibilities & Important Methods | Dependencies, Tables & Consumers |
| :--- | :--- | :--- | :--- |
| `app/Services/Accounting/AccountService.php` | Chart of Accounts CRUD & hierarchy | Lists accounts, builds recursive parent/child tree, validates circular parent or active/child constraints (`getAll()`, `create()`, `find()`, `update()`, `delete()`, `getTree()`) | **Model:** `Account` (`accounts`)<br>**Consumers:** `AccountController` |
| `app/Services/Accounting/AccountImportService.php` | Bulk COA CSV importer | Parses CSV header & rows inside `DB::transaction`, resolves parent codes, validates types & active/group booleans (`import()`, `parseBoolean()`) | **Model:** `Account` (`accounts`)<br>**Consumer:** `AccountImportController` |
| `app/Services/Accounting/JournalEntryService.php` | Double-entry ledger engine | Creates balanced `draft` JEs (`JE-YYYY-XXXX`), posts entries with `lockForUpdate()`, validates debit == credit (`bccomp` scale 2) and non-group active accounts, and builds reversing entries (`create()`, `post()`, `reverse()`) | **Models:** `JournalEntry`, `JournalEntryLine`, `Account` (`journal_entries`, `journal_entry_lines`, `accounts`)<br>**Consumers:** `JournalEntryController` and all 6 voucher/invoice services |
| `app/Services/Accounting/PaymentVoucherService.php` | Payment Voucher workflow | Creates `draft` PV (`PV-YYYY-XXXX`), validates bank (asset/non-group/active) & line accounts, posts by generating & posting balanced JE (`DR lines`, `CR bank`) inside `DB::transaction` (`create()`, `post()`, `validateAccounts()`, `generateVoucherNumber()`) | **Injects:** `JournalEntryService`<br>**Tables:** `payment_vouchers`, `payment_voucher_lines`, `accounts`, `journal_entries`<br>**Consumer:** `PaymentVoucherController` |
| `app/Services/Accounting/CashPaymentVoucherService.php` | Cash Payment Voucher workflow | Creates `draft` CPV (`CPV-YYYY-XXXX`), validates cash account & allocation accounts, posts balanced JE (`DR lines`, `CR cash`) (`create()`, `post()`, `validateAccounts()`, `generateVoucherNumber()`) | **Injects:** `JournalEntryService`<br>**Tables:** `cash_payment_vouchers`, `cash_payment_voucher_lines`<br>**Consumer:** `CashPaymentVoucherController` |
| `app/Services/Accounting/JournalVoucherService.php` | Journal Voucher workflow | Creates `draft` JV (`JV-YYYY-XXXX`), validates multi-line debit/credit equality and non-group active accounts, posts JE (`create()`, `post()`, `validateAccounts()`, `generateVoucherNumber()`) | **Injects:** `JournalEntryService`<br>**Tables:** `journal_vouchers`, `journal_voucher_lines`<br>**Consumer:** `JournalVoucherController` |
| `app/Services/Accounting/CashReceiptVoucherService.php` | Cash Receipt Voucher workflow | Creates `draft` CRV (`CRV-YYYY-XXXX`), validates receiving cash/bank account & allocation lines, posts JE (`DR receiving`, `CR lines`) (`create()`, `post()`, `validateReceivingAccount()`, `validateAllocationAccount()`, `generateVoucherNumber()`) | **Injects:** `JournalEntryService`<br>**Tables:** `cash_receipt_vouchers`, `cash_receipt_voucher_lines`<br>**Consumer:** `CashReceiptVoucherController` |
| `app/Services/Accounting/CashSalesInvoiceService.php` | Cash Sales Invoice workflow | Creates `draft` CSI (`CSI-YYYY-XXXX`), calculates `line_total`, `subtotal_amount`, `tax_amount`, `total_amount`; posts JE (`DR receiving`, `CR line revenue accounts`) (**Note:** check `tax_amount` handling in Audit doc 07/13) (`create()`, `post()`, `validateAccounts()`, `generateInvoiceNumber()`) | **Injects:** `JournalEntryService`<br>**Tables:** `cash_sales_invoices`, `cash_sales_invoice_lines`<br>**Consumer:** `CashSalesInvoiceController` |
| `app/Services/Accounting/PettyCashPaymentVoucherService.php` | Petty Cash Voucher workflow | Creates `draft` PCPV (`PCPV-YYYY-XXXX`), validates petty cash asset account & expense/allocation lines, posts JE (`DR lines`, `CR petty_cash`) (`create()`, `post()`, `validateAccounts()`, `generateVoucherNumber()`) | **Injects:** `JournalEntryService`<br>**Tables:** `petty_cash_payment_vouchers`, `petty_cash_payment_voucher_lines`<br>**Consumer:** `PettyCashPaymentVoucherController` |

---

### 3.3 Accounting Controllers (`app/Http/Controllers/Accounting/`)

| Relative Path | Purpose | Important Methods | Routes & Inertia Pages Rendered |
| :--- | :--- | :--- | :--- |
| `AccountController.php` | COA HTTP endpoints | `index(AccountService)`, `store(StoreAccountRequest, AccountService)` | Routes: `accounts.index`, `accounts.store`<br>Page: `Accounting/Accounts/Index` |
| `AccountImportController.php` | CSV template & import | `template()`, `import(ImportAccountsRequest, AccountImportService)` | Routes: `accounts.import.template`, `accounts.import.store` |
| `JournalEntryController.php` | Manual JE workflow | `index()`, `create()`, `store()`, `show()`, `post()`, `reverse()` | Routes: `journal-entries.*`<br>Pages: `Accounting/JournalEntries/{Index,Create,Show}` |
| `GeneralLedgerController.php` | Account ledger & running balance | `index(Request)` — filters `account_id`, `start_date`, `end_date`; computes opening, transactions, running & closing balances from posted JEs | Route: `general-ledger.index`<br>Page: `Accounting/GeneralLedger/Index` |
| `TrialBalanceController.php` | As-of-date Trial Balance report | `index(Request)` — sums posted JE lines <= `as_of_date`, derives normal/net debit & credit columns + `isBalanced` check | Route: `trial-balance.index`<br>Page: `Accounting/TrialBalance/Index` |
| `PaymentVoucherController.php` | Payment Voucher endpoints | `__construct()`, `index()`, `create()`, `store()`, `show()`, `post()` | Routes: `payment-vouchers.*`<br>Pages: `Accounting/PaymentVouchers/{Index,Create,Show}` |
| `CashPaymentVoucherController.php` | Cash Payment Voucher endpoints | `__construct()`, `index()`, `create()`, `store()`, `show()`, `post()` | Routes: `cash-payment-vouchers.*`<br>Pages: `Accounting/CashPaymentVouchers/{Index,Create,Show}` |
| `JournalVoucherController.php` | Journal Voucher endpoints | `index()`, `create()`, `store()`, `show()`, `post()` | Routes: `journal-vouchers.*`<br>Pages: `Accounting/JournalVouchers/{Index,Create,Show}` |
| `CashReceiptVoucherController.php` | Cash Receipt Voucher endpoints | `index()`, `create()`, `store()`, `show()`, `post()` | Routes: `cash-receipt-vouchers.*`<br>Pages: `Accounting/CashReceiptVouchers/{Index,Create,Show}` |
| `CashSalesInvoiceController.php` | Cash Sales Invoice endpoints | `index()`, `create()`, `store()`, `show()`, `post()` | Routes: `cash-sales-invoices.*`<br>Pages: `Accounting/CashSalesInvoices/{Index,Create,Show}` |
| `PettyCashPaymentVoucherController.php` | Petty Cash Voucher endpoints | `index()`, `create()`, `store()`, `show()`, `post()` | Routes: `petty-cash-payment-vouchers.*`<br>Pages: `Accounting/PettyCashPaymentVouchers/{Index,Create,Show}` |

---

### 3.4 Accounting Form Requests (`app/Http/Requests/Accounting/`)

All 9 Form Requests return `true` from `authorize()` (relying on route `auth`+`verified` middleware rather than per-role policies):

| Relative Path | Target Controller Action | Methods | Validation Highlights |
| :--- | :--- | :--- | :--- |
| `ImportAccountsRequest.php` | `AccountImportController::import` | `authorize()`, `rules()`, `messages()` | Required `csv`/`txt` file upload (`max:2048`) |
| `StoreAccountRequest.php` | `AccountController::store` | `authorize()`, `rules()` | Unique `code`, `name`, `type` in 5 enum values, nullable `parent_id`, booleans |
| `StoreJournalEntryRequest.php` | `JournalEntryController::store` | `authorize()`, `rules()`, `withValidator()` | `entry_date`, `lines` min 2, mutually exclusive debit/credit per line, total debit == total credit via `bccomp` |
| `StorePaymentVoucherRequest.php` | `PaymentVoucherController::store` | `authorize()`, `rules()`, `withValidator()` | `payment_date`, `bank_account_id`, `payee_name`, `payment_method`, `lines` min 1 (`amount > 0`) |
| `StoreCashPaymentVoucherRequest.php` | `CashPaymentVoucherController::store` | `authorize()`, `rules()`, `withValidator()` | `payment_date`, `cash_account_id`, `paid_to`, `lines` min 1 (`amount > 0`) |
| `StoreJournalVoucherRequest.php` | `JournalVoucherController::store` | `authorize()`, `rules()`, `withValidator()` | `voucher_date`, `lines` min 2, each line either debit or credit > 0, balanced debits/credits |
| `StoreCashReceiptVoucherRequest.php` | `CashReceiptVoucherController::store` | `authorize()`, `rules()`, `withValidator()` | `receipt_date`, `receiving_account_id`, `received_from`, `receipt_method`, `lines` min 1 |
| `StoreCashSalesInvoiceRequest.php` | `CashSalesInvoiceController::store` | `authorize()`, `rules()`, `withValidator()` | `invoice_date`, `receiving_account_id`, `tax_amount >= 0`, `lines` min 1 (`item_name`, `quantity > 0`, `unit_price >= 0`) |
| `StorePettyCashPaymentVoucherRequest.php` | `PettyCashPaymentVoucherController::store` | `authorize()`, `rules()`, `withValidator()` | `payment_date`, `petty_cash_account_id`, `paid_to`, `lines` min 1 (`amount > 0`) |

---

## 4. Database Migrations, Seeders & Factories

### Migrations (`database/migrations/` — 24 files total)

| Migration File | Purpose | Live DB Status (`migrate:status`) |
| :--- | :--- | :--- |
| `0001_01_01_000000_create_users_table` | Users, `password_reset_tokens`, `sessions` | Ran (Batch 1) |
| `0001_01_01_000001_create_cache_table` | `cache`, `cache_locks` | Ran (Batch 1) |
| `0001_01_01_000002_create_jobs_table` | `jobs`, `job_batches`, `failed_jobs` | Ran (Batch 1) |
| `2025_08_14_170933_add_two_factor_columns_to_users_table` | Fortify 2FA columns on `users` | Ran (Batch 1) |
| `2026_12_02_111003_create_accounts_table` | Chart of Accounts (`accounts`) | Ran (Batch 2) |
| `2026_12_03_140934_create_journal_entries_table` | General Ledger headers (`journal_entries`) | Ran (Batch 3) |
| `2026_12_03_141013_create_journal_entry_lines_table` | General Ledger lines (`journal_entry_lines`) | Ran (Batch 3) |
| `2026_12_04_114718_add_reversal_reference_to_journal_entries_table` | `reverses_entry_id` FK & index on `journal_entries` | Ran (Batch 4) |
| `2026_12_07_084523_add_reference_number_to_journal_entries_table` | Nullable `reference_number` column on `journal_entries` | Ran (Batch 5) |
| `2026_12_07_090932_create_payment_vouchers_table` | Initial `payment_vouchers` stub (`id`, timestamps only) | Ran (Batch 6) |
| `2026_12_07_090933_create_payment_voucher_lines_table` | `payment_voucher_lines` | Ran (Batch 6) |
| `2026_12_07_115659_create_cash_payment_vouchers_table` | `cash_payment_vouchers` | Ran (Batch 7) |
| `2026_12_07_115700_create_cash_payment_voucher_lines_table` | `cash_payment_voucher_lines` | Ran (Batch 7) |
| `2026_12_07_132736_add_missing_columns_to_payment_vouchers_table` | Empty no-op placeholder migration | Ran (Batch 8) |
| `2026_12_07_135601_complete_payment_vouchers_table` | Empty no-op placeholder migration | Ran (Batch 9) |
| `2026_12_07_140057_add_payment_voucher_fields` | Corrective migration adding all real columns & FKs to `payment_vouchers` | Ran (Batch 10) |
| `2026_12_08_083705_create_journal_vouchers_table` | `journal_vouchers` | Ran (Batch 11) |
| `2026_12_08_083715_create_journal_voucher_lines_table` | `journal_voucher_lines` | Ran (Batch 11) |
| `2026_12_08_110424_create_cash_receipt_vouchers_table` | `cash_receipt_vouchers` | Ran (Batch 12) |
| `2026_12_08_110429_create_cash_receipt_voucher_lines_table` | `cash_receipt_voucher_lines` | Ran (Batch 13) |
| `2026_12_08_125128_create_cash_sales_invoices_table` | `cash_sales_invoices` | Ran (Batch 14) |
| `2026_12_08_125129_create_cash_sales_invoice_lines_table` | `cash_sales_invoice_lines` | Ran (Batch 15) |
| `2026_12_08_133008_create_petty_cash_payment_vouchers_table` | `petty_cash_payment_vouchers` | Ran (Batch 16) |
| `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table` | `petty_cash_payment_voucher_lines` | **Pending** (table already exists in MySQL — see Doc 05) |

### Seeders & Factories

| Relative Path | Purpose | Details |
| :--- | :--- | :--- |
| `database/seeders/DatabaseSeeder.php` | Seed entry point | Calls `User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com'])`; no Accounting seeders present |
| `database/factories/UserFactory.php` | User test factory | Generates verified user with optional 2FA recovery/secret helpers (`withoutTwoFactor()`) |

---

## 5. Routes & Tests

### `routes/`

| Relative Path | Purpose | Scope |
| :--- | :--- | :--- |
| `routes/web.php` | Main application & accounting routes | Public `/` (`Welcome`), `/dashboard` (`auth`, `verified`), and `auth`+`verified` `/accounting/*` routes for COA, Import, JE, GL, TB, PV, CPV, JV, CRV, CSI, PCPV; requires `settings.php` |
| `routes/settings.php` | Authenticated user settings routes | `/settings/profile` (`GET`, `PATCH`, `DELETE`), `/settings/security` (`GET`), `/settings/password` (`PUT`), `/settings/appearance` (`GET`) |
| `routes/console.php` | Artisan console commands | Default Laravel `inspire` command closure |

### `tests/`

| Relative Path | Purpose | Scope & Latest Run Status |
| :--- | :--- | :--- |
| `tests/Pest.php` | Pest bootstrap | Empty file (tests use standard PHPUnit `TestCase` subclasses) |
| `tests/TestCase.php` | Base test case | Provides `skipUnlessFortifyHas()` helper |
| `tests/Unit/ExampleTest.php` | Sample unit test | Basic `true` assertion |
| `tests/Feature/ExampleTest.php` | Sample feature test | Root `/` response check |
| `tests/Feature/DashboardTest.php` | Dashboard access test | Guest redirect + verified access |
| `tests/Feature/Accounting/AccountingModuleTest.php` | Accounting E2E feature suite | Tests COA, JE create/post/reverse, GL balances, Trial Balance balanced/as-of-date |
| `tests/Feature/Auth/*.php` (7 files) | Fortify auth test suite | Login, Logout, Registration, Email Verification, Password Confirmation/Reset, 2FA Challenge |
| `tests/Feature/Settings/*.php` (2 files) | Settings test suite | Profile update/delete, Password update & Security page |

---

## 6. Frontend Files (`resources/`)

### Entry, Styles, Utilities, Composables & Types

| Relative Path | Purpose | Details |
| :--- | :--- | :--- |
| `resources/views/app.blade.php` | Root Blade HTML shell | Loads Google Fonts `Lato`, sets light/dark `<html>` background script, mounts `@vite` and `<x-inertia::app />` |
| `resources/css/app.css` | Tailwind v4 theme & design tokens | Defines DrongoERP palette tokens (`--color-*`, sidebar `#2f3e46`, accent `#f08109`), light/dark CSS variables |
| `resources/js/app.ts` | Vue + Inertia SPA bootstrap | Calls `createInertiaApp()`, maps `Welcome` (no layout), `auth/*` -> `AuthLayout`, `settings/*` -> `[AppLayout, SettingsLayout]`, default -> `AppLayout`; registers `v-focus`, `initializeTheme()`, `initializeFlashToast()` |
| `resources/js/composables/useAppearance.ts` | Theme state composable | Defaults to `light` mode unless stored in `localStorage`; toggles `.dark` class and cookie |
| `resources/js/composables/useCurrentUrl.ts` | Active URL matching helper | Provides `isCurrentUrl()`, `isCurrentOrParentUrl()`, `whenCurrentUrl()` |
| `resources/js/composables/useInitials.ts` | User initials formatter | Extracts 1–2 uppercase initials from full name |
| `resources/js/composables/useTwoFactorAuth.ts` | 2FA QR & recovery composable | Handles Fortify 2FA secret/QR fetching & confirmation state |
| `resources/js/lib/accountingFormat.ts` | Accounting display helpers | `formatAmount()` (`en-ET`, 2 decimals), `formatShortDate()`, `formatDisplayDate()` (`en-GB`, UTC) |
| `resources/js/lib/flashToast.ts` | Inertia flash listener | Subscribes to `router.on('flash')` and triggers `vue-sonner` toasts |
| `resources/js/lib/utils.ts` | Class & URL helpers | `cn()` (`clsx` + `tailwind-merge`), `toUrl()` |
| `resources/js/types/*.ts` | TypeScript types & shims | `auth.ts`, `navigation.ts`, `ui.ts` (`FlashToast`), `index.ts`, `global.d.ts`, `vue-shims.d.ts` |

### Layouts & Shared Shell Components

| Relative Path | Purpose | Details |
| :--- | :--- | :--- |
| `resources/js/layouts/AppLayout.vue` | Primary shell wrapper | Delegates to `layouts/app/AppSidebarLayout.vue` with `breadcrumbs` prop |
| `resources/js/layouts/app/AppSidebarLayout.vue` | DrongoERP shell container | Fixed `AppSidebarHeader` (`72px`), collapsible `AppSidebar` (`120px` desktop), `vue-sonner` `<Toaster />`, main `<slot />` |
| `resources/js/layouts/app/AppHeaderLayout.vue` | Alternate header layout | Starter-kit header-based layout (unused by default `app.ts`) |
| `resources/js/layouts/AuthLayout.vue` & `layouts/auth/*` | Auth page wrappers | `AuthSimpleLayout.vue`, `AuthCardLayout.vue`, `AuthSplitLayout.vue` |
| `resources/js/layouts/settings/Layout.vue` | Settings sub-navigation wrapper | Nested inside `AppLayout` for Profile / Security / Appearance pages |
| `resources/js/components/AppSidebar.vue` | DrongoERP dark slate sidebar | `#2f3e46` rail with icon-above-label modules (`Dashboard`, expandable `Accounting` flyout covering all 10 sub-modules) |
| `resources/js/components/AppSidebarHeader.vue` | Fixed top navigation bar | `72px` white bar with sidebar toggle, brand title (`MiniBiz ERP`), notifications, and user dropdown |
| `resources/js/components/NavUser.vue`, `UserInfo.vue`, `UserMenuContent.vue`, `NavMain.vue`, `NavFooter.vue`, `AppShell.vue`, `AppContent.vue`, `AppHeader.vue`, `AppLogo.vue`, `AppLogoIcon.vue`, `Breadcrumbs.vue`, `AppearanceTabs.vue`, `DeleteUser.vue`, `ManageTwoFactor.vue`, `TwoFactorRecoveryCodes.vue`, `TwoFactorSetupModal.vue`, `PasswordInput.vue`, `Heading.vue`, `InputError.vue`, `AlertError.vue`, `PlaceholderPattern.vue`, `TextLink.vue` | Shared application & settings components | Starter-kit shell/auth/settings UI widgets |

### Accounting Reusable Components (`resources/js/components/Accounting/`)

| Relative Path | Purpose | Key Props / Events / Slots |
| :--- | :--- | :--- |
| `DrongoPageHeader.vue` | Page title + breadcrumb bar + actions | Props: `title`, `breadcrumbs`; Slot: `actions` |
| `DrongoKpiStrip.vue` | KPI metric summary bar | Prop: `items: KpiItem[]` (supports tones `default`, `success`, `danger`, `primary`, `info`) |
| `DrongoTableCard.vue` | Card-wrapped data table container | Props: `search`, `searchPlaceholder`, `searchable`; Emits: `update:search`; Slots: `toolbar-left`, `toolbar-right`, default, `footer` |
| `DrongoFilterDrawer.vue` | Slide-over filter panel | Props: `open`, `title`; Emits: `close`, `apply`, `reset`; handles `Escape` key |
| `DrongoModal.vue` | Centered modal dialog | Props: `open`, `title`, `maxWidthClass`; Emits: `close` |
| `DrongoStatusBadge.vue` | Outlined/solid status pill | Props: `variant` (`success`, `warning`, `danger`, `info`, `neutral`), `solid` |
| `AccountTree.vue` | Recursive COA tree renderer | Props: `accounts`, `level`, `expandedIds`; Emits: `toggleExpand`, `createChild` |

### `resources/js/components/ui/` (shadcn-vue Primitives)

13 primitive groups (`138` files total under `ui/`): `alert/`, `avatar/`, `badge/`, `breadcrumb/`, `button/`, `card/`, `checkbox/`, `collapsible/`, `dialog/`, `dropdown-menu/`, `input/`, `input-otp/`, `label/`, `navigation-menu/`, `select/`, `separator/`, `sheet/`, `sidebar/`, `skeleton/`, `sonner/`, `spinner/`, `tooltip/`.

### Frontend Pages (`resources/js/pages/`)

#### Non-Accounting Pages

| Relative Path | Purpose | Notes |
| :--- | :--- | :--- |
| `pages/Welcome.vue` | Public landing page | Uses `null` layout |
| `pages/Dashboard.vue` | Main authenticated dashboard | Currently displays 4 placeholder wireframe cards (`PlaceholderPattern.vue`) |
| `pages/auth/*` (7 files) | Fortify auth views | `Login.vue`, `Register.vue`, `ForgotPassword.vue`, `ResetPassword.vue`, `VerifyEmail.vue`, `ConfirmPassword.vue`, `TwoFactorChallenge.vue` |
| `pages/settings/*` (3 files) | Account settings views | `Profile.vue`, `Security.vue`, `Appearance.vue` |

#### Accounting Pages (`resources/js/pages/Accounting/` — 24 Vue files total)

| Relative Path | Controller Action | Layout Behavior | Role & Key UI Features |
| :--- | :--- | :--- | :--- |
| `Accounting/Accounts/Index.vue` | `AccountController@index` | Relies on `app.ts` `AppLayout` | Tree/list toggle, KPI strip, create account modal, CSV import modal, template download link |
| `Accounting/JournalEntries/Index.vue` | `JournalEntryController@index` | Relies on `app.ts` `AppLayout` | Paginated JE register, KPI strip, client-side search & status filter drawer, Create & Show links |
| `Accounting/JournalEntries/Create.vue` | `JournalEntryController@create` | Relies on `app.ts` `AppLayout` | Dynamic multi-line debit/credit form, real-time balance indicator, active non-group account picker |
| `Accounting/JournalEntries/Show.vue` | `JournalEntryController@show` | Relies on `app.ts` `AppLayout` | Header summary, lines table, Post confirmation modal, Reverse confirmation modal, links to original/reversal JE |
| `Accounting/GeneralLedger/Index.vue` | `GeneralLedgerController@index` | Relies on `app.ts` `AppLayout` | Account selector, start/end date filter drawer, KPI strip (opening/closing balances), transaction history table with running balance |
| `Accounting/TrialBalance/Index.vue` | `TrialBalanceController@index` | Relies on `app.ts` `AppLayout` | `as_of_date` filter, account type filter, debit/credit totals, Balanced/Unbalanced status badge |
| `Accounting/PaymentVouchers/Index.vue` | `PaymentVoucherController@index` | Relies on `app.ts` `AppLayout` | Drongo-styled PV register table + Create link |
| `Accounting/PaymentVouchers/Create.vue` | `PaymentVoucherController@create` | Relies on `app.ts` `AppLayout` | Bank account, payment method, payee, dynamic allocation lines |
| `Accounting/PaymentVouchers/Show.vue` | `PaymentVoucherController@show` | Relies on `app.ts` `AppLayout` | Voucher details, Post action, linked JE link |
| `Accounting/CashPaymentVouchers/Index.vue` | `CashPaymentVoucherController@index` | Relies on `app.ts` `AppLayout` | Drongo-styled CPV register table |
| `Accounting/CashPaymentVouchers/Create.vue` | `CashPaymentVoucherController@create` | Relies on `app.ts` `AppLayout` | Cash account, paid-to, dynamic expense/allocation lines |
| `Accounting/CashPaymentVouchers/Show.vue` | `CashPaymentVoucherController@show` | Relies on `app.ts` `AppLayout` | CPV details, Post action, linked JE link |
| `Accounting/JournalVouchers/Index.vue` | `JournalVoucherController@index` | Relies on `app.ts` `AppLayout` | Drongo-styled JV register table |
| `Accounting/JournalVouchers/Create.vue` | `JournalVoucherController@create` | Relies on `app.ts` `AppLayout` | Multi-line balanced debit/credit voucher creation form |
| `Accounting/JournalVouchers/Show.vue` | `JournalVoucherController@show` | Relies on `app.ts` `AppLayout` | JV details, Post action, linked JE link |
| `Accounting/CashReceiptVouchers/Index.vue` | `CashReceiptVoucherController@index` | **Bug:** Wraps own `<AppLayout>` | CRV register with status filter & search |
| `Accounting/CashReceiptVouchers/Create.vue` | `CashReceiptVoucherController@create` | **Bug:** Wraps own `<AppLayout>` | Receiving account, received-from, receipt method, allocation lines |
| `Accounting/CashReceiptVouchers/Show.vue` | `CashReceiptVoucherController@show` | **Bug:** Wraps own `<AppLayout>` | CRV details, Post action, linked JE link |
| `Accounting/CashSalesInvoices/Index.vue` | `CashSalesInvoiceController@index` | **Bug:** Wraps own `<AppLayout>` | CSI register with status filter & search |
| `Accounting/CashSalesInvoices/Create.vue` | `CashSalesInvoiceController@create` | **Bug:** Wraps own `<AppLayout>` | Customer name, receiving account, optional tax amount, qty/unit price revenue lines |
| `Accounting/CashSalesInvoices/Show.vue` | `CashSalesInvoiceController@show` | **Bug:** Wraps own `<AppLayout>` | CSI details, Post action, linked JE link |
| `Accounting/PettyCashPaymentVouchers/Index.vue` | `PettyCashPaymentVoucherController@index` | **Bug:** Wraps own `<AppLayout>` | PCPV register with status filter & search |
| `Accounting/PettyCashPaymentVouchers/Create.vue` | `PettyCashPaymentVoucherController@create` | **Bug:** Wraps own `<AppLayout>` | Petty cash account, paid-to, dynamic allocation lines |
| `Accounting/PettyCashPaymentVouchers/Show.vue` | `PettyCashPaymentVoucherController@show` | **Bug:** Wraps own `<AppLayout>` | PCPV details, Post action, linked JE link |

> Note: Counting `Accounting/*/*.vue` files: COA (`1`), JE (`3`), GL (`1`), TB (`1`), PV (`3`), CPV (`3`), JV (`3`), CRV (`3`), CSI (`3`), PCPV (`3`) = **24 `.vue` page files** total under `resources/js/pages/Accounting/`.
