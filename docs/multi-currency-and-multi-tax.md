# Multi-Currency & Multi-Tax Accounting Implementation Guide

This document describes the multi-currency and multi-tax functionality implemented across MiniBiz ERP's six voucher modules (**Payment Voucher**, **Cash Payment Voucher**, **Journal Voucher**, **Cash Receipt Voucher**, **Cash Sales Invoice**, and **Petty Cash Payment Voucher**).

---

## 1. Database Changes & Reconciliation

All schema changes were added via non-destructive incremental migrations; existing ran migrations and historical ETB records were preserved and backfilled safely.

### Reconciled Pre-Existing Migration
- `2026_12_10_000001_reconcile_petty_cash_payment_voucher_lines_constraints.php`:
  - Reconciled `petty_cash_payment_voucher_lines` on live MySQL (`minibiz_erp`) without dropping the table or its `2` existing rows.
  - Added missing unique composite index `pcpv_lines_voucher_line_unique`, `pcpv_lines_account_id_index`, and short-named foreign keys `pcpv_lines_voucher_id_fk` (`ON DELETE CASCADE`) and `pcpv_lines_account_id_fk` (`ON DELETE RESTRICT`) (avoiding MySQL's 64-character identifier limit that blocked Laravel's auto-generated constraint name).

### New Reference & Detail Tables
1. **`currencies`** (`2026_12_10_000002_create_currencies_table.php`)
   - Stores active currency definitions (`code` unique 3-char ISO, `name`, `symbol`, `decimal_places`, `is_base`, `is_active`, `sort_order`).
   - Seeded with `ETB` (`is_base = true`), `USD`, `EUR`, and `GBP`. Expandable without code changes via `Currency` model / `CurrencySeeder`.
2. **`taxes`** (`2026_12_10_000003_create_taxes_and_voucher_line_taxes_tables.php`)
   - Stores selectable tax definitions: `vat_0` (`0% VAT`), `vat_15` (`15% VAT`), `wht_3` (`WHT (3%)`, `direction = 'deduct'`), `vat_30` (`30% VAT`), and `excise` (`Excise`, `calculation_type = 'manual_amount'`).
   - Holds configurable COA mappings: `input_account_id` (purchase/disbursement side) and `output_account_id` (sale/receipt side).
3. **`voucher_line_taxes`** (`2026_12_10_000003_create_taxes_and_voucher_line_taxes_tables.php`)
   - Polymorphic tax breakdown linked to any taxable voucher line (`taxable_type`, `taxable_id`), storing `tax_id`, snapshot metadata (`tax_code`, `tax_name`, `tax_category`, `calculation_type`, `direction`, `rate`), `base_amount`, `tax_amount`, `base_amount_etb`, `tax_amount_etb`, and `posted_account_id`.
   - Enforces unique `(taxable_type, taxable_id, tax_id)` at the database level so duplicate taxes on a single line are impossible.

### Extensions to Existing Voucher & Ledger Tables
(`2026_12_10_000004_add_currency_and_tax_columns_to_vouchers.php`)
- **`journal_entries`**: Added `currency_code` (default `'ETB'`) and `exchange_rate` (`decimal(18,6)`, default `1.000000`). Ledger totals (`total_debit`, `total_credit`) and `journal_entry_lines` remain strictly in **ETB**.
- **Single-amount voucher headers** (`payment_vouchers`, `cash_payment_vouchers`, `cash_receipt_vouchers`, `cash_sales_invoices`, `petty_cash_payment_vouchers`):
  - Added `currency_code`, `exchange_rate`, transaction-currency totals (`subtotal_amount`, `vat_amount`, `excise_amount`, `wht_amount`, `total_amount`), and ETB equivalents (`subtotal_etb`, `vat_etb`, `excise_etb`, `wht_etb`, `total_etb`).
  - Added `payment_type` (`'direct_expense'` | `'payable_settlement'`) on `payment_vouchers` and `cash_payment_vouchers`.
- **Single-amount voucher lines**: Added `vat_amount`, `excise_amount`, `wht_amount`, `net_amount`, and ETB equivalents (`base_amount_etb`, `vat_amount_etb`, `excise_amount_etb`, `wht_amount_etb`, `net_amount_etb`) while keeping `amount` as the base line amount.
- **`journal_vouchers` & `journal_voucher_lines`**: Added `currency_code`, `exchange_rate`, `total_debit_currency`, `total_credit_currency`, `total_debit_etb`, `total_credit_etb`, and line `debit_currency` / `credit_currency`, while `debit` / `credit` store ETB equivalents.

---

## 2. Currency & Exchange Rate Rules

- **Base Currency (`ETB`):**
  - Selecting `ETB` hides the exchange rate input in the UI and forces `exchange_rate = 1.000000` on the backend (`CurrencyService`).
- **Foreign Currencies (`USD`, `EUR`, `GBP`, ...):**
  - Displays the manual Exchange Rate field using the convention **`1 unit of foreign currency = X ETB`**.
  - Rejects missing, zero, or negative exchange rates on both frontend and backend (`CurrencyService`, `HasCurrencyAndTaxRules`).
  - Preserves original transaction-currency amounts alongside ETB equivalents; never overwrites user-entered foreign amounts.
- **Decimal Arithmetic:**
  - **Backend (`App\Support\Accounting\Money`):** Pure `bcmath` operations (`INTERNAL_SCALE = 8`, `HALF_UP` rounding to `2` decimals). `JournalEntryService` and `JournalVoucherService` were upgraded from `(float)` to `Money`.
  - **Frontend (`resources/js/lib/decimalMoney.ts`):** `BigInt` scaled fixed-point arithmetic (zero native JS floating-point math).

