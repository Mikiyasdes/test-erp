# 13 — Known Issues, Technical Debt & Roadmap

All issues below were directly observed in source code, live MySQL schema inspection, or static analysis outputs.

---

## 1. Critical Operational & Database Issues

1. **Pending Migration vs. Existing Table (`petty_cash_payment_voucher_lines`):**
   - `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table` is `Pending` in `migrations`, yet `petty_cash_payment_voucher_lines` already exists in `minibiz_erp` (`1` row) **without** its unique composite index (`pcpv_lines_voucher_line_unique`), `account_id` index, or foreign key constraints.
2. **Duplicate `<AppLayout>` Wrapper in 9 Vue Pages:**
   - `resources/js/app.ts` automatically wraps every page (except `Welcome`, `auth/*`, `settings/*`) in `AppLayout`. However, all 3 pages each of `CashReceiptVouchers`, `CashSalesInvoices`, and `PettyCashPaymentVouchers` also wrap their templates in `<AppLayout>`, producing a nested double header/sidebar.
3. **No `.git` Repository Initialized:**
   - `C:\dev\mini-biz-erp` has no `.git` folder; `database/database.sqlite` and `write-test.txt` sit in the workspace and are not ignored in `.gitignore`.

---

## 2. Accounting Engine & Precision Weaknesses

4. **Non-Sequential `uniqid()` Document Numbering:**
   - All 7 services (`JournalEntryService`, `PaymentVoucherService`, `CashPaymentVoucherService`, `JournalVoucherService`, `CashReceiptVoucherService`, `CashSalesInvoiceService`, `PettyCashPaymentVoucherService`) use `strtoupper(uniqid())` for `entry_number`, `voucher_number`, and `invoice_number`. This produces non-sequential, non-auditable gaps and risks collisions under concurrent requests.
5. **Inconsistent Money Arithmetic (`float` vs. `bcmath`):**
   - `JournalEntryService` (`create`, `post`), `JournalVoucherService::post()`, `GeneralLedgerController`, and `TrialBalanceController` use `(float)` + `round(..., 2)` instead of `bcadd`/`bcsub`/`bccomp`, risking IEEE-754 rounding drift on large sums.
   - `PV`, `CPV`, `CRV`, `CSI`, and `PCPV` services depend on PHP's `bcmath` extension (`bcadd`, `bccomp`).
6. **Inactive Accounts Excluded from Trial Balance & General Ledger:**
   - `TrialBalanceController` and `GeneralLedgerController` filter `Account::where('is_active', true)`. Deactivating an account that already has historical posted entries removes its balance from Trial Balance (potentially making the Trial Balance appear unbalanced) and hides its ledger history.
7. **Non-Deterministic Same-Day General Ledger Ordering:**
   - `GeneralLedgerController` sorts lines solely by `$line->journalEntry->entry_date` in PHP without a secondary key (`journal_entry_id`, `line_number`, or `id`), causing arbitrary running-balance order for multiple entries on the same date.
8. **Journal Entry & Voucher Immutability Gaps:**
   - `JournalEntry` and `JournalEntryLine` protect posted records via Eloquent `booted()` hooks, which are bypassed by bulk `DB::table()` / query-builder updates.
   - None of the 6 voucher models (`PV`, `CPV`, `JV`, `CRV`, `CSI`, `PCPV`) or their line models have `booted()` immutability guards.
   - Reversing a voucher-generated `JournalEntry` does **not** update the parent voucher's status from `posted` to `reversed`, and vouchers themselves have no reversal workflow.
9. **Missing Fiscal Period Locking:**
   - No fiscal year or accounting period table exists; users can post or backdate entries to any date indefinitely.

---

## 3. Security, Authorization & Auditability Gaps

10. **No Role-Based Access Control (RBAC) or Maker-Checker Separation:**
    - Every `FormRequest::authorize()` returns `true`; routes use only `['auth', 'verified']`. Any verified user can create, post, and reverse entries—including self-posting their own drafts.
11. **No Comprehensive Audit Log:**
    - Only `created_by`, `posted_by`, and `posted_at` columns exist; there is no immutable audit log of reversals, failed imports, or user actions.

---

## 4. Missing ERP Functionality & Code Quality Debt

12. **Missing Tax (VAT / Withholding), Inventory / COGS, and Petty Cash Replenishment:**
    - `CashSalesInvoice` records revenue only (no VAT/tax lines, no COGS or inventory reduction).
    - `PettyCashPaymentVoucher` records disbursements only (no petty cash float limit, custodian tracking, or replenishment voucher).
    - No accounts edit/delete UI, no draft voucher edit/delete UI, and no PDF/Excel export endpoints.
13. **UI Inconsistency & `window.alert()`:**
    - `PV` and `CPV` use older `bg-white` Tailwind cards; `CRV`, `CSI`, `PCPV` use `<AppLayout>` + `bg-card`; `Accounts`, `JE`, `GL`, `TB`, `JV` use the DrongoERP `Drongo*` components.
    - `Accounts/Index.vue` CSV import uses `window.alert()` instead of toast/inline banners, and `AppSidebarHeader.vue` search omits the 6 voucher modules.
14. **Automated Test & Static Analysis Gaps:**
    - **0 automated tests** for `AccountImportController`, `PV`, `CPV`, `JV`, `CRV`, `CSI`, and `PCPV`.
    - `phpstan` (Level `7`) reports `175` errors; `pint --test` fails on `47` files.
    - Empty stray directory `app/Services/AccountService.php/` and corrective empty migrations (`2026_12_07_132736`, `135601`) remain in the repo.

---

## 5. Recommended Remediation Roadmap

1. **Immediate (Before/During Migration):** Initialize Git & push clean source; reconcile `petty_cash_payment_voucher_lines` indexes/FKs and `migrations` row; remove duplicate `<AppLayout>` tags in CRV/CSI/PCPV Vue pages.
2. **Short-Term (Stability & Accounting Integrity):** Replace `uniqid()` with transactional sequential numbering; standardize on `bcmath` across `JournalEntryService`, `JournalVoucherService`, GL, and TB; include inactive accounts with non-zero balances in Trial Balance/GL; add deterministic GL sorting (`entry_date, id`).
3. **Medium-Term (Governance & Parity):** Add Pest feature tests for all 6 voucher types and CSV import; unify voucher UIs onto `Drongo*` components; add RBAC/Policies (maker-checker) and fiscal period locking; resolve PHPStan & Pint findings.
