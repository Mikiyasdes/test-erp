# 03 — New Windows PC Installation Guide

This guide reproduces **MiniBiz ERP** on a fresh Windows PC using **Windows PowerShell**.

> [!CAUTION]
> **Never** run `php artisan migrate:fresh` or `php artisan db:wipe` when restoring an existing database backup — both commands drop all tables and destroy existing accounting records.

---

## Step 1 — Install Required Software on the New Windows PC

Verify or install each tool via `winget` (or official installers such as XAMPP for PHP + MariaDB/MySQL):

1. **Git for Windows**
   ```powershell
   winget install --id Git.Git -e --source winget
   ```
2. **Node.js (includes npm)** — recommended Node `24.x` (original uses `v24.21.0`, `npm 11.19.0`)
   ```powershell
   winget install --id OpenJS.NodeJS.LTS -e --source winget
   ```
3. **PHP 8.5 (or 8.3+) & MySQL / MariaDB**
   - If using **XAMPP** (matches original `C:\xampp\php` & `C:\xampp\mysql\bin`):
     Install XAMPP with PHP 8.3+/8.5 and MySQL/MariaDB, then add `C:\xampp\php` and `C:\xampp\mysql\bin` to your Windows System `PATH`.
   - Or install standalone PHP + MySQL Server 8.x / MariaDB 10.11+.
4. **Composer** (original uses `2.11.2`):
   Download and run the official Windows `Composer-Setup.exe` from `https://getcomposer.org/download/`, pointing it to `php.exe`.

Verify installations in a new PowerShell window:

```powershell
git --version
php -v
composer --version
node -v
npm -v
mysql --version
```

---

## Step 2 — Verify Required PHP Extensions

Check loaded PHP modules:

```powershell
php -m
```

Confirm all of the following are listed:
- `bcmath` (required by voucher posting services)
- `pdo_mysql` and `mysqli` (required for `minibiz_erp`)
- `pdo_sqlite` (required for `php artisan test`)
- `mbstring`, `openssl`, `fileinfo`, `json`, `tokenizer`, `xml`, `zip`, `curl`

If any extension is missing, locate `php.ini`:

```powershell
php --ini
```

Open the loaded `php.ini`, uncomment `extension=bcmath`, `extension=pdo_mysql`, `extension=pdo_sqlite`, `extension=fileinfo`, `extension=mbstring`, `extension=openssl`, `extension=zip`, `extension=curl`, save, and re-run `php -m`.

---

## Step 3 — Clone the Repository (or Copy Source Folder)

> [!NOTE]
> Currently, `C:\dev\mini-biz-erp` does **not** have a `.git` repository initialized. Follow [10-git-and-transfer.md](./10-git-and-transfer.md) on the original PC first to initialize and push to GitHub, then clone on the new PC:

```powershell
New-Item -ItemType Directory -Force -Path "C:\dev"
Set-Location "C:\dev"
git clone https://github.com/<YOUR_USERNAME>/<YOUR_REPO>.git mini-biz-erp
Set-Location "C:\dev\mini-biz-erp"
```

*(If transferring via USB/archive instead of Git, exclude `vendor/`, `node_modules/`, and `public/build/`, and reinstall them cleanly in Steps 4–5.)*

---

## Step 4 — Install Composer (PHP) Dependencies

Installs exact locked PHP packages from `composer.lock`:

```powershell
composer install
```

---

## Step 5 — Install npm (Frontend) Dependencies

Installs exact locked Node packages from `package-lock.json`:

```powershell
npm ci
```

*(Use `npm install` only if `npm ci` reports platform-specific optional dependency issues on Windows.)*

---

## Step 6 — Configure `.env`

Create `.env` from `.env.example` (or copy `.env` securely from the original PC via encrypted channel — never via public Git):

```powershell
Copy-Item .env.example .env
```

Edit `.env` and set the application and MySQL values:

