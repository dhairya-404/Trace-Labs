CREATE TABLE IF NOT EXISTS intake_dispatch_events (
    id VARCHAR(32) PRIMARY KEY,
    inquiry_id INTEGER NOT NULL REFERENCES inquiries(id),
    revision INTEGER NOT NULL,
    actor_user_id INTEGER NOT NULL REFERENCES users(id),
    recipient_user_id INTEGER REFERENCES users(id),
    event_type VARCHAR(32) NOT NULL,
    previous_status VARCHAR(32) NOT NULL,
    new_status VARCHAR(32) NOT NULL,
    reason TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(inquiry_id, revision)
);
CREATE INDEX IF NOT EXISTS intake_dispatch_events_inquiry ON intake_dispatch_events(inquiry_id, revision);
CREATE INDEX IF NOT EXISTS inquiries_dispatch_status ON inquiries(status, urgency, id);
CREATE INDEX IF NOT EXISTS inquiries_officer_status ON inquiries(assigned_user_id, status);
