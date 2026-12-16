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
