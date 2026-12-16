# 10 — Git Repository Status & Source-Code Transfer

## 1. Current Git Repository Inspection

| Check | Verified Finding |
| :--- | :--- |
| **Git Repository Initialized?** | **No** (`git status`, `git branch -a`, `git remote -v`, `git log` all returned `fatal: not a git repository (or any of the parent directories): .git`). |
| **Current Branch** | None (no `.git` directory in `C:\dev\mini-biz-erp`). |
| **Remote Repositories** | None configured in `C:\dev\mini-biz-erp`. *(Note: PowerShell history shows GitHub repos for separate projects; do not reuse those remotes.)* |
| **`.gitignore` Present?** | **Yes** (`564` bytes, `45` lines). |
| **Is `.env` Ignored?** | **Yes** (`.env`, `.env.backup`, `.env.production` are listed in `.gitignore`). |
| **`composer.lock` Present?** | **Yes** (`440,376` bytes). |
| **`package-lock.json` Present?** | **Yes** (`192,799` bytes). |

---

## 2. Tracked vs. Ignored Files Review

If you initialize Git in `C:\dev\mini-biz-erp`, `.gitignore` automatically excludes:
- Dependencies: `/vendor`, `/node_modules`
- Secrets & local env: `.env`, `.env.backup`, `.env.production`, `/auth.json`, `/storage/*.key`
- Build & generated frontend artifacts: `/public/build`, `/public/hot`, `/bootstrap/ssr`, `/resources/js/actions`, `/resources/js/routes`, `/resources/js/wayfinder`
- Logs & IDE/AI caches: `/storage/pail`, `.idea`, `.vscode`, `.claude`, `.cursor`, `AGENTS.md`, `CLAUDE.md`, `boost.json`, etc.

> [!WARNING]
> **Items to check before `git add .`:**
> 1. `database/database.sqlite` is **not** listed in `.gitignore`. Keep it untracked or remove/ignore it if it only holds starter-kit scratch data.
> 2. `C:\dev\mini-biz-erp\write-test.txt` (`7` bytes) is an unused scratch file in root.
> 3. `storage/logs/laravel.log`, `storage/logs/browser.log`, and `storage/inertia-devtools/*.json` — verify `storage/logs/.gitignore` and `storage/inertia-devtools/.gitignore` ignore contents before staging so logs/snapshots aren't committed.

---

## 3. Safe Instructions to Commit & Push Source Code (Original PC)

Run these commands in Windows PowerShell inside `C:\dev\mini-biz-erp` (do **not** commit `.env` or database dumps):

```powershell
# 1. Initialize repository on branch 'main'
git init -b main

# 2. Configure author identity if not already set globally
git config user.name "Your Name"
git config user.email "you@example.com"

# 3. Preview what will be tracked (confirm .env, vendor, node_modules do NOT appear)
git status

# 4. Stage files and re-verify staged list
git add .
git status --short

# 5. Create initial commit
git commit -m "chore: initial MiniBiz ERP accounting codebase"

# 6. Create an empty private repository on GitHub, then link and push
git remote add origin https://github.com/<YOUR_USERNAME>/<YOUR_REPO>.git
git push -u origin main
```

---

## 4. Cloning & Pulling Updates on the New Windows PC

```powershell
# Initial clone on the new PC
New-Item -ItemType Directory -Force -Path "C:\dev"
Set-Location "C:\dev"
git clone https://github.com/<YOUR_USERNAME>/<YOUR_REPO>.git mini-biz-erp
Set-Location "C:\dev\mini-biz-erp"

# Pulling future updates later
git pull origin main
composer install
npm ci
npm run build
php artisan optimize:clear
```
