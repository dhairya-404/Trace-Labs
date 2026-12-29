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

    /** Identify the current grant era without overwriting historic specialist decisions. */
    public static function specialistEpoch(int $case, int $uid): ?string
    {
        if (!StaffAccess::active($uid)) return null;
        $row=Database::fetch('SELECT i.user_id,cm.grant_version FROM investigations i
            LEFT JOIN case_members cm ON cm.investigation_id=i.id AND cm.user_id=?
                AND cm.revoked_at IS NULL AND cm.role=(SELECT role FROM users WHERE id=?)
            WHERE i.id=?',[$uid,$uid,$case]);
        if (!$row) return null;
        if ((int)$row['user_id']===$uid) return 'OWNER';
        return $row['grant_version']!==null ? 'GRANT:'.(int)$row['grant_version'] : null;
    }

    /** Trusted SQL aliases only. Blank legacy decisions remain current only for owners or first grants.
     * Regranting cannot revive them when provenance is uncertain. New rows carry exact grant epochs.
     */
    public static function specialistRecordPredicate(string $case='i',string $record='w'): string
    {
        return "(({$case}.user_id={$record}.user_id AND {$record}.snapshot IN ('','OWNER')) OR EXISTS(
            SELECT 1 FROM case_members epoch_cm JOIN users epoch_user ON epoch_user.id=epoch_cm.user_id AND epoch_user.role=epoch_cm.role
            WHERE epoch_cm.investigation_id={$case}.id AND epoch_cm.user_id={$record}.user_id AND epoch_cm.revoked_at IS NULL
            AND ({$record}.snapshot=('GRANT:' || CAST(epoch_cm.grant_version AS TEXT))
                OR ({$record}.snapshot='' AND epoch_cm.grant_version=1))))";
    }

    public static function latest(int $uid, string $kind): array
    {
        $epoch=in_array($kind,['responder','intel'],true) ? ' AND '.self::specialistRecordPredicate() : '';
        $rows = Database::fetchAll(
            'SELECT w.* FROM role_workflow_records w
              WHERE w.user_id = ? AND w.kind = ?
                AND (w.investigation_id IS NULL OR EXISTS
                  (SELECT 1 FROM investigations i WHERE i.id=w.investigation_id AND '.CaseAccess::predicate().$epoch.'))
                AND NOT EXISTS (SELECT 1 FROM role_workflow_records n
                  WHERE n.user_id=w.user_id AND n.kind=w.kind AND n.subject_id=w.subject_id AND n.revision>w.revision)',
            [$uid, $kind, $uid, $uid]
        );
        return array_column($rows, null, 'subject_id');
    }

    public static function caseReviews(int $case): array
    {
        $snapshot=self::caseSnapshot($case);
        $rows=Database::fetchAll("SELECT w.*,u.name FROM role_workflow_records w JOIN users u ON u.id=w.user_id AND u.role='Lead Examiner'
            JOIN investigations i ON i.id=w.investigation_id
            WHERE w.investigation_id=? AND w.kind='examiner' AND w.subject_id=i.id
            AND (i.user_id=w.user_id OR EXISTS(SELECT 1 FROM case_members cm
                WHERE cm.investigation_id=i.id AND cm.user_id=w.user_id AND cm.revoked_at IS NULL AND cm.role=u.role))
            AND NOT EXISTS(SELECT 1 FROM role_workflow_records n WHERE n.user_id=w.user_id AND n.kind=w.kind AND n.subject_id=w.subject_id AND n.revision>w.revision)
            ORDER BY w.created_at DESC, w.user_id",[$case]);
        $rows=array_values(array_filter($rows,static fn(array $r): bool => StaffAccess::active((int)$r['user_id'])));
        foreach ($rows as &$row) $row['stale']=!hash_equals($snapshot,$row['snapshot']);
        unset($row);
        return $rows;
    }

    /** Current specialist contributions only. Historic or revoked decisions remain stored but are not presented as current. */
    public static function caseContributions(int $id): array
    {
        return array_values(array_filter(Database::fetchAll("SELECT w.user_id,w.kind,w.subject_id,w.revision,w.state,w.note,w.created_at,u.name,
                CASE WHEN w.kind='responder' THEN f.rule_name ELSE en.value END AS subject
            FROM role_workflow_records w JOIN users u ON u.id=w.user_id
            JOIN investigations i ON i.id=w.investigation_id
            LEFT JOIN active_findings f ON w.kind='responder' AND f.id=w.subject_id AND f.investigation_id=i.id
            LEFT JOIN entities en ON w.kind='intel' AND en.id=w.subject_id AND en.investigation_id=i.id
            WHERE i.id=? AND ((w.kind='responder' AND u.role='Incident Responder' AND f.id IS NOT NULL)
                OR (w.kind='intel' AND u.role='Threat Intel Analyst' AND en.id IS NOT NULL))
            AND (i.user_id=w.user_id OR EXISTS(SELECT 1 FROM case_members cm
                WHERE cm.investigation_id=i.id AND cm.user_id=w.user_id AND cm.revoked_at IS NULL AND cm.role=u.role))
            AND ".self::specialistRecordPredicate()."
            AND NOT EXISTS(SELECT 1 FROM role_workflow_records n WHERE n.user_id=w.user_id AND n.kind=w.kind
                AND n.subject_id=w.subject_id AND n.revision>w.revision)
            ORDER BY w.kind,w.subject_id,w.user_id",[$id]),static fn(array $r): bool => StaffAccess::active((int)$r['user_id'])));
    }

    public static function caseSnapshot(int $id): string
    {
        $files = Database::fetchAll('SELECT id, sha256_hash FROM raw_files WHERE investigation_id=? ORDER BY id', [$id]);
        $runs = Database::fetchAll('SELECT id, family FROM analysis_runs WHERE investigation_id=? AND is_current=1 ORDER BY family', [$id]);
        $grants=Database::fetchAll('SELECT cm.user_id,cm.role,cm.grant_version FROM case_members cm
            JOIN users u ON u.id=cm.user_id AND u.role=cm.role
            WHERE cm.investigation_id=? AND cm.revoked_at IS NULL ORDER BY cm.user_id',[$id]);
        $grants=array_values(array_filter($grants,static fn(array $r): bool => StaffAccess::active((int)$r['user_id'])));
        return hash('sha256', json_encode([$files, $runs, $grants, self::caseContributions($id)], JSON_THROW_ON_ERROR));
    }

    public static function caseReady(int $id): bool
    {
        $events = Database::fetch('SELECT COUNT(*) AS n, MAX(id) AS last_id FROM events WHERE investigation_id=?',[$id]);
        if ((int)$events['n']===0) return false;
        $runs=Database::fetchAll('SELECT family,event_count,last_event_id FROM analysis_runs WHERE investigation_id=? AND is_current=1',[$id]);
        if (count($runs)!==2 || array_diff(['rules','score'],array_column($runs,'family'))) return false;
        foreach ($runs as $run) {
            if ((int)$run['event_count']!==(int)$events['n'] || (int)$run['last_event_id']!==(int)$events['last_id']) return false;
        }
        return true;
    }

    /** A final report belongs to the current reviewed version; only its approving examiner can export it. */
    public static function approval(int $id, ?int $examiner = null): ?array
    {
        if (!self::caseReady($id)) return null;
        foreach (self::caseReviews($id) as $review) {
            if (!$review['stale'] && $review['state']==='REVIEWED' && ($examiner===null || (int)$review['user_id']===$examiner)) {
                return $review;
            }
        }
        return null;
    }

    /** Caller holds the owned case lock (or the account lock for synthetic assessment). */
    public static function append(int $uid, ?int $case, string $kind, int $subject, string $state, string $note, string $snapshot = ''): void
    {
        if ($case!==null && in_array($kind,['responder','intel'],true)) {
            $snapshot=self::specialistEpoch($case,$uid) ?? throw new CaseAccessDenied('Specialist grant is no longer active.');
        }
        $last = Database::fetch('SELECT MAX(revision) AS revision FROM role_workflow_records WHERE user_id=? AND kind=? AND subject_id=?', [$uid, $kind, $subject]);
        Database::query('INSERT INTO role_workflow_records(user_id, investigation_id, kind, subject_id, revision, state, note, snapshot) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$uid, $case, $kind, $subject, ((int)($last['revision'] ?? 0)) + 1, $state, $note, $snapshot]);
    }
}
