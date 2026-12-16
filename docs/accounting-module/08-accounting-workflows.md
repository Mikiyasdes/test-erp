# 08 — End-to-End Accounting & ERP Workflows

> **Related Docs:** [02-accounting-module-overview.md](./02-accounting-module-overview.md) · [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [06-controllers-routes-and-requests.md](./06-controllers-routes-and-requests.md) · [12-accounting-rules-and-design-decisions.md](./12-accounting-rules-and-design-decisions.md)

Every workflow below documents both the **Accounting Perspective** (business trigger, DR/CR entries, tax treatment, financial statement effect) and the **Developer Execution Flow** (Vue -> Route -> FormRequest -> Controller -> Service -> DB).

---

## 1. Overall Multi-Currency Voucher-to-Ledger Posting Flow

```mermaid
sequenceDiagram
    actor User
    participant Vue as Voucher Create.vue + taxCalculator.ts
    participant Req as Store*VoucherRequest
    participant Ctrl as VoucherController
    participant Svc as VoucherService
    participant Helper as VoucherTaxPostingHelper
    participant JESvc as JournalEntryService
    participant DB as MySQL / SQLite

    User->>Vue: Select CCY, rate, accounts, amounts, taxes
    Vue-->>User: Live BigInt preview (Base, per-tax rows, Net, ETB)
    User->>Ctrl: POST /payment-vouchers (draft)
    Ctrl->>Req: Validate currency, rate > 0, active ledger accounts, taxes
    Req->>Svc: create(validated, userId)
    Svc->>Helper: prepareSingleAmountVoucher(data)
    Helper-->>Svc: Independent server-side totals (CCY + ETB)
    Svc->>DB: Insert voucher header + lines + voucher_line_taxes (status=draft)
    Svc-->>Ctrl: Redirect to show page

    User->>Ctrl: POST /payment-vouchers/{id}/post
    Ctrl->>Svc: post(id, userId)
    Svc->>DB: lockForUpdate() voucher
    Svc->>Helper: buildJournalLinesForPosting(side, settlementAccountId)
    Helper->>DB: Check settlement account is_cash_equivalent=true
    Helper->>Helper: Recompute taxes, snapshot posted_account_id, build balanced ETB lines
    Svc->>JESvc: create(entry_date, lines in ETB)
    Svc->>JESvc: post(entry_id, userId)
    JESvc->>DB: Require OPEN FiscalYear + OPEN AccountingPeriod for entry_date
    JESvc->>DB: Mark JE posted + stamp fiscal_year_id & accounting_period_id
    Svc->>DB: Update voucher status=posted, journal_entry_id, posted_at
```

---

## 2. Voucher Accounting Treatments (DR / CR Breakdown)

### A. Purchase-Side Vouchers (`PaymentVoucher`, `CashPaymentVoucher`, `PettyCashPaymentVoucher`)
- **Business Event:** Purchasing goods/services via bank (`PV`), cash box (`CPV`), or petty cash (`PCPV`), OR settling an existing Accounts Payable liability (`PV`/`CPV` with `payment_type = 'payable_settlement'`).
- **Illustrative Multi-Currency + Multi-Tax Scenario (`PV` / `CPV`):** `1,000.00 USD` (`1 USD = 155 ETB`), `15% VAT` (`150.00 USD`), `Excise` (`50.00 USD`), `WHT 3%` (`30.00 USD`):
  - **Transaction Currency:** `Base 1,000.00 + VAT 150.00 + Excise 50.00 - WHT 30.00 = 1,170.00 USD` Net Payable.
  - **Posted ETB Journal Entry (`JournalEntry`):**
    - `DR` Allocation Expense Account: `155,000.00 ETB` (`1,000 * 155`)
    - `DR` Input VAT (`vat_15` `input_account_id`, `tax_id` set): `23,250.00 ETB` (`150 * 155`)
    - `DR` Excise Tax Expense (`excise` `input_account_id`, `tax_id` set): `7,750.00 ETB` (`50 * 155`)
    - `CR` WHT Payable (`wht_3` `input_account_id`, `tax_id` set): `4,650.00 ETB` (`30 * 155`)
    - `CR` Bank / Cash Account (`settlementAccount`, `cash_flow_activity` attached): `181,350.00 ETB` (`1,170 * 155`)
    - *Total DR = `186,000.00 ETB`; Total CR = `186,000.00 ETB` (strictly balanced).*
- **Payable Settlement Guard:** When `payment_type === 'payable_settlement'` or allocation account is `liability`, `TaxCalculationService` blocks `vat` (`rate > 0`) and `excise` so input taxes already recognized on vendor bills cannot be double-deducted, while still allowing `WHT` deduction (`DR AP 100%, CR WHT Payable 3%, CR Bank 97%`).

### B. Sale / Receipt Vouchers (`CashReceiptVoucher`, `CashSalesInvoice`)
- **Business Event:** Collecting customer payment (`CRV`) or recording direct cash sale (`CSI` — line accounts restricted to `revenue`).
- **Posted ETB Journal Entry (`side = 'sale'`):**
  - `DR` Receiving Bank/Cash Account (net ETB received, `cash_flow_activity` or `'operating'` default on `CSI`)
  - `DR` WHT Receivable (`wht_3` / `wht_30` `output_account_id`, withheld by customer)
  - `CR` Revenue / Allocation Accounts (`base_amount_etb`)
  - `CR` Output VAT (`vat_15` `output_account_id`)
  - `CR` Excise Tax Payable (`excise` `output_account_id`)

### C. Dual-Sided Journal Voucher (`JournalVoucher`)
- Supports arbitrary balanced `DR`/`CR` lines in transaction currency with optional per-line taxes (`isDebit ? purchase : sale`) and `cash_flow_activity`.
- On `post()` (`JournalVoucherService`), aggregates taxes by `tax_id:account_id:side`, validates debit = credit in transaction currency, and absorbs `<= 0.05 ETB` multi-line currency rounding drift into `lastBaseCreditIdx`.

---

## 3. Journal Entry Lifecycle & Draft Editing Workflow

```mermaid
flowchart LR
    Draft["Draft Journal Entry (via Service / Voucher Post)"] -->|Edit View / Update| Updated["Updated Draft (UpdateJournalEntryRequest + JournalEntryService::update)"]
    Draft -->|POST /journal-entries/id/post| OpenCheck{"Open FiscalYear & Open AccountingPeriod?"}
    OpenCheck -->|No| Err["ValidationException (entry_date)"]
    OpenCheck -->|Yes| Posted["Posted Journal Entry (Immutable; FK fiscal_year_id & accounting_period_id)"]
    Posted -->|Direct Edit Attempt| Block["Blocked by JournalEntryService::update() & Model booted()"]
    Posted -->|Service Reverse Only| Reversal["Reversal JE (status=posted, reverses_entry_id set)"]
```

---

## 4. Reporting Data Flows (`GL`, `TB`, `BS`, `IS`)

```mermaid
flowchart TD
    JE[("journal_entries (status='posted')")] --> JEL[("journal_entry_lines (ETB)")]
    JEL -->|By account + tax_id + < start_date / range| GL["GeneralLedgerController (Single or All Accounts 20/page)"]
    JEL -->|Active ledgers <= as_of_date| TB["TrialBalanceController (Float math, active accounts only)"]
    JEL -->|All ledgers <= as_of_date + Revenue-Expense earnings| BS["FinancialReportService::balanceSheet() (BCMath Money, recursive trees)"]
    JEL -->|Revenue/Expense ledgers in start_date..end_date| IS["FinancialReportService::incomeStatement() (BCMath Money, net_income)"]
```

- **General Ledger Calculation (`GeneralLedgerController`):**
  - `Opening Balance` = posted sum (`< start_date`) normalized by normal balance (`Asset`/`Expense` -> `debit - credit`; `Liability`/`Equity`/`Revenue` -> `credit - debit`).
  - `Period Lines` ordered strictly by `account_id`, `entry_date`, `journal_entry_id`, `line_number`, `id`. Running balance updates deterministically per row inside each account's isolated bucket; in `All Accounts` mode, accounts are paginated `20` per page and each group exposes its own `opening_balance`, `period_debit`, `period_credit`, and `closing_balance`.
- **Balance Sheet Unclosed Earnings (`FinancialReportService::balanceSheet()`):**
  - Computes cumulative `Revenue (credit - debit)` minus `Expenses (debit - credit)` `<= as_of_date` as `current_earnings` so the Balance Sheet balances continuously without needing an annual closing entry.
