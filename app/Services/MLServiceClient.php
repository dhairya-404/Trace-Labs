<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Core\Database;

final class MLServiceClient
{
    private const REMOTE_ENGINES = ['ISOLATION_FOREST', 'CONTEXTUAL_IF_V2', 'HEURISTIC_PYTHON'];
    private const MODEL_ENGINES = ['ISOLATION_FOREST', 'CONTEXTUAL_IF_V2'];
    private const HIGH_IMPACT = [
        'privilege_escalation', 'data_export', 'shadow_copy_delete', 'service_restart', 'file_download_bulk'
    ];

    public static function scoreInvestigation(int $investigationId, ?int $actorId = null): array
    {
        $events = Database::fetchAll(
            'SELECT id, timestamp, account, ip_address, action, status FROM events
             WHERE investigation_id = ? ORDER BY timestamp, id', [$investigationId]
        );
        if (!$events) {
            return ['status' => 'empty', 'service_mode' => 'No scoring run', 'total_analyzed' => 0, 'anomalies_flagged' => 0, 'scores' => []];
        }
        $endpoint = self::endpoint();
        $reason = $endpoint ? 'service_unavailable' : 'disabled_or_invalid_configuration';
        $response = null;
        if (count($events) > 10000) {
            $reason = 'local_batch_limit';
        } elseif ($endpoint && function_exists('curl_init')) {
            // The bundled function handles health and scoring at one path. Allow
            // for cold imports of the numerical libraries on the first request.
            $bundled = parse_url($endpoint, PHP_URL_PATH) === '/api/ml';
            $health = self::request($endpoint, $bundled ? '' : '/', null, $bundled ? 12000 : 750);
            if (($health['status'] ?? '') === 'online' && ($health['protocol'] ?? null) === 1
                && in_array($health['engine'] ?? '', self::REMOTE_ENGINES, true)) {
                $payload = self::payload($investigationId, $events);
                $response = self::request($endpoint, $bundled ? '' : '/api/score', $payload, $bundled ? 8000 : 4500);
                if (!self::valid($response, $investigationId, $events, $health['engine'])) {
                    $response = null;
                    $reason = 'invalid_or_unavailable_response';
                }
            }
        }
        $engine = $response['engine'] ?? 'HEURISTIC_PHP';
        $scores = $response['results'] ?? array_map(self::heuristic(...), $events);
        if ($response) {
            $reason = in_array($engine, self::MODEL_ENGINES, true) ? 'model_available' : 'model_unavailable';
        }
        $label = AnalysisRun::label($engine);
        $findings = [];
        foreach ($scores as $score) {
            if ($score['is_anomaly']) {
                $findings[] = [
                    'event_id' => $score['event_id'],
                    'rule_name' => $label . ' — review signal',
                    'severity' => 'HIGH',
                    'plain_english_reason' => $score['plain_english_signal'],
                    'ml_anomaly_score' => $score['anomaly_score'],
                ];
            }
        }
        AnalysisRun::publish($investigationId, $engine, $reason, $events, $findings, $actorId);
        return [
            'status' => in_array($engine, self::MODEL_ENGINES, true) ? 'success' : 'fallback',
            'engine' => $engine,
            'service_mode' => $label,
            'reason' => $reason,
            'total_analyzed' => count($scores),
            'anomalies_flagged' => count($findings),
            'scores' => $scores,
        ];
    }

    public static function getEvaluationReport(): array
    {
        return ['validated' => false, 'academic_validation_metrics' => null];
    }

    /** Only operators can supply an origin. Remote scoring requires authenticated HTTPS. */
    private static function endpoint(): ?string
    {
        $url = getenv('TRACELAB_ML_URL');
        if ($url === false) {
            $url = !getenv('VERCEL') && !getenv('VERCEL_URL') && in_array(getenv('APP_ENV') ?: 'development', ['development', 'test'], true)
                ? 'http://127.0.0.1:8001' : '';
        }
        $url = rtrim($url, '/');
        $parts = parse_url($url);
        if (!$parts || !filter_var($url, FILTER_VALIDATE_URL) || array_diff(array_keys($parts), ['scheme', 'host', 'port', 'path'])
            || !in_array($parts['path'] ?? '', ['', '/api/ml'], true)
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return null;
        }
        $token = (string)getenv('TRACELAB_ML_TOKEN');
        if ($token !== '' && !preg_match('/^[\x21-\x7e]{32,512}$/D', $token)) {
            return null;
        }
        if (!in_array($parts['host'] ?? '', ['127.0.0.1', 'localhost', '[::1]'], true)
            && ($parts['scheme'] !== 'https' || $token === '')) {
            return null;
        }
        return $url;
    }

