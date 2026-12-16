# MiniBiz Accounting -> DrongoERP Integration Blueprint (Phases 0–8)

> **Evidence & Scope Notice:**  
> This documentation package satisfies the mandatory pre-implementation gate (**Phases Zero through Eight**) using:
> 1. **Direct source-code inspection** of **MiniBiz ERP** (`C:\dev\mini-biz-erp`).
> 2. **Direct UI/UX observation** of `https://demo.drongoerp.com` documented in [drongoerp-ui-specification.md](file:///c:/dev/mini-biz-erp/docs/drongoerp-ui-specification.md).
> 3. **User-supplied DrongoERP target specifications** (root layout with `engine/`, `modules/`, `modules_statuses.json`, `webpack.mix.js`, `server.php`, `version.txt`, MySQL, `Africa/Addis_Ababa`, `amh`, `Ethiopia`/`Addis Ababa`, `Factory`, Pusher, Redis, `MOR_USE_EIMS`, `MOR_API_BASE_URL`).
>
> **Critical Boundary:** The actual `DrongoERP/` codebase and live database are **not attached to this workspace**. Therefore, no DrongoERP application files or database tables have been modified, no unverified DrongoERP table/column/file names have been invented, and every DrongoERP-specific assumption is explicitly marked **[REQUIRES DRONGOERP REPO VERIFICATION]**.

---

## Document Index

| Document | Phases Covered | Summary |
|---|---|---|
| [01-phase0-architecture-discovery.md](file:///c:/dev/mini-biz-erp/docs/drongoerp-integration/01-phase0-architecture-discovery.md) | **Phase 0** | Verified MiniBiz ERP architecture & PHP/Laravel feature scan, observed DrongoERP Gull Admin / modular structure, and exact unverified DrongoERP discovery checklist |
| [02-phase1-compatibility-and-downgrade-matrix.md](file:///c:/dev/mini-biz-erp/docs/drongoerp-integration/02-phase1-compatibility-and-downgrade-matrix.md) | **Phase 1** | Complete 20-point compatibility matrix plus file-by-file PHP (8.3+ -> 7.4/8.0), Laravel (13 -> 8/9/10), Migration, Request, Service, and Frontend downgrade specifications |
| [03-phase2-3-5-module-db-and-eims-design.md](file:///c:/dev/mini-biz-erp/docs/drongoerp-integration/03-phase2-3-5-module-db-and-eims-design.md) | **Phases 2, 3, 4, 5, 6, 7** | Native `modules/` registration design, non-duplicating DB mapping (Reused/Extended/New/Replaced), company/branch & base-currency parameterization, decoupled `MOR_USE_EIMS` design, Gull Admin UI adaptation, and RBAC permission matrix |
| [04-phase8-implementation-plan.md](file:///c:/dev/mini-biz-erp/docs/drongoerp-integration/04-phase8-implementation-plan.md) | **Phase 8 + Safety & QA** | Dependency-ordered 15-stage rollout plan, exact MiniBiz source-to-target mapping, database backup & non-destructive migration rules, and accounting/ERP reconciliation test matrix |

---

## Mandatory Stop-Gate Before Phase 9 (Code Implementation)

Per project execution rules, **Phase 9 (controlled code integration)** cannot safely write into DrongoERP until the `DrongoERP` folder is accessible to inspect:
1. `DrongoERP/composer.json`, `composer.lock`, `version.txt`, and PHP binary version (`php -v`).
2. `DrongoERP/package.json` and `webpack.mix.js` (to confirm Blade vs. Vue 2 vs. mixed frontend + Bootstrap/Gull Admin dependencies).
3. `DrongoERP/modules_statuses.json`, one existing module in `DrongoERP/modules/`, and `DrongoERP/engine/` (module loader, service provider, middleware, base models/scopes).
4. Existing financial & operational tables/migrations (`companies`/`businesses`, `branches`, `users`, `customers`/`contacts`, `suppliers`, `products`, `invoices`/`sales`, `purchases`, `payments`, `taxes`, `currencies`, `warehouses`, and any existing `Chart Of Account` / `Accounting Types` / `General Ledger` code).
5. The existing `MOR_USE_EIMS` / `MOR_API_BASE_URL` e-invoice integration classes and tax calculation services.
