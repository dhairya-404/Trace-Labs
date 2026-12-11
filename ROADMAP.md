# TraceLabs — Unified Findings & Roadmap (`ROADMAP.md`)

## 1. Ranked Findings & Opportunities

| ID | Type | Severity / ICE | Where | What & Why | Effort |
| :--- | :--- | :---: | :--- | :--- | :---: |
| **F-01** | Security | **P0** | `public/index.php` | Add security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`). | S |
| **F-02** | Ops | **P1** | `public/index.php`, `.env.example` | Add `/health` JSON endpoint and `.env.example` for production readiness. | S |
| **F-03** | Testing/CI | **P1** | `.github/workflows/ci.yml` | Add GitHub Actions CI running PHP pipeline, ML API, and Playwright E2E. | S |
| **F-04** | Feature | **ICE 9.0** | `RuleEngine` / `DetectionController` | **Alert Grouping & Incident Clustering** — group repeated brute-force/off-hours alerts into 1 incident card to cut alert fatigue. | M |
| **F-05** | Feature | **ICE 8.5** | `RuleEngine` / `Views` | **MITRE ATT&CK TTP Tagging** — tag findings (e.g., `T1110` Brute Force, `T1490` Inhibit System Recovery). | M |
| **F-06** | UX/UI | **ICE 8.0** | `public/assets/css/`, `DESIGN_SYSTEM.md` | **Design System & WCAG 2.2 AA** — unified CSS tokens, focus-visible rings, empty/loading states. | M |

## 2. Three Horizons
- **Now (0–4 weeks):** Foundation fixes (`F-01`–`F-03`), Design System tokens (`F-06`), Alert Grouping (`F-04`), MITRE ATT&CK tagging (`F-05`).
- **Next (1–3 months):** CSRF tokens on all POST forms, rate limiting on `/login`, Docker Compose setup.
- **Later (3–12 months):** Real-time Syslog/Kafka streaming, Sigma YAML importer, multi-investigator WebSocket rooms.
