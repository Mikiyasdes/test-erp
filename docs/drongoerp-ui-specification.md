# DrongoERP UI/UX Design Specification

**Reference Application:** `https://demo.drongoerp.com` (v7.0.0 — Gull Admin `.layout-sidebar-large` shell, inspected in authenticated Guest User session across `1440×900` desktop and mobile viewports)  
**Target Module:** `mini-biz-erp` Accounting Module (Laravel 13, Vue 3, TypeScript, Inertia.js, Tailwind CSS v4)

---

## A. Global Layout

DrongoERP uses a clean, light-mode **two-tier vertical navigation rail + fixed top header** layout built on the Gull Admin `.layout-sidebar-large` architecture.

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ [Logo 120px]  [☰]  [+]      [🔍 Search DrongoERP     ⌘ + K]   [POS] [⛶][🌐][🔔][👤] │  ~76px Top Header
├────────────┬─────────────────────────────────────────────────────────────────┤
│  📊        │  Page Title   Parent | Current Page                             │
│ Dashboard  │  ─────────────────────────────────────────────────────────────  │
│────────────│                                                                 │
│  🔗        │  ┌───────────────────────────────────────────────────────────┐  │
│ Activity   │  │  Summary / KPI Strip Card (optional, e.g. 3-col split)    │  │
│────────────│  └───────────────────────────────────────────────────────────┘  │
│  💰        │                                                                 │
│ Accounting │  ┌───────────────────────────────────────────────────────────┐  │
│  & Finance │  │  🔍 [Search this table]      [Filter] [PDF] [EXCEL] [+Btn]│  │
│ (Orange    │  │  ─────────────────────────────────────────────────────── │  │
│  Active)   │  │  Col 1 ↕   Col 2 ↕   Col 3 ↕   Col 4 ↕   Action           │  │
│────────────│  │  row...                                                   │  │
│  ⚙️        │  │  ─────────────────────────────────────────────────────── │  │
│ Settings   │  │  Rows per page: 10 ▾                  1 - 10 of 387 < >   │  │
│────────────│  └───────────────────────────────────────────────────────────┘  │
│  📊        │                                                                 │
│ Reports    │  ┌───────────────────────────────────────────────────────────┐  │
│            │  │  Application Footer Card                                  │  │
└────────────┴──┴──────────────────────────────────────────────────────────────┘
  120px Rail     Fluid Main Content Wrap (~32px horizontal padding, max-width: none)
  (+220px Flyout panel opens to the right of the 120px rail when hovering/clicking parent items)
```

### 1. Primary Left Sidebar (`.sidebar-left`)

- **Width:** `120px` fixed vertical rail on desktop.
- **Background & Elevation:** Pure white `#ffffff` with subtle right drop shadow (`0 1px 15px rgba(0, 0, 0, 0.04), 0 1px 6px rgba(0, 0, 0, 0.04)`).
- **Item Geometry:** Stacked vertical tiles (`a.nav-item-hold`, width `120px`, height `~111px–132px`, padding `26px 0`), separated by `1px solid #f1f3f9` / `#dee2e6` horizontal hairlines.
- **Item Content:** Centered outline icon (`24px–28px`) positioned directly above a centered label (`12px–13px`, `font-weight: 400`).
- **Active State (`.nav-item.active`):**
    - Icon and text switch to brand orange `#f08109`.
    - Crisp orange vertical edge bar / left accent indicator (`#f08109`) flush against the left edge of the active tile.
- **Collapse / Expand Behavior:**
    - Clicking the topbar hamburger icon (`.menu-toggle`) collapses/hides the primary sidebar (`120px` -> `0px` off-canvas/collapsed), allowing the main content area to expand to full viewport width.

### 2. Secondary Flyout Sidebar (`.sidebar-left-secondary`)

