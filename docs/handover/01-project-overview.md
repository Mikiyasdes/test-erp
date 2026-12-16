# 01 — Project Overview

## 1. Purpose of MiniBiz ERP

**MiniBiz ERP** is a custom, double-entry accounting and financial voucher management web application built on Laravel 13, Vue 3, TypeScript, and Inertia.js. Its primary goal is to manage a company's Chart of Accounts, manual and voucher-driven double-entry Journal Entries, General Ledger inquiry, and Trial Balance reporting while enforcing balanced accounting postings inside database transactions.

The application started from the official `laravel/vue-starter-kit` (featuring Laravel Fortify authentication, email verification, two-factor authentication, and user profile/security/appearance settings) and was expanded incrementally with an Accounting module.

---

## 2. Verified Technology Stack

| Layer | Technology | Verified Version / Source |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel Framework | `13.43.0` (`php artisan about`, `composer.json`: `^13.17`) |
| **Language / Runtime** | PHP | `8.5.12` (XAMPP ZTS Visual C++ 2022 x64, `composer.json`: `^8.3`) |
| **Package Manager (PHP)** | Composer | `2.11.2` |
| **Authentication** | Laravel Fortify | `^1.37.2` (registration, login, password reset, email verification, 2FA) |
| **SPA Bridge** | Inertia.js | `inertiajs/inertia-laravel` `^3.0` & `@inertiajs/vue3` `^3.0.0` |
| **Route Type Generation** | Laravel Wayfinder | `laravel/wayfinder` `^0.1.14` & `@laravel/vite-plugin-wayfinder` `^0.1.3` |
| **Frontend Framework** | Vue 3 + TypeScript | `vue` `^3.5.13`, `typescript` `^5.2.2`, `vue-tsc` `^3.3.13` |
| **Build Tool** | Vite / Vite+ | `vite-plus` `1.4.0` (`vp build`, `vp dev`, `vp check`), `laravel-vite-plugin` `^3.0.0` |
| **CSS & UI Primitives** | Tailwind CSS + Reka UI | `tailwindcss` `^4.1.1`, `@tailwindcss/vite` `^4.1.11`, `reka-ui` `^2.9.8`, `@lucide/vue` `^1.17.0` |
| **Database** | MySQL / MariaDB | Local MySQL protocol on `127.0.0.1:3306` (`minibiz_erp`), XAMPP MariaDB `10.11.16` client tools |
| **Testing & QA Tools** | Pest, PHPStan/Larastan, Pint | `pestphp/pest` `^5.3`, `larastan/larastan` `^3.9`, `laravel/pint` `^1.27` |

---

## 3. High-Level Architecture

MiniBiz ERP uses a **monolithic Inertia.js + Service-Layer** architecture:

```
Browser (Vue 3 + TypeScript + Tailwind CSS)
   │  Inertia XHR / Form Submissions (useForm / Link)
   ▼
Laravel Routing (routes/web.php, routes/settings.php)
   │  Middleware: web, auth, verified, HandleAppearance, HandleInertiaRequests
   ▼
Thin Controllers (app/Http/Controllers/Accounting/*)
   │  Validated by Form Requests (app/Http/Requests/Accounting/*)
   ▼
Domain Services (app/Services/Accounting/*)
   │  Voucher Services delegate posting ──▶ JournalEntryService (DB::transaction + lockForUpdate)
   ▼
Eloquent Models (app/Models/Accounting/*)
   │  JournalEntry / JournalEntryLine booted() immutability guards
   ▼
MySQL Database (minibiz_erp)
```

### Architectural Characteristics
1. **Single Source of Accounting Truth:** Every posted voucher (`PV`, `CPV`, `JV`, `CRV`, `CSI`, `PCPV`) generates and posts a standard `JournalEntry` via `JournalEntryService::create()` and `JournalEntryService::post()`. General Ledger and Trial Balance read exclusively from `journal_entries` (where `status = 'posted'`) and `journal_entry_lines`.
2. **Server-Side Rendering of Props via Inertia:** Controllers return `Inertia::render('Accounting/...', [...])` responses; there is no separate REST/JSON API (`routes/api.php` does not exist).
3. **Global Shell Resolution:** `resources/js/app.ts` automatically assigns `AppLayout` (`AppSidebarLayout.vue`) to all pages except `Welcome`, `auth/*`, and `settings/*`.
4. **UI Styling Split:** Core accounting screens (`Accounts`, `JournalEntries`, `GeneralLedger`, `TrialBalance`, `JournalVouchers`) use the custom DrongoERP-inspired design system (`#f08109` primary, Lato font, `Drongo*` components), while earlier/newer voucher screens use standard Tailwind or starter-kit card patterns.

---

## 4. Current Project Status

| Area | Status | Notes |
| :--- | :--- | :--- |
| **Authentication & User Settings** | Implemented & Tested | Starter-kit Fortify auth, email verification, 2FA, Profile/Security/Appearance tests pass (`php artisan test`). |
| **Core Accounting (COA, JE, GL, TB)** | Implemented & Tested | Covered by `tests/Feature/Accounting/AccountingModuleTest.php` (on SQLite `:memory:`). |
| **Chart of Accounts CSV Import** | Implemented, Not Tested | Implemented in `AccountImportController` / `AccountImportService`; no automated tests; uses `window.alert` in UI. |
| **6 Voucher / Invoice Modules** | Implemented, Not Tested | All 6 modules exist end-to-end (migrations, models, requests, services, controllers, routes, Vue pages) with sample rows in MySQL (`minibiz_erp`), but **zero automated tests** and **1 pending migration** (`petty_cash_payment_voucher_lines`). |
| **Static Analysis & Code Style** | Failing Checks | `vue-tsc --noEmit` and `vp check` pass, whereas `phpstan` reports `175` errors (Level 7) and `pint --test` fails on `47` files. |
| **Source Control (Git)** | Not Initialized | No `.git` folder exists in `C:\dev\mini-biz-erp`; `.gitignore` is present. |
