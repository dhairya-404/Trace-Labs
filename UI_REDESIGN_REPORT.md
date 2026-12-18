# TraceLab — UI/UX Redesign Report

**Date:** 2026-12-18  
**Branch:** `user_authentication_credentials` (checkpoint commit `6639696`)  
**Stack:** PHP 8.3 Custom MVC (`app/Core`, `app/Controllers`, `app/Models`, `app/Services`, `app/Views`), SQLite (`database/tracelabs.sqlite`), Bootstrap 5.3.3, Bootstrap Icons 1.11.3, `vis-timeline`, `Cytoscape.js` 3.28.1, `Chart.js` 4.4.4.

---

## 1. Original UI Audit

1. **Split-Brain Design System (`style.css` vs `minimal.css`)**
   - *Issue:* `main.php` and `landing.php` loaded `public/assets/css/style.css` (`IBM Plex Sans` + `JetBrains Mono`), while `auth.php` and `report.php` loaded `public/assets/css/minimal.css` (1,360 lines with conflicting glassmorphism overrides, `IBM Plex Serif`, and `2px` radii). `report.php` did not set `data-theme`, breaking theme token inheritance.
   - *Fix:* Unified all four layouts (`main.php`, `landing.php`, `auth.php`, `report.php`) on `public/assets/css/style.css?v=4` and `public/assets/js/theme.js?v=4`.
2. **Hardcoded Dark-Mode Colors Breaking Light Mode**
   - *Issue:* `auth/login.php`, `import/index.php`, `detections/index.php`, `playground/index.php`, and `landing/index.php` used hardcoded dark hex surfaces (`#060b16`, `#080d1a`, `#040711`, `#050812`, `#090e1a`), `bg-dark`, `btn-close-white`, and `rgba(255,255,255,0.08)` borders.
   - *Fix:* Replaced all hardcoded dark colors with semantic CSS variables (`--bg-page`, `--bg-surface`, `--bg-surface-subtle`, `--border-color`, `--text-primary`, `--text-secondary`) that adapt cleanly across Light and Dark themes.
3. **Excessive Inline Styles & Inconsistent Components**
   - *Issue:* Views mixed inline `style="..."` blocks with undefined or inconsistent badge/stat classes (`badge-cyber-danger`, `stat-box`, `metric-tile`, `section-label`).
   - *Fix:* Standardized reusable component classes in `style.css`: `.tl-page-header`, `.tl-eyebrow`, `.tl-stepper`, `.tl-badge` (+ semantic variants), `.tl-callout`, `.tl-hash-box`, `.tl-mini-stats`, `.tl-scenario-btn`, `.tl-finding-item`, `.tl-diagnostic-box`, `.tl-auth-card`, and `.tl-report-sheet`.
4. **Static / Non-Theme-Aware Charts**
   - *Issue:* `investigations/show.php` hardcoded dark-mode Chart.js grid/label colors (`rgba(255,255,255,0.06)`, `#9ca3af`, `#d1d5db`) and did not re-render on theme toggle.
   - *Fix:* Added `themeTokens()` reading `getComputedStyle(document.documentElement)` and a `tracelab-theme-change` listener to re-render Chart.js charts on theme switch.
5. **Visual Noise & Decorative Glows**
   - *Issue:* Neon `text-shadow` glows on detection counts (`detections/index.php`), `.brand-glow` and glowing box-shadows (`auth/login.php`, `landing/index.php`), and radial dark gradients.
   - *Fix:* Removed decorative glows in favor of crisp borders, high-contrast typography, and clear visual hierarchy.
6. **Workflow Navigation & Accessibility**
   - *Issue:* Investigation subpages lacked a persistent pipeline stepper; clickable table rows in `timeline/index.php` lacked keyboard focus/Enter activation; `#onboardingCloseBtn` used `btn-close-white`.
   - *Fix:* Added `.tl-stepper` in `main.php` when `$investigation` is present, added `tabindex="0"` and `onkeydown` handlers to `.event-row`, and made `.btn-close` theme-aware.

---

## 2. New Design System Documentation (`style.css` v5.0 & `motion.js`)

