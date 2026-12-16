# 05 — Accounting Services & Business Logic

> **Related Docs:** [04-models-and-relationships.md](./04-models-and-relationships.md) · [08-accounting-workflows.md](./08-accounting-workflows.md) · [12-accounting-rules-and-design-decisions.md](./12-accounting-rules-and-design-decisions.md)

---

## 1. Arithmetic & Currency Foundation

### `App\Support\Accounting\Money` (`app/Support/Accounting/Money.php`)
All monetary math uses PHP `ext-bcmath` (`INTERNAL_SCALE = 8`) with string outputs so binary floating-point drift (e.g., `0.1 + 0.2 = 0.30000000000000004`) never enters ledger lines.

- **`normalize(string|int|float|null $value, int $scale = 8): string`** — Strips whitespace, handles `null`/`''` as `0`, formats floats or validates `/^[+-]?\d+(\.\d+)?$/`, and normalizes via `bcadd`.
- **`add($a, $b, $scale = 2)`, `sub($a, $b, $scale = 2)`, `mul($a, $b, $scale = 8)`, `div($a, $b, $scale = 8)`, `comp($a, $b, $scale = 2)`** — Arithmetic computed at `INTERNAL_SCALE = 8` before scaling to output precision.
- **`round($value, $scale = 2): string`** — Implements deterministic **HALF_UP** decimal rounding using string addition of half-unit (`0.005`) at scale `+ 4` (fixes negative numbers symmetrically).
- **`convertToBase($amount, $exchangeRate, $scale = 2): string`** — Multiplies `$amount * $exchangeRate` at scale `8`, then applies HALF_UP `round(..., $scale)`.
- **`percentageOf($base, $ratePercent, $scale = 2): string`** — Computes `($base * $ratePercent) / 100` at scale `8`, then applies HALF_UP rounding.

### `App\Services\Accounting\CurrencyService` (`app/Services/Accounting/CurrencyService.php`)
Synchronizes `App\Models\Accounting\Currency` records with `App\Enums\Currency` (`ETB`, `USD`, `EUR`, `GBP`):
- **`getActiveCurrencies(): Collection`** — Queries active DB currencies matching `CurrencyEnum::codes()`, ordered by `sort_order`; falls back to `CurrencyEnum::options()` if unseeded.
- **`resolveCurrencyAndRate(?string $currencyCode, string|int|float|null $exchangeRate): array`**
  1. Upper-cases code (defaults `'ETB'`) and resolves `CurrencyEnum::tryFromNormalized()`. Throws `ValidationException` on `'currency_code'` if unsupported or inactive in `currencies`.
  2. If `ETB` (`$currencyEnum->isBase()`), **ignores any user-supplied exchange rate** and locks `'exchange_rate' => '1.000000'`.
  3. For foreign currencies, requires positive rate > `0`, normalized to 6 decimals.

---

## 2. Central Ledger Engine (`JournalEntryService`)

**File:** `app/Services/Accounting/JournalEntryService.php` (`423` lines).

### Public Methods
1. **`create(array $data, int $userId): JournalEntry`**
   - Runs inside `DB::transaction`.
   - Resolves `currency_code` and `exchange_rate` via `CurrencyService`.
   - Validates `>= 2` lines, each referencing an **active ledger account** (`is_active = true`, `is_group = false`) via `validateLinesAndComputeTotals()`.
   - Enforces optional `cash_flow_activity` in `['operating', 'investing', 'financing']`.
   - Enforces strictly one-sided non-zero line (`debit > 0 XOR credit > 0`).
   - Enforces `total_debit == total_credit` and `> 0.00` via `Money::comp()`.
   - Generates `JE-YYYYMM-{uniqid}` (`generateEntryNumber()`) and creates `'status' => 'draft'` header + `lines`.
2. **`post(int $entryId, int $userId): JournalEntry`**
   - Acquires pessimistic row lock (`lockForUpdate()`).
   - Verifies `$entry->status === 'draft'`, `lines->count() >= 2`, all line accounts remain active non-group accounts, `total_debit == total_credit > 0`.
   - **Mandatory Period Enforcement (`assignOpenAccountingPeriod($entry->entry_date)`):**
     - Queries `FiscalYear` where `status = 'open'` and `start_date <= entry_date <= end_date`. Throws `ValidationException` (`entry_date`) if missing/draft/closed.
     - Queries child `AccountingPeriod` where `status = 'open'` and `start_date <= entry_date <= end_date`. Throws `ValidationException` (`entry_date`) if missing or closed.
     - Attaches `fiscal_year_id` and `accounting_period_id` alongside `status = 'posted'`, `posted_by`, `posted_at`.
