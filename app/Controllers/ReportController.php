<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Database;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\Event;
use Tracelabs\Models\Entity;
use Tracelabs\Services\AnalysisRun;
use Tracelabs\Services\RoleWorkflow;
use Tracelabs\Models\User;

class ReportController extends Controller
{
    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id);
        if (!$investigation) {
            return;
        }

        $uid=(int)$_SESSION['user_id'];
        $db=Database::getConnection();
        $db->beginTransaction();
        try {
            Database::lockInvestigation($id);
            $investigation=Investigation::findAccessibleById($id,$uid);
            if (!$investigation) {
                $db->rollBack();
                http_response_code(403);
                $this->view('errors/403',['pageTitle'=>'Access denied']);
                return;
            }
            $files=Investigation::getFiles($id);
            $findings=Investigation::getFindings($id);
            $events=Event::getByInvestigation($id);
            $entities=Entity::getByInvestigation($id);
            $approval=RoleWorkflow::approval($id);
            $ownApproval=RoleWorkflow::approval($id,$uid);
            $contributions=RoleWorkflow::caseContributions($id);
            $scoring=AnalysisRun::scoring($id);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        $this->view('reports/show', [
            'approval'=>$approval,
            'ownApproval'=>$ownApproval,
            'canExportFinal'=>($ownApproval!==null && ($_SESSION['user_role']??'')==='Lead Examiner'),
            'canExportDraft'=>($_SESSION['user_role']??'')==='Investigator',
            'contributions'=>$contributions,
            'pageTitle' => "Investigation Dossier — {$investigation['title']}",
            'investigation' => $investigation,
            'files' => $files,
            'findings' => $findings,
            'events' => $events,
            'entities' => $entities,
            'scoring' => $scoring,
            'generatedAt' => date('Y-m-d H:i:s T')
        ], 'report');
    }

    public function exportJson(Request $request, array $params): void
    {
        $this->export($params, true);
    }

    public function exportDraft(Request $request, array $params): void
    {
        $this->export($params, false);
    }

    public function finalStatus(Request $request,array $params): void
    {
        $id=(int)$params['id'];
        if (!$this->requireAccessibleInvestigation($id,true)) return;
        $uid=(int)$_SESSION['user_id'];
        $approval=RoleWorkflow::approval($id,$uid);
        if (($_SESSION['user_role']??'')!=='Lead Examiner' || !$approval) {
            $this->json(['error'=>'A current examiner approval is required.'],403);return;
        }
        $this->json(['snapshot'=>$approval['snapshot'],'revision'=>(int)$approval['revision']]);
    }

    private function export(array $params,bool $final): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id, true);
        if (!$investigation) {
            return;
        }

        $uid=(int)$_SESSION['user_id'];
        $db=Database::getConnection();
        $db->beginTransaction();
        try {
            Database::lockInvestigation($id);
            $investigation=Investigation::findAccessibleById($id,$uid);
            $role=User::findPublicById($uid)['role']??null;
            $approval=$final && $investigation && $role==='Lead Examiner' ? RoleWorkflow::approval($id,$uid) : null;
            if (!$investigation || ($final ? !$approval : $role!=='Investigator')) {
                $db->rollBack();
                $this->json(['error'=>$final?'Only the approving Lead Examiner can export a current final report.':'Only the assigned Investigator can export a draft.'],403);
                return;
            }
            $files = Investigation::getFiles($id);
            $findings = Investigation::getFindings($id);
            $events = Event::getByInvestigation($id);
            $entities = Entity::getByInvestigation($id);

            $payload = [
            'report_status'=>$final?'FINAL — EXAMINER REVIEWED':'DRAFT — NOT A FINAL REPORT',
            'approval'=>$approval ? ['reviewer'=>$approval['name'],'revision'=>(int)$approval['revision'],
                'reviewed_at'=>$approval['created_at'],'snapshot'=>$approval['snapshot'],'reason'=>$approval['note']] : null,
            'specialist_contributions'=>RoleWorkflow::caseContributions($id),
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

            $body=json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="tracelab-investigation-' . $id . ($final?'-final':'-draft') . '.json"');
        echo $body;
        exit;
    }
}
