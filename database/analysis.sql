CREATE TABLE IF NOT EXISTS hosted_sessions (
    session_key VARCHAR(64) PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    csrf_token VARCHAR(64) NOT NULL,
    expires_at BIGINT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_session_expiry ON hosted_sessions(expires_at);

-- Shared additive migration. Existing findings remain intact and retain their original IDs.
CREATE TABLE IF NOT EXISTS analysis_runs (
    id VARCHAR(32) PRIMARY KEY,
    investigation_id INTEGER NOT NULL REFERENCES investigations(id) ON DELETE CASCADE,
    family VARCHAR(8) NOT NULL CHECK (family IN ('rules', 'score')),
    engine VARCHAR(32) NOT NULL,
    reason VARCHAR(64) NOT NULL,
    event_count INTEGER NOT NULL,
    last_event_id INTEGER NOT NULL,
    is_current INTEGER NOT NULL DEFAULT 1,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_analysis_head ON analysis_runs(investigation_id, family) WHERE is_current = 1;
CREATE INDEX IF NOT EXISTS idx_investigation_owner ON investigations(user_id, created_at);
CREATE INDEX IF NOT EXISTS idx_evidence_digest ON raw_files(investigation_id, sha256_hash);
CREATE INDEX IF NOT EXISTS idx_event_chronology ON events(investigation_id, timestamp, id);
CREATE INDEX IF NOT EXISTS idx_finding_event ON findings(event_id, investigation_id, run_id);
CREATE INDEX IF NOT EXISTS idx_finding_run ON findings(investigation_id, run_id);
CREATE INDEX IF NOT EXISTS idx_link_pair ON entity_links(investigation_id, source_entity_id, target_entity_id, relation_type);

-- Old MACHINE_LEARNING rows cannot be attributed retrospectively. Mask their
-- misleading titles and keep them available for review until a successful rerun.
CREATE VIEW active_findings AS
SELECT f.id, f.investigation_id, f.event_id, f.run_id, f.severity, f.created_at,
       CASE WHEN f.detection_source = 'MACHINE_LEARNING' THEN 'LEGACY_UNVERIFIED'
            ELSE f.detection_source END AS detection_source,
       CASE WHEN f.detection_source = 'MACHINE_LEARNING' THEN 'Historical score (engine unverified)'
            ELSE f.rule_name END AS rule_name,
       CASE WHEN f.detection_source = 'MACHINE_LEARNING' THEN 'Scoring method unknown. Rerun analysis to replace this historical result.'
            ELSE f.plain_english_reason END AS plain_english_reason,
       CASE WHEN f.detection_source = 'MACHINE_LEARNING' THEN NULL ELSE f.ml_anomaly_score END AS ml_anomaly_score
FROM findings f
JOIN events e ON e.id = f.event_id AND e.investigation_id = f.investigation_id
LEFT JOIN analysis_runs r ON r.investigation_id = f.investigation_id AND r.is_current = 1
    AND r.family = CASE WHEN f.detection_source = 'RULE_BASED' THEN 'rules' ELSE 'score' END
WHERE f.run_id = r.id OR (f.run_id IS NULL AND r.id IS NULL);