3. **`update(int $entryId, array $data, int $userId): JournalEntry`**
   - Locks entry (`lockForUpdate()`).
   - **Rejects non-draft entries:** `if ($entry->status !== 'draft') throw ValidationException::withMessages(['status' => 'Only draft journal entries can be edited. Posted journal entries must be reversed instead.'])`.
   - Note: `JournalEntryController` routes (`edit`, `update`) still allow opening the Edit page for posted entries, making this service check the final security guard.
   - Replaces header attributes (`entry_date`, `reference`, `reference_number`, `description`) and recreates all `lines` (preserving `tax_id` and `cash_flow_activity`) cleanly inside the transaction.
4. **`reverse(int $entryId, int $userId): JournalEntry`**
   - Locks original entry (`lockForUpdate()`), verifies `status === 'posted'` and `$entry->reversal === null` (`exists()` check on `reverses_entry_id`).
   - Builds mirrored lines swapping `debit` <-> `credit` while preserving `tax_id`, `cash_flow_activity`, `description`, `currency_code`, `exchange_rate`.
   - Calls `$this->create(...)` then `$this->post(...)` on the reversal entry, ensuring the reversal date also falls in an open Fiscal Year & Period, and writes `reverses_entry_id = $entry->id` via `JournalEntry::$allowControlledEdit = true`.
   - *Note:* `reverse()` is not currently exposed in `routes/web.php` or `JournalEntryController`, though it is actively tested in `JournalEntryTaxFilterTest`.

---

## 3. Tax & Voucher Calculation Services

### `TaxCalculationService` (`app/Services/Accounting/TaxCalculationService.php`)
Calculates tax amounts **independently on the server** (`calculateLine(...)`):
- Queries active `Tax` definitions (`vat_0`, `vat_15`, `wht_3`, `wht_30`, `excise`, or custom configured taxes).
- Prevents duplicate selection of the same `tax_id` on one line.
- **Payable Settlement Guard:** When `$allowInputVatAndExcise === false`, blocks any `excise` tax or `vat` tax with `rate > 0%` (prevents double-claiming Input VAT on AP settlement payments), while permitting `WHT` and `0% VAT`.
- Calculates taxes independently against `base_amount` (`percentageOf($base, $rate, 2)`) or validates non-negative `manual_amount` for `calculation_type = 'manual_amount'`.
- Converts every tax amount individually to ETB via `Money::convertToBase($taxAmount, $rate, 2)`.
- **Net Formula:** `net_amount = base_amount + vat_amount + excise_amount - wht_amount` (and symmetrically `net_amount_etb = base_amount_etb + vat_amount_etb + excise_amount_etb - wht_amount_etb`, ensuring the posted journal entry lines strictly balance in ETB!).

### `TaxAccountResolver` (`app/Services/Accounting/TaxAccountResolver.php`)
- **`resolveAccountForTax(Tax $tax, string $side): Account`** — Selects `output_account_id` (`$side === 'sale'`) or `input_account_id` (`$side === 'purchase'`). Throws explicit `ValidationException` pointing the user to Accounting Tax Configuration if null, inactive, missing, or a group account.

### `VoucherTaxPostingHelper` (`app/Services/Accounting/VoucherTaxPostingHelper.php`, `558` lines)
Shared orchestrator used by **PV, CPV, CRV, CSI, and PCPV**:
1. **`prepareSingleAmountVoucher(array $data, bool $isPayableCapable = false)`:** Validates currency, checks `payable_settlement` lines use `'liability'` accounts, calls `TaxCalculationService::calculateLine()` per line, sums header totals in transaction currency and ETB, rejects `total_amount <= 0`.
2. **`persistLineTaxes(Model $lineModel, array $appliedTaxes)`:** Creates `voucher_line_taxes` snapshot rows.
3. **`buildJournalLinesForPosting(...)`:**
   - **Cash-Equivalent Gate:** Locks settlement account (`bank_account_id`, `cash_account_id`, `petty_cash_account_id`, or `receiving_account_id`), confirms active Asset ledger AND checks `if (!$settlementAccount->is_cash_equivalent) throw ValidationException`! *(Note: lines 206–225 in the source repeat this lock/check block unnecessarily).*
   - Recomputes every line and tax from stored DB inputs (never trusts frontend totals!), updates line and header totals, snapshots `posted_account_id` onto `voucher_line_taxes`, and groups non-zero tax postings by `tax_id:account_id:direction` (so VAT 15%, VAT 30%/WHT 30%, Excise, and WHT 3% remain separate identifiable `JournalEntryLine`s with `tax_id` populated!).
   - Constructs balanced ETB lines:
     - `purchase` side (`PV`, `CPV`, `PCPV`): `DR` Base lines -> `DR` Input VAT / Excise (`direction === 'add'`) -> `CR` WHT Payable (`direction === 'deduct'`) -> `CR` Cash/Bank settlement lines (with `cash_flow_activity` or `defaultOperatingCashFlow ? 'operating' : null`).
     - `sale` side (`CRV`, `CSI`): `DR` Cash/Bank net settlement lines -> `DR` WHT Receivable (`direction === 'deduct'`) -> `CR` Revenue/Allocation lines -> `CR` Output VAT / Excise Payable (`direction === 'add'`).