- **Light Mode (`[data-theme="light"]` — Default Presentation):**
  - Background: `#FFFFFF` (`--bg-page`), Secondary: `#F7F9FC` (`--bg-surface-subtle`), Elevated Surfaces: `#FFFFFF` (`--bg-surface`)
  - Primary Text: `#17263C` (`--text-primary`), Secondary Text: `#64748B` (`--text-secondary`), Muted: `#94A3B8` (`--text-muted`), Borders: `#E5EAF1` (`--border-color`)
  - Brand: Primary `#2457D6` (`--accent-primary`), Secondary `#167FA3` (`--accent-secondary`)
- **Pure Black Dark Mode (`[data-theme="dark"]`):**
  - Main Canvas: `#000000` (`--bg-page`), Secondary Surface: `#090909` (`--bg-surface-subtle`), Elevated Surface: `#111111` (`--bg-surface`), Interactive Surface: `#181818` (`--bg-surface-hover`)
  - Primary Text: `#F5F7FA` (`--text-primary`), Secondary Text: `#A1A1AA` (`--text-secondary`), Muted: `#71717A` (`--text-muted`), Borders: `#252525` (`--border-color`)
  - Brand: Primary `#4D83FF` (`--accent-primary`), Secondary `#36B8D8` (`--accent-secondary`)
- **Purposeful Motion (`public/assets/js/motion.js` & `style.css`):**
  - GPU-composited entrance (`.tl-enter`), `IntersectionObserver` scroll reveals (`.tl-reveal`), restrained hover/press micro-interactions, and `tlReducedMotion()` gating for Cytoscape.js layout animations — all respecting `@media (prefers-reduced-motion: reduce)`.
- **Centralized Security Semantic Tokens & Strict Rules:**
  - **Success / Secure (`#16845B`):** Verified SHA-256 integrity, clean baseline, Zero-Trust verified states (never used merely to indicate an ingestion/parse operation succeeded).
  - **Information (`#2675C9`):** Informational callouts, processing status (`SHA-256 COMPUTED`), active investigation status.
  - **Warning (`#B7791F`):** Medium-severity warnings requiring attention.
  - **Suspicious (`#C46B32`):** High-severity findings, Isolation Forest ML outliers, suspicious network activity requiring investigation.
  - **Critical / Danger (`#D43D4F`):** Critical threats, rule-based attack flags, integrity failures, urgent security problems.
  - **Neutral (`#64748B`):** Normal events, inactive/pending/unclassified states.
- **Typography & Theme Controller (`public/assets/js/theme.js`):** `IBM Plex Sans` + `JetBrains Mono` (+ `IBM Plex Serif` for report narratives). Synchronizes `data-theme` and `data-bs-theme` on `<html>`, persists to `localStorage` (`tracelab-theme`), and dispatches `tracelab-theme-change` for Chart.js and Cytoscape.js.

---

## 3. Redesigned Pages

- **Public & Marketing:** `/` (`landing/index.php`), `/playground` (`playground/index.php`), `/logs` (`logs/index.php`), `/logs/{slug}` (`logs/show.php`)
- **Authentication:** `/login` & `/register` (`auth/login.php`)
- **Investigation Desk & Pipeline:**
  - `/dashboard` & `/investigations` (`investigations/index.php`)
  - `/investigations/create` (`investigations/create.php`)
  - `/investigations/{id}` (`investigations/show.php`)
  - `/investigations/{id}/import` (`import/index.php`)
  - `/investigations/{id}/timeline` (`timeline/index.php`)
  - `/investigations/{id}/graph` (`graph/index.php`)
  - `/investigations/{id}/detections` (`detections/index.php`)
  - `/investigations/{id}/report` (`reports/show.php`)
- **Error States:** `errors/403.php`, `errors/404.php`

---

## 4. Files Modified

- `public/assets/css/style.css`
- `public/assets/js/theme.js`
- `app/Views/layouts/main.php`
- `app/Views/layouts/landing.php`
- `app/Views/layouts/auth.php`
- `app/Views/layouts/report.php`
- `app/Views/errors/404.php`
- `app/Views/auth/login.php`
- `app/Views/landing/index.php`
- `app/Views/playground/index.php`
- `app/Views/logs/index.php`
- `app/Views/logs/show.php`
- `app/Views/investigations/index.php`
- `app/Views/investigations/create.php`
- `app/Views/investigations/show.php`
- `app/Views/import/index.php`
- `app/Views/timeline/index.php`
- `app/Views/graph/index.php`
- `app/Views/detections/index.php`
- `app/Views/reports/show.php`

