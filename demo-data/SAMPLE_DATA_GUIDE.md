# Trace Labs — Sample Forensic & OSINT Datasets Guide

This bundle contains **4 ready-to-upload CSV datasets** formatted for the **Trace Labs** `LogNormalizer` ingestion pipeline (`timestamp,account,ip_address,device_id,action,status,details`).

## How to Test in 60 Seconds
1. Open Trace Labs and click **Sign Up** to create your own isolated **Detective's Desk** (zero conflicts with other presenters).
2. In **Step 1: Ingestion & Hash**, upload any `.csv` file from this folder.
3. Trace Labs automatically computes the **SHA-256 provenance fingerprint**, populates the **Unified Timeline**, builds the **Entity Relationship Graph**, and runs **Dual Anomaly Detection** (Rule Engine + Isolation Forest ML).

## Included Datasets

| File | Records | Primary Scenario | Key Features & Rules Triggered |
| :--- | :---: | :--- | :--- |
| `suspect_comms_log.csv` | 13 | Credential stuffing via Tor exit node (`185.220.101.47`) followed by privilege escalation | `AUTH` & `NETWORK` swimlanes, `RULE-01` (Brute Force), `RULE-02` (Off-Hours) |
| `financial_transactions_trace.csv` | 9 | Off-hours treasury database dump and 3.4 GB outbound exfiltration | `AUTH`, `SYSTEM`, `NETWORK` swimlanes, `RULE-02`, `RULE-03` (Data Exfil) |
| `device_access_logs.csv` | 8 | Endpoint tampering, logging service restart, and Volume Shadow Copy purge | `SYSTEM` & `NETWORK` swimlanes, `RULE-02`, `RULE-03` (Anti-Forensics) |
| `osint_entities.csv` | 9 | Multi-hop threat actor (`actor.phantom`), compromised dev endpoint, and C2 DNS correlation | Rich Cytoscape Entity Graph clusters (`account` ↔ `ip` ↔ `device`), timeline filters |
