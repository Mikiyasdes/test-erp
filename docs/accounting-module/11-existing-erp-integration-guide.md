# 11 — Guide: Integrating This Accounting Module into an Existing ERP

> **Related Docs:** [01-project-architecture.md](./01-project-architecture.md) · [03-database-schema.md](./03-database-schema.md) · [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [12-accounting-rules-and-design-decisions.md](./12-accounting-rules-and-design-decisions.md) · [15-deployment-and-maintenance.md](./15-deployment-and-maintenance.md)

This guide explains how to introduce the MiniBiz ERP Accounting Module into an **already-existing** Laravel + Vue/Inertia ERP without rewriting existing operational modules (Sales, Inventory, Procurement, HR, CRM) or causing table/route/layout collisions.

---

## 1. Portability Classification Matrix

| Category | Components from MiniBiz | Adaptation Strategy in Target ERP |
|---|---|---|
| **A. Directly Reusable (Minimal Changes)** | `App\Support\Accounting\Money`, `App\Enums\Currency`, `Account`, `FiscalYear`, `AccountingPeriod`, `JournalEntry`, `JournalEntryLine`, `Currency`, `Tax`, `VoucherLineTax`, `HasVoucherTaxes`, `CurrencyService`, `TaxCalculationService`, `TaxAccountResolver`, `JournalEntryService`, `FinancialReportService`, `decimalMoney.ts`, `taxCalculator.ts`, `types/accounting.ts` | Copy namespaces cleanly; only adjust `User::class` FK namespace if your user model differs, and check `Money` requires `ext-bcmath`. |
| **B. Needs Schema / Service Adaptation** | Six standalone voucher modules (`PV`, `CPV`, `JV`, `CRV`, `CSI`, `PCPV`), `VoucherTaxPostingHelper`, `JournalEntry::resolveSourceVoucher()`, `scopeFilterByTax()`, migrations | Fix MySQL `tax_id` migration ordering before running fresh migrations (`taxes` BEFORE `journal_entry_lines`). Add/map polymorphic or FK references if your ERP already has Invoices/Purchase Orders/Vendor Bills. |
| **C. Depends on Target ERP Architecture** | Route middleware (`auth`, `verified`), FormRequest `authorize()`, sidebar menu (`AppSidebar.vue`), Inertia shared props (`HandleInertiaRequests`), UI design tokens (`Drongo*` styling) | Wire into your ERP's RBAC (`spatie/laravel-permission` or Laravel Policies), replace `Drongo*` Tailwind shell with your existing layout, and add permission checks to every controller/request. |
| **D. MiniBiz-Specific Patterns NOT to Copy Blindly** | `uniqid()` temporary voucher numbers, hardcoded ETB as base currency, missing authorization (`authorize(): true`), `TrialBalanceController` float arithmetic & active-only filtering, missing `cash_flow_activity` column on `CSI`/`PCPV` and missing validation on `CPV`/`CRV` requests, unexposed `JournalEntryService::reverse()` route | Replace `uniqid()` with gapless/locking sequence counters (`fiscal_year + seq`), make base currency configurable, unify `TrialBalanceController` to use `Money` (BCMath), and expose `JournalEntryService::reverse()` UI/route cleanly. |

---

## 2. Step-by-Step Integration Sequence

### Stage 1: Assessment & Collision Audit
1. Check existing tables for name collisions: `accounts`, `journal_entries`, `journal_entry_lines`, `currencies`, `taxes`, `fiscal_years`, `accounting_periods`, `payment_vouchers`, `cash_sales_invoices`, etc. Prefix tables (`acc_*`) ONLY if collisions exist — otherwise keep names consistent with Eloquent models.
2. Verify PHP extensions (`ext-bcmath`, `ext-pdo_mysql`) and verify `User` model table (`users`) and primary key type (`bigint unsigned`).
3. Map your ERP's base currency (MiniBiz assumes `'ETB'` inside `Currency::isBase()`, `CurrencyService`, `TaxCalculationService`, `JournalEntryService`, and `VoucherTaxPostingHelper`). Extract a `config('accounting.base_currency', 'ETB')` constant if integrating into a non-ETB ERP.

### Stage 2: Migrations Ordering Fix (Critical!)
In MiniBiz, `2026_12_03_141013_create_journal_entry_lines_table.php` declares `$table->foreignId('tax_id')->constrained('taxes')` BEFORE `2026_12_10_000003_create_taxes_and_voucher_line_taxes_tables.php` creates `taxes`.
When copying migrations into an existing MySQL ERP, consolidate or reorder them into strict topological dependency order:
1. `accounts` (with `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`)
2. `currencies` & `taxes`
3. `fiscal_years` -> `accounting_periods`
4. `journal_entries` (with `currency_code`, `exchange_rate`, `reverses_entry_id`, `fiscal_year_id`, `accounting_period_id`)
5. `journal_entry_lines` (with `tax_id`, `cash_flow_activity`, and MySQL `CHECK` constraints)
6. Voucher header & line tables + `voucher_line_taxes`.

### Stage 3: Models, Enums & Core Services
1. Port `App\Enums\Currency`, `App\Support\Accounting\Money`, and `App\Models\Accounting\*`.
2. Port `CurrencyService`, `TaxCalculationService`, `TaxAccountResolver`, `FiscalYearService`, `AccountingPeriodService`, `AccountService`, `AccountImportService`, `JournalEntryService`, `FinancialReportService`, and `VoucherTaxPostingHelper`.
3. Run `CurrencySeeder` and `TaxAccountSeeder` (or adapt `TaxAccountSeeder` account codes `1140`, `1150`, `2110`, `2120`, `2130`, `5210` if your target ERP's Chart of Accounts uses a different numbering scheme!).

### Stage 4: Connecting Target ERP Operational Modules (Sales, Purchases, Payroll, Inventory)
Do **not** allow external ERP modules to write rows directly to `journal_entries`. Instead:
- Treat external ERP modules (e.g., `PurchaseOrder`, `VendorBill`, `SalesOrder`, `PayrollRun`) as **voucher producers** that assemble balanced ETB lines and call:
  1. `TaxCalculationService::calculateLine()` / `TaxAccountResolver` (if taxed),
  2. `JournalEntryService::create($payload, $userId)`,
  3. `JournalEntryService::post($entry->id, $userId)`.
- Store `journal_entry_id` FK on the operational document table and add a `hasOne` relation on `JournalEntry` plus a match arm inside `JournalEntry::resolveSourceVoucher()` and `JournalEntry::scopeFilterByTax()`.
- **Note for Inventory/COGS:** MiniBiz currently posts purchases directly to Expense (`PCPV`) or arbitrary ledger accounts (`PV`/`CPV`), and sales directly to Revenue (`CSI`) without Inventory/COGS valuation lines. Existing ERP Inventory modules should pass both Revenue (`DR Cash / CR Sales`) and COGS (`DR COGS / CR Inventory`) lines when calling `JournalEntryService::create()`.

### Stage 5: Routes, Security & Permissions
1. Wrap routes in a dedicated prefix/group (e.g., `routes/accounting.php`) loaded by `bootstrap/app.php` to avoid polluting `routes/web.php`.
2. Replace `authorize(): bool { return true; }` on every `app/Http/Requests/Accounting/*` class and add middleware/Policy checks differentiating at least:
   - **Bookkeeper / Clerk:** Create & view draft vouchers (`*.create`, `*.store`, `*.index`, `*.show`).
   - **Accountant / Supervisor:** Post vouchers & journal entries (`*.post`), manage CoA (`accounts.*`).
   - **Finance Controller / Admin:** Manage Fiscal Years (`fiscal-years.*`), close Accounting Periods (`accounting-periods.close`), edit Tax Configuration (`taxes.*`), and reverse posted entries (`journal-entries.reverse`).

### Stage 6: Frontend Integration
1. Port `resources/js/lib/decimalMoney.ts`, `resources/js/lib/taxCalculator.ts`, and `resources/js/types/accounting.ts` (note these have zero CSS/UI coupling and can be dropped into any Vite + TypeScript setup).
2. Port functional widgets (`CurrencyExchangeFields.vue`, `TaxMultiSelect.vue`, `SearchableSelect.vue`, `VoucherCalculationSummary.vue`, `VoucherShowTaxSummary.vue`), swapping the `Drongo*` presentational wrappers (`DrongoPageHeader`, `DrongoTableCard`, `DrongoModal`, etc.) for your target ERP's design system if you already have one.
3. Ensure your main persistent Inertia layout does **not** double-wrap pages (avoid nesting `<AppLayout>` inside pages when `createInertiaApp({ layout })` already applies it).

---

## 3. Common Integration Pitfalls

1. **Forgetting to Create & Open a Fiscal Year Before Posting:** Any test or production posting via `JournalEntryService::post()` will fail with `ValidationException('entry_date')` until an `open` `FiscalYear` and `open` `AccountingPeriod` cover `entry_date`.
2. **Forgetting `is_cash_equivalent = true` on Bank/Cash Accounts:** `VoucherTaxPostingHelper::buildJournalLinesForPosting()` blocks posting any `PV`, `CPV`, `CRV`, `CSI`, or `PCPV` whose settlement account has `is_cash_equivalent = false` — even though the current `Accounts/Index.vue` modal does not expose that checkbox! Ensure your CoA UI allows setting `is_cash_equivalent`.
3. **Mixing Float & BCMath Reporting:** Do not copy `TrialBalanceController`'s `(float)` rounding pattern; use `Money::add`/`sub`/`comp` uniformly across all reports.
4. **Exposing Edit Instead of Reversal on Posted Entries:** Expose a `POST /journal-entries/{id}/reverse` endpoint wired to `JournalEntryService::reverse()`, and hide Edit links whenever `status === 'posted'`.