*(New file created: `UI_REDESIGN_REPORT.md`)*

---

## 5. Components Created or Refactored

- **Pipeline Stepper (`.tl-stepper` / `.tl-step-link`):** Persistent 6-step navigation (`00 Overview` → `05 Report`) inside `app/Views/layouts/main.php`.
- **Unified Page Header (`.tl-page-header`, `.tl-eyebrow`, `.tl-page-title`, `.tl-page-subtitle`):** Consistent header hierarchy across all workspace and utility pages.
- **Semantic Badges & Callouts (`.tl-badge*`, `.tl-callout*`):** Theme-aware status indicators and alert banners.
- **Cryptographic Hash Container (`.tl-hash-box`):** Monospace SHA-256 display used in Playground, Intake Manifest, and Landing preview.
- **Scenario & Finding Cards (`.tl-scenario-btn`, `.tl-finding-item`, `.tl-diagnostic-box`):** Theme-aware interactive cards replacing hardcoded dark-only blocks.

---

## 6. Functionality Preserved

- All routes in `public/index.php`, controllers, models, services, and SQLite database schema/queries remain unchanged.
- CSRF tokens (`Security::csrfField()`), session authentication, user workspace isolation, SHA-256 intake hashing, CSV/JSON normalization, `vis-timeline` swimlanes & live search, `Cytoscape.js` graph layouts & inspector, Rule-Based + Isolation Forest ML detection rerun, and JSON/print report exports all continue working identically.

---

## 7. Tests Executed & Results

1. **PHP Syntax Validation (`php -l` across `app/` and `public/`):**
   - **Result:** Passed — 53 PHP files checked, 0 syntax errors.
2. **Backend Pipeline Verification (`php ... tests/test_pipeline.php`):**
   - **Result:** Passed (`>>> ALL TRACELAB CHECKS PASSED PERFECTLY! <<<`) — verified auth seeding, CSV (17 events) & JSON (6 events) normalization, SHA-256 fingerprinting, Rule Engine (116 anomalies flagged), ML heuristic fallback (189 events analyzed, 70 outliers), Cytoscape graph (68 elements), and `vis-timeline` (189 events).
3. **Live Browser Functional, Visual & Responsive QA (`http://127.0.0.1:8080` via Browser Subagent):**
   - **Routes Verified (all HTTP 200, zero console errors):** `/`, `/playground`, `/logs`, `/logs/windows-event-4624-logon-analyzer`, `/login`, `/investigations`, `/investigations/1`, `/investigations/1/import`, `/investigations/1/timeline`, `/investigations/1/graph`, `/investigations/1/detections`, `/investigations/1/report`.
   - **Interactive Checks Passed:** Light/dark theme toggle, Playground preset switching & SHA-256 calculation, login (`analyst@tracelab.local`), onboarding tour skip, Chart.js analytics rendering, `vis-timeline` & live search filtering (`data_export`, `admin.finance`, reset), and Cytoscape graph rendering.
   - **Responsive Overflow Checks (`1440x900`, `768x1024`, `375x812`) on `/`, `/login`, `/investigations`, `/investigations/1`:** Passed with zero page-level horizontal overflow.

---

## 8. Known Limitations & Remaining Issues

- **Playwright CLI (`npx playwright test`):** `@playwright/test` is listed in `package.json`, but `node_modules` is not installed in this worktree, so the automated Playwright runner could not be invoked directly without installing dependencies; all equivalent flows were verified live via the browser subagent.
- **Minor Visual Polish Notes Observed During QA:**
  - In `#deskChartsSection` (`/investigations/1`), the `All Time` and `All Categories` `<select>` controls render a secondary `▼` glyph below the label in Chromium on Windows.
  - In `/investigations/1/graph`, default Concentric layout zoom shows minor label overlap in dense rings (Force/Tree layout toggles and Zoom/Fit controls work as expected).
- **Legacy Unused Files:** `public/assets/css/minimal.css` and unrouted controllers (`DashboardController`, `CaseController`, `EvidenceController`, `IocController`, `AuditController`) remain in the repository untouched to avoid breaking any external references.
