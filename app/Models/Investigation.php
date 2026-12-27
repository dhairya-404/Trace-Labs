<?php
declare(strict_types=1);

namespace Tracelabs\Models;

use Tracelabs\Core\Database;

class Investigation
{
    public static function getAll(?int $userId = null): array
    {
        $where = $userId !== null ? "WHERE i.user_id = :user_id" : "";
        $sql = "SELECT i.*, 
                (SELECT COUNT(*) FROM raw_files WHERE investigation_id = i.id) as file_count,
                (SELECT COUNT(*) FROM events WHERE investigation_id = i.id) as event_count,
                (SELECT COUNT(*) FROM entities WHERE investigation_id = i.id) as entity_count,
                (SELECT COUNT(*) FROM active_findings WHERE investigation_id = i.id) as finding_count
                FROM investigations i {$where} ORDER BY i.created_at DESC";
        return $userId !== null ? Database::fetchAll($sql, ['user_id' => $userId]) : Database::fetchAll($sql);
    }

    public static function findById(int $id): ?array
    {
        $sql = "SELECT i.*, 
                (SELECT COUNT(*) FROM raw_files WHERE investigation_id = i.id) as file_count,
                (SELECT COUNT(*) FROM events WHERE investigation_id = i.id) as event_count,
                (SELECT COUNT(*) FROM entities WHERE investigation_id = i.id) as entity_count,
                (SELECT COUNT(*) FROM active_findings WHERE investigation_id = i.id) as finding_count
                FROM investigations i WHERE i.id = :id";
        return Database::fetch($sql, ['id' => $id]);
    }

    public static function findByIdForUser(int $id, int $userId): ?array
    {
        $sql = "SELECT i.*, 
                (SELECT COUNT(*) FROM raw_files WHERE investigation_id = i.id) as file_count,
                (SELECT COUNT(*) FROM events WHERE investigation_id = i.id) as event_count,
                (SELECT COUNT(*) FROM entities WHERE investigation_id = i.id) as entity_count,
                (SELECT COUNT(*) FROM active_findings WHERE investigation_id = i.id) as finding_count
                FROM investigations i WHERE i.id = :id AND i.user_id = :user_id";
        return Database::fetch($sql, ['id' => $id, 'user_id' => $userId]);
    }

    public static function create(array $data): int
    {
        $sql = "INSERT INTO investigations (user_id, title, description, lead_analyst, status, created_at, updated_at)
                VALUES (:user_id, :title, :description, :lead_analyst, :status, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
        Database::query($sql, [
            'user_id' => (int)($data['user_id'] ?? 1),
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'lead_analyst' => $data['lead_analyst'] ?? 'Lead Investigator',
            'status' => $data['status'] ?? 'Active'
        ]);
        return (int)Database::lastInsertId();
    }

    /**
     * Initialize an isolated, ready-to-use Detective's Desk for a newly registered or desk-less user.
     */
    public static function ensurePersonalDeskForUser(int $userId, string $userName): int
    {
        $existing = Database::fetch(
            "SELECT id FROM investigations WHERE user_id = :user_id ORDER BY id ASC LIMIT 1",
            ['user_id' => $userId]
        );
        if ($existing) {
            return (int)$existing['id'];
        }

        return self::create([
            'user_id' => $userId,
            'title' => "{$userName}'s Detective's Desk",
            'description' => 'Isolated personal forensic workspace ready for CSV/JSON evidence intake, timeline reconstruction, entity graph correlation, and anomaly detection.',
            'lead_analyst' => $userName,
            'status' => 'Active'
        ]);
    }

    public static function getFiles(int $investigationId): array
    {
        return Database::fetchAll(
            "SELECT * FROM raw_files WHERE investigation_id = :inv_id ORDER BY uploaded_at DESC",
            ['inv_id' => $investigationId]
        );
    }

    public static function getFindings(int $investigationId): array
    {
        $sql = "SELECT f.*, e.timestamp, e.account, e.ip_address, e.device_id, e.action, e.raw_line_number, rf.file_format, rf.filename, rf.sha256_hash
                FROM active_findings f
                JOIN events e ON f.event_id = e.id AND f.investigation_id = e.investigation_id
                JOIN raw_files rf ON e.file_id = rf.id AND e.investigation_id = rf.investigation_id
                WHERE f.investigation_id = :inv_id
                ORDER BY f.severity = 'CRITICAL' DESC, f.severity = 'HIGH' DESC, e.timestamp, e.id, f.id";
        return Database::fetchAll($sql, ['inv_id' => $investigationId]);
    }
}
