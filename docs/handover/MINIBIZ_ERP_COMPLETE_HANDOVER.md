# MiniBiz ERP — Complete Technical Audit & New-PC Migration Handover

> **Consolidated Reference Edition:** Combines all 14 audit and migration documents (`01` through `14`) from `docs/handover/`.
> **Original Project Path:** `C:\dev\mini-biz-erp`
> **Verified Stack:** Laravel 13.43.0 | PHP 8.5.12 | Composer 2.11.2 | Vue 3 | Inertia.js | TypeScript | Tailwind CSS 4 | MySQL (`minibiz_erp`)

## Master Table of Contents

- [01 — Project Overview](#section-01) (`01-project-overview.md`)
- [02 — Environment Setup & Prerequisites](#section-02) (`02-environment-setup.md`)
- [03 — New Windows PC Installation Guide](#section-03) (`03-new-pc-installation.md`)
- [04 — Project Structure & Directory Architecture](#section-04) (`04-project-structure.md`)
- [05 — Database Dictionary & Migration History](#section-05) (`05-database-dictionary.md`)
- [06 — Accounting Architecture & Double-Entry Design](#section-06) (`06-accounting-architecture.md`)
- [07 — Detailed Accounting Modules Audit](#section-07) (`07-accounting-modules.md`)
- [08 — Routes & Frontend Navigation](#section-08) (`08-routes-and-navigation.md`)
- [09 — Terminal Command History & Reference](#section-09) (`09-terminal-commands.md`)
- [10 — Git Repository Status & Source-Code Transfer](#section-10) (`10-git-and-transfer.md`)
- [11 — Backup & Restore Strategy (Database, `.env`, Storage)](#section-11) (`11-database-backup-restore.md`)
- [12 — Testing & Verification Matrix](#section-12) (`12-testing-and-verification.md`)
- [13 — Known Issues, Technical Debt & Roadmap](#section-13) (`13-known-issues-and-roadmap.md`)
- [14. Complete File & Folder Inventory](#section-14) (`14-complete-file-inventory.md`)

---

<a id="section-01"></a>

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

---

<a id="section-02"></a>

# 02 — Environment Setup & Prerequisites

## 1. Original Development Environment (Verified)

Inspected directly on the source machine (`C:\dev\mini-biz-erp`):

| Component | Verified Value | Verification Source |
| :--- | :--- | :--- |
| **Operating System** | Windows | System environment (`C:\dev\mini-biz-erp`) |
| **Project Directory** | `C:\dev\mini-biz-erp` | Workspace root |
| **PHP Binary** | `C:\xampp\php\php.exe` (`PHP 8.5.12`, ZTS Visual C++ 2022 x64, Zend OPcache v8.5.12) | `php -v`, `composer --version` |
| **Composer** | `2.11.2` (`2026-11-10 10:09:37`) | `composer --version` |
| **Laravel Version** | `13.43.0` | `php artisan about` |
| **Node.js** | `v24.21.0` | `node -v` |
| **npm** | `11.19.0` | `npm -v` |
| **MySQL / MariaDB** | XAMPP MariaDB/MySQL (`mysqldump Ver 10.19 Distrib 10.11.16-MariaDB, for Win64`), `127.0.0.1:3306`, DB `minibiz_erp` | `mysqldump --version`, `php artisan migrate:status` |
| **Local Web URL** | `http://127.0.0.1:8000` (`APP_URL` / `php artisan serve`) | `php artisan about`, PowerShell history |

---

## 2. Loaded PHP Extensions (Verified via `php -m`)

The original environment runs PHP `8.5.12` with the following loaded modules:

- **Critical for MiniBiz ERP:**
  - `bcmath` — **Required** by `PaymentVoucherService`, `CashPaymentVoucherService`, `CashReceiptVoucherService`, `CashSalesInvoiceService`, `PettyCashPaymentVoucherService` (`bcadd`, `bccomp`).
  - `pdo_mysql`, `mysqli`, `mysqlnd` — **Required** for MySQL database connectivity.
  - `pdo_sqlite` — **Required** for running `php artisan test` (configured in `phpunit.xml` to use `sqlite` `:memory:`).
  - `mbstring`, `openssl`, `json`, `ctype`, `fileinfo`, `filter`, `hash`, `tokenizer`, `xml`, `dom`, `SimpleXML`, `xmlreader`, `xmlwriter`, `zip`, `zlib`, `curl`.
- **Standard / Additional Loaded Modules:**
  - `bz2`, `calendar`, `Core`, `date`, `exif`, `ftp`, `gettext`, `iconv`, `lexbor`, `pcre`, `Phar`, `random`, `readline`, `Reflection`, `session`, `SPL`, `standard`, `uri`, `Zend OPcache`.

---

## 3. Environment Configuration (`.env` Structure — Redacted)

`.env` exists on disk (`1,171` bytes, last modified `2026-11-25`, ignored by `.gitignore`). Based on `.env.example` and `php artisan about --only=environment,drivers`, the project uses:

- `APP_NAME=Laravel`
- `APP_ENV=local`
- `APP_KEY=<secret — generate or copy securely>`
- `APP_DEBUG=true`
- `APP_URL=http://127.0.0.1:8000`
- `DB_CONNECTION=mysql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=3306`
- `DB_DATABASE=minibiz_erp`
- `DB_USERNAME=root` (or configured MySQL user — never commit credentials)
- `DB_PASSWORD=<secret — set per environment>`
- `SESSION_DRIVER=database`
- `CACHE_STORE=database`
- `QUEUE_CONNECTION=database`
- `MAIL_MAILER=log`
- `BROADCAST_CONNECTION=log`
- `FILESYSTEM_DISK=local`

> [!IMPORTANT]
> Because `SESSION_DRIVER`, `CACHE_STORE`, and `QUEUE_CONNECTION` are set to `database`, the `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, and `failed_jobs` tables **must** exist in MySQL before accessing the web application.

---

## 4. Composer & npm Scripts Overview

### `composer.json` Scripts
- `composer run setup` — Installs PHP deps, copies `.env.example` if missing, generates `APP_KEY`, runs `migrate --force`, runs `npm install` and `npm run build`. *(Do **not** use blindly on a restored DB without understanding the pending migration — see `03-new-pc-installation.md`.)*
- `composer run dev` — Runs `php artisan dev` (Laravel local dev orchestration).
- `composer run lint` / `composer run lint:check` — Runs `pint --parallel` / `pint --parallel --test`.
- `composer run types:check` — Runs `phpstan analyse` (configured at Level `7` in `phpstan.neon`).
- `composer run test` — Clears config, runs `pint --parallel --test`, `phpstan analyse`, and `php artisan test`.
- `composer run ci:check` — Runs `npm run check`, `npm run types:check`, and `composer run test`.

### `package.json` Scripts (`vite-plus` `1.4.0`)
- `npm run dev` — `vp dev` (Vite dev server with HMR + Wayfinder).
- `npm run build` — `vp build` (compiles `public/build/` assets + runs Wayfinder generation).
- `npm run build:ssr` — `vp build && vp build --ssr`.
- `npm run check` / `npm run check:fix` — `vp check` / `vp check --fix` (formatting & linting).
- `npm run types:check` — `vue-tsc --noEmit` (TypeScript type check).

---

## 5. Minimum Prerequisites for the New Windows PC

1. **Windows 10 or Windows 11** (64-bit).
2. **Git for Windows** (`2.x`).
3. **PHP 8.3+** (recommended **PHP 8.5.x** to match `8.5.12` and avoid behavioral drift) with `bcmath`, `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `zip`, `curl`, `xml` enabled in `php.ini`.
4. **Composer 2.x** (`2.11+`).
5. **Node.js 22+ / 24.x LTS** and **npm 10+/11.x**.
6. **MySQL 8.0+ or MariaDB 10.11+** (XAMPP, Laragon, or standalone MySQL Server + `mysqldump`).
7. **Google Chrome / Edge** (for browser testing).

---

<a id="section-03"></a>

# 03 — New Windows PC Installation Guide

This guide reproduces **MiniBiz ERP** on a fresh Windows PC using **Windows PowerShell**.

> [!CAUTION]
> **Never** run `php artisan migrate:fresh` or `php artisan db:wipe` when restoring an existing database backup — both commands drop all tables and destroy existing accounting records.

---

## Step 1 — Install Required Software on the New Windows PC

Verify or install each tool via `winget` (or official installers such as XAMPP for PHP + MariaDB/MySQL):

1. **Git for Windows**
   ```powershell
   winget install --id Git.Git -e --source winget
   ```
2. **Node.js (includes npm)** — recommended Node `24.x` (original uses `v24.21.0`, `npm 11.19.0`)
   ```powershell
   winget install --id OpenJS.NodeJS.LTS -e --source winget
   ```
3. **PHP 8.5 (or 8.3+) & MySQL / MariaDB**
   - If using **XAMPP** (matches original `C:\xampp\php` & `C:\xampp\mysql\bin`):
     Install XAMPP with PHP 8.3+/8.5 and MySQL/MariaDB, then add `C:\xampp\php` and `C:\xampp\mysql\bin` to your Windows System `PATH`.
   - Or install standalone PHP + MySQL Server 8.x / MariaDB 10.11+.
4. **Composer** (original uses `2.11.2`):
   Download and run the official Windows `Composer-Setup.exe` from `https://getcomposer.org/download/`, pointing it to `php.exe`.

Verify installations in a new PowerShell window:

```powershell
git --version
php -v
composer --version
node -v
npm -v
mysql --version
```

---

## Step 2 — Verify Required PHP Extensions

Check loaded PHP modules:

```powershell
php -m
```

Confirm all of the following are listed:
- `bcmath` (required by voucher posting services)
- `pdo_mysql` and `mysqli` (required for `minibiz_erp`)
- `pdo_sqlite` (required for `php artisan test`)
- `mbstring`, `openssl`, `fileinfo`, `json`, `tokenizer`, `xml`, `zip`, `curl`

If any extension is missing, locate `php.ini`:

```powershell
php --ini
```

Open the loaded `php.ini`, uncomment `extension=bcmath`, `extension=pdo_mysql`, `extension=pdo_sqlite`, `extension=fileinfo`, `extension=mbstring`, `extension=openssl`, `extension=zip`, `extension=curl`, save, and re-run `php -m`.

---

## Step 3 — Clone the Repository (or Copy Source Folder)

> [!NOTE]
> Currently, `C:\dev\mini-biz-erp` does **not** have a `.git` repository initialized. Follow [10-git-and-transfer.md](./10-git-and-transfer.md) on the original PC first to initialize and push to GitHub, then clone on the new PC:

```powershell
New-Item -ItemType Directory -Force -Path "C:\dev"
Set-Location "C:\dev"
git clone https://github.com/<YOUR_USERNAME>/<YOUR_REPO>.git mini-biz-erp
Set-Location "C:\dev\mini-biz-erp"
```

*(If transferring via USB/archive instead of Git, exclude `vendor/`, `node_modules/`, and `public/build/`, and reinstall them cleanly in Steps 4–5.)*

---

## Step 4 — Install Composer (PHP) Dependencies

Installs exact locked PHP packages from `composer.lock`:

```powershell
composer install
```

---

## Step 5 — Install npm (Frontend) Dependencies

Installs exact locked Node packages from `package-lock.json`:

```powershell
npm ci
```

*(Use `npm install` only if `npm ci` reports platform-specific optional dependency issues on Windows.)*

---

## Step 6 — Configure `.env`

Create `.env` from `.env.example` (or copy `.env` securely from the original PC via encrypted channel — never via public Git):

```powershell
Copy-Item .env.example .env
```

Edit `.env` and set the application and MySQL values:

```ini
APP_NAME="MiniBiz ERP"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=minibiz_erp
DB_USERNAME=root
DB_PASSWORD=your_local_mysql_password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Generate a new `APP_KEY` **only if starting fresh** (if restoring encrypted user data like `two_factor_secret` or existing sessions from the original PC, keep the original `APP_KEY`):

```powershell
php artisan key:generate
```

---

## Step 7 — Start MySQL and Create Database `minibiz_erp`

Ensure MySQL/MariaDB is running (via XAMPP Control Panel or Windows Services), then create the empty database with `utf8mb4` collation:

```powershell
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS minibiz_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

---

## Step 8 — Restore Database Backup from Original PC (Recommended)

See [11-database-backup-restore.md](./11-database-backup-restore.md) for creating `minibiz_erp_backup.sql` on the original PC. Restore it on the new PC in PowerShell:

```powershell
Get-Content "C:\path\to\minibiz_erp_backup.sql" -Raw | mysql -u root -p minibiz_erp
```

*(PowerShell note: Windows PowerShell 5.1 does not support `<` input redirection like bash; piping via `Get-Content ... -Raw | mysql ...` or running `cmd /c "mysql -u root -p minibiz_erp < backup.sql"` works reliably.)*

### Alternative: Fresh Empty Installation (No Existing Data)
Only if you intentionally want an empty database with **no** existing accounts/vouchers:

```powershell
php artisan migrate
```

*(Note the known drift in `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table` documented in [05-database-dictionary.md](./05-database-dictionary.md) — on a fresh DB, all 24 migrations will run cleanly.)*

---

## Step 9 — Verify Migration Status

Inspect which migrations are marked as `Ran` vs `Pending`:

```powershell
php artisan migrate:status
```

> [!WARNING]
> If restoring the existing `minibiz_erp` dump from the original PC, `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table` will show **Pending** even though table `petty_cash_payment_voucher_lines` already exists in the dump. Do **not** blindly run `php artisan migrate` on that restored dump (it will fail with `Base table or view already exists: 1050`) — see [11-database-backup-restore.md](./11-database-backup-restore.md) for safe handling.

---

## Step 10 — Clear Caches & Build Frontend Assets

Clear cached Laravel config/routes/views and compile production Vite + Wayfinder assets:

```powershell
php artisan optimize:clear
npm run build
```

*(Optional: verify TypeScript types and SQLite test suite pass:)*

```powershell
npm run types:check
php artisan test
```

---

## Step 11 — Start Laravel & Vite Servers

Open **Terminal 1** (Laravel backend):

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Open **Terminal 2** (Vite HMR dev server — optional if using `npm run build`, required for live CSS/Vue hot reload during development):

```powershell
npm run dev
```

*(Alternatively, run Laravel's combined dev command if configured: `composer run dev`.)*

---

## Step 12 — Open in Browser

Navigate to:

- `http://127.0.0.1:8000` (Landing / Welcome page)
- `http://127.0.0.1:8000/login` (Log in with restored user credentials, or register a new user at `/register`)
- `http://127.0.0.1:8000/accounts` (Chart of Accounts)

---

## Step 13 — Troubleshooting (Windows)

| Symptom | Cause | Fix |
| :--- | :--- | :--- |
| `SQLSTATE[HY000] [2002]` | MySQL/MariaDB service is not running on port `3306` | Start MySQL in XAMPP Control Panel or `Start-Service MySQL80`, verify `Test-NetConnection 127.0.0.1 -Port 3306` |
| `Call to undefined function bcadd()` | `bcmath` PHP extension disabled | Enable `extension=bcmath` in `php.ini` and restart terminal/`php artisan serve` |
| `could not find driver` in `php artisan test` | `pdo_sqlite` disabled | Enable `extension=pdo_sqlite` in `php.ini` |
| `Vite manifest not found` | `npm run build` not run and `npm run dev` not running | Run `npm run build` or start `npm run dev` |
| `419 Page Expired` or session errors | `sessions` table missing or `.env` `SESSION_DRIVER=database` without DB | Verify DB connection and `sessions` table exist; run `php artisan optimize:clear` |
| Two-factor decryption error after restore | Different `APP_KEY` on new PC | Copy the original `APP_KEY` into `.env` (or disable 2FA for affected users before migration) |
| `storage/` symlink missing (if uploads added later) | `public/storage` not linked | Run `php artisan storage:link` |

---

<a id="section-04"></a>

# 04 — Project Structure & Directory Architecture

## 1. Root-Level Files & Folders

| Path | Purpose | Included in Git? |
| :--- | :--- | :--- |
| `app/` | Laravel application source (Actions, Concerns, Controllers, Requests, Middleware, Models, Providers, Services) | Yes |
| `bootstrap/` | Framework bootstrap (`app.php`, `providers.php`) and `bootstrap/cache/` (`packages.php`, `services.php`) | Yes (`cache/*.php` should stay untracked/regenerated) |
| `config/` | Laravel & Fortify/Inertia configuration (`app.php`, `auth.php`, `cache.php`, `database.php`, `filesystems.php`, `fortify.php`, `inertia.php`, `logging.php`, `mail.php`, `queue.php`, `services.php`, `session.php`) | Yes |
| `database/` | Migrations (`24` files), `DatabaseSeeder.php`, `UserFactory.php`, and starter `database.sqlite` | Yes (`database.sqlite` is NOT in `.gitignore` — check before commit) |
| `docs/` | Project documentation (`drongoerp-ui-specification.md` and `handover/*`) | Yes |
| `node_modules/` | Installed npm packages | No (`.gitignore`) |
| `public/` | Web entry point (`index.php`), favicons, compiled `public/build/` assets | `public/build/` is ignored |
| `resources/` | Blade root template (`views/app.blade.php`), Tailwind CSS (`css/app.css`), Vue 3/TS frontend (`js/`) | Yes (`actions/`, `routes/`, `wayfinder/` ignored) |
| `routes/` | Route definitions (`web.php`, `settings.php`, `console.php`) | Yes |
| `storage/` | Logs (`laravel.log`, `browser.log`), compiled views, Inertia DevTools captures, sessions/cache | Logs/artifacts ignored |
| `tests/` | PHPUnit / Pest test suites (`Feature/`, `Unit/`, `TestCase.php`, `Pest.php`) | Yes |
| `vendor/` | Installed Composer PHP packages | No (`.gitignore`) |
| `.env` / `.env.example` | Environment configuration (`.env` contains secrets; `.env.example` is template) | `.env` is ignored |
| `.gitignore` | Ignore rules (also ignores AI agent directories like `.claude`, `.cursor`, `AGENTS.md`, `CLAUDE.md`, `boost.json`) | Yes |
| `artisan` | Laravel CLI entry point | Yes |
| `composer.json` / `composer.lock` | PHP dependencies and locked versions | Yes |
| `package.json` / `package-lock.json` | Node dependencies and locked versions | Yes |
| `vite.config.ts` | Vite+ configuration (Laravel, Inertia, Tailwind, Vue, Wayfinder, lint/fmt rules) | Yes |
| `tsconfig.json` | Strict TypeScript config mapping `@/*` -> `./resources/js/*` | Yes |
| `phpstan.neon` | Larastan static analysis config (Level `7` on `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/`) | Yes |
| `phpunit.xml` | Test runner config (forces `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) | Yes |
| `pint.json` | Laravel Pint code style (`"preset": "laravel"`) | Yes |
| `components.json` | shadcn-vue / UI component generator config | Yes |
| `write-test.txt` | Small `7`-byte scratch file left in root (`2026-11-18`) | Recommend removing or ignoring |

---

## 2. Backend Architecture (`app/`)

| Folder | Contents & Role |
| :--- | :--- |
| `app/Actions/Fortify/` | `CreateNewUser.php`, `ResetUserPassword.php` — Fortify user creation & password reset actions |
| `app/Concerns/` | `PasswordValidationRules.php`, `ProfileValidationRules.php` — shared validation traits |
| `app/Http/Controllers/` | Base `Controller.php` |
| `app/Http/Controllers/Accounting/` | `11` controllers covering COA, COA CSV import, JE, GL, TB, PV, CPV, JV, CRV, CSI, PCPV |
| `app/Http/Controllers/Settings/` | `ProfileController.php`, `SecurityController.php` |
| `app/Http/Middleware/` | `HandleAppearance.php` (defaults theme to `'light'`), `HandleInertiaRequests.php` (shares `name`, `auth.user`, `sidebarOpen`) |
| `app/Http/Requests/Accounting/` | `9` Form Requests validating Account creation, CSV import, JE, and all 6 voucher/invoice types |
| `app/Http/Requests/Settings/` | `PasswordUpdateRequest`, `ProfileDeleteRequest`, `ProfileUpdateRequest`, `TwoFactorAuthenticationRequest` |
| `app/Models/` | `User.php` (`MustVerifyEmail`, `TwoFactorAuthenticatable`) |
| `app/Models/Accounting/` | `15` Eloquent models (`Account`, `JournalEntry`, `JournalEntryLine`, and 6 header + 6 line voucher/invoice models) |
| `app/Providers/` | `AppServiceProvider.php` (`CarbonImmutable`, prod destructive DB guard, prod password rules) & `FortifyServiceProvider.php` |
| `app/Services/Accounting/` | `9` domain service classes encapsulating transactions, validation, numbering, and `JournalEntryService` posting |

*(Note: An empty directory named `app/Services/AccountService.php/` exists inside `app/Services/` — artifact of an earlier PowerShell `New-Item -ItemType Directory` typo seen in command history line 1443.)*

---

## 3. Frontend Architecture (`resources/`)

| Folder | Contents & Role |
| :--- | :--- |
| `resources/views/` | `app.blade.php` — HTML shell, loads `Lato` font, Vite bundle, dark/light script, `<x-inertia::app />` |
| `resources/css/` | `app.css` — Tailwind CSS v4 `@import 'tailwindcss'`, `@theme inline`, DrongoERP color/radius tokens |
| `resources/js/app.ts` | Inertia bootstrap (`createInertiaApp`), automatic layout assignment (`AppLayout`, `AuthLayout`, `SettingsLayout`), `v-focus`, flash toast listener |
| `resources/js/layouts/` | `AppLayout.vue`, `AuthLayout.vue`, `app/AppSidebarLayout.vue`, `app/AppHeaderLayout.vue`, `auth/*`, `settings/Layout.vue` |
| `resources/js/components/` | Shell & auth helpers (`AppSidebar.vue`, `AppSidebarHeader.vue`, `AppLogo.vue`, `UserMenuContent.vue`, etc.) |
| `resources/js/components/Accounting/` | `7` reusable Accounting components (`AccountTree.vue`, `DrongoPageHeader.vue`, `DrongoKpiStrip.vue`, `DrongoTableCard.vue`, `DrongoModal.vue`, `DrongoFilterDrawer.vue`, `DrongoStatusBadge.vue`) |
| `resources/js/components/ui/` | Reka UI / shadcn-style primitives (`alert`, `avatar`, `badge`, `breadcrumb`, `button`, `card`, `checkbox`, `dialog`, `dropdown-menu`, `input`, `input-otp`, `label`, `navigation-menu`, `separator`, `sheet`, `sidebar`, `skeleton`, `sonner`, `spinner`, `tooltip`) |
| `resources/js/pages/` | `Welcome.vue`, `Dashboard.vue`, `auth/*` (`6` pages), `settings/*` (`3` pages) |
| `resources/js/pages/Accounting/` | `24` Vue pages across `10` subdirectories (`Accounts`, `JournalEntries`, `GeneralLedger`, `TrialBalance`, `PaymentVouchers`, `CashPaymentVouchers`, `JournalVouchers`, `CashReceiptVouchers`, `CashSalesInvoices`, `PettyCashPaymentVouchers`) |
| `resources/js/composables/` | `useAppearance.ts`, `useCurrentUrl.ts`, `useInitials.ts`, `useTwoFactorAuth.ts` |
| `resources/js/lib/` | `accountingFormat.ts` (currency & date formatters), `flashToast.ts`, `utils.ts` |
| `resources/js/types/` | `auth.ts`, `global.d.ts`, `index.ts`, `navigation.ts`, `ui.ts`, `vue-shims.d.ts` |
| `resources/js/actions/`, `routes/`, `wayfinder/` | Auto-generated by `@laravel/vite-plugin-wayfinder` during `vp build` / `vp dev` (git-ignored) |

---

## 4. Database & Test Directories

- `database/migrations/` — `24` migrations (`4` framework/auth, `20` accounting).
- `database/seeders/DatabaseSeeder.php` — Seeds a single test user (`test@example.com`); no accounting seeders exist.
- `database/factories/UserFactory.php` — Factory for `User` only.
- `tests/` — `13` feature tests (`Auth/*`, `Settings/*`, `DashboardTest.php`, `ExampleTest.php`, `Accounting/AccountingModuleTest.php`) and `1` unit test (`Unit/ExampleTest.php`).

---

<a id="section-05"></a>

# 05 — Database Dictionary & Migration History

**Database Engine:** MySQL / MariaDB (`127.0.0.1:3306`, Schema: `minibiz_erp`, Charset/Collation: `utf8mb4` / `utf8mb4_unicode_ci`)  
**Inspection Date:** `2026-12-09` (read-only live inspection via Laravel `DB::select` + comparison against all `24` files in `database/migrations/`)

---

## 1. Migration History & Live Database Discrepancy

Running `php artisan migrate:status` against `minibiz_erp` showed **23 Ran** migrations across batches `1`–`16` and **1 Pending** migration:

| # | Migration File | Batch | Status (`migrate:status`) | Notes / Corrective History |
| :-: | :--- | :-: | :--- | :--- |
| 1 | `0001_01_01_000000_create_users_table.php` | 1 | Ran | Creates `users`, `password_reset_tokens`, `sessions` |
| 2 | `0001_01_01_000001_create_cache_table.php` | 1 | Ran | Creates `cache`, `cache_locks` |
| 3 | `0001_01_01_000002_create_jobs_table.php` | 1 | Ran | Creates `jobs`, `job_batches`, `failed_jobs` |
| 4 | `2025_08_14_170933_add_two_factor_columns_to_users_table.php` | 1 | Ran | Adds Fortify 2FA columns to `users` |
| 5 | `2026_12_02_111003_create_accounts_table.php` | 2 | Ran | Replaces earlier removed `2026_11_19`/`2026_11_20` account migrations |
| 6 | `2026_12_03_140934_create_journal_entries_table.php` | 3 | Ran | Creates `journal_entries` |
| 7 | `2026_12_03_141013_create_journal_entry_lines_table.php` | 3 | Ran | Creates `journal_entry_lines` |
| 8 | `2026_12_04_114718_add_reversal_reference_to_journal_entries_table.php` | 4 | Ran | Adds unique self-FK `reverses_entry_id` |
| 9 | `2026_12_07_084523_add_reference_number_to_journal_entries_table.php` | 5 | Ran | Adds indexed `reference_number` after `reference` |
| 10 | `2026_12_07_090932_create_payment_vouchers_table.php` | 6 | Ran | **Initial stub:** created `payment_vouchers` with only `id` & timestamps |
| 11 | `2026_12_07_090933_create_payment_voucher_lines_table.php` | 7 | Ran | Creates `payment_voucher_lines` |
| 12 | `2026_12_07_115659_create_cash_payment_vouchers_table.php` | 8 | Ran | Creates `cash_payment_vouchers` |
| 13 | `2026_12_07_115700_create_cash_payment_voucher_lines_table.php` | 9 | Ran | Creates `cash_payment_voucher_lines` |
| 14 | `2026_12_07_132736_add_missing_columns_to_payment_vouchers_table.php` | 10 | Ran | **Empty corrective migration** (no-op `up()`/`down()`) |
| 15 | `2026_12_07_135601_complete_payment_vouchers_table.php` | 11 | Ran | **Empty corrective migration** (no-op `up()`/`down()`) |
| 16 | `2026_12_07_140057_add_payment_voucher_fields.php` | 12 | Ran | **Corrective migration:** added all real columns, FKs, and indexes to `payment_vouchers` |
| 17 | `2026_12_08_083705_create_journal_vouchers_table.php` | 13 | Ran | Creates `journal_vouchers` |
| 18 | `2026_12_08_083715_create_journal_voucher_lines_table.php` | 13 | Ran | Creates `journal_voucher_lines` |
| 19 | `2026_12_08_110424_create_cash_receipt_vouchers_table.php` | 14 | Ran | Creates `cash_receipt_vouchers` |
| 20 | `2026_12_08_110429_create_cash_receipt_voucher_lines_table.php` | 14 | Ran | Creates `cash_receipt_voucher_lines` |
| 21 | `2026_12_08_125128_create_cash_sales_invoices_table.php` | 15 | Ran | Creates `cash_sales_invoices` |
| 22 | `2026_12_08_125129_create_cash_sales_invoice_lines_table.php` | 15 | Ran | Creates `cash_sales_invoice_lines` |
| 23 | `2026_12_08_133008_create_petty_cash_payment_vouchers_table.php` | 16 | Ran | Creates `petty_cash_payment_vouchers` |
| 24 | `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table.php` | — | **Pending** | **DISCREPANCY** (see below) |

### Critical Discrepancy: `petty_cash_payment_voucher_lines`
- `php artisan migrate:status` reports migration #24 as **Pending** (`migrations` table has `23` rows).
- Live MySQL inspection confirms table `petty_cash_payment_voucher_lines` **already exists** with `1` row, **but lacks**:
  - Unique composite index `pcpv_lines_voucher_line_unique` on `(petty_cash_payment_voucher_id, line_number)`
  - Index on `account_id`
  - Foreign key `petty_cash_payment_voucher_lines_petty_cash_payment_voucher_id_foreign` (`CASCADE`)
  - Foreign key `petty_cash_payment_voucher_lines_account_id_foreign` (`RESTRICT`)
- **Cause:** MySQL DDL statements (`CREATE TABLE` / `ALTER TABLE ADD CONSTRAINT`) are not transactional; the migration failed mid-execution (likely due to identifier length or constraint failure on an earlier attempt), leaving the table without indexes/FKs and without a row in `migrations`.
- **Operational Impact:** Running `php artisan migrate` on the existing DB fails with `Base table or view already exists`. On a **fresh** DB (e.g., SQLite in tests), all 24 migrations run cleanly.

---

## 2. Live Table Row Counts (Snapshot on `2026-12-09`)

| Table | Live Rows | Table | Live Rows |
| :--- | :-: | :--- | :-: |
| `accounts` | 19 | `cash_receipt_vouchers` | 1 |
| `journal_entries` | 17 | `cash_receipt_voucher_lines` | 1 |
| `journal_entry_lines` | 35 | `cash_sales_invoices` | 1 |
| `payment_vouchers` | 4 | `cash_sales_invoice_lines` | 1 |
| `payment_voucher_lines` | 4 | `petty_cash_payment_vouchers` | 1 |
| `cash_payment_vouchers` | 1 | `petty_cash_payment_voucher_lines` | 1 |
| `cash_payment_voucher_lines` | 2 | `users` | 2 |
| `journal_vouchers` | 1 | `sessions` | 3 |
| `journal_voucher_lines` | 2 | `migrations` | 23 |
| `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` | 0 | **Total Tables** | **24** |

---

## 3. Accounting Tables Dictionary

### 3.1 `accounts`
Chart of Accounts hierarchical tree.

| Column | Type | Null | Default | Key / Constraints | References |
| :--- | :--- | :-: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | NO | auto_inc | `PRIMARY` | — |
| `code` | `varchar(30)` | NO | — | `UNIQUE` (`accounts_code_unique`) | — |
| `name` | `varchar(150)` | NO | — | — | — |
| `type` | `enum('asset','liability','equity','revenue','expense')` | NO | — | Index (`accounts_type_is_active_index`) | — |
| `description` | `text` | YES | `NULL` | — | — |
| `parent_id` | `bigint unsigned` | YES | `NULL` | `INDEX`, FK (`RESTRICT`) | `accounts(id)` |
| `is_group` | `tinyint(1)` | NO | `1` | — | — |
| `is_active` | `tinyint(1)` | NO | `1` | Composite index (`type`, `is_active`) | — |
| `created_at` / `updated_at` | `timestamp` | YES | `NULL` | — | — |

### 3.2 `journal_entries`
Central double-entry accounting ledger header.

| Column | Type | Null | Default | Key / Constraints | References |
| :--- | :--- | :-: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | NO | auto_inc | `PRIMARY` | — |
| `entry_number` | `varchar(30)` | NO | — | `UNIQUE` (`journal_entries_entry_number_unique`) | — |
| `entry_date` | `date` | NO | — | Composite index (`entry_date`, `status`) | — |
| `reference` | `varchar(100)` | YES | `NULL` | — | — |
| `reference_number` | `varchar(50)` | YES | `NULL` | `INDEX` (`journal_entries_reference_number_index`) | — |
| `description` | `text` | YES | `NULL` | — | — |
| `status` | `varchar(20)` | NO | `'draft'` | `INDEX` (`journal_entries_status_index`) | — |
| `total_debit` | `decimal(20,2)` | NO | `0.00` | — | — |
| `total_credit` | `decimal(20,2)` | NO | `0.00` | — | — |
| `created_by` | `bigint unsigned` | NO | — | `INDEX`, FK (`RESTRICT`) | `users(id)` |
| `posted_by` | `bigint unsigned` | YES | `NULL` | `INDEX`, FK (`RESTRICT`) | `users(id)` |
| `posted_at` | `timestamp` | YES | `NULL` | — | — |
| `reverses_entry_id` | `bigint unsigned` | YES | `NULL` | `UNIQUE`, FK (`RESTRICT`) | `journal_entries(id)` |
| `created_at` / `updated_at` | `timestamp` | YES | `NULL` | — | — |

### 3.3 `journal_entry_lines`
Debit/credit lines belonging to a `journal_entries` header.

| Column | Type | Null | Default | Key / Constraints | References |
| :--- | :--- | :-: | :--- | :--- | :--- |
| `id` | `bigint unsigned` | NO | auto_inc | `PRIMARY` | — |
| `journal_entry_id` | `bigint unsigned` | NO | — | Unique (`journal_entry_id`, `line_number`), FK (`CASCADE`) | `journal_entries(id)` |
| `line_number` | `int unsigned` | NO | — | Unique with `journal_entry_id` | — |
| `account_id` | `bigint unsigned` | NO | — | `INDEX`, FK (`RESTRICT`) | `accounts(id)` |
| `description` | `text` | YES | `NULL` | — | — |
| `debit` | `decimal(20,2)` | NO | `0.00` | — | — |
| `credit` | `decimal(20,2)` | NO | `0.00` | — | — |
| `created_at` / `updated_at` | `timestamp` | YES | `NULL` | — | — |

### 3.4 `payment_vouchers` & `payment_voucher_lines`
Bank/cheque disbursement vouchers. *(Note: `payment_vouchers` columns were added via `2026_12_07_140057_add_payment_voucher_fields`, so `created_at`/`updated_at` appear right after `id` in MySQL.)*

**`payment_vouchers`:**
- `id` (`bigint unsigned`, PK), `created_at` (`timestamp`), `updated_at` (`timestamp`), `voucher_number` (`varchar(30)`, `UNIQUE`), `voucher_date` (`date`, composite index with `status`), `payee_name` (`varchar(150)`), `reference_number` (`varchar(50)`, nullable), `bank_account_id` (`bigint unsigned`, FK -> `accounts.id` `RESTRICT`), `payment_method` (`varchar(30)`, default `'bank_transfer'`), `narration` (`text`, nullable), `status` (`varchar(20)`, default `'draft'`, `INDEX`), `journal_entry_id` (`bigint unsigned`, nullable, `UNIQUE`, FK -> `journal_entries.id` `RESTRICT`), `created_by` (`bigint unsigned`, FK -> `users.id` `RESTRICT`), `posted_by` (`bigint unsigned`, nullable, FK -> `users.id` `RESTRICT`), `posted_at` (`timestamp`, nullable).

**`payment_voucher_lines`:**
- `id` (`bigint unsigned`, PK), `payment_voucher_id` (`bigint unsigned`, FK -> `payment_vouchers.id` `CASCADE`), `line_number` (`int unsigned`), `account_id` (`bigint unsigned`, `INDEX`, FK -> `accounts.id` `RESTRICT`), `description` (`text`, nullable), `amount` (`decimal(20,2)`), `created_at`, `updated_at`.
- Unique index on `(payment_voucher_id, line_number)`.

### 3.5 `cash_payment_vouchers` & `cash_payment_voucher_lines`
Direct cash payment vouchers.
- **`cash_payment_vouchers`:** Same structure as `payment_vouchers` except `cash_account_id` (FK -> `accounts.id` `RESTRICT`) and `payment_method` default `'cash'`.
- **`cash_payment_voucher_lines`:** `id`, `cash_payment_voucher_id` (FK -> `cash_payment_vouchers.id` `CASCADE`), `line_number`, `account_id` (FK -> `accounts.id` `RESTRICT`), `description`, `amount` (`decimal(20,2)`), timestamps. Unique index `cpv_lines_voucher_line_unique` on `(cash_payment_voucher_id, line_number)`.

### 3.6 `journal_vouchers` & `journal_voucher_lines`
General adjustment/multi-line voucher wrapper around `journal_entries`.
- **`journal_vouchers`:** `id`, `voucher_number` (`varchar(30)`, `UNIQUE`), `voucher_date` (`date`, indexed with `status`), `reference_number` (`varchar(50)`, nullable), `narration` (`text`, nullable), `status` (`varchar(20)`, default `'draft'`, `INDEX`), `journal_entry_id` (`bigint unsigned`, nullable, `UNIQUE`, FK -> `journal_entries.id` `RESTRICT`), `created_by` (FK -> `users.id`), `posted_by` (nullable FK -> `users.id`), `posted_at` (nullable), timestamps.
- **`journal_voucher_lines`:** `id`, `journal_voucher_id` (FK -> `journal_vouchers.id` `CASCADE`), `line_number`, `account_id` (FK -> `accounts.id` `RESTRICT`), `description`, `debit` (`decimal(20,2)`, default `0.00`), `credit` (`decimal(20,2)`, default `0.00`), timestamps. Unique index `jv_lines_voucher_line_unique` on `(journal_voucher_id, line_number)`.

### 3.7 `cash_receipt_vouchers` & `cash_receipt_voucher_lines`
Cash/bank receipt vouchers.
- **`cash_receipt_vouchers`:** `id`, `voucher_number` (`varchar(30)`, `UNIQUE`), `voucher_date` (`date`, indexed with `status`), `received_from` (`varchar(150)`), `reference_number` (`varchar(50)`, nullable), `receiving_account_id` (FK -> `accounts.id` `RESTRICT`), `payment_method` (`varchar(30)`, default `'cash'`), `narration` (`text`, nullable), `status` (`varchar(20)`, default `'draft'`, `INDEX`), `journal_entry_id` (nullable `UNIQUE` FK -> `journal_entries.id` `RESTRICT`), `created_by`, `posted_by`, `posted_at`, timestamps.
- **`cash_receipt_voucher_lines`:** `id`, `cash_receipt_voucher_id` (FK -> `cash_receipt_vouchers.id` `CASCADE`), `line_number`, `account_id` (FK -> `accounts.id` `RESTRICT`), `description`, `amount` (`decimal(20,2)`), timestamps. Unique index `crv_lines_voucher_line_unique` on `(cash_receipt_voucher_id, line_number)`.

### 3.8 `cash_sales_invoices` & `cash_sales_invoice_lines`
Cash sales invoices (revenue receipt without inventory/COGS).
- **`cash_sales_invoices`:** `id`, `invoice_number` (`varchar(30)`, `UNIQUE`), `invoice_date` (`date`, indexed with `status`), `customer_name` (`varchar(150)`), `reference_number` (`varchar(50)`, nullable), `receiving_account_id` (FK -> `accounts.id` `RESTRICT`), `payment_method` (`varchar(30)`, default `'cash'`), `narration` (`text`, nullable), `status` (`varchar(20)`, default `'draft'`, `INDEX`), `journal_entry_id` (nullable `UNIQUE` FK -> `journal_entries.id` `RESTRICT`), `created_by`, `posted_by`, `posted_at`, timestamps.
- **`cash_sales_invoice_lines`:** `id`, `cash_sales_invoice_id` (FK -> `cash_sales_invoices.id` `CASCADE`), `line_number`, `account_id` (FK -> `accounts.id` `RESTRICT`), `description`, `amount` (`decimal(20,2)`), timestamps. Unique index `csi_lines_invoice_line_unique` on `(cash_sales_invoice_id, line_number)`.

### 3.9 `petty_cash_payment_vouchers` & `petty_cash_payment_voucher_lines`
Petty cash expense disbursements.
- **`petty_cash_payment_vouchers`:** `id`, `voucher_number` (`varchar(30)`, `UNIQUE`), `voucher_date` (`date`, indexed with `status`), `payee_name` (`varchar(150)`), `reference_number` (`varchar(50)`, nullable), `petty_cash_account_id` (FK -> `accounts.id` `RESTRICT`), `narration` (`text`, nullable), `status` (`varchar(20)`, default `'draft'`, `INDEX`), `journal_entry_id` (nullable `UNIQUE` FK -> `journal_entries.id` `RESTRICT`), `created_by`, `posted_by`, `posted_at`, timestamps.
- **`petty_cash_payment_voucher_lines`:**
  - *Migration definition:* `id`, `petty_cash_payment_voucher_id` (FK `CASCADE`), `line_number` (`int unsigned`), `account_id` (FK `RESTRICT`, `INDEX`), `description` (`text`, nullable), `amount` (`decimal(20,2)`), timestamps, unique `pcpv_lines_voucher_line_unique`.
  - *Live MySQL state:* Columns match (`id`, `petty_cash_payment_voucher_id`, `line_number`, `account_id`, `description`, `amount`, `created_at`, `updated_at`), **but `PRIMARY` is the only index and `foreign_keys` is empty (`[]`).**

---

## 4. Authentication & Framework Tables

- **`users`:** `id`, `name`, `email` (`UNIQUE`), `email_verified_at` (nullable), `password`, `two_factor_secret` (`text`, nullable), `two_factor_recovery_codes` (`text`, nullable), `two_factor_confirmed_at` (`timestamp`, nullable), `remember_token` (`varchar(100)`, nullable), `created_at`, `updated_at`.
- **`password_reset_tokens`:** `email` (`PRIMARY`), `token`, `created_at`.
- **`sessions`:** `id` (`PRIMARY`), `user_id` (`INDEX`), `ip_address` (`varchar(45)`), `user_agent` (`text`), `payload` (`longtext`), `last_activity` (`int`, `INDEX`).
- **`cache` / `cache_locks`:** `key` (`PRIMARY`), `value`/`owner`, `expiration` (`bigint`, `INDEX`).
- **`jobs` / `job_batches` / `failed_jobs`:** Standard Laravel queue tables.
- **`migrations`:** `id` (`PRIMARY`), `migration` (`varchar(255)`), `batch` (`int`).

---

<a id="section-06"></a>

# 06 — Accounting Architecture & Double-Entry Design

## 1. Core Accounting Model

MiniBiz ERP implements a **classic double-entry general ledger** centered on `JournalEntry` and `JournalEntryLine`. Every financial impact—whether entered directly as a Journal Entry or originating from one of the six voucher/invoice documents—must flow into `journal_entries` + `journal_entry_lines` through `App\Services\Accounting\JournalEntryService`.

```
  ┌─────────────────────────────────────────────────────────────────────┐
  │                        Source Documents                             │
  │  • Payment Voucher (PV)            • Cash Receipt Voucher (CRV)     │
  │  • Cash Payment Voucher (CPV)      • Cash Sales Invoice (CSI)       │
  │  • Petty Cash Payment (PCPV)       • Journal Voucher (JV)           │
  └───────────────────────────────┬─────────────────────────────────────┘
                                  │  Document Service::post()
                                  │  (translates doc lines -> balanced Dr/Cr lines)
                                  ▼
  ┌─────────────────────────────────────────────────────────────────────┐
  │            JournalEntryService (Central Posting Engine)             │
  │   create() -> validates active ledger accounts & Dr == Cr -> draft  │
  │   post()   -> locks JE & lines -> validates -> status = 'posted'    │
  │   reverse()-> creates counter-entry -> auto-posts reversal          │
  └───────────────────────────────┬─────────────────────────────────────┘
                                  │  writes inside DB::transaction()
                                  ▼
  ┌─────────────────────────────────────────────────────────────────────┐
  │              journal_entries  +  journal_entry_lines                │
  │      (Immutable after status = 'posted' via Eloquent booted())      │
  └───────────────────┬─────────────────────────────┬───────────────────┘
                      │ status = 'posted'           │ status = 'posted'
                      ▼                             ▼
             ┌─────────────────┐           ┌─────────────────┐
             │ General Ledger  │           │  Trial Balance  │
             │ Running Balance │           │ As-of-Date Net  │
             └─────────────────┘           └─────────────────┘
```

---

## 2. Why `JournalEntryService` Is the Central Posting Engine

1. **Single Validation Gate:** `JournalEntryService::create()` and `JournalEntryService::post()` enforce that every line references an active (`is_active = true`), non-group (`is_group = false`) account, that each line carries strictly either a debit or credit (`> 0`), that at least two lines exist, and that `round($totalDebit, 2) === round($totalCredit, 2)`.
2. **Unified Subledger-to-GL Link:** Every voucher table holds a unique nullable `journal_entry_id` foreign key pointing to `journal_entries.id`. Once posted, the voucher links 1:1 to its posted `JournalEntry`.
3. **Concurrency Control:** Both `JournalEntryService::post()` and every voucher `Service::post()` acquire pessimistic row locks (`lockForUpdate()`) inside `DB::transaction()`, preventing double-posting of the same document.
4. **Report Purity:** `GeneralLedgerController` and `TrialBalanceController` query **only** `journal_entries` (`status = 'posted'`) and `journal_entry_lines`. Draft vouchers and draft journal entries never pollute financial statements.

---

## 3. Account Classification, Hierarchy & Normal Balances

Accounts are stored in `accounts` with five `enum` types:

| Account Type | Normal Balance | Movement Sign in `GeneralLedgerController` | `TrialBalanceController` Net Treatment |
| :--- | :--- | :--- | :--- |
| `asset` | Debit | `+ Debit - Credit` | `net = debit - credit` (>0 -> Debit col, <0 -> Credit col) |
| `expense` | Debit | `+ Debit - Credit` | `net = debit - credit` |
| `liability` | Credit | `+ Credit - Debit` | `net = debit - credit` (<0 -> Credit col) |
| `equity` | Credit | `+ Credit - Debit` | `net = debit - credit` (<0 -> Credit col) |
| `revenue` | Credit | `+ Credit - Debit` | `net = debit - credit` (<0 -> Credit col) |

### Group Accounts vs. Ledger Accounts
- **Group (`is_group = true`):** Organizational parent nodes in the COA tree. Cannot be used in `JournalEntryLine` or any voucher line. `AccountService::create()` and `AccountImportService` enforce that parent accounts must be active group accounts of the **same `type`** as the child.
- **Ledger (`is_group = false`):** Postable leaf accounts used in transactions, General Ledger, and Trial Balance.

---

## 4. Voucher-to-Journal Entry Posting Matrix

| Source Document | Primary Header Account | Line Accounts Allowed | Resulting Debit Lines | Resulting Credit Lines |
| :--- | :--- | :--- | :--- | :--- |
| **Payment Voucher (PV)** | `bank_account_id` (Active Asset Ledger) | Any Active Ledger (`!= bank_account_id`) | Each PV line (`amount`) | `bank_account_id` (`SUM(lines.amount)`) |
| **Cash Payment Voucher (CPV)** | `cash_account_id` (Active Asset Ledger) | Any Active Ledger (`!= cash_account_id`) | Each CPV line (`amount`) | `cash_account_id` (`SUM(lines.amount)`) |
| **Petty Cash Payment (PCPV)** | `petty_cash_account_id` (Active Asset Ledger) | Active **Expense** Ledger (`!= petty_cash_account_id`) | Each PCPV line (`amount`) | `petty_cash_account_id` (`SUM(lines.amount)`) |
| **Cash Receipt Voucher (CRV)** | `receiving_account_id` (Active Asset Ledger) | Any Active Ledger (`!= receiving_account_id`) | `receiving_account_id` (`SUM(lines.amount)`) | Each CRV line (`amount`) |
| **Cash Sales Invoice (CSI)** | `receiving_account_id` (Active Asset Ledger) | Active **Revenue** Ledger (`!= receiving_account_id`) | `receiving_account_id` (`SUM(lines.amount)`) | Each CSI line (`amount`) |
| **Journal Voucher (JV)** | None (multi-line free-form) | Any Active Ledger | Each JV line with `debit > 0` | Each JV line with `credit > 0` |

---

## 5. Journal Entry Lifecycle, Immutability & Reversal

1. **Draft (`status = 'draft'`):** Created via `JournalEntryService::create()` (or generated transiently inside a voucher's `post()` call, which immediately calls `JournalEntryService::post()` in the same transaction).
2. **Posted (`status = 'posted'`):** Sets `posted_by`, `posted_at`, and finalized `total_debit` / `total_credit`.
3. **Immutability Enforcement:**
   - `JournalEntry::booted()` throws `\RuntimeException` on `updating` if `$entry->getOriginal('status') === 'posted'`, and on `deleting` if `$entry->status === 'posted'`.
   - `JournalEntryLine::booted()` calls `ensureParentIsDraft()` on `creating`, `updating`, and `deleting`, throwing `RuntimeException` if parent `journal_entries.status !== 'draft'`.
4. **Reversal (`JournalEntryService::reverse()`):**
   - Only `posted` entries can be reversed, and only once (enforced by checking `reverses_entry_id` existence + `UNIQUE` DB constraint on `reverses_entry_id`).
   - Creates a new `JournalEntry` dated `now()->toDateString()` (`entry_number` prefixed `JE-REV-`), swaps `debit` and `credit` on every line (`description` prefixed `'Reversal: '`), sets `reverses_entry_id`, and automatically posts it.

---

## 6. General Ledger & Trial Balance Calculations

### General Ledger (`GeneralLedgerController::index`)
- Filters active ledger accounts (`is_active = true`, `is_group = false`).
- When `account_id` is supplied:
  - **Opening Balance:** If `start_date` is set, sums `debit` and `credit` of all `posted` lines for that account strictly prior to `start_date` (`entry_date < startDate`), using normal-balance polarity (`debit - credit` for `asset`/`expense`; `credit - debit` otherwise).
  - **Transactions & Running Balance:** Queries `posted` lines between `start_date` and `end_date` inclusive, sorts in PHP by `entry_date`, and accumulates `$runningBalance += $movement` per line.
  - **Closing Balance:** Final `$runningBalance` formatted to 2 decimal places.

### Trial Balance (`TrialBalanceController::index`)
- Accepts `as_of_date` (defaults to today).
- Queries `journal_entry_lines` joined to `journal_entries` where `status = 'posted'` and `entry_date <= $asOfDate`, grouped by `account_id`.
- For each active ledger account, computes `$netBalance = round($debit - $credit, 2)`:
  - `debit = max($netBalance, 0)`
  - `credit = max(-$netBalance, 0)`
- Reports `isBalanced = (round($totalDebit, 2) === round($totalCredit, 2))`.

---

## 7. Precision, Transactions, and Reference Numbers

- **Database Storage:** Monetary columns use `DECIMAL(20,2)` (`decimal:2` Eloquent cast).
- **Arithmetic Split:**
  - `PV`, `CPV`, `CRV`, `CSI`, `PCPV` services use `bcadd()` / `bccomp()` with scale `2` (`bcmath` extension).
  - `JournalEntryService`, `JournalVoucherService`, `GeneralLedgerController`, and `TrialBalanceController` use PHP `(float)` + `round(..., 2)`.
- **Transactions & Rollback:** Every create/post/reverse/import operation executes inside `DB::transaction()`. Any `ValidationException` or DB exception rolls back both the voucher and any generated `JournalEntry`.
- **Reference Number Handling:** `2026_12_07_084523` added `reference_number` (`varchar(50)`, indexed) alongside `reference` (`varchar(100)`). When vouchers post, `reference` stores the internal voucher/invoice number (e.g., `PV-202612-...`) and `reference_number` stores the external user-entered reference (e.g., check/receipt number).
- **Document Number Generation:** Currently generated via prefix + `YYYYMM` + `strtoupper(uniqid())` (`JE-`, `JE-REV-`, `PV-`, `CPV-`, `JV-`, `CRV-`, `CSI-`, `PCPV-`).

---

<a id="section-07"></a>

# 07 — Detailed Accounting Modules Audit

This document audits all **10 Accounting modules** (plus Chart of Accounts CSV Import) based on direct inspection of migrations, models, requests, services, controllers, routes, Vue pages, and tests.

---

## 1. Chart of Accounts (COA) + CSV Import

- **Business / Accounting Purpose:** Defines the hierarchical classification of Assets, Liabilities, Equity, Revenue, and Expenses; distinguishes organizational Group nodes from postable Ledger accounts.
- **Tables & Migrations:** `accounts` (`2026_12_02_111003_create_accounts_table.php`). Live DB: `19` rows.
- **Models:** `Account` (`parent()`, `children()`).
- **Requests:** `StoreAccountRequest` (unique `code` max 30, `name` max 150, `type` in 5 enum values, `parent_id`, `is_group`, `is_active`), `ImportAccountsRequest` (`file` required CSV/TXT <= 5 MB).
- **Services:**
  - `AccountService`: `getAll()`, `create()` (verifies parent exists, `is_group`, `is_active`, and matching `type`), `find()`, `update()`, `delete()`, `getTree()` (builds nested collection in memory).
  - `AccountImportService`: `import()` parses UTF-8 BOM CSV, validates strict 7-column header (`code,name,type,parent_code,is_group,is_active,description`), topologically resolves parent-child order across passes, and inserts atomically inside `DB::transaction()`.
- **Controllers & Routes:** `AccountController` (`accounts.index`, `accounts.store`), `AccountImportController` (`accounts.import-template`, `accounts.import`).
- **Frontend:** `resources/js/pages/Accounting/Accounts/Index.vue`, `resources/js/components/Accounting/AccountTree.vue` (DrongoERP KPI strip, search/type filter, expand/collapse tree, `Add Account` modal, `Import CSV` modal).
- **Limitations:** No UI/routes for editing or deleting accounts (`AccountService::update`/`delete` exist in service only). CSV Import UI uses `window.alert()`.
- **Verification Status:**
  - Listing & manual creation: **Tested & Confirmed** (`AccountingModuleTest`).
  - CSV template download & CSV import: **Implemented, Not Tested** via automated suite.

---

## 2. Journal Entries

- **Business / Accounting Purpose:** Core general-journal transactions recording balanced multi-line debit/credit postings and supporting full reversal of posted entries.
- **Tables & Migrations:** `journal_entries`, `journal_entry_lines` (`2026_12_03_140934`, `2026_12_03_141013`, `2026_12_04_114718`, `2026_12_07_084523`). Live DB: `17` entries, `35` lines.
- **Models:** `JournalEntry` (`lines`, `creator`, `poster`, `reversedEntry`, `reversal`, `booted()` immutability), `JournalEntryLine` (`journalEntry`, `account`, `booted()` draft-parent guard).
- **Requests:** `StoreJournalEntryRequest` (min 2 lines, rejects lines with both debit & credit > 0 or both <= 0).
- **Service:** `JournalEntryService`: `create()`, `post()` (locks entry, re-validates active ledger accounts & balance), `reverse()` (locks original, prevents duplicate reversal, swaps Dr/Cr, auto-posts `JE-REV-*`).
- **Controller & Routes:** `JournalEntryController` (`index`, `create`, `store`, `show`, `post`, `reverse`).
- **Frontend:** `Accounting/JournalEntries/{Index,Create,Show}.vue` (DrongoERP design system + filter drawer + reverse confirmation modal).
- **Limitations:** Uses `uniqid()` numbering and `(float)` arithmetic; no `edit`/`update`/`delete` UI for drafts.
- **Verification Status:** **Tested & Confirmed** (`AccountingModuleTest` covers index, create, store, show, post, reverse).

---

## 3. General Ledger

- **Business / Accounting Purpose:** Account-level statement displaying opening balance, chronological posted transactions, running balance, and closing balance.
- **Tables:** Reads `accounts`, `journal_entries` (`status = 'posted'`), `journal_entry_lines`.
- **Controller & Route:** `GeneralLedgerController@index` (`GET /general-ledger`, `general-ledger.index`).
- **Frontend:** `Accounting/GeneralLedger/Index.vue` (Account selector, start/end date filter bar + slide-over `DrongoFilterDrawer`, KPI strip, clickable `entry_number` links to `/journal-entries/{id}`).
- **Limitations:** Excludes inactive accounts (`is_active = true` filter); PHP-level `sortBy(entry_date)` has no tie-breaker for same-day entries; uses `(float)` arithmetic.
- **Verification Status:** **Tested & Confirmed** (`AccountingModuleTest` verifies opening/closing balances, date filters, and `journal_entry_id` payload).

---

## 4. Trial Balance

- **Business / Accounting Purpose:** Verifies mathematical equality of total debits and total credits across ledger accounts as of a specified date.
- **Tables:** Aggregates `journal_entry_lines` joined to `journal_entries` (`status = 'posted'`, `entry_date <= as_of_date`) for active ledger `accounts`.
- **Controller & Route:** `TrialBalanceController@index` (`GET /trial-balance`, `trial-balance.index`).
- **Frontend:** `Accounting/TrialBalance/Index.vue` (centered As-of Date picker, Balanced/Unbalanced KPI strip, searchable/type-filterable table with `TOTAL` footer).
- **Limitations:** Filters `Account::where('is_active', true)` — deactivating an account with prior posted entries will omit its balance and can cause the Trial Balance to report unbalanced; uses `(float)` arithmetic.
- **Verification Status:** **Tested & Confirmed** (`AccountingModuleTest` verifies date filtering, balanced totals, and zeroing after reversal).

---

## 5. Payment Voucher (PV)

- **Business / Accounting Purpose:** Records non-cash / bank payments (`bank_transfer`, `cheque`, `other`) to a payee from a bank asset ledger account.
- **Tables & Migrations:** `payment_vouchers`, `payment_voucher_lines` (`2026_12_07_090932`, `090933`, `132736`, `135601`, `140057`). Live DB: `4` vouchers, `4` lines.
- **Models:** `PaymentVoucher`, `PaymentVoucherLine`.
- **Request:** `StorePaymentVoucherRequest` (validates active Asset ledger `bank_account_id`, `payment_method` in `bank_transfer|cheque|other`, min 1 line, `amount > 0` decimal `0,2`, prohibits `bank_account_id` in lines).
- **Service:** `PaymentVoucherService`: `create()` (`PV-YYYYMM-UNIQID` draft), `post()` (locks voucher, sums with `bcadd`, posts JE: **Dr** line accounts, **Cr** `bank_account_id`, links `journal_entry_id`).
- **Controller & Routes:** `PaymentVoucherController` (`payment-vouchers.{index,create,store,show,post}`).
- **Frontend:** `Accounting/PaymentVouchers/{Index,Create,Show}.vue` (older Tailwind `bg-white` styling; no `Drongo*` components).
- **Limitations:** No edit/delete/reversal; `Index()` does not load `withSum('lines', 'amount')`; uses `uniqid()`.
- **Verification Status:** **Implemented, Not Tested** via automated tests (4 sample records observed in live DB).

---

## 6. Cash Payment Voucher (CPV)

- **Business / Accounting Purpose:** Records direct cash disbursements (`cash`, `other`) to a payee from a cash asset ledger account.
- **Tables & Migrations:** `cash_payment_vouchers`, `cash_payment_voucher_lines` (`2026_12_07_115659`, `115700`). Live DB: `1` voucher, `2` lines.
- **Models:** `CashPaymentVoucher`, `CashPaymentVoucherLine`.
- **Request:** `StoreCashPaymentVoucherRequest` (active Asset ledger `cash_account_id`, `payment_method` in `cash|other`, min 1 line, `amount > 0`).
- **Service:** `CashPaymentVoucherService`: `create()` (`CPV-YYYYMM-UNIQID`), `post()` (uses `bcadd`, posts JE: **Dr** line accounts, **Cr** `cash_account_id`).
- **Controller & Routes:** `CashPaymentVoucherController` (`cash-payment-vouchers.{index,create,store,show,post}`).
- **Frontend:** `Accounting/CashPaymentVouchers/{Index,Create,Show}.vue` (older Tailwind `bg-white` styling).
- **Limitations:** No edit/delete/reversal; `uniqid()` numbering; inconsistent styling.
- **Verification Status:** **Implemented, Not Tested** via automated tests (1 sample record in live DB).

---

## 7. Journal Voucher (JV)

- **Business / Accounting Purpose:** Structured adjustment voucher supporting arbitrary multi-line debit/credit entries before posting to the General Ledger.
- **Tables & Migrations:** `journal_vouchers`, `journal_voucher_lines` (`2026_12_08_083705`, `083715`). Live DB: `1` voucher, `2` lines.
- **Models:** `JournalVoucher`, `JournalVoucherLine`.
- **Request:** `StoreJournalVoucherRequest` (min 2 lines, mutually exclusive `debit`/`credit > 0`, decimal `0,2`).
- **Service:** `JournalVoucherService`: `create()` (`JV-YYYYMM-UNIQID` — note: `create()` does not check Dr == Cr; `post()` enforces `round($totalDebit, 2) === round($totalCredit, 2)` before calling `JournalEntryService`).
- **Controller & Routes:** `JournalVoucherController` (`journal-vouchers.{index,create,store,show,post}`, supports `search` & `status` query filters).
- **Frontend:** `Accounting/JournalVouchers/{Index,Create,Show}.vue` (uses `Drongo*` components cleanly).
- **Limitations:** Draft JVs can be saved unbalanced and fail only on post; uses `(float)` + `round` instead of `bcmath`; no edit/delete/reversal.
- **Verification Status:** **Implemented, Not Tested** via automated tests (1 sample record in live DB).

---

## 8. Cash Receipt Voucher (CRV)

- **Business / Accounting Purpose:** Records money received from customers/parties into a cash or bank asset ledger account.
- **Tables & Migrations:** `cash_receipt_vouchers`, `cash_receipt_voucher_lines` (`2026_12_08_110424`, `110429`). Live DB: `1` voucher, `1` line.
- **Models:** `CashReceiptVoucher`, `CashReceiptVoucherLine`.
- **Request:** `StoreCashReceiptVoucherRequest` (active Asset ledger `receiving_account_id`, `payment_method` in `cash|bank_transfer|cheque|other`, min 1 line, `amount > 0`).
- **Service:** `CashReceiptVoucherService`: `create()` (`CRV-YYYYMM-UNIQID`), `post()` (uses `bcadd`/`bccomp`, posts JE: **Dr** `receiving_account_id`, **Cr** line accounts).
- **Controller & Routes:** `CashReceiptVoucherController` (`cash-receipt-vouchers.{index,create,store,show,post}`, supports `search` & `status` query filters).
- **Frontend:** `Accounting/CashReceiptVouchers/{Index,Create,Show}.vue`.
- **Limitations:** **All 3 Vue pages wrap in `<AppLayout>` causing duplicate layout** with `app.ts`; no edit/delete/reversal.
- **Verification Status:** **Implemented, Not Tested** via automated tests (1 sample record in live DB).

---

## 9. Cash Sales Invoice (CSI)

- **Business / Accounting Purpose:** Records immediate cash/bank sales to a customer and posts revenue recognition directly to the GL.
- **Tables & Migrations:** `cash_sales_invoices`, `cash_sales_invoice_lines` (`2026_12_08_125128`, `125129`). Live DB: `1` invoice, `1` line.
- **Models:** `CashSalesInvoice`, `CashSalesInvoiceLine`.
- **Request:** `StoreCashSalesInvoiceRequest` (active Asset ledger `receiving_account_id`, lines restricted strictly to `type = 'revenue'` active ledger accounts, `amount > 0`).
- **Service:** `CashSalesInvoiceService`: `create()` (`CSI-YYYYMM-UNIQID`), `post()` (uses `bcadd`/`bccomp`, posts JE: **Dr** `receiving_account_id`, **Cr** revenue line accounts).
- **Controller & Routes:** `CashSalesInvoiceController` (`cash-sales-invoices.{index,create,store,show,post}`, supports `search` & `status` filters).
- **Frontend:** `Accounting/CashSalesInvoices/{Index,Create,Show}.vue`.
- **Limitations:** **All 3 Vue pages wrap in `<AppLayout>` (duplicate layout)**; no VAT/sales tax lines; no inventory/COGS entries; no customer master table (free-text `customer_name`).
- **Verification Status:** **Implemented, Not Tested** via automated tests (1 sample record in live DB).

---

## 10. Petty Cash Payment Voucher (PCPV)

- **Business / Accounting Purpose:** Records small operational expenses paid from a designated petty cash asset account.
- **Tables & Migrations:** `petty_cash_payment_vouchers`, `petty_cash_payment_voucher_lines` (`2026_12_08_133008`, `133009`). Live DB: `1` voucher, `1` line.
- **Models:** `PettyCashPaymentVoucher`, `PettyCashPaymentVoucherLine`.
- **Request:** `StorePettyCashPaymentVoucherRequest` (active Asset ledger `petty_cash_account_id`, lines restricted strictly to `type = 'expense'` active ledger accounts, `amount > 0`).
- **Service:** `PettyCashPaymentVoucherService`: `create()` (`PCPV-YYYYMM-UNIQID`), `post()` (uses `bcadd`/`bccomp`, posts JE: **Dr** expense line accounts, **Cr** `petty_cash_account_id`).
- **Controller & Routes:** `PettyCashPaymentVoucherController` (`petty-cash-payment-vouchers.{index,create,store,show,post}`, supports `search` & `status` filters).
- **Frontend:** `Accounting/PettyCashPaymentVouchers/{Index,Create,Show}.vue`.
- **Limitations:** **Pending migration #24** (`petty_cash_payment_voucher_lines` exists in MySQL without unique index or foreign keys); **all 3 Vue pages wrap in `<AppLayout>` (duplicate layout)**; no petty cash replenishment workflow or custodian float limit.
- **Verification Status:** **Implemented, Not Tested** via automated tests (1 sample record in live DB).

---

<a id="section-08"></a>

# 08 — Routes & Frontend Navigation

## 1. Complete Application Route Reference

Verified directly from `php artisan route:list --json` and `routes/web.php` / `routes/settings.php`.

### 1.1 Accounting Routes (Middleware: `web`, `auth`, `verified`)

| Method | URI | Route Name | Controller & Action | Vue Page Component |
| :--- | :--- | :--- | :--- | :--- |
| `GET\|HEAD` | `/accounts` | `accounts.index` | `AccountController@index` | `Accounting/Accounts/Index` |
| `POST` | `/accounts` | `accounts.store` | `AccountController@store` | Redirects to `accounts.index` |
| `GET\|HEAD` | `/accounts/import-template` | `accounts.import-template` | `AccountImportController@template` | CSV file download |
| `POST` | `/accounts/import` | `accounts.import` | `AccountImportController@import` | Redirects to `accounts.index` |
| `GET\|HEAD` | `/journal-entries` | `journal-entries.index` | `JournalEntryController@index` | `Accounting/JournalEntries/Index` |
| `GET\|HEAD` | `/journal-entries/create` | `journal-entries.create` | `JournalEntryController@create` | `Accounting/JournalEntries/Create` |
| `POST` | `/journal-entries` | `journal-entries.store` | `JournalEntryController@store` | Redirects to `journal-entries.index` |
| `GET\|HEAD` | `/journal-entries/{journalEntry}` | `journal-entries.show` | `JournalEntryController@show` | `Accounting/JournalEntries/Show` |
| `POST` | `/journal-entries/{journalEntry}/post` | `journal-entries.post` | `JournalEntryController@post` | Redirects to `journal-entries.show` |
| `POST` | `/journal-entries/{journalEntry}/reverse` | `journal-entries.reverse` | `JournalEntryController@reverse` | Redirects to reversal `show` |
| `GET\|HEAD` | `/general-ledger` | `general-ledger.index` | `GeneralLedgerController@index` | `Accounting/GeneralLedger/Index` |
| `GET\|HEAD` | `/trial-balance` | `trial-balance.index` | `TrialBalanceController@index` | `Accounting/TrialBalance/Index` |
| `GET\|HEAD` | `/payment-vouchers` | `payment-vouchers.index` | `PaymentVoucherController@index` | `Accounting/PaymentVouchers/Index` |
| `GET\|HEAD` | `/payment-vouchers/create` | `payment-vouchers.create` | `PaymentVoucherController@create` | `Accounting/PaymentVouchers/Create` |
| `POST` | `/payment-vouchers` | `payment-vouchers.store` | `PaymentVoucherController@store` | Redirects to `payment-vouchers.show` |
| `GET\|HEAD` | `/payment-vouchers/{paymentVoucher}` | `payment-vouchers.show` | `PaymentVoucherController@show` | `Accounting/PaymentVouchers/Show` |
| `POST` | `/payment-vouchers/{paymentVoucher}/post` | `payment-vouchers.post` | `PaymentVoucherController@post` | Redirects to `payment-vouchers.show` |
| `GET\|HEAD` | `/cash-payment-vouchers` | `cash-payment-vouchers.index` | `CashPaymentVoucherController@index` | `Accounting/CashPaymentVouchers/Index` |
| `GET\|HEAD` | `/cash-payment-vouchers/create` | `cash-payment-vouchers.create` | `CashPaymentVoucherController@create` | `Accounting/CashPaymentVouchers/Create` |
| `POST` | `/cash-payment-vouchers` | `cash-payment-vouchers.store` | `CashPaymentVoucherController@store` | Redirects to `cash-payment-vouchers.show` |
| `GET\|HEAD` | `/cash-payment-vouchers/{cashPaymentVoucher}` | `cash-payment-vouchers.show` | `CashPaymentVoucherController@show` | `Accounting/CashPaymentVouchers/Show` |
| `POST` | `/cash-payment-vouchers/{cashPaymentVoucher}/post` | `cash-payment-vouchers.post` | `CashPaymentVoucherController@post` | Redirects to `cash-payment-vouchers.show` |
| `GET\|HEAD` | `/journal-vouchers` | `journal-vouchers.index` | `JournalVoucherController@index` | `Accounting/JournalVouchers/Index` |
| `GET\|HEAD` | `/journal-vouchers/create` | `journal-vouchers.create` | `JournalVoucherController@create` | `Accounting/JournalVouchers/Create` |
| `POST` | `/journal-vouchers` | `journal-vouchers.store` | `JournalVoucherController@store` | Redirects to `journal-vouchers.show` |
| `GET\|HEAD` | `/journal-vouchers/{journalVoucher}` | `journal-vouchers.show` | `JournalVoucherController@show` | `Accounting/JournalVouchers/Show` |
| `POST` | `/journal-vouchers/{journalVoucher}/post` | `journal-vouchers.post` | `JournalVoucherController@post` | Redirects to `journal-vouchers.show` |
| `GET\|HEAD` | `/cash-receipt-vouchers` | `cash-receipt-vouchers.index` | `CashReceiptVoucherController@index` | `Accounting/CashReceiptVouchers/Index` |
| `GET\|HEAD` | `/cash-receipt-vouchers/create` | `cash-receipt-vouchers.create` | `CashReceiptVoucherController@create` | `Accounting/CashReceiptVouchers/Create` |
| `POST` | `/cash-receipt-vouchers` | `cash-receipt-vouchers.store` | `CashReceiptVoucherController@store` | Redirects to `cash-receipt-vouchers.show` |
| `GET\|HEAD` | `/cash-receipt-vouchers/{cashReceiptVoucher}` | `cash-receipt-vouchers.show` | `CashReceiptVoucherController@show` | `Accounting/CashReceiptVouchers/Show` |
| `POST` | `/cash-receipt-vouchers/{cashReceiptVoucher}/post` | `cash-receipt-vouchers.post` | `CashReceiptVoucherController@post` | Redirects to `cash-receipt-vouchers.show` |
| `GET\|HEAD` | `/cash-sales-invoices` | `cash-sales-invoices.index` | `CashSalesInvoiceController@index` | `Accounting/CashSalesInvoices/Index` |
| `GET\|HEAD` | `/cash-sales-invoices/create` | `cash-sales-invoices.create` | `CashSalesInvoiceController@create` | `Accounting/CashSalesInvoices/Create` |
| `POST` | `/cash-sales-invoices` | `cash-sales-invoices.store` | `CashSalesInvoiceController@store` | Redirects to `cash-sales-invoices.show` |
| `GET\|HEAD` | `/cash-sales-invoices/{cashSalesInvoice}` | `cash-sales-invoices.show` | `CashSalesInvoiceController@show` | `Accounting/CashSalesInvoices/Show` |
| `POST` | `/cash-sales-invoices/{cashSalesInvoice}/post` | `cash-sales-invoices.post` | `CashSalesInvoiceController@post` | Redirects to `cash-sales-invoices.show` |
| `GET\|HEAD` | `/petty-cash-payment-vouchers` | `petty-cash-payment-vouchers.index` | `PettyCashPaymentVoucherController@index` | `Accounting/PettyCashPaymentVouchers/Index` |
| `GET\|HEAD` | `/petty-cash-payment-vouchers/create` | `petty-cash-payment-vouchers.create` | `PettyCashPaymentVoucherController@create` | `Accounting/PettyCashPaymentVouchers/Create` |
| `POST` | `/petty-cash-payment-vouchers` | `petty-cash-payment-vouchers.store` | `PettyCashPaymentVoucherController@store` | Redirects to `petty-cash-payment-vouchers.show` |
| `GET\|HEAD` | `/petty-cash-payment-vouchers/{pettyCashPaymentVoucher}` | `petty-cash-payment-vouchers.show` | `PettyCashPaymentVoucherController@show` | `Accounting/PettyCashPaymentVouchers/Show` |
| `POST` | `/petty-cash-payment-vouchers/{pettyCashPaymentVoucher}/post` | `petty-cash-payment-vouchers.post` | `PettyCashPaymentVoucherController@post` | Redirects to `petty-cash-payment-vouchers.show` |

### 1.2 Core, Settings & Auth Routes

- **Public / Workspace:** `GET /` (`home` -> `Welcome`), `GET /dashboard` (`dashboard`, `['web','auth','verified']`), `GET /up` (health check).
- **Settings (`routes/settings.php`):**
  - `ANY /settings` -> redirects to `/settings/profile` (`auth`)
  - `GET /settings/profile` (`profile.edit`), `PATCH /settings/profile` (`profile.update`) (`auth`)
  - `DELETE /settings/profile` (`profile.destroy`) (`auth`, `verified`)
  - `GET /settings/security` (`security.edit`, `password.confirm`), `PUT /settings/password` (`user-password.update`) (`auth`, `verified`)
  - `GET /settings/appearance` (`appearance.edit`) (`auth`, `verified`)
- **Laravel Fortify Auth Routes:** `login`, `login.store`, `logout`, `register`, `register.store`, `password.request`, `password.email`, `password.reset`, `password.update`, `verification.notice`, `verification.verify`, `verification.send`, `two-factor.*`, `password.confirm*`.
- **Dev / Package Routes:** `_boost/browser-logs`, `_inertia/devtools/entries*`, `storage/{path}`.

---

## 2. Frontend Navigation (`AppSidebar.vue` & `AppSidebarHeader.vue`)

### Desktop Navigation (`>= md`)
`resources/js/components/AppSidebar.vue` implements a two-tier DrongoERP navigation shell:
1. **Primary Rail (`120px` fixed left):**
   - `Dashboard` (`/dashboard`)
   - `Accounting` (button; hovering or clicking opens the `220px` flyout panel; highlighted in `#f08109` with left `3.5px` orange indicator when `currentUrl` starts with any `accountingSubItems` `matchPrefix`)
   - `Settings` (`/settings/profile`)
2. **Accounting Secondary Flyout (`220px` at `left: 120px`):**
   Ordered list of `accountingSubItems` defined in `AppSidebar.vue`:
   1. `Chart of Accounts` (`/accounts`)
   2. `Journal Voucher` (`/journal-vouchers`)
   3. `Journal Entries` (`/journal-entries`)
   4. `Payment Voucher` (`/payment-vouchers`)
   5. `Cash Payment Voucher` (`/cash-payment-vouchers`)
   6. `Cash Receipt Voucher` (`/cash-receipt-vouchers`)
   7. `Cash Sales Invoice` (`/cash-sales-invoices`)
   8. `Petty Cash Payment Voucher` (`/petty-cash-payment-vouchers`)
   9. `General Ledger` (`/general-ledger`)
   10. `Trial Balance` (`/trial-balance`)

### Mobile Navigation (`< md`)
- Clicking the top-left hamburger icon in `AppSidebarHeader.vue` opens a `260px` off-canvas drawer with `Dashboard`, an expandable `Accounting` accordion (default open, listing all 10 accounting links), and `Settings`. Navigation automatically closes the drawer via `router.on('navigate', ...)` in `AppSidebarLayout.vue`.

### Top Header Quick Access (`AppSidebarHeader.vue`)
- **Quick-Add `+` Menu:** Links to `New Journal Entry`, `Chart of Accounts`, and `Trial Balance`.
- **Global Search (`⌘ + K` / `Ctrl + K`):** Searches `Dashboard`, `Chart of Accounts`, `Journal Entries`, `New Journal Entry`, `General Ledger`, `Trial Balance`, and `Profile Settings` *(note: the 6 voucher modules are not yet registered in `searchableLinks` inside `AppSidebarHeader.vue`)*.
- **Header CTA Button:** `+ Journal Entry` -> `/journal-entries/create`.

---

<a id="section-09"></a>

# 09 — Terminal Command History & Reference

> [!IMPORTANT]
> This record strictly separates **A. Commands actually recovered** from local PowerShell history (`C:\dev\mini-biz-erp-powershell-history.txt` / PSReadLine `ConsoleHost_history.txt`), **B. Commands inferred** from project files, and **C. Recommended commands** for setting up the project on a new Windows PC. No inferred command is presented as historically executed.

---

## A. Commands Actually Recovered from PowerShell History

**Source:** `C:\dev\mini-biz-erp-powershell-history.txt` (lines `16–144` and `1312–2117`; lines `145–1255` belong to separate Frappe/ERPNext/NexERP directories on the same machine and are excluded). No `.git` history exists because Git was not initialized in `C:\dev\mini-biz-erp`.

### Phase 1 — Initial Project Exploration & Early Accounts Prototype
```powershell
php artisan --version
php artisan about
Get-ChildItem app; Get-ChildItem routes; Get-ChildItem resources\js
php artisan route:list
php artisan migrate
php artisan migrate:status
php artisan make:model Accounting/Account -m
php artisan make:migration add_account_fields_to_accounts_table --table=accounts
php artisan make:controller Accounting/AccountController
php artisan serve
npm run dev
npm run build
```

### Phase 2 — Accounts Rebuild & Cleanup (Lines `1339–1546`)
```powershell
php artisan migrate:rollback --step=2
Remove-Item database\migrations\2026_11_19_082220_create_accounts_table.php
Remove-Item database\migrations\2026_11_20_112952_add_account_fields_to_accounts_table.php
Remove-Item app\Models\Accounting -Force
Remove-Item app\Http\Controllers\Accounting -Force
Remove-Item resources\js\pages\Accounting -Recurse -Force
php artisan make:migration create_accounts_table
php artisan migrate
php artisan make:model Accounting/Account
New-Item -ItemType Directory -Force app\Services\Accounting
php artisan make:request Accounting\StoreAccountRequest
composer dump-autoload
php artisan optimize:clear
php artisan make:controller Accounting/AccountController
php artisan route:list --path=accounts
New-Item -ItemType Directory -Force resources\js\pages\Accounting\Accounts
New-Item -ItemType File -Force resources\js\pages\Accounting\Accounts\Index.vue
New-Item -ItemType File -Force resources\js\components\Accounting\AccountTree.vue
npm run build
```
*(History lines `1418–1425`, `1474–1484` also show checking `Get-Service *mysql*`, `Test-NetConnection 127.0.0.1 -Port 3306`, and launching `C:\xampp\xampp-control.exe`.)*

### Phase 3 — Journal Entries, Reversal, General Ledger & Trial Balance (Lines `1547–1642`)
```powershell
php artisan make:migration create_journal_entries_table
php artisan make:migration create_journal_entry_lines_table
php artisan make:model Accounting/JournalEntry
php artisan make:model Accounting/JournalEntryLine
php artisan make:request Accounting/StoreJournalEntryRequest
php artisan make:class Services/Accounting/JournalEntryService
php artisan make:controller Accounting/JournalEntryController
php artisan migrate
php artisan make:migration add_reversal_reference_to_journal_entries_table
php artisan migrate
php artisan make:controller Accounting/GeneralLedgerController
php artisan make:controller Accounting/TrialBalanceController
php artisan make:migration add_reference_number_to_journal_entries_table --table=journal_entries
php artisan migrate
npm run build
```

### Phase 4 — Payment Voucher (PV) & Corrective Migrations (Lines `1643–1767`, `1829–1860`)
```powershell
php artisan make:migration create_payment_vouchers_table
php artisan make:migration create_payment_voucher_lines_table
php artisan migrate
php artisan make:model Accounting/PaymentVoucher
php artisan make:model Accounting/PaymentVoucherLine
php artisan make:request Accounting/StorePaymentVoucherRequest
New-Item -ItemType File -Force app/Services/Accounting/PaymentVoucherService.php
php -m | findstr /I BCMath
php -l app/Services/Accounting/PaymentVoucherService.php
php artisan make:controller Accounting/PaymentVoucherController
php artisan route:list --name=payment-vouchers
php artisan make:migration add_missing_columns_to_payment_vouchers_table
php artisan make:migration complete_payment_vouchers_table
php artisan make:migration add_payment_voucher_fields
php artisan migrate
npm run build
```

### Phase 5 — Cash Payment Voucher (CPV) & CSV Account Import (Lines `1769–1824`, `1875–1894`)
```powershell
php artisan make:migration create_cash_payment_vouchers_table
php artisan make:migration create_cash_payment_voucher_lines_table
php artisan migrate
php artisan make:model Accounting/CashPaymentVoucher
php artisan make:model Accounting/CashPaymentVoucherLine
php artisan make:request Accounting/StoreCashPaymentVoucherRequest
New-Item -ItemType File -Force app/Services/Accounting/CashPaymentVoucherService.php
php artisan make:controller Accounting/CashPaymentVoucherController
php artisan route:list --name=cash-payment-vouchers
php artisan make:request Accounting/ImportAccountsRequest
New-Item app/Services/Accounting/AccountImportService.php
php artisan make:controller Accounting/AccountImportController
php artisan route:list --name=accounts.import-template
php artisan route:list --name=accounts.import
npm run build
```

### Phase 6 — Journal Voucher, Cash Receipt Voucher, Cash Sales Invoice & Petty Cash Payment Voucher (Lines `1895–2117`)
```powershell
php artisan make:migration create_journal_vouchers_table
php artisan make:migration create_journal_voucher_lines_table
php artisan migrate
php artisan make:model Accounting/JournalVoucher
php artisan make:model Accounting/JournalVoucherLine
php artisan make:request Accounting/StoreJournalVoucherRequest
php artisan make:class Services/Accounting/JournalVoucherService
php artisan make:controller Accounting/JournalVoucherController
php artisan route:list --name=journal-vouchers

php artisan make:migration create_cash_receipt_vouchers_table
php artisan make:migration create_cash_receipt_voucher_lines_table
php artisan migrate
php artisan make:model Accounting/CashReceiptVoucher
php artisan make:model Accounting/CashReceiptVoucherLine
php artisan make:request Accounting/StoreCashReceiptVoucherRequest
New-Item app/Services/Accounting/CashReceiptVoucherService.php -ItemType File
php artisan make:controller Accounting/CashReceiptVoucherController
php artisan route:list --name=cash-receipt-vouchers

php artisan make:migration create_cash_sales_invoices_table
php artisan make:migration create_cash_sales_invoice_lines_table
php artisan migrate
php artisan make:model Accounting/CashSalesInvoice
php artisan make:model Accounting/CashSalesInvoiceLine
php artisan make:request Accounting/StoreCashSalesInvoiceRequest
php artisan make:controller Accounting/CashSalesInvoiceController
php artisan route:list --name=cash-sales-invoices

php artisan make:migration create_petty_cash_payment_vouchers_table
php artisan make:migration create_petty_cash_payment_voucher_lines_table
php artisan migrate
php artisan migrate:status
php artisan make:model Accounting/PettyCashPaymentVoucher
php artisan make:model Accounting/PettyCashPaymentVoucherLine
php artisan make:request Accounting/StorePettyCashPaymentVoucherRequest
php artisan make:controller Accounting/PettyCashPaymentVoucherController
php artisan route:list --name=petty-cash-payment-vouchers
npm run build
```

---

## B. Commands Inferred from Project Files (Not Observed Directly in History)

- `laravel new` / `composer create-project laravel/vue-starter-kit` (inferred from `composer.json` `"name": "laravel/vue-starter-kit"` and starter Auth/Settings scaffolding).
- `php artisan key:generate` (inferred from `.env` presence and `APP_KEY`).
- `npm install` (inferred from `package-lock.json` and `node_modules/`).
- `composer install` (inferred from `composer.lock` and `vendor/`).
- `php artisan boost:install` or MCP/Boost setup (inferred from `laravel/boost` in `composer.json` and `storage/logs/browser.log`).
- Automated verification commands executed during UI redesign & audit (`npm run types:check`, `npm run check:fix`, `npm run build`, `php artisan test`, `php vendor/bin/phpstan analyse`, `php vendor/bin/pint --test`).

---

## C. Recommended Commands for New-PC Setup & Daily Operation (Windows PowerShell)

```powershell
# 1. Install dependencies after cloning
composer install
npm ci

# 2. Configure environment & database (see 03-new-pc-installation.md)
Copy-Item .env.example .env
php artisan key:generate

# 3. Build frontend & clear Laravel caches
php artisan optimize:clear
npm run build

# 4. Verify runtime & test suite
php artisan migrate:status
php artisan route:list
npm run types:check
php artisan test

# 5. Start local development servers (two PowerShell windows)
php artisan serve --host=127.0.0.1 --port=8000
npm run dev
```

---

<a id="section-10"></a>

# 10 — Git Repository Status & Source-Code Transfer

## 1. Current Git Repository Inspection

| Check | Verified Finding |
| :--- | :--- |
| **Git Repository Initialized?** | **No** (`git status`, `git branch -a`, `git remote -v`, `git log` all returned `fatal: not a git repository (or any of the parent directories): .git`). |
| **Current Branch** | None (no `.git` directory in `C:\dev\mini-biz-erp`). |
| **Remote Repositories** | None configured in `C:\dev\mini-biz-erp`. *(Note: PowerShell history shows GitHub repos for separate projects; do not reuse those remotes.)* |
| **`.gitignore` Present?** | **Yes** (`564` bytes, `45` lines). |
| **Is `.env` Ignored?** | **Yes** (`.env`, `.env.backup`, `.env.production` are listed in `.gitignore`). |
| **`composer.lock` Present?** | **Yes** (`440,376` bytes). |
| **`package-lock.json` Present?** | **Yes** (`192,799` bytes). |

---

## 2. Tracked vs. Ignored Files Review

If you initialize Git in `C:\dev\mini-biz-erp`, `.gitignore` automatically excludes:
- Dependencies: `/vendor`, `/node_modules`
- Secrets & local env: `.env`, `.env.backup`, `.env.production`, `/auth.json`, `/storage/*.key`
- Build & generated frontend artifacts: `/public/build`, `/public/hot`, `/bootstrap/ssr`, `/resources/js/actions`, `/resources/js/routes`, `/resources/js/wayfinder`
- Logs & IDE/AI caches: `/storage/pail`, `.idea`, `.vscode`, `.claude`, `.cursor`, `AGENTS.md`, `CLAUDE.md`, `boost.json`, etc.

> [!WARNING]
> **Items to check before `git add .`:**
> 1. `database/database.sqlite` is **not** listed in `.gitignore`. Keep it untracked or remove/ignore it if it only holds starter-kit scratch data.
> 2. `C:\dev\mini-biz-erp\write-test.txt` (`7` bytes) is an unused scratch file in root.
> 3. `storage/logs/laravel.log`, `storage/logs/browser.log`, and `storage/inertia-devtools/*.json` — verify `storage/logs/.gitignore` and `storage/inertia-devtools/.gitignore` ignore contents before staging so logs/snapshots aren't committed.

---

## 3. Safe Instructions to Commit & Push Source Code (Original PC)

Run these commands in Windows PowerShell inside `C:\dev\mini-biz-erp` (do **not** commit `.env` or database dumps):

```powershell
# 1. Initialize repository on branch 'main'
git init -b main

# 2. Configure author identity if not already set globally
git config user.name "Your Name"
git config user.email "you@example.com"

# 3. Preview what will be tracked (confirm .env, vendor, node_modules do NOT appear)
git status

# 4. Stage files and re-verify staged list
git add .
git status --short

# 5. Create initial commit
git commit -m "chore: initial MiniBiz ERP accounting codebase"

# 6. Create an empty private repository on GitHub, then link and push
git remote add origin https://github.com/<YOUR_USERNAME>/<YOUR_REPO>.git
git push -u origin main
```

---

## 4. Cloning & Pulling Updates on the New Windows PC

```powershell
# Initial clone on the new PC
New-Item -ItemType Directory -Force -Path "C:\dev"
Set-Location "C:\dev"
git clone https://github.com/<YOUR_USERNAME>/<YOUR_REPO>.git mini-biz-erp
Set-Location "C:\dev\mini-biz-erp"

# Pulling future updates later
git pull origin main
composer install
npm ci
npm run build
php artisan optimize:clear
```

---

<a id="section-11"></a>

# 11 — Backup & Restore Strategy (Database, `.env`, Storage)

Transferring **MiniBiz ERP** to a new PC requires moving **four separate layers** — Git only carries source code.

| Layer | Included in Git? | Transfer Method |
| :--- | :---: | :--- |
| **1. Application Source Code + Lockfiles** | **Yes** | GitHub private repository (`git push` / `git clone`) |
| **2. Environment File (`.env`)** | **No** | Encrypted transfer (password manager / encrypted archive) — **contains `APP_KEY` & DB password** |
| **3. MySQL Database (`minibiz_erp`)** | **No** | `mysqldump` SQL export from original PC -> `mysql` import on new PC |
| **4. Storage / Local Files (`storage/`)** | **Partial** | Copy `storage/app/private` & `storage/app/public` if user uploads exist; omit large logs |

---

## 1. Exporting the MySQL Database (Original PC)

Verified `mysqldump.exe` location on original PC: `C:\xampp\mysql\bin\mysqldump.exe` (`Ver 10.19 Distrib 10.11.16-MariaDB`).

Run in PowerShell (do **not** save the `.sql` dump inside a Git-tracked directory):

```powershell
New-Item -ItemType Directory -Force -Path "C:\backups\minibiz-erp"

& "C:\xampp\mysql\bin\mysqldump.exe" `
  --host=127.0.0.1 `
  --port=3306 `
  --user=root `
  --password `
  --single-transaction `
  --routines `
  --triggers `
  --hex-blob `
  --databases minibiz_erp `
  --result-file="C:\backups\minibiz-erp\minibiz_erp_backup.sql"
```

*(You will be prompted interactively for the MySQL password so no password appears in PowerShell command history.)*

Verify the dump file is non-empty:

```powershell
Get-Item "C:\backups\minibiz-erp\minibiz_erp_backup.sql" | Select-Object Name, Length, LastWriteTime
```

---

## 2. Transferring `.env` and `storage/` Safely

1. **`.env`:** Copy `C:\dev\mini-biz-erp\.env` via an encrypted channel (never email plaintext or commit to Git). On the new PC, update `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` to match the new MySQL instance, while keeping `APP_KEY` identical if preserving encrypted user 2FA secrets.
2. **`storage/`:** Currently `storage/app/private` and `storage/app/public` contain only `.gitignore` files (no user-uploaded files exist yet). No user upload backup is required today, though `storage/logs/` (`laravel.log`, `browser.log`) can be archived locally if historical logs are wanted.
3. **PowerShell Command History:** `C:\dev\mini-biz-erp-powershell-history.txt` is an extra file in `C:\dev\` outside the project root; back it up separately if desired.

---

## 3. Restoring the MySQL Database (New PC)

1. Start MySQL/MariaDB on the new PC.
2. Create or import directly (since `--databases minibiz_erp` includes `CREATE DATABASE` / `USE`):

```powershell
Get-Content "C:\backups\minibiz-erp\minibiz_erp_backup.sql" -Raw | mysql --host=127.0.0.1 --port=3306 -u root -p
```

*(If your dump was created without `--databases`, create `minibiz_erp` first and append `minibiz_erp` to the `mysql` command.)*

3. Verify restored row counts in PowerShell:

```powershell
Set-Location "C:\dev\mini-biz-erp"
php artisan migrate:status
php artisan tinker --execute="echo 'Accounts: ' . \App\Models\Accounting\Account::count() . ', JEs: ' . \App\Models\Accounting\JournalEntry::count();"
```

---

## 4. Handling the Known Pending Migration on Restore

Because `minibiz_erp` on the original PC has `petty_cash_payment_voucher_lines` present without a `migrations` record for `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table`:
- **Do NOT run `php artisan migrate:fresh`** (wipes all data).
- **Do NOT blindly run `php artisan migrate`** on the restored dump — it will fail with `SQLSTATE[42S01]: Base table or view already exists: 1050 Table 'petty_cash_payment_voucher_lines' already exists`.
- **Recommended remediation after restoring onto the new PC (back up first):** inspect `petty_cash_payment_voucher_lines` rows, manually apply the missing `pcpv_lines_voucher_line_unique` index, `account_id` index, and foreign keys via MySQL (if data is valid), and insert the migration record into `migrations` (batch `16`) — or reconcile in a dedicated corrective migration.

---

<a id="section-12"></a>

# 12 — Testing & Verification Matrix

This matrix records **evidence-based** verification status as of `2026-12-09`. Features are never marked confirmed unless backed by passing tests or direct inspection.

## 1. Automated Checks Run During Audit

| Check | Command | Result | Scope & Notes |
| :--- | :--- | :--- | :--- |
| **PHPUnit / Pest Suite** | `php artisan test` (SQLite `:memory:`) | **Passed (`44` tests, `254` assertions)** | Auth, Dashboard, Settings, and core Accounting (`AccountingModuleTest`) |
| **TypeScript Check** | `npm run types:check` (`vue-tsc --noEmit`) | **Passed (`0` errors)** | All `.ts` / `.vue` files in `resources/js/` |
| **Vite+ Lint & Format** | `npm run check` (`vp check`) | **Passed (`0` warnings/errors across `79` files)** | Frontend formatting & lint |
| **Laravel Pint** | `php vendor/bin/pint --test` | **Failed (`47` files)** | Style differences in Accounting PHP files, migrations, `routes/web.php` |
| **PHPStan / Larastan** | `php vendor/bin/phpstan analyse` (Level `7`) | **Failed (`175` errors)** | Missing generic relation types, array value types, `Model` property access, stream checks |

---

## 2. Feature Verification Matrix

| Module / Capability | Status | Evidence & Notes |
| :--- | :--- | :--- |
| **Authentication (Login, Register, Verify Email, Password Reset, 2FA)** | **Tested & Confirmed** | Covered by `tests/Feature/Auth/*` (`AuthenticationTest`, `RegistrationTest`, `EmailVerificationTest`, `PasswordResetTest`, `PasswordConfirmationTest`, `TwoFactorChallengeTest`, `VerificationNotificationTest`). |
| **User Settings (Profile, Security, Appearance)** | **Tested & Confirmed** | Covered by `tests/Feature/Settings/*`. |
| **Chart of Accounts (Tree Listing & Creation)** | **Tested & Confirmed** | `AccountingModuleTest` tests `GET /accounts` and `POST /accounts` (parent group + child ledger). Live DB has `19` rows. |
| **Chart of Accounts CSV Import & Template** | **Implemented, Not Tested** | Routes/controller/service/UI exist; **0 automated tests**; UI uses `window.alert()`. |
| **Journal Entries (List, Create, Show, Post, Reverse)** | **Tested & Confirmed** | `AccountingModuleTest` verifies full draft -> post -> reversal lifecycle end-to-end. Live DB has `17` entries / `35` lines. |
| **General Ledger (Filters, Balances, Entry Links)** | **Tested & Confirmed** | `AccountingModuleTest` verifies `account_id`, `start_date`/`end_date`, `closingBalance`, and `journal_entry_id` link payload. |
| **Trial Balance (As-of-Date Filter, Totals, Balance Check)** | **Tested & Confirmed** | `AccountingModuleTest` verifies balanced totals (`500.00`) and zeroing after reversal. |
| **Payment Voucher (PV)** | **Implemented, Not Tested** | Full stack implemented; `4` rows in live DB; **0 automated tests**; uses older UI layout. |
| **Cash Payment Voucher (CPV)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; uses older UI layout. |
| **Journal Voucher (JV)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; uses `Drongo*` UI components. |
| **Cash Receipt Voucher (CRV)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; **Known limitation:** duplicate `<AppLayout>` wrapper. |
| **Cash Sales Invoice (CSI)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; **Known limitation:** duplicate `<AppLayout>` wrapper. |
| **Petty Cash Payment Voucher (PCPV)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; **Known limitations:** pending line migration & duplicate `<AppLayout>` wrapper. |
| **Sidebar Navigation** | **Implemented, Partially Verified** | All 10 accounting links exist in `AppSidebar.vue`; `AppSidebarHeader.vue` `⌘+K` search omits the 6 voucher modules; desktop/mobile browser walkthrough of the light-mode build was not completed. |
| **Database Connection (`minibiz_erp`)** | **Tested & Confirmed** | Verified via `php artisan migrate:status` and read-only `mysql_schema.json` inspection (`24` tables). |

---

## 3. Manual Post-Migration Verification Checklist (For New PC)

1. Run `php artisan migrate:status` and confirm DB connectivity.
2. Run `npm run build` and `php artisan test`.
3. Log in at `/login` and verify default white/light mode renders cleanly.
4. Open `Accounting` flyout in sidebar (`120px` rail -> `220px` panel) and visit all 10 routes.
5. Check **CRV / CSI / PCPV** pages visually (confirm whether duplicate `<AppLayout>` header/sidebar appears).
6. Test creating and posting a draft voucher (e.g., PV/CPV/JV) and verify the generated `JournalEntry` appears in General Ledger and Trial Balance.
7. Test mobile viewport (`375px` width) hamburger drawer and horizontal table scrolling.

---

<a id="section-13"></a>

# 13 — Known Issues, Technical Debt & Roadmap

All issues below were directly observed in source code, live MySQL schema inspection, or static analysis outputs.

---

## 1. Critical Operational & Database Issues

1. **Pending Migration vs. Existing Table (`petty_cash_payment_voucher_lines`):**
   - `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table` is `Pending` in `migrations`, yet `petty_cash_payment_voucher_lines` already exists in `minibiz_erp` (`1` row) **without** its unique composite index (`pcpv_lines_voucher_line_unique`), `account_id` index, or foreign key constraints.
2. **Duplicate `<AppLayout>` Wrapper in 9 Vue Pages:**
   - `resources/js/app.ts` automatically wraps every page (except `Welcome`, `auth/*`, `settings/*`) in `AppLayout`. However, all 3 pages each of `CashReceiptVouchers`, `CashSalesInvoices`, and `PettyCashPaymentVouchers` also wrap their templates in `<AppLayout>`, producing a nested double header/sidebar.
3. **No `.git` Repository Initialized:**
   - `C:\dev\mini-biz-erp` has no `.git` folder; `database/database.sqlite` and `write-test.txt` sit in the workspace and are not ignored in `.gitignore`.

---

## 2. Accounting Engine & Precision Weaknesses

4. **Non-Sequential `uniqid()` Document Numbering:**
   - All 7 services (`JournalEntryService`, `PaymentVoucherService`, `CashPaymentVoucherService`, `JournalVoucherService`, `CashReceiptVoucherService`, `CashSalesInvoiceService`, `PettyCashPaymentVoucherService`) use `strtoupper(uniqid())` for `entry_number`, `voucher_number`, and `invoice_number`. This produces non-sequential, non-auditable gaps and risks collisions under concurrent requests.
5. **Inconsistent Money Arithmetic (`float` vs. `bcmath`):**
   - `JournalEntryService` (`create`, `post`), `JournalVoucherService::post()`, `GeneralLedgerController`, and `TrialBalanceController` use `(float)` + `round(..., 2)` instead of `bcadd`/`bcsub`/`bccomp`, risking IEEE-754 rounding drift on large sums.
   - `PV`, `CPV`, `CRV`, `CSI`, and `PCPV` services depend on PHP's `bcmath` extension (`bcadd`, `bccomp`).
6. **Inactive Accounts Excluded from Trial Balance & General Ledger:**
   - `TrialBalanceController` and `GeneralLedgerController` filter `Account::where('is_active', true)`. Deactivating an account that already has historical posted entries removes its balance from Trial Balance (potentially making the Trial Balance appear unbalanced) and hides its ledger history.
7. **Non-Deterministic Same-Day General Ledger Ordering:**
   - `GeneralLedgerController` sorts lines solely by `$line->journalEntry->entry_date` in PHP without a secondary key (`journal_entry_id`, `line_number`, or `id`), causing arbitrary running-balance order for multiple entries on the same date.
8. **Journal Entry & Voucher Immutability Gaps:**
   - `JournalEntry` and `JournalEntryLine` protect posted records via Eloquent `booted()` hooks, which are bypassed by bulk `DB::table()` / query-builder updates.
   - None of the 6 voucher models (`PV`, `CPV`, `JV`, `CRV`, `CSI`, `PCPV`) or their line models have `booted()` immutability guards.
   - Reversing a voucher-generated `JournalEntry` does **not** update the parent voucher's status from `posted` to `reversed`, and vouchers themselves have no reversal workflow.
9. **Missing Fiscal Period Locking:**
   - No fiscal year or accounting period table exists; users can post or backdate entries to any date indefinitely.

---

## 3. Security, Authorization & Auditability Gaps

10. **No Role-Based Access Control (RBAC) or Maker-Checker Separation:**
    - Every `FormRequest::authorize()` returns `true`; routes use only `['auth', 'verified']`. Any verified user can create, post, and reverse entries—including self-posting their own drafts.
11. **No Comprehensive Audit Log:**
    - Only `created_by`, `posted_by`, and `posted_at` columns exist; there is no immutable audit log of reversals, failed imports, or user actions.

---

## 4. Missing ERP Functionality & Code Quality Debt

12. **Missing Tax (VAT / Withholding), Inventory / COGS, and Petty Cash Replenishment:**
    - `CashSalesInvoice` records revenue only (no VAT/tax lines, no COGS or inventory reduction).
    - `PettyCashPaymentVoucher` records disbursements only (no petty cash float limit, custodian tracking, or replenishment voucher).
    - No accounts edit/delete UI, no draft voucher edit/delete UI, and no PDF/Excel export endpoints.
13. **UI Inconsistency & `window.alert()`:**
    - `PV` and `CPV` use older `bg-white` Tailwind cards; `CRV`, `CSI`, `PCPV` use `<AppLayout>` + `bg-card`; `Accounts`, `JE`, `GL`, `TB`, `JV` use the DrongoERP `Drongo*` components.
    - `Accounts/Index.vue` CSV import uses `window.alert()` instead of toast/inline banners, and `AppSidebarHeader.vue` search omits the 6 voucher modules.
14. **Automated Test & Static Analysis Gaps:**
    - **0 automated tests** for `AccountImportController`, `PV`, `CPV`, `JV`, `CRV`, `CSI`, and `PCPV`.
    - `phpstan` (Level `7`) reports `175` errors; `pint --test` fails on `47` files.
    - Empty stray directory `app/Services/AccountService.php/` and corrective empty migrations (`2026_12_07_132736`, `135601`) remain in the repo.

---

## 5. Recommended Remediation Roadmap

1. **Immediate (Before/During Migration):** Initialize Git & push clean source; reconcile `petty_cash_payment_voucher_lines` indexes/FKs and `migrations` row; remove duplicate `<AppLayout>` tags in CRV/CSI/PCPV Vue pages.
2. **Short-Term (Stability & Accounting Integrity):** Replace `uniqid()` with transactional sequential numbering; standardize on `bcmath` across `JournalEntryService`, `JournalVoucherService`, GL, and TB; include inactive accounts with non-zero balances in Trial Balance/GL; add deterministic GL sorting (`entry_date, id`).
3. **Medium-Term (Governance & Parity):** Add Pest feature tests for all 6 voucher types and CSV import; unify voucher UIs onto `Drongo*` components; add RBAC/Policies (maker-checker) and fiscal period locking; resolve PHPStan & Pint findings.

---

<a id="section-14"></a>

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
