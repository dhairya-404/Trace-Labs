<?php
declare(strict_types=1);

use Tracelabs\Core\Database;
use Tracelabs\Models\Entity;
use Tracelabs\Models\Event;
use Tracelabs\Models\Investigation;
use Tracelabs\Services\LogNormalizer;
use Tracelabs\Services\MLServiceClient;
use Tracelabs\Services\RuleEngine;

require __DIR__ . '/bootstrap.php';

$id = workspace();
$bytes = file_get_contents(dirname(__DIR__) . '/sample_data/scenario_1_brute_force.csv');
$mentor = ingest($id, $bytes);
verify($mentor['sha256_hash'] === hash('sha256', $bytes) && $mentor['total_events'] === 17, 'mentor digest and count');
$graph = Entity::getExplorerData($id);
verify($graph['summary']['total_entities'] === 15 && $graph['summary']['total_links'] === 15, 'mentor graph 15 nodes and 15 links');
$rules = RuleEngine::analyze($id);
verify(count($rules) === 11 && $rules[0]['event_id'] === $mentor['events'][13]['id'], '11 leads with burst ending on record 14');
putenv('TRACELAB_ML_URL=');
verify(MLServiceClient::scoreInvestigation($id)['anomalies_flagged'] === 7, '7 independent heuristic flags');
verify(count(Event::getVisTimelineItems($id)) === 17, 'timeline cardinality');
verify(count(Event::findById($mentor['events'][14]['id'])['findings']) === 2, 'all findings for one event');

function rejected(int $id, string $bytes, string $filename): void
{
    $before = Investigation::findById($id);
    $error = false;
    try {
        ingest($id, $bytes, $filename);
    } catch (RuntimeException $e) {
        if ($e instanceof PDOException) {
            throw $e;
        }
        $error = true;
    }
    verify($error && Investigation::findById($id) === $before, "$filename rejected atomically");
}

rejected($id, $bytes, 'renamed.csv');
$other = workspace();
verify(ingest($other, $bytes)['total_events'] === 17, 'duplicate check scoped by investigation');
$first = "timestamp,account,action\n2026-11-06T01:02:03Z,A,login_success";
rejected($id, $first . "\n2026-11-06T01:02:04Z,B,\"broken", 'unterminated.csv');
rejected($id, $first . "\n2026-11-06T01:02:04Z,B,\"ok\"junk", 'badquote.csv');
rejected($id, $first . "\0", 'binary.csv');
rejected($id, $first . "\n2026-11-06T01:02:04+12:90,B,read", 'timezone.csv');
rejected($id, $first . "\n0000-01-01T00:00:00Z,B,read", 'year.csv');
rejected($id, $first . "\n2026-11-06T01:02:04Z,B," . str_repeat('x', 129), 'field.csv');
rejected($id, '{"timestamp":"2026-11-06T01:02:04Z","action":["read"]}', 'field.json');
rejected($id, '{"timestamp":"2026-11-06T01:02:04Z","action":"ok"}' . "\ninvalid", 'mixed.ndjson');
rejected($id, "timestamp,src_ip,bytes_sent\n2026-11-06T01:02:04Z,192.0.2.2,1e999", 'nonfinite.csv');
rejected($id, "timestamp,src_ip,bytes_sent\n2026-11-06T01:02:04Z,192.0.2.2,1.2", 'fractional.csv');
rejected($id, "Nov 10 00:01:02 server sshd[82]: Failed password for user from 192.0.2.3", 'yearless.syslog');
rejected($id, '<!DOCTYPE Event><Event/>', 'doctype.xml');
rejected($id, str_repeat(' ', 10 * 1024 * 1024 + 1), 'oversize.csv');

