# 15 — Deployment, Migration & Operational Maintenance

> **Related Docs:** [01-project-architecture.md](./01-project-architecture.md) · [03-database-schema.md](./03-database-schema.md) · [10-testing-and-quality-assurance.md](./10-testing-and-quality-assurance.md) · [11-existing-erp-integration-guide.md](./11-existing-erp-integration-guide.md)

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
