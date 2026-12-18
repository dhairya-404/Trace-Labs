<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Core\Database;

class LogNormalizer
{
    /**
     * Process an uploaded file, calculate SHA-256 hash, normalize records,
     * populate events, and extract entity relationships.
     */
    public static function process(int $investigationId, string $filePath, string $originalFilename): array
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("Uploaded file not found at {$filePath}");
        }

        $fileContent = file_get_contents($filePath);
        $sha256 = hash('sha256', $fileContent);
        $fileSize = filesize($filePath);
        $extension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));

        // 1. Parse & validate records before registering file in Evidence Manifest
        $parsedRecords = [];
        if (in_array($extension, ['json', 'jsonl', 'ndjson'], true)) {
            $parsedRecords = self::parseJson($fileContent);
            if (empty($parsedRecords)) {
                throw new \RuntimeException("Malformed or empty JSON/NDJSON file '{$originalFilename}'. Expected a JSON array, CloudTrail Records object, or newline-delimited JSON events.");
            }
        } elseif ($extension === 'xml') {
            $parsedRecords = self::parseWindowsXml($fileContent);
            if (empty($parsedRecords)) {
                throw new \RuntimeException("No Windows Event records found in XML file '{$originalFilename}'.");
            }
        } elseif (in_array($extension, ['log', 'txt', 'syslog'], true)) {
            $parsedRecords = self::parseTextLog($fileContent);
            if (empty($parsedRecords)) {
                throw new \RuntimeException("No recognizable syslog, SSH, firewall, or web access log lines found in '{$originalFilename}'.");
            }
        } else {
            $parsedRecords = self::parseCsv($filePath);
        }

        // 2. Register raw file record
        $fileId = self::registerRawFile($investigationId, $originalFilename, $extension, $sha256, $fileSize);

        // 3. Normalize each record into unified event schema
        $normalizedEvents = [];
        $lineNumber = 1;

        foreach ($parsedRecords as $record) {
            $norm = self::normalizeSingleRecord($record);
            $norm['investigation_id'] = $investigationId;
            $norm['file_id'] = $fileId;
            $norm['raw_line_number'] = $lineNumber++;
            $norm['raw_data_json'] = json_encode($record, JSON_UNESCAPED_SLASHES);

            $eventId = self::insertEvent($norm);
            $norm['id'] = $eventId;
            $normalizedEvents[] = $norm;

            // 4. Extract Entities & Build Entity Graph Links
            self::extractEntitiesAndLinks($investigationId, $eventId, $norm);
        }

        // Update raw_file count
        Database::query("UPDATE raw_files SET raw_event_count = :count WHERE id = :id", [
            'count' => count($normalizedEvents),
            'id' => $fileId
        ]);

        return [
            'file_id' => $fileId,
            'filename' => $originalFilename,
            'sha256_hash' => $sha256,
            'total_events' => count($normalizedEvents),
            'events' => $normalizedEvents
        ];
    }

    private static function registerRawFile(int $invId, string $filename, string $format, string $sha256, int $size): int
    {
        $sql = "INSERT INTO raw_files (investigation_id, filename, file_format, sha256_hash, file_size, uploaded_at)
                VALUES (:inv_id, :filename, :format, :sha256, :size, CURRENT_TIMESTAMP)";
        Database::query($sql, [
            'inv_id' => $invId,
            'filename' => $filename,
            'format' => strtoupper($format),
            'sha256' => $sha256,
            'size' => $size
        ]);
        return (int)Database::lastInsertId();
    }

    private static function parseCsv(string $filePath): array
    {
        $rows = [];
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException('Unable to read uploaded CSV file.');
        }

        $headers = fgetcsv($handle);
        if (!$headers || count(array_filter($headers, fn($h) => trim((string)$h) !== '')) === 0) {
            fclose($handle);
            throw new \RuntimeException('The uploaded CSV file is empty or missing a header row. Expected columns: timestamp, account, ip_address, device_id, action, status, details.');
        }

        // Clean header strings (strip BOM / non-ASCII control chars)
        $headers = array_map(fn($h) => strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', (string)$h))), $headers);

        $hasTimestamp = count(array_intersect($headers, ['timestamp', 'time', 'datetime', 'date'])) > 0;
        $hasForensicSignal = count(array_intersect($headers, [
            'account', 'user', 'username', 'user_name', 'src_user',
            'ip_address', 'ip', 'src_ip', 'client_ip', 'source_ip',
            'action', 'event', 'event_type', 'activity'
        ])) > 0;

        if (!$hasTimestamp || !$hasForensicSignal) {
            fclose($handle);
            throw new \RuntimeException(
                'Unrecognized CSV schema. TraceLab requires a timestamp column (timestamp/time/datetime) and at least one activity column (account, ip_address, action). Found headers: ' . implode(', ', $headers)
            );
        }

        $malformedCount = 0;
        while (($data = fgetcsv($handle)) !== false) {
            // Skip completely blank lines
            if ($data === [null] || (count($data) === 1 && trim((string)$data[0]) === '')) {
                continue;
            }
            if (count($data) === count($headers)) {
                $rows[] = array_combine($headers, $data);
            } else {
                $malformedCount++;
            }
        }
        fclose($handle);

        if (empty($rows)) {
            $detail = $malformedCount > 0 ? " ({$malformedCount} row(s) had mismatched column counts)" : '';
            throw new \RuntimeException("No valid event rows were found in the CSV file{$detail}. Please verify the delimiter is a comma and each row matches the header columns.");
        }

        return $rows;
    }

    private static function parseJson(string $content): array
    {
        $data = json_decode($content, true);
        if (is_array($data)) {
            // AWS CloudTrail {"Records": [...]}
            if (isset($data['Records']) && is_array($data['Records'])) {
                return array_map([self::class, 'mapCloudTrailRecord'], $data['Records']);
            }
            // Standard JSON array of objects or single object
            $list = isset($data[0]) ? $data : [$data];
            return array_map(fn($r) => is_array($r) && isset($r['eventName'], $r['eventTime']) ? self::mapCloudTrailRecord($r) : $r, $list);
        }

        // Fallback: NDJSON / JSONL (one JSON object per line)
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($content)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $obj = json_decode($line, true);
            if (is_array($obj)) {
                $rows[] = isset($obj['eventName'], $obj['eventTime']) ? self::mapCloudTrailRecord($obj) : $obj;
            }
        }
        return $rows;
    }

    private static function mapCloudTrailRecord(array $r): array
    {
        $identity = $r['userIdentity'] ?? [];
        $account = $identity['userName'] ?? $identity['arn'] ?? $identity['principalId'] ?? $r['account'] ?? 'cloud-principal';
        $action = $r['eventName'] ?? $r['action'] ?? 'cloud_api_call';
        $err = $r['errorCode'] ?? $r['errorMessage'] ?? null;
        return [
            'timestamp' => $r['eventTime'] ?? $r['timestamp'] ?? date('c'),
            'account' => $account,
            'ip_address' => $r['sourceIPAddress'] ?? $r['ip_address'] ?? '0.0.0.0',
            'device_id' => $r['eventSource'] ?? $r['awsRegion'] ?? 'cloud-audit',
            'action' => $action,
            'status' => $err ? 'failed' : ($r['status'] ?? 'success'),
            'details' => $err ? "{$action} failed ({$err})" : "Cloud audit event: {$action} via " . ($r['eventSource'] ?? 'cloud'),
        ];
    }

    private static function parseWindowsXml(string $content): array
    {
        if (!class_exists('SimpleXMLElement')) {
            throw new \RuntimeException('PHP SimpleXML extension is required to parse Windows Event XML logs.');
        }
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($xml === false) {
            return [];
        }

        $eventNodes = [];
        if ($xml->getName() === 'Event') {
            $eventNodes = [$xml];
        } else {
            foreach ($xml->xpath('//*[local-name()="Event"]') ?: [] as $node) {
                $eventNodes[] = $node;
            }
        }

        $rows = [];
        foreach ($eventNodes as $ev) {
            $sys = $ev->System ?? null;
            $eventId = (string)($sys->EventID ?? '0');
            $ts = (string)($sys->TimeCreated['SystemTime'] ?? date('c'));
            $computer = (string)($sys->Computer ?? 'WIN-HOST');

            $dataMap = [];
            if (isset($ev->EventData->Data)) {
                foreach ($ev->EventData->Data as $d) {
                    $name = (string)($d['Name'] ?? '');
                    if ($name !== '') {
                        $dataMap[$name] = (string)$d;
                    }
                }
            }

            [$action, $status] = match ($eventId) {
                '4624' => ['login_success', 'success'],
                '4625' => ['login_failed', 'failed'],
                '4634', '4647' => ['logout', 'success'],
                '4672' => ['privilege_escalation', 'success'],
                '4720' => ['account_created', 'success'],
                '1102' => ['shadow_copy_delete', 'success'],
                default => ['win_event_' . $eventId, 'success'],
            };

            $rows[] = [
                'timestamp' => $ts,
                'account' => $dataMap['TargetUserName'] ?? $dataMap['SubjectUserName'] ?? 'SYSTEM',
                'ip_address' => $dataMap['IpAddress'] ?? '127.0.0.1',
                'device_id' => $computer,
                'action' => $action,
                'status' => $status,
                'details' => "Windows Event ID {$eventId} on {$computer}",
            ];
        }
        return $rows;
    }

    private static function parseTextLog(string $content): array
    {
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', $content) as $rawLine) {
            $line = trim($rawLine);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            // 1. Apache / Nginx Combined Access Log
            if (preg_match('/^(\S+)\s+\S+\s+(\S+)\s+\[([^\]]+)\]\s+"([A-Z]+)\s+([^\s"]+)[^"]*"\s+(\d{3})\s+(\S+)/', $line, $m)) {
                $code = (int)$m[6];
                $tsFormatted = str_replace('/', ' ', $m[3]);
                $tsFormatted = preg_replace('/^(\d{2}\s+\w+\s+\d{4}):/', '$1 ', $tsFormatted);
                $isFail = $code >= 400;
                $action = str_contains(strtolower($m[5]), 'login') ? ($isFail ? 'login_failed' : 'login_success') : 'http_' . strtolower($m[4]);
                $rows[] = [
                    'timestamp' => $tsFormatted,
                    'account' => ($m[2] !== '-' ? $m[2] : 'anonymous'),
                    'ip_address' => $m[1],
                    'device_id' => 'WEB-EDGE',
                    'action' => $action,
                    'status' => $isFail ? 'failed' : 'success',
                    'details' => "{$m[4]} {$m[5]} -> HTTP {$code} ({$m[7]} bytes)",
                ];
                continue;
            }

            // 2. Linux Syslog / SSH auth.log
            if (preg_match('/^([A-Z][a-z]{2}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2}|\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}\S*)\s+(\S+)\s+([^\s:]+)(?:\[\d+\])?:\s+(.+)$/', $line, $m)) {
                $ts = $m[1];
                $host = $m[2];
                $proc = strtolower($m[3]);
                $msg = $m[4];

                $ip = '0.0.0.0';
                if (preg_match('/\b(\d{1,3}(?:\.\d{1,3}){3})\b/', $msg, $ipm)) {
                    $ip = $ipm[1];
                }

                $account = 'unknown';
                if (preg_match('/(?:for (?:invalid user )?|user=|by )([a-zA-Z0-9._-]+)/i', $msg, $um)) {
                    $account = $um[1];
                }

                $action = $proc . '_event';
                $status = 'success';
                if (stripos($msg, 'failed password') !== false || stripos($msg, 'authentication failure') !== false || stripos($msg, 'invalid user') !== false) {
                    $action = 'login_failed';
                    $status = 'failed';
                } elseif (stripos($msg, 'accepted password') !== false || stripos($msg, 'accepted publickey') !== false) {
                    $action = 'login_success';
                } elseif (str_contains($proc, 'sudo')) {
                    $action = 'privilege_escalation';
                }

                $rows[] = [
                    'timestamp' => $ts,
                    'account' => $account,
                    'ip_address' => $ip,
                    'device_id' => $host,
                    'action' => $action,
                    'status' => $status,
                    'details' => $msg,
                ];
                continue;
            }

            // 3. Key=Value Firewall / VPN / Syslog lines
            if (str_contains($line, '=')) {
                $kv = [];
                if (preg_match_all('/(\w+)=("[^"]*"|\S+)/', $line, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $pair) {
                        $kv[strtolower($pair[1])] = trim($pair[2], '"');
                    }
                }
                if (!empty($kv)) {
                    $ts = $kv['timestamp'] ?? $kv['time'] ?? $kv['date'] ?? date('c');
                    if (preg_match('/^(\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}\S*)/', $line, $tsm)) {
                        $ts = $tsm[1];
                    }
                    $act = strtolower((string)($kv['action'] ?? $kv['event'] ?? 'firewall_event'));
                    $st = strtolower((string)($kv['status'] ?? (in_array($act, ['deny', 'drop', 'block', 'blocked'], true) ? 'failed' : 'success')));
                    $rows[] = [
                        'timestamp' => $ts,
                        'account' => $kv['user'] ?? $kv['account'] ?? $kv['srcuser'] ?? 'anonymous',
                        'ip_address' => $kv['src'] ?? $kv['src_ip'] ?? $kv['ip'] ?? $kv['source_ip'] ?? '0.0.0.0',
                        'device_id' => $kv['devname'] ?? $kv['device'] ?? $kv['host'] ?? 'FW-PERIMETER',
                        'action' => $act,
                        'status' => $st,
                        'details' => $kv['msg'] ?? $kv['details'] ?? $line,
                    ];
                }
            }
        }
        return $rows;
    }

    private static function normalizeSingleRecord(array $raw): array
    {
        // 1. Standardize Timestamp
        $rawTs = $raw['timestamp'] ?? $raw['time'] ?? $raw['datetime'] ?? $raw['date'] ?? date('c');
        $normalizedTs = self::standardizeDate((string)$rawTs);

        // 2. Standardize Account / User
        $account = $raw['account'] ?? $raw['user'] ?? $raw['username'] ?? $raw['user_name'] ?? $raw['src_user'] ?? 'anonymous';

        // 3. Standardize IP
        $ip = $raw['ip_address'] ?? $raw['ip'] ?? $raw['src_ip'] ?? $raw['client_ip'] ?? $raw['source_ip'] ?? '0.0.0.0';

        // 4. Standardize Device
        $device = $raw['device_id'] ?? $raw['device'] ?? $raw['host'] ?? $raw['hostname'] ?? $raw['workstation'] ?? 'DEV-UNKNOWN';

        // 5. Standardize Action
        $action = strtolower((string)($raw['action'] ?? $raw['event'] ?? $raw['event_type'] ?? $raw['activity'] ?? 'generic_event'));

        // 6. Standardize Status
        $status = strtolower((string)($raw['status'] ?? $raw['result'] ?? $raw['outcome'] ?? 'success'));

        // 7. Details / Message
        $details = $raw['details'] ?? $raw['message'] ?? $raw['msg'] ?? $raw['description'] ?? 'Event record captured';

        return [
            'timestamp' => $normalizedTs,
            'account' => trim((string)$account),
            'ip_address' => trim((string)$ip),
            'device_id' => trim((string)$device),
            'action' => trim($action),
            'status' => trim($status),
            'details' => trim((string)$details)
        ];
    }

    private static function standardizeDate(string $rawDate): string
    {
        try {
            $dt = new \DateTime($rawDate);
            return $dt->format('Y-m-d H:i:s');
        } catch (\Exception) {
            return date('Y-m-d H:i:s');
        }
    }

    private static function insertEvent(array $norm): int
    {
        $sql = "INSERT INTO events (investigation_id, file_id, raw_line_number, timestamp, account, ip_address, device_id, action, status, details, raw_data_json)
                VALUES (:inv_id, :file_id, :line, :ts, :account, :ip, :device, :action, :status, :details, :raw_json)";
        Database::query($sql, [
            'inv_id' => $norm['investigation_id'],
            'file_id' => $norm['file_id'],
            'line' => $norm['raw_line_number'],
            'ts' => $norm['timestamp'],
            'account' => $norm['account'],
            'ip' => $norm['ip_address'],
            'device' => $norm['device_id'],
            'action' => $norm['action'],
            'status' => $norm['status'],
            'details' => $norm['details'],
            'raw_json' => $norm['raw_data_json']
        ]);
        return (int)Database::lastInsertId();
    }

    private static function extractEntitiesAndLinks(int $invId, int $eventId, array $norm): void
    {
        $entitiesMap = [];

        // Account Entity
        if (!empty($norm['account']) && $norm['account'] !== 'anonymous') {
            $entitiesMap['account'] = self::upsertEntity($invId, 'account', $norm['account'], $norm['timestamp']);
        }

        // IP Entity
        if (!empty($norm['ip_address']) && $norm['ip_address'] !== '0.0.0.0') {
            $entitiesMap['ip'] = self::upsertEntity($invId, 'ip', $norm['ip_address'], $norm['timestamp']);
        }

        // Device Entity
        if (!empty($norm['device_id']) && $norm['device_id'] !== 'DEV-UNKNOWN') {
            $entitiesMap['device'] = self::upsertEntity($invId, 'device', $norm['device_id'], $norm['timestamp']);
        }

        // Create links between account <-> IP
        if (isset($entitiesMap['account'], $entitiesMap['ip'])) {
            self::upsertLink($invId, $entitiesMap['account'], $entitiesMap['ip'], 'authenticated_from', $eventId);
        }

        // Create links between account <-> Device
        if (isset($entitiesMap['account'], $entitiesMap['device'])) {
            self::upsertLink($invId, $entitiesMap['account'], $entitiesMap['device'], 'used_device', $eventId);
        }

        // Create links between IP <-> Device
        if (isset($entitiesMap['ip'], $entitiesMap['device'])) {
            self::upsertLink($invId, $entitiesMap['ip'], $entitiesMap['device'], 'network_target', $eventId);
        }
    }

    private static function upsertEntity(int $invId, string $type, string $value, string $timestamp): int
    {
        $existing = Database::fetch(
            "SELECT id, event_count, first_seen, last_seen FROM entities WHERE investigation_id = :inv_id AND type = :type AND value = :val",
            ['inv_id' => $invId, 'type' => $type, 'val' => $value]
        );

        if ($existing) {
            Database::query(
                "UPDATE entities SET event_count = event_count + 1, last_seen = :ts WHERE id = :id",
                ['ts' => $timestamp, 'id' => $existing['id']]
            );
            return (int)$existing['id'];
        }

        Database::query(
            "INSERT INTO entities (investigation_id, type, value, event_count, first_seen, last_seen)
             VALUES (:inv_id, :type, :val, 1, :ts, :ts)",
            ['inv_id' => $invId, 'type' => $type, 'val' => $value, 'ts' => $timestamp]
        );
        return (int)Database::lastInsertId();
    }

    private static function upsertLink(int $invId, int $sourceId, int $targetId, string $relation, int $eventId): void
    {
        $existing = Database::fetch(
            "SELECT id FROM entity_links WHERE investigation_id = :inv_id AND source_entity_id = :s AND target_entity_id = :t AND relation_type = :r",
            ['inv_id' => $invId, 's' => $sourceId, 't' => $targetId, 'r' => $relation]
        );

        if ($existing) {
            Database::query("UPDATE entity_links SET weight = weight + 1 WHERE id = :id", ['id' => $existing['id']]);
        } else {
            Database::query(
                "INSERT INTO entity_links (investigation_id, source_entity_id, target_entity_id, relation_type, event_id, weight)
                 VALUES (:inv_id, :s, :t, :r, :ev, 1)",
                ['inv_id' => $invId, 's' => $sourceId, 't' => $targetId, 'r' => $relation, 'ev' => $eventId]
            );
        }
    }
}
