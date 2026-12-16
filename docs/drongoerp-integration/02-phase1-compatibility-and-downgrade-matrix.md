# Phase One: Compatibility Matrix & Exact Downgrade Specification

Because DrongoERP uses `server.php`, `webpack.mix.js`, `engine/`, and `modules/` + `modules_statuses.json` (and Gull Admin `.vgt-table` / `v-select` on the live demo), DrongoERP is **older than MiniBiz ERP's Laravel 13 / PHP 8.3+ / Inertia v3 / Vue 3 / Vite 7 stack**. Exact target versions remain `[REQUIRES DRONGOERP REPO VERIFICATION]`, so the downgrade rules below are engineered to make the ported backend compatible with **PHP 7.4+ / 8.0+ and Laravel 8 / 9 / 10**.

---

## 1. 20-Point Architectural Compatibility Matrix

| # | Area | MiniBiz ERP (Verified) | DrongoERP (Observed / Inferred) | Compatibility Impact & Safest Adaptation | New Dep Required? | Direct Reuse? |
|---|---|---|---|---|---|---|
| 1 | **PHP Version** | `^8.3` (`ext-bcmath`) using `enum`, `readonly`, `match()`, union types, `?->`, `str_starts_with()`, named args | `[REQUIRES VERIFICATION]` Likely PHP 7.4–8.2 | Rewrite PHP 8.0–8.2 syntax down to PHP 7.4-safe OOP; retain `ext-bcmath` dependency | No (`ext-bcmath` standard) | After syntax downgrade |
| 2 | **Laravel Version** | `laravel/framework ^13.17` | `[REQUIRES VERIFICATION]` Likely Laravel 8–10 (`server.php`, `webpack.mix.js`) | Do **not** upgrade DrongoERP; downgrade `casts(): array`, `Rule::enum`, `'decimal:0,2'`, and Laravel 11 `Schema` calls | No | After API downgrade |
| 3 | **Packages** | Fortify, Inertia v3, Wayfinder, Pest 5, Larastan 3.9 | Modular (`modules_statuses.json` / `nwidart/laravel-modules` + Pusher/Redis) | Drop Fortify, Wayfinder, and Inertia; register via DrongoERP's native module provider | No | No (framework-bound) |
| 4 | **Database Driver** | MySQL strict mode (`utf8mb4`); tests use SQLite `:memory:` | MySQL (`DB_CONNECTION=mysql` per `.env`) | Keep MySQL strict mode; inspect InnoDB FK naming length (`<= 64 chars`), add `company_id`/`branch_id` FKs | No | With schema adaptation |
| 5 | **Model Architecture** | 20 models under `App\Models\Accounting\*`, using Laravel 11 `protected function casts(): array` | `[REQUIRES VERIFICATION]` Likely under `Modules\Accounting\Entities\` or `app/` + `engine/` tenancy traits | Replace `casts(): array` with `protected $casts = [...]` on **all 20 models**; inherit DrongoERP base model / company scope | No | After `$casts` + namespace change |
| 6 | **Service Architecture** | 16 BCMath transactional services (`App\Support\Accounting\Money`, `JournalEntryService`, `VoucherTaxPostingHelper`) | `[REQUIRES VERIFICATION]` Likely `Modules\...\Services` or `engine/` | **Core reusable asset:** strip PHP 8.1 `readonly`, constructor promotion & named args; parameterize base currency & tenant scope | No | **Yes (Core Logic)** |
| 7 | **Controller Architecture** | 16 controllers calling `Inertia::render(...)` | Confirmed SPA architecture (`resources/src/views/app/pages/accounting/` + `postman/`) | Rewrite controllers as REST JSON endpoints matching DrongoERP's API envelope, pagination, and `axios` services | No | Structure only |
| 8 | **Routing Architecture** | `routes/web.php` + Fortify + Wayfinder TS generation | Root `routes/` (API + SPA catch-all) + `resources/src/router.js` | Register REST routes in `routes/api.php` (or `engine/` route file) and add Vue Router entries in `resources/src/router.js` | No | Route map only |
| 9 | **Migration Architecture** | 33 flat files with historical corrections (`tax_id` ordering bug in MySQL, Laravel 11 `Schema::getIndexes()`) | `database/migrations/` + `modules/<Name>/Database/Migrations/` | Consolidate into clean, dependency-ordered additive module migrations; strip Laravel 11 `Schema::getIndexes()` | No (`doctrine/dbal` if needed on L<=10) | **No (Must reorder)** |
| 10 | **Authentication** | Laravel Fortify (`auth`, `verified`, 2FA) | `[REQUIRES VERIFICATION]` Likely Sanctum / Passport / JWT / Web session (`postman/` suggests API auth too) | Reuse DrongoERP's existing auth middleware verbatim; do not add Fortify | No | No |
| 11 | **Authorization** | None (`authorize()` returns `true` everywhere) | Must check roles/permissions/policies (`DrongoERP` permission system) | Replace `return true;` with DrongoERP Policy / Gate / RBAC permission checks on every route & FormRequest | No (use existing RBAC) | No (Add RBAC) |
| 12 | **Frontend Framework** | Vue 3 (`^3.5.13`, `<script setup lang="ts">`) + Inertia v3 + Vite (`vite-plus 1.4.0`) + Tailwind v4 | **Confirmed `vue ^2.7.16` + `@vue/composition-api ^1.7.2` + `laravel-mix ^6.0.41` (Node 14) + `vue-router ^3.6.5` + `vuex ^3.6.0` + `vue-i18n ^8.28.2` + `axios ^0.19.2`** | Do **not** install Vue 3, Vite, Inertia, Tailwind, or TypeScript; rewrite UI in Vue 2 Options API (or `@vue/composition-api`), standard `.js`, `axios`, and `vue-router` | No | Math/tax TS->JS logic only |
| 13 | **UI Components** | `reka-ui ^2.9.8`, `@lucide/vue`, `vue-sonner`, custom Tailwind Drongo* wrappers | **Confirmed `bootstrap ^4.5.3` + `bootstrap-vue ^2.23.1` + `vue-good-table ^2.21.11` + `vue-select ^3.20.3` + `vuejs-datepicker` / `vue2-daterange-picker` + `vue-sweetalert2 ^3.0.8` + `vee-validate ^3.4.15`** | Reuse DrongoERP's native `b-modal`/`b-card`, `.vgt-table`, `v-select`, `vee-validate`, and `this.$swal` directly | No | Tax calculator logic only |
| 14 | **Currency & Money** | `Money` (BCMath scale 8), `Currency` PHP 8.1 enum hardcoded to `ETB` | MySQL currency config; Ethiopian company base `ETB` (`Africa/Addis_Ababa`) | Downgrade `Currency` enum to PHP 7.4 class; read base currency from DrongoERP company/settings instead of hardcoding `'ETB'` | No (`ext-bcmath`) | **Yes (Core Engine)** |
| 15 | **Tax Configuration** | `taxes` + polymorphic `voucher_line_taxes` (`vat_0`, `vat_15`, `wht_3`, `wht_30`, `excise`) | Existing tax settings + `MOR_USE_EIMS` Ethiopian VAT/WHT/Excise | Map MiniBiz tax engine to DrongoERP tax master records instead of creating competing VAT tables | No | Engine only |
| 16 | **Company & Branch** | Single-company (no `company_id` or `branch_id` columns anywhere) | Company TIN/profile + branches (`Factory` plan, `Addis Ababa`) | Add `company_id` and nullable/required `branch_id` to COA, Fiscal Years, JEs, Vouchers, and Reports | No | Must extend |
| 17 | **Multi-Company Support** | Single-tenant DB | `[REQUIRES VERIFICATION]` Likely multi-company or multi-branch isolation in `engine/` | Apply DrongoERP's tenant/company global scope; ensure unique keys (`code`, `entry_number`, `voucher_number`) are scoped per company | No | Must extend |
| 18 | **Existing Workflows** | Standalone vouchers + CSV account import | Existing Sales, Purchases, Invoices, Payments, Products, Inventory, Warehouses, Manufacturing | Bridge existing Sales/Purchases/Payments to `JournalEntryService` via listeners/services; **do not** duplicate Invoices/Contacts | No | Core JE posting reused |
| 19 | **E-Invoicing (`EIMS`)** | None | `MOR_USE_EIMS` & `MOR_API_BASE_URL` | Keep EIMS API submission asynchronous/separate from ledger DB transaction; trigger/track accounting via invoice posted state | No | New adapter |
| 20 | **Testing Architecture** | Pest 5 + SQLite `:memory:` | `phpunit.xml` (`[REQUIRES VERIFICATION]` PHPUnit 8/9/10) | Port Pest tests (`it(...)`) to standard `PHPUnit\Framework\TestCase` classes using `Tests\TestCase` | No | Test scenarios only |

---

## 2. Exact File-by-File Code Downgrade Plan

### A. `app/Enums/Currency.php` -> PHP 7.4/8.0 Class Constants
**Problem:** Uses `enum Currency: string` (PHP 8.1+) and `match ($this)` (PHP 8.0+).  
**Downgrade Change:** Convert to `final class Currency` (or `Modules\Accounting\Enums\Currency`):
- `public const ETB = 'ETB';`, `USD`, `EUR`, `GBP`
- Replace `self::cases()` with `public static function codes(): array { return [self::ETB, self::USD, self::EUR, self::GBP]; }`
- Replace `match` inside `label()`, `symbol()`, `sortOrder()` with static lookup arrays / `switch`.
- Replace `self::tryFrom(...)` in `tryFromNormalized()` with `in_array($upper, self::codes(), true) ? new self($upper) : null` (or return string code).

### B. `app/Support/Accounting/Money.php` -> PHP 7.4+ Compatible
**Problem:** Uses `string|int|float|null` union type hints (PHP 8.0+) and `str_starts_with()` (PHP 8.0+).  
**Downgrade Change:**
- Move union types to PHPDoc `@param string|int|float|null $value` and `@return string`.
- Replace `str_starts_with($normalized, '-')` (line 92) with `strpos($normalized, '-') === 0`.
- Keep all `bcadd`, `bcsub`, `bcmul`, `bcdiv`, `bccomp` calls intact (100% compatible with PHP 7.4+ `ext-bcmath`).

### C. All 20 Eloquent Models (`app/Models/Accounting/*.php`) -> Laravel 8–10 `$casts`
**Problem:** Every single accounting model (`Account`, `FiscalYear`, `AccountingPeriod`, `JournalEntry`, `JournalEntryLine`, `Currency`, `Tax`, `VoucherLineTax`, plus all 12 voucher & line models) defines:
```php
protected function casts(): array { return [ ... ]; } // Laravel 11+ ONLY!
```
**Downgrade Change:** Convert back to:
```php
protected $casts = [ ... ];
```
Without this change, dates (`entry_date`, `voucher_date`), datetimes (`posted_at`, `closed_at`), booleans (`is_group`, `is_active`, `is_cash_equivalent`), and decimals (`exchange_rate`, `debit`, `credit`) would silently remain raw strings/integers in Laravel 8–10!

### D. Validation Requests (`HasCurrencyAndTaxRules.php` + 8 Request Classes) -> Laravel 8+
**Problem:**
1. `Rule::enum(CurrencyEnum::class)` in `HasCurrencyAndTaxRules.php` (Laravel 9+ / PHP 8.1+).
2. `'decimal:0,6'` and `'decimal:0,2'` in `HasCurrencyAndTaxRules.php` and all 6 `Store*VoucherRequest` + `StoreJournalVoucherRequest` files (Laravel 9.x / 10+).
**Downgrade Change:**
1. Replace `Rule::enum(CurrencyEnum::class)` with `Rule::in(Currency::codes())`.
2. Replace `'decimal:0,2'` with `'regex:/^\d+(\.\d{1,2})?$/'` (and `'gte:0'` or `'gt:0'` per line rule), and `'decimal:0,6'` with `'regex:/^\d+(\.\d{1,6})?$/'`.
3. Replace `return true;` in `authorize()` with DrongoERP permission gate checks (e.g. `$this->user()->can('accounting.voucher.create')`).

### E. Services (`app/Services/Accounting/*.php`)
**Problem:**
1. `PettyCashPaymentVoucherService.php`: `private readonly` constructor promotion (PHP 8.1+).
2. 7 Voucher Services + `VoucherTaxPostingHelper`: constructor property promotion (`public function __construct(private Service $x)` - PHP 8.0+) and named arguments (`isPayableCapable: false` - PHP 8.0+).
3. `AccountImportService.php` & `JournalEntryController.php`: `match (...)` expression (PHP 8.0+).
4. `VoucherTaxPostingHelper.php`: `?->` nullsafe operator (PHP 8.0+).
5. `TrialBalanceController.php`: Uses `(float)` math and excludes inactive accounts (MiniBiz defect!).
**Downgrade & Hardening Change:**
- Expand constructor property promotion into explicit properties + `__construct(...)` assignments.
- Remove `readonly` keyword; replace named args with positional args (`prepareSingleAmountVoucher($data, false)` or an associative `$options` array).
- Replace `match` with `switch` or keyed lookup arrays; replace `?->` with `optional(...)` or explicit ternary checks.
- Fix `TrialBalanceController` during porting to use `Money::add`/`sub`/`comp` (BCMath) and preserve historical inactive accounts consistently with `FinancialReportService` and `GeneralLedgerController`.
- Replace `uniqid()` temporary document numbering with `DB::transaction` + `lockForUpdate()` sequence counters scoped by company and fiscal year.

### F. Migrations (`database/migrations/`)
**Problem:**
1. `2026_12_03_141013` creates `journal_entry_lines` referencing `taxes` before `2026_12_10_000003` creates `taxes` (fails strict MySQL).
2. `2026_12_10_000001` calls `Schema::getIndexes()` / `Schema::getForeignKeys()` (Laravel 11+ only).
3. `journal_entry_lines` uses raw `DB::statement('ALTER TABLE ... ADD CONSTRAINT chk_journal_lines_...')` — valid on MySQL **8.0.16+** (`CHECK` constraints enforced), silently ignored on MySQL 5.7, incompatible if constraint names exceed 64 chars with prefixed tables.
**Downgrade Change:**
- Create fresh topological migrations inside the Accounting module: `accounts` -> `currencies` / `taxes` -> `fiscal_years` -> `accounting_periods` -> `journal_entries` -> `journal_entry_lines` -> voucher headers & lines -> `voucher_line_taxes`.
- Drop the Laravel 11 reconciliation migration (`2026_12_10_000001`) and merge its FKs/indexes directly into the table creation migrations.
- Keep server-side `Money` validation in `JournalEntryService` as primary enforcement alongside optional MySQL 8 `CHECK` checks (verified against DrongoERP's MySQL version).

### G. Frontend (`resources/js/` -> DrongoERP Mix Stack)
- Keep pure BigInt fixed-point calculation logic from `resources/js/lib/decimalMoney.ts` (`INTERNAL_SCALE = 8`, `HALF_UP` rounding) and `taxCalculator.ts`, transpiled/rewritten to standard ES6 `.js` (or TypeScript only if `webpack.mix.js` configures `mix.ts()`).
- Replace Inertia `useForm` / `Link` / Wayfinder with DrongoERP's native form submission (Axios/fetch REST calls or Blade `@csrf` forms, depending on `DrongoERP/package.json`).
- Use DrongoERP's native `.vgt-table`, `v-select`, Gull Admin cards/modals, and `#f08109` / `#10b981` / `#ef4444` / `#3b82f6` palette (matching [drongoerp-ui-specification.md](file:///c:/dev/mini-biz-erp/docs/drongoerp-ui-specification.md)).
