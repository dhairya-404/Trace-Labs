-- Personal workflow metadata, never an access grant or a change to source evidence.
CREATE TABLE IF NOT EXISTS role_workflow_records (
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    investigation_id INTEGER REFERENCES investigations(id) ON DELETE CASCADE,
    kind VARCHAR(16) NOT NULL CHECK (kind IN ('examiner','responder','intel','faculty')),
    subject_id INTEGER NOT NULL,
    revision INTEGER NOT NULL CHECK (revision > 0),
    state VARCHAR(32) NOT NULL,
    note TEXT NOT NULL,
    snapshot VARCHAR(64) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, kind, subject_id, revision)
);
CREATE INDEX IF NOT EXISTS idx_role_workflow_case ON role_workflow_records(investigation_id);
