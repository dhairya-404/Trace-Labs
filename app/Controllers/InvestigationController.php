<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Inquiry;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\Event;
use Tracelabs\Models\Entity;
use Tracelabs\Models\User;
use Tracelabs\Services\CaseAccess;
use Tracelabs\Services\RoleWorkflow;

class InvestigationController extends Controller
{
    public function index(Request $request): void
    {
        $userId = $this->requireAuth();
        if ($userId === null) {
            return;
        }

        $investigations = Investigation::getAll($userId);
        $assignedInquiries = Inquiry::forUser($userId);

        $this->view('investigations/index', [
            'pageTitle' => 'Detective\'s Desk — Workspaces',
            'investigations' => $investigations,
            'assignedInquiries' => $assignedInquiries,
        ]);
    }

    public function create(Request $request): void
    {
        if ($this->requireAuth() === null) {
            return;
        }

        if (!$this->requireCaseWriter()) {
            return;
        }
        $this->view('investigations/create', [
            'pageTitle' => 'Create New Investigation Workspace'
        ]);
    }

    public function store(Request $request): void
    {
        $userId = $this->requireAuth();
        if ($userId === null) {
            return;
        }
        if (!$this->requireCaseWriter()) {
            return;
        }
        if (!$this->requireCsrf($request)) {
            return;
        }

        $title = trim((string)$request->post('title'));
        $description = trim((string)$request->post('description'));
        $analyst = trim((string)$request->post('lead_analyst', (string)($_SESSION['user_name'] ?? 'Lead Investigator')));

        $analyst = $analyst !== '' ? $analyst : (string)$_SESSION['user_name'];
        if ($title === '' || preg_match_all('/./us', $title) > 255 || preg_match_all('/./us', $analyst) > 128
            || preg_match_all('/./us', $description) > 10000) {
            http_response_code(422);
            $this->view('investigations/create', [
                'pageTitle' => 'Create New Investigation Workspace',
                'error' => 'Enter a title of up to 255 characters, a lead of up to 128 and a description of up to 10,000.',
                'old' => compact('title', 'description', 'analyst'),
            ]);
            return;
        }

        $db=\Tracelabs\Core\Database::getConnection();
        $db->beginTransaction();
        try {
            \Tracelabs\Services\StaffAccess::lockChanges();
            if (!$this->requireCaseWriter()) { $db->rollBack(); return; }
            $id = Investigation::create([
                'user_id' => $userId,
                'title' => $title,
                'description' => $description,
                'lead_analyst' => $analyst,
                'status' => 'Active'
            ]);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }

        $this->redirect("/investigations/{$id}/import");
    }

    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id);
        if (!$investigation) {
            return;
        }

        $files = Investigation::getFiles($id);
        $findings = Investigation::getFindings($id);
        $entities = Entity::getByInvestigation($id);
        $events = Event::getByInvestigation($id);

        $canManage = CaseAccess::canManage($investigation,(int)$_SESSION['user_id']);
        $this->view('investigations/show', [
            'canManage' => $canManage,
            'members' => $canManage ? CaseAccess::members($id) : [],
            'caseReviews' => RoleWorkflow::caseReviews($id),
            'contributions' => RoleWorkflow::caseContributions($id),
            'caseReady' => RoleWorkflow::caseReady($id),
            'pageTitle' => "Workspace: {$investigation['title']} — TraceLab",
            'investigation' => $investigation,
            'files' => $files,
            'findings' => $findings,
            'entities' => $entities,
            'events' => array_slice($events, 0, 100),
            'totalEvents' => count($events)
        ]);
    }

    /**
     * Real-data analytics endpoint for Desk charts (authenticated & ownership-checked).
     */
    public function analyticsData(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id, true);
        if (!$investigation) {
            return;
        }

        $range = (string)$request->get('range', 'all');
        $category = strtoupper(trim((string)$request->get('category', 'ALL')));

        $events = Event::getByInvestigation($id);
        $findings = Investigation::getFindings($id);

        if (!in_array($range, ['all', '1h', '24h', '7d'], true)
            || !in_array($category, ['ALL', 'AUTH', 'NETWORK', 'SYSTEM'], true)) {
            $this->json(['error' => 'Invalid time range or category'], 422);
            return;
        }
        // Optional date range filter relative to latest event timestamp
        $cutoffTs = null;
        if ($range !== 'all' && !empty($events)) {
            $timestamps = array_filter(array_map(fn($e) => strtotime((string)$e['timestamp']), $events));
            if (!empty($timestamps)) {
                $maxTs = max($timestamps);
                $cutoffTs = match ($range) {
                    '1h' => $maxTs - 3600,
                    '24h' => $maxTs - 86400,
                    '7d' => $maxTs - 604800,
                    default => null
                };
            }
        }

        $filteredEvents = array_values(array_filter($events, function ($e) use ($cutoffTs, $category) {
            if ($cutoffTs !== null) {
                $ts = strtotime((string)$e['timestamp']);
                if ($ts === false || $ts < $cutoffTs) {
                    return false;
                }
            }
            if ($category !== 'ALL' && $category !== '') {
                $action = strtoupper((string)($e['action'] ?? ''));
                $cat = Event::category($action);
                if ($cat !== $category) {
                    return false;
                }
            }
            return true;
        }));

        $filteredEventIds = array_flip(array_map(fn($e) => (int)$e['id'], $filteredEvents));
        $filteredFindings = array_values(array_filter($findings, fn($f) => isset($filteredEventIds[(int)$f['event_id']])));

        // 1. Hourly timeline buckets
        $buckets = [];
        foreach ($filteredEvents as $e) {
            $ts = strtotime((string)$e['timestamp']);
            $label = $ts ? gmdate('Y-m-d H:00', $ts) : substr((string)$e['timestamp'], 0, 13);
            if (!isset($buckets[$label])) {
                $buckets[$label] = ['total' => 0, 'flagged' => 0, 'ts' => $ts ?: 0];
            }
            $buckets[$label]['total']++;
            if (!empty($e['is_flagged'])) {
                $buckets[$label]['flagged']++;
            }
        }
        uasort($buckets, fn($a, $b) => $a['ts'] <=> $b['ts']);

        // 2. Top actions breakdown
        $actionCounts = [];
        foreach ($filteredEvents as $e) {
            $act = (string)($e['action'] ?? 'unknown');
            $actionCounts[$act] = ($actionCounts[$act] ?? 0) + 1;
        }
        arsort($actionCounts);
        $topActions = array_slice($actionCounts, 0, 8, true);

        // 3. Severity & Detection Source breakdown
        $severityCounts = ['CRITICAL' => 0, 'HIGH' => 0, 'MEDIUM' => 0, 'LOW' => 0];
        $sourceCounts = ['RULE_BASED' => 0];
        foreach ($filteredFindings as $f) {
            $sev = strtoupper((string)($f['severity'] ?? 'MEDIUM'));
            if (isset($severityCounts[$sev])) {
                $severityCounts[$sev]++;
            }
            $src = (string)($f['detection_source'] ?? '');
            $sourceCounts[$src] = ($sourceCounts[$src] ?? 0) + 1;
        }

        $this->json([
            'investigation_id' => $id,
            'filters' => ['range' => $range, 'category' => $category],
            'summary' => [
                'events' => count($filteredEvents),
                'findings' => count($filteredFindings)
            ],
            'timeline_series' => [
                'labels' => array_keys($buckets),
                'total' => array_values(array_map(fn($b) => $b['total'], $buckets)),
                'flagged' => array_values(array_map(fn($b) => $b['flagged'], $buckets)),
            ],
            'actions_series' => [
                'labels' => array_keys($topActions),
                'counts' => array_values($topActions),
            ],
            'severity_series' => [
                'labels' => array_keys($severityCounts),
                'counts' => array_values($severityCounts),
            ],
            'source_series' => [
                'labels' => array_map(\Tracelabs\Services\AnalysisRun::label(...), array_keys($sourceCounts)),
                'counts' => array_values($sourceCounts),
            ]
        ]);
    }
}
