# 13 — Cash Flow Statement: Current Status & Implementation Blueprint

> **Related Docs:** [03-database-schema.md](./03-database-schema.md) · [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [08-accounting-workflows.md](./08-accounting-workflows.md) · [12-accounting-rules-and-design-decisions.md](./12-accounting-rules-and-design-decisions.md)

> [!CAUTION]
> **Implementation Status:** **NOT IMPLEMENTED AS A REPORT.** Only schema groundwork, Chart of Accounts import metadata, and partial voucher-line activity tagging exist in `C:\dev\mini-biz-erp` as of `2026-12-14`. No Cash Flow Statement service method, controller, route, UI page, or report calculation test exists yet.

---

## 1. Exact Audit: What Already Exists vs. What Is Missing

### Existing Infrastructure (Verified in Repository)

1. **Database Columns & Indexes:**
   - `accounts` (`2026_12_11_185800_add_cash_flow_classifications_to_accounts_table.php`):
     - `is_cash_equivalent` (`boolean`, default `false`)
     - `cash_flow_category` (`enum('operating', 'investing', 'financing')`, nullable, indexed with `type`)
     - `cash_flow_adjustment` (`enum('add_back', 'deduct')`, nullable)
   - `journal_entry_lines` (`2026_12_12_074014`): `cash_flow_activity` (`enum('operating', 'investing', 'financing')`, nullable, indexed)
   - `journal_voucher_lines` (`2026_12_13_191925`): `cash_flow_activity` (enum, nullable, indexed)
   - `payment_voucher_lines`, `cash_payment_voucher_lines`, `cash_receipt_voucher_lines` (`2026_12_13_204444`): `cash_flow_activity` (enum, nullable, indexed)
2. **Models & Validation Support:**
   - `Account::$fillable` includes all 3 columns; `Account::$attributes` defaults `is_cash_equivalent => false`.
   - `JournalEntryLine`, `JournalVoucherLine`, `PaymentVoucherLine`, `CashPaymentVoucherLine`, `CashReceiptVoucherLine` all expose `cash_flow_activity` in `$fillable`.
   - `AccountImportService` & `AccountImportController::template()` validate and import the 10-column CSV with rules: group accounts cannot have any CF attributes; `is_cash_equivalent` must be active `asset` ledger without `cash_flow_category`/`cash_flow_adjustment`; `cash_flow_category` only on `asset`/`liability`/`equity`; `cash_flow_adjustment` only on `revenue`/`expense`. (Tested in `AccountImportTest`.)
   - `VoucherTaxPostingHelper::buildJournalLinesForPosting()` enforces `$settlementAccount->is_cash_equivalent === true` before posting `PV`, `CPV`, `PCPV`, `CRV`, `CSI`, and copies `$line->cash_flow_activity` (or `'operating'` when `$defaultOperatingCashFlow === true`) onto the **settlement cash/bank `JournalEntryLine`**!
   - `JournalEntryService::create()`, `update()`, `reverse()`, and `JournalVoucherService` propagate `cash_flow_activity` to `journal_entry_lines`. (Tested in `JournalEntryTaxFilterTest` and `VoucherMultiCurrencyAndTaxTest`.)
3. **Frontend Support:**
   - `PaymentVouchers/Create.vue`, `CashPaymentVouchers/Create.vue`, `CashReceiptVouchers/Create.vue` (required select), `JournalVouchers/Create.vue` (optional select), `JournalEntries/Edit.vue` (optional select).

### What Is Missing (Observed Gaps)

1. **No Report Calculation Logic:** `FinancialReportService` only has `balanceSheet()` and `incomeStatement()`. There is **no** `cashFlowStatement(string $startDate, string $endDate)` method.
2. **No Controller, Route, Sidebar Entry, or Vue Page:** `routes/web.php` and `AppSidebar.vue` contain no Cash Flow route or menu item; `resources/js/pages/Accounting/` has no Cash Flow view.
3. **Missing Validation Rules on `CPV` & `CRV` FormRequests:** `StoreCashPaymentVoucherRequest` and `StoreCashReceiptVoucherRequest` do **not** declare `'lines.*.cash_flow_activity'` validation rules (unlike `StorePaymentVoucherRequest` which requires it and `StoreJournalVoucherRequest` which validates `'nullable|in:operating,investing,financing'`), meaning `$request->validated()` **drops** `cash_flow_activity` on `CPV` and `CRV` submissions! (Note: `CashPaymentVoucherService` and `CashReceiptVoucherService` attempt to read `$line['cash_flow_activity'] ?? null`, which evaluates to `null` when passed `$request->validated()`!)
4. **Missing DB Column & UI on `CSI` & `PCPV`:** `cash_sales_invoice_lines` and `petty_cash_payment_voucher_lines` have no `cash_flow_activity` column; instead `CashSalesInvoiceService` and `PettyCashPaymentVoucherService` pass `defaultOperatingCashFlow: true` so settlement lines default to `'operating'`.
5. **Missing Cash Flow Fields on `Accounts/Index.vue` Create Modal & `StoreAccountRequest`:** Accounts created through the UI modal cannot set `is_cash_equivalent`, `cash_flow_category`, or `cash_flow_adjustment` (only CSV import or DB seeding sets them!).

---

## 2. Recommended Indirect-Method Implementation Architecture

### Core Accounting Principle (Avoiding Double Counting)
In MiniBiz ERP, **Direct Cash Movement** (tagged on cash-equivalent `journal_entry_lines.cash_flow_activity`) and **Indirect Working Capital / Non-Cash Adjustments** (derived from Net Income + `accounts.cash_flow_category` + `accounts.cash_flow_adjustment`) are two different views of the same ledger. **Never sum both together**, or cash changes will be counted twice!

Under the **Indirect Method**:

1. **Starting Point (`Net Income`):** Reuse `FinancialReportService::incomeStatement($startDate, $endDate)['net_income']` (computed from posted `revenue` and `expense` lines between `$startDate` and `$endDate`).
2. **Non-Cash Adjustments (`accounts.cash_flow_adjustment`):**
   - For active/historical `expense` or `revenue` accounts with `cash_flow_adjustment = 'add_back'` (e.g., Depreciation Expense), add back period net expense (`debit - credit`).
   - For non-cash gains (`cash_flow_adjustment = 'deduct'`), subtract net revenue/gain.
3. **Working Capital, Investing & Financing Changes (`accounts.cash_flow_category`, excluding `is_cash_equivalent = true` accounts):**
   - Compute balance change (`closing_balance_as_of_endDate - opening_balance_before_startDate`) for every non-cash-equivalent `asset`, `liability`, and `equity` account using asset sign convention:
     - Increase in Asset -> **Cash Outflow (`-ΔAsset`)**
     - Increase in Liability / Equity -> **Cash Inflow (`+ΔLiability / +ΔEquity`)**
   - Group each account's signed cash impact into `operating`, `investing`, or `financing` using `accounts.cash_flow_category`.
   - *(Note on Direct Activity Override vs. Pure Indirect Balance Sheet Delta: Reserve `journal_entry_lines.cash_flow_activity` for drill-down reconciliation / Direct Method reporting rather than mixing it into Indirect Balance Sheet deltas unless explicitly reconciled per account to avoid double-counting.)*
4. **Cash Reconciliation Check (`Opening Cash + Net Change in Cash === Closing Cash`):**
   - Query sum of `(debit - credit)` across all accounts where `is_cash_equivalent = true`:
     - `Opening Cash` (`entry_date < $startDate`)
     - `Closing Cash` (`entry_date <= $endDate`)
     - `Actual Cash Change = Closing Cash - Opening Cash`
     - Verify `Operating + Investing + Financing === Actual Cash Change` (expose `unclassified_difference` or `is_reconciled` warning if any non-cash-equivalent balance-sheet account lacks `cash_flow_category`).

---

## 3. Recommended Implementation Sequence

1. **Fix `Account` UI & FormRequests first:**
   - Expose `is_cash_equivalent`, `cash_flow_category`, and `cash_flow_adjustment` in `StoreAccountRequest`, `AccountService`, and `Accounts/Index.vue` (with edit support if needed).
   - Add `'lines.*.cash_flow_activity' => ['nullable', 'in:operating,investing,financing']` (or `'required'` for `CPV`/`CRV`) in `StoreCashPaymentVoucherRequest` and `StoreCashReceiptVoucherRequest` so `$request->validated()` stops stripping the UI selection!
2. **Implement `FinancialReportService::cashFlowStatement(string $startDate, string $endDate): array`:** Using BCMath `Money`, returning Operating, Investing, Financing sections, `net_cash_change`, `opening_cash`, `closing_cash`, `is_reconciled`, and `unclassified_accounts` diagnostic list.
3. **Add Controller, Route, Sidebar Item & Vue Page:** `CashFlowStatementController`, `/cash-flow-statement` (`cash-flow-statement.index`), `AppSidebar.vue` link, `resources/js/pages/Accounting/CashFlowStatement/Index.vue` using Drongo components.
4. **Add Feature Tests (`tests/Feature/Accounting/CashFlowStatementTest.php`):** Cover Depreciation add-back, AR/AP working-capital movements, Equipment purchase (`investing`), Loan/Equity issuance (`financing`), cash-equivalent reconciliation equality, and unclassified balance-sheet warnings.
