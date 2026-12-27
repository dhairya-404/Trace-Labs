<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
$id = workspace();
$fixtures = [
    'members.tsv' => ["timestamp\taccount\taction\tdetails\r\n2026-02-01T03:01:00Z\tqa\tread\t\"one\ttwo\"", 'read', 2],
    'iis.log' => ["#Software: Microsoft Internet Information Services\n#Fields: date time c-ip cs-method cs-uri-stem sc-status\n2026-02-01 03:02:00 192.0.2.2 GET /index 403", 'http_get', 3],
    'edge.w3c' => ["#Fields: date time c-ip cs-method cs-uri-stem sc-status\n2026-02-01 03:02:01 192.0.2.3 POST /auth 201", 'http_post', 2],
    'secure' => ['<34>1 2026-02-01T03:03:00Z host sshd 432 - - Accepted publickey for qa from 192.0.2.4 port 1234 ssh2', 'login_success', 1],
    'auth.log.1' => ['2026-02-01T03:04:00Z host sshd[5]: Failed password for qa from 192.0.2.5 port 1234 ssh2', 'login_failed', 1],
    'firewall.log' => ['date=2026-02-01 time=03:05:00 tz="+0530" devname=gw srcip=192.0.2.6 action=deny', 'deny', 1],
    'error.log' => ['2026/02/01 03:06:00 [error] 523#12: *1 upstream timed out, client: 192.0.2.7, server: example.test', 'nginx_error', 1],
    'container.log' => ['{"time":"2026-02-01T03:06:01.123456789Z","log":"Started","stream":"stdout"}', 'container_stdout', 1],
    'pod.log' => ['2026-02-01T03:06:02.123Z stderr F waiting for worker', 'container_stderr', 1],
    'apache.log' => ['[Sun Feb 01 03:06:03.123456 2026] [core:error] [pid 247] [client 192.0.2.7:4881] test error', 'apache_error', 1],
    'cloud.jsonl' => ['{"timestamp":"2026-02-01T03:07:00Z","action":"read"}', 'read', 1],
    'events.xml' => ["\xFF\xFE" . mb_convert_encoding('<?xml version="1.0" encoding="utf-16"?><Event><System><EventID>4625</EventID><TimeCreated SystemTime="2026-02-01T03:08:00Z"/></System></Event>', 'UTF-16LE', 'UTF-8'), 'login_failed', 1],
];
$errors = [];
foreach ($fixtures as $name => [$bytes, $action, $line]) {
    try {
        $file = ingest($id, $bytes, $name);
        $row = $file['events'][0];
        verify($file['sha256_hash'] === hash('sha256', $bytes) && $file['total_events'] === 1
            && $row['action'] === $action && $row['raw_line_number'] === $line, $name);
        if ($name === 'firewall.log') {
            verify($row['timestamp'] === '2026-01-31 21:35:00' && $row['ip_address'] === '192.0.2.6', 'split firewall time with offset');
        }
    } catch (Throwable $e) {
        $errors[] = $name . ': ' . $e->getMessage();
    }
}
if ($errors) {
    throw new RuntimeException(implode("\n", $errors));
}

foreach ([
    'bad.tsv' => "timestamp\taction\n2026-01-01T12:00:00Z\t\"unterminated",
    'bad.xml' => "\xFF\xFE\x00",
    'partial.log' => '2026-01-01T00:00:00Z stdout P incomplete',
    'incomplete.w3c' => "#Fields: date time c-ip cs-method cs-uri-stem sc-status\n2026-01-01 01:00:00",
    'bad.log.1' => 'Jan 01 00:00:00 host sshd: Failed password for qa',
    'binary.evtx' => "ElfFile\0",
    'hidden.log.php' => '2026-01-01T00:00:00Z host app: testing',
    'invalid.log' => '{"log":123,"time":"2026-01-01T00:00:00Z","stream":"stdout"}',
] as $name => $bytes) {
    try {
        ingest($id, $bytes, $name);
    } catch (RuntimeException $e) {
        verify(!$e instanceof PDOException, "rejected $name before persistence");
        continue;
    }
    throw new RuntimeException("Accepted invalid input $name");
}
verify(count(\Tracelabs\Models\Investigation::getFiles($id)) === count($fixtures), 'no rejected file entered the manifest');
