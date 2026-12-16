# 04 — Project Structure & Directory Architecture

## 1. Root-Level Files & Folders

| Path | Purpose | Included in Git? |
| :--- | :--- | :--- |
| `app/` | Laravel application source (Actions, Concerns, Controllers, Requests, Middleware, Models, Providers, Services) | Yes |
| `bootstrap/` | Framework bootstrap (`app.php`, `providers.php`) and `bootstrap/cache/` (`packages.php`, `services.php`) | Yes (`cache/*.php` should stay untracked/regenerated) |
| `config/` | Laravel & Fortify/Inertia configuration (`app.php`, `auth.php`, `cache.php`, `database.php`, `filesystems.php`, `fortify.php`, `inertia.php`, `logging.php`, `mail.php`, `queue.php`, `services.php`, `session.php`) | Yes |
| `database/` | Migrations (`24` files), `DatabaseSeeder.php`, `UserFactory.php`, and starter `database.sqlite` | Yes (`database.sqlite` is NOT in `.gitignore` — check before commit) |
| `docs/` | Project documentation (`drongoerp-ui-specification.md` and `handover/*`) | Yes |
| `node_modules/` | Installed npm packages | No (`.gitignore`) |
| `public/` | Web entry point (`index.php`), favicons, compiled `public/build/` assets | `public/build/` is ignored |
| `resources/` | Blade root template (`views/app.blade.php`), Tailwind CSS (`css/app.css`), Vue 3/TS frontend (`js/`) | Yes (`actions/`, `routes/`, `wayfinder/` ignored) |
| `routes/` | Route definitions (`web.php`, `settings.php`, `console.php`) | Yes |
| `storage/` | Logs (`laravel.log`, `browser.log`), compiled views, Inertia DevTools captures, sessions/cache | Logs/artifacts ignored |
| `tests/` | PHPUnit / Pest test suites (`Feature/`, `Unit/`, `TestCase.php`, `Pest.php`) | Yes |
| `vendor/` | Installed Composer PHP packages | No (`.gitignore`) |
| `.env` / `.env.example` | Environment configuration (`.env` contains secrets; `.env.example` is template) | `.env` is ignored |
| `.gitignore` | Ignore rules (also ignores AI agent directories like `.claude`, `.cursor`, `AGENTS.md`, `CLAUDE.md`, `boost.json`) | Yes |
| `artisan` | Laravel CLI entry point | Yes |
| `composer.json` / `composer.lock` | PHP dependencies and locked versions | Yes |
| `package.json` / `package-lock.json` | Node dependencies and locked versions | Yes |
| `vite.config.ts` | Vite+ configuration (Laravel, Inertia, Tailwind, Vue, Wayfinder, lint/fmt rules) | Yes |
| `tsconfig.json` | Strict TypeScript config mapping `@/*` -> `./resources/js/*` | Yes |
| `phpstan.neon` | Larastan static analysis config (Level `7` on `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/`) | Yes |
| `phpunit.xml` | Test runner config (forces `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) | Yes |
| `pint.json` | Laravel Pint code style (`"preset": "laravel"`) | Yes |
| `components.json` | shadcn-vue / UI component generator config | Yes |
| `write-test.txt` | Small `7`-byte scratch file left in root (`2026-11-18`) | Recommend removing or ignoring |

---

## 2. Backend Architecture (`app/`)

| Folder | Contents & Role |
| :--- | :--- |
| `app/Actions/Fortify/` | `CreateNewUser.php`, `ResetUserPassword.php` — Fortify user creation & password reset actions |
| `app/Concerns/` | `PasswordValidationRules.php`, `ProfileValidationRules.php` — shared validation traits |
| `app/Http/Controllers/` | Base `Controller.php` |
| `app/Http/Controllers/Accounting/` | `11` controllers covering COA, COA CSV import, JE, GL, TB, PV, CPV, JV, CRV, CSI, PCPV |
| `app/Http/Controllers/Settings/` | `ProfileController.php`, `SecurityController.php` |
| `app/Http/Middleware/` | `HandleAppearance.php` (defaults theme to `'light'`), `HandleInertiaRequests.php` (shares `name`, `auth.user`, `sidebarOpen`) |
| `app/Http/Requests/Accounting/` | `9` Form Requests validating Account creation, CSV import, JE, and all 6 voucher/invoice types |
| `app/Http/Requests/Settings/` | `PasswordUpdateRequest`, `ProfileDeleteRequest`, `ProfileUpdateRequest`, `TwoFactorAuthenticationRequest` |
| `app/Models/` | `User.php` (`MustVerifyEmail`, `TwoFactorAuthenticatable`) |
| `app/Models/Accounting/` | `15` Eloquent models (`Account`, `JournalEntry`, `JournalEntryLine`, and 6 header + 6 line voucher/invoice models) |
| `app/Providers/` | `AppServiceProvider.php` (`CarbonImmutable`, prod destructive DB guard, prod password rules) & `FortifyServiceProvider.php` |
| `app/Services/Accounting/` | `9` domain service classes encapsulating transactions, validation, numbering, and `JournalEntryService` posting |

*(Note: An empty directory named `app/Services/AccountService.php/` exists inside `app/Services/` — artifact of an earlier PowerShell `New-Item -ItemType Directory` typo seen in command history line 1443.)*

---

## 3. Frontend Architecture (`resources/`)

| Folder | Contents & Role |
| :--- | :--- |
| `resources/views/` | `app.blade.php` — HTML shell, loads `Lato` font, Vite bundle, dark/light script, `<x-inertia::app />` |
| `resources/css/` | `app.css` — Tailwind CSS v4 `@import 'tailwindcss'`, `@theme inline`, DrongoERP color/radius tokens |
| `resources/js/app.ts` | Inertia bootstrap (`createInertiaApp`), automatic layout assignment (`AppLayout`, `AuthLayout`, `SettingsLayout`), `v-focus`, flash toast listener |
| `resources/js/layouts/` | `AppLayout.vue`, `AuthLayout.vue`, `app/AppSidebarLayout.vue`, `app/AppHeaderLayout.vue`, `auth/*`, `settings/Layout.vue` |
| `resources/js/components/` | Shell & auth helpers (`AppSidebar.vue`, `AppSidebarHeader.vue`, `AppLogo.vue`, `UserMenuContent.vue`, etc.) |
| `resources/js/components/Accounting/` | `7` reusable Accounting components (`AccountTree.vue`, `DrongoPageHeader.vue`, `DrongoKpiStrip.vue`, `DrongoTableCard.vue`, `DrongoModal.vue`, `DrongoFilterDrawer.vue`, `DrongoStatusBadge.vue`) |
| `resources/js/components/ui/` | Reka UI / shadcn-style primitives (`alert`, `avatar`, `badge`, `breadcrumb`, `button`, `card`, `checkbox`, `dialog`, `dropdown-menu`, `input`, `input-otp`, `label`, `navigation-menu`, `separator`, `sheet`, `sidebar`, `skeleton`, `sonner`, `spinner`, `tooltip`) |
| `resources/js/pages/` | `Welcome.vue`, `Dashboard.vue`, `auth/*` (`6` pages), `settings/*` (`3` pages) |
| `resources/js/pages/Accounting/` | `24` Vue pages across `10` subdirectories (`Accounts`, `JournalEntries`, `GeneralLedger`, `TrialBalance`, `PaymentVouchers`, `CashPaymentVouchers`, `JournalVouchers`, `CashReceiptVouchers`, `CashSalesInvoices`, `PettyCashPaymentVouchers`) |
| `resources/js/composables/` | `useAppearance.ts`, `useCurrentUrl.ts`, `useInitials.ts`, `useTwoFactorAuth.ts` |
| `resources/js/lib/` | `accountingFormat.ts` (currency & date formatters), `flashToast.ts`, `utils.ts` |
| `resources/js/types/` | `auth.ts`, `global.d.ts`, `index.ts`, `navigation.ts`, `ui.ts`, `vue-shims.d.ts` |
| `resources/js/actions/`, `routes/`, `wayfinder/` | Auto-generated by `@laravel/vite-plugin-wayfinder` during `vp build` / `vp dev` (git-ignored) |

---

## 4. Database & Test Directories

- `database/migrations/` — `24` migrations (`4` framework/auth, `20` accounting).
- `database/seeders/DatabaseSeeder.php` — Seeds a single test user (`test@example.com`); no accounting seeders exist.
- `database/factories/UserFactory.php` — Factory for `User` only.
- `tests/` — `13` feature tests (`Auth/*`, `Settings/*`, `DashboardTest.php`, `ExampleTest.php`, `Accounting/AccountingModuleTest.php`) and `1` unit test (`Unit/ExampleTest.php`).
