# Changelog (`CHANGELOG.md`)

## [1.1.0-upgrade] - 2026-12-11
### Added
- `AUDIT.md`, `RESEARCH.md`, `ROADMAP.md`, `DESIGN_SYSTEM.md`, and `CHANGELOG.md`
- `.env.example` for environment configuration
- `.github/workflows/ci.yml` for automated PHP pipeline + Playwright E2E CI
- `GET /health` JSON health-check endpoint in `public/index.php`
- `GET /dashboard` route mapped to `InvestigationController::index` in `public/index.php`
- Playwright E2E test suite (`playwright.config.ts`, `tests/e2e/tracelabs.spec.ts`)

### Security
- Added `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and `Referrer-Policy: strict-origin-when-cross-origin` headers in `public/index.php`.

### Fixed
- Updated `.gitignore` to exclude `test-results/` and `playwright-report/`.
