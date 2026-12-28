<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Core\Security;
use Tracelabs\Models\Inquiry;
use Tracelabs\Models\User;
use Tracelabs\Services\DispatchPolicy;

class InquiryController extends Controller
{
    /**
     * Public endpoint: store an investigation inquiry submitted from the landing page.
     */
    public function store(Request $request): void
    {
        Security::ensureSession();
        if (!$this->requireCsrf($request, true)) {
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if (!Security::checkRateLimit('inquiry:' . $ip, 10, 300)) {
            $this->json(['ok' => false, 'error' => 'Too many inquiry submissions. Please wait a few minutes.'], 429);
            return;
        }

        $company = trim((string)$request->post('company', ''));
        $email = trim((string)$request->post('contact_email', ''));
        $urgency = trim((string)$request->post('urgency', ''));
        $details = trim((string)$request->post('details', ''));

        $rawSources = $request->post('sources', []);
        if (is_array($rawSources)) {
            $allowedSources = ['windows', 'firewall', 'linux', 'cloud', 'web'];
            if (array_diff($rawSources, $allowedSources)) {
                $this->json(['error' => 'Choose valid log sources.'], 422);
                return;
            }
            $filtered = array_values(array_intersect($allowedSources, array_map('strval', $rawSources)));
            $sources = implode(', ', $filtered);
        } else {
            $this->json(['error' => 'Choose valid log sources.'], 422);
            return;
        }

        $allowedUrgency = ['critical', 'insider', 'audit', 'enterprise', 'support'];
        if (preg_match_all('/./us', $company) < 2 || preg_match_all('/./us', $company) > 160) {
            $this->json(['ok' => false, 'error' => 'Please enter a valid organization name (2–160 characters).'], 422);
            return;
        }
        if (strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['ok' => false, 'error' => 'Please enter a valid contact email address.'], 422);
            return;
        }
        if (!in_array($urgency, $allowedUrgency, true)) {
            $this->json(['ok' => false, 'error' => 'Please select an engagement urgency level.'], 422);
            return;
        }

        if (in_array($urgency, ['critical', 'insider', 'support'], true) && preg_match_all('/./us', $details) < 10) {
            $this->json(['ok' => false, 'error' => 'Please provide at least 10 characters describing the issue, without passwords or sensitive evidence.'], 422);
            return;
        }
        if (preg_match_all('/./us', $details) > 2000) {
            $this->json(['ok' => false, 'error' => 'Please keep the description to 2000 characters or fewer.'], 422);
            return;
        }

        $created = Inquiry::create([
            'company' => $company,
            'contact_email' => $email,
            'urgency' => $urgency,
            'sources' => $sources,
            'details' => $details,
        ]);

        $this->json([
            'ok' => true,
            'id' => $created['id'],
            'docket_code' => $created['docket_code'],
        ], 201);
    }

    private function requireIntakeAdmin(): ?int
    {
        $userId = $this->requireAuth();
        if ($userId === null) {
            return null;
        }
        if (!User::canAccessIntake($userId)) {
            http_response_code(403);
            $this->view('errors/403', [
                'pageTitle' => '403 — Access Denied',
                'message' => 'Intake Desk access requires explicit administrator authorization.'
            ]);
            return null;
        }
        return $userId;
    }

    /**
     * Authenticated Admin / Office Intake Desk: view and triage submitted inquiries.
     */
    public function index(Request $request): void
    {
        $actor = $this->requireIntakeAdmin();
        if ($actor === null) return;

        $statusFilter = strtoupper(trim((string)$request->get('status', '')));
        if (!in_array($statusFilter, ['NEW', 'IN_REVIEW', 'ASSIGNED', 'CLOSED'], true)) {
            $statusFilter = null;
        }

        $urgency = strtolower(trim((string)$request->get('urgency', '')));
        if (!in_array($urgency, ['critical','insider','audit','enterprise','support'], true)) $urgency = null;
        $search = trim((string)$request->get('q', ''));
        if (mb_strlen($search) > 128) { $this->json(['error'=>'Search is too long.'], 422); return; }
        $page = filter_var($request->get('page', 1), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 1;
        $queue = Inquiry::queue($statusFilter, $urgency, $search, $page);
        $officers = Inquiry::officers();
        foreach ($queue['items'] as &$inq) {
            $inq['eligible'] = DispatchPolicy::rank($inq['urgency'], $officers);
            $inq['preferred'] = DispatchPolicy::compatibleRoles($inq['urgency'])[0] ?? 'None';
            $inq['history'] = Inquiry::history((int)$inq['id']);
        }
        unset($inq);
        $this->view('inquiries/index', [
            'pageTitle' => 'Inquiry Command Center',
            'queue' => $queue,
            'counts' => Inquiry::countsByStatus(),
            'officers' => $officers,
            'authority' => User::intakeAuthority($actor),
            'activeStatus' => $statusFilter ?? 'ALL',
            'activeUrgency' => $urgency ?? '',
            'search' => $search,
            'updated' => ($request->get('updated') === '1'),
            'dispatched' => ($request->get('dispatched') === '1'),
        ]);
    }

    /**
     * Dispatch an inquiry to a connected TraceLab user by creating an investigation workspace for them.
     */
    public function dispatch(Request $request, array $params): void
    {
        $actor = $this->requireIntakeAdmin();
        if ($actor === null || !$this->requireCsrf($request)) return;
        $inquiryId = (int)($params['id'] ?? 0);
        $target = filter_var($request->post('assigned_user_id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]);
        $brief = trim((string)$request->post('brief', ''));
        if (!$target || $brief === '' || mb_strlen($brief) > 1000) {
            $this->json(['error' => 'Select an eligible officer and supply a task brief (1–1,000 characters).'], 422);
            return;
        }
        $result = Inquiry::dispatch($inquiryId, $actor, (int)$target, $brief);
        if ($result !== 200) {
            $this->json(['error' => 'Docket unavailable, already assigned, or recipient is not an approved compatible officer. Refresh the command center.'], $result);
            return;
        }

        $this->redirect('/inquiries?dispatched=1');
    }

    /**
     * Authenticated endpoint: update an inquiry's triage status and assignee.
     */
    public function updateStatus(Request $request, array $params): void
    {
        $actor = $this->requireIntakeAdmin();
        if ($actor === null || !$this->requireCsrf($request)) return;
        $id = (int)($params['id'] ?? 0);
        $status = strtoupper(trim((string)$request->post('status', '')));
        $result = Inquiry::updateStatus($id, $status, $actor);
        if ($result !== 200) {
            $this->json(['error' => 'Status unavailable for this docket. Refresh the intake desk.'], $result);
            return;
        }
        $this->redirect('/inquiries?updated=1');
    }
}
