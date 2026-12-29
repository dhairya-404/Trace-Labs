<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Database;
use Tracelabs\Core\Request;
use Tracelabs\Models\Inquiry;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\User;
use Tracelabs\Services\RoleProfile;
use Tracelabs\Services\CaseAccess;
use Tracelabs\Services\RoleWorkflow;

final class RoleDeskController extends Controller
{
    public function home(Request $request): void
    {
        if ($this->requireAuth() !== null) $this->redirect(RoleProfile::home($_SESSION['user_role'] ?? null));
    }

    private function roleUser(string $kind): ?int
    {
        $uid = $this->requireAuth();
        if ($uid === null) return null;
        $user = User::findPublicById($uid);
        if (!$user || RoleProfile::home($user['role']) !== '/desk/' . $kind) {
            $this->deny('This workspace is reserved for its corresponding role.');
            return null;
        }
        return $uid;
    }

    private function deny(string $message, int $status = 403): void
    {
        http_response_code($status);
        $this->view('errors/workflow', ['pageTitle' => 'Workspace action unavailable', 'message' => $message, 'status' => $status]);
    }

    private function ownFiles(int $uid): array
    {
        return Database::fetchAll(
            'SELECT rf.*, i.title AS investigation_title FROM raw_files rf
             JOIN investigations i ON rf.investigation_id=i.id WHERE '.CaseAccess::predicate().'
             ORDER BY rf.uploaded_at DESC, rf.id DESC LIMIT 100', [$uid,$uid]);
    }

    public function examiner(Request $request): void
    {
        $uid = $this->roleUser('examiner');
        if ($uid === null) return;
        $cases = Investigation::getAll($uid);
        $records = RoleWorkflow::latest($uid, 'examiner');
        foreach ($cases as &$case) {
            $record = $records[$case['id']] ?? null;
            $case['review'] = $record;
            $case['snapshot'] = RoleWorkflow::caseSnapshot((int)$case['id']);
            $case['stale'] = $record && $record['snapshot'] !== $case['snapshot'];
            $case['ready'] = RoleWorkflow::caseReady((int)$case['id']);
        }
        unset($case);
        $this->view('desks/examiner', [
            'pageTitle' => 'Case Command — Lead Examiner',
            'investigations' => $cases,
            'files' => $this->ownFiles($uid),
            'inquiryCounts' => User::canAccessIntake($uid) ? Inquiry::countsByStatus() : [],
        ]);
    }

    public function responder(Request $request): void
    {
        $uid = $this->roleUser('responder');
        if ($uid === null) return;
        $filter = (string)$request->get('severity', 'ALL');
        if (!in_array($filter, ['ALL','CRITICAL','HIGH','MEDIUM','LOW'], true)) {
            $this->deny('Unsupported severity filter.', 422);
            return;
        }
        $counts = Database::fetchAll('SELECT f.severity, COUNT(*) AS total FROM active_findings f JOIN investigations i ON i.id=f.investigation_id WHERE '.CaseAccess::predicate().' GROUP BY f.severity', [$uid,$uid]);
        $counts = array_column($counts, 'total', 'severity');
        $sql = "SELECT f.*, e.timestamp, e.account, e.ip_address, e.action, i.title AS investigation_title
             FROM active_findings f JOIN events e ON f.event_id=e.id AND f.investigation_id=e.investigation_id
             JOIN investigations i ON f.investigation_id=i.id WHERE " . CaseAccess::predicate();
        $params = [$uid,$uid];
        if ($filter !== 'ALL') { $sql .= ' AND f.severity=?'; $params[] = $filter; }
        $alerts = Database::fetchAll($sql . " ORDER BY CASE f.severity WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 ELSE 4 END, e.timestamp DESC, f.id DESC LIMIT 100", $params);
        $this->view('desks/responder', [
            'pageTitle' => 'Incident Triage Center',
            'assignedDocketCount' => Inquiry::activeCountForUser($uid),
            'investigations' => Investigation::getAll($uid), 'alerts' => $alerts,
            'counts' => $counts, 'filter' => $filter,
            'records' => RoleWorkflow::latest($uid, 'responder'),
        ]);
    }

    public function intel(Request $request): void
    {
        $uid = $this->roleUser('intel');
        if ($uid === null) return;
        $type = (string)$request->get('type', 'ALL');
        $query = trim((string)$request->get('q', ''));
        $watch = $request->get('watch') === '1';
        if (!in_array($type, ['ALL','ip','account','device'], true) || strlen($query) > 128) {
            $this->deny('Unsupported entity filter.', 422);
            return;
        }
        $counts = Database::fetchAll('SELECT en.type,COUNT(*) AS total FROM entities en JOIN investigations i ON i.id=en.investigation_id WHERE '.CaseAccess::predicate().' GROUP BY en.type', [$uid,$uid]);
        $counts = array_column($counts, 'total', 'type');
        $records = RoleWorkflow::latest($uid, 'intel');
        $sql = 'SELECT en.*, i.title AS investigation_title FROM entities en JOIN investigations i ON i.id=en.investigation_id WHERE '.CaseAccess::predicate();
        $params = [$uid,$uid];
        if ($type !== 'ALL') { $sql .= ' AND en.type=?'; $params[]=$type; }
        if ($query !== '') { $sql .= ' AND LOWER(en.value) LIKE ?'; $params[] = '%' . mb_strtolower($query) . '%'; }
        if ($watch) {
            $sql .= " AND EXISTS (SELECT 1 FROM role_workflow_records w WHERE w.user_id=? AND w.investigation_id=i.id AND w.kind='intel' AND w.subject_id=en.id AND w.state IN ('WATCH','INVESTIGATE') AND ".RoleWorkflow::specialistRecordPredicate('i','w')." AND NOT EXISTS (SELECT 1 FROM role_workflow_records n WHERE n.user_id=w.user_id AND n.kind=w.kind AND n.subject_id=w.subject_id AND n.revision>w.revision))";
            $params[]=$uid;
        }
        $entities = Database::fetchAll($sql . ' ORDER BY en.event_count DESC, en.id LIMIT 100', $params);
        $this->view('desks/intel', [
            'pageTitle' => 'Threat Intelligence Lab',
            'assignedDocketCount' => Inquiry::activeCountForUser($uid), 'investigations' => Investigation::getAll($uid),
            'entities' => $entities, 'counts' => $counts, 'records' => $records,
            'type' => $type, 'query' => $query, 'watch' => $watch,
        ]);
    }

    public function auditor(Request $request): void
    {
        $uid = $this->roleUser('auditor');
        if ($uid === null) return;
        $this->renderAuditor($uid);
    }

    private function renderAuditor(int $uid, ?array $comparison = null): void
    {
        $cases = Investigation::getAll($uid);
        $this->view('desks/auditor', [
            'pageTitle' => 'Evidence Audit Center',
            'investigations' => $cases, 'files' => $this->ownFiles($uid),
            'totalFiles' => array_sum(array_column($cases, 'file_count')),
            'totalFindings' => array_sum(array_column($cases, 'finding_count')),
            'comparison' => $comparison, 'sampleSha' => $this->exercise()['sha'],
        ]);
    }

    public function compare(Request $request): void
    {
        $uid = $this->roleUser('auditor');
        if ($uid === null || !$this->requireCsrf($request)) return;
        $id = (string)$request->post('file_id','');
        $digest = strtolower(trim((string)$request->post('digest', '')));
        if (($id!=='sample' && !filter_var($id, FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])) || !preg_match('/^[a-f0-9]{64}$/D', $digest)) {
            $this->deny('Choose an owned artifact and enter a 64-character SHA-256 digest.', 422);
            return;
        }
        if ($id==='sample') {
            $this->renderAuditor($uid,['filename'=>'Bundled synthetic CSV', 'match'=>hash_equals($this->exercise()['sha'],$digest)]);
            return;
        }
        $file = Database::fetch('SELECT rf.* FROM raw_files rf JOIN investigations i ON i.id=rf.investigation_id WHERE rf.id=? AND i.user_id=?', [$id,$uid]);
        if (!$file) { $this->deny('Artifact unavailable.'); return; }
        $this->renderAuditor($uid, ['filename'=>$file['filename'], 'match'=>hash_equals(strtolower($file['sha256_hash']), $digest)]);
    }

