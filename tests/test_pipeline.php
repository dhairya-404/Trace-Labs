<?php
declare(strict_types=1);

spl_autoload_register(function (string $class) {
    $prefix = 'Tracelabs\\';
    $baseDir = dirname(__DIR__) . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $file = $baseDir . str_replace('\\', '/', substr($class, $len)) . '.php';
    if (file_exists($file)) require $file;
});

use Tracelabs\Models\User;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\Event;
use Tracelabs\Models\Entity;
use Tracelabs\Services\LogNormalizer;
use Tracelabs\Services\RuleEngine;
use Tracelabs\Services\MLServiceClient;
use Tracelabs\Core\Database;

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException('Assertion failed: ' . $message);
}

if (getenv('APP_ENV') !== 'test' || getenv('DATABASE_URL') || getenv('POSTGRES_URL') || !getenv('TRACELAB_SQLITE_PATH')) {
    throw new RuntimeException('Pipeline test requires APP_ENV=test and an explicitly isolated SQLite database.');
}
echo "=== TRACELAB END-TO-END PIPELINE VERIFICATION ===\\n";

// 1. Seed user
User::seedDefaultUser();
echo "[1/6] Investigator Authentication Seeded: OK\n";

// 2. Fetch or create investigation
$inv = Investigation::findById(1);
if (!$inv) {
    $invId = Investigation::create([
        'title' => 'Incident Alpha: Credential Stuffing & Exfiltration',
        'description' => 'Automated test suite workspace',
        'lead_analyst' => 'Dr. Examiner',
        'status' => 'Active'
    ]);
} else {
    $invId = (int)$inv['id'];
}
echo "[2/6] Investigation Workspace #{$invId}: OK\n";

// 3. Process CSV log file
$csvResult = LogNormalizer::process($invId, dirname(__DIR__) . '/sample_data/auth_logs_scenario_alpha.csv', 'auth_logs_scenario_alpha.csv');
check($csvResult['total_events'] > 0, 'CSV events exist');
check($csvResult['sha256_hash'] === hash_file('sha256', dirname(__DIR__) . '/sample_data/auth_logs_scenario_alpha.csv'), 'CSV evidence digest equals source bytes');
echo "[3/6] File Normalization Complete: {$csvResult['total_events']} events\n";
echo "      Calculated SHA-256 Fingerprint: {$csvResult['sha256_hash']}\n";

// 4. Process JSON log file
$jsonResult = LogNormalizer::process($invId, dirname(__DIR__) . '/sample_data/firewall_traffic_scenario_beta.json', 'firewall_traffic_scenario_beta.json');
check($jsonResult['total_events'] > 0, 'JSON events exist');
check($jsonResult['sha256_hash'] === hash_file('sha256', dirname(__DIR__) . '/sample_data/firewall_traffic_scenario_beta.json'), 'JSON evidence digest equals source bytes');
echo "[4/6] JSON File Normalization Complete: {$jsonResult['total_events']} events\n";
echo "      Calculated SHA-256 Fingerprint: {$jsonResult['sha256_hash']}\n";

// 5. Test Rule Engine
$ruleFindings = RuleEngine::analyze($invId);
check(count($ruleFindings) > 0, 'sample flags at least one rule');
echo "[5/6] Explainable Rule Engine Execution: " . count($ruleFindings) . " anomalies flagged\n";
foreach ($ruleFindings as $f) {
    echo "      * [{$f['severity']}] {$f['rule_name']}\n";
    echo "        Reason: {$f['plain_english_reason']}\n";
}

// 6. Test ML Service Client (Live or Fallback)
$mlResult = MLServiceClient::scoreInvestigation($invId);
check($mlResult['total_analyzed'] > 0, 'ML or fallback scored events');
echo "[6/6] ML Anomaly Service: {$mlResult['service_mode']}\n";
echo "      Events Analyzed: {$mlResult['total_analyzed']} | Outliers Flagged: {$mlResult['anomalies_flagged']}\n";

// 7. Test Graph Elements for Cytoscape.js
$graphElements = Entity::getCytoscapeElements($invId);
echo "\n[Graph] Generated " . count($graphElements) . " Cytoscape.js graph elements (nodes & edges)\n";

