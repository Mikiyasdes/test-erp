# 09 — Terminal Command History & Reference

> [!IMPORTANT]
> This record strictly separates **A. Commands actually recovered** from local PowerShell history (`C:\dev\mini-biz-erp-powershell-history.txt` / PSReadLine `ConsoleHost_history.txt`), **B. Commands inferred** from project files, and **C. Recommended commands** for setting up the project on a new Windows PC. No inferred command is presented as historically executed.

---

## A. Commands Actually Recovered from PowerShell History

**Source:** `C:\dev\mini-biz-erp-powershell-history.txt` (lines `16–144` and `1312–2117`; lines `145–1255` belong to separate Frappe/ERPNext/NexERP directories on the same machine and are excluded). No `.git` history exists because Git was not initialized in `C:\dev\mini-biz-erp`.

### Phase 1 — Initial Project Exploration & Early Accounts Prototype
```powershell
php artisan --version
php artisan about
Get-ChildItem app; Get-ChildItem routes; Get-ChildItem resources\js
php artisan route:list
php artisan migrate
php artisan migrate:status
php artisan make:model Accounting/Account -m
php artisan make:migration add_account_fields_to_accounts_table --table=accounts
php artisan make:controller Accounting/AccountController
php artisan serve
npm run dev
npm run build
```

### Phase 2 — Accounts Rebuild & Cleanup (Lines `1339–1546`)
```powershell
php artisan migrate:rollback --step=2
Remove-Item database\migrations\2026_11_19_082220_create_accounts_table.php
Remove-Item database\migrations\2026_11_20_112952_add_account_fields_to_accounts_table.php
Remove-Item app\Models\Accounting -Force
Remove-Item app\Http\Controllers\Accounting -Force
Remove-Item resources\js\pages\Accounting -Recurse -Force
php artisan make:migration create_accounts_table
php artisan migrate
php artisan make:model Accounting/Account
New-Item -ItemType Directory -Force app\Services\Accounting
php artisan make:request Accounting\StoreAccountRequest
composer dump-autoload
php artisan optimize:clear
php artisan make:controller Accounting/AccountController
php artisan route:list --path=accounts
New-Item -ItemType Directory -Force resources\js\pages\Accounting\Accounts
New-Item -ItemType File -Force resources\js\pages\Accounting\Accounts\Index.vue
New-Item -ItemType File -Force resources\js\components\Accounting\AccountTree.vue
npm run build
```
*(History lines `1418–1425`, `1474–1484` also show checking `Get-Service *mysql*`, `Test-NetConnection 127.0.0.1 -Port 3306`, and launching `C:\xampp\xampp-control.exe`.)*

### Phase 3 — Journal Entries, Reversal, General Ledger & Trial Balance (Lines `1547–1642`)
```powershell
php artisan make:migration create_journal_entries_table
php artisan make:migration create_journal_entry_lines_table
php artisan make:model Accounting/JournalEntry
php artisan make:model Accounting/JournalEntryLine
php artisan make:request Accounting/StoreJournalEntryRequest
php artisan make:class Services/Accounting/JournalEntryService
php artisan make:controller Accounting/JournalEntryController
php artisan migrate
php artisan make:migration add_reversal_reference_to_journal_entries_table
php artisan migrate
php artisan make:controller Accounting/GeneralLedgerController
php artisan make:controller Accounting/TrialBalanceController
php artisan make:migration add_reference_number_to_journal_entries_table --table=journal_entries
php artisan migrate
npm run build
```

### Phase 4 — Payment Voucher (PV) & Corrective Migrations (Lines `1643–1767`, `1829–1860`)
```powershell
php artisan make:migration create_payment_vouchers_table
php artisan make:migration create_payment_voucher_lines_table
php artisan migrate
php artisan make:model Accounting/PaymentVoucher
php artisan make:model Accounting/PaymentVoucherLine
php artisan make:request Accounting/StorePaymentVoucherRequest
New-Item -ItemType File -Force app/Services/Accounting/PaymentVoucherService.php
php -m | findstr /I BCMath
php -l app/Services/Accounting/PaymentVoucherService.php
php artisan make:controller Accounting/PaymentVoucherController
php artisan route:list --name=payment-vouchers
php artisan make:migration add_missing_columns_to_payment_vouchers_table
php artisan make:migration complete_payment_vouchers_table
php artisan make:migration add_payment_voucher_fields
php artisan migrate
npm run build
```

