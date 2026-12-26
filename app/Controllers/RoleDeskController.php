<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Database;
use Tracelabs\Core\Request;
use Tracelabs\Models\Inquiry;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\User;
use Tracelabs\Services\MLServiceClient;

class RoleDeskController extends Controller
{
    /**
     * 1. Lead Examiner — Command & Provenance Desk (/desk/examiner)
     */
    public function examiner(Request $request): void
    {
        $userId = $this->requireAuth();
        if ($userId === null) {
            return;
        }

        $investigations = Investigation::getAll($userId);
        $files = Database::fetchAll(
            "SELECT rf.*, i.title AS investigation_title
             FROM raw_files rf
             JOIN investigations i ON rf.investigation_id = i.id
             WHERE i.user_id = :uid
             ORDER BY rf.uploaded_at DESC
             LIMIT 25",
            ['uid' => $userId]
        );
        $inquiryCounts = User::canAccessIntake($userId) ? Inquiry::countsByStatus() : [];

        $this->view('desks/examiner', [
            'pageTitle' => 'Command & Provenance Desk — Lead Examiner',
            'investigations' => $investigations,
            'files' => $files,
            'inquiryCounts' => $inquiryCounts,
        ]);
    }

    /**
     * 2. Incident Responder — Rapid Triage & Containment Desk (/desk/responder)
     */
    public function responder(Request $request): void
    {
        $userId = $this->requireAuth();
        if ($userId === null) {
            return;
        }

        $investigations = Investigation::getAll($userId);
        $alerts = Database::fetchAll(
            "SELECT f.*, e.timestamp, e.account, e.ip_address, e.action, i.title AS investigation_title
             FROM findings f
             JOIN events e ON f.event_id = e.id
             JOIN investigations i ON f.investigation_id = i.id
             WHERE i.user_id = :uid
             ORDER BY CASE f.severity WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 ELSE 4 END, e.timestamp DESC
             LIMIT 30",
            ['uid' => $userId]
        );

        $critCount = 0;
        $highCount = 0;
        foreach ($alerts as $a) {
            if ($a['severity'] === 'CRITICAL') $critCount++;
            elseif ($a['severity'] === 'HIGH') $highCount++;
        }

        $this->view('desks/responder', [
            'pageTitle' => 'Rapid Triage & Containment Desk — Incident Responder',
            'investigations' => $investigations,
            'alerts' => $alerts,
            'critCount' => $critCount,
            'highCount' => $highCount,
        ]);
    }

    /**
     * 3. Threat Intel Analyst — Threat Intel & Entity Graph Lab (/desk/intel)
     */
    public function intel(Request $request): void
    {
        $userId = $this->requireAuth();
        if ($userId === null) {
            return;
        }

        $investigations = Investigation::getAll($userId);
        $entities = Database::fetchAll(
            "SELECT en.*, i.title AS investigation_title
             FROM entities en
             JOIN investigations i ON en.investigation_id = i.id
             WHERE i.user_id = :uid
             ORDER BY en.event_count DESC
             LIMIT 30",
            ['uid' => $userId]
        );

        $ipCount = 0;
        $accCount = 0;
        $devCount = 0;
        foreach ($entities as $en) {
            if ($en['type'] === 'ip') $ipCount++;
            elseif ($en['type'] === 'account') $accCount++;
            else $devCount++;
        }

        $this->view('desks/intel', [
            'pageTitle' => 'Threat Intel & Entity Graph Lab — Threat Intel Analyst',
            'investigations' => $investigations,
            'entities' => $entities,
            'ipCount' => $ipCount,
            'accCount' => $accCount,
            'devCount' => $devCount,
        ]);
    }

    /**
     * 4. Legal Auditor / Faculty Evaluator — Compliance & Audit Desk (/desk/auditor)
     */
    public function auditor(Request $request): void
    {
        $userId = $this->requireAuth();
        if ($userId === null) {
            return;
        }

        $investigations = Investigation::getAll($userId);
        $evalReport = MLServiceClient::getEvaluationReport();
        $totalFiles = 0;
        $totalFindings = 0;
        foreach ($investigations as $inv) {
            $totalFiles += (int)$inv['file_count'];
            $totalFindings += (int)$inv['finding_count'];
        }

        $this->view('desks/auditor', [
            'pageTitle' => 'Compliance & Audit Desk — Legal Auditor',
            'investigations' => $investigations,
            'evalReport' => $evalReport,
            'totalFiles' => $totalFiles,
            'totalFindings' => $totalFindings,
        ]);
    }
}
