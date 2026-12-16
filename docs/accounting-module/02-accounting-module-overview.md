# 02 — Accounting Module Overview

> **Related Docs:** [01-project-architecture.md](./01-project-architecture.md) · [03-database-schema.md](./03-database-schema.md) · [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [08-accounting-workflows.md](./08-accounting-workflows.md)

---

## 1. Core Architectural Philosophy

The MiniBiz ERP Accounting Module is designed around **strict separation between operational source documents and the immutable General Ledger**, combined with **single-base-currency ledger reporting (ETB)**:

1. **Chart of Accounts as the Structural Spine:** Every line item on a voucher, tax mapping, or journal entry must reference an active, non-group (`is_group = false`) ledger `Account` classified under one of the five fundamental types (`asset`, `liability`, `equity`, `revenue`, `expense`).
2. **Draft-Then-Post Lifecycle Across Vouchers & Journal Entries:**
   - Creating any of the 6 voucher types saves a `draft` document (no ledger impact yet).
   - Posting the voucher builds balanced ETB journal lines server-side, calls `JournalEntryService::create()` + `JournalEntryService::post()` inside a database transaction (`DB::transaction`), links `journal_entry_id`, and stamps `status = 'posted'`, `posted_by`, and `posted_at`.
3. **Single Posting Gateway (`JournalEntryService`):** No voucher service writes directly to `journal_entries` or `journal_entry_lines`. All postings pass through `JournalEntryService`, guaranteeing uniform entry numbering (`JE-YYYYMM-XXXX`), debit = credit balance checks, active ledger validation, open Fiscal Year & Accounting Period assignment, and BCMath rounding.
4. **Transaction Currency vs. Base Accounting Currency (`ETB`):** Vouchers accept transactions in `ETB`, `USD`, `EUR`, or `GBP` (`App\Enums\Currency`) with an exchange rate (`1 CCY = X ETB`). Operational tables retain both transaction-currency columns and converted `*_etb` columns; the General Ledger (`journal_entry_lines`) records **only ETB** values.

---

## 2. Implemented Submodules Map

| # | Submodule | Business Document / Purpose | Accounting Impact on Post | Key Tables |
|---|---|---|---|---|
| 1 | **Chart of Accounts & CSV Import** | Hierarchical CoA tree, manual creation, bulk 7-col or 10-col CSV upload | Defines valid accounts, hierarchy (`parent_id`), cash equivalents (`is_cash_equivalent`), and cash-flow classifications | `accounts` |
| 2 | **Fiscal Years & Accounting Periods** | Defines fiscal year spans (`draft -> open -> closed`) and auto-generated monthly periods (`open -> closed`) | Mandatory gate: `JournalEntryService::post()` refuses posting unless `entry_date` falls inside an `open` period of an `open` fiscal year | `fiscal_years`, `accounting_periods` |
| 3 | **Tax & Currency Configuration** | Configures active currencies and tax definitions (`vat_0`, `vat_15`, `wht_3`, `wht_30`, `excise`, plus custom taxes) & COA input/output mappings | Resolves ledger accounts for Output/Input VAT, WHT Payable/Receivable, and Excise Expense/Payable | `currencies`, `taxes`, `voucher_line_taxes` |
| 4 | **Payment Voucher (PV)** | Bank/cheque vendor payments (`direct_expense` or `payable_settlement`) | `DR` Expense/Asset/Payable + `DR` Input VAT/Excise; `CR` WHT Payable + `CR` Bank (net ETB) | `payment_vouchers`, `payment_voucher_lines` |
| 5 | **Cash Payment Voucher (CPV)** | Cash-box disbursements (`direct_expense` or `payable_settlement`) | `DR` Expense/Asset/Payable + `DR` Input VAT/Excise; `CR` WHT Payable + `CR` Cash Account (net ETB) | `cash_payment_vouchers`, `cash_payment_voucher_lines` |
| 6 | **Petty Cash Payment Voucher (PCPV)** | Small disbursements strictly from a cash asset fund to **expense** accounts | `DR` Expense lines + `DR` Input VAT/Excise; `CR` WHT Payable + `CR` Petty Cash Account (net ETB) | `petty_cash_payment_vouchers`, `petty_cash_payment_voucher_lines` |
| 7 | **Cash Receipt Voucher (CRV)** | Cash/bank inflows from customers or other allocations (`cash`, `bank_transfer`, `cheque`, `other`) | `DR` Receiving Account (net) + `DR` WHT Receivable; `CR` Allocation accounts + `CR` Output VAT/Excise Payable | `cash_receipt_vouchers`, `cash_receipt_voucher_lines` |
| 8 | **Cash Sales Invoice (CSI)** | Point-of-sale / cash customer invoices allocated strictly to **revenue** accounts | `DR` Receiving Account (net) + `DR` WHT Receivable; `CR` Revenue accounts + `CR` Output VAT/Excise Payable | `cash_sales_invoices`, `cash_sales_invoice_lines` |
| 9 | **Journal Voucher (JV)** | Multi-line balanced debit/credit adjustments or complex entries with optional per-line taxes & cash flow tags | `DR`/`CR` base lines in ETB + separated aggregated tax lines (`<= 0.05` ETB rounding reconciliation) | `journal_vouchers`, `journal_voucher_lines` |
| 10 | **Journal Entries Ledger** | Central immutable ledger entries (`draft`/`posted`), source voucher back-links, draft editor (`edit`/`update`), tax filter, post action | Source of truth for GL, TB, BS, IS. `reverse()` implemented in service (`reverses_entry_id`) | `journal_entries`, `journal_entry_lines` |
| 11 | **General Ledger Report** | Single-account or **All Accounts** paginated ledger with opening, running, closing ETB balances and tax filter | Read-only aggregation over `posted` `journal_entry_lines` (includes inactive accounts with historical postings) | `accounts`, `journal_entries`, `journal_entry_lines`, `taxes` |
| 12 | **Trial Balance Report** | As-of-date balance check across active ledger accounts | Read-only check verifying total debits = total credits (`isBalanced`) | `accounts`, `journal_entries`, `journal_entry_lines` |
| 13 | **Balance Sheet** | Recursive Asset, Liability, Equity hierarchy as of a date plus unclosed Current Year Earnings (`Revenue - Expenses`) | Verifies `Assets = Liabilities + Equity + CurrentEarnings` | `accounts`, `journal_entries`, `journal_entry_lines` |
| 14 | **Income Statement** | Recursive Revenue and Expense hierarchy for a date range (`start_date`..`end_date`) | Computes `total_revenue`, `total_expenses`, and `net_income` | `accounts`, `journal_entries`, `journal_entry_lines` |
| 15 | **Cash Flow Statement (Partial)** | **Groundwork only:** account flags (`is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`) + `cash_flow_activity` column on 5 line tables | **Not implemented yet** — no report service, controller, route, or UI (see [13](./13-cash-flow-statement-status-and-implementation.md)) | `accounts`, `journal_entry_lines`, voucher line tables |

---

## 3. Dependency Graph Across Accounting Modules

```mermaid
flowchart LR
    CoA["Chart of Accounts (accounts)"] --> Taxes["Tax Configuration (taxes)"]
    CoA --> Vouchers["6 Voucher Modules"]
    CoA --> JESvc["JournalEntryService"]

    Curr["Currencies (ETB/USD/EUR/GBP)"] --> Vouchers
    Taxes --> Vouchers

    Vouchers -->|Uses| TaxHelper["VoucherTaxPostingHelper & TaxCalculationService"]
    TaxHelper -->|Build balanced ETB lines| JESvc

    FY["FiscalYears & AccountingPeriods"] -->|"assignOpenAccountingPeriod()"| JESvc

    JESvc -->|Writes posted ETB entries| GLDB[("journal_entries + journal_entry_lines")]

    GLDB --> GL["General Ledger Report"]
    GLDB --> TB["Trial Balance"]
    GLDB --> BS["Balance Sheet"]
    GLDB --> IS["Income Statement"]
    GLDB -.->|Planned Only| CF["Cash Flow Statement (Not Implemented)"]
```

---

## 4. Voucher Comparison Matrix

| Feature | PV (`PaymentVoucher`) | CPV (`CashPaymentVoucher`) | PCPV (`PettyCashPaymentVoucher`) | CRV (`CashReceiptVoucher`) | CSI (`CashSalesInvoice`) | JV (`JournalVoucher`) |
|---|---|---|---|---|---|---|
| **Accounting Side** | Purchase (`purchase`) | Purchase (`purchase`) | Purchase (`purchase`) | Sale (`sale`) | Sale (`sale`) | Mixed (`isDebit ? purchase : sale`) |
| **Settlement Account** | `bank_account_id` (asset) | `cash_account_id` (asset) | `petty_cash_account_id` (asset) | `receiving_account_id` (asset) | `receiving_account_id` (asset) | None (manual balanced lines) |
| **Requires `is_cash_equivalent` on post?** | **Yes** (`VoucherTaxPostingHelper`) | **Yes** (`VoucherTaxPostingHelper`) | **Yes** (`VoucherTaxPostingHelper`) | **Yes** (`VoucherTaxPostingHelper`) | **Yes** (`VoucherTaxPostingHelper`) | **No** (arbitrary ledger accounts) |
| **Allowed Line Accounts** | Any active ledger (`liability` required if `payable_settlement`) | Any active ledger (`liability` required if `payable_settlement`) | Active `expense` ledger only | Any active ledger | Active `revenue` ledger only | Any active ledger (`>= 2` lines) |
| **Supports `payable_settlement`?** | Yes | Yes | No | No | No | Blocks Input VAT/Excise on debit to `liability` |
| **Supports Multi-Currency & Multi-Tax?** | Yes | Yes | Yes | Yes | Yes | Yes (both base line currencies + per-line taxes) |
| **Line `cash_flow_activity` column** | Yes (Required in `StorePaymentVoucherRequest`) | Yes (Optional in UI, **omitted in FormRequest validation**) | **No DB column** (defaults `'operating'` on post!) | Yes (UI optional/required, **omitted in FormRequest validation**) | **No DB column** (defaults `'operating'` on post!) | Yes (`nullable|in:operating,investing,financing`) |
| **URL Prefix** | `/payment-vouchers` | `/cash-payment-vouchers` | `/petty-cash-payment-vouchers` | `/cash-receipt-vouchers` | `/cash-sales-invoices` | `/journal-vouchers` |

> **Important Cross-Module Nuance:** Inspecting `VoucherTaxPostingHelper::buildJournalLinesForPosting()` reveals that all five single-amount vouchers (`PV`, `CPV`, `PCPV`, `CRV`, `CSI`) require the settlement account (`bank_account_id`, `cash_account_id`, `petty_cash_account_id`, or `receiving_account_id`) to have `accounts.is_cash_equivalent = true` before posting! If an active asset bank/cash account is created via UI without enabling `is_cash_equivalent` (note: the `Accounts/Index.vue` create modal currently does NOT expose `is_cash_equivalent`, only CSV import does!), posting will fail with `ValidationException`.
