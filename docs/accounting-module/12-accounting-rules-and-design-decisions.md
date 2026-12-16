# 12 — Accounting Rules, Invariants & Technical Enforcement

> **Related Docs:** [04-models-and-relationships.md](./04-models-and-relationships.md) · [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [10-testing-and-quality-assurance.md](./10-testing-and-quality-assurance.md)

---

## 1. Double-Entry & Ledger Integrity Rules

| Accounting Rule | Why It Exists | How MiniBiz Enforces It Technically |
|---|---|---|
| **Balanced Debits = Credits** | Fundamental accounting equation (`Assets = Liabilities + Equity`) breaks if one-sided postings exist. | `JournalEntryService::validateLinesAndComputeTotals()` sums debits & credits via `Money::add()` and rejects mismatch (`Money::comp($totalDebit, $totalCredit, 2) !== 0`). `UpdateJournalEntryRequest` and `StoreJournalVoucherRequest` repeat this check pre-controller. |
| **Strict One-Sided Line (`DR > 0 XOR CR > 0`)** | Prevents ambiguous dual-value lines and zero-value noise in ledgers. | Enforced in `JournalEntryService`, `JournalVoucherService`, `UpdateJournalEntryRequest`, `StoreJournalVoucherRequest`, AND at DB level via MySQL `CHECK` constraints (`chk_journal_lines_one_sided`, `chk_journal_lines_debit_nonnegative`, `chk_journal_lines_credit_nonnegative`). |
| **Leaf Ledger Posting Only (`is_group = false`, `is_active = true`)** | Group accounts are reporting rollups; posting directly to a group corrupts hierarchical parent totals. | Checked across `JournalEntryService`, `AccountService`, all 6 voucher services, `TaxAccountResolver`, `TaxConfigurationController`, and FormRequest `Rule::exists('accounts', 'id')->where(...)`. |
| **Posted Journal Entry Immutability** | Audit trail integrity requires that historical posted ledgers never be silently altered or deleted. | 1) `JournalEntryService::update()` rejects `status !== 'draft'`; 2) `JournalEntry::booted()` blocks `updating` (unless `JournalEntry::$allowControlledEdit === true` during `reverse()`) and unconditionally blocks `deleting`; 3) `JournalEntryLine::booted()` (`ensureParentIsDraft()`) locks the parent header and blocks `creating`, `updating`, and `deleting` when parent is `posted`. |
| **Reversal-Based Correction** | Corrections must leave both original entry and offsetting entry visible in audit history. | `JournalEntryService::reverse()` creates a mirrored entry (`debit <-> credit`), copies `tax_id` & `cash_flow_activity`, posts it in an open period, and enforces one-time reversal via unique `reverses_entry_id` FK (`2026_12_04_114718`). *Gap: Not wired to a controller route/UI button yet.* |
| **Open Fiscal Year & Accounting Period Gate** | Prevents back-dating or modifying closed financial reporting periods. | `JournalEntryService::post()` calls `assignOpenAccountingPeriod()`, requiring an `open` `FiscalYear` and `open` `AccountingPeriod` covering `entry_date`. Closing a `FiscalYear` fails if any child period remains `'open'`; closing a period requires its parent FY to be `'open'`. |

---

## 2. Multi-Currency, Tax & Voucher Rules

