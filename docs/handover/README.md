# MiniBiz ERP — Technical Audit & New-PC Migration Documentation

Welcome to the official technical handover documentation for **MiniBiz ERP** (`C:\dev\mini-biz-erp`).

This documentation was produced from a direct, evidence-based audit of the codebase, Composer/npm manifests, Artisan route and migration metadata, live MySQL schema (`minibiz_erp`), and recovered PowerShell command history. No application source files, migrations, or database records were modified during this audit.

---

## Documentation Index

| Document | File | Scope |
| :--- | :--- | :--- |
| **Project Overview** | [01-project-overview.md](./01-project-overview.md) | Purpose, verified technology stack, high-level architecture, and current implementation status |
| **Environment Setup** | [02-environment-setup.md](./02-environment-setup.md) | Original Windows environment, PHP/Node/Composer/MySQL versions, PHP extensions, and config overview |
| **New PC Installation** | [03-new-pc-installation.md](./03-new-pc-installation.md) | Step-by-step Windows PowerShell setup guide to clone, restore data, build assets, and run locally |
| **Project Structure** | [04-project-structure.md](./04-project-structure.md) | Root, backend, database, frontend, configuration, and test directory architecture |
| **Database Dictionary** | [05-database-dictionary.md](./05-database-dictionary.md) | Complete table-by-table schema, FKs, indexes, migration history, and live DB drift findings |
| **Accounting Architecture** | [06-accounting-architecture.md](./06-accounting-architecture.md) | Double-entry design, voucher-to-JE flow, GL/Trial Balance math, precision, and diagrams |
| **Accounting Modules** | [07-accounting-modules.md](./07-accounting-modules.md) | Deep audit of all 10 Accounting modules + CSV Account Import |
| **Routes & Navigation** | [08-routes-and-navigation.md](./08-routes-and-navigation.md) | Complete Artisan route table and `AppSidebar.vue` / `AppSidebarHeader.vue` navigation map |
| **Terminal Commands** | [09-terminal-commands.md](./09-terminal-commands.md) | Chronological commands strictly separated into Recovered, Inferred, and Recommended |
| **Git & Transfer** | [10-git-and-transfer.md](./10-git-and-transfer.md) | Current Git absence finding, `.gitignore` review, and safe GitHub initialization/transfer steps |
| **DB Backup & Restore** | [11-database-backup-restore.md](./11-database-backup-restore.md) | Safe `mysqldump` export/import procedures, `.env`/storage transfer, and secret protection |
| **Testing & Verification** | [12-testing-and-verification.md](./12-testing-and-verification.md) | Functional checklist distinguishing Implemented, Tested & Confirmed, Not Tested, and Limitations |
| **Known Issues & Roadmap** | [13-known-issues-and-roadmap.md](./13-known-issues-and-roadmap.md) | Technical debt, security/accounting gaps, UI inconsistencies, and prioritized remediation roadmap |
| **Complete File Inventory** | [14-complete-file-inventory.md](./14-complete-file-inventory.md) | File-by-file inventory with responsibilities, key methods, dependencies, and related tables/routes |
| **Consolidated Guide** | [MINIBIZ_ERP_COMPLETE_HANDOVER.md](./MINIBIZ_ERP_COMPLETE_HANDOVER.md) | Single-file compiled edition combining documents `01` through `14` |

---

## Key Audit Highlights at a Glance

- **Core Stack Verified:** Laravel `13.43.0`, PHP `8.5.12` (with `bcmath`, `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `zip`, etc.), Composer `2.11.2`, Node.js `v24.21.0`, npm `11.19.0`, Vue `3.5.13`, Inertia (`@inertiajs/vue3` `^3.0.0`, `inertiajs/inertia-laravel` `^3.0`), Tailwind CSS `4.1.1`, and MySQL/MariaDB (`minibiz_erp` at `127.0.0.1:3306` via XAMPP).
- **Accounting Coverage:** 10 accounting sub-modules (plus Chart of Accounts CSV import) backed by 15 accounting tables (`accounts`, `journal_entries`, `journal_entry_lines`, and 6 header/line voucher/invoice pairs), all routing through `JournalEntryService`.
- **Critical Findings Before Migration:**
  1. **No `.git` repository exists** in `C:\dev\mini-biz-erp` yet — initialize Git safely before pushing to GitHub.
  2. **Migration vs. Live DB Drift:** `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table` reports **Pending** in `php artisan migrate:status`, even though `petty_cash_payment_voucher_lines` already exists in MySQL with `1` row and is missing its unique index and foreign keys.
  3. **Nested `<AppLayout>` Bug:** 9 Vue pages (CRV, CSI, and PCPV) wrap themselves in `<AppLayout>` even though `resources/js/app.ts` already wraps every authenticated page in `AppLayout`.
  4. **Verification Scope:** Automated Pest/PHPUnit tests (`44` tests, `254` assertions) pass on SQLite `:memory:` for Auth, Settings, Dashboard, and the 4 core accounting modules (COA, JE, GL, TB), while **no automated tests exist** for CSV Account Import or any of the 6 voucher/invoice modules.