    /** Bounded request, no redirects, no raw network errors in findings. */
    private static function request(string $url, string $path, ?array $payload, int $timeoutMs): ?array
    {
        $headers = ['Accept: application/json', 'Content-Type: application/json'];
        if ($payload !== null && ($token = getenv('TRACELAB_ML_TOKEN'))) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        $handle = curl_init($url . $path);
        if (!$handle) {
            return null;
        }
        $body = '';
        curl_setopt_array($handle, [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT_MS => min($timeoutMs, 2000),
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > 6 * 1024 * 1024) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if ($payload !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }
        if (!curl_exec($handle) || curl_getinfo($handle, CURLINFO_HTTP_CODE) !== 200) {
            return null;
        }
        $data = json_decode($body, true, 16);
        return is_array($data) ? $data : null;
    }

    /** Frequency features only require equality within this batch, never actual names or addresses. */
    private static function payload(int $id, array $events): array
    {
        $accounts = $addresses = [];
        $rows = [];
        foreach ($events as $event) {
            $accounts[$event['account']] ??= 'a' . count($accounts);
            $addresses[$event['ip_address']] ??= 's' . count($addresses);
            $rows[] = [
                'id' => (int)$event['id'],
                'timestamp' => $event['timestamp'],
                'action' => $event['action'],
                'status' => $event['status'],
                'account' => in_array(strtolower(trim((string)$event['account'])), ['', '-', 'unknown', 'anonymous', 'unassigned'], true)
                    ? '' : $accounts[$event['account']],
                'ip_address' => in_array(strtolower(trim((string)$event['ip_address'])), ['', '-', 'unknown', 'unassigned', '0.0.0.0', '::'], true)
                    ? '' : $addresses[$event['ip_address']],
            ];
        }
        return ['investigation_id' => $id, 'events' => $rows];
    }

    private static function valid(?array $data, int $id, array $events, string $engine): bool
    {
        $results = $data['results'] ?? null;
        if (($data['engine'] ?? null) !== $engine || ($data['investigation_id'] ?? null) !== $id
            || !is_array($results) || !array_is_list($results) || count($results) !== count($events)
            || ($data['total_events_analyzed'] ?? null) !== count($events)) {
            return false;
        }
        $remaining = array_fill_keys(array_column($events, 'id'), true);
        $flags = 0;
        foreach ($results as $result) {
            $event = $result['event_id'] ?? null;
            $score = $result['anomaly_score'] ?? null;
            $signal = $result['plain_english_signal'] ?? null;
            if (!is_int($event) || !isset($remaining[$event]) || !is_bool($result['is_anomaly'] ?? null)
                || !(is_float($score) || is_int($score)) || !is_finite((float)$score) || $score < 0 || $score > 1
                || !is_string($signal) || trim($signal) === '' || strlen($signal) > 1024 || str_contains($signal, "\0")) {
                return false;
            }
            unset($remaining[$event]);
            $flags += (int)$result['is_anomaly'];
        }
        return !$remaining && ($data['anomalies_detected'] ?? null) === $flags;
    }

    private static function heuristic(array $event): array
    {
        $hour = (int)substr($event['timestamp'], 11, 2);
        $score = 0.15;
        $reasons = [];
        if ($hour >= 21 || $hour < 6) {
            $score += 0.35;
            $reasons[] = sprintf('Off-hours activity (%02d:00 UTC)', $hour);
        }
        if (in_array(strtolower($event['status']), ['failed', 'failure', 'fail', 'denied', 'deny', 'blocked', 'error'], true)) {
            $score += 0.25;
            $reasons[] = 'Failure or denial status';
        }
        if (in_array(strtolower($event['action']), self::HIGH_IMPACT, true)) {
            $score += 0.40;
            $reasons[] = 'High-impact operation';
        }
        return [
            'event_id' => (int)$event['id'],
            'anomaly_score' => round(min(0.98, $score), 3),
            'is_anomaly' => $score >= 0.70,
            'plain_english_signal' => implode('; ', $reasons) ?: 'Below review threshold',
        ];
    }
}
