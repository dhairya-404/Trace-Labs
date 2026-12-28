<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Core\Database;

final class RoleWorkflow
{
    public const OPTIONS = [
        'examiner' => ['NEEDS_REVIEW' => 'Needs review', 'REVISIONS' => 'Revisions requested', 'REVIEWED' => 'Reviewed'],
        'responder' => ['OPEN' => 'Open', 'ESCALATED' => 'Escalate for review', 'BENIGN' => 'Likely benign', 'REVIEWED' => 'Reviewed'],
        'intel' => ['WATCH' => 'Watchlist', 'INVESTIGATE' => 'Investigate', 'CLEARED' => 'Cleared from watchlist'],
    ];

    public static function latest(int $uid, string $kind): array
    {
        $rows = Database::fetchAll(
            'SELECT w.* FROM role_workflow_records w
              WHERE w.user_id = ? AND w.kind = ?
                AND (w.investigation_id IS NULL OR EXISTS
                  (SELECT 1 FROM investigations i WHERE i.id=w.investigation_id AND i.user_id=w.user_id))
                AND NOT EXISTS (SELECT 1 FROM role_workflow_records n
                  WHERE n.user_id=w.user_id AND n.kind=w.kind AND n.subject_id=w.subject_id AND n.revision>w.revision)',
            [$uid, $kind]
        );
        return array_column($rows, null, 'subject_id');
    }

    public static function caseSnapshot(int $id): string
    {
        $files = Database::fetchAll('SELECT id, sha256_hash FROM raw_files WHERE investigation_id=? ORDER BY id', [$id]);
        $runs = Database::fetchAll('SELECT id, family FROM analysis_runs WHERE investigation_id=? AND is_current=1 ORDER BY family', [$id]);
        return hash('sha256', json_encode([$files, $runs], JSON_THROW_ON_ERROR));
    }

    /** Caller holds the owned case lock (or the account lock for synthetic assessment). */
    public static function append(int $uid, ?int $case, string $kind, int $subject, string $state, string $note, string $snapshot = ''): void
    {
        $last = Database::fetch('SELECT MAX(revision) AS revision FROM role_workflow_records WHERE user_id=? AND kind=? AND subject_id=?', [$uid, $kind, $subject]);
        Database::query('INSERT INTO role_workflow_records(user_id, investigation_id, kind, subject_id, revision, state, note, snapshot) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$uid, $case, $kind, $subject, ((int)($last['revision'] ?? 0)) + 1, $state, $note, $snapshot]);
    }
}
