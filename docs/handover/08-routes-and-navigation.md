# 08 — Routes & Frontend Navigation

## 1. Complete Application Route Reference

Verified directly from `php artisan route:list --json` and `routes/web.php` / `routes/settings.php`.

### 1.1 Accounting Routes (Middleware: `web`, `auth`, `verified`)

| Method | URI | Route Name | Controller & Action | Vue Page Component |
| :--- | :--- | :--- | :--- | :--- |
| `GET\|HEAD` | `/accounts` | `accounts.index` | `AccountController@index` | `Accounting/Accounts/Index` |
| `POST` | `/accounts` | `accounts.store` | `AccountController@store` | Redirects to `accounts.index` |
| `GET\|HEAD` | `/accounts/import-template` | `accounts.import-template` | `AccountImportController@template` | CSV file download |
| `POST` | `/accounts/import` | `accounts.import` | `AccountImportController@import` | Redirects to `accounts.index` |
| `GET\|HEAD` | `/journal-entries` | `journal-entries.index` | `JournalEntryController@index` | `Accounting/JournalEntries/Index` |
| `GET\|HEAD` | `/journal-entries/create` | `journal-entries.create` | `JournalEntryController@create` | `Accounting/JournalEntries/Create` |
| `POST` | `/journal-entries` | `journal-entries.store` | `JournalEntryController@store` | Redirects to `journal-entries.index` |
| `GET\|HEAD` | `/journal-entries/{journalEntry}` | `journal-entries.show` | `JournalEntryController@show` | `Accounting/JournalEntries/Show` |
| `POST` | `/journal-entries/{journalEntry}/post` | `journal-entries.post` | `JournalEntryController@post` | Redirects to `journal-entries.show` |
| `POST` | `/journal-entries/{journalEntry}/reverse` | `journal-entries.reverse` | `JournalEntryController@reverse` | Redirects to reversal `show` |
| `GET\|HEAD` | `/general-ledger` | `general-ledger.index` | `GeneralLedgerController@index` | `Accounting/GeneralLedger/Index` |
| `GET\|HEAD` | `/trial-balance` | `trial-balance.index` | `TrialBalanceController@index` | `Accounting/TrialBalance/Index` |
| `GET\|HEAD` | `/payment-vouchers` | `payment-vouchers.index` | `PaymentVoucherController@index` | `Accounting/PaymentVouchers/Index` |
| `GET\|HEAD` | `/payment-vouchers/create` | `payment-vouchers.create` | `PaymentVoucherController@create` | `Accounting/PaymentVouchers/Create` |
| `POST` | `/payment-vouchers` | `payment-vouchers.store` | `PaymentVoucherController@store` | Redirects to `payment-vouchers.show` |
| `GET\|HEAD` | `/payment-vouchers/{paymentVoucher}` | `payment-vouchers.show` | `PaymentVoucherController@show` | `Accounting/PaymentVouchers/Show` |
| `POST` | `/payment-vouchers/{paymentVoucher}/post` | `payment-vouchers.post` | `PaymentVoucherController@post` | Redirects to `payment-vouchers.show` |
| `GET\|HEAD` | `/cash-payment-vouchers` | `cash-payment-vouchers.index` | `CashPaymentVoucherController@index` | `Accounting/CashPaymentVouchers/Index` |
| `GET\|HEAD` | `/cash-payment-vouchers/create` | `cash-payment-vouchers.create` | `CashPaymentVoucherController@create` | `Accounting/CashPaymentVouchers/Create` |
| `POST` | `/cash-payment-vouchers` | `cash-payment-vouchers.store` | `CashPaymentVoucherController@store` | Redirects to `cash-payment-vouchers.show` |
| `GET\|HEAD` | `/cash-payment-vouchers/{cashPaymentVoucher}` | `cash-payment-vouchers.show` | `CashPaymentVoucherController@show` | `Accounting/CashPaymentVouchers/Show` |
| `POST` | `/cash-payment-vouchers/{cashPaymentVoucher}/post` | `cash-payment-vouchers.post` | `CashPaymentVoucherController@post` | Redirects to `cash-payment-vouchers.show` |
| `GET\|HEAD` | `/journal-vouchers` | `journal-vouchers.index` | `JournalVoucherController@index` | `Accounting/JournalVouchers/Index` |
| `GET\|HEAD` | `/journal-vouchers/create` | `journal-vouchers.create` | `JournalVoucherController@create` | `Accounting/JournalVouchers/Create` |
| `POST` | `/journal-vouchers` | `journal-vouchers.store` | `JournalVoucherController@store` | Redirects to `journal-vouchers.show` |
| `GET\|HEAD` | `/journal-vouchers/{journalVoucher}` | `journal-vouchers.show` | `JournalVoucherController@show` | `Accounting/JournalVouchers/Show` |
| `POST` | `/journal-vouchers/{journalVoucher}/post` | `journal-vouchers.post` | `JournalVoucherController@post` | Redirects to `journal-vouchers.show` |
| `GET\|HEAD` | `/cash-receipt-vouchers` | `cash-receipt-vouchers.index` | `CashReceiptVoucherController@index` | `Accounting/CashReceiptVouchers/Index` |
| `GET\|HEAD` | `/cash-receipt-vouchers/create` | `cash-receipt-vouchers.create` | `CashReceiptVoucherController@create` | `Accounting/CashReceiptVouchers/Create` |
| `POST` | `/cash-receipt-vouchers` | `cash-receipt-vouchers.store` | `CashReceiptVoucherController@store` | Redirects to `cash-receipt-vouchers.show` |
| `GET\|HEAD` | `/cash-receipt-vouchers/{cashReceiptVoucher}` | `cash-receipt-vouchers.show` | `CashReceiptVoucherController@show` | `Accounting/CashReceiptVouchers/Show` |
| `POST` | `/cash-receipt-vouchers/{cashReceiptVoucher}/post` | `cash-receipt-vouchers.post` | `CashReceiptVoucherController@post` | Redirects to `cash-receipt-vouchers.show` |
| `GET\|HEAD` | `/cash-sales-invoices` | `cash-sales-invoices.index` | `CashSalesInvoiceController@index` | `Accounting/CashSalesInvoices/Index` |
| `GET\|HEAD` | `/cash-sales-invoices/create` | `cash-sales-invoices.create` | `CashSalesInvoiceController@create` | `Accounting/CashSalesInvoices/Create` |
| `POST` | `/cash-sales-invoices` | `cash-sales-invoices.store` | `CashSalesInvoiceController@store` | Redirects to `cash-sales-invoices.show` |
| `GET\|HEAD` | `/cash-sales-invoices/{cashSalesInvoice}` | `cash-sales-invoices.show` | `CashSalesInvoiceController@show` | `Accounting/CashSalesInvoices/Show` |
| `POST` | `/cash-sales-invoices/{cashSalesInvoice}/post` | `cash-sales-invoices.post` | `CashSalesInvoiceController@post` | Redirects to `cash-sales-invoices.show` |
| `GET\|HEAD` | `/petty-cash-payment-vouchers` | `petty-cash-payment-vouchers.index` | `PettyCashPaymentVoucherController@index` | `Accounting/PettyCashPaymentVouchers/Index` |
| `GET\|HEAD` | `/petty-cash-payment-vouchers/create` | `petty-cash-payment-vouchers.create` | `PettyCashPaymentVoucherController@create` | `Accounting/PettyCashPaymentVouchers/Create` |
| `POST` | `/petty-cash-payment-vouchers` | `petty-cash-payment-vouchers.store` | `PettyCashPaymentVoucherController@store` | Redirects to `petty-cash-payment-vouchers.show` |
| `GET\|HEAD` | `/petty-cash-payment-vouchers/{pettyCashPaymentVoucher}` | `petty-cash-payment-vouchers.show` | `PettyCashPaymentVoucherController@show` | `Accounting/PettyCashPaymentVouchers/Show` |
| `POST` | `/petty-cash-payment-vouchers/{pettyCashPaymentVoucher}/post` | `petty-cash-payment-vouchers.post` | `PettyCashPaymentVoucherController@post` | Redirects to `petty-cash-payment-vouchers.show` |

