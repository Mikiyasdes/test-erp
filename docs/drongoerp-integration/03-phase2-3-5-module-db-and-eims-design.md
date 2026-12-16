# Phases 2–7: Module, Database, Multi-Company, EIMS & Security Design

---

## Phase 2: Native Accounting Integration Architecture (`app/` / `engine/` + `resources/src/`)

DrongoERP's root directory contains `app/`, `engine/`, `routes/`, `database/`, `modules_statuses.json`, and a unified Vue SPA under `resources/src/views/app/pages/accounting/` (with **no** top-level `modules/` folder). Therefore, instead of forcing an unused `modules/Accounting/` folder, the Accounting integration should follow DrongoERP's **actual** backend (`app/` or `engine/`, pending verification) and register SPA screens directly inside `resources/src/views/app/pages/accounting/` and `resources/src/router.js` **[REQUIRES `app/` vs `engine/` VERIFICATION]**.

### Confirmed Target Frontend & Expected Backend Layout

```text
Backend (align to app/ vs engine/ once inspected):
├── app/ (or engine/)
│   ├── Support/Accounting/Money.php          # Downgraded PHP 7.4+ BCMath helper
│   ├── Enums/Currency.php                    # Downgraded PHP 7.4+ Currency class
│   ├── Models/ (or Models/Accounting/)       # $casts = [...] (Laravel <=10), extended existing Account/JE or new voucher models
│   ├── Services/Accounting/                  # JournalEntryService, TaxCalculationService, TaxAccountResolver, VoucherTaxPostingHelper, FinancialReportService, FiscalYearService
│   ├── Http/Controllers/ (API JSON)          # Extends/enhances existing accounting API controllers + adds Vouchers, FiscalYears, Periods, Taxes, IncomeStatement, CashFlow
│   └── Http/Requests/Accounting/             # DrongoERP RBAC authorize() + Rule::in / regex decimal rules
├── database/migrations/                      # Non-destructive, dependency-ordered additive migrations
└── routes/api.php                            # Sanctum/Passport/Session authenticated accounting endpoints

Frontend (Confirmed SPA layout in resources/src/):
└── resources/src/
    ├── router.js                             # Add/update accounting & financial report routes
    ├── translations/                         # Add English + Amharic (amh) accounting & tax strings
    ├── utils/                                # Pure JS decimalMoney.js + taxCalculator.js (port of TS fixed-point BigInt engines)
    └── views/app/pages/accounting/
        ├── chart_of_accounts.vue             # Enhance existing page: parent/group hierarchy, is_cash_equivalent, CF flags, 10-col CSV import
        ├── fiscal_years.vue                  # NEW: Fiscal year lifecycle (draft -> open -> closed)
        ├── accounting_periods.vue            # NEW: Monthly accounting periods (open -> closed)
        ├── taxes.vue                         # NEW: Tax configuration & COA input/output mappings (VAT 0/15, WHT 3/30, Excise)
        ├── journal_entries.vue               # Enhance existing: tax_id filter, draft-only edit, posted immutability, reversal button, itemized tax breakdown
        ├── general_ledger.vue                # Enhance existing: Single + All Accounts (20/page), tax_id filter, ETB running balance
        ├── trial_balance.vue                 # Enhance existing: BCMath Money precision, historical inactive accounts with postings
        ├── balance_sheet.vue                 # Enhance existing: recursive CoA rollup + unclosed current earnings
        ├── income_statement.vue              # NEW: Profit & Loss report over date range
        ├── cash_flow_statement.vue           # NEW (Stage 13): Indirect-method cash flow + reconciliation check
        └── vouchers/                         # NEW: Payment, Cash Payment, Petty Cash, Cash Receipt, Journal Voucher (+ CSI if absent) with CurrencyExchangeFields & TaxMultiSelect
```

---

## Phase 3: Database Mapping & Anti-Duplication Strategy

**Rule:** Never duplicate existing master tables or operational invoices inside DrongoERP. Classify every candidate table only after inspecting DrongoERP's `SHOW TABLES` / existing migrations **[REQUIRES DRONGOERP REPO VERIFICATION]**.

### Expected Integration Mapping

