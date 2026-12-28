-- Separate account activation and administration from forensic responsibilities.
CREATE TABLE IF NOT EXISTS staff_lock (id INTEGER PRIMARY KEY CHECK(id=1));
INSERT INTO staff_lock(id) VALUES(1) ON CONFLICT(id) DO NOTHING;
CREATE TABLE IF NOT EXISTS staff_memberships (
    user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    state VARCHAR(16) NOT NULL CHECK(state IN ('ACTIVE','SUSPENDED')),
    authority VARCHAR(16) NOT NULL CHECK(authority IN ('STAFF','ADMIN','SUPER_ADMIN')),
    approved_role VARCHAR(32) NOT NULL CHECK(approved_role IN ('Investigator','Lead Examiner','Incident Responder','Threat Intel Analyst')),
    version INTEGER NOT NULL DEFAULT 1 CHECK(version>0),
    updated_by INTEGER REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS staff_invites (
    token_hash VARCHAR(64) PRIMARY KEY,
    email VARCHAR(128) NOT NULL,
    role VARCHAR(32) NOT NULL CHECK(role IN ('Investigator','Lead Examiner','Incident Responder','Threat Intel Analyst')),
    created_by INTEGER NOT NULL REFERENCES users(id),
    expires_at BIGINT NOT NULL,
    consumed_at TIMESTAMP,
    revoked_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_staff_invites_email ON staff_invites(email,expires_at);
CREATE TABLE IF NOT EXISTS staff_session_versions (
    session_key VARCHAR(64) PRIMARY KEY REFERENCES hosted_sessions(session_key) ON DELETE CASCADE,
    version INTEGER NOT NULL CHECK(version>0)
);
CREATE TABLE IF NOT EXISTS staff_activity (
    id VARCHAR(32) PRIMARY KEY,
    actor_id INTEGER NOT NULL REFERENCES users(id),
    target_id INTEGER REFERENCES users(id),
    action VARCHAR(32) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
