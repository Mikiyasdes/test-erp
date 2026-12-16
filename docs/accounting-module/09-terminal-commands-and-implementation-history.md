# 09 — Terminal Commands & Implementation History

> **Related Docs:** [03-database-schema.md](./03-database-schema.md) · [10-testing-and-quality-assurance.md](./10-testing-and-quality-assurance.md) · [15-deployment-and-maintenance.md](./15-deployment-and-maintenance.md)

> [!IMPORTANT]
> **Evidence Transparency Notice:** `C:\dev\mini-biz-erp` is **not** a Git repository (no `.git/` folder exists), and live terminal access to external OS PSReadLine history files outside the project directory was blocked by sandbox permissions during this session. Therefore:
> - **Section A** reproduces historical commands up to `2026-12-08` previously documented in `docs/handover/09-terminal-commands.md`.
> - **Section B** documents commands **inferred from repository artifacts** (`database/migrations/`, `composer.json`, `package.json`) for the `2026-12-10` through `2026-12-13` phases.
> - **Section C** gives recommended equivalent Artisan/npm commands for reproducing these stages. No inferred command is presented as verified historical execution.

---

## 1. Chronological Implementation Timeline (From Repository Migrations & Evidence)

| Stage & Date | Implemented Scope | Migrations / Key Files Created | Evidence Status |
|---|---|---|---|
| **Stage 1 (`2026-12-02`)** | Chart of Accounts foundation & hierarchy UI | `2026_12_02_111003_create_accounts_table.php`, `Account`, `AccountService`, `AccountController`, `Accounts/Index.vue`, `AccountTree.vue` | Recovered via `docs/handover/09-terminal-commands.md` + files |
| **Stage 2 (`2026-12-03`–`07`)** | Journal Entries, Reversal FK, Reference Number, General Ledger, Trial Balance | `2026_12_03_140934`, `141013`, `2026_12_04_114718`, `2026_12_07_084523`, `JournalEntryService`, `GeneralLedgerController`, `TrialBalanceController` | Recovered + files |
| **Stage 3 (`2026-12-07`–`08`)** | 6 Operational Vouchers (PV, CPV, JV, CRV, CSI, PCPV) + CSV Account Import | `2026_12_07_090932`..`2026_12_08_133009` (`create_payment_vouchers_table` through `create_petty_cash_payment_voucher_lines_table` + 3 corrective PV migrations) | Recovered + files |
| **Stage 4 (`2026-12-10`)** | Pending PCPV constraint reconciliation + Multi-Currency (`ETB/USD/EUR/GBP`), Multi-Tax (`taxes`, `voucher_line_taxes`), Separate Tax Breakdown, JE Tax Filter, All-Accounts GL, `wht_30` rename, DrongoERP UI Redesign | `2026_12_10_000001` through `2026_12_10_000006`, `Money`, `Currency` enum, `CurrencyService`, `TaxCalculationService`, `TaxAccountResolver`, `VoucherTaxPostingHelper`, `TaxConfigurationController`, `CurrencySeeder`, `TaxAccountSeeder`, `Drongo*` components, `decimalMoney.ts`, `taxCalculator.ts` | **Inferred from timestamps, seeders & tests** (`2026-12-10`) |
| **Stage 5 (`2026-12-11`–`13`)** | Fiscal Years & Monthly Accounting Periods + Balance Sheet + Income Statement + Cash Flow Statement groundwork (Account flags + `cash_flow_activity` columns + extended 10-col CSV import + `GL` tax filter) | `2026_12_11_073646`, `080626`, `082646`, `185800`, `2026_12_12_074014`, `2026_12_13_191925`, `2026_12_13_204444`, `FiscalYear*`, `AccountingPeriod*`, `FinancialReportService`, `BalanceSheet*`, `IncomeStatement*`, `AccountImportTest`, `BalanceSheetTest`, `IncomeStatementTest` | **Inferred from timestamps & tests** (`2026-12-11`–`13`) |

---

## A. Recovered Historical Commands (Up to `2026-12-08`, via `docs/handover/09-terminal-commands.md`)

*(These commands were recorded in `docs/handover/09-terminal-commands.md` from PSReadLine history lines `16–144` and `1312–2117`.)*