### 1.2 Core, Settings & Auth Routes

- **Public / Workspace:** `GET /` (`home` -> `Welcome`), `GET /dashboard` (`dashboard`, `['web','auth','verified']`), `GET /up` (health check).
- **Settings (`routes/settings.php`):**
  - `ANY /settings` -> redirects to `/settings/profile` (`auth`)
  - `GET /settings/profile` (`profile.edit`), `PATCH /settings/profile` (`profile.update`) (`auth`)
  - `DELETE /settings/profile` (`profile.destroy`) (`auth`, `verified`)
  - `GET /settings/security` (`security.edit`, `password.confirm`), `PUT /settings/password` (`user-password.update`) (`auth`, `verified`)
  - `GET /settings/appearance` (`appearance.edit`) (`auth`, `verified`)
- **Laravel Fortify Auth Routes:** `login`, `login.store`, `logout`, `register`, `register.store`, `password.request`, `password.email`, `password.reset`, `password.update`, `verification.notice`, `verification.verify`, `verification.send`, `two-factor.*`, `password.confirm*`.
- **Dev / Package Routes:** `_boost/browser-logs`, `_inertia/devtools/entries*`, `storage/{path}`.

---

## 2. Frontend Navigation (`AppSidebar.vue` & `AppSidebarHeader.vue`)

