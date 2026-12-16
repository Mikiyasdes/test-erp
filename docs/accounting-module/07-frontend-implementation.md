# 07 — Frontend Implementation (Vue 3, Inertia v3, TypeScript)

> **Related Docs:** [01-project-architecture.md](./01-project-architecture.md) · [06-controllers-routes-and-requests.md](./06-controllers-routes-and-requests.md) · [08-accounting-workflows.md](./08-accounting-workflows.md)

---

## 1. Frontend Stack, Type Safety & Utilities

- **Framework:** Vue 3 (`<script setup lang="ts">`) + Inertia.js v3 (`useForm`, `usePage`, `Link`, `router`) + Wayfinder typed route imports (`@/routes`, `@/routes/accounts`, `@/routes/journal-entries`, `@/routes/general-ledger`, `@/routes/trial-balance`).
- **Type Definitions (`resources/js/types/accounting.ts`):** Defines `CurrencyOption`, `TaxCategory`, `TaxCalculationType`, `TaxDirection`, `TaxOption`, `LineTaxSelection`, `CalculatedTaxItem`, `TaxBreakdownItem`, `TaxBreakdownSummary`, `LineTaxCalculation`, and `VoucherTaxTotals`.
- **Precision Browser Money (`resources/js/lib/decimalMoney.ts`):** Uses native JavaScript `BigInt` (`INTERNAL_SCALE = 8`, `SCALE_FACTOR = 10n ** 8n`) with HALF_UP rounding (`divideAndRoundHalfUp`) for `roundDecimal`, `addDecimal`, `subDecimal`, `convertToEtb`, `percentageOf`, `compareDecimal`, and `formatDecimalMoney`. Matches backend `App\Support\Accounting\Money` without external JS decimal dependencies.
- **Live Browser Tax Engine (`resources/js/lib/taxCalculator.ts`):**
  - `calculateVoucherLine(baseAmountInput, exchangeRateInput, selections, availableTaxes)` mirrors backend `TaxCalculationService::calculateLine()` (`net = base + VAT + Excise - WHT`, preventing duplicates and validating non-negative manual amounts).
  - `aggregateVoucherTotals(lines, currencyCode, exchangeRateInput, availableTaxes)` mirrors `VoucherTaxPostingHelper::prepareSingleAmountVoucher()` and builds `tax_breakdown` grouped by `tax_id`.
- **Display Formatting (`resources/js/lib/accountingFormat.ts`):** `formatAmount` (`en-ET`, 2 decimals), `formatShortDate` (`YYYY-MM-DD`), `formatDisplayDate` (`en-GB`, UTC).

---

## 2. Reusable Accounting & DrongoERP Components (`resources/js/components/Accounting/`)

| Component | Purpose & Reusable API | Consumers |
|---|---|---|
| `DrongoPageHeader.vue` | Page title (`24px`), pipe-delimited breadcrumbs, `#actions` slot, subtle bottom border | `Accounts`, `FY`, `Periods`, `Taxes`, `JE/*`, `JV/*`, `GL`, `TB`, `BS`, `IS` |
| `DrongoKpiStrip.vue` | Horizontal 2/3/4-column KPI bar (`tone`, `valueTone`, `prefix`, `suffix`, Lucide icon) | Core accounting pages, reports, `JE`, `JV` |
| `DrongoTableCard.vue` | White card with integrated search input (`v-model:search`), `#toolbar-left`, `#toolbar-right`, overflow table, `#footer` | Same |
| `DrongoStatusBadge.vue` | Outlined/solid status pills (`success`, `warning`, `danger`, `info`, `neutral`) | CoA, FY, Periods, Taxes, JE, JV, TB |
| `DrongoModal.vue` | Accessible `Teleport` dialog with Escape key handler, `#footer` slot | `Accounts/Index`, `Taxes/Index`, `FiscalYears/Index` |
| `DrongoFilterDrawer.vue` | Right-hand `320px` slide-over drawer with `Filter` (`#f08109`) & `Reset` (`#ef4444`) actions | `GeneralLedger/Index`, `JournalEntries/Index` |
| `SearchableSelect.vue` | Keyboard-navigable, filterable combobox supporting `drongo` and `card` variants, sublabels, disabled options, clearable mode | **Used across CoA, all vouchers, reports, Taxes, Currency** |
| `CurrencyExchangeFields.vue` | Renders Currency `SearchableSelect`; hides exchange rate when `is_base` (`ETB`), renders `1 CCY = ? ETB` numeric input otherwise | All 6 voucher `Create.vue` pages |
| `TaxMultiSelect.vue` | Multi-select dropdown with tag chips, duplicate prevention, inline manual `excise` amount input, and `disabledCodes` support (e.g., blocking Input VAT on payable lines) | All 6 voucher `Create.vue` pages |
| `VoucherCalculationSummary.vue` | Live sticky/card breakdown table showing Base, per-tax rows (`rate_label`, transaction currency, ETB), Total Tax, Net Payable/Receivable, and ETB Equivalent | `PV`, `CPV`, `CRV`, `CSI`, `PCPV` `Create.vue` pages |
| `VoucherShowTaxSummary.vue` | Read-only itemized tax breakdown rendered on all 6 voucher `Show.vue` pages and `JournalEntries/Show.vue` | All 6 voucher `Show.vue` + `JE/Show.vue` |
| `AccountTree.vue` | Recursive table-row component for Chart of Accounts (`toggleExpand`, `createChild`, GL deep link) | `Accounting/Accounts/Index.vue` |
| `AccountRows.vue` | Recursive hierarchical row renderer (`20 + depth * 24px` indent) for nested financial report trees | `BalanceSheet/Index.vue`, `IncomeStatement/Index.vue` |

