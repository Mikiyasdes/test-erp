# 06 — Controllers, Routes & Form Requests

> **Related Docs:** [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [07-frontend-implementation.md](./07-frontend-implementation.md) · [14-complete-file-reference.md](./14-complete-file-reference.md)

---

## 1. Complete Accounting Route Reference (`routes/web.php`)

All routes below reside inside `Route::middleware(['auth', 'verified'])->group(...)`. Verified against `php artisan route:list` (`92` total routes across auth, settings, dashboard, and accounting).

### Core Accounting Setup & Calendar
| Method | URI | Route Name | Controller Action | Related Vue Page |
|---|---|---|---|---|
| `GET` | `/accounts` | `accounts.index` | `AccountController@index` | `Accounting/Accounts/Index` |
| `POST` | `/accounts` | `accounts.store` | `AccountController@store` | Redirect (`accounts.index`) |
| `GET` | `/accounts/import-template` | `accounts.import-template` | `AccountImportController@template` | CSV stream download |
| `POST` | `/accounts/import` | `accounts.import` | `AccountImportController@store` | Redirect (`accounts.index`) |
| `GET` | `/taxes` | `taxes.index` | `TaxConfigurationController@index` | `Accounting/Taxes/Index` |
| `POST` | `/taxes` | `taxes.store` | `TaxConfigurationController@store` | Redirect (`taxes.index`) |
| `POST` | `/taxes/setup-defaults` | `taxes.setup-defaults` | `TaxConfigurationController@setupDefaults` | Redirect (`taxes.index`) |
| `PATCH` | `/taxes/{tax}` | `taxes.update` | `TaxConfigurationController@update` | Redirect (`taxes.index`) |
| `GET` | `/fiscal-years` | `fiscal-years.index` | `FiscalYearController@index` | `Accounting/FiscalYears/Index` |
| `POST` | `/fiscal-years` | `fiscal-years.store` | `FiscalYearController@store` | Redirect (`fiscal-years.index`) |
| `POST` | `/fiscal-years/{fiscalYear}/open` | `fiscal-years.open` | `FiscalYearController@open` | Redirect (`fiscal-years.index`) |
| `POST` | `/fiscal-years/{fiscalYear}/close` | `fiscal-years.close` | `FiscalYearController@close` | Redirect (`fiscal-years.index`) |
| `GET` | `/accounting-periods` | `accounting-periods.index` | `AccountingPeriodController@index` | `Accounting/AccountingPeriods/Index` |
| `POST` | `/accounting-periods/{accountingPeriod}/close` | `accounting-periods.close` | `AccountingPeriodController@close` | Redirect back |

### Journal Entries & All Six Vouchers
| Prefix / Group | Actions Exposed (`index`, `create`, `store`, `show`, `post`, etc.) | Controller |
|---|---|---|
| `/journal-entries` | `index`, `show`, `edit` (`/journal-entries/{journalEntry}/edit`), `update` (`PUT`), `post` (`POST`) — **NO `create`, `store`, or `reverse` routes** | `JournalEntryController` |
| `/journal-vouchers` | `index`, `create`, `store`, `show`, `post` | `JournalVoucherController` |
| `/payment-vouchers` | `index`, `create`, `store`, `show`, `post` | `PaymentVoucherController` |
| `/cash-payment-vouchers` | `index`, `create`, `store`, `show`, `post` | `CashPaymentVoucherController` |
| `/cash-receipt-vouchers` | `index`, `create`, `store`, `show`, `post` | `CashReceiptVoucherController` |
| `/cash-sales-invoices` | `index`, `create`, `store`, `show`, `post` | `CashSalesInvoiceController` |
| `/petty-cash-payment-vouchers` | `index`, `create`, `store`, `show`, `post` | `PettyCashPaymentVoucherController` |

### Accounting Reports
| Method | URI | Route Name | Controller Action | Related Vue Page |
|---|---|---|---|---|
| `GET` | `/general-ledger` | `general-ledger.index` | `GeneralLedgerController@index` | `Accounting/GeneralLedger/Index` |
| `GET` | `/trial-balance` | `trial-balance.index` | `TrialBalanceController@index` | `Accounting/TrialBalance/Index` |
| `GET` | `/balance-sheet` | `balance-sheet.index` | `BalanceSheetController@index` | `Accounting/BalanceSheet/Index` |
| `GET` | `/income-statement` | `income-statement.index` | `IncomeStatementController@index` | `Accounting/IncomeStatement/Index` |

*(No route exists for a Cash Flow Statement.)*

---

## 2. Controller Deep-Dive

1. **`AccountController` & `AccountImportController`:**
   - `index()` renders `Accounting/Accounts/Index` with recursive `accounts` tree.
   - `template()` streams UTF-8 BOM CSV with 10 columns (`code,name,type,parent_code,is_group,is_active,description,is_cash_equivalent,cash_flow_category,cash_flow_adjustment`) and sample rows (`1000`, `1110`).
2. **Voucher Controllers (`PaymentVoucherController`, `CashPaymentVoucherController`, `CashReceiptVoucherController`, `CashSalesInvoiceController`, `PettyCashPaymentVoucherController`, `JournalVoucherController`):**
   - `index()`: Paginates 15 records (`latest(date)` -> `latest('id')`). Notice `CRV`, `CSI`, `PCPV`, and `JV` implement server-side `search` and `status` filtering with `->withQueryString()`; `PV` and `CPV` paginate without server-side filters (relying on client-side page filtering on `Index.vue`).
   - `create()`: Supplies scoped active ledger account lists (`type='asset'`, `type='revenue'`, `type='expense'`, or all), `currencies` (`CurrencyService::getActiveCurrencies()`), and `taxes` (`TaxCalculationService::getActiveTaxes()`).
   - `store()`: Passes `$request->validated()` + user ID to the voucher service; redirects to `*.show`.
   - `show()`: Eager-loads lines, line accounts, `lines.taxes`, settlement account, `journalEntry`, `creator`, `poster`, and passes `'taxBreakdown' => $taxPostingHelper->summarizeTaxBreakdownFromLines($voucher->lines)`.
   - `post()`: Invokes service `post()`, redirects to `*.show`.
3. **`JournalEntryController`:**
   - `index()`: Filters by `search`, `status` (`all|draft|posted`), `start_date`, `end_date`, and **`tax_id`** (`JournalEntry::scopeFilterByTax()`), eager-loads `lines.tax` and all 6 polymorphic source vouchers + `lines.taxes`, and appends `applied_taxes` attribute per entry.
   - `show()`: Resolves `sourceVoucher` metadata (`resolveSourceVoucher()`), builds `taxBreakdown` from source voucher lines when present, renders `Accounting/JournalEntries/Show`.
   - `edit()` / `update()` / `post()`: `edit()` returns `entry`, `accounts` (active ledgers plus any currently referenced inactive line accounts), and `taxes`; `update()` delegates to `JournalEntryService::update()`, which enforces `status === 'draft'`.
4. **`TaxConfigurationController`:**
   - `index()` lists all `taxes` (ordered) with mapped `inputAccount`/`outputAccount` + active ledger `accounts`.
   - `store()` validates unique lowercase `code`, `tax_category` (`vat|wht|excise`), `calculation_type` (`percentage|manual_amount`), rate (`0..100`), nullable active ledger account FKs; derives `direction` automatically (`wht` => `'deduct'`, else `'add'`).
   - `setupDefaults()` runs `TaxAccountSeeder` on-demand.
   - `update()` allows updating `name`, `tax_category`, `calculation_type`, `rate`, accounts, and `is_active` while syncing `direction`.
5. **Reporting Controllers:**
   - **`GeneralLedgerController`:** Supports `'empty'`, `'single'` (`account_id`), and `'all'` (`account_id=all` or defaulted to `'all'` when `tax_id` is supplied without `account_id`). In `'all'` mode, paginates 20 accounts per page, aggregates opening balances (`< start_date`) via `DB::table('journal_entry_lines')`, fetches period lines ordered deterministically (`account_id`, `entry_date`, `journal_entry_id`, `line_number`, `id`), computes independent running/closing ETB balances via `Money`, and attaches `allAccountsSummary`.
   - **`TrialBalanceController`:** Queries active ledger accounts (`is_group=false`, `is_active=true`) with posted lines `<= as_of_date`, uses `(float)` arithmetic to compute normal-side debit/credit columns and `$totalDebit` / `$totalCredit` (`abs($totalDebit - $totalCredit) < 0.01`). Note this differs from `FinancialReportService` and `GeneralLedgerController` (see [12](./12-accounting-rules-and-design-decisions.md)).
   - **`BalanceSheetController` & `IncomeStatementController`:** Validate query date inputs and delegate to `FinancialReportService`.

---

## 3. Form Requests & Shared Trait Inventory

| Request Class | File Path | Key Validation Rules & Custom Hooks |
|---|---|---|
| `HasCurrencyAndTaxRules` | `app/Http/Requests/Accounting/Concerns/HasCurrencyAndTaxRules.php` | `currencyRules()` (`Rule::enum(Currency::class)`, `exists:currencies,code`), `lineTaxRules()` (`lines.*.taxes.*.tax_code`, `manual_amount >= 0`), `validateCurrencyExchangeRate()` (positive rate required when currency != `ETB`). |
| `StoreAccountRequest` | `app/Http/Requests/Accounting/StoreAccountRequest.php` | Unique `code` (max 30), `name` (max 150), `type` in 5 account types, `parent_id` exists in `accounts`, `is_group`, `is_active`. (Does not expose cash-flow columns.) |
| `ImportAccountsRequest` | `app/Http/Requests/Accounting/ImportAccountsRequest.php` | `file` required, `mimes:csv,txt`, `max:5120`. |
| `StorePaymentVoucherRequest` | `app/Http/Requests/Accounting/StorePaymentVoucherRequest.php` | `bank_account_id` active asset ledger, `payment_method` (`bank_transfer|cheque|other`), `payment_type` (`direct_expense|payable_settlement`), `lines.*.amount > 0`, **`lines.*.cash_flow_activity` REQUIRED** (`operating|investing|financing`), blocks `bank_account_id` on lines, enforces `liability` on `payable_settlement`. |
| `StoreCashPaymentVoucherRequest` | `app/Http/Requests/Accounting/StoreCashPaymentVoucherRequest.php` | `cash_account_id` active asset ledger, `payment_method` (`cash|other`), `payment_type`, `lines.*.amount > 0`, blocks `cash_account_id` on lines. *Omits `lines.*.cash_flow_activity` rule!* |
| `StoreCashReceiptVoucherRequest` | `app/Http/Requests/Accounting/StoreCashReceiptVoucherRequest.php` | `receiving_account_id` active asset ledger, `payment_method` (`cash|bank_transfer|cheque|other`), `lines.*.amount > 0`, blocks `receiving_account_id` on lines. *Omits `lines.*.cash_flow_activity` rule!* |
| `StoreCashSalesInvoiceRequest` | `app/Http/Requests/Accounting/StoreCashSalesInvoiceRequest.php` | `receiving_account_id` active asset ledger, `lines.*.account_id` active `revenue` ledger, `lines.*.amount > 0`. |
| `StorePettyCashPaymentVoucherRequest` | `app/Http/Requests/Accounting/StorePettyCashPaymentVoucherRequest.php` | `petty_cash_account_id` active asset ledger, `lines.*.account_id` active `expense` ledger, `lines.*.amount > 0`, blocks `petty_cash_account_id` on lines. |
| `StoreJournalVoucherRequest` | `app/Http/Requests/Accounting/StoreJournalVoucherRequest.php` | `lines` `min:2`, `lines.*.cash_flow_activity` (`nullable|in:operating,investing,financing`), `debit` XOR `credit > 0`, validates currency & taxes, checks balanced totals using `TaxCalculationService::calculateLine()`. |
| `UpdateJournalEntryRequest` | `app/Http/Requests/Accounting/UpdateJournalEntryRequest.php` | `lines` `min:2`, `lines.*.tax_id` nullable exists, `lines.*.cash_flow_activity` (`nullable|in:operating,investing,financing`), `debit` XOR `credit > 0`, checks `totalDebit == totalCredit`. |
