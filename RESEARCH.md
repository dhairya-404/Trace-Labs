# TraceLabs — Market, User-Voice & Trend Research (`RESEARCH.md`)

## 1. Competitor Comparison Matrix

| Feature | **TraceLabs (Us)** | **Timesketch** | **Velociraptor** | **Graylog** | **Wazuh** | **Kibana (ELK)** |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Chronological Timeline | **Have** (`vis-timeline`) | Have (Plaso) | Partial | Have | Partial | Have |
| Entity-Relationship Graph | **Have** (`Cytoscape.js`) | Have | Missing | Missing | Missing | Partial |
| Unsupervised ML Anomaly Triage | **Have** (Isolation Forest) | Missing | Missing | Partial (Enterprise) | Missing | Partial (Paid) |
| Deterministic Rule Engine | **Have** (`RuleEngine`) | Partial | Have (VQL) | Have | Have (MITRE) | Have |
| SHA-256 Chain-of-Custody | **Have** | Partial | Have | Missing | Missing | Missing |
| Zero-Config Local Setup | **Have** (SQLite + PHP) | Partial (Docker) | Have | Missing (JVM/ES) | Missing (Heavy) | Missing (Heavy) |
| Alert Grouping / Incident Clustering | **Missing** | Have (Sketches) | Partial | Have | Have | Have |
| MITRE ATT&CK Tagging | **Missing** | Partial | Partial | Partial | **Have** | Have |

## 2. User Voice & UX Pain Points (Sources: Medium, D3 Security, Vectra, arXiv)
- **Alert Fatigue:** 50–80% false positives cause analyst desensitization; analysts need *grouped incidents* rather than raw atomic alerts.
- **Timeline "Hairball" Effect:** Plotting hundreds of raw events on a linear axis creates unreadable clutter; grouping by attack campaign/entity is preferred.
- **Context Deficit:** Analysts waste time pivoting between tabs to check if an IP/user is normal.

## 3. Where AI Genuinely Adds Value
- **High Value:** Unsupervised outlier scoring (`IsolationForest`) for unknown/off-hours/volumetric anomalies + plain-English root-cause summaries.
- **Gimmick to Avoid:** Chatbots that hallucinate IOCs without linking back to `provenance_row`.