- **Width:** `220px` (`left: 120px`, full height below top header).
- **Background & Shadow:** Pure white `#ffffff` with soft right elevation shadow (`0 4px 20px rgba(0, 0, 0, 0.08)`).
- **Behavior:** Opens when clicking/hovering a primary rail item that has sub-navigation (e.g., `Accounting & Finance`, `Reports`); closes cleanly when clicking outside or selecting a route.
- **Submenu Rows:** Full-width links (`height: ~44.8px`, `padding: 12px 24px`) with `16px–18px` outline icon + `13px` label (`#05070b`). Expandable nested groups show a right/down chevron and `#f3f4f6` hover/open background.

### 3. Top Header (`.main-header`)

- **Height:** `72px–80px` fixed top bar across the entire viewport width.
- **Background & Shadow:** Pure white `#ffffff` with subtle bottom shadow (`0 1px 15px rgba(0, 0, 0, 0.04), 0 1px 6px rgba(0, 0, 0, 0.04)`).
- **Left Cluster:**
    - Brand logo centered inside the `120px` left slot linking to Dashboard.
    - Hamburger menu toggle (`.menu-toggle`, 3 clean lines).
    - Circular Quick-Add `+` icon button (`+` inside thin circle).
- **Center Cluster:**
    - Global command search input (`width: 251px`, `height: 40px`, `border: 1px solid #cccccc`, `border-radius: 4px`), left magnifying glass icon, placeholder `Search ...`, right keyboard shortcut badge (`⌘ + K` on `#f1f1f1`, `#555555` text, `12px`, `border-radius: 4px`).
- **Right Cluster:**
    - Primary outline pill/rounded CTA (`btn-outline-primary`, `#f08109` border/text, `height: 37px`, `padding: 8px 20px`).
    - Utility icon buttons (Fullscreen, Language/Globe, Notification Bell with orange count pill `#f08109`, and `36px` circular User Avatar).

### 4. Main Content Area & Footer

- **Canvas Background:** Clean light surface (`#ffffff` / `#f8f9fc`) with fluid width (`max-width: none`) and generous outer padding (`~24px–32px` horizontal, `~20px–24px` vertical).
- **Content Cards:** Pure white `#ffffff` containers with `border: 1px solid #e5e7eb` and subtle elevation (`0 2px 6px -1px rgba(0, 0, 0, 0.06), 0 1px 4px -1px rgba(0, 0, 0, 0.04)`), `border-radius: 6px–8px`.
- **Footer:** Soft neutral rounded bar (`#e5e7eb` / `#f1f3f9`, `border-radius: 8px`) below the main content cards.

### 5. Responsive Behavior (`<= 576px` / `< 768px`)

- Primary `120px` sidebar hides off-canvas on mobile and toggles via the header hamburger button (`.nav-item-hold` vertical padding tightens from `26px` to `16px`).
- Topbar hides secondary chrome (global search input, fullscreen, globe, bell) while keeping Logo, Hamburger, Quick-Add, primary CTA, and User Avatar.
- Page header breadcrumb wraps cleanly below the `<h1>` title.
- Summary KPI cards stack vertically; toolbar action buttons wrap onto new lines; data tables scroll horizontally inside their card (`overflow-x-auto`).

---

## B. Design System

### 1. Color Palette