| Accounting Concept / MiniBiz Table | Classification | DrongoERP Integration Strategy |
|---|---|---|
| Companies / Branches / Users | **Reused** | Reference existing DrongoERP `companies`/`businesses`, `branches`, and `users` FKs on all accounting headers (`company_id`, nullable/required `branch_id`). |
| Customers & Suppliers | **Reused** | Do **not** create standalone customer/supplier tables; reference existing DrongoERP Customer/Supplier FKs on receipts, payables, invoices, and optional `journal_entry_lines` subledger tracking (`party_type`, `party_id` or existing columns). |
| Currencies (`currencies`) | **Reused / Extended** | Inspect DrongoERP's existing currency table first. Reuse its rows/rates if present, or introduce `currencies` / link `code` (`ETB`, `USD`, `EUR`, `GBP`) with multi-company exchange-rate history. |
| Chart of Accounts (`accounts`) | **Extended or Replaced** | Demo nav shows `Accounting & Finance -> Chart Of Account` & `Accounting Types`. Inspect existing schema: extend existing table cleanly with `parent_id`, `is_group`, `is_active`, `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`, `company_id` — OR migrate data cleanly into unified `accounts`. |
| Fiscal Years & Periods (`fiscal_years`, `accounting_periods`) | **New** (unless existing fiscal year table found) | Scoped per `company_id`; enforce `status = 'open'` in `JournalEntryService::post()`. |
| Taxes (`taxes`) & Tax Accounts | **Extended + New Mapping** | Reuse DrongoERP's tax definitions (e.g., 15% VAT, 0% VAT, 2%/3%/30% WHT, Excise) and add tax-to-account mapping (`input_account_id`, `output_account_id`, `tax_category`, `direction`) per company rather than hardcoding tax names. |
| Journal Ledger (`journal_entries`, `journal_entry_lines`) | **New** (or unified with existing GL table) | Central immutable ledger in company **base currency (`ETB`)**, storing polymorphic `source_type` / `source_id` (`MorphTo`) linking Sales Invoices, Purchase Bills, Payments, Manufacturing Runs, and standalone Vouchers! |
| Operational Sales / Purchase Invoices | **Reused** | Keep DrongoERP's existing Sales, Purchases, and EIMS Invoices as the primary operational documents. Do **not** create a duplicate `cash_sales_invoices` module unless DrongoERP lacks cash-counter invoicing. |
| Standalone Treasury Vouchers (`PV`, `CPV`, `PCPV`, `CRV`, `JV`) | **New (Where Needed)** | Port voucher tables (`payment_vouchers`, `cash_payment_vouchers`, `petty_cash_payment_vouchers`, `cash_receipt_vouchers`, `journal_vouchers`, `*_lines`, `voucher_line_taxes`) for non-invoice expenses, petty cash, bank transfers, and adjusting JVs — scoped with `company_id` & `branch_id`. Check against DrongoERP's existing Payments/Expenses module first to avoid duplicating existing payment vouchers! |
| Inventory Valuation & Manufacturing (`Factory` plan) | **Extended via Listeners** | DrongoERP uses `COMPANY_INDUSTRY=Factory` + Warehouses + Inventory. Add configurable account mappings on Product Categories / Warehouses (Inventory Asset, COGS, WIP, Raw Materials, Manufacturing Variance) and post stock/production movements via `JournalEntryService` without touching operational stock quantity calculations. |

---

## Phase 4: Accounting Invariants & Multi-Currency Rules Preserved

All 12 financial controls verified in MiniBiz are preserved verbatim inside `JournalEntryService` and `Money`:
1. **Company Base Currency Parameterization:** Support `ETB` for Ethiopian companies (`config('accounting.base_currency')` / `$company->currency_code`), never hardcoding `'ETB'` inside global helpers if DrongoERP supports multi-company currencies.
2. **Double-Entry Strict Equality:** Every entry validated via BCMath `Money::comp($totalDebit, $totalCredit, 2) === 0` and strictly one-sided lines (`DR > 0 XOR CR > 0`).
3. **Leaf Account Guard:** `is_group === false` and `is_active === true` required on every line, tax mapping, and voucher settlement account (`is_cash_equivalent === true` enforced on cash/bank settlement accounts).
4. **Posted Immutability & Audit Reversal:** Eloquent model boot hooks + service guards prevent editing/deleting posted `JournalEntry` or `JournalEntryLine` rows; corrections require exposing `JournalEntryService::reverse()` (creating a mirrored, period-validated entry with `reverses_entry_id`).
5. **No Float Drift:** `TrialBalanceController` must be upgraded to `Money` (BCMath) and preserve historical inactive accounts with posted transactions, matching `GeneralLedgerController` and `FinancialReportService`.
6. **Sequential Thread-Safe Document Numbers:** Replace MiniBiz's `uniqid()` numbering with `lockForUpdate()` sequence counters scoped by `(company_id, document_type, fiscal_year_id)`.

