# 11 — Backup & Restore Strategy (Database, `.env`, Storage)

Transferring **MiniBiz ERP** to a new PC requires moving **four separate layers** — Git only carries source code.

| Layer | Included in Git? | Transfer Method |
| :--- | :---: | :--- |
| **1. Application Source Code + Lockfiles** | **Yes** | GitHub private repository (`git push` / `git clone`) |
| **2. Environment File (`.env`)** | **No** | Encrypted transfer (password manager / encrypted archive) — **contains `APP_KEY` & DB password** |
| **3. MySQL Database (`minibiz_erp`)** | **No** | `mysqldump` SQL export from original PC -> `mysql` import on new PC |
| **4. Storage / Local Files (`storage/`)** | **Partial** | Copy `storage/app/private` & `storage/app/public` if user uploads exist; omit large logs |

---

## 1. Exporting the MySQL Database (Original PC)

Verified `mysqldump.exe` location on original PC: `C:\xampp\mysql\bin\mysqldump.exe` (`Ver 10.19 Distrib 10.11.16-MariaDB`).

Run in PowerShell (do **not** save the `.sql` dump inside a Git-tracked directory):

```powershell
New-Item -ItemType Directory -Force -Path "C:\backups\minibiz-erp"

& "C:\xampp\mysql\bin\mysqldump.exe" `
  --host=127.0.0.1 `
  --port=3306 `
  --user=root `
  --password `
  --single-transaction `
  --routines `
  --triggers `
  --hex-blob `
  --databases minibiz_erp `
  --result-file="C:\backups\minibiz-erp\minibiz_erp_backup.sql"
```

*(You will be prompted interactively for the MySQL password so no password appears in PowerShell command history.)*

Verify the dump file is non-empty:

```powershell
Get-Item "C:\backups\minibiz-erp\minibiz_erp_backup.sql" | Select-Object Name, Length, LastWriteTime
```

---

## 2. Transferring `.env` and `storage/` Safely

1. **`.env`:** Copy `C:\dev\mini-biz-erp\.env` via an encrypted channel (never email plaintext or commit to Git). On the new PC, update `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` to match the new MySQL instance, while keeping `APP_KEY` identical if preserving encrypted user 2FA secrets.
2. **`storage/`:** Currently `storage/app/private` and `storage/app/public` contain only `.gitignore` files (no user-uploaded files exist yet). No user upload backup is required today, though `storage/logs/` (`laravel.log`, `browser.log`) can be archived locally if historical logs are wanted.
3. **PowerShell Command History:** `C:\dev\mini-biz-erp-powershell-history.txt` is an extra file in `C:\dev\` outside the project root; back it up separately if desired.

---

## 3. Restoring the MySQL Database (New PC)

1. Start MySQL/MariaDB on the new PC.
2. Create or import directly (since `--databases minibiz_erp` includes `CREATE DATABASE` / `USE`):

```powershell
Get-Content "C:\backups\minibiz-erp\minibiz_erp_backup.sql" -Raw | mysql --host=127.0.0.1 --port=3306 -u root -p
```

*(If your dump was created without `--databases`, create `minibiz_erp` first and append `minibiz_erp` to the `mysql` command.)*

3. Verify restored row counts in PowerShell:

```powershell
Set-Location "C:\dev\mini-biz-erp"
php artisan migrate:status
php artisan tinker --execute="echo 'Accounts: ' . \App\Models\Accounting\Account::count() . ', JEs: ' . \App\Models\Accounting\JournalEntry::count();"
```

---

## 4. Handling the Known Pending Migration on Restore

Because `minibiz_erp` on the original PC has `petty_cash_payment_voucher_lines` present without a `migrations` record for `2026_12_08_133009_create_petty_cash_payment_voucher_lines_table`:
- **Do NOT run `php artisan migrate:fresh`** (wipes all data).
- **Do NOT blindly run `php artisan migrate`** on the restored dump — it will fail with `SQLSTATE[42S01]: Base table or view already exists: 1050 Table 'petty_cash_payment_voucher_lines' already exists`.
- **Recommended remediation after restoring onto the new PC (back up first):** inspect `petty_cash_payment_voucher_lines` rows, manually apply the missing `pcpv_lines_voucher_line_unique` index, `account_id` index, and foreign keys via MySQL (if data is valid), and insert the migration record into `migrations` (batch `16`) — or reconcile in a dedicated corrective migration.