    private function exercise(): array
    {
        $path = __DIR__ . '/../../sample_data/scenario_1_brute_force.csv';
        $fp = fopen($path, 'r');
        $headers = fgetcsv($fp, 0, ',', '"', '');
        $rows = [];
        while (($row = fgetcsv($fp, 0, ',', '"', '')) !== false) {
            if (count($row) === count($headers)) $rows[] = array_combine($headers, $row);
        }
        fclose($fp);
        return ['rows'=>$rows, 'sha'=>hash_file('sha256',$path),
            'failed'=>count(array_filter($rows, static fn($r)=>$r['action']==='login_failed' && $r['account']==='admin.finance'))];
    }

    public function faculty(Request $request): void
    {
        $uid = $this->roleUser('faculty');
        if ($uid === null) return;
        $this->view('desks/faculty', [
            'pageTitle'=>'Faculty Evaluation Lab', 'exercise'=>$this->exercise(),
            'investigations'=>Investigation::getAll($uid),
            'assessment'=>RoleWorkflow::latest($uid,'faculty')[$uid] ?? null,
        ]);
    }

    public function assess(Request $request): void
    {
        $uid = $this->roleUser('faculty');
        if ($uid === null || !$this->requireCsrf($request)) return;
        $count = filter_var($request->post('failed'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>1000]]);
        $integrity=(string)$request->post('integrity','');
        $model=(string)$request->post('model','');
        if ($count === false || !in_array($integrity,['bytes','identity','encryption'],true) || !in_array($model,['lead','proof','probability'],true)) {
            $this->deny('Complete all three assessment questions.',422); return;
        }
        $exercise=$this->exercise();
        $score=(int)($count===$exercise['failed'])+(int)($integrity==='bytes')+(int)($model==='lead');
        $db=Database::getConnection(); $db->beginTransaction();
        try {
            // Serialize revisions for this account, on both supported drivers.
            if ($db->getAttribute(\PDO::ATTR_DRIVER_NAME)==='pgsql') Database::query('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]);
            else Database::query('UPDATE users SET role=role WHERE id=?',[$uid]);
            RoleWorkflow::append($uid,null,'faculty',$uid,(string)$score,json_encode(['failed'=>$count,'integrity'=>$integrity,'model'=>$model], JSON_THROW_ON_ERROR),$exercise['sha']);
            $db->commit();
        } catch (\Throwable $e) { $db->rollBack(); throw $e; }
        $this->redirect('/desk/faculty#assessment');
    }

