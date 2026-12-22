-- TraceLab PostgreSQL Seed Data (Neon / Vercel)
-- Default DFIR team accounts & initial investigation workspace

INSERT INTO users (id, name, email, password_hash, role)
VALUES (1, 'Lead Investigator', 'analyst@tracelab.local', '$2y$10$wNqvP8RkW8xR9f7Uj9iS0e0jYn0qZ9R1yY3v5B4o6F2a0E1m5p0eK', 'Lead Examiner')
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (id, name, email, password_hash, role)
VALUES (2, 'Alex Rivera', 'responder@tracelab.local', '$2y$10$3Yq9hJbK6k8K9v4z1b4o0O2w9n1rZ8Y2u3v4B5o6F1a0E2m4p1eL', 'Incident Responder')
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (id, name, email, password_hash, role)
VALUES (3, 'Dr. Maya Lin', 'intel@tracelab.local', '$2y$10$8Xp8hIbJ5j7J8u3y0a3n9N1v8m0qY7X1t2u3A4n5E0z9D1l3o0dK', 'Threat Intel Analyst')
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (id, name, email, password_hash, role)
VALUES (4, 'Sarah Sterling, Esq.', 'auditor@tracelab.local', '$2y$10$7Wo7gHaI4i6I7t2x9z2m8M0u7l9pX6W0s1t2Z3m4D9y8C0k2n9cJ', 'Legal Auditor')
ON CONFLICT (email) DO NOTHING;

SELECT setval(pg_get_serial_sequence('users', 'id'), COALESCE((SELECT MAX(id) FROM users), 1), true);

INSERT INTO investigations (id, user_id, title, description, lead_analyst, status)
VALUES (
    1,
    1,
    'Incident Alpha: Credential Stuffing & Exfiltration',
    'Multi-source log triage investigating unauthorized remote access, lateral movement, and outbound sensitive data transfer.',
    'Lead Investigator',
    'Active'
)
ON CONFLICT (id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('investigations', 'id'), COALESCE((SELECT MAX(id) FROM investigations), 1), true);