---

## 3. Page Inventory & Styling / Layout Divergence

All **30 pages** live under `resources/js/pages/Accounting/`. However, inspecting them reveals **three distinct layout eras** coexisting in the repository:

1. **DrongoERP Persistent-Layout Pages (16 pages):** Do not import `AppLayout` (relying on `resources/js/app.ts` to wrap automatically) and use `DrongoPageHeader`, `DrongoKpiStrip`, `DrongoTableCard`, `SearchableSelect`:
   - `Accounts/Index.vue` (Note: Create modal supports `code`, `name`, `type`, `parent_id`, `description`, `is_group`, `is_active`, plus CSV import modal, **not** `is_cash_equivalent`/`cash_flow_*` UI inputs)
   - `BalanceSheet/Index.vue`, `IncomeStatement/Index.vue`, `TrialBalance/Index.vue`, `GeneralLedger/Index.vue`
   - `FiscalYears/Index.vue`, `AccountingPeriods/Index.vue`, `Taxes/Index.vue`
   - `JournalEntries/{Index,Show,Edit}.vue`
   - `JournalVouchers/{Index,Create,Show}.vue` (Note: `JournalVouchers/Create.vue` lines 467–497 render **two** `description` `<input>` elements in adjacent columns, with the first `<td>` bundling `line.description` + `line.cash_flow_activity` above a second `<td>` `line.description` input!)
2. **Tailored Card-Style Pages Without Explicit `AppLayout` (6 pages):** `PaymentVouchers/{Index,Create,Show}.vue` and `CashPaymentVouchers/{Index,Create,Show}.vue` rely on `app.ts` for the outer `AppLayout`, while using Tailwind utility cards (`rounded-xl border bg-white`) and `variant="card"` on `CurrencyExchangeFields` and `SearchableSelect`.
3. **Explicit `<AppLayout>` Wrapped Pages (9 pages):** `CashReceiptVouchers/{Index,Create,Show}.vue`, `CashSalesInvoices/{Index,Create,Show}.vue`, `PettyCashPaymentVouchers/{Index,Create,Show}.vue` wrap `<AppLayout>` inside their `<template>` even though `resources/js/app.ts` already assigns `AppLayout` as the Inertia layout.

### Cash Flow Inputs in Voucher Creation UIs
- **Included in UI:** `PaymentVouchers/Create.vue` (`required` select), `CashPaymentVouchers/Create.vue` (`required` select), `CashReceiptVouchers/Create.vue` (`required` select), `JournalVouchers/Create.vue` (optional select), `JournalEntries/Edit.vue` (optional select).
- **Absent in UI (and DB):** `CashSalesInvoices/Create.vue`, `PettyCashPaymentVouchers/Create.vue`.

### Journal Entry Details (`JournalEntries/Show.vue`) Caveat
`JournalEntries/Show.vue` renders an orange **Edit Entry** `<Link href="/journal-entries/${entry.id}/edit">` button unconditionally without `v-if="entry.status === 'draft'"`, even though `JournalEntryService::update()` rejects posted entries on submit. There is no Reverse button in the UI.
