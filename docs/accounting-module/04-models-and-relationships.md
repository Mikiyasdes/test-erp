# 04 — Eloquent Models & Relationships

> **Related Docs:** [03-database-schema.md](./03-database-schema.md) · [05-services-and-business-logic.md](./05-services-and-business-logic.md) · [12-accounting-rules-and-design-decisions.md](./12-accounting-rules-and-design-decisions.md)

All 19 accounting models reside under `app/Models/Accounting/`, with one shared polymorphic trait (`app/Models/Accounting/Concerns/HasVoucherTaxes.php`).

---

## 1. Core Accounting & Calendar Models

### `Account` (`app/Models/Accounting/Account.php`)
- **Fillable (`10` attributes):** `code`, `name`, `type`, `description`, `parent_id`, `is_group`, `is_active`, `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`.
- **Default Attributes:** `is_group => true`, `is_active => true`, `is_cash_equivalent => false`.
- **Casts:** `is_group => boolean`, `is_active => boolean`, `is_cash_equivalent => boolean`.
- **Relationships:**
  - `parent(): BelongsTo` -> `Account` (`parent_id`)
  - `children(): HasMany` -> `Account` (`parent_id`, ordered by `code`)
  - `journalEntryLines(): HasMany` -> `JournalEntryLine`
  - `paymentVoucherLines(): HasMany` -> `PaymentVoucherLine`

### `FiscalYear` (`app/Models/Accounting/FiscalYear.php`)
- **Fillable:** `name`, `code`, `start_date`, `end_date`, `status` (`draft|open|closed`), `created_by`, `closed_by`, `closed_at`.
- **Casts:** `start_date => date`, `end_date => date`, `closed_at => datetime`.
- **Relationships:**
  - `accountingPeriods(): HasMany` -> `AccountingPeriod` (ordered by `period_number`)
  - `creator(): BelongsTo` -> `User` (`created_by`)
  - `closer(): BelongsTo` -> `User` (`closed_by`)

### `AccountingPeriod` (`app/Models/Accounting/AccountingPeriod.php`)
- **Fillable:** `fiscal_year_id`, `name`, `period_number`, `start_date`, `end_date`, `status` (`open|closed`), `closed_by`, `closed_at`.
- **Casts:** `period_number => integer`, `start_date => date`, `end_date => date`, `closed_at => datetime`.
- **Relationships:**
  - `fiscalYear(): BelongsTo` -> `FiscalYear`
  - `closer(): BelongsTo` -> `User` (`closed_by`)

---

## 2. Journal Entry Models & Immutability Guards

### `JournalEntry` (`app/Models/Accounting/JournalEntry.php`)
- **Static Controlled Edit Bypass:** `public static bool $allowControlledEdit = false;`
- **Fillable:** `entry_number`, `entry_date`, `reference`, `reference_number`, `description`, `currency_code`, `exchange_rate`, `status`, `total_debit`, `total_credit`, `reverses_entry_id`, `fiscal_year_id`, `accounting_period_id`, `created_by`, `posted_by`, `posted_at`.
- **Casts:** `entry_date => date`, `posted_at => datetime`, `exchange_rate => decimal:6`, `total_debit => decimal:2`, `total_credit => decimal:2`.
- **Immutability Boot Hooks (`booted()`):**
  - `updating`: Unless `$allowControlledEdit` is `true`, blocks modifying entries whose original status (`getOriginal('status')`) is `'posted'`, throwing `ValidationException::withMessages(['status' => 'Posted journal entries are immutable and must be reversed instead.'])`.
  - `deleting`: Unconditionally blocks deleting posted entries.
- **Relationships:**
  - `lines(): HasMany` -> `JournalEntryLine` (ordered by `line_number`)
  - `fiscalYear(): BelongsTo` -> `FiscalYear`
  - `accountingPeriod(): BelongsTo` -> `AccountingPeriod`
  - `creator(): BelongsTo` (`created_by`), `poster(): BelongsTo` (`posted_by`)
  - `reversedEntry(): BelongsTo` -> `self` (`reverses_entry_id`)
  - `reversal(): HasOne` -> `self` (`reverses_entry_id`)
  - Reverse `hasOne` source-voucher links (`journal_entry_id`): `paymentVoucher()`, `cashPaymentVoucher()`, `cashReceiptVoucher()`, `cashSalesInvoice()`, `pettyCashPaymentVoucher()`, `journalVoucher()`.
