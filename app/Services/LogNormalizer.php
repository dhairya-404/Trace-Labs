<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Core\Database;

class LogNormalizer
{
    public const MAX_FILE_BYTES = 10 * 1024 * 1024;
    public const MAX_RECORDS = 10000;

    private static function checkCapacity(int $count): void
    {
        if ($count > self::MAX_RECORDS) {
            throw new \RuntimeException('Too many records. Split the upload into files of at most 10,000 events.');
        }
    }

    /**
     * Process an uploaded file, calculate SHA-256 hash, normalize records,
     * populate events, and extract entity relationships.
     */
    public static function process(int $investigationId, string $filePath, string $originalFilename): array
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException('Uploaded file is unavailable.');
        }

        $fileContent = file_get_contents($filePath, false, null, 0, self::MAX_FILE_BYTES + 1);
        if ($fileContent === false || $fileContent === '') {
            throw new \RuntimeException('The evidence file is empty or unreadable.');
        }
        $sha256 = hash('sha256', $fileContent);
        $fileSize = strlen($fileContent);
        if ($fileSize > self::MAX_FILE_BYTES || str_contains($fileContent, "\0") || !preg_match('//u', $fileContent)) {
            throw new \RuntimeException('Expected a UTF-8 log file of at most 10 MiB without binary data.');
        }
        // The digest and byte count always cover the unmodified input, including its BOM.
        if (str_starts_with($fileContent, "\xEF\xBB\xBF")) {
            $fileContent = substr($fileContent, 3);
        }
        $extension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));

        // 1. Parse & validate records before registering file in Evidence Manifest
        $parsedRecords = [];
        if (in_array($extension, ['json', 'jsonl', 'ndjson'], true)) {
            $parsedRecords = self::parseJson($fileContent, $extension !== 'json');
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
            $parsedRecords = self::parseCsv($fileContent);
        }

        // Validate every record before creating any evidence or events.
        $normalizedEvents = [];
        foreach ($parsedRecords as $index => $record) {
            $lineNumber = $index + 1;
            if (!is_array($record)) {
                throw new \RuntimeException("Invalid event record {$lineNumber}: expected an object.");
            }
            $original = $record;
            if (isset($record['eventName'], $record['eventTime'])) {
                $record = self::mapCloudTrailRecord($record);
            }
            try {
                $norm = self::normalizeSingleRecord($record);
            } catch (\RuntimeException $e) {
                throw new \RuntimeException("Record {$lineNumber}: " . $e->getMessage());
            }
            $norm['investigation_id'] = $investigationId;
            $norm['raw_line_number'] = $lineNumber;
            $norm['raw_data_json'] = json_encode($original, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $normalizedEvents[] = $norm;
        }
        unset($parsedRecords, $fileContent);
        if (empty($normalizedEvents)) {
            throw new \RuntimeException('No valid events found.');
        }

        // Write the complete manifest/events/links together, or leave no partial evidence.
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            Database::lockInvestigation($investigationId);
            if (Database::fetch('SELECT id FROM raw_files WHERE investigation_id = ? AND sha256_hash = ? LIMIT 1', [$investigationId, $sha256])) {
                throw new \RuntimeException('Identical evidence already exists in this investigation. No duplicate events added.');
            }
            $fileId = self::registerRawFile($investigationId, $originalFilename, $extension, $sha256, $fileSize);
            foreach ($normalizedEvents as &$norm) {
                $norm['file_id'] = $fileId;
                $norm['id'] = self::insertEvent($norm);
                self::extractEntitiesAndLinks($investigationId, $norm['id'], $norm);
            }
            unset($norm);
            Database::query("UPDATE raw_files SET raw_event_count = :count WHERE id = :id", [
                'count' => count($normalizedEvents),
                'id' => $fileId
            ]);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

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

    private static function parseCsv(string $bytes): array
    {
        // fgetcsv alone silently repairs an unterminated quote and trailing junk.
        if (str_contains($bytes, '"')) {
            $quoted = false;
            for ($i = 0, $length = strlen($bytes); $i < $length; $i++) {
                if ($bytes[$i] !== '"') {
                    continue;
                }
                if ($quoted && ($bytes[$i + 1] ?? '') === '"') {
                    $i++;
                    continue;
                }
                if (($quoted && isset($bytes[$i + 1]) && !str_contains(",\r\n", $bytes[$i + 1]))
                    || (!$quoted && $i > 0 && !str_contains(",\r\n", $bytes[$i - 1]))) {
                    throw new \RuntimeException('Invalid CSV quoting. Escape a double quote by doubling it.');
                }
                $quoted = !$quoted;
            }
            if ($quoted) {
                throw new \RuntimeException('Unterminated quoted CSV field.');
            }
        }
        $rows = [];
        $handle = fopen('php://temp', 'w+b');
        if (!$handle || fwrite($handle, $bytes) !== strlen($bytes)) {
            throw new \RuntimeException('Unable to read CSV data.');
        }
        rewind($handle);
        $headers = fgetcsv($handle, 0, ',', '"', '');
        if (!$headers || count(array_filter($headers, fn($h) => trim((string)$h) !== '')) === 0) {
            fclose($handle);
            throw new \RuntimeException('The uploaded CSV file is empty or missing a header row. Expected columns: timestamp, account, ip_address, device_id, action, status, details.');
        }

        // Recognize the two documented headerless SIEM CSV layouts without losing row 1.
        $firstRecord = null;
        if (count($headers) === 8 && preg_match('/^\\d{4}-\\d{2}-\\d{2}/', (string)$headers[0]) && preg_match('/^\\d{4}$/', (string)$headers[1])) {
            $firstRecord = $headers;
            $headers = ['timestamp', 'eventid', 'targetusername', 'targetdomainname', 'logontype', 'ipaddress', 'workstationname', 'status'];
        } elseif (in_array(count($headers), [8, 9], true) && preg_match('/^\\d{4}-\\d{2}-\\d{2}/', (string)$headers[0])
            && filter_var(trim((string)$headers[1]), FILTER_VALIDATE_IP) && filter_var(trim((string)$headers[2]), FILTER_VALIDATE_IP)) {
            $firstRecord = $headers;
            $headers = count($headers) === 8
                ? ['timestamp', 'src_ip', 'dst_ip', 'dst_port', 'app', 'bytes_sent', 'bytes_received', 'session_end_reason']
                : ['timestamp', 'src_ip', 'dst_ip', 'src_port', 'dst_port', 'app', 'bytes_sent', 'bytes_received', 'session_end_reason'];
        }

        // Clean header strings (strip BOM / non-ASCII control chars)
        $headers = array_map(fn($h) => strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', (string)$h))), $headers);

        $hasTimestamp = count(array_intersect($headers, ['timestamp', 'timestamp_utc', 'receive_time', 'time', 'datetime', 'date'])) > 0;
        $hasForensicSignal = count(array_intersect($headers, [
            'account', 'user', 'username', 'user_name', 'src_user',
            'ip_address', 'ip', 'src_ip', 'client_ip', 'source_ip',
            'action', 'event', 'event_type', 'activity', 'eventid', 'bytes_sent'
        ])) > 0;

        if (!$hasTimestamp || !$hasForensicSignal) {
            fclose($handle);
            throw new \RuntimeException(
                'Unrecognized CSV schema. TraceLab requires a timestamp column (timestamp/time/datetime) and at least one activity column (account, ip_address, action). Found headers: ' . implode(', ', $headers)
            );
        }

        if (count(array_unique($headers)) !== count($headers) || in_array('', $headers, true)) {
            fclose($handle);
            throw new \RuntimeException('CSV headers must be nonempty and unique.');
        }
        // Count physical source lines, including quoted multiline fields.
        if ($firstRecord !== null) {
            $row = array_combine($headers, $firstRecord);
            $rows[] = $row;
        }
        $position = (int)ftell($handle);
        $lineNumber = 1 + preg_match_all('/\\r\\n|\\r|\\n/', substr($bytes, 0, $position));
        $malformedCount = 0;
        while (($data = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $startLine = $lineNumber;
            $end = (int)ftell($handle);
            $lineNumber += preg_match_all('/\\r\\n|\\r|\\n/', substr($bytes, $position, $end - $position));
            $position = $end;
            // Skip completely blank lines
            if ($data === [null] || (count($data) === 1 && trim((string)$data[0]) === '')) {
                continue;
            }
            if (count($data) === count($headers)) {
                $row = array_combine($headers, $data);
                self::checkCapacity(count($rows) + 1);
                $rows[$startLine - 1] = $row;
            } else {
                $malformedCount++;
            }
        }
        fclose($handle);

        if ($malformedCount > 0) {
            throw new \RuntimeException("{$malformedCount} CSV record(s) have mismatched column counts. Correct or remove them before importing.");
        }
        if (empty($rows)) {
            $detail = $malformedCount > 0 ? " ({$malformedCount} row(s) had mismatched column counts)" : '';
            throw new \RuntimeException("No valid event rows were found in the CSV file{$detail}. Please verify the delimiter is a comma and each row matches the header columns.");
        }

        return $rows;
    }

    private static function parseJson(string $content, bool $lineFormat): array
    {
        // Bound the number of PHP arrays allocated before decoding nested structures.
        if (substr_count($content, '{') + substr_count($content, '[') > 50000) {
            throw new \RuntimeException('JSON is too complex. Split the file into smaller batches.');
        }
        if (!$lineFormat) {
            $data = json_decode($content, true, 64, JSON_BIGINT_AS_STRING);
            if (is_array($data)) {
                if (array_key_exists('Records', $data)) {
                    $data = $data['Records'];
                    if (!is_array($data) || !array_is_list($data)) {
                        throw new \RuntimeException('CloudTrail Records must be an array.');
                    }
                }
                $rows = array_is_list($data) ? $data : [$data];
                self::checkCapacity(count($rows));
                return $rows;
            }
        }
        $rows = [];
        foreach (self::lines($content) as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            $obj = json_decode($line, true, 64, JSON_BIGINT_AS_STRING);
            if (!is_array($obj) || array_is_list($obj)) {
                throw new \RuntimeException('Expected a JSON object on line ' . ($index + 1) . '.');
            }
            self::checkCapacity(count($rows) + 1);
            $rows[$index] = $obj;
        }
        return $rows;
    }

    private static function lines(string $content): \Generator
    {
        $pos = 0;
        $length = strlen($content);
        while ($pos < $length) {
            $size = strcspn($content, "\r\n", $pos);
            yield substr($content, $pos, $size);
            $pos += $size;
            $pos += substr($content, $pos, 2) === "\r\n" ? 2 : 1;
        }
    }

    private static function mapCloudTrailRecord(array $r): array
    {
        $identity = $r['userIdentity'] ?? [];
        if (!is_array($identity) || !is_string($r['eventName']) || !is_string($r['eventTime'])) {
            throw new \RuntimeException('Invalid CloudTrail identity or event.');
        }
        foreach (['eventSource', 'errorCode', 'errorMessage'] as $field) {
            if (isset($r[$field]) && !is_string($r[$field])) {
                throw new \RuntimeException('Invalid CloudTrail field.');
            }
        }
        $account = $identity['userName'] ?? $identity['arn'] ?? $identity['principalId'] ?? $r['account'] ?? 'cloud-principal';
        $action = $r['eventName'] ?? $r['action'] ?? 'cloud_api_call';
        $err = $r['errorCode'] ?? $r['errorMessage'] ?? null;
        return [
            'timestamp' => $r['eventTime'] ?? $r['timestamp'] ?? '',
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
        if (stripos($content, '<!DOCTYPE') !== false) {
            throw new \RuntimeException('Windows XML must not contain document type declarations.');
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
        self::checkCapacity(count($eventNodes));
        foreach ($eventNodes as $ev) {
            $sys = $ev->System ?? null;
            $eventId = trim((string)($sys->EventID ?? ''));
            if (!ctype_digit($eventId)) {
                throw new \RuntimeException('Missing or invalid Windows Event ID.');
            }
            $ts = (string)($sys->TimeCreated['SystemTime'] ?? '');
            $computer = (string)($sys->Computer ?? 'DEV-UNKNOWN');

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
                '1102' => ['audit_log_cleared', 'success'],
                default => ['win_event_' . $eventId, 'unknown'],
            };

            $rows[] = [
                'timestamp' => $ts,
                'account' => $dataMap['TargetUserName'] ?? $dataMap['SubjectUserName'] ?? 'unknown',
                'ip_address' => $dataMap['IpAddress'] ?? '0.0.0.0',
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
        foreach (self::lines($content) as $lineIndex => $rawLine) {
            $line = trim($rawLine);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            self::checkCapacity(count($rows) + 1);
            // 1. Apache / Nginx Combined Access Log
            if (preg_match('/^(\S+)\s+\S+\s+(\S+)\s+\[([^\]]+)\]\s+"([A-Z]+)\s+([^\s"]+)[^"]*"\s+(\d{3})\s+(\S+)/', $line, $m)) {
                $code = (int)$m[6];
                $tsFormatted = str_replace('/', ' ', $m[3]);
                $tsFormatted = preg_replace('/^(\d{2}\s+\w+\s+\d{4}):/', '$1 ', $tsFormatted);
                $isFail = $code >= 400;
                $action = 'http_' . strtolower($m[4]);
                $rows[$lineIndex] = [
                    'raw_line' => $rawLine,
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
                if (preg_match('/(?:\bfrom\s+|\brhost=)([a-f0-9:.]+)/i', $msg, $ipm) && filter_var($ipm[1], FILTER_VALIDATE_IP)) {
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

                $rows[$lineIndex] = [
                    'raw_line' => $rawLine,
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
                    $ts = $kv['timestamp'] ?? $kv['time'] ?? $kv['date'] ?? '';
                    if (preg_match('/^(\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}\S*)/', $line, $tsm)) {
                        $ts = $tsm[1];
                    }
                    $act = strtolower((string)($kv['action'] ?? $kv['event'] ?? 'firewall_event'));
                    $st = strtolower((string)($kv['status'] ?? (in_array($act, ['deny', 'drop', 'block', 'blocked'], true) ? 'failed' : 'success')));
                    $rows[$lineIndex] = [
                    'raw_line' => $rawLine,
                    'timestamp' => $ts,
                        'account' => $kv['user'] ?? $kv['account'] ?? $kv['srcuser'] ?? 'anonymous',
                        'ip_address' => $kv['src'] ?? $kv['src_ip'] ?? $kv['ip'] ?? $kv['source_ip'] ?? '0.0.0.0',
                        'device_id' => $kv['devname'] ?? $kv['device'] ?? $kv['host'] ?? 'FW-PERIMETER',
                        'action' => $act,
                        'status' => $st,
                        'details' => $kv['msg'] ?? $kv['details'] ?? $line,
                    ];
                    continue;
                }
            }
            throw new \RuntimeException('Unrecognized text log at line ' . ($lineIndex + 1) . '.');
        }
        return $rows;
    }

    private static function normalizeSingleRecord(array $raw): array
    {
        foreach (['timestamp','timestamp_utc','receive_time','time','datetime','date','account','targetusername',
            'user','username','user_name','src_user','ip_address','ipaddress','ip','src_ip','client_ip','source_ip',
            'device_id','device','host','hostname','workstation','workstationname','action','event','event_type',
            'activity','status','result','outcome','eventid','bytes_sent','dst_ip','details','message','msg','description'] as $key) {
            if (isset($raw[$key]) && (!is_scalar($raw[$key]) || is_bool($raw[$key]) || str_contains((string)$raw[$key], "\0"))) {
                throw new \RuntimeException("Invalid value for {$key}.");
            }
        }
        // 1. Standardize Timestamp
        $rawTs = $raw['timestamp'] ?? $raw['timestamp_utc'] ?? $raw['receive_time'] ?? $raw['time'] ?? $raw['datetime'] ?? $raw['date'] ?? '';
        $normalizedTs = self::standardizeDate((string)$rawTs);

        // 2. Standardize Account / User
        $account = $raw['account'] ?? $raw['targetusername'] ?? $raw['user'] ?? $raw['username'] ?? $raw['user_name'] ?? $raw['src_user'] ?? 'anonymous';

        // 3. Standardize IP
        $ip = $raw['ip_address'] ?? $raw['ipaddress'] ?? $raw['ip'] ?? $raw['src_ip'] ?? $raw['client_ip'] ?? $raw['source_ip'] ?? '0.0.0.0';

        // 4. Standardize Device
        $device = $raw['device_id'] ?? $raw['device'] ?? $raw['host'] ?? $raw['hostname'] ?? $raw['workstation'] ?? $raw['workstationname'] ?? 'DEV-UNKNOWN';

        // 5. Standardize Action
        $action = strtolower(trim((string)($raw['action'] ?? $raw['event'] ?? $raw['event_type'] ?? $raw['activity'] ?? '')));

        // 6. Standardize Status
        $status = strtolower((string)($raw['status'] ?? $raw['result'] ?? $raw['outcome'] ?? 'unknown'));
        if (isset($raw['eventid'])) {
            $eventId = trim((string)$raw['eventid']);
            [$action, $status] = match ($eventId) {
                '4624' => ['login_success', 'success'],
                '4625' => ['login_failed', 'failed'],
                '4634', '4647' => ['logout', 'success'],
                '4672' => ['privilege_escalation', 'unknown'],
                '1102' => ['audit_log_cleared', 'success'],
                default => ['win_event_' . $eventId, 'unknown'],
            };
        } elseif (isset($raw['bytes_sent'], $raw['src_ip'])) {
            if (!ctype_digit((string)$raw['bytes_sent']) || strlen((string)$raw['bytes_sent']) > 20) {
                throw new \RuntimeException('Invalid outbound byte count.');
            }
            $action = (float)$raw['bytes_sent'] >= 100000000 ? 'data_export' : 'network_traffic';
            $status = 'observed';
        }
        if ($action === '') {
            throw new \RuntimeException('Missing an activity/action field.');
        }

        // 7. Details / Message
        $details = $raw['details'] ?? $raw['message'] ?? $raw['msg'] ?? $raw['description'] ?? 'Event record captured';
        if (isset($raw['bytes_sent'], $raw['dst_ip'])) {
            $details = 'Outbound traffic: ' . $raw['bytes_sent'] . ' bytes to ' . $raw['dst_ip'];
        }

        foreach (compact('account', 'ip', 'device', 'action', 'status') as $field => $value) {
            $limit = in_array($field, ['ip', 'status'], true) ? 64 : 128;
            if (preg_match_all('/./us', (string)$value) > $limit) {
                throw new \RuntimeException("The {$field} field exceeds {$limit} characters.");
            }
        }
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
        $rawDate = trim($rawDate);
        // Raw syslog omits a year; never infer one from the current clock.
        if (preg_match('/^[A-Za-z]{3}\\s+\\d{1,2}\\s+\\d{2}:\\d{2}:\\d{2}$/', $rawDate)) {
            throw new \RuntimeException('A syslog timestamp is missing its year; provide an explicit year and timezone.');
        }
        $iso = '/^\\d{4}-\\d{2}-\\d{2}[T ]\\d{2}:\\d{2}:\\d{2}(?:\\.\\d{1,9})?(?:Z|[+-]\\d{2}:?\\d{2})?$/i';
        $apache = '/^\\d{2}\\s+[A-Za-z]{3}\\s+\\d{4}\\s+\\d{2}:\\d{2}:\\d{2}\\s+[+-]\\d{4}$/';
        if (!preg_match($iso, $rawDate) && !preg_match($apache, $rawDate)) {
            throw new \RuntimeException('Missing or invalid timestamp. Use an explicit date and time.');
        }
        try {
            if (preg_match('/([+-])(\d{2}):?(\d{2})$/', $rawDate, $zone)
                && ((int)$zone[2] > 14 || (int)$zone[3] >= 60 || ((int)$zone[2] === 14 && (int)$zone[3] !== 0))) {
                throw new \RuntimeException('Invalid timezone.');
            }
            $dt = new \DateTimeImmutable($rawDate, new \DateTimeZone('UTC'));
            $issues = \DateTimeImmutable::getLastErrors();
            if ($issues !== false && ($issues['warning_count'] || $issues['error_count'])) {
                throw new \RuntimeException('Invalid calendar date or time.');
            }
            $utc = $dt->setTimezone(new \DateTimeZone('UTC'));
            if ((int)$dt->format('Y') < 1 || (int)$utc->format('Y') < 1 || (int)$utc->format('Y') > 9999) {
                throw new \RuntimeException('Invalid year.');
            }
            return $utc->format($utc->format('u') === '000000' ? 'Y-m-d H:i:s' : 'Y-m-d H:i:s.u');
        } catch (\Exception $e) {
            throw new \RuntimeException('Invalid calendar date or timezone.');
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
        if (!empty($norm['account']) && !in_array(strtolower($norm['account']), ['anonymous', 'unknown', '-'], true)) {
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
        return (int)Database::query(
            "INSERT INTO entities (investigation_id, type, value, event_count, first_seen, last_seen)
             VALUES (?, ?, ?, 1, ?, ?)
             ON CONFLICT (investigation_id, type, value) DO UPDATE SET
                 event_count = entities.event_count + 1,
                 first_seen = CASE WHEN excluded.first_seen < entities.first_seen THEN excluded.first_seen ELSE entities.first_seen END,
                 last_seen = CASE WHEN excluded.last_seen > entities.last_seen THEN excluded.last_seen ELSE entities.last_seen END
             RETURNING id",
            [$invId, $type, $value, $timestamp, $timestamp]
        )->fetchColumn();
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