### Phase 5 — Cash Payment Voucher (CPV) & CSV Account Import (Lines `1769–1824`, `1875–1894`)
```powershell
php artisan make:migration create_cash_payment_vouchers_table
php artisan make:migration create_cash_payment_voucher_lines_table
php artisan migrate
php artisan make:model Accounting/CashPaymentVoucher
php artisan make:model Accounting/CashPaymentVoucherLine
php artisan make:request Accounting/StoreCashPaymentVoucherRequest
New-Item -ItemType File -Force app/Services/Accounting/CashPaymentVoucherService.php
php artisan make:controller Accounting/CashPaymentVoucherController
php artisan route:list --name=cash-payment-vouchers
php artisan make:request Accounting/ImportAccountsRequest
New-Item app/Services/Accounting/AccountImportService.php
php artisan make:controller Accounting/AccountImportController
php artisan route:list --name=accounts.import-template
php artisan route:list --name=accounts.import
npm run build
```

### Phase 6 — Journal Voucher, Cash Receipt Voucher, Cash Sales Invoice & Petty Cash Payment Voucher (Lines `1895–2117`)
```powershell
php artisan make:migration create_journal_vouchers_table
php artisan make:migration create_journal_voucher_lines_table
php artisan migrate
php artisan make:model Accounting/JournalVoucher
php artisan make:model Accounting/JournalVoucherLine
php artisan make:request Accounting/StoreJournalVoucherRequest
php artisan make:class Services/Accounting/JournalVoucherService
php artisan make:controller Accounting/JournalVoucherController
php artisan route:list --name=journal-vouchers

php artisan make:migration create_cash_receipt_vouchers_table
php artisan make:migration create_cash_receipt_voucher_lines_table
php artisan migrate
php artisan make:model Accounting/CashReceiptVoucher
php artisan make:model Accounting/CashReceiptVoucherLine
php artisan make:request Accounting/StoreCashReceiptVoucherRequest
New-Item app/Services/Accounting/CashReceiptVoucherService.php -ItemType File
php artisan make:controller Accounting/CashReceiptVoucherController
php artisan route:list --name=cash-receipt-vouchers

php artisan make:migration create_cash_sales_invoices_table
php artisan make:migration create_cash_sales_invoice_lines_table
php artisan migrate
php artisan make:model Accounting/CashSalesInvoice
php artisan make:model Accounting/CashSalesInvoiceLine
php artisan make:request Accounting/StoreCashSalesInvoiceRequest
php artisan make:controller Accounting/CashSalesInvoiceController
php artisan route:list --name=cash-sales-invoices

php artisan make:migration create_petty_cash_payment_vouchers_table
php artisan make:migration create_petty_cash_payment_voucher_lines_table
php artisan migrate
php artisan migrate:status
php artisan make:model Accounting/PettyCashPaymentVoucher
php artisan make:model Accounting/PettyCashPaymentVoucherLine
php artisan make:request Accounting/StorePettyCashPaymentVoucherRequest
php artisan make:controller Accounting/PettyCashPaymentVoucherController
php artisan route:list --name=petty-cash-payment-vouchers
npm run build
```

---

## B. Commands Inferred from Project Files (Not Observed Directly in History)

- `laravel new` / `composer create-project laravel/vue-starter-kit` (inferred from `composer.json` `"name": "laravel/vue-starter-kit"` and starter Auth/Settings scaffolding).
- `php artisan key:generate` (inferred from `.env` presence and `APP_KEY`).
- `npm install` (inferred from `package-lock.json` and `node_modules/`).
- `composer install` (inferred from `composer.lock` and `vendor/`).
- `php artisan boost:install` or MCP/Boost setup (inferred from `laravel/boost` in `composer.json` and `storage/logs/browser.log`).
- Automated verification commands executed during UI redesign & audit (`npm run types:check`, `npm run check:fix`, `npm run build`, `php artisan test`, `php vendor/bin/phpstan analyse`, `php vendor/bin/pint --test`).

---

## C. Recommended Commands for New-PC Setup & Daily Operation (Windows PowerShell)

```powershell
# 1. Install dependencies after cloning
composer install
npm ci

# 2. Configure environment & database (see 03-new-pc-installation.md)
Copy-Item .env.example .env
php artisan key:generate

# 3. Build frontend & clear Laravel caches
php artisan optimize:clear
npm run build

# 4. Verify runtime & test suite
php artisan migrate:status
php artisan route:list
npm run types:check
php artisan test

# 5. Start local development servers (two PowerShell windows)
php artisan serve --host=127.0.0.1 --port=8000
npm run dev
```
