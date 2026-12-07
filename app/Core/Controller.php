<?php
declare(strict_types=1);

namespace Tracelabs\Core;

use Tracelabs\Models\AuditModel;
use Tracelabs\Models\Investigation;

abstract class Controller
{
    /**
     * Ensure an authenticated session exists; otherwise redirect to /login or return 401 JSON.
     */
    protected function requireAuth(bool $asJson = false): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            if ($asJson) {
                $this->json(['error' => 'Authentication required'], 401);
            } else {
                $this->redirect('/login');
            }
            return null;
        }

        return (int)$_SESSION['user_id'];
    }

    /**
     * Load an investigation strictly owned by the currently authenticated user.
     */
    protected function requireOwnedInvestigation(int $investigationId, bool $asJson = false): ?array
    {
        $userId = $this->requireAuth($asJson);
        if ($userId === null) {
            return null;
        }

        $investigation = Investigation::findByIdForUser($investigationId, $userId);
        if (!$investigation) {
            if ($asJson) {
                $this->json(['error' => 'Investigation workspace not found or access denied'], 404);
            } else {
                $this->redirect('/investigations');
            }
            return null;
        }

        return $investigation;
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
