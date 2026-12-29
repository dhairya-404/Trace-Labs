# TraceLabs 🔬

> **Digital Activity Log Normalization, Chronological Timeline Reconstruction, Entity Linking & Dual-Engine Anomaly Triage**  
> *A forensic investigator's workbench for ingesting, standardizing, visualizing, and triaging security event logs.*

[![PHP Version](https://img.shields.io/badge/PHP-8.3%20MVC-777BB4?logo=php&logoColor=white)](https://php.net)
[![Python Version](https://img.shields.io/badge/Python-3.13-3776AB?logo=python&logoColor=white)](https://python.org)
[![Database](https://img.shields.io/badge/Database-SQLite%203-003B57?logo=sqlite&logoColor=white)](https://sqlite.org)
[![Timeline Engine](https://img.shields.io/badge/Timeline-vis--timeline-41B883)](https://visjs.github.io/vis-timeline/)
[![Graph Engine](https://img.shields.io/badge/Graph-Cytoscape.js-EA580C)](https://js.cytoscape.org/)
[![Anomaly Detection](https://img.shields.io/badge/ML%20Engine-Isolation%20Forest-FF6F00)](https://scikit-learn.org)
[![Status](https://img.shields.io/badge/Project%20Status-Active%20Development-0284C7.svg)](#-active-roadmap--upcoming-updates-actively-maintained)
[![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

---

## 📌 Executive Summary & Academic Scope

In modern digital forensics and incident response (DFIR), security analysts face an overwhelming deluge of heterogeneous, fragmented log files: Linux `auth.log`, Windows Event logs, Apache/Nginx web server access files, and firewall telemetry. These files arrive in conflicting formats, timestamps, and schemas, lacking immediate semantic linkage.

**TraceLabs** resolves this foundational challenge. Developed as a 6th-semester Computer Science & Cybersecurity Capstone project, TraceLabs provides an end-to-end investigative platform that ingests raw log artifacts, computes immutable cryptographic SHA-256 fingerprints for chain-of-custody non-repudiation, normalizes records into a synchronized schema, maps entity interactions onto an interactive graph, and triages threats through a **hybrid dual-engine architecture** (Explainable Deterministic Rules + Unsupervised Isolation Forest ML).

### 🎯 Core Research Question
> *"Can an integrated web platform combining synchronized chronological timeline visualization, entity-relationship topology, and an unsupervised machine learning model measurably enhance an investigator's ability to isolate, correlate, and triage anomalous digital activity across disparate log sources?"*

---

## 🏛️ System Architecture

```mermaid
flowchart TD
    subgraph INGESTION["1. Ingestion & Cryptographic Provenance"]
        A["Raw CSV / JSON Log Artifacts"] --> B["SHA-256 Digital Fingerprint Engine"]
        B --> C["Log Normalizer Service\n(Schema Standardization)"]
    end

    subgraph CORE["2. Core MVC Engine & Persistent Storage"]
        C --> D[("Normalized Events Store\n(SQLite Database)")]
        D --> E["Entity Extractor\n(Accounts, IPs, Workstations)"]
        D --> F["Entity Link Builder\n(Weighted Adjacency Graph)"]
    end

    subgraph DETECTION["3. Dual-Engine Anomaly Triage"]
        D --> G["Deterministic Rule Engine\n(Rapid Failure Bursts, Off-Hours, Shadow Copies)"]
        D --> H["REST POST /api/score\n(JSON Batch Payload)"]
        H --> I["Python ML Microservice\n(Isolation Forest Estimator)"]
        I --> H
        G & H --> J[("Findings & Anomaly Store")]
    end

    subgraph PRESENTATION["4. Investigative Workbench UI"]
        D --> K["vis-timeline\n(Interactive Chronological Timeline)"]
        E & F --> L["Cytoscape.js\n(Entity Relationship Graph)"]
        J --> M["Anomaly Findings Deck\n(Plain-English Root Cause Cards)"]
        K & L & M --> N["Investigation Report (Print / JSON)"]
    end
```

---

## ⚡ Core Capabilities

### 1. Ingestion & Cryptographic Non-Repudiation
- Computes an immutable **SHA-256 cryptographic digest** of every uploaded log file at intake.
- Maintains strict chain-of-custody tracking: file size, MIME format, raw row count, ingestion timestamp, and forensic analyst metadata.

### 2. Universal Log Normalization
- Converts disparate log formats (CSV, JSON, syslog-style key-value streams) into a single, canonical event structure:
  - `timestamp_iso`: Standardized UTC ISO-8601 timestamp.
  - `event_category`: AUTH, NETWORK, SYSTEM, or FILE.
  - `actor_entity`: User account or process initiating the action.
  - `source_entity`: Origin IP or terminal address.
  - `target_entity`: Destination host, workstation, or file resource.
  - `action`: Normalized operational verb (LOGIN_FAIL, ACCESS_GRANTED, CONNECTION_OUTBOUND, FILE_PURGE).
  - `raw_line_number` records the physical starting line for CSV and text or the record index for structured JSON and XML.

### 3. Chronological Timeline Reconstruction (`vis-timeline`)
- Search the event list and timeline together. Clear an entity filter to see the full investigation.

### 4. Entity relationship graph
- Explore relationships between accounts, IP addresses and devices. Follow a pivot into the timeline to inspect supporting events.

### 5. Dual-Engine Anomaly Triage
| Engine | Mechanism | Ideal Use-Case | Output |
| :--- | :--- | :--- | :--- |
| **Deterministic Rule Engine** | Explainable regex & temporal sliding window heuristics | Known TTPs, brute force attacks, credential stuffing, shadow copy deletion (`vssadmin`) | Clear, human-readable forensic explanation with specific threshold citations |
| **Scoring** | Contextual Isolation Forest v2 when available, otherwise a labelled heuristic | Prioritizing events for review | Score and scoring method. No validated accuracy metrics are available. |

### 6. Evidence provenance and reporting
- Trace reported findings to normalized events and their original source references. Verify file digests separately.
- Built-in PDF print stylesheet and structured JSON export for cross-system SIEM/SOAR sharing.

---

## 🔮 Active Roadmap & Upcoming Updates (Actively Maintained)

> [!IMPORTANT]  
> **TraceLabs is actively under continuous research and development.**  
> Updates are actively rolling out to expand its forensic capabilities, live streaming integrations, and machine learning models for subsequent releases.

The development roadmap is structured across the following upcoming releases:

- [ ] **v1.1.0 — Real-Time Streaming Ingestion**: Integration of live Syslog (RFC 5424) listeners, Windows Event Forwarding (WEF) agents, and Apache Kafka message stream consumers for continuous log ingestion without manual file upload.
- [ ] **v1.2.0 — Graph Neural Network (GNN) Lateral Movement Engine**: Implementation of PyTorch Geometric / node2vec embeddings on the Cytoscape entity topology to detect stealthy lateral movement pathways between enterprise subnets.
- [ ] **v1.3.0 — Threat Intelligence & Sigma Rule Importer**: Native ingestion of STIX 2.1 / TAXII feeds and arbitrary Sigma YAML rule files, enabling automated cross-correlation against global threat actor IOC databases.
- [ ] **v1.4.0 — Multi-Investigator Collaborative Rooms**: Real-time collaborative workspace synchronization powered by WebSockets, allowing multiple forensic examiners to annotate timeline events and graph clusters in parallel.
- [ ] **v1.5.0 — Automated Timeline Gap Reconstruction**: Statistical gap-filler detecting deleted or wiped log intervals (anti-forensics indicators) and highlighting missing sequence windows.

---

## 📂 Repository Structure

```text
TraceLabs/
├── app/
│   ├── Controllers/          # MVC Controllers (Auth, Import, Timeline, Graph, Detections, Report)
│   ├── Core/                 # Pure PHP MVC Core (Router, Request, Response, Database, View)
│   ├── Models/               # Data Access Models (Investigation, Event, Entity, Finding, User)
│   ├── Services/             # Business Logic (LogNormalizer, RuleEngine, MLServiceClient)
│   └── Views/                # Clean Minimalist Views (Solid surfaces, Zero-gradient design)
│       ├── auth/             # Login & Authentication
│       ├── detections/       # Dual-Engine Anomaly Deck & ML Metrics
│       ├── graph/            # Cytoscape.js Entity Topology & Inspector
│       ├── import/           # File Upload, SHA-256 Hashing, & Sample Datasets
│       ├── investigations/   # Workspace Management
│       ├── layouts/          # Base Layouts & Print-Optimized Styles
│       ├── reports/          # Forensic Incident Report (PDF / JSON)
│       └── timeline/         # vis-timeline Chronological Explorer with Dynamic Search
├── config/
│   └── config.php            # Environment & Service Endpoints Configuration
├── database/
│   ├── schema.sql            # SQLite DDL Schema Definition
│   ├── seed.sql              # Initial Seed Data & Clearance User
│   └── tracelabs.sqlite      # SQLite Persistent Storage
├── ml_service/
│   ├── standalone_server.py  # Production-ready zero-dependency Python ML microservice
│   ├── main.py               # FastAPI REST Microservice wrapper
│   └── model.py              # Isolation Forest feature extraction pipeline
├── public/
│   ├── assets/
│   │   └── css/style.css     # Restrained, solid cyber-dark styling (Zero-gradient system)
│   └── index.php             # Unified Application Entry Point
├── sample_data/              # Pre-packaged Forensic Evaluation Datasets
│   ├── scenario_1_brute_force.csv       # Rapid failed auth burst + admin compromise
│   ├── scenario_2_firewall_exfil.json   # High-volume outbound network egress
│   ├── scenario_3_insider_threat.csv    # Off-hours access + shadow copy deletion
│   └── scenario_4_clean_baseline.csv    # Routine office activity
├── tests/
│   └── test_pipeline.php     # Automated end-to-end regression test script
├── .gitignore                # Production git exclusion manifest
└── README.md                 # System Documentation & Viva Guide
```

---

## 🧪 Pre-Packaged Forensic Evaluation Scenarios

TraceLabs comes bundled with 4 realistic synthetic forensic datasets in `sample_data/` for demonstration, defense, and benchmarking:

| Scenario | File | Synthetic activity | Review |
| :--- | :--- | :--- | :--- |
| Authentication | `scenario_1_brute_force.csv` | 17 events | Check 15 entities, 11 rule findings and the recorded scoring engine |
| Firewall | `scenario_2_firewall_exfil.json` | Network transfers | Review large outbound transfers |
| Account activity | `scenario_3_insider_threat.csv` | Off-hours activity | Check UTC times and command context |
| Baseline | `scenario_4_clean_baseline.csv` | Office activity | Inspect any flags for false positives |

---

## 🚀 Quickstart & Installation Guide

### Prerequisites
- **PHP 8.2 or 8.3** (with `pdo_sqlite`, `curl`, and `mbstring` extensions enabled)
- **Python 3.12** for the optional scoring service
- **Git**

### Step 1: Clone the Repository
```bash
git clone https://github.com/dhairya-404/Trace-Labs.git
cd Trace-Labs
```

### Step 2: Start the Python Machine Learning Microservice
From the repository root, use a dedicated Python 3.12 environment.

    python -m pip install -r ml_service/requirements.txt
    python ml_service/main.py

Development and test default to http://127.0.0.1:8001. For hosted scoring, configure TRACELAB_ML_URL with an approved HTTPS service origin and set the same random TRACELAB_ML_TOKEN of at least 32 characters on both services. Approve the transfer of pseudonymized event features before enabling it. The standalone server has a 750 ms health budget and 4.5 seconds for scoring.

For the bundled Vercel Python function, set TRACELAB_ML_URL to the approved HTTPS production domain followed by /api/ml. Set TRACELAB_ML_TOKEN as a sensitive production variable, unique to that deployment environment. Both functions read the same secret. GET /api/ml reports engine and configuration status without the token. POST requires a bearer token even on loopback. Health gets 12 seconds for cold starts and scoring gets 8 seconds. Test with python tests/test_hosted_ml.py after installing both requirements files. Use Re-Run Pipeline in Detections to replace earlier fallback results for an existing case.

The Python service reports CONTEXTUAL_IF_V2 or HEURISTIC_PYTHON. Historical ISOLATION_FOREST runs keep their original v1 label. Contextual v2 combines a retrospective same-account authentication sequence and sensitive-operation risk policy with relative Isolation Forest novelty fitted to a lower-risk subset of each case (not a verified clean baseline). It uses 12 features, an automatic forest threshold and a separate 0.70 contextual review threshold; no fixed fraction of alerts is required. Strong context (a 120-second authentication cluster, a sensitive operation within 30 minutes of a successful authentication after that cluster, destructive activity, or high-impact off-hours activity with an unfamiliar account/recent source change) can flag events independently of novelty. A daytime high-impact operation with an unestablished account/source requires exceptionally high relative novelty. Established-source maintenance is not automatically flagged. Source change uses a 60-minute observational window, not device identity proof. Scores are review priorities, not probabilities. PHP uses HEURISTIC_PHP if hosted scoring is unconfigured, unavailable or returns invalid results. Scores are investigative leads. Historical scores with unknown provenance stay unverified until analysis runs again.

### Step 3: Start the PHP Web Application
In a separate terminal, launch PHP's built-in development server from the repository root:
```bash
APP_ENV=development TRACELAB_ENABLE_DEMO_ACCOUNTS=1 php -S localhost:8000 -t public
```

### Step 4: Access the Forensic Workbench
Open your web browser and navigate to:
```text
http://localhost:8000
```

#### Disposable local demo credentials only:
- **Analyst ID:** `analyst@tracelab.local`
- **Demo password:** `tracelab2026`

---

## 🎙️ 5-Minute Evaluation & Viva Defense Script

Follow this structured workflow during project demonstrations, committee evaluations, or academic viva presentations:

1. **Intake & Cryptographic Chain of Custody (Minute 1):**
   - Click **"Start New Investigation"** and label the workspace `Incident Alpha: Multi-Stage Threat`.
   - Upload `sample_data/scenario_1_brute_force.csv` into an empty workspace.
   - Direct the examiners' attention to the computed **SHA-256 Digital Fingerprint**. Explain that comparing the original file’s SHA-256 against the recorded digest detects byte-level changes; it does not establish authenticity or legal admissibility by itself.

2. **Temporal Reconstruction on the Unified Timeline (Minute 2):**
   - Navigate to **"2. Timeline"**.
   - Inspect the order and source references of the 17 events.
   - Filter for `admin.finance` and clear the filter.

3. **Connecting the Dots on the Entity Graph (Minute 3):**
   - Navigate to **"3. Entity Graph"**.
   - Review account, device and IP relationships.
   - Pivot to the timeline for `DEV-EXT-999` and clear the filter to restore all 17 records.

4. **Dual-Engine Anomaly Triage (Minute 4):**
   - Navigate to **"4. Anomaly Flags"**.
   - Explain the rule for a successful login following at least three authentication failures within 120 seconds.
   - Show the recorded scoring engine and distinguish heuristic results from model scores. Neither establishes that an attack occurred.

5. **Investigation report (Minute 5)**
   - Navigate to the **Report** draft as the Investigator.
   - Inspect the source references linking:
     $$\text{Original File (Line \#)} \longrightarrow \text{Cleaned Event} \longrightarrow \text{Entity Link} \longrightarrow \text{Anomaly Flag} \longrightarrow \text{Final Report}$$
   - Submit the case to the Lead Examiner using **Case handoff**, then sign in as that examiner, review the current evidence, approve the final report and use **Print final / Save PDF** or **Export final JSON**.

---

## 🛡️ License

This project is licensed under the **MIT License** — see the [LICENSE](LICENSE) file for details.

---

## 👨‍💻 Author & Maintainer

**Dhairya Patel** ([@dhairya-404](https://github.com/dhairya-404))  
*Capstone Project — 6th Semester Computer Science & Cybersecurity*  
*TraceLabs Core Research & Development*


## Public investigation inquiries

Open **Request investigation** at `/inquire` from the public navigation, the prominent home-page hero button, or the footer. Complete the organization, contact email, objective, optional source categories and a brief non-sensitive description. Critical, insider and account-access requests require a description. Successful submissions return a docket reference; no account is required. Keep raw evidence, credentials and personal information out of the request. The legacy home-page `#inquire` anchor leads to the hero button for the dedicated form, and old account-help links still select the access-help objective.

## Restricted staff onboarding (opt-in)

Set TRACELAB_STAFF_MODE=1 only after the deployment operator has verified an existing account and agreed a database/session rollout. Confirm the account can sign in; /account displays only its own immutable ID. Configure TRACELAB_SUPER_ADMIN_USER_ID, TRACELAB_SUPER_ADMIN_EMAIL, and TRACELAB_SUPER_ADMIN_CREATED_BEFORE (UTC YYYY-MM-DDTHH:MM:SSZ, strictly later than that existing account's creation timestamp). Missing or invalid configuration fails closed. Only a successful password authentication of that exact existing identity bootstraps Super Admin. Keep these settings private; never put real identities in source control.

Clients use /inquire; no client account is needed. Staff sign-in requires active status. Public self-registration is replaced with invitation acceptance. The management desk is visible only to approved Admin/Super Admin identities. New invitations are bound to exact email and one of four operational roles, use a 256-bit random code stored only as a SHA-256 digest, expire after 24 hours, and can be consumed once. The link is shown once, with secure manual delivery necessary; no email is sent automatically. Reissuing an invite revokes its predecessor. Revoking Admin authority also revokes their outstanding invitations.

Existing accounts remain pending until explicit identity/role verification and approval; records are not deleted or role-changed. Administrative authority is independent of a forensic role: only Super Admin appoints/revokes Admins. Ordinary Admins approve/suspend ordinary staff and invite new users; they cannot change their own authority or the Super Admin. Active Lead Examiners and approved intake administrators receive intake; ordinary active Investigators receive docket assignments. Neither administrative authority nor staff activation grants automatic access to private case data. Suspension invalidates sessions and revokes delegated case grants; subsequent approval does not restore old delegations. Case ownership and historic contributions remain stored. A new case grant starts a new review era: earlier responder and intelligence decisions stay in history, disappear from current dashboards/watchlists and cannot revive in a final report without a fresh decision. Old open decision forms are rejected when the case assignment changes. A dormant legacy assignment is shown only to its case owner as inactive; the owner can revoke it before replacing an examiner. Older Faculty/Legal accounts are preserved but not activatable under the four-role model without a separately reviewed migration.

The feature flag is off by default for legacy compatibility. Do not enable it until the configured identity and database scope are confirmed; activating on a shared database can affect shared case assignments when management actions run. A rollout must review existing accounts, staff access and active dockets. Use separate deployment settings and preferably separate preview storage, with controlled backups and a rollback plan. New schema is additive and only applied in staff mode. A legacy deployment does not enforce staff membership; all live entrypoints must be upgraded and enabled before claiming production-wide restriction.

Run APP_ENV=test python tests/test_staff_http.py with a disposable local database for invitation/authority regression. For hosted-session coverage supply a fresh local PostgreSQL database named audit_http_staff_* at 127.0.0.1 and VERCEL_URL=localhost. Never use production data. The complete isolated staff-mode browser journey runs with `APP_ENV=test bash tests/run_staff_browser.sh` after installing Playwright and the Python ML dependencies.

## Corporate case workflow (four operational roles)

Every new incoming docket is dispatched by an authorized intake operator to an eligible **Investigator only**; existing historical docket ownership is preserved. Investigators create cases, append evidence, run rules/scoring, and export unmistakably labeled draft JSON. Other roles cannot create, upload or rerun by direct routes or the interface.

An owner uses **Case handoff & examiner review** in the case overview to enter the colleague's exact registered account email and role, then confirms the case and recipient. Every assignment is limited to that case and their actual stored role; no public account list, automatic access or role elevation. A specialist-owned historical case can assign an Investigator to process evidence without changing its owner. Only the owner can revoke access; downloaded copies cannot be recalled.

- Incident Responders record current finding triage and reasons.
- Threat Intel Analysts record entity/watchlist decisions and reasons.
- The Lead Examiner receives the explicitly submitted case, requests revisions or selects **Approve final report (Reviewed)** after current rules/scoring cover all evidence. One active examiner is assigned per case. Evidence, analysis, current specialist contributions or assignment changes invalidate the previous review. Only that approving examiner can export final JSON or print the reviewed snapshot through the application; all other authorized case members can view the dossier but cannot finalize it. A reviewed report is an internal decision, not legal certification or proof of maliciousness.

The additive `case_members` schema preserves old owners/evidence and grants no new access automatically. Assignment and evidence/report write boundaries serialize on the same case lock. Legacy faculty/auditor accounts retain their existing dossiers as read-only.

## Private server log imports

Use **Upload & Fingerprint** for structured CSV or TSV with a full timestamp and action, JSON, JSONL, NDJSON, CloudTrail Records, Windows Event XML, or supported text logs. The file chooser also allows conventional Linux names such as secure, messages, access_log and auth.log.1. Each file is validated independently. Only accepted files appear in the manifest.

- Apache and Nginx access and error layouts, SSH and syslog with a full date, RFC 5424 version 1 with nil structured data, and key-value firewall records are supported in text logs.
- For IIS W3C include the #Fields line with date, time, c-ip, cs-method, cs-uri-stem and sc-status. Docker JSON logs need time, stream and log. Kubernetes CRI text logs require complete records.
- Use UTF-8 or BOM-marked UTF-16. Supply the year and UTC offset where possible. Zone-less dates use UTC. Preserve the original separately when exporting EVTX, compressed logs, packet captures or other binary formats. The stored digest is of the exact file submitted.
- The 10,000-event per-file ceiling and the displayed file and batch limits apply. Split large inputs at complete record boundaries, retaining required headers. Vercel uses a conservative 4 MiB batch limit, subject to lower PHP limits.

## Database rollout

Back up and rehearse on a disposable copy first. The first application database connection applies the schema and database/analysis.sql transactionally. Hosted health probes only check base table access. Allow for index creation and lock time. Before reverting to older code, reconcile any new writes against an isolated pre-upgrade snapshot. Old readers can double-count superseded runs. Prefer a forward fix and retain the original evidence and history.

## Mentor-demo staging verification

Hosted deployments disable the built-in public demo identities and use real account registration. The selectable analyst role determines workflow permissions, not an access grant to other accounts or confidential intake. Set the following in the **staging/preview environment only**, as appropriate:

- Set a unique random APP_SECRET of at least 32 characters per environment. Without it, the application persists a generated session secret in the database.
- Use an isolated PostgreSQL database for previews. Hosted sessions use revocable database records. Previous cookie sessions require a new sign-in.
- TRACELAB_INTAKE_ADMIN_USER_IDS: comma-separated existing, verified user IDs approved by the project owner for confidential inquiry access. Default is no intake access. Do not use public demo identities. If the desk is part of the demo, provision a dedicated real test operator with a strong password and explicitly authorize its ID.
- TRACELAB_INTAKE_LEAD_USER_IDS: approved existing Lead Examiner account IDs; both the stored role and explicit authorization are required.
- TRACELAB_INTAKE_OFFICER_USER_IDS: individually approved officer IDs. Only Investigators are eligible; administrators and authorized leads cannot be dispatch recipients.
- In the authenticated **Inquiry Command Center** (`/admin/inquiries`, legacy `/inquiries`), NEW/IN_REVIEW inquiries appear first, ordered by urgency and age. Search and filters are server-side; pages contain 10 records. All urgency categories assign only an eligible Investigator. Lower active docket count ranks first. Assignment is manual and requires a bounded task brief.
- Dispatch creates exactly one private investigation and a ledger event in a transaction; status changes record actors and history. CLOSED is terminal. Original client contact and narrative remain in the restricted queue; officers see only docket, source categories and the deliberately written task brief. Existing assignment links are preserved. No automatic shared access, dispatch, reassignment, or privilege grants are implied; any later case-specific handoff is explicit and owner-confirmed.
- All three lists default to empty. Provision verified user IDs through environment configuration; never grant rights based on an arbitrary applicant's self-selected role. The additive migration creates `intake_dispatch_events` and indexes without changing evidence or historical assignments.
- TRACELAB_CONTACT_EMAIL: a genuine approved project/business contact address. If unset the website uses its contact form and makes no response-time or NDA guarantees. Automated email password reset requires a configured delivery provider; the site offers an explicit manual account access request instead.

The private import workspace hashes original uploaded bytes. The retired public playground is no longer reachable; old bookmarks redirect to /inquire. Its offline parser regression tests remain available. Missing or invalid timestamps are rejected rather than replaced with the current clock. Zone-less full timestamps are UTC. Yearless syslog in the offline parser needs an explicit year; private imports require an explicit full timestamp. CSV physical starting line numbers and NDJSON source lines are recorded; structured JSON/XML uses a record index. Offline parser tests cover partial parse errors; private imports reject entire malformed files without partial database writes.

For local regression checks use a disposable database; never point the test commands at a production connection:

    npm ci
    npm test
    APP_ENV=test TRACELAB_ENABLE_DEMO_ACCOUNTS=1 TRACELAB_SQLITE_PATH=/tmp/tracelab-test.sqlite php tests/test_pipeline.php

Start the local app on port 8080 with those test-only environment variables, install Playwright Chromium and run npm run test:e2e. The GitHub Actions workflow checks staging pushes. The Python ML service runs locally on port 8001; hosted deployments without a connected live ML service use the explicitly labelled heuristic fallback. Do not present fallback results as live Isolation Forest predictions.

## Role-specific workspaces

New users select exactly four operational roles. Each has its own workspace and an explicit capability/limit panel. The role controls the permitted workflow, not automatic access to another person’s cases or privileged client intake. Lead Examiner is the senior case-review workflow; only separately approved lead or administrator accounts can dispatch client inquiries. The three officer roles are parallel specialties. Sign-in and sign-up lead to the corresponding desk:

- **Investigator:** create cases, ingest evidence, reconstruct timelines, run analysis, prepare drafts and submit owned cases for examiner review.
- **Lead Examiner** (`/desk/examiner`): submitted/owned case review board, recorded reason and review status, evidence ledger, and exclusive final report approval. Each review is bound to the current manifest, analysis, assignments and specialist contribution snapshot. Any relevant change makes the previous review stale. A review is not a legal certification.
- **Incident Responder** (`/desk/responder`): severity-filtered current findings, analyst disposition and notes tied to the finding ID. The desk records triage; it never executes containment or blocks network traffic. Reruns retain historical decisions but do not carry them onto new findings.
- **Threat Intel Analyst** (`/desk/intel`): searchable entity catalog, graph pivots, persistent personal watchlist with reasons. An observed entity is not automatically a malicious IOC.

New accounts start with no investigations. Investigators choose New Investigation or receive an intake docket. Other roles wait for explicit case handoff; existing cases remain intact.

Legacy, read-only profiles (not offered during registration; all prior user and evidence data preserved):

- **Faculty Evaluator** (`/desk/faculty`): read-only case reports plus a bundled synthetic authentication exercise and three-question reasoning assessment. The exercise score is not an ML evaluation metric.
- **Legal Auditor** (`/desk/auditor`): read-only case dossiers and SHA-256 digest comparison against owned evidence or a bundled synthetic practice file. A matching digest does not prove authenticity or admissibility.

The new workflow records are additive and separate from evidence data. Revision histories are retained in `role_workflow_records`; the desks show the latest version. Unauthorized role actions, cross-case requests, stale examiner decisions, missing CSRF tokens, invalid input and review-only evidence writes are rejected server-side. Public role choices never grant access to the confidential intake desk. Faculty and auditor legacy accounts remain read-only and are not assignable to inbound investigation dockets. Registration rejects retired or unknown roles, including Administrator. Case sharing requires an explicit, owner-confirmed assignment to a known registered account with matching stored role; there is no broad case-access grant. Exercise data is synthetic.

Rehearse migrations using a disposable snapshot before deploying, configure isolated preview storage, and run the existing HTTP suites (SQLite and PostgreSQL) and Playwright suite. The migration checks for its own table separately from the existing analysis schema, preserving prior case and scoring rows.
