<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Services\RuleEngine;
use Tracelabs\Services\CaseAccessDenied;
use Tracelabs\Services\MLServiceClient;
use Tracelabs\Services\AnalysisRun;

class DetectionController extends Controller
{
    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id);
        if (!$investigation) {
            return;
        }

        $findings = Investigation::getFindings($id);

        $ruleCount = 0;
        $mlCount = 0;
        foreach ($findings as $f) {
            if ($f['detection_source'] === 'RULE_BASED') $ruleCount++;
            else $mlCount++;
        }

        $this->view('detections/index', [
            'pageTitle' => "Anomaly Triage — {$investigation['title']}",
            'investigation' => $investigation,
            'findings' => $findings,
            'ruleCount' => $ruleCount,
            'mlCount' => $mlCount,
            'scoring' => AnalysisRun::scoring($id)
        ]);
    }

    public function rerun(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id);
        if (!$investigation) {
            return;
        }
        if (!$this->requireCaseWriter()) {
            return;
        }
        if (!$this->requireCsrf($request)) {
            return;
        }

        try {
            RuleEngine::analyze($id, (int)$_SESSION['user_id']);
            MLServiceClient::scoreInvestigation($id, (int)$_SESSION['user_id']);
        } catch (CaseAccessDenied $e) {
            http_response_code(403);
            $this->view('errors/403',['pageTitle'=>'Access denied','message'=>'Investigation access is no longer available.']);
            return;
        }
        $this->redirect("/investigations/{$id}/detections?analyzed=1");
    }
}
