# 06 — Accounting Architecture & Double-Entry Design

## 1. Core Accounting Model

MiniBiz ERP implements a **classic double-entry general ledger** centered on `JournalEntry` and `JournalEntryLine`. Every financial impact—whether entered directly as a Journal Entry or originating from one of the six voucher/invoice documents—must flow into `journal_entries` + `journal_entry_lines` through `App\Services\Accounting\JournalEntryService`.

```
  ┌─────────────────────────────────────────────────────────────────────┐
  │                        Source Documents                             │
  │  • Payment Voucher (PV)            • Cash Receipt Voucher (CRV)     │
  │  • Cash Payment Voucher (CPV)      • Cash Sales Invoice (CSI)       │
  │  • Petty Cash Payment (PCPV)       • Journal Voucher (JV)           │
  └───────────────────────────────┬─────────────────────────────────────┘
                                  │  Document Service::post()
                                  │  (translates doc lines -> balanced Dr/Cr lines)
                                  ▼
  ┌─────────────────────────────────────────────────────────────────────┐
  │            JournalEntryService (Central Posting Engine)             │
  │   create() -> validates active ledger accounts & Dr == Cr -> draft  │
  │   post()   -> locks JE & lines -> validates -> status = 'posted'    │
  │   reverse()-> creates counter-entry -> auto-posts reversal          │
  └───────────────────────────────┬─────────────────────────────────────┘
                                  │  writes inside DB::transaction()
                                  ▼
  ┌─────────────────────────────────────────────────────────────────────┐
  │              journal_entries  +  journal_entry_lines                │
  │      (Immutable after status = 'posted' via Eloquent booted())      │
  └───────────────────┬─────────────────────────────┬───────────────────┘
                      │ status = 'posted'           │ status = 'posted'
                      ▼                             ▼
             ┌─────────────────┐           ┌─────────────────┐
             │ General Ledger  │           │  Trial Balance  │
             │ Running Balance │           │ As-of-Date Net  │
             └─────────────────┘           └─────────────────┘
```

---

## 2. Why `JournalEntryService` Is the Central Posting Engine

1. **Single Validation Gate:** `JournalEntryService::create()` and `JournalEntryService::post()` enforce that every line references an active (`is_active = true`), non-group (`is_group = false`) account, that each line carries strictly either a debit or credit (`> 0`), that at least two lines exist, and that `round($totalDebit, 2) === round($totalCredit, 2)`.
2. **Unified Subledger-to-GL Link:** Every voucher table holds a unique nullable `journal_entry_id` foreign key pointing to `journal_entries.id`. Once posted, the voucher links 1:1 to its posted `JournalEntry`.
3. **Concurrency Control:** Both `JournalEntryService::post()` and every voucher `Service::post()` acquire pessimistic row locks (`lockForUpdate()`) inside `DB::transaction()`, preventing double-posting of the same document.
4. **Report Purity:** `GeneralLedgerController` and `TrialBalanceController` query **only** `journal_entries` (`status = 'posted'`) and `journal_entry_lines`. Draft vouchers and draft journal entries never pollute financial statements.

---

## 3. Account Classification, Hierarchy & Normal Balances

Accounts are stored in `accounts` with five `enum` types:

| Account Type | Normal Balance | Movement Sign in `GeneralLedgerController` | `TrialBalanceController` Net Treatment |
| :--- | :--- | :--- | :--- |
| `asset` | Debit | `+ Debit - Credit` | `net = debit - credit` (>0 -> Debit col, <0 -> Credit col) |
| `expense` | Debit | `+ Debit - Credit` | `net = debit - credit` |
| `liability` | Credit | `+ Credit - Debit` | `net = debit - credit` (<0 -> Credit col) |
| `equity` | Credit | `+ Credit - Debit` | `net = debit - credit` (<0 -> Credit col) |
| `revenue` | Credit | `+ Credit - Debit` | `net = debit - credit` (<0 -> Credit col) |

### Group Accounts vs. Ledger Accounts
- **Group (`is_group = true`):** Organizational parent nodes in the COA tree. Cannot be used in `JournalEntryLine` or any voucher line. `AccountService::create()` and `AccountImportService` enforce that parent accounts must be active group accounts of the **same `type`** as the child.
- **Ledger (`is_group = false`):** Postable leaf accounts used in transactions, General Ledger, and Trial Balance.

---

## 4. Voucher-to-Journal Entry Posting Matrix

