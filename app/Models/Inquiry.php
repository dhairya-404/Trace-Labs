<?php
declare(strict_types=1);

namespace Tracelabs\Models;

use Tracelabs\Core\Database;

class Inquiry
{
    public static function ensureTable(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        $driver = Database::getConnection()->getAttribute(\PDO::ATTR_DRIVER_NAME);
        // Cache only hosted PostgreSQL DDL, scoped to the actual database and migration version.
        $flagFile = sys_get_temp_dir() . '/.tl_inq_ready_v3_' . hash('sha256', (string)(getenv('DATABASE_URL') ?: getenv('POSTGRES_URL')));
        if ($driver === 'pgsql' && file_exists($flagFile)) {
            $ready = true;
            return;
        }
        if ($driver === 'pgsql') {
            Database::query(
                "CREATE TABLE IF NOT EXISTS inquiries (
                    id SERIAL PRIMARY KEY,
                    docket_code VARCHAR(32) NOT NULL UNIQUE,
                    company VARCHAR(160) NOT NULL,
                    contact_email VARCHAR(160) NOT NULL,
                    urgency VARCHAR(32) NOT NULL,
                    sources TEXT,
                    details TEXT,
                    status VARCHAR(32) NOT NULL DEFAULT 'NEW',
                    assigned_to VARCHAR(128) DEFAULT NULL,
                    assigned_user_id INTEGER DEFAULT NULL,
                    investigation_id INTEGER DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )"
            );
            Database::query("ALTER TABLE inquiries ADD COLUMN IF NOT EXISTS assigned_user_id INTEGER DEFAULT NULL");
            Database::query("ALTER TABLE inquiries ADD COLUMN IF NOT EXISTS investigation_id INTEGER DEFAULT NULL");
            $ready = true;
            @file_put_contents($flagFile, '1');
            return;
        }

        Database::query(
            "CREATE TABLE IF NOT EXISTS inquiries (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                docket_code VARCHAR(32) NOT NULL UNIQUE,
                company VARCHAR(160) NOT NULL,
                contact_email VARCHAR(160) NOT NULL,
                urgency VARCHAR(32) NOT NULL,
                sources TEXT,
                details TEXT,
                status VARCHAR(32) NOT NULL DEFAULT 'NEW',
                assigned_to VARCHAR(128) DEFAULT NULL,
                assigned_user_id INTEGER DEFAULT NULL,
                investigation_id INTEGER DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )"
        );
        $columns = array_column(Database::fetchAll("PRAGMA table_info(inquiries)"), 'name');
        if (!in_array('assigned_user_id', $columns, true)) {
            Database::query("ALTER TABLE inquiries ADD COLUMN assigned_user_id INTEGER DEFAULT NULL");
        }
        if (!in_array('investigation_id', $columns, true)) {
            Database::query("ALTER TABLE inquiries ADD COLUMN investigation_id INTEGER DEFAULT NULL");
        }
        $ready = true;
    }

    public static function create(array $data): array
    {
        self::ensureTable();
        $docketCode = '#INQ-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(6)));

        Database::query(
            "INSERT INTO inquiries (docket_code, company, contact_email, urgency, sources, details, status)
             VALUES (:docket_code, :company, :contact_email, :urgency, :sources, :details, 'NEW')",
            [
                'docket_code' => $docketCode,
                'company' => $data['company'],
                'contact_email' => $data['contact_email'],
                'urgency' => $data['urgency'],
                'sources' => $data['sources'],
                'details' => $data['details'],
            ]
        );

        $id = (int)Database::lastInsertId();
        return [
            'id' => $id,
            'docket_code' => $docketCode,
        ];
    }

    public static function all(?string $statusFilter = null): array
    {
        self::ensureTable();
        if ($statusFilter && in_array($statusFilter, ['NEW', 'IN_REVIEW', 'ASSIGNED', 'CLOSED'], true)) {
            return Database::fetchAll(
                "SELECT * FROM inquiries WHERE status = :status ORDER BY id DESC",
                ['status' => $statusFilter]
            );
        }
        return Database::fetchAll("SELECT * FROM inquiries ORDER BY id DESC");
    }

    public static function countsByStatus(): array
    {
        self::ensureTable();
        $rows = Database::fetchAll("SELECT status, COUNT(*) AS cnt FROM inquiries GROUP BY status");
        $counts = ['ALL' => 0, 'NEW' => 0, 'IN_REVIEW' => 0, 'ASSIGNED' => 0, 'CLOSED' => 0];
        foreach ($rows as $row) {
            $st = (string)$row['status'];
            $c = (int)$row['cnt'];
            if (isset($counts[$st])) {
                $counts[$st] = $c;
            }
            $counts['ALL'] += $c;
        }
        return $counts;
    }

    public static function updateStatus(int $id, string $status, ?string $assignedTo = null, ?int $assignedUserId = null, ?int $investigationId = null): void
    {
        self::ensureTable();
        if (!in_array($status, ['NEW', 'IN_REVIEW', 'ASSIGNED', 'CLOSED'], true)) {
            return;
        }
        Database::query(
            "UPDATE inquiries
             SET status = :status,
                 assigned_to = :assigned_to,
                 assigned_user_id = COALESCE(:assigned_user_id, assigned_user_id),
                 investigation_id = COALESCE(:investigation_id, investigation_id)
             WHERE id = :id",
            [
                'status' => $status,
                'assigned_to' => $assignedTo !== '' ? $assignedTo : null,
                'assigned_user_id' => $assignedUserId,
                'investigation_id' => $investigationId,
                'id' => $id,
            ]
        );
    }

    public static function forUser(int $userId): array
    {
        self::ensureTable();
        return Database::fetchAll(
            "SELECT * FROM inquiries WHERE assigned_user_id = :uid ORDER BY id DESC",
            ['uid' => $userId]
        );
    }
}