// 8. Test Timeline Items for vis-timeline
$timelineItems = Event::getVisTimelineItems($invId);
echo "[Timeline] Generated " . count($timelineItems) . " vis-timeline chronological events\n";

check(count($graphElements) > 0 && count($timelineItems) > 0, 'graph and timeline contain events');
$before = (int)Database::fetch("SELECT COUNT(*) AS n FROM raw_files WHERE investigation_id = :id", ['id' => $invId])['n'];
$invalid = [
    "timestamp,account,action\nnot-a-date,qa,login_success",
    "timestamp,account,action\n2026-02-30 12:00:00,qa,login_success",
    "timestamp,account,action\n2026-11-07 12:00:00,qa,login_success\nmalformed",
    "timestamp,account,action",
    "unrelated,junk\nrandom,text",
];
foreach ($invalid as $contents) {
    $tmp = tempnam(sys_get_temp_dir(), 'trace_invalid_');
    file_put_contents($tmp, $contents);
    $rejected = false;
    try { LogNormalizer::process($invId, $tmp, 'invalid.csv'); }
    catch (RuntimeException $e) { $rejected = true; }
    finally { unlink($tmp); }
    check($rejected, 'invalid evidence is rejected');
}
check((int)Database::fetch("SELECT COUNT(*) AS n FROM raw_files WHERE investigation_id = :id", ['id' => $invId])['n'] === $before, 'invalid evidence leaves no manifest');
$tmp = tempnam(sys_get_temp_dir(), 'trace_quote_');
file_put_contents($tmp, "timestamp,account,action,details\n2026-11-07T12:00:00+05:30,\"Doe, Jane\",login_success,\"line one\nline two\"\n2026-11-07T12:00:00Z,other,login_success,test\n");
try { $quoted = LogNormalizer::process($invId, $tmp, 'quoted.csv'); }
finally { unlink($tmp); }
check($quoted['total_events'] === 2, 'quoted multiline CSV parsed');
check($quoted['events'][0]['account'] === 'Doe, Jane', 'quoted account preserved');
check($quoted['events'][0]['timestamp'] === '2026-11-07 06:30:00', 'timezone normalized to UTC');
check($quoted['events'][1]['raw_line_number'] === 4, 'physical line number preserved');
$roleUser = User::create(['name'=>'QA only', 'email'=>'qa-' . bin2hex(random_bytes(5)) . '@example.test', 'password'=>bin2hex(random_bytes(12)), 'role'=>'Lead Examiner']);
putenv('TRACELAB_INTAKE_ADMIN_USER_IDS=');
check(!User::canAccessIntake($roleUser), 'self-assigned role has no intake access');
putenv('TRACELAB_INTAKE_ADMIN_USER_IDS=' . $roleUser);
check(User::canAccessIntake($roleUser), 'explicitly provisioned user ID is permitted');
putenv('TRACELAB_INTAKE_ADMIN_USER_IDS=');
$articles = (new ReflectionClass(\Tracelabs\Controllers\LandingController::class))->getStaticPropertyValue('articles');
$expected = [5, 3, 4, 3];
foreach (array_values($articles) as $index => $article) {
    $tmp = tempnam(sys_get_temp_dir(), 'trace_guide_');
    file_put_contents($tmp, $article['sample_snippet']);
    try {
        $res = LogNormalizer::process($invId, $tmp, $index < 2 ? 'sample.csv' : 'sample.log');
        check($res['total_events'] === $expected[$index], 'private import accepts guide sample ' . $index);
    } finally { unlink($tmp); }
}
putenv('APP_SECRET');
$method = new ReflectionMethod(\Tracelabs\Core\Security::class, 'sessionSecret');
$generated = $method->invoke(null);
check(is_string($generated) && strlen($generated) === 64, 'generated server-side secret is 256-bit hex');
check($generated === $method->invoke(null), 'server-side secret is stable');
putenv('VERCEL=1');
check(!User::demoAccountsEnabled(), 'hosted environment disables known demo identities');
putenv('VERCEL');
echo "\n[Regression] Invalid, quoted, timezone, source-line and access-control cases passed.\n";
echo "\n>>> TRACELAB PIPELINE ASSERTIONS PASSED <<<\n";
