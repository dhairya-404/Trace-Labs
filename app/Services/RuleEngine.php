<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Core\Database;

class RuleEngine
{
    /**
     * Run all explainable detection rules on an investigation's events
     */
    public static function analyze(int $investigationId, ?int $actorId = null): array
    {
        $events = Database::fetchAll(
            "SELECT id, timestamp, account, ip_address, device_id, action, status, details FROM events WHERE investigation_id = :inv_id ORDER BY timestamp, id",
            ['inv_id' => $investigationId]
        );

        $findings = [];

        // Run Rule 1: Brute Force / Credential Stuffing
        $findings = array_merge($findings, self::checkBruteForce($events));

        // Run Rule 2: Off-Hours Sensitive Operation
        $findings = array_merge($findings, self::checkOffHoursSensitiveOps($events));

        // Run Rule 3: Destructive Persistence & Anti-Forensics
        $findings = array_merge($findings, self::checkDestructiveActivity($events));

        return AnalysisRun::publish($investigationId, 'RULE_BASED', 'rules_v2', $events, $findings, $actorId);
    }

    /** Three or more failed authentications in the two minutes before a successful login. */
    private static function checkBruteForce(array $events): array
    {
        $findings = $failures = [];
        foreach ($events as $event) {
            $account = (string)$event['account'];
            if (in_array(strtolower($account), ['', '-', 'anonymous', 'unknown'], true)) {
                continue;
            }
            if (!in_array($event['action'], ['login', 'login_failed', 'login_success', 'authentication', 'logon'], true)) {
                continue;
            }
            $ts = (float)(new \DateTimeImmutable($event['timestamp'], new \DateTimeZone('UTC')))->format('U.u');
            if ($event['action'] === 'login_failed' || in_array($event['status'], ['failed', 'failure', 'fail', 'denied'], true)) {
                $failures[$account][] = $ts;
            } elseif ($event['status'] === 'success' && isset($failures[$account])) {
                $n = count(array_filter($failures[$account], static fn(float $t): bool => $t >= $ts - 120));
                unset($failures[$account]);
                if ($n >= 3) {
                    $findings[] = self::finding($event, 'RULE-01: Possible brute force [MITRE T1110]', 'CRITICAL',
                        "Account '{$account}' had {$n} failed authentications within 120 seconds before a successful login. Verify the sources and user activity.");
                }
            }
        }
        return $findings;
    }

    private static function checkOffHoursSensitiveOps(array $events): array
    {
        $findings = [];
        foreach ($events as $event) {
            $hour = (int)substr($event['timestamp'], 11, 2);
            if ($hour >= 6 && $hour < 21) {
                continue;
            }
            $sensitive = in_array($event['action'], ['privilege_escalation', 'data_export', 'shadow_copy_delete', 'service_restart', 'audit_log_cleared'], true);
            $ip = (string)$event['ip_address'];
            $external = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                && !str_starts_with(strtolower($ip), '::ffff:');
            if ($sensitive || $external) {
                $context = $external ? "non-private source {$ip}" : 'sensitive operation';
                $findings[] = self::finding($event, 'RULE-02: Off-hours activity [MITRE T1078]', $sensitive ? 'HIGH' : 'MEDIUM',
                    "Review {$event['action']} by '{$event['account']}' at {$event['timestamp']} UTC ({$context}). Window: 21:00 to 06:00 UTC, end excluded.");
            }
        }
        return $findings;
    }

    private static function checkDestructiveActivity(array $events): array
    {
        $findings = [];
        foreach ($events as $event) {
            $action = $event['action'];
            $details = (string)$event['details'];
            if ($action === 'shadow_copy_delete' || preg_match('/\bvssadmin(?:\.exe)?\s+delete\s+shadows\b/i', $details)) {
                $findings[] = self::finding($event, 'RULE-03: Shadow copy deletion signal [MITRE T1490]', 'CRITICAL',
                    "Review the shadow copy deletion activity on '{$event['device_id']}'. Check the outcome and maintenance records.");
            } elseif ($action === 'audit_log_cleared') {
                $findings[] = self::finding($event, 'RULE-03: Audit log cleared [MITRE T1070.001]', 'HIGH',
                    "Check whether clearing the Windows audit log on '{$event['device_id']}' was authorized.");
            } elseif ($action === 'data_export' && (preg_match('/\bbulk\b|\b\d+(?:\.\d+)?\s*(?:GB|TB)\b/i', $details)
                || (preg_match('/Outbound traffic: (\d+) bytes/', $details, $match) && (float)$match[1] >= 100000000))) {
                $findings[] = self::finding($event, 'RULE-03: Bulk export indicator [MITRE T1041]', 'HIGH',
                    "Review the reported export by '{$event['account']}' and verify its destination and authorization.");
            }
        }
        return $findings;
    }

    private static function finding(array $event, string $rule, string $severity, string $reason): array
    {
        return [
            'event_id' => (int)$event['id'],
            'rule_name' => $rule,
            'severity' => $severity,
            'plain_english_reason' => $reason,
        ];
    }

    /**
     * Group repeated findings by rule + severity to reduce analyst alert fatigue.
     */
    public static function groupFindings(array $findings): array
    {
        $groups = [];
        foreach ($findings as $f) {
            $key = ($f['rule_name'] ?? 'UNKNOWN') . '|' . ($f['severity'] ?? 'INFO');
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'rule_name' => $f['rule_name'] ?? 'UNKNOWN',
                    'severity' => $f['severity'] ?? 'INFO',
                    'occurrence_count' => 0,
                    'event_ids' => [],
                    'sample_reason' => $f['plain_english_reason'] ?? '',
                ];
            }
            $groups[$key]['occurrence_count']++;
            if (isset($f['event_id'])) {
                $groups[$key]['event_ids'][] = (int)$f['event_id'];
            }
        }
        return array_values($groups);
    }
}
