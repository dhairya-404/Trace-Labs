<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Core\Database;

final class AnalysisRun
{
    /** Publish a complete snapshot, including zero findings, without destroying history. */
    public static function publish(int $id, string $engine, string $reason, array $events, array $findings, ?int $actorId = null): array
    {
        $db = Database::getConnection();
        $family = $engine === 'RULE_BASED' ? 'rules' : 'score';
        $run = bin2hex(random_bytes(16));
        $latest = $events ? max(array_column($events, 'id')) : 0;
        $db->beginTransaction();
        try {
            // Never hold this lock while the remote model is executing.
            Database::lockInvestigation($id);
            if ($actorId !== null) CaseAccess::assertWriter($id, $actorId);
            $snapshot = Database::fetch('SELECT COUNT(*) AS n, MAX(id) AS last_id FROM events WHERE investigation_id = ?', [$id]);
            if ((int)$snapshot['n'] !== count($events) || (int)$snapshot['last_id'] !== (int)$latest) {
                throw new \RuntimeException('Evidence changed during analysis. Rerun with the latest records.');
            }
            Database::query('UPDATE analysis_runs SET is_current = 0 WHERE investigation_id = ? AND family = ? AND is_current = 1', [$id, $family]);
            Database::query('INSERT INTO analysis_runs (id, investigation_id, family, engine, reason, event_count, last_event_id)
                             VALUES (?, ?, ?, ?, ?, ?, ?)', [$run, $id, $family, $engine, $reason, count($events), $latest]);
            $insert = $db->prepare('INSERT INTO findings
                (investigation_id, event_id, detection_source, rule_name, severity, plain_english_reason, ml_anomaly_score, run_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($findings as &$finding) {
                $insert->execute([$id, $finding['event_id'], $engine, $finding['rule_name'], $finding['severity'],
                    $finding['plain_english_reason'], $finding['ml_anomaly_score'] ?? 0, $run]);
                $finding['id'] = (int)$db->lastInsertId();
            }
            unset($finding);
            $db->commit();
            return $findings;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function scoring(int $id): array
    {
        $row = Database::fetch("SELECT engine, reason, event_count, completed_at FROM analysis_runs
            WHERE investigation_id = ? AND family = 'score' AND is_current = 1", [$id]);
        if (!$row) {
            $legacy = Database::fetch("SELECT id FROM active_findings WHERE investigation_id = ? AND detection_source = 'LEGACY_UNVERIFIED' LIMIT 1", [$id]);
            $row = ['engine' => $legacy ? 'LEGACY_UNVERIFIED' : 'NOT_SCORED', 'reason' => 'unverified', 'event_count' => 0, 'completed_at' => null];
        }
        $row['label'] = self::label($row['engine']);
        $row['event_count'] = (int)$row['event_count'];
        $row['validated'] = false;
        return $row;
    }

    public static function label(string $engine): string
    {
        return match ($engine) {
            'RULE_BASED' => 'Explainable rules',
            'ISOLATION_FOREST' => 'Isolation Forest (v1)',
            'CONTEXTUAL_IF_V2' => 'Contextual Isolation Forest (v2)',
            'HEURISTIC_PHP' => 'Heuristic fallback (PHP)',
            'HEURISTIC_PYTHON' => 'Heuristic fallback (Python)',
            'NOT_SCORED' => 'No scoring run',
            default => 'Historical score (engine unverified)',
        };
    }
}