- **Helper Methods & Scopes:**
  - `resolveSourceVoucher(): ?Model` — Returns the first non-null related source voucher across the 6 voucher `hasOne` relationships.
  - `scopeFilterByTax(Builder $query, int $taxId): Builder` — Filters `JournalEntry` rows that match `$taxId` either directly via `journal_entry_lines.tax_id` OR via `whereIn('id', ...)` across all 6 voucher headers -> `lines` -> `voucher_line_taxes` (`tax_id = $taxId`). Notice: this uses indexed subqueries and avoids matching tax names inside descriptions.

### `JournalEntryLine` (`app/Models/Accounting/JournalEntryLine.php`)
- **Fillable:** `journal_entry_id`, `line_number`, `account_id`, `tax_id`, `description`, `cash_flow_activity`, `debit`, `credit`.
- **Casts:** `debit => decimal:2`, `credit => decimal:2`.
- **Boot Guard (`ensureParentIsDraft()`):** On `creating`, `updating`, and `deleting`, loads parent `JournalEntry` (`lockForUpdate()`) and throws `ValidationException` if parent is `posted` and `!JournalEntry::$allowControlledEdit`.
- **Relationships:** `journalEntry()`, `account()`, `tax()`.

---

## 3. Currency, Tax & Polymorphic Tax Models

### `Currency` (`app/Models/Accounting/Currency.php`)
- **Fillable:** `code`, `name`, `symbol`, `decimal_places`, `is_base`, `is_active`, `sort_order`.
- **Methods & Scopes:** `toEnum(): ?App\Enums\Currency`, `scopeActive()`, `scopeOrdered()`.

### `Tax` (`app/Models/Accounting/Tax.php`)
- **Fillable:** `code`, `name`, `tax_category` (`vat|wht|excise`), `calculation_type` (`percentage|manual_amount`), `rate` (`decimal:4`), `direction` (`add|deduct`), `output_account_id`, `input_account_id`, `is_active`, `sort_order`.
- **Relationships:** `outputAccount()`, `inputAccount()`.
- **Scopes:** `scopeActive()`, `scopeOrdered()`.

### `VoucherLineTax` (`app/Models/Accounting/VoucherLineTax.php`)
- **Fillable:** `taxable_type`, `taxable_id`, `tax_id`, `tax_code`, `tax_name`, `tax_category`, `calculation_type`, `direction`, `rate`, `base_amount`, `tax_amount`, `base_amount_etb`, `tax_amount_etb`, `posted_account_id`.
- **Relationships:** `taxable(): MorphTo`, `tax(): BelongsTo`, `postedAccount(): BelongsTo`.

### `HasVoucherTaxes` (`app/Models/Accounting/Concerns/HasVoucherTaxes.php`)
Attached to all **6** voucher line models (`PaymentVoucherLine`, `CashPaymentVoucherLine`, `CashReceiptVoucherLine`, `CashSalesInvoiceLine`, `PettyCashPaymentVoucherLine`, `JournalVoucherLine`):
```php
public function taxes(): MorphMany
{
    return $this->morphMany(VoucherLineTax::class, 'taxable')->orderBy('id');
}
```

---

## 4. Voucher Models Summary

| Header Model | Line Model | Settlement / Main FKs | Currency/Tax Casts | Notable Difference |
|---|---|---|---|---|
| `PaymentVoucher` | `PaymentVoucherLine` | `bank_account_id`, `journal_entry_id`, `creator`, `poster` | `voucher_date` (`date`), `posted_at` (`datetime`), `exchange_rate` (`decimal:6`), `*_amount` / `*_etb` (`decimal:2`) | Has `payment_type`; line fillable has `cash_flow_activity` |
| `CashPaymentVoucher` | `CashPaymentVoucherLine` | `cash_account_id`, `journal_entry_id`, `creator`, `poster` | Same | Has `payment_type`; line fillable has `cash_flow_activity` |
| `CashReceiptVoucher` | `CashReceiptVoucherLine` | `receiving_account_id`, `journal_entry_id`, `creator`, `poster` | Same | Counterparty field is `received_from`; line fillable has `cash_flow_activity` |
| `CashSalesInvoice` | `CashSalesInvoiceLine` | `receiving_account_id`, `journal_entry_id`, `creator`, `poster` | Same | Date/Number fields are `invoice_date`, `invoice_number`, `customer_name`; line does **not** have `cash_flow_activity` |
| `PettyCashPaymentVoucher` | `PettyCashPaymentVoucherLine` | `petty_cash_account_id`, `journal_entry_id`, `creator`, `poster` | Same | Line does **not** have `cash_flow_activity` |
| `JournalVoucher` | `JournalVoucherLine` | `journal_entry_id`, `creator`, `poster` | `total_debit_currency`, `total_credit_currency`, `total_debit_etb`, `total_credit_etb` | Dual-sided (`debit_currency`, `credit_currency`, `debit`, `credit`, `cash_flow_activity`) |
