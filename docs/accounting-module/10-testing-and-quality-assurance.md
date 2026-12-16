# 10 — Testing & Quality Assurance

> **Related Docs:** [08-accounting-workflows.md](./08-accounting-workflows.md) · [12-accounting-rules-and-design-decisions.md](./12-accounting-rules-and-design-decisions.md) · [14-complete-file-reference.md](./14-complete-file-reference.md)

---

## 1. Live Verification Results (Executed `2026-12-14`)

All checks below were executed directly against the unmodified repository in this session:

| Check / Command | Scope | Result | Details |
|---|---|---|---|
| `php artisan test` | Full Pest test suite (Auth, Dashboard, Settings, Unit Accounting, Feature Accounting) | **PASSED** (`exit 0`) | **83 passed (83 tests, 945 assertions)** in `44.26s` on SQLite `:memory:` (`phpunit.xml`). |
| `npm run types:check` | `vue-tsc --noEmit` across Vue 3 + TypeScript frontend | **PASSED** (`exit 0`) | **0 errors** (`18s`). |
| `php vendor/bin/phpstan analyse` | Larastan static analysis (`phpstan.neon`, `level: 7`) on `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/` | **FAILED** (`exit 1`) | **290 errors** (primarily missing `@property` annotations on Eloquent models for dynamically added currency/tax/fiscal attributes, generic `Builder<TModel>` parameters, and resource/nullable type narrowing). Note `composer run test` runs `pint --test` and `phpstan analyse` before `php artisan test`, so `composer run test` will currently fail at the PHPStan step. |

---

## 2. Test Architecture & Fiscal Year Fixture Requirement

All tests inherit from `Tests\TestCase` and use `Illuminate\Foundation\Testing\RefreshDatabase` against **SQLite `:memory:`** (`phpunit.xml`).
Because `JournalEntryService::post()` mandates that `entry_date` fall inside an **`open` `FiscalYear` and `open` `AccountingPeriod`**, every feature test that posts entries or vouchers prepares `FY-2026` in `setUp()` (or inline):

```php
$fiscalYear = app(FiscalYearService::class)->create([
    'name' => 'Fiscal Year 2026',
    'code' => 'FY-2026',
    'start_date' => '2026-01-01',
    'end_date' => '2026-12-31',
], $this->user->id);

app(FiscalYearService::class)->open($fiscalYear);
```

Additionally, voucher tests set `'is_cash_equivalent' => true` on settlement asset accounts and invoke `$this->seed(TaxAccountSeeder::class)` so tax account mappings resolve cleanly.

---

## 3. Accounting Test Suites Inventory (`41` Accounting Tests across `10` Files)

| Test File | Tests | Key Verified Behaviors |
|---|---|---|
| `tests/Unit/Accounting/MoneyAndCurrencyTest.php` | 4 | BCMath anti-float-drift (`0.10 + 0.20 === 0.30`), percentage/FX math, `HALF_UP` rounding (`15.495 -> 15.50`), `Currency` enum helpers, rejecting zero/negative FX rate or unknown currency. |
| `tests/Unit/Accounting/TaxCalculationAndSeederTest.php` | 6 | Idempotent `TaxAccountSeeder`, `1000 USD * 155` + `15% VAT` + `3% WHT` + `50 USD Excise` calculation (`1,170 USD / 181,350 ETB`), `vat_0`, `wht_30`, duplicate/negative excise rejection, payable Input VAT block, `taxes.store`/`update`/`setup-defaults`. |
| `tests/Feature/Accounting/AccountImportTest.php` | 7 | Extended 10-col CSV import with `is_cash_equivalent`, `cash_flow_category`, `cash_flow_adjustment`; backward-compatible 7-col CSV; rejecting `is_cash_equivalent` on group/inactive/liability accounts; rejecting `cash_flow_adjustment` on asset accounts; invalid category rejection; template download headers. |
| `tests/Feature/Accounting/AccountingModuleTest.php` | 2 | Authenticated rendering of CoA, JE Index, GL, TB; confirms `journal-entries.create`/`.store`/`.reverse` routes are absent while `.edit`/`.update` exist; end-to-end CoA -> JE draft -> unbalanced rejection -> balanced update -> post -> GL & TB verification -> posted JE edit rejection. |
| `tests/Feature/Accounting/BalanceSheetTest.php` | 3 | Recursive group totals (`Assets`, `Liabilities`, `Equity`), unclosed `current_earnings = Revenue - Expenses`, `is_balanced = true`, default current date, invalid `as_of_date` validation redirect. |
| `tests/Feature/Accounting/IncomeStatementTest.php` | 3 | Hierarchical `Revenue` & `Expenses` totals over date range, `net_income`, default YTD range, rejecting `end_date < start_date`. |
| `tests/Feature/Accounting/GeneralLedgerAllAccountsTest.php` | 4 | `account_id=all` excludes group accounts, includes inactive accounts with historical postings, excludes unused inactive accounts, isolates opening/running/closing ETB balances per account, foreign-currency ETB reporting, `tax_id` filtering in single & all modes, invalid parameter rejection. |
| `tests/Feature/Accounting/JournalEntryTaxFilterTest.php` | 2 | Service `update()` & `reverse()` preserve `cash_flow_activity`; filtering JE index by individual `tax_id` (`vat_15`, `wht_3`, `wht_30`, `excise`) across all 6 voucher modules while preserving pagination query params. |
| `tests/Feature/Accounting/SeparateTaxBreakdownTest.php` | 1 | PV with `vat_0`, `vat_15`, `wht_3`, `wht_30`, `excise` displays separate tax rows on `PaymentVouchers/Show` and `JournalEntries/Show` and generates distinct `JournalEntryLine`s with `tax_id`. |
| `tests/Feature/Accounting/VoucherMultiCurrencyAndTaxTest.php` | 9 | All 6 voucher `Create` Inertia props; USD/EUR multi-tax posting & GL/TB impact for PV, CPV, PCPV, CRV, CSI, and JV; payable settlement Input VAT guard on PV; JV `cash_flow_activity` passthrough & multi-tax balancing; invalid FX / negative excise / unmapped tax rejection. |

---

## 4. Running Targeted Tests & Coverage Gaps

```powershell
# Run all accounting tests only
php artisan test tests/Unit/Accounting tests/Feature/Accounting

# Run a single test file
php artisan test tests/Feature/Accounting/VoucherMultiCurrencyAndTaxTest.php

# Run frontend TypeScript check
npm run types:check
```

### Known Coverage Gaps
1. **No MySQL-specific test execution:** `phpunit.xml` runs exclusively on SQLite `:memory:`, so MySQL `CHECK` constraints (`chk_journal_lines_*`) and strict MySQL FK creation ordering are not exercised by CI/Pest tests.
2. **No dedicated `FiscalYearController` / `AccountingPeriodController` HTTP tests:** Opening, closing, overlapping-year HTTP errors, and closing-with-open-periods HTTP endpoints are exercised only at the service layer or via test setup helpers rather than HTTP controller tests.
3. **No UI E2E browser suite (Playwright/Dusk):** Vue component interactions (`TaxMultiSelect`, `SearchableSelect`, `CurrencyExchangeFields`) are verified only statically by `vue-tsc`.
4. **No Cash Flow Statement tests** beyond CSV import & column storage, because the Cash Flow report itself is not implemented.
5. **PHPStan (`phpstan analyse`) fails with 290 errors** at Level 7 and needs PHPDoc `@property` / generic typing cleanup before `composer run test` can pass end-to-end.
