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
verify($result['total_analyzed'] === 17 && $result['anomalies_flagged'] > 0, 'live outliers: ' . $result['anomalies_flagged']);
verify(AnalysisRun::scoring($id)['engine'] === 'ISOLATION_FOREST', 'persisted live scoring');
$counts = array_count_values(array_column(Investigation::getFindings($id), 'detection_source'));
verify($counts['RULE_BASED'] === 11 && $counts['ISOLATION_FOREST'] === $result['anomalies_flagged']
    && count($counts) === 2, 'previous fallback findings retired');