---

## Phase 5: Ethiopian Business & Decoupled `MOR_USE_EIMS` Compatibility

1. **Inspect First:** Verify DrongoERP's actual EIMS payload builder, signature/fiscalization status, invoice numbering (`TIN`, `FS number`, `IRN` / `MOR` response fields) before connecting accounting triggers **[REQUIRES DRONGOERP REPO VERIFICATION]**.
2. **Decoupled Architecture Rule:**
   - **Never call external MOR EIMS HTTP endpoints (`MOR_API_BASE_URL`) inside a `DB::transaction()` that creates/posts `JournalEntry` rows.** Network timeouts to MOR must never roll back or hang ledger locks, and ledger validation errors must never corrupt MOR invoice submission state.
   - **Recommended Sequence:**
     1. Sales Invoice finalized / approved in DrongoERP.
     2. If `MOR_USE_EIMS=true`, existing EIMS service submits/acknowledges fiscal invoice cleanly (storing MOR invoice/IRN metadata).
     3. Accounting listener (`PostSalesInvoiceToLedgerListener`) reads finalized invoice totals, tax breakdown (VAT 15% / 0% VAT / WHT / Excise), Customer AR account, Revenue, and optional Inventory/COGS, and posts an **idempotent** balanced `JournalEntry` linked via `source_type` + `source_id` (or `journal_entry_id`) so retries never double-post VAT!
3. **Payable Settlement Double-Tax Prevention:** Retain MiniBiz's `TaxCalculationService` rule blocking Input VAT / Excise on `payable_settlement` vouchers paying an already-posted supplier bill while allowing WHT deduction at payment settlement.
4. **Regulatory Confirmation Items:** Confirm with the Ethiopian finance lead before go-live: (a) VAT/Excise compounding rules vs. independent base calculation, (b) purchase-side Excise capitalization into Inventory/Factory cost vs. immediate Excise Expense, and (c) Ethiopian statutory WHT threshold triggers (services vs. goods).

---

## Phase 6 & Phase 7: Gull Admin UI & RBAC Integration

### Phase 6: Native Frontend Integration
- **Shell & Styling:** Follow [drongoerp-ui-specification.md](file:///c:/dev/mini-biz-erp/docs/drongoerp-ui-specification.md): pure white `.layout-sidebar-large` rail (`#ffffff`), `#f08109` active left indicator and primary buttons, `#10b981` post/success, `#ef4444` reverse/reset, `#3b82f6` filter/view, Lato font (`13px` body, `24px` page title), `.vgt-table.tableOne` white rows (`#ebeef5` dividers), `v-select` searchable selects (`#ededed`), and right-hand `320px` filter drawer.
- **Navigation Integration:** Group under existing **`Accounting & Finance`** (`Chart of Accounts`, `Fiscal Years & Periods`, `Journal Entries`, `Payment / Receipt / Petty Cash / Journal Vouchers`, `Tax Configuration`) and **`Reports`** (`General Ledger`, `Trial Balance`, `Balance Sheet`, `Income Statement`, and future `Cash Flow Statement`).
- **Localization (`APP_LOCALE=amh`):** Extract all accounting labels, status badges, validation errors, and report headers into `modules/Accounting/Resources/lang/{en,amh}/accounting.php` supporting Ethiopian calendar/date display formatting alongside ISO dates cleanly.

### Phase 7: Permissions & Security Matrix
Every route and FormRequest must enforce DrongoERP permissions (never `return true;`):
- **COA:** `accounting.accounts.view`, `accounting.accounts.create`, `accounting.accounts.edit`, `accounting.accounts.import`
- **Calendar:** `accounting.fiscal_years.manage`, `accounting.periods.close`
- **Ledger:** `accounting.journal_entries.view`, `accounting.journal_entries.create`, `accounting.journal_entries.edit_draft`, `accounting.journal_entries.post`, `accounting.journal_entries.reverse`
- **Vouchers:** `accounting.vouchers.view`, `accounting.vouchers.create`, `accounting.vouchers.post` (and optional `approve`)
- **Reports & Tax Setup:** `accounting.reports.general_ledger`, `accounting.reports.trial_balance`, `accounting.reports.financial_statements`, `accounting.taxes.manage`
