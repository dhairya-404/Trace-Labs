<?php
declare(strict_types=1);

use Tracelabs\Core\Database;
use Tracelabs\Models\Investigation;
use Tracelabs\Services\AnalysisRun;
use Tracelabs\Services\MLServiceClient;
use Tracelabs\Services\RuleEngine;

require __DIR__ . '/bootstrap.php';

$id = workspace();
$csv = "timestamp,account,ip_address,action,status,details\n";
foreach (['two' => 2, 'three' => 3, 'late' => 3, 'download' => 3, 'unknown' => 3] as $actor => $count) {
    for ($i = 0; $i < $count; $i++) {
        $type = $actor === 'download' ? 'download_failed' : 'login_failed';
        $csv .= "2026-11-07 12:00:00,$actor,10.0.0.1,$type,failed,test\n";
    }
    $s = $actor === 'late' ? '01' : '00';
    $csv .= "2026-11-07 12:02:$s,$actor,10.0.0.2,login_success,success,test\n";
}
foreach (['172.31.0.1', '::1', 'fd12::1', '-', '127.0.0.2', '169.254.1.2'] as $ip) {
    $csv .= "2026-11-07 02:00:00,test,$ip,read,success,administrative handbook\n";
}
$csv .= "2026-11-07 12:00:00,test,10.0.0.1,shadow_copy_create,success,vssadmin list shadows\n"
    . "2026-11-07 12:01:00,test,10.0.0.1,shadow_copy_delete,success,vssadmin delete shadows\n"
    . "2026-11-07 05:59:59,test,10.0.0.1,service_restart,success,maintenance\n"
    . "2026-11-07 06:00:00,test,192.0.2.1,read,success,test\n"
    . "2026-11-07 20:59:59,test,192.0.2.1,read,success,test\n"
    . "2026-11-07 21:00:00,test,192.0.2.1,read,success,test\n";
$events = ingest($id, $csv)['events'];
$rules = RuleEngine::analyze($id);
verify(count($rules) === 4, 'only one burst, two off-hours and one purge lead');
verify(str_contains($rules[0]['plain_english_reason'], 'three') && !str_contains($rules[0]['plain_english_reason'], '10.0.0.2'), 'inclusive 120s, three authentication failures, no invented source');
verify(!str_contains($rules[1]['plain_english_reason'], 'external IP'), 'private address stays private');
RuleEngine::analyze($id);
verify(count(Investigation::getFindings($id)) === 4, 'rules rerun preserves active cardinality');

$legacy = $events[0]['id'];
Database::query("INSERT INTO findings (investigation_id,event_id,detection_source,rule_name,plain_english_reason,ml_anomaly_score)
                 VALUES (?,?,'MACHINE_LEARNING','Isolation Forest','ML Outlier Flag',0.75)", [$id, $legacy]);
verify(AnalysisRun::scoring($id)['engine'] === 'LEGACY_UNVERIFIED', 'historical source unverified');
verify(!str_contains(json_encode(Investigation::getFindings($id)), 'Isolation Forest'), 'historical claims suppressed');
$url = getenv('TRACELAB_ML_URL');
putenv('TRACELAB_ML_URL=');
$a = MLServiceClient::scoreInvestigation($id);
verify($a['engine'] === 'HEURISTIC_PHP' && $a['anomalies_flagged'] === 1, 'offline scoring labels, threshold and count');
verify(AnalysisRun::scoring($id)['engine'] === 'HEURISTIC_PHP', 'persisted PHP mode');
verify(!in_array('LEGACY_UNVERIFIED', array_column(Investigation::getFindings($id), 'detection_source'), true) && count(Investigation::getFindings($id)) === 5, 'legacy retired, rules retained');
verify(!MLServiceClient::getEvaluationReport()['validated'], 'no hard-coded performance');
$prior = Investigation::getFindings($id);
$failed = false;
try {
    AnalysisRun::publish($id, 'ISOLATION_FOREST', 'test', $events, [
        ['event_id' => -1, 'rule_name' => 'test', 'severity' => 'HIGH', 'plain_english_reason' => 'test'],
    ]);
} catch (PDOException) {
    $failed = true;
}
verify($failed && $prior === Investigation::getFindings($id), 'failed publication rolls back the entire run');
$empty = workspace();
ingest($empty, "timestamp,action\n2026-01-01T12:00:00Z,read\n");
MLServiceClient::scoreInvestigation($empty);
verify(AnalysisRun::scoring($empty)['engine'] === 'HEURISTIC_PHP' && !Investigation::getFindings($empty), 'zero-outlier engine is persisted');
if ($url) {
    putenv("TRACELAB_ML_URL=$url");
    $b = MLServiceClient::scoreInvestigation($id);
    $expected = getenv('EXPECT_ENGINE') ?: 'CONTEXTUAL_IF_V2';
    verify($b['engine'] === $expected && AnalysisRun::scoring($id)['engine'] === $expected, 'configured engine ' . $expected);
    verify(count(Investigation::getFindings($id)) === 4 + $b['anomalies_flagged'], 'mode transition replaces stale positives');
    putenv('TRACELAB_ML_URL=');
    MLServiceClient::scoreInvestigation($id);
    verify(count(Investigation::getFindings($id)) === 5 && AnalysisRun::scoring($id)['engine'] === 'HEURISTIC_PHP', 'return to offline mode');
}