    public function record(Request $request, array $params): void
    {
        $kind = (string)$params['kind'];
        if (!isset(RoleWorkflow::OPTIONS[$kind])) { $this->deny('Unknown workflow.',404); return; }
        $uid = $this->roleUser($kind);
        if ($uid === null || !$this->requireCsrf($request)) return;
        $case = filter_var($request->post('investigation_id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $subject = filter_var($request->post('subject_id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $state = (string)$request->post('state','');
        $note = trim((string)$request->post('note',''));
        if (!$case || !$subject || !isset(RoleWorkflow::OPTIONS[$kind][$state]) || $note === '' || mb_strlen($note)>1000) {
            $this->deny('Select a valid decision and write a reason (1–1,000 characters).',422); return;
        }
        $owned=Investigation::findAccessibleById($case,$uid);
        if (!$owned) { $this->deny('Investigation unavailable.'); return; }
        $db=Database::getConnection(); $db->beginTransaction();
        try {
            Database::lockInvestigation($case);
            $owned=Investigation::findAccessibleById($case,$uid);
            $valid=$owned && RoleProfile::home(User::findPublicById($uid)['role'] ?? null) === '/desk/'.$kind && match($kind) {
                'examiner' => $case===$subject,
                'responder' => (bool)Database::fetch('SELECT id FROM active_findings WHERE id=? AND investigation_id=?',[$subject,$case]),
                'intel' => (bool)Database::fetch('SELECT id FROM entities WHERE id=? AND investigation_id=?',[$subject,$case]),
            };
            if (!$valid) { $db->rollBack(); $this->deny('Selected item unavailable or no longer current.'); return; }
            if ($kind==='examiner' && $state==='REVIEWED' && !RoleWorkflow::caseReady($case)) {
                $db->rollBack(); $this->deny('The case must contain evidence and complete, current rule and scoring analyses before final approval.',422); return;
            }
            $snapshot=$kind==='examiner' ? RoleWorkflow::caseSnapshot($case) : '';
            if ($kind==='examiner' && !hash_equals($snapshot,(string)$request->post('snapshot',''))) {
                $db->rollBack(); $this->deny('Evidence or analysis changed; reopen the desk and review the current version.',409); return;
            }
            if (in_array($kind,['responder','intel'],true)) {
                $epoch=RoleWorkflow::specialistEpoch($case,$uid);
                $posted=(string)$request->post('access_epoch','');
                // Previously open legacy forms have no epoch; only owners or an unchanged first grant can safely accept them.
                if ($epoch===null || ($posted!=='' ? !hash_equals($epoch,$posted) : !in_array($epoch,['OWNER','GRANT:1'],true))) {
                    $db->rollBack(); $this->deny('Case assignment changed; reopen your desk and record a fresh decision.',409); return;
                }
            }
            RoleWorkflow::append($uid,$case,$kind,$subject,$state,$note,$snapshot);
            $db->commit();
        } catch (\Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        $this->redirect('/desk/'.$kind.'?saved=1');
    }
}
