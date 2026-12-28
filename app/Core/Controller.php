<?php
declare(strict_types=1);

namespace Tracelabs\Core;

use Tracelabs\Models\AuditModel;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\User;

abstract class Controller
{
    /**
     * Ensure an authenticated session exists; otherwise redirect to /login or return 401 JSON.
     */
    protected function requireAuth(bool $asJson = false): ?int
    {
        Security::ensureSession();

        if (empty($_SESSION['user_id'])) {
            if ($asJson) {
                $this->json(['error' => 'Authentication required'], 401);
            } else {
                $requestUri = $_SERVER['REQUEST_URI'] ?? '';
                $nextParam = Security::isSafeRedirectPath($requestUri) && $requestUri !== '/login' && $requestUri !== '/logout'
                    ? '?next=' . urlencode($requestUri)
                    : '';
                $this->redirect('/login' . $nextParam);
            }
            return null;
        }

        $user = User::findPublicById((int)$_SESSION['user_id']);
        if (!$user || !\Tracelabs\Services\StaffAccess::validSession((int)$_SESSION['user_id'],$_SESSION['staff_version'] ?? null)) {
            unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name'], $_SESSION['staff_version']);
            Security::clearSessionCookie();
            if ($asJson) $this->json(['error'=>'Authentication required'],401);
            else $this->redirect('/login');
            return null;
        }
        $_SESSION['user_role'] = $user['role'];
        return (int)$user['id'];
    }

    /**
     * Load an investigation owned by or explicitly assigned to the currently authenticated user.
     * Returns 401 when unauthenticated, 404 when missing, and 403 when inaccessible.
     */
    protected function requireAccessibleInvestigation(int $investigationId, bool $asJson = false): ?array
    {
        $userId = $this->requireAuth($asJson);
        if ($userId === null) {
            return null;
        }

        $investigation = Investigation::findAccessibleById($investigationId, $userId);
        if ($investigation) {
            return $investigation;
        }

        $exists = Investigation::findById($investigationId);
        if (!$exists) {
            if ($asJson) {
                $this->json(['error' => 'Investigation workspace not found'], 404);
            } else {
                http_response_code(404);
                $this->view('errors/404', ['uri' => $_SERVER['REQUEST_URI'] ?? '']);
            }
            return null;
        }

        if ($asJson) {
            $this->json(['error' => 'Forbidden: You do not have permission to access this investigation'], 403);
        } else {
            http_response_code(403);
            $this->view('errors/403', ['pageTitle' => 'Access Denied — TraceLab']);
        }
        return null;
    }

    /** Only Investigators can create cases, append evidence or rerun analysis. */
    protected function requireCaseWriter(): bool
    {
        $user = User::findPublicById((int)($_SESSION['user_id'] ?? 0));
        if (!$user || !\Tracelabs\Services\StaffAccess::active((int)$user['id']) || \Tracelabs\Services\RoleProfile::isReadOnly($user['role'])) {
            http_response_code(403);
            $this->view('errors/403', ['pageTitle' => 'Review-only workspace', 'message' => 'Only Investigators can create cases, upload evidence or run analysis. Your specialist role can work on cases assigned to you.']);
            return false;
        }
        return true;
    }

    /**
     * Verify CSRF token on state-changing POST requests.
     */
    protected function requireCsrf(Request $request, bool $asJson = false): bool
    {
        $token = $request->post('csrf_token');
        if ($token === null) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        }

        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            if ($asJson) {
                $this->json(['error' => 'Invalid or missing CSRF token'], 403);
            } else {
                http_response_code(403);
                $this->view('errors/403', [
                    'pageTitle' => 'Security Check Failed — TraceLab',
                    'message' => 'Your session security token expired or is invalid. Please refresh the page and try again.'
                ]);
            }
            return false;
        }
        return true;
    }

    protected function view(string $template, array $data = [], string $layout = 'main'): void
    {
        View::render($template, $data, $layout);
    }

    protected function json(array $data, int $statusCode = 200): void
    {
        Response::json($data, $statusCode);
    }

    protected function redirect(string $url): void
    {
        Response::redirect($url);
    }

    protected function audit(string $action, string $entityType, ?int $entityId, string $actor = 'Lead Analyst', array $details = []): void
    {
        AuditModel::record([
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'actor' => $actor,
            'details' => json_encode($details, JSON_UNESCAPED_SLASHES),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);
    }
}
