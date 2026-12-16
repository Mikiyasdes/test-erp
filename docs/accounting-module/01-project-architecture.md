# 01 — Project Architecture

> **Related Docs:** [README.md](./README.md) · [02-accounting-module-overview.md](./02-accounting-module-overview.md) · [06-controllers-routes-and-requests.md](./06-controllers-routes-and-requests.md) · [07-frontend-implementation.md](./07-frontend-implementation.md)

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

Because `AppLayout` is attached automatically by `app.ts`, newer Drongo-styled pages omit `<AppLayout>` inside their template. However, three voucher page groups (`CashReceiptVouchers/*`, `CashSalesInvoices/*`, `PettyCashPaymentVouchers/*`) explicitly wrap their templates in `<AppLayout>`, which results in **nested `AppLayout` wrappers** if rendered via `app.ts`'s default resolver (see [07-frontend-implementation.md](./07-frontend-implementation.md)).

### Authentication & Authorization Model
- **Authentication:** Laravel Fortify with email verification (`MustVerifyEmail` on `User`).
- **Route Protection:** Every accounting route in `routes/web.php` sits inside `Route::middleware(['auth', 'verified'])->group(...)`.
- **Authorization Granularity:** There is **no** RBAC, role, permission, or Laravel Policy class anywhere in the Accounting module. Every FormRequest's `authorize()` method returns `true`, and `TaxConfigurationController`, `FiscalYearController`, and `AccountingPeriodController` rely solely on being an authenticated, verified user. Any ERP integration must add its own permission middleware or policies (see [11-existing-erp-integration-guide.md](./11-existing-erp-integration-guide.md)).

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