---

## 3. Tax Calculation Rules (Initial Policy)

Implemented identically in backend (`TaxCalculationService`) and frontend (`resources/js/lib/taxCalculator.ts`):

1. **Independent Percentage Base (Non-Compounding):**
   - `0% VAT` (`vat_0`): `0.00`, displayed in breakdown.
   - `15% VAT` (`vat_15`): `15%` of line base amount.
   - `30% VAT` (`vat_30`): `30%` of line base amount.
   - `WHT (3%)` (`wht_3`): `3%` of line base amount, **deducted** from net payable/receivable.
   - *Assumption Documented:* Taxes are computed independently against the original line base amount (not compounded on Excise or VAT) pending Finance Manager legal confirmation for specific excise-bearing goods.
2. **Manual Excise (`excise`):**
   - Displays a manual Excise Amount input in the selected transaction currency (`>= 0`). Never invented via percentage.
3. **Line & Voucher Formula:**
   - `Net Transaction Amount = Base + VAT + Excise - WHT`
   - `Net ETB Equivalent = Base_ETB + VAT_ETB + Excise_ETB - WHT_ETB` (summed from rounded ETB components so posted `JournalEntry` debits and credits always balance strictly to `0.00`).
4. **Payable Settlement Guard (`PV` / `CPV`):**
   - Distinguishes `direct_expense` vs `payable_settlement` (`payment_type` + `Account::type === 'liability'`).
   - Selecting `payable_settlement` or any `liability` allocation account blocks **Input VAT (`vat_15`, `vat_30`)** and **Excise Tax Expense (`excise`)** on both UI and backend so Input VAT or duplicate expense is never recognized when settling an existing supplier payable. WHT (3%) deduction remains permitted.
5. **Journal Voucher (`JV`):**
   - Supports multi-currency and exchange-rate conversion across `debit` / `credit` lines. Automatic line tax selectors are intentionally disabled on `JV`; tax-related manual journals should be entered as explicit balanced debit/credit lines.

---

## 4. Journal Entry & Tax Account Integration

All six vouchers continue to create and post balanced **ETB** `JournalEntry` records via `JournalEntryService`.

### Accounting Treatment by Voucher Type
- **Purchases / Disbursements (`PV`, `CPV`, `PCPV`):**
  - `DR` Allocation Expense / Asset / Payable (`base_etb`)
  - `DR` **Input VAT** (`vat_etb`, when > 0)
  - `DR` **Excise Tax Expense** (`excise_etb`, when > 0)
  - `CR` **WHT Payable** (`wht_etb`, when > 0)
  - `CR` Bank / Cash / Petty Cash (`total_etb` net payable)
- **Sales / Receipts (`CRV`, `CSI`):**
  - `DR` Receiving Bank / Cash (`total_etb` net receivable)
  - `DR` **WHT Receivable** (`wht_etb`, when > 0)
  - `CR` Revenue / Allocation Account (`base_etb`)
  - `CR` **Output VAT** (`vat_etb`, when > 0)
  - `CR` **Excise Tax Payable** (`excise_etb`, when > 0)

### Server-Side Integrity
- Backend Form Requests validate currency, positive exchange rates, non-negative excise, and active tax codes.
- Services ignore any client-submitted totals, recalculate all amounts on `create()`, and re-verify + resolve tax ledger accounts on `post()` via `TaxAccountResolver` inside `DB::transaction()` with row locking.
- Posting is blocked with a validation error if a non-zero tax has no configured active ledger account.

---

## 5. Configuration Requirements

1. **Idempotent Seeder (`Database\Seeders\TaxAccountSeeder`):**
   - Creates default tax accounts if absent (never duplicates by name or code):
     - `1140` **Input VAT** (Asset)
     - `1150` **WHT Receivable** (Asset)
     - `2110` **Output VAT** (Liability)
     - `2120` **WHT Payable** (Liability)
     - `2130` **Excise Tax Payable** (Liability)
     - `5210` **Excise Tax Expense** (Expense)
   - Maps unconfigured `taxes` rows automatically without hardcoding IDs.
2. **Admin Configuration Page (`/taxes` -> `taxes.index`):**
   - Accessible from the sidebar under **Accounting → Tax Configuration**. Administrators can inspect and update `input_account_id`, `output_account_id`, and `is_active` for any tax at any time.

---

## 6. Verification & Testing Results

| Check | Result | Scope Covered |
| :--- | :--- | :--- |
| `php artisan migrate:status` | Pending check verified / All `28` migrations Ran | Includes reconciled `pcpv_lines` + `currencies`, `taxes`, `voucher_line_taxes`, and voucher extensions |
| `php artisan test` | **Passed (`58` tests, `455` assertions)** | Auth/Settings + core Accounting + `MoneyAndCurrencyTest` + `TaxCalculationAndSeederTest` + `VoucherMultiCurrencyAndTaxTest` covering all 6 vouchers, Section 8 example, GL/TB ETB verification, payable settlement guard, invalid rate/excise rejection, and missing tax account guard |
| `npm run types:check` | **Passed (`0` errors)** | Full Vue 3 + TypeScript check (`vue-tsc --noEmit`) |
| `npm run build` | **Passed (`8.48s`)** | Vite production bundle across all updated Vue pages & shared components |
| `node test_frontend_decimals.mjs` | **Passed** | Frontend `BigInt` precision (`0.1 + 0.2 === 0.30`), Section 8 multi-tax/FX calculation (`1,170.00 USD` / `181,350.00 ETB`) |
