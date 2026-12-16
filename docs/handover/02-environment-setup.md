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
