# TraceLabs — Reverse-Engineering & Baseline Audit (`AUDIT.md`)

## 1. System Architecture (Step C0)
- **Stack:** PHP 8.3.37 (custom MVC), SQLite 3 (`database/tracelabs.sqlite`), Python 3.13 FastAPI (`ml_service/main.py` + `scikit-learn` Isolation Forest), Frontend (`vis-timeline`, `Cytoscape.js`, custom CSS).
- **Entry Points:** `public/index.php` (PHP web router), `ml_service/main.py` (`uvicorn` on `:8001`).
- **Database Schema (`database/schema.sql`):** `users`, `investigations`, `raw_files`, `events`, `entities`, `entity_links`, `findings`.

## 2. Baseline Scorecard (Step C1)

| Area | Score (0–10) | Evidence & Key Gaps |
| :--- | :---: | :--- |
| 1. Feature Completeness | 8 | Full DFIR pipeline works end-to-end (`tests/test_pipeline.php` 6/6 pass). |
| 2. Architecture & Code Quality | 7 | Clean MVC (`Core/`, `Controllers/`, `Models/`, `Services/`); ML decoupled via REST. |
| 3. Database | 6 | SQLite schema works, but lacks formal migration runner & rollback scripts. |
| 4. Auth & Authorization | 6 | `session_regenerate_id(true)` on login/register (`AuthController.php:68,150`), but no CSRF tokens on POST forms. |
| 5. Backend & API | 6 | No rate limiting on `/login` or `/api/score`; no `.env.example` or `/health` endpoint on PHP side. |
| 6. Frontend & UI/UX | 7 | Good `vis-timeline` & `Cytoscape.js` integration; needs unified design tokens, WCAG 2.2 AA contrast/focus audit, and alert grouping. |
| 7. Security | 5 | Missing HTTP security headers (`X-Frame-Options`, `CSP`, `X-Content-Type-Options`), no CSRF protection, CORS `*` on `ml_service/main.py:21`. |
| 8. Testing & Quality | 7 | `tests/test_pipeline.php` + `tests/e2e/tracelabs.spec.ts` (4/4 pass), but no GitHub Actions CI workflow yet. |
| 9. DevOps & Operations | 5 | `vercel.json` present, but no `Dockerfile` / `docker-compose.yml` or backup/runbook docs. |
| 10. Documentation | 8 | Strong `README.md` and `details.md`; needs `CHANGELOG.md` and setup/extension notes (`pdo_sqlite`, `sqlite3`, `curl`). |