### Desktop Navigation (`>= md`)
`resources/js/components/AppSidebar.vue` implements a two-tier DrongoERP navigation shell:
1. **Primary Rail (`120px` fixed left):**
   - `Dashboard` (`/dashboard`)
   - `Accounting` (button; hovering or clicking opens the `220px` flyout panel; highlighted in `#f08109` with left `3.5px` orange indicator when `currentUrl` starts with any `accountingSubItems` `matchPrefix`)
   - `Settings` (`/settings/profile`)
2. **Accounting Secondary Flyout (`220px` at `left: 120px`):**
   Ordered list of `accountingSubItems` defined in `AppSidebar.vue`:
   1. `Chart of Accounts` (`/accounts`)
   2. `Journal Voucher` (`/journal-vouchers`)
   3. `Journal Entries` (`/journal-entries`)
   4. `Payment Voucher` (`/payment-vouchers`)
   5. `Cash Payment Voucher` (`/cash-payment-vouchers`)
   6. `Cash Receipt Voucher` (`/cash-receipt-vouchers`)
   7. `Cash Sales Invoice` (`/cash-sales-invoices`)
   8. `Petty Cash Payment Voucher` (`/petty-cash-payment-vouchers`)
   9. `General Ledger` (`/general-ledger`)
   10. `Trial Balance` (`/trial-balance`)

### Mobile Navigation (`< md`)
- Clicking the top-left hamburger icon in `AppSidebarHeader.vue` opens a `260px` off-canvas drawer with `Dashboard`, an expandable `Accounting` accordion (default open, listing all 10 accounting links), and `Settings`. Navigation automatically closes the drawer via `router.on('navigate', ...)` in `AppSidebarLayout.vue`.

### Top Header Quick Access (`AppSidebarHeader.vue`)
- **Quick-Add `+` Menu:** Links to `New Journal Entry`, `Chart of Accounts`, and `Trial Balance`.
- **Global Search (`⌘ + K` / `Ctrl + K`):** Searches `Dashboard`, `Chart of Accounts`, `Journal Entries`, `New Journal Entry`, `General Ledger`, `Trial Balance`, and `Profile Settings` *(note: the 6 voucher modules are not yet registered in `searchableLinks` inside `AppSidebarHeader.vue`)*.
- **Header CTA Button:** `+ Journal Entry` -> `/journal-entries/create`.
