<?php
declare(strict_types=1);

use Tracelabs\Models\Investigation;
use Tracelabs\Services\AnalysisRun;
use Tracelabs\Services\MLServiceClient;
use Tracelabs\Services\RuleEngine;

require __DIR__ . '/bootstrap.php';
if (!preg_match('~^http://127\.0\.0\.1:\d+/api/ml$~D', (string)getenv('TRACELAB_ML_URL'))) {
    throw new RuntimeException('Use the local test_hosted_ml.py server.');
}
$id = workspace();
$file = ingest($id, file_get_contents(__DIR__ . '/../sample_data/scenario_1_brute_force.csv'));
verify($file['total_events'] === 17, '17-event mentor fixture');
verify(count(RuleEngine::analyze($id)) === 11, 'mentor rules');
$key = getenv('TRACELAB_ML_TOKEN');
putenv('TRACELAB_ML_TOKEN=' . bin2hex(random_bytes(24)));
verify(MLServiceClient::scoreInvestigation($id)['engine'] === 'HEURISTIC_PHP', 'unauthorized service falls back');
putenv('TRACELAB_ML_TOKEN=' . $key);
$result = MLServiceClient::scoreInvestigation($id);
verify($result['total_analyzed'] === 17 && $result['anomalies_flagged'] === 8, 'eight mentor review targets');
$flags = array_values(array_filter($result['scores'], static fn(array $s): bool => $s['is_anomaly']));
$expected = array_column(array_slice($file['events'], 8, 8), 'id');
verify(array_column($flags, 'event_id') === $expected, 'no normal mentor events flagged');
verify(AnalysisRun::scoring($id)['engine'] === 'CONTEXTUAL_IF_V2', 'persisted live scoring');
$counts = array_count_values(array_column(Investigation::getFindings($id), 'detection_source'));
verify($counts['RULE_BASED'] === 11 && $counts['CONTEXTUAL_IF_V2'] === $result['anomalies_flagged']
    && count($counts) === 2, 'previous fallback findings retired');

verify(AnalysisRun::label('ISOLATION_FOREST') === 'Isolation Forest (v1)', 'historical engine label preserved');
foreach ([
    'scenario_2_firewall_exfil.json' => [4, 5],
    'scenario_3_insider_threat.csv' => [5, 6],
    'scenario_4_clean_baseline.csv' => [],
] as $name => $indices) {
    $case = workspace();
    $fixture = ingest($case, file_get_contents(__DIR__ . '/../sample_data/' . $name), $name);
    $scored = MLServiceClient::scoreInvestigation($case);
    $expected = array_map(fn(int $i): int => (int)$fixture['events'][$i]['id'], $indices);
    $ids = array_values(array_column(array_filter($scored['scores'], static fn(array $s): bool => $s['is_anomaly']), 'event_id'));
    verify($scored['engine'] === 'CONTEXTUAL_IF_V2' && $ids === $expected, 'exact contextual targets for ' . $name);
    verify(AnalysisRun::scoring($case)['engine'] === 'CONTEXTUAL_IF_V2', 'scoring method persists even for zero findings');
}