| Token                           | Hex       | RGB                  | Usage                                                                                                                                     |
| :------------------------------ | :-------- | :------------------- | :---------------------------------------------------------------------------------------------------------------------------------------- |
| **Brand Primary**               | `#f08109` | `rgb(240, 129, 9)`   | Primary buttons, active rail item & left indicator, clickable table reference links, active toggles, active radios, highlight KPI figures |
| **Brand Primary Hover**         | `#d97307` | `rgb(217, 115, 7)`   | Hover state for solid primary buttons and links                                                                                           |
| **Success**                     | `#10b981` | `rgb(16, 185, 129)`  | Cash In / Post button, positive KPI figures, `PDF` outline button, success status badges, edit icon                                       |
| **Danger**                      | `#ef4444` | `rgb(239, 68, 68)`   | Cash Out / Reverse / Reset button, negative KPI figures, `EXCEL` outline button, overdue filled badge, delete icon                        |
| **Info**                        | `#3b82f6` | `rgb(59, 130, 246)`  | `Filter` outline button, Transfer/Import buttons, View (eye) action icon                                                                  |
| **Warning**                     | `#f59e0b` | `rgb(245, 158, 11)`  | Pending / Draft / Ordered outline badges                                                                                                  |
| **Text Heading**                | `#05070b` | `rgb(5, 7, 11)`      | Page `<h1>` titles, card headings, submenu item labels, primary breadcrumb link                                                           |
| **Text Body**                   | `#111827` | `rgb(17, 24, 39)`    | Default body copy, dashboard table cells, modal labels                                                                                    |
| **Text Table / Secondary**      | `#606266` | `rgb(96, 98, 102)`   | Table `<th>` headers, table `<td>` cells, pagination controls, `Rows per page`                                                            |
| **Text Breadcrumb Muted**       | `#4b5563` | `rgb(75, 85, 99)`    | Current breadcrumb segment, subtitle descriptions                                                                                         |
| **Text Placeholder / Empty**    | `#909399` | `rgb(144, 147, 153)` | Empty table message (`No data for table`), disabled pagination text, input placeholders                                                   |
| **Surface White**               | `#ffffff` | `rgb(255, 255, 255)` | Top header, sidebars, cards, modals, table rows, table search input                                                                       |
| **Surface Input (Modal)**       | `#f3f4f6` | `rgb(243, 244, 246)` | Modal/drawer form inputs & textareas                                                                                                      |
| **Surface Select (`v-select`)** | `#ededed` | `rgb(237, 237, 237)` | Searchable dropdown toggles                                                                                                               |
| **Border Hairline**             | `#d1d5db` | `rgb(209, 213, 219)` | Page header bottom divider (`0.5px` / `1px`), card separators                                                                             |
| **Border Table Row**            | `#ebeef5` | `rgb(235, 238, 245)` | Subtle horizontal divider between table rows                                                                                              |
| **Border Table Search**         | `#dcdfe6` | `rgb(220, 223, 230)` | `.vgt-input` search box border                                                                                                            |
| **Border Modal Input**          | `#9ca3af` | `rgb(156, 163, 175)` | Modal `.form-control` border (`0.5px` / `1px`)                                                                                            |
| **Border Date Range**           | `#cccccc` | `rgb(204, 204, 204)` | Global search & centered date range picker border                                                                                         |
| **Border Modal Divider**        | `#e5e7eb` | `rgb(229, 231, 235)` | Modal header bottom border, card borders, progress bar track                                                                              |

### 2. Typography

- **Font Family:** `'Lato', ui-sans-serif, system-ui, sans-serif` (loaded via Google Fonts `.woff2` weights `300, 400, 700, 900`).
- **Base Body:** `13px` (`0.813rem`), `font-weight: 400`, `line-height: 1.6`, `letter-spacing: 0.3px`.
- **Page Title (`h1`):** `24px` (`1.5rem`), `font-weight: 500`, `line-height: 1.1`, `color: #05070b`.
- **Card Title (`h5`):** `17.6px` (`1.1rem`), `font-weight: 500`, `line-height: 1.2`, `color: #05070b`.
- **Table Headers (`th`):** `13px`, `font-weight: 700`, `color: #606266`, **Title Case / Sentence Case** (`text-transform: none`).
- **Table Cells (`td`):** `13px`, `font-weight: 400`, `color: #606266` (numeric columns use tabular numerals).
- **Form Labels:** `13px`, `font-weight: 500`, `color: #111827`.
- **Badges:** `10.5px–11px`, `font-weight: 600`, `line-height: 1`.

### 3. Border Radius & Shadows

- **Buttons, Inputs, Date Pickers, Badges:** `4px` (`0.25rem`).
- **Small Buttons (`.btn-sm`):** `3.2px–4px` (`0.2rem–0.25rem`).
- **Cards:** `6px–8px` (`0.375rem–0.5rem`).
- **Modals:** `5px` (`0.3rem`).
- **Card Shadow:** `0 2px 6px -1px rgba(0, 0, 0, 0.08), 0 1px 4px -1px rgba(0, 0, 0, 0.04)`.
- **Drawer / Modal Shadow:** `0 0.5rem 1rem rgba(0, 0, 0, 0.15)`.

