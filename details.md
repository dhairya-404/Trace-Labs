# Trace Labs — Isolated Detective's Desk & Demo Onboarding Notes

## 1. Multi-User Sign-Up & Strict Per-User Isolation
- **Sign-Up & Sign-In (`/login`, `/register`):**
  - Users can toggle between **Sign In** and **Sign Up** on `/login` (or visit `/register` directly).
  - Registration validates Name / Badge Alias (2–80 chars), valid email format, unique email, role selection, and 8+ character password with confirmation, hashing passwords via `password_hash(..., PASSWORD_DEFAULT)`.
  - Registration and login open the role-specific desk without creating a case. Select New Investigation to explicitly create a workspace owned by the user (`investigations.user_id`). Existing investigations are preserved.
- **Per-User Data Isolation:**
  - `investigations.user_id` ties every workspace—and by foreign-key cascade all `raw_files`, `events`, `entities`, `entity_links`, and `findings`—to its owner.
  - `Controller::requireAuth()` and `Controller::requireOwnedInvestigation()` enforce session authentication and ownership checks across `/investigations`, `/import`, `/timeline`, `/graph`, `/detections`, and `/report` (both HTML and JSON endpoints).
  - Existing SQLite databases are upgraded automatically at runtime via `Database::ensureMigrations()`.

## 2. Hardened CSV Upload Pipeline
- `LogNormalizer::parseCsv()` validates that the uploaded CSV is non-empty, contains a recognizable `timestamp` (`timestamp`, `time`, `datetime`, `date`) and forensic activity column (`account`/`user`/`username`, `ip_address`/`ip`/`src_ip`, or `action`/`event`), and parses at least one valid row before registering a file in `raw_files`.
- Malformed or mismatched CSVs surface a clear error alert on the Import page without polluting the Evidence Manifest.

## 3. Sample Datasets & ZIP Bundle (`/demo-data`)
- Located in `demo-data/`:
  - `suspect_comms_log.csv`
  - `financial_transactions_trace.csv`
  - `device_access_logs.csv`
  - `osint_entities.csv`
  - `SAMPLE_DATA_GUIDE.md`
  - `trace-labs-sample-datasets.zip` (all 4 CSVs + guide)
- Evaluators and teammates can download `demo-data/trace-labs-sample-datasets.zip` from GitHub, unzip it, sign up, create an investigation in their isolated desk, and upload any of the 4 CSVs.

## 4. Pre-Seeded MI6 Demo Accounts
These accounts are available only in explicitly enabled local demo/test environments. Signing in opens the role-specific desk; operational roles must create a case before importing evidence, while legacy reviewers remain read-only:

| Name | Email | Passkey | Role |
| :--- | :--- | :--- | :--- |
| James Bond (007) | `analyst@MI6.gov` | `BondJamesBond.@007` | Lead Examiner |
| Q (Quartermaster) | `q.branch@MI6.gov` | `Gadgets&Telemetry#07` | Threat Intel Analyst |
| Eve Moneypenny | `moneypenny@MI6.gov` | `ClearanceLevel@Alpha9` | Incident Responder |
| M (Director) | `m.director@MI6.gov` | `Directorate@MI6#2026` | Faculty Evaluator |

## 5. Git Commit & Push Commands
```bash
git add demo-data/ app/ database/schema.sql database/seed.sql public/index.php details.md
git commit -m "feat: add sign-up, per-user Detective's Desk isolation, CSV validation, and sample datasets ZIP"
git push origin HEAD
```
