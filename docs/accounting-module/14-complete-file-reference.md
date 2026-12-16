# 14 — Complete Accounting File Reference Inventory

> **Related Docs:** [README.md](./README.md) · [04-models-and-relationships.md](./04-models-and-relationships.md) · [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [06-controllers-routes-and-requests.md](./06-controllers-routes-and-requests.md) · [07-frontend-implementation.md](./07-frontend-implementation.md)

Every file verified to belong to or directly power the Accounting Module in `C:\dev\mini-biz-erp`.

---

## 1. Enums, Support Utilities & Core Providers

| File Path | Purpose & Key Symbols | Dependencies / Consumers |
|---|---|---|
| `app/Enums/Currency.php` | Backed string enum (`ETB`, `USD`, `EUR`, `GBP`) with `label()`, `symbol()`, `isBase()`, `sortOrder()`, `options()`, `tryFromNormalized()`. | Used by `CurrencyService`, `Currency` model, `HasCurrencyAndTaxRules`. |
| `app/Support/Accounting/Money.php` | BCMath decimal engine (`INTERNAL_SCALE = 8`, HALF_UP `round()`, `add()`, `sub()`, `mul()`, `div()`, `comp()`, `convertToBase()`, `percentageOf()`). | Used across `JournalEntryService`, `TaxCalculationService`, `JournalVoucherService`, `FinancialReportService`, `GeneralLedgerController`, `TaxConfigurationController`. |
| `app/Http/Middleware/HandleInertiaRequests.php` | Shares `auth.user`, `flash.success`, `flash.error`, `sidebarOpen`. | Global web middleware in `bootstrap/app.php`. |
| `routes/web.php` | Registers all accounting routes inside `auth` + `verified`. | Target for Wayfinder TypeScript route codegen. |

---

## 2. Models & Traits (`app/Models/Accounting/`)

| File Path | Table | Key Relations & Business Rules |
|---|---|---|
| `app/Models/Accounting/Account.php` | `accounts` | `parent()`, `children()`, `journalEntryLines()`, `paymentVoucherLines()`; includes `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`. |
| `app/Models/Accounting/FiscalYear.php` | `fiscal_years` | `accountingPeriods()`, `creator()`, `closer()`. |
| `app/Models/Accounting/AccountingPeriod.php` | `accounting_periods` | `fiscalYear()`, `closer()`. |
| `app/Models/Accounting/JournalEntry.php` | `journal_entries` | `lines()`, `fiscalYear()`, `accountingPeriod()`, `reversedEntry()`, `reversal()`, 6 source-voucher `hasOne` links, `resolveSourceVoucher()`, `scopeFilterByTax()`, `booted()` immutability guard. |
| `app/Models/Accounting/JournalEntryLine.php` | `journal_entry_lines` | `journalEntry()`, `account()`, `tax()`, `ensureParentIsDraft()` guard. |
| `app/Models/Accounting/Currency.php` | `currencies` | `toEnum()`, `scopeActive()`, `scopeOrdered()`. |
| `app/Models/Accounting/Tax.php` | `taxes` | `outputAccount()`, `inputAccount()`, `scopeActive()`, `scopeOrdered()`. |
| `app/Models/Accounting/VoucherLineTax.php` | `voucher_line_taxes` | `taxable()` (`MorphTo`), `tax()`, `postedAccount()`. |
| `app/Models/Accounting/Concerns/HasVoucherTaxes.php` | — | Shared `taxes(): MorphMany` trait for all 6 voucher line models. |
| `app/Models/Accounting/PaymentVoucher.php` & `PaymentVoucherLine.php` | `payment_vouchers`, `payment_voucher_lines` | `bankAccount()`, `lines()`, `taxes()`, `cash_flow_activity` fillable. |
| `app/Models/Accounting/CashPaymentVoucher.php` & `CashPaymentVoucherLine.php` | `cash_payment_vouchers`, `cash_payment_voucher_lines` | `cashAccount()`, `lines()`, `taxes()`, `cash_flow_activity` fillable. |
| `app/Models/Accounting/CashReceiptVoucher.php` & `CashReceiptVoucherLine.php` | `cash_receipt_vouchers`, `cash_receipt_voucher_lines` | `receivingAccount()`, `lines()`, `taxes()`, `cash_flow_activity` fillable. |
| `app/Models/Accounting/CashSalesInvoice.php` & `CashSalesInvoiceLine.php` | `cash_sales_invoices`, `cash_sales_invoice_lines` | `receivingAccount()`, `lines()`, `taxes()` (no `cash_flow_activity`). |
| `app/Models/Accounting/PettyCashPaymentVoucher.php` & `PettyCashPaymentVoucherLine.php` | `petty_cash_payment_vouchers`, `petty_cash_payment_voucher_lines` | `pettyCashAccount()`, `lines()`, `taxes()` (no `cash_flow_activity`). |
| `app/Models/Accounting/JournalVoucher.php` & `JournalVoucherLine.php` | `journal_vouchers`, `journal_voucher_lines` | Dual-sided (`debit_currency`, `credit_currency`, `debit`, `credit`, `cash_flow_activity`), `taxes()`. |

---

## 3. Services (`app/Services/Accounting/`)

| File Path | Responsibilities & Core Public Methods |
|---|---|
| `AccountService.php` | `getTree()`, `create()` (hierarchy & parent validation). |
| `AccountImportService.php` | `importCsv()` (7-col & 10-col CSV parser, topological parent resolution, CF classification validation). |
| `CurrencyService.php` | `getActiveCurrencies()`, `resolveCurrencyAndRate()`. |
| `TaxCalculationService.php` | `getActiveTaxes()`, `calculateLine()` (independent percentage/manual calc, duplicate/payable-settlement guard, ETB conversion). |
| `TaxAccountResolver.php` | `resolveAccountForTax()` (`sale` -> `output_account_id`, `purchase` -> `input_account_id`). |
| `VoucherTaxPostingHelper.php` | `prepareSingleAmountVoucher()`, `persistLineTaxes()`, `buildJournalLinesForPosting()`, `summarizeTaxBreakdownFromLines()`. |
| `FiscalYearService.php` | `create()` (overlap guard + auto monthly periods), `open()`, `close()`. |
| `AccountingPeriodService.php` | `close()`. |
| `JournalEntryService.php` | `create()`, `post()` (open FY/Period gate), `update()` (draft only), `reverse()`. |
| `PaymentVoucherService.php` | `create()`, `post()` (`purchase`, `isPayableCapable: true`). |
| `CashPaymentVoucherService.php` | `create()`, `post()` (`purchase`, `isPayableCapable: true`). |
| `CashReceiptVoucherService.php` | `create()`, `post()` (`sale`, `isPayableCapable: false`). |
| `CashSalesInvoiceService.php` | `create()`, `post()` (`sale`, `defaultOperatingCashFlow: true`). |
| `PettyCashPaymentVoucherService.php` | `create()`, `post()` (`purchase`, `defaultOperatingCashFlow: true`). |
| `JournalVoucherService.php` | `create()`, `post()` (dual-sided, tax-capable, `0.05 ETB` rounding diff tolerance). |
| `FinancialReportService.php` | `balanceSheet($asOfDate)`, `incomeStatement($startDate, $endDate)`. |

---

## 4. Controllers & Form Requests (`app/Http/`)

- **Controllers (`app/Http/Controllers/Accounting/`):** `AccountController`, `AccountImportController`, `FiscalYearController`, `AccountingPeriodController`, `TaxConfigurationController`, `JournalEntryController`, `JournalVoucherController`, `PaymentVoucherController`, `CashPaymentVoucherController`, `CashReceiptVoucherController`, `CashSalesInvoiceController`, `PettyCashPaymentVoucherController`, `GeneralLedgerController`, `TrialBalanceController`, `BalanceSheetController`, `IncomeStatementController`.
- **Form Requests (`app/Http/Requests/Accounting/`):** `Concerns/HasCurrencyAndTaxRules`, `StoreAccountRequest`, `ImportAccountsRequest`, `UpdateJournalEntryRequest`, `StoreJournalVoucherRequest`, `StorePaymentVoucherRequest`, `StoreCashPaymentVoucherRequest`, `StoreCashReceiptVoucherRequest`, `StoreCashSalesInvoiceRequest`, `StorePettyCashPaymentVoucherRequest`.

---

## 5. Migrations & Seeders (`database/`)

- **Migrations (`database/migrations/`):** `33` accounting migrations spanning `2026_12_02_111003_create_accounts_table.php` through `2026_12_13_204444_add_cash_flow_activity_to_payment_voucher_lines.php` (full table & history in [03-database-schema.md](./03-database-schema.md)).
- **Seeders (`database/seeders/`):** `DatabaseSeeder.php`, `CurrencySeeder.php` (`ETB`, `USD`, `EUR`, `GBP`), `TaxAccountSeeder.php` (creates `1000`, `1100`, `2000`, `2100`, `5000`, `1140` Input VAT, `1150` WHT Receivable, `2110` Output VAT, `2120` WHT Payable, `2130` Excise Tax Payable, `5210` Excise Tax Expense and maps `vat_0`, `vat_15`, `wht_3`, `wht_30`, `vat_30`, `excise`).

---

## 6. Frontend Assets (`resources/js/`)

- **Shell & Sidebar:** `app.ts`, `layouts/AppLayout.vue`, `layouts/app/AppSidebarLayout.vue`, `components/AppSidebar.vue`, `components/AppSidebarHeader.vue`.
- **Utilities & Types:** `types/accounting.ts`, `lib/decimalMoney.ts`, `lib/taxCalculator.ts`, `lib/accountingFormat.ts`, `lib/flashToast.ts`.
- **Reusable Accounting Components (`components/Accounting/`):** `AccountRows.vue`, `AccountTree.vue`, `CurrencyExchangeFields.vue`, `DrongoFilterDrawer.vue`, `DrongoKpiStrip.vue`, `DrongoModal.vue`, `DrongoPageHeader.vue`, `DrongoStatusBadge.vue`, `DrongoTableCard.vue`, `SearchableSelect.vue`, `TaxMultiSelect.vue`, `VoucherCalculationSummary.vue`, `VoucherShowTaxSummary.vue`.
- **Accounting Pages (`pages/Accounting/`):**
  - `Accounts/Index.vue`, `Taxes/Index.vue`, `FiscalYears/Index.vue`, `AccountingPeriods/Index.vue`
  - `BalanceSheet/Index.vue`, `IncomeStatement/Index.vue`, `GeneralLedger/Index.vue`, `TrialBalance/Index.vue`
  - `JournalEntries/{Index,Show,Edit}.vue`
  - `JournalVouchers/{Index,Create,Show}.vue`
  - `PaymentVouchers/{Index,Create,Show}.vue`
  - `CashPaymentVouchers/{Index,Create,Show}.vue`
  - `CashReceiptVouchers/{Index,Create,Show}.vue`
  - `CashSalesInvoices/{Index,Create,Show}.vue`
  - `PettyCashPaymentVouchers/{Index,Create,Show}.vue`

---

## 7. Automated Tests (`tests/`)

- **Unit (`tests/Unit/Accounting/`):** `MoneyAndCurrencyTest.php`, `TaxCalculationAndSeederTest.php`.
- **Feature (`tests/Feature/Accounting/`):** `AccountImportTest.php`, `AccountingModuleTest.php`, `BalanceSheetTest.php`, `GeneralLedgerAllAccountsTest.php`, `IncomeStatementTest.php`, `JournalEntryTaxFilterTest.php`, `SeparateTaxBreakdownTest.php`, `VoucherMultiCurrencyAndTaxTest.php`.
