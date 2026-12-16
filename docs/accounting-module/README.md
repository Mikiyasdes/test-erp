# MiniBiz ERP — Accounting Module Technical Documentation & Integration Manual

> **Repository:** `C:\dev\mini-biz-erp`  
> **Documentation Scope:** Evidence-based technical reference and existing-ERP integration guide covering the MiniBiz ERP Accounting Module in its current state (`2026-12-14`), including Chart of Accounts, Fiscal Years & Accounting Periods, Journal Entries, all six Voucher modules, Multi-Currency & Multi-Tax engine, General Ledger, Trial Balance, Balance Sheet, Income Statement, and the partial Cash Flow Statement groundwork.

---

## 1. Executive Summary & Project Status

MiniBiz ERP is a Laravel 13 + Vue 3 + TypeScript + Inertia.js v3 + Tailwind CSS v4 application backed by MySQL (SQLite `:memory:` in automated tests). Rather than storing raw operational documents directly in financial reports, every financial transaction flows through a **two-layer accounting architecture**:

1. **Operational Document Layer:** Six voucher modules (`PaymentVoucher`, `CashPaymentVoucher`, `JournalVoucher`, `CashReceiptVoucher`, `CashSalesInvoice`, `PettyCashPaymentVoucher`) manage business metadata, foreign-currency inputs, line allocations, and polymorphic per-line taxes (`voucher_line_taxes`).
2. **Double-Entry General Ledger Layer:** Posting any draft voucher invokes `App\Services\Accounting\JournalEntryService` (`create()` followed by `post()`), which converts all values into the base reporting currency (**ETB**), enforces debit = credit equality via `App\Support\Accounting\Money` (BCMath fixed-point arithmetic), attaches the entry to an `open` `FiscalYear` and `open` `AccountingPeriod`, and locks ledger figures for reporting (`GeneralLedgerController`, `TrialBalanceController`, `FinancialReportService`).

### Submodule Implementation Matrix (Verified `2026-12-14`)

| Submodule | Backend | Frontend | Tests | Live Status |
|---|---|---|---|---|
| Chart of Accounts & Hierarchy | `Account`, `AccountService`, `AccountController` | `Accounting/Accounts/Index.vue`, `AccountTree.vue` | `AccountingModuleTest`, `AccountImportTest` | **Implemented & Tested** |
| Account CSV Import & Template | `AccountImportService`, `AccountImportController`, `ImportAccountsRequest` | Modal in `Accounts/Index.vue` | `AccountImportTest` (7 tests) | **Implemented & Tested** |
| Fiscal Years & Monthly Periods | `FiscalYear`, `AccountingPeriod`, `FiscalYearService`, `AccountingPeriodService` | `Accounting/FiscalYears/Index.vue`, `Accounting/AccountingPeriods/Index.vue` | Covered as prerequisite across `BalanceSheetTest`, `IncomeStatementTest`, `AccountingModuleTest`, `VoucherMultiCurrencyAndTaxTest` | **Implemented & Tested** (no dedicated controller validation test suite) |
| Journal Entries (View/Edit/Post) | `JournalEntry`, `JournalEntryLine`, `JournalEntryService`, `JournalEntryController` | `JournalEntries/Index.vue`, `Show.vue`, `Edit.vue` | `AccountingModuleTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** (Note: `reverse()` exists on service only; UI `Edit` button shown on posted entries even though `update()` rejects non-drafts) |
| Payment Voucher (PV) | `PaymentVoucher*`, `PaymentVoucherService`, `PaymentVoucherController` | `PaymentVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `SeparateTaxBreakdownTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Cash Payment Voucher (CPV) | `CashPaymentVoucher*`, `CashPaymentVoucherService`, `CashPaymentVoucherController` | `CashPaymentVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Journal Voucher (JV) | `JournalVoucher*`, `JournalVoucherService`, `JournalVoucherController` | `JournalVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Cash Receipt Voucher (CRV) | `CashReceiptVoucher*`, `CashReceiptVoucherService`, `CashReceiptVoucherController` | `CashReceiptVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Cash Sales Invoice (CSI) | `CashSalesInvoice*`, `CashSalesInvoiceService`, `CashSalesInvoiceController` | `CashSalesInvoices/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Petty Cash Payment Voucher (PCPV) | `PettyCashPaymentVoucher*`, `PettyCashPaymentVoucherService`, `PettyCashPaymentVoucherController` | `PettyCashPaymentVouchers/{Index,Create,Show}.vue` | `VoucherMultiCurrencyAndTaxTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| Multi-Currency (`ETB`, `USD`, `EUR`, `GBP`) | `App\Enums\Currency`, `Currency`, `CurrencyService`, `CurrencySeeder` | `CurrencyExchangeFields.vue`, `decimalMoney.ts` | `MoneyAndCurrencyTest`, `VoucherMultiCurrencyAndTaxTest` | **Implemented & Tested** |
| Multi-Tax & Configuration | `Tax`, `VoucherLineTax`, `TaxCalculationService`, `TaxAccountResolver`, `VoucherTaxPostingHelper`, `TaxConfigurationController` | `Taxes/Index.vue`, `TaxMultiSelect.vue`, `VoucherCalculationSummary.vue`, `VoucherShowTaxSummary.vue`, `taxCalculator.ts` | `TaxCalculationAndSeederTest`, `VoucherMultiCurrencyAndTaxTest`, `SeparateTaxBreakdownTest`, `JournalEntryTaxFilterTest` | **Implemented & Tested** |
| General Ledger (Single + All Accounts + Tax Filter) | `GeneralLedgerController` | `Accounting/GeneralLedger/Index.vue` | `AccountingModuleTest`, `GeneralLedgerAllAccountsTest` | **Implemented & Tested** |
| Trial Balance | `TrialBalanceController` | `Accounting/TrialBalance/Index.vue` | `AccountingModuleTest`, `VoucherMultiCurrencyAndTaxTest` | **Implemented & Tested** |
| Balance Sheet | `FinancialReportService::balanceSheet()`, `BalanceSheetController` | `Accounting/BalanceSheet/Index.vue` | `BalanceSheetTest` (3 tests) | **Implemented & Tested** |
| Income Statement | `FinancialReportService::incomeStatement()`, `IncomeStatementController` | `Accounting/IncomeStatement/Index.vue` | `IncomeStatementTest` (3 tests) | **Implemented & Tested** |
| Cash Flow Statement | Account columns + line `cash_flow_activity` columns on 5 tables + import validation + service passthrough | Inputs on `PV`, `CPV`, `CRV`, `JV`, `JE Edit` | `AccountImportTest`, `JournalEntryTaxFilterTest`, `VoucherMultiCurrencyAndTaxTest` (storage/propagation only) | **Partial Infrastructure ONLY — NO report service, controller, route, or UI exists** |

