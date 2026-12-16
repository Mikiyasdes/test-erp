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