4. **`summarizeTaxBreakdownFromLines(Collection $lines)`:** Groups `voucher_line_taxes` by `tax_id`, ordered by `Tax::sort_order`, returning itemized tax breakdown items for `Show` pages.

---

## 4. Voucher Services Summary

| Service | Specific Rules Beyond Shared Tax Helper |
|---|---|
| `PaymentVoucherService` | Settlement (`bank_account_id`) active asset; `direct_expense` vs `payable_settlement` |
| `CashPaymentVoucherService` | Settlement (`cash_account_id`) active asset; line account != `cash_account_id` |
| `CashReceiptVoucherService` | Settlement (`receiving_account_id`) active asset; line account != `receiving_account_id` |
| `CashSalesInvoiceService` | Settlement (`receiving_account_id`) active asset; every line account MUST be `type === 'revenue'`; passes `defaultOperatingCashFlow: true` |
| `PettyCashPaymentVoucherService` | Settlement (`petty_cash_account_id`) active asset; every line account MUST be `type === 'expense'`; passes `defaultOperatingCashFlow: true` |
| `JournalVoucherService` | Dual-sided (`debit_currency` XOR `credit_currency`); optional per-line taxes (`isDebit` -> `'purchase'`, else `'sale'`, blocks Input VAT/Excise on debit to `liability`); reconciles minor per-line ETB rounding drift `<= 0.05` ETB onto the last credit line (`lastBaseCreditIdx`); aggregates tax postings into separated `JournalEntryLine`s with `tax_id`. |

---

## 5. Fiscal Calendar, Accounts, CSV Import & Reporting Services

- **`FiscalYearService` (`app/Services/Accounting/FiscalYearService.php`):**
  - `create($data, $userId)`: Prevents overlapping date ranges with existing fiscal years, wraps creation of `FiscalYear` (`status = 'draft'`) and 1+ sequential monthly `AccountingPeriod` rows (`status = 'open'`) generated by iterating `CarbonImmutable` month boundaries (`generateMonthlyPeriods()`).
  - `open(FiscalYear $fy)`: Transitions `draft -> open`.
  - `close(FiscalYear $fy, $userId)`: Transitions `open -> closed` only if zero periods remain `'open'`.
- **`AccountingPeriodService` (`app/Services/Accounting/AccountingPeriodService.php`):**
  - `close(AccountingPeriod $period, $userId)`: Closes an `'open'` period only if parent `FiscalYear` is `'open'`.
- **`AccountService` (`app/Services/Accounting/AccountService.php`):**
  - `getTree()`: Loads all accounts ordered by `code`, builds nested `children` recursively in memory.
  - `create(array $data)`: Enforces parent exists, `parent->is_group === true`, `parent->is_active === true`, and `parent->type === $data['type']`.
- **`AccountImportService` (`app/Services/Accounting/AccountImportService.php`):**
  - Parses UTF-8/BOM CSV in two formats: **legacy 7-column** (`code,name,type,parent_code,is_group,is_active,description`) or **extended 10-column** (`...,is_cash_equivalent,cash_flow_category,cash_flow_adjustment`).
  - Rejects duplicate DB or in-file codes, validates booleans (`true/false/1/0/yes/no`), validates strict Cash Flow rules (groups cannot set any CF flags; `is_cash_equivalent` only on active asset ledgers with no category/adjustment; `cash_flow_category` only on `asset`/`liability`/`equity`; `cash_flow_adjustment` only on `revenue`/`expense`).
  - Resolves parent-child dependencies iteratively regardless of CSV row order inside `DB::transaction`.
- **`FinancialReportService` (`app/Services/Accounting/FinancialReportService.php`):**
  - **`balanceSheet(string $asOfDate): array`**: Aggregates posted `journal_entry_lines` `<= $asOfDate` per ledger account (assets = `debit - credit`, liabilities/equity = `credit - debit`; includes inactive accounts that have posted history), builds hierarchical Asset/Liability/Equity trees recursively, and computes **unclosed `current_earnings = totalRevenue - totalExpenses`** (`<= $asOfDate`) via `Money::sub`. Checks `is_balanced` (`Assets == Liabilities + Equity + CurrentEarnings`).
  - **`incomeStatement(string $startDate, string $endDate): array`**: Aggregates posted `journal_entry_lines` between `$startDate` and `$endDate` for Revenue (`credit - debit`) and Expense (`debit - credit`) trees, returning `total_revenue`, `total_expenses`, and `net_income`. **Does NOT implement a Cash Flow Statement method.**
