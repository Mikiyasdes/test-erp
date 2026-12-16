# 03 — Database Architecture & Schema Reference

> **Related Docs:** [04-models-and-relationships.md](./04-models-and-relationships.md) · [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [09-terminal-commands-and-implementation-history.md](./09-terminal-commands-and-implementation-history.md)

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
| `2026_12_03_141013_create_journal_entry_lines_table.php` | **Migration ordering subtlety:** Declares `tax_id -> constrained('taxes')` even though `taxes` is created in `2026_12_10_000003`. Works in SQLite / MySQL with deferred or added column, **WAIT** — in a fresh MySQL run without disabling FK checks, creating `journal_entry_lines` referencing `taxes` before `2026_12_10_000003_create_taxes_and_voucher_line_taxes_tables` creates `taxes` **will fail on MySQL with errno 150 (`Foreign key constraint is incorrectly formed`)**! Because this file was modified later when `tax_id` was added directly into the create migration rather than a `2026_12_10` alter migration. See [15-deployment-and-maintenance.md](./15-deployment-and-maintenance.md). Also adds 4 MySQL-only `CHECK` constraints (`chk_journal_lines_*`). |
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
