<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\Event;
use Tracelabs\Models\Entity;
use Tracelabs\Services\AnalysisRun;

class ReportController extends Controller
{
    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireOwnedInvestigation($id);
        if (!$investigation) {
            return;
        }

        $files = Investigation::getFiles($id);
        $findings = Investigation::getFindings($id);
        $events = Event::getByInvestigation($id);
        $entities = Entity::getByInvestigation($id);

        $this->view('reports/show', [
            'pageTitle' => "Investigation Dossier — {$investigation['title']}",
            'investigation' => $investigation,
            'files' => $files,
            'findings' => $findings,
            'events' => $events,
            'entities' => $entities,
            'scoring' => AnalysisRun::scoring($id),
            'generatedAt' => date('Y-m-d H:i:s T')
        ], 'report');
    }

    public function exportJson(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireOwnedInvestigation($id, true);
        if (!$investigation) {
            return;
        }

        $files = Investigation::getFiles($id);
        $findings = Investigation::getFindings($id);
        $events = Event::getByInvestigation($id);
        $entities = Entity::getByInvestigation($id);

        $payload = [
            'scoring' => AnalysisRun::scoring($id),
            'tracelab_metadata' => [
                'system' => 'TraceLab Digital Forensics & Activity Log Analyzer',
                'version' => '1.0.0-MVP',
                'exported_at' => date('c'),
                'academic_project' => '6th-Semester Degree Capstone'
            ],
            'investigation' => $investigation,
            'evidence_files' => $files,
            'summary_metrics' => [
                'total_files_ingested' => count($files),
                'total_events_normalized' => count($events),
                'unique_entities_identified' => count($entities),
                'anomalies_flagged' => count($findings)
            ],
            'provenance_trace' => array_map(function($f) {
                return [
                    'finding_id' => $f['id'],
                    'rule_or_model' => $f['rule_name'],
                    'detection_source' => $f['detection_source'],
                    'severity' => $f['severity'],
                    'plain_english_reason' => $f['plain_english_reason'],
                    'ml_anomaly_score' => $f['detection_source'] === 'ISOLATION_FOREST' ? (float)$f['ml_anomaly_score'] : null,
                    'score' => in_array($f['detection_source'], ['RULE_BASED','LEGACY_UNVERIFIED'], true) ? null : (float)$f['ml_anomaly_score'],
                    'engine_label' => AnalysisRun::label($f['detection_source']),
                    'event_id' => (int)$f['event_id'],
                    'run_id' => $f['run_id'],
                    'linked_source_record' => [
                        'file_origin' => $f['filename'],
                        'reference_type' => in_array($f['file_format'], ['JSON','XML'], true) ? 'record' : 'line',
                        'sha256_hash' => $f['sha256_hash'],
                        'raw_line_number' => $f['raw_line_number'],
                        'timestamp' => $f['timestamp'],
                        'account' => $f['account'],
                        'ip_address' => $f['ip_address'],
                        'device_id' => $f['device_id'],
                        'action' => $f['action']
                    ]
                ];
            }, $findings),
            'full_event_timeline' => $events
        ];

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="tracelab-investigation-' . $id . '-report.json"');
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