### 4. Buttons

- **Base Dimensions:** `font-size: 13px` (`0.813rem`), `padding: 8px 20px` (compact toolbar buttons `6px 14px`), `border-radius: 4px`, `border-width: 1.5px` (or `1px` for outline toolbar buttons), `font-weight: 500`, inline icon + label (`gap: 6px`).
- **Variants:**
    - **Primary Solid (`.btn-primary`):** `bg: #f08109`, `border: #f08109`, `color: #ffffff`, hover `#d97307`.
    - **Primary Outline (`.btn-outline-primary`):** `bg: transparent`, `border: #f08109`, `color: #f08109`, hover `bg: #f08109`, `color: #ffffff`.
    - **Success Solid / Outline:** `#10b981` (used for `+ Cash In`, `Post Entry`, `PDF` outline).
    - **Danger Solid / Outline:** `#ef4444` (used for `- Cash Out`, `Reverse`, `Reset`, `EXCEL` outline).
    - **Info Solid / Outline:** `#3b82f6` (used for `Filter` outline button, `Transfer`).
    - **Neutral Outline / Secondary:** `border: #dcdfe6`, `bg: #ffffff`, `color: #606266`, hover `#f9fafb`.

### 5. Form Inputs & Selects

- **Modal / Card Form Input:** `height: 36px` (`32.5px–38px`), `bg: #f3f4f6`, `border: 1px solid #d1d5db` (ref: `0.5px solid #9ca3af`), `border-radius: 4px`, `padding: 6px 12px`, `font-size: 13px`, focus border `#f08109`.
- **Searchable Select (`.v-select` style):** `min-height: 38px–40px`, `bg: #ededed`, `border: 1px solid transparent`, `border-radius: 4px`, `padding: 6px 12px`, `font-size: 13px`.
- **Table Search Input (`.vgt-input`):** `height: 32px`, `bg: #ffffff`, `border: 1px solid #dcdfe6`, `border-radius: 4px`, `padding: 6px 12px`, `font-size: 13px`, `color: #606266`.

### 6. Tables (`.vgt-table.tableOne`)

- **No Zebra Striping:** Clean `#ffffff` rows separated by `1px solid #ebeef5` bottom borders.
- **Row Hover:** Subtle `#f9fafb` / `#f5f7fa` tint.
- **Headers:** White background, bold `#606266` Title Case text (`13px`), vertical dual-triangle sort indicators (`▲▼`) on sortable columns, `padding: 12px 16px`.
- **Action Column:** Inline colored outline icon buttons (without heavy text labels): View (Eye `#3b82f6`), Edit/Post (`#10b981`), Delete/Reverse (`#ef4444`).
- **Totals Row (`tfoot`):** Bold `#111827` totals aligned directly under numeric columns on clean white/subtle `#f9fafb` row with top `1px solid #ebeef5` divider.

### 7. Status Badges

- **Outline Pill/Tag (`border-radius: 4px`, `padding: 3px 8px`, `font-size: 11px`, `font-weight: 600`):**
    - Success (`Posted`, `Active`, `Balanced`, `Finished`): `border: 1px solid #10b981`, `color: #10b981`, `bg: transparent` (or subtle `#ecfdf5`).
    - Warning (`Draft`, `Ordered`, `Pending`): `border: 1px solid #f59e0b`, `color: #d97706`, `bg: transparent` (or `#fffbeb`).
    - Info / Neutral (`Group`, `Ledger`): `border: 1px solid #3b82f6` or `#d1d5db`.
- **Solid Fill (`Reversed`, `Unbalanced`, `Inactive`, `Overdue`):** `bg: #ef4444`, `color: #ffffff`.

---

## C. Navigation