```ini
APP_NAME="MiniBiz ERP"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=minibiz_erp
DB_USERNAME=root
DB_PASSWORD=your_local_mysql_password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Generate a new `APP_KEY` **only if starting fresh** (if restoring encrypted user data like `two_factor_secret` or existing sessions from the original PC, keep the original `APP_KEY`):

```powershell
php artisan key:generate
```

---

## Step 7 — Start MySQL and Create Database `minibiz_erp`

Ensure MySQL/MariaDB is running (via XAMPP Control Panel or Windows Services), then create the empty database with `utf8mb4` collation:

```powershell
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS minibiz_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

---

## Step 8 — Restore Database Backup from Original PC (Recommended)

See [11-database-backup-restore.md](./11-database-backup-restore.md) for creating `minibiz_erp_backup.sql` on the original PC. Restore it on the new PC in PowerShell:

```powershell
Get-Content "C:\path\to\minibiz_erp_backup.sql" -Raw | mysql -u root -p minibiz_erp
```

*(PowerShell note: Windows PowerShell 5.1 does not support `<` input redirection like bash; piping via `Get-Content ... -Raw | mysql ...` or running `cmd /c "mysql -u root -p minibiz_erp < backup.sql"` works reliably.)*

### Alternative: Fresh Empty Installation (No Existing Data)
Only if you intentionally want an empty database with **no** existing accounts/vouchers:

```powershell
php artisan migrate
```

*(Note the known drift in `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table` documented in [05-database-dictionary.md](./05-database-dictionary.md) — on a fresh DB, all 24 migrations will run cleanly.)*

---

## Step 9 — Verify Migration Status

Inspect which migrations are marked as `Ran` vs `Pending`:

```powershell
php artisan migrate:status
```

> [!WARNING]
> If restoring the existing `minibiz_erp` dump from the original PC, `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table` will show **Pending** even though table `petty_cash_payment_voucher_lines` already exists in the dump. Do **not** blindly run `php artisan migrate` on that restored dump (it will fail with `Base table or view already exists: 1050`) — see [11-database-backup-restore.md](./11-database-backup-restore.md) for safe handling.

---

## Step 10 — Clear Caches & Build Frontend Assets

Clear cached Laravel config/routes/views and compile production Vite + Wayfinder assets:

```powershell
php artisan optimize:clear
npm run build
```

*(Optional: verify TypeScript types and SQLite test suite pass:)*

```powershell
npm run types:check
php artisan test
```

---

## Step 11 — Start Laravel & Vite Servers

Open **Terminal 1** (Laravel backend):

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Open **Terminal 2** (Vite HMR dev server — optional if using `npm run build`, required for live CSS/Vue hot reload during development):

```powershell
npm run dev
```

*(Alternatively, run Laravel's combined dev command if configured: `composer run dev`.)*

---

## Step 12 — Open in Browser

Navigate to:

- `http://127.0.0.1:8000` (Landing / Welcome page)
- `http://127.0.0.1:8000/login` (Log in with restored user credentials, or register a new user at `/register`)
- `http://127.0.0.1:8000/accounts` (Chart of Accounts)

---

## Step 13 — Troubleshooting (Windows)

| Symptom | Cause | Fix |
| :--- | :--- | :--- |
| `SQLSTATE[HY000] [2002]` | MySQL/MariaDB service is not running on port `3306` | Start MySQL in XAMPP Control Panel or `Start-Service MySQL80`, verify `Test-NetConnection 127.0.0.1 -Port 3306` |
| `Call to undefined function bcadd()` | `bcmath` PHP extension disabled | Enable `extension=bcmath` in `php.ini` and restart terminal/`php artisan serve` |
| `could not find driver` in `php artisan test` | `pdo_sqlite` disabled | Enable `extension=pdo_sqlite` in `php.ini` |
| `Vite manifest not found` | `npm run build` not run and `npm run dev` not running | Run `npm run build` or start `npm run dev` |
| `419 Page Expired` or session errors | `sessions` table missing or `.env` `SESSION_DRIVER=database` without DB | Verify DB connection and `sessions` table exist; run `php artisan optimize:clear` |
| Two-factor decryption error after restore | Different `APP_KEY` on new PC | Copy the original `APP_KEY` into `.env` (or disable 2FA for affected users before migration) |
| `storage/` symlink missing (if uploads added later) | `public/storage` not linked | Run `php artisan storage:link` |
