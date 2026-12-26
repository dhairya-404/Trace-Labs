<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Core\Security;
use Tracelabs\Models\Inquiry;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\User;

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

        $rawSources = $_POST['sources'] ?? [];
        if (is_array($rawSources)) {
            $allowedSources = ['windows', 'firewall', 'linux', 'cloud', 'web'];
            $filtered = array_values(array_intersect($allowedSources, array_map('strval', $rawSources)));
            $sources = implode(', ', $filtered);
        } else {
            $sources = '';
        }

        $allowedUrgency = ['critical', 'insider', 'audit', 'enterprise', 'support'];
        if (strlen($company) < 2 || strlen($company) > 160) {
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

        if (in_array($urgency, ['critical', 'insider', 'support'], true) && strlen($details) < 10) {
            $this->json(['ok' => false, 'error' => 'Please provide at least 10 characters describing the issue, without passwords or sensitive evidence.'], 422);
            return;
        }
        if (strlen($details) > 2000) {
            $this->json(['ok' => false, 'error' => 'Please keep the description to 2000 characters or fewer.'], 422);
            return;
        }

        $created = Inquiry::create([
            'company' => $company,
            'contact_email' => $email,
            'urgency' => $urgency,
            'sources' => $sources,
            'details' => substr($details, 0, 2000),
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
        if ($this->requireIntakeAdmin() === null) {
            return;
        }

        $statusFilter = strtoupper(trim((string)$request->get('status', '')));
        if (!in_array($statusFilter, ['NEW', 'IN_REVIEW', 'ASSIGNED', 'CLOSED'], true)) {
            $statusFilter = null;
        }

        $inquiries = Inquiry::all($statusFilter);
        $counts = Inquiry::countsByStatus();
        $connectedUsers = User::getAllPublic();

        $this->view('inquiries/index', [
            'pageTitle' => 'Intake Queries — Admin & Office Desk',
            'inquiries' => $inquiries,
            'counts' => $counts,
            'connectedUsers' => $connectedUsers,
            'connectedUserCount' => count($connectedUsers),
            'activeStatus' => $statusFilter ?? 'ALL',
            'updated' => ($request->get('updated') === '1'),
            'dispatched' => ($request->get('dispatched') === '1'),
        ]);
    }

    /**
     * Dispatch an inquiry to a connected TraceLab user by creating an investigation workspace for them.
     */
    public function dispatch(Request $request, array $params): void
    {
        if ($this->requireIntakeAdmin() === null) {
            return;
        }
        if (!$this->requireCsrf($request)) {
            return;
        }

        $inquiryId = (int)($params['id'] ?? 0);
        $targetUserId = (int)$request->post('assigned_user_id', 0);

        $targetUser = $targetUserId > 0 ? User::findPublicById($targetUserId) : null;
        $all = Inquiry::all();
        $inquiry = null;
        foreach ($all as $row) {
            if ((int)$row['id'] === $inquiryId) {
                $inquiry = $row;
                break;
            }
        }

        if ($inquiry && $targetUser) {
            $newInvId = Investigation::create([
                'user_id' => (int)$targetUser['id'],
                'title' => "{$inquiry['docket_code']} — {$inquiry['company']}",
                'description' => "Dispatched from Intake Desk ({$inquiry['urgency']}). Contact: {$inquiry['contact_email']}. Sources: {$inquiry['sources']}. {$inquiry['details']}",
                'lead_analyst' => $targetUser['name'],
                'status' => 'Active',
            ]);
            Inquiry::updateStatus($inquiryId, 'ASSIGNED', $targetUser['name'], (int)$targetUser['id'], $newInvId);
        }

        $this->redirect('/inquiries?dispatched=1');
    }

    /**
     * Authenticated endpoint: update an inquiry's triage status and assignee.
     */
    public function updateStatus(Request $request, array $params): void
    {
        if ($this->requireIntakeAdmin() === null) {
            return;
        }
        if (!$this->requireCsrf($request)) {
            return;
        }

        $id = (int)($params['id'] ?? 0);
        $status = strtoupper(trim((string)$request->post('status', 'NEW')));
        $assignedTo = trim((string)$request->post('assigned_to', ''));

        if ($id > 0) {
            Inquiry::updateStatus($id, $status, substr($assignedTo, 0, 128));
        }

        $this->redirect('/inquiries?updated=1');
    }
}