---

## 2. Recommended Reading Order

1. **[01-project-architecture.md](./01-project-architecture.md)** — Overall MiniBiz ERP stack, Laravel/Inertia/Vue/Wayfinder wiring, authentication, and application layout.
2. **[02-accounting-module-overview.md](./02-accounting-module-overview.md)** — Submodule map, two-layer ledger philosophy, and how vouchers, taxes, fiscal periods, and reports fit together.
3. **[03-database-schema.md](./03-database-schema.md)** — All 29 accounting/supporting migrations (`37` total migrations in project), exact columns, constraints, indexes, and ER diagrams.
4. **[04-models-and-relationships.md](./04-models-and-relationships.md)** — Eloquent models, traits, casts, scopes, immutability boot guards, and polymorphic relationships.
5. **[05-services-and-business-logic.md](./05-services-and-business-logic.md)** — Deep dive into `JournalEntryService`, `VoucherTaxPostingHelper`, `TaxCalculationService`, `FinancialReportService`, `FiscalYearService`, `AccountImportService`, and `Money`.
6. **[06-controllers-routes-and-requests.md](./06-controllers-routes-and-requests.md)** — All routes (`routes/web.php`), controllers, Form Requests, and server-side validation rules.
7. **[07-frontend-implementation.md](./07-frontend-implementation.md)** — Vue 3 pages, DrongoERP reusable components, `SearchableSelect`, live decimal math (`decimalMoney.ts`, `taxCalculator.ts`), and layout divergence.
8. **[08-accounting-workflows.md](./08-accounting-workflows.md)** — End-to-end accounting (debit/credit) and software execution flows with Mermaid sequence diagrams.
9. **[09-terminal-commands-and-implementation-history.md](./09-terminal-commands-and-implementation-history.md)** — Chronological implementation stages (`2026-12-02` to `2026-12-13`), recovered vs. inferred commands, and missing-git-repo disclosures.
10. **[10-testing-and-quality-assurance.md](./10-testing-and-quality-assurance.md)** — Pest test suite (`83` tests / `945` assertions passing), Vue TypeScript checks, fixtures, and coverage gaps.
11. **[11-existing-erp-integration-guide.md](./11-existing-erp-integration-guide.md)** — Step-by-step guide to porting and adapting this Accounting Module into another already-existing Laravel/Vue ERP.
12. **[12-accounting-rules-and-design-decisions.md](./12-accounting-rules-and-design-decisions.md)** — Financial invariants, why each rule exists, and exact technical enforcement (plus observed inconsistencies).
13. **[13-cash-flow-statement-status-and-implementation.md](./13-cash-flow-statement-status-and-implementation.md)** — Exact audit of what Cash Flow groundwork exists vs. what is missing, and how to build the Indirect Method report.
14. **[14-complete-file-reference.md](./14-complete-file-reference.md)** — Master inventory of every accounting backend file, migration, seeder, Vue component/page, TypeScript utility, and test.
15. **[15-deployment-and-maintenance.md](./15-deployment-and-maintenance.md)** — Production/new-machine deployment, seeders, period closing, backups, and operational caveats.

---

## 3. Baseline Verification Snapshot (Observed `2026-12-14`)

- `php artisan migrate:status`: All **37** migrations (`0001_01_01_000000` through `2026_12_13_204444`) show `Ran` across batches `1–29`.
- `php artisan route:list`: **92** routes registered (`routes/web.php` + `routes/settings.php` + framework/Fortify routes).
- `php artisan test`: **83 passed (83 tests, 945 assertions)** using SQLite `:memory:` (`phpunit.xml`).
- `npm run types:check` (`vue-tsc --noEmit`): **0 errors**.