```powershell
# Stage 1 (CoA rebuild after rolling back earlier draft migrations)
php artisan make:migration create_accounts_table
php artisan migrate
php artisan make:model Accounting/Account
php artisan make:request Accounting\StoreAccountRequest
composer dump-autoload
php artisan optimize:clear
php artisan make:controller Accounting/AccountController
npm run build

# Stage 2 (Journal Entries, GL, TB)
php artisan make:migration create_journal_entries_table
php artisan make:migration create_journal_entry_lines_table
php artisan make:model Accounting/JournalEntry
php artisan make:model Accounting/JournalEntryLine
php artisan make:class Services/Accounting/JournalEntryService
php artisan make:controller Accounting/JournalEntryController
php artisan migrate
php artisan make:migration add_reversal_reference_to_journal_entries_table
php artisan make:controller Accounting/GeneralLedgerController
php artisan make:controller Accounting/TrialBalanceController
php artisan make:migration add_reference_number_to_journal_entries_table --table=journal_entries
php artisan migrate

# Stage 3 (Vouchers & Import)
php artisan make:migration create_payment_vouchers_table
php artisan make:migration create_payment_voucher_lines_table
php artisan make:migration add_missing_columns_to_payment_vouchers_table
php artisan make:migration complete_payment_vouchers_table
php artisan make:migration add_payment_voucher_fields
php artisan make:migration create_cash_payment_vouchers_table
php artisan make:migration create_cash_payment_voucher_lines_table
php artisan make:migration create_journal_vouchers_table
php artisan make:migration create_journal_voucher_lines_table
php artisan make:migration create_cash_receipt_vouchers_table
php artisan make:migration create_cash_receipt_voucher_lines_table
php artisan make:migration create_cash_sales_invoices_table
php artisan make:migration create_cash_sales_invoice_lines_table
php artisan make:migration create_petty_cash_payment_vouchers_table
php artisan make:migration create_petty_cash_payment_voucher_lines_table
php artisan migrate
php artisan migrate:status
```

---

## B. Commands Inferred from Project Configuration & Recent Files (`2026-12-10`–`2026-12-13`)

- **Database seeding:** `php artisan db:seed --class=CurrencySeeder`, `php artisan db:seed --class=TaxAccountSeeder`
- **Verification scripts defined in `composer.json` and `package.json`:**
  - `php artisan test` (Pest runner)
  - `npm run types:check` (`vue-tsc --noEmit`)
  - `npm run build` (`vp build`)
  - `composer run test` (`config:clear`, `pint --test`, `phpstan analyse`, `php artisan test`)
  - `composer run lint` (`pint --parallel`)

---

## C. Recommended Equivalent Commands to Reproduce Stage 4 & Stage 5 on a New Implementation

```powershell
# Create Currency, Tax, Fiscal Year, Period, and Cash-Flow Migrations
php artisan make:migration create_currencies_table
php artisan make:migration create_taxes_and_voucher_line_taxes_tables
php artisan make:migration add_currency_and_tax_columns_to_vouchers
php artisan make:migration create_fiscal_years_table
php artisan make:migration create_accounting_periods_table
php artisan make:migration add_fiscal_year_and_accounting_period_to_journal_entries_table --table=journal_entries
php artisan make:migration add_cash_flow_classifications_to_accounts_table --table=accounts
php artisan make:migration add_cash_flow_activity_to_journal_entry_lines_table --table=journal_entry_lines
php artisan make:migration add_cash_flow_activity_to_journal_voucher_lines_table --table=journal_voucher_lines
php artisan make:migration add_cash_flow_activity_to_payment_voucher_lines

# Create Enum, Seeders, Controllers & Requests (note: Artisan has no built-in make:service; make:class creates classes)
php artisan make:enum Enums/Currency --string
php artisan make:seeder CurrencySeeder
php artisan make:seeder TaxAccountSeeder
php artisan make:controller Accounting/FiscalYearController
php artisan make:controller Accounting/AccountingPeriodController
php artisan make:controller Accounting/TaxConfigurationController
php artisan make:controller Accounting/BalanceSheetController
php artisan make:controller Accounting/IncomeStatementController
php artisan make:request Accounting/UpdateJournalEntryRequest

# Execute Migrations, Seed Tax Chart of Accounts, Inspect Routes & Verify Build
php artisan migrate
php artisan db:seed --class=TaxAccountSeeder
php artisan route:list
npm run types:check
npm run build
php artisan test
```
