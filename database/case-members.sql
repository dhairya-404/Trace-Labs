-- An explicit, case-scoped grant; never a role or staff permission grant.
CREATE TABLE IF NOT EXISTS case_members (
    investigation_id INTEGER NOT NULL REFERENCES investigations(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    role VARCHAR(32) NOT NULL CHECK (role IN ('Investigator','Lead Examiner','Incident Responder','Threat Intel Analyst')),
    granted_by INTEGER NOT NULL REFERENCES users(id),
    grant_version INTEGER NOT NULL DEFAULT 1 CHECK (grant_version > 0),
    granted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at TIMESTAMP,
    PRIMARY KEY(investigation_id,user_id)
);
CREATE INDEX IF NOT EXISTS idx_case_members_user ON case_members(user_id,revoked_at);
