<?php
declare(strict_types=1);

namespace Tracelabs\Models;

use Tracelabs\Core\Database;
use Tracelabs\Services\DispatchPolicy;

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

    public static function queue(?string $status, ?string $urgency, string $search, int $page): array
    {
        $where = [];
        $params = [];
        if ($status !== null) { $where[] = 'i.status = ?'; $params[] = $status; }
        if ($urgency !== null) { $where[] = 'i.urgency = ?'; $params[] = $urgency; }
        if ($search !== '') {
            $where[] = "(LOWER(i.docket_code) LIKE ? OR LOWER(i.company) LIKE ? OR LOWER(i.contact_email) LIKE ?)";
            $term = '%' . mb_strtolower($search) . '%';
            array_push($params, $term, $term, $term);
        }
        $predicate = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int)Database::fetch("SELECT COUNT(*) AS total FROM inquiries i" . $predicate, $params)['total'];
        $pages = max(1, (int)ceil($total / 10));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * 10;
        // Offset/limit are bounded integers, never supplied directly by the request.
        $items = Database::fetchAll("SELECT i.*,
            (SELECT u.name FROM intake_dispatch_events e JOIN users u ON u.id=e.actor_user_id
             WHERE e.inquiry_id=i.id AND e.event_type='DISPATCH' ORDER BY e.revision DESC LIMIT 1) AS dispatched_by,
            (SELECT e.created_at FROM intake_dispatch_events e WHERE e.inquiry_id=i.id AND e.event_type='DISPATCH'
             ORDER BY e.revision DESC LIMIT 1) AS dispatched_at
            FROM inquiries i" . $predicate .
            " ORDER BY CASE i.status WHEN 'NEW' THEN 0 WHEN 'IN_REVIEW' THEN 1 WHEN 'ASSIGNED' THEN 2 ELSE 3 END,
              CASE i.urgency WHEN 'critical' THEN 0 WHEN 'insider' THEN 1 WHEN 'support' THEN 2 WHEN 'enterprise' THEN 3 ELSE 4 END,
              i.created_at ASC, i.id ASC LIMIT 10 OFFSET " . $offset, $params);
        return compact('items', 'total', 'pages', 'page');
    }

    public static function officers(): array
    {
        $users = array_values(array_filter(User::getAllPublic(), [User::class, 'isDispatchOfficer']));
        $loads = Database::fetchAll("SELECT assigned_user_id, COUNT(*) AS total FROM inquiries WHERE status='ASSIGNED' GROUP BY assigned_user_id");
        $counts = array_column($loads, 'total', 'assigned_user_id');
        foreach ($users as &$user) $user['active_dockets'] = (int)($counts[$user['id']] ?? 0);
        unset($user);
        return $users;
    }

    public static function history(int $id): array
    {
        return Database::fetchAll("SELECT e.*, a.name AS actor_name, r.name AS recipient_name
            FROM intake_dispatch_events e JOIN users a ON a.id=e.actor_user_id
            LEFT JOIN users r ON r.id=e.recipient_user_id WHERE e.inquiry_id=? ORDER BY e.revision DESC", [$id]);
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

    private static function record(int $id, int $actor, ?int $recipient, string $type, string $previous, string $next, string $reason): void
    {
        $revision = (int)Database::fetch('SELECT COALESCE(MAX(revision),0) AS last FROM intake_dispatch_events WHERE inquiry_id=?', [$id])['last'] + 1;
        Database::query("INSERT INTO intake_dispatch_events
             (id,inquiry_id,revision,actor_user_id,recipient_user_id,event_type,previous_status,new_status,reason)
             VALUES (?,?,?,?,?,?,?,?,?)", [bin2hex(random_bytes(16)), $id, $revision, $actor, $recipient, $type, $previous, $next, $reason]);
    }

    /** Serialize the status read and write on both supported drivers. */
    private static function lockDocket(int $id): ?array
    {
        $db = Database::getConnection();
        \Tracelabs\Services\StaffAccess::lockChanges();
        if ($db->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'pgsql') {
            return Database::fetch('SELECT * FROM inquiries WHERE id=? FOR UPDATE', [$id]);
        }
        Database::query('UPDATE inquiries SET status=status WHERE id=?', [$id]);
        return Database::fetch('SELECT * FROM inquiries WHERE id=?', [$id]);
    }

    /** Claim an open docket, create its workspace and record the dispatcher atomically. */
    public static function dispatch(int $id, int $actor, int $recipient, string $brief): int
    {
        if (!User::canAccessIntake($actor)) return 403;
        if ($actor === $recipient || trim($brief) === '' || mb_strlen($brief) > 1000) return 422;
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $row = self::lockDocket($id);
            if (!User::canAccessIntake($actor)) { $db->rollBack(); return 403; }
            if (!$row || $row['assigned_user_id'] !== null || $row['investigation_id'] !== null
                || !in_array($row['status'], ['NEW','IN_REVIEW'], true)) {
                $db->rollBack();
                return $row ? 409 : 404;
            }
            $user = User::findPublicById($recipient);
            if (!$user || !DispatchPolicy::permits($row['urgency'], $user)) {
                $db->rollBack();
                return 422;
            }
            // The dispatcher supplies a deliberate, limited task brief. Client email,
            // organization and unreviewed inquiry narrative stay in the restricted inbox.
            $workspace = Investigation::create([
                'user_id' => $recipient,
                'title' => $row['docket_code'] . ' — Intake investigation',
                'description' => 'Dispatched from Intake Desk (' . $row['urgency'] . '). Sources: ' . $row['sources'] . "\nTask: " . $brief,
                'lead_analyst' => $user['name'],
            ]);
            Database::query("UPDATE inquiries SET assigned_to=?, assigned_user_id=?, investigation_id=?, status='ASSIGNED' WHERE id=?",
                [$user['name'], $recipient, $workspace, $id]);
            self::record($id, $actor, $recipient, 'DISPATCH', $row['status'], 'ASSIGNED', $brief);
            $db->commit();
            return 200;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function updateStatus(int $id, string $status, int $actor): int
    {
        if (!User::canAccessIntake($actor)) return 403;
        if (!in_array($status, ['NEW', 'IN_REVIEW', 'ASSIGNED', 'CLOSED'], true)) return 422;
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $row = self::lockDocket($id);
            if (!User::canAccessIntake($actor)) { $db->rollBack(); return 403; }
            if (!$row) { $db->rollBack(); return 404; }
            $old = $row['status'];
            if ($status === $old) { $db->commit(); return 200; }
            $allowed = match ($old) {
                'NEW', 'IN_REVIEW' => ['NEW','IN_REVIEW','CLOSED'],
                'ASSIGNED' => ['CLOSED'],
                default => [],
            };
            if (!in_array($status, $allowed, true)) { $db->rollBack(); return 409; }
            Database::query('UPDATE inquiries SET status=? WHERE id=?', [$status, $id]);
            self::record($id, $actor, $row['assigned_user_id'] === null ? null : (int)$row['assigned_user_id'], 'STATUS', $old, $status, 'Dispatcher status update');
            $db->commit();
            return 200;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function activeCountForUser(int $userId): int
    {
        return (int)Database::fetch("SELECT COUNT(*) AS total FROM inquiries q JOIN investigations i ON i.id=q.investigation_id AND i.user_id=q.assigned_user_id WHERE q.assigned_user_id=? AND q.status='ASSIGNED'", [$userId])['total'];
    }

    /** Never select client contact information or original intake notes for officers. */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            "SELECT q.id,q.docket_code,q.urgency,q.sources,q.status,q.investigation_id,q.created_at,
                    i.description AS task_brief
             FROM inquiries q JOIN investigations i ON i.id=q.investigation_id AND i.user_id=q.assigned_user_id
             WHERE q.assigned_user_id=:uid ORDER BY q.id DESC", ['uid' => $userId]);
    }
}