| Source Document | Primary Header Account | Line Accounts Allowed | Resulting Debit Lines | Resulting Credit Lines |
| :--- | :--- | :--- | :--- | :--- |
| **Payment Voucher (PV)** | `bank_account_id` (Active Asset Ledger) | Any Active Ledger (`!= bank_account_id`) | Each PV line (`amount`) | `bank_account_id` (`SUM(lines.amount)`) |
| **Cash Payment Voucher (CPV)** | `cash_account_id` (Active Asset Ledger) | Any Active Ledger (`!= cash_account_id`) | Each CPV line (`amount`) | `cash_account_id` (`SUM(lines.amount)`) |
| **Petty Cash Payment (PCPV)** | `petty_cash_account_id` (Active Asset Ledger) | Active **Expense** Ledger (`!= petty_cash_account_id`) | Each PCPV line (`amount`) | `petty_cash_account_id` (`SUM(lines.amount)`) |
| **Cash Receipt Voucher (CRV)** | `receiving_account_id` (Active Asset Ledger) | Any Active Ledger (`!= receiving_account_id`) | `receiving_account_id` (`SUM(lines.amount)`) | Each CRV line (`amount`) |
| **Cash Sales Invoice (CSI)** | `receiving_account_id` (Active Asset Ledger) | Active **Revenue** Ledger (`!= receiving_account_id`) | `receiving_account_id` (`SUM(lines.amount)`) | Each CSI line (`amount`) |
| **Journal Voucher (JV)** | None (multi-line free-form) | Any Active Ledger | Each JV line with `debit > 0` | Each JV line with `credit > 0` |

---

## 5. Journal Entry Lifecycle, Immutability & Reversal

1. **Draft (`status = 'draft'`):** Created via `JournalEntryService::create()` (or generated transiently inside a voucher's `post()` call, which immediately calls `JournalEntryService::post()` in the same transaction).
2. **Posted (`status = 'posted'`):** Sets `posted_by`, `posted_at`, and finalized `total_debit` / `total_credit`.
3. **Immutability Enforcement:**
   - `JournalEntry::booted()` throws `\RuntimeException` on `updating` if `$entry->getOriginal('status') === 'posted'`, and on `deleting` if `$entry->status === 'posted'`.
   - `JournalEntryLine::booted()` calls `ensureParentIsDraft()` on `creating`, `updating`, and `deleting`, throwing `RuntimeException` if parent `journal_entries.status !== 'draft'`.
4. **Reversal (`JournalEntryService::reverse()`):**
   - Only `posted` entries can be reversed, and only once (enforced by checking `reverses_entry_id` existence + `UNIQUE` DB constraint on `reverses_entry_id`).
   - Creates a new `JournalEntry` dated `now()->toDateString()` (`entry_number` prefixed `JE-REV-`), swaps `debit` and `credit` on every line (`description` prefixed `'Reversal: '`), sets `reverses_entry_id`, and automatically posts it.

---

## 6. General Ledger & Trial Balance Calculations

### General Ledger (`GeneralLedgerController::index`)
- Filters active ledger accounts (`is_active = true`, `is_group = false`).
- When `account_id` is supplied:
  - **Opening Balance:** If `start_date` is set, sums `debit` and `credit` of all `posted` lines for that account strictly prior to `start_date` (`entry_date < startDate`), using normal-balance polarity (`debit - credit` for `asset`/`expense`; `credit - debit` otherwise).
  - **Transactions & Running Balance:** Queries `posted` lines between `start_date` and `end_date` inclusive, sorts in PHP by `entry_date`, and accumulates `$runningBalance += $movement` per line.
  - **Closing Balance:** Final `$runningBalance` formatted to 2 decimal places.

### Trial Balance (`TrialBalanceController::index`)
- Accepts `as_of_date` (defaults to today).
- Queries `journal_entry_lines` joined to `journal_entries` where `status = 'posted'` and `entry_date <= $asOfDate`, grouped by `account_id`.
- For each active ledger account, computes `$netBalance = round($debit - $credit, 2)`:
  - `debit = max($netBalance, 0)`
  - `credit = max(-$netBalance, 0)`
- Reports `isBalanced = (round($totalDebit, 2) === round($totalCredit, 2))`.

---

## 7. Precision, Transactions, and Reference Numbers

- **Database Storage:** Monetary columns use `DECIMAL(20,2)` (`decimal:2` Eloquent cast).
- **Arithmetic Split:**
  - `PV`, `CPV`, `CRV`, `CSI`, `PCPV` services use `bcadd()` / `bccomp()` with scale `2` (`bcmath` extension).
  - `JournalEntryService`, `JournalVoucherService`, `GeneralLedgerController`, and `TrialBalanceController` use PHP `(float)` + `round(..., 2)`.
- **Transactions & Rollback:** Every create/post/reverse/import operation executes inside `DB::transaction()`. Any `ValidationException` or DB exception rolls back both the voucher and any generated `JournalEntry`.
- **Reference Number Handling:** `2026_12_07_084523` added `reference_number` (`varchar(50)`, indexed) alongside `reference` (`varchar(100)`). When vouchers post, `reference` stores the internal voucher/invoice number (e.g., `PV-202612-...`) and `reference_number` stores the external user-entered reference (e.g., check/receipt number).
- **Document Number Generation:** Currently generated via prefix + `YYYYMM` + `strtoupper(uniqid())` (`JE-`, `JE-REV-`, `PV-`, `CPV-`, `JV-`, `CRV-`, `CSI-`, `PCPV-`).