| Rule | Why It Exists | Technical Enforcement |
|---|---|---|
| **Base Currency (`ETB`) Uniformity in Reports** | Cross-currency balances cannot be meaningfully summed without translation to a single functional currency. | `CurrencyService` locks `ETB` rate to `1.000000` and mandates positive rate for foreign currencies; `TaxCalculationService`, `VoucherTaxPostingHelper`, and `JournalVoucherService` store ETB amounts (`convertToBase` via BCMath) and generate `JournalEntryLine`s solely in ETB. |
| **Server-Side Recalculation** | Prevents DOM tampering or client JS rounding divergence from reaching the ledger. | Both `create()` and `post()` in `VoucherTaxPostingHelper` and `JournalVoucherService` ignore browser-calculated totals and recompute every line, tax, and ETB total from stored rates/definitions using `Money`. |
| **Payable Settlement Input VAT / Excise Block** | Settling an AP liability repays an obligation whose Input VAT/Expense was already recognized when the vendor bill was recorded; claiming VAT again would double-count tax recovery. | `TaxCalculationService::calculateLine()` receives `$allowInputVatAndExcise = false` whenever `PV`/`CPV` has `payment_type === 'payable_settlement'`, line account is `'liability'`, or a `JV` debit line targets a `'liability'` account; blocks `excise` and `vat` (`rate > 0`) while allowing `WHT`. |
| **Transaction-Side Specific Tax Treatment** | `WHT (3% / 30%)` is a liability withheld on purchases (`WHT Payable`, `CR`) vs. an asset withheld by customers on sales (`WHT Receivable`, `DR`); VAT is `Input VAT` (`DR`) vs `Output VAT` (`CR`); Excise is `Excise Tax Expense` (`DR`) vs `Excise Tax Payable` (`CR`). | `Tax` stores separate `input_account_id` and `output_account_id`; `TaxAccountResolver::resolveAccountForTax($tax, $side)` picks the account based on `'purchase'` vs `'sale'`, and `VoucherTaxPostingHelper` routes `direction === 'add'` vs `'deduct'` accordingly. |
| **Cash-Equivalent Settlement Account Rule** | Ensures single-amount vouchers (`PV`, `CPV`, `PCPV`, `CRV`, `CSI`) only credit/debit true cash or bank equivalents for cash-flow consistency. | `VoucherTaxPostingHelper::buildJournalLinesForPosting()` locks the settlement asset account and rejects posting unless `is_cash_equivalent === true`. |
| **Historical Inactive Account Retention in Reports** | Deactivating a legacy account must not erase prior period balances from Balance Sheet or General Ledger. | `FinancialReportService` and `GeneralLedgerController` include inactive accounts that have posted transactions (`has('journalEntryLines')` / `whereExists`). *Note inconsistency: `TrialBalanceController` filters `where('is_active', true)` and omits inactive historical accounts!* |

---

## 3. Observed Architectural Inconsistencies & Known Technical Debt

1. **`TrialBalanceController` Floating-Point Math & Inactive Exclusion:** Unlike `FinancialReportService` and `GeneralLedgerController` (which use BCMath `Money` and preserve inactive historical accounts), `TrialBalanceController` casts sums to PHP `(float)` and restricts queries to `where('is_active', true)`.
2. **Temporary `uniqid()` Document Numbers:** `JE-YYYYMM-{uniqid()}`, `PV-`, `CPV-`, `CRV-`, `CSI-`, `PCPV-`, and `JV-` numbers are non-sequential hex strings and lack database-locked incremental numbering.
3. **Draft Voucher Edit / Delete Missing:** While vouchers stay `'draft'` until posted, there are no `edit`, `update`, or `destroy` routes/methods for any of the 6 vouchers.
4. **Posted `JournalEntries/Show.vue` Shows `Edit Entry` Button:** `JournalEntryController` exposes `edit` & `update` routes and `Show.vue` renders `Edit Entry` even for `posted` entries, even though `JournalEntryService::update()` rejects posted updates. Meanwhile `JournalEntryService::reverse()` has no UI or route.
5. **Duplicated Settlement Check in `VoucherTaxPostingHelper`:** Lines `206–225` of `VoucherTaxPostingHelper.php` duplicate lines `185–204` (`Account::lockForUpdate()->find($settlementAccountId)` + `is_cash_equivalent` check).
6. **Duplicate Description Input in `JournalVouchers/Create.vue`:** Lines `467–497` render two `<input v-model="line.description">` controls in consecutive table cells.
7. **Asymmetric `cash_flow_activity` Coverage:** Validated `'required'` in `StorePaymentVoucherRequest`, `'nullable'` in `StoreJournalVoucherRequest` & `UpdateJournalEntryRequest`, present in UI but **unvalidated** in `StoreCashPaymentVoucherRequest` & `StoreCashReceiptVoucherRequest` (though their services still read `$line['cash_flow_activity'] ?? null`), and **absent from schema/UI** on `CashSalesInvoice` and `PettyCashPaymentVoucher` (where their services hardcode `defaultOperatingCashFlow: true` inside `VoucherTaxPostingHelper`).
8. **Tax Policy Assumptions Documented:** Tax percentages are calculated independently on `base_amount` (non-compounding), purchase-side Excise posts to `Excise Tax Expense` (not capitalized into asset/inventory cost), and `vat_30` was converted to `wht_30` via migration `2026_12_10_000006` (while `TaxAccountSeeder` still maps both `wht_30` and legacy `vat_30` codes defensively).
9. **No Authorization Roles & No Automated Audit Log Table:** Only `auth` + `verified` middleware and `created_by`/`posted_by`/`closed_by` columns exist; no Spatie permissions, Policies, or change-history audit log.
