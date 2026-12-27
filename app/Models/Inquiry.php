<?php
declare(strict_types=1);

namespace Tracelabs\Models;

use Tracelabs\Core\Database;

class Inquiry
{
    public static function create(array $data): array
    {
        $docketCode = '#INQ-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(6)));

        $insert = Database::query(
            "INSERT INTO inquiries (docket_code, company, contact_email, urgency, sources, details, status)
             VALUES (:docket_code, :company, :contact_email, :urgency, :sources, :details, 'NEW') RETURNING id",
            [
                'docket_code' => $docketCode,
                'company' => $data['company'],
                'contact_email' => $data['contact_email'],
                'urgency' => $data['urgency'],
                'sources' => $data['sources'],
                'details' => $data['details'],
            ]
        );

        $id = (int)$insert->fetchColumn();
        $insert->closeCursor();
        return [
            'id' => $id,
            'docket_code' => $docketCode,
        ];
    }

    public static function all(?string $statusFilter = null): array
    {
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

    /** Claim an open docket and create its workspace in one transaction. */
    public static function dispatch(int $id, array $user): int
    {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $claim = Database::query(
                "UPDATE inquiries SET assigned_to=?, assigned_user_id=?, status='ASSIGNED'
                 WHERE id=? AND assigned_user_id IS NULL AND investigation_id IS NULL
                 AND status IN ('NEW','IN_REVIEW') RETURNING docket_code, urgency, sources",
                [$user['name'], $user['id'], $id]
            );
            $row = $claim->fetch();
            $claim->closeCursor();
            if (!$row) {
                $db->rollBack();
                return self::conflictStatus($id);
            }
            // Contact details and intake notes stay in the restricted inbox, never the dossier.
            $workspace = Investigation::create([
                'user_id' => (int)$user['id'],
                'title' => $row['docket_code'] . ' — Intake investigation',
                'description' => 'Dispatched from Intake Desk (' . $row['urgency'] . '). Sources: ' . $row['sources'],
                'lead_analyst' => $user['name'],
            ]);
            Database::query('UPDATE inquiries SET investigation_id=? WHERE id=?', [$workspace, $id]);
            $db->commit();
            return 200;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    private static function conflictStatus(int $id): int
    {
        return Database::fetch('SELECT id FROM inquiries WHERE id=?', [$id]) ? 409 : 404;
    }

    public static function updateStatus(int $id, string $status): int
    {
        if (!in_array($status, ['NEW', 'IN_REVIEW', 'ASSIGNED', 'CLOSED'], true)) {
            return 422;
        }
        $where = match ($status) {
            'CLOSED' => '1=1',
            'ASSIGNED' => 'assigned_user_id IS NOT NULL AND investigation_id IS NOT NULL',
            default => 'assigned_user_id IS NULL AND investigation_id IS NULL',
        };
        $stmt = Database::query("UPDATE inquiries SET status = ? WHERE id = ? AND $where", [$status, $id]);
        return $stmt->rowCount() === 1 ? 200 : self::conflictStatus($id);
    }

    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            "SELECT * FROM inquiries WHERE assigned_user_id = :uid ORDER BY id DESC",
            ['uid' => $userId]
        );
    }
}