$json = '{"timestamp":"2026-02-01T07:30:00.125+05:30","account":"admin.finance","action":"test","__source_line":898}';
$event = ingest($id, '[' . $json . ']', 'rows.json')['events'][0];
verify($event['raw_line_number'] === 1 && json_decode($event['raw_data_json'], true)['__source_line'] === 898, 'record ordinal independent of supplied metadata');
verify($event['timestamp'] === '2026-02-01 02:00:00.125000', 'subseconds and UTC offset');
$entity = Database::fetch("SELECT first_seen, last_seen FROM entities WHERE investigation_id=? AND value='admin.finance'", [$id]);
verify(str_starts_with($entity['first_seen'], '2026-02-01') && str_starts_with($entity['last_seen'], '2026-11-07'), 'older upload widens entity bounds');
verify(ingest($id, "\n\n" . $json, 'single.jsonl')['events'][0]['raw_line_number'] === 3, 'single JSONL physical line');
$trail = '{"Records":[{"eventTime":"2026-02-01T02:00:00Z","eventName":"TestAPI","userIdentity":{"userName":"qa"},"requestID":"abc"}]}';
$cloud = ingest($id, $trail, 'trail.json')['events'][0];
verify($cloud['account'] === 'qa' && str_contains($cloud['raw_data_json'], 'requestID'), 'CloudTrail original fields retained');
$xml = '<Event xmlns="http://schemas.microsoft.com/win/2004/08/events/event"><System><EventID>1102</EventID><TimeCreated SystemTime="2026-02-01T02:00:00.1234567Z"/></System></Event>';
$windows = ingest($id, $xml, 'test.xml')['events'][0];
verify($windows['action'] === 'audit_log_cleared' && $windows['account'] === 'unknown' && $windows['ip_address'] === '0.0.0.0', '1102 audit log cleared without fabricated identity');
$web = ingest($id, '192.0.2.1 - - [10/Oct/2026:13:55:36 -0700] "GET /login HTTP/1.1" 200 2326', 'http.log')['events'][0];
verify($web['action'] === 'http_get' && $web['timestamp'] === '2026-10-10 20:55:36', 'web request does not imply authentication');
$ssh = ingest($id, "2026-01-02T01:00:00Z server sshd[12]: Failed password for bob from 2001:db8::1 port 22 ssh2", 'ssh.log')['events'][0];
verify($ssh['ip_address'] === '2001:db8::1', 'IPv6 SSH');
$fw = ingest($id, "2026-01-02T01:00:00Z src=192.0.2.4 user=bob action=deny", 'fw.txt')['events'][0];
verify($fw['status'] === 'failed' && $fw['account'] === 'bob', 'firewall tokens');
$win = ingest($id, "\xEF\xBB\xBF2026-01-02T12:00:00Z,4625,alice,test,3,192.0.2.1,station,Failed\r\n", 'windows.csv')['events'][0];
verify($win['action'] === 'login_failed' && $win['raw_line_number'] === 1, 'headerless CSV with BOM');
$palo = ingest($id, "2026-01-02T12:00:00Z,192.0.2.1,198.51.100.22,443,ssl,100000000,25,end\n", 'palo.csv')['events'][0];
verify($palo['action'] === 'data_export' && in_array($palo['id'], array_column(RuleEngine::analyze($id), 'event_id'), true), 'Palo Alto threshold is inclusive');
$items = Event::getVisTimelineItems($id);
verify(str_ends_with($items[0]['start'], 'Z'), 'explicit timeline UTC');
$typed = workspace();
ingest($typed, "timestamp,account,device_id,action,ip_address,status\n2026-01-02T02:00:00Z,same,host,read,192.0.2.3,success\n2026-01-02T12:00:00Z,test,same,read,10.0.0.1,success");
RuleEngine::analyze($typed);
$matched = array_filter(Entity::getExplorerData($typed)['entities'], static fn($v) => $v['value'] === 'same' && $v['is_suspect']);
verify(count($matched) === 1 && array_values($matched)[0]['type'] === 'account', 'typed entity flags');
if (Database::getConnection()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
    $before = Investigation::findById($typed);
    Database::query("CREATE TEMP TRIGGER fail_insert BEFORE INSERT ON events WHEN NEW.action='simulate_error' BEGIN SELECT RAISE(ABORT,'simulated'); END");
    try {
        ingest($typed, $first . "\n2026-01-02T02:00:00Z,test,simulate_error");
        throw new LogicException('Expected rollback');
    } catch (PDOException) {
        verify($before === Investigation::findById($typed), 'mid-insert failure rolls back all counts');
    }
    verify(!Database::fetchAll('PRAGMA foreign_key_check'), 'SQLite foreign keys');
}