1. **Top-Level Rail Organization:**
    - Primary modules sit in the `120px` rail as icon-over-label tiles (`Dashboard`, `Accounting`, `Settings`).
    - Clicking or hovering `Accounting` opens the `220px` secondary flyout panel (`left: 120px`) listing:
        - `Chart of Accounts` (`/accounts`)
        - `Journal Entries` (`/journal-entries`)
        - `General Ledger` (`/general-ledger`)
        - `Trial Balance` (`/trial-balance`)
    - Note from demo inspection: DrongoERP's demo lists `Accounting & Finance` (including `Chart Of Account` and `Accounting Types`) and `Reports -> General Ledger`, though the live demo's `Chart Of Account` submenu had a demo routing bug pointing to HRM leaves and lacked Journal Entries / Trial Balance pages. In `mini-biz-erp`, we unify our 4 core Accounting pages directly under the `Accounting` navigation flyout while preserving the exact DrongoERP rail + flyout + active indicator styling.
2. **Active Item Highlighting:**
    - Primary rail item: `#f08109` icon + `#f08109` text + `3px`–`4px` `#f08109` left edge indicator bar.
    - Secondary flyout item: `#f08109` icon + text with subtle `#fff7ed` / `#f3f4f6` background highlight.
3. **Page Title & Inline Breadcrumb Header (`.breadcrumb`):**
    - Horizontal inline header: `<h1>Page Title</h1>` (`24px`, `font-weight: 500`, `#05070b`) followed on the same baseline by `Parent | Current Page` (`13px`, `#05070b` link + `|` pipe separator + `#4b5563` current text), underlined by a full-width hairline divider (`border-bottom: 1px solid #e5e7eb`).

---

## D. Reusable Components Inventory

| Component                    | DrongoERP Pattern                                                                                                                                                                                                              |
| :--------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Page Header**              | Inline `<h1>` + `Parent \| Current` breadcrumb + optional right actions + bottom hairline rule                                                                                                                                 |
| **KPI Summary Strip**        | Multi-column horizontal card divided by vertical hairlines; icon + colored metric label + large `24px` tabular amount                                                                                                          |
| **Data Table Card**          | White bordered card housing: Toolbar (left search input with magnifying glass icon; right Filter/Export/Primary CTA buttons) + `.vgt-table` + Pagination footer (`Rows per page` left, `X - Y of Total  < prev  next >` right) |
| **Search Field**             | Magnifying glass icon outside left + `32px` white input (`1px solid #dcdfe6`, `4px` radius)                                                                                                                                    |
| **Slide-Over Filter Drawer** | `320px` right-side fixed panel (`shadow-xl`), `×` close left + bold `Filter` title right, vertical stacked `#f3f4f6`/`#ededed` fields, bottom 2-button row (`#f08109` Filter + `#ef4444` Reset)                                |
| **Centered Date Range Bar**  | Centered compact pill/input (`height: 32.5px`, `border: 1px solid #cccccc`, `4px` radius) above report table/grid                                                                                                              |
| **Modal Dialog**             | White card (`max-width: 800px`, `5px` radius), `57px` header with `#e5e7eb` divider and `×` close, 2–3 column form grid using `#f3f4f6` inputs, `#f08109` primary Submit button                                                |
| **Status Badge**             | `4px` rounded outline (`1px solid`) or filled tag at `11px` `font-weight: 600`                                                                                                                                                 |
| **Action Icon Group**        | Inline colored outline icons: Blue Eye (view), Green Edit/Check (edit/post), Red Circle-X/Rotate (delete/reverse)                                                                                                              |
| **Empty State**              | Centered muted message (`#909399`, `13px`) inside table body (`No data for table` / contextual message)                                                                                                                        |

---

## E. Adaptation to `mini-biz-erp` Accounting Module

Since the live DrongoERP demo did not expose working Chart of Accounts tree, Journal Entries, or Trial Balance screens, all six `mini-biz-erp` Accounting pages (`Accounts/Index.vue`, `JournalEntries/Index.vue`, `JournalEntries/Create.vue`, `JournalEntries/Show.vue`, `GeneralLedger/Index.vue`, `TrialBalance/Index.vue`) are redesigned strictly using the extracted DrongoERP global shell, Lato typography, color tokens (`#f08109` primary, `#10b981` success, `#ef4444` danger, `#3b82f6` info), card/table/toolbar/filter/modal/badge patterns, while preserving 100% of existing Laravel routes, controllers, services, calculations, and Inertia props.
