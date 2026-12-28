<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Services\RuleEngine;
use Tracelabs\Services\MLServiceClient;
use Tracelabs\Services\AnalysisRun;

class DetectionController extends Controller
{
    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireOwnedInvestigation($id);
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
        $investigation = $this->requireOwnedInvestigation($id);
        if (!$investigation) {
            return;
        }
        if (!$this->requireCaseWriter()) {
            return;
        }
        if (!$this->requireCsrf($request)) {
            return;
        }

        RuleEngine::analyze($id);
        MLServiceClient::scoreInvestigation($id);
        $this->redirect("/investigations/{$id}/detections?analyzed=1");
    }
}
