# 12 — Testing & Verification Matrix

This matrix records **evidence-based** verification status as of `2026-12-09`. Features are never marked confirmed unless backed by passing tests or direct inspection.

## 1. Automated Checks Run During Audit

| Check | Command | Result | Scope & Notes |
| :--- | :--- | :--- | :--- |
| **PHPUnit / Pest Suite** | `php artisan test` (SQLite `:memory:`) | **Passed (`44` tests, `254` assertions)** | Auth, Dashboard, Settings, and core Accounting (`AccountingModuleTest`) |
| **TypeScript Check** | `npm run types:check` (`vue-tsc --noEmit`) | **Passed (`0` errors)** | All `.ts` / `.vue` files in `resources/js/` |
| **Vite+ Lint & Format** | `npm run check` (`vp check`) | **Passed (`0` warnings/errors across `79` files)** | Frontend formatting & lint |
| **Laravel Pint** | `php vendor/bin/pint --test` | **Failed (`47` files)** | Style differences in Accounting PHP files, migrations, `routes/web.php` |
| **PHPStan / Larastan** | `php vendor/bin/phpstan analyse` (Level `7`) | **Failed (`175` errors)** | Missing generic relation types, array value types, `Model` property access, stream checks |

---

## 2. Feature Verification Matrix

| Module / Capability | Status | Evidence & Notes |
| :--- | :--- | :--- |
| **Authentication (Login, Register, Verify Email, Password Reset, 2FA)** | **Tested & Confirmed** | Covered by `tests/Feature/Auth/*` (`AuthenticationTest`, `RegistrationTest`, `EmailVerificationTest`, `PasswordResetTest`, `PasswordConfirmationTest`, `TwoFactorChallengeTest`, `VerificationNotificationTest`). |
| **User Settings (Profile, Security, Appearance)** | **Tested & Confirmed** | Covered by `tests/Feature/Settings/*`. |
| **Chart of Accounts (Tree Listing & Creation)** | **Tested & Confirmed** | `AccountingModuleTest` tests `GET /accounts` and `POST /accounts` (parent group + child ledger). Live DB has `19` rows. |
| **Chart of Accounts CSV Import & Template** | **Implemented, Not Tested** | Routes/controller/service/UI exist; **0 automated tests**; UI uses `window.alert()`. |
| **Journal Entries (List, Create, Show, Post, Reverse)** | **Tested & Confirmed** | `AccountingModuleTest` verifies full draft -> post -> reversal lifecycle end-to-end. Live DB has `17` entries / `35` lines. |
| **General Ledger (Filters, Balances, Entry Links)** | **Tested & Confirmed** | `AccountingModuleTest` verifies `account_id`, `start_date`/`end_date`, `closingBalance`, and `journal_entry_id` link payload. |
| **Trial Balance (As-of-Date Filter, Totals, Balance Check)** | **Tested & Confirmed** | `AccountingModuleTest` verifies balanced totals (`500.00`) and zeroing after reversal. |
| **Payment Voucher (PV)** | **Implemented, Not Tested** | Full stack implemented; `4` rows in live DB; **0 automated tests**; uses older UI layout. |
| **Cash Payment Voucher (CPV)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; uses older UI layout. |
| **Journal Voucher (JV)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; uses `Drongo*` UI components. |
| **Cash Receipt Voucher (CRV)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; **Known limitation:** duplicate `<AppLayout>` wrapper. |
| **Cash Sales Invoice (CSI)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; **Known limitation:** duplicate `<AppLayout>` wrapper. |
| **Petty Cash Payment Voucher (PCPV)** | **Implemented, Not Tested** | Full stack implemented; `1` row in live DB; **0 automated tests**; **Known limitations:** pending line migration & duplicate `<AppLayout>` wrapper. |
| **Sidebar Navigation** | **Implemented, Partially Verified** | All 10 accounting links exist in `AppSidebar.vue`; `AppSidebarHeader.vue` `⌘+K` search omits the 6 voucher modules; desktop/mobile browser walkthrough of the light-mode build was not completed. |
| **Database Connection (`minibiz_erp`)** | **Tested & Confirmed** | Verified via `php artisan migrate:status` and read-only `mysql_schema.json` inspection (`24` tables). |

---

## 3. Manual Post-Migration Verification Checklist (For New PC)

1. Run `php artisan migrate:status` and confirm DB connectivity.
2. Run `npm run build` and `php artisan test`.
3. Log in at `/login` and verify default white/light mode renders cleanly.
4. Open `Accounting` flyout in sidebar (`120px` rail -> `220px` panel) and visit all 10 routes.
5. Check **CRV / CSI / PCPV** pages visually (confirm whether duplicate `<AppLayout>` header/sidebar appears).
6. Test creating and posting a draft voucher (e.g., PV/CPV/JV) and verify the generated `JournalEntry` appears in General Ledger and Trial Balance.
7. Test mobile viewport (`375px` width) hamburger drawer and horizontal table scrolling.
