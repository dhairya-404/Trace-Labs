<?php
declare(strict_types=1);

// Security Headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'none'; object-src 'none'; form-action 'self'");

/**
 * TraceLab Front Controller & HTTP Dispatcher
 * 6th-Semester Degree Capstone Project
 */

// 1. Secure Session start (moved after autoloader so Security class is available)

// 1.1 Direct static asset dispatch for edge & serverless compatibility
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($requestPath === '/favicon.svg' || $requestPath === '/favicon.ico') {
    header('Content-Type: image/svg+xml');
    header('Cache-Control: public, max-age=86400');
    if (file_exists(__DIR__ . '/favicon.svg')) {
        readfile(__DIR__ . '/favicon.svg');
        exit;
    }
}
if ($requestPath === '/robots.txt') {
    header('Content-Type: text/plain');
    if (file_exists(__DIR__ . '/robots.txt')) {
        readfile(__DIR__ . '/robots.txt');
        exit;
    }
}
if ($requestPath === '/sitemap.xml') {
    header('Content-Type: application/xml');
    if (file_exists(__DIR__ . '/sitemap.xml')) {
        readfile(__DIR__ . '/sitemap.xml');
        exit;
    }
}

// 2. PSR-4 Class Autoloader for Pure PHP Architecture
spl_autoload_register(function (string $class) {
    $prefix = 'Tracelabs\\';
    $baseDir = __DIR__ . '/../app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

use Tracelabs\Core\Router;
use Tracelabs\Core\Request;
use Tracelabs\Core\Security;
use Tracelabs\Controllers\AuthController;
use Tracelabs\Controllers\StaffController;
use Tracelabs\Controllers\InvestigationController;
use Tracelabs\Controllers\CaseAccessController;
use Tracelabs\Controllers\ImportController;
use Tracelabs\Controllers\TimelineController;
use Tracelabs\Controllers\GraphController;
use Tracelabs\Controllers\DetectionController;
use Tracelabs\Controllers\ReportController;
use Tracelabs\Controllers\LandingController;
use Tracelabs\Controllers\InquiryController;
use Tracelabs\Controllers\RoleDeskController;

date_default_timezone_set('UTC');
ini_set('display_errors', '0');
ob_start();
set_exception_handler(static function (Throwable $error): void {
    while (ob_get_level()) {
        ob_end_clean();
    }
    $invalid = $error instanceof InvalidArgumentException;
    if (!$invalid) {
        // Preserve SQLSTATE (e.g. 25P02) without logging SQL, form data or credentials.
        $state = (string)$error->getCode();
        error_log(sprintf('TraceLab request failed (%s, %s, %s:%d)', get_class($error),
            preg_match('/^[A-Z0-9]{5}$/D', $state) ? $state : 'unknown',
            basename($error->getFile()), $error->getLine()));
    }
    header('Cache-Control: no-store');
    \Tracelabs\Core\Response::json(['error' => $invalid ? 'Invalid request data.' : 'Service temporarily unavailable.'], $invalid ? 400 : 503);
});
if (!in_array($requestPath, ['/health', '/api/health'], true)) {
    Security::ensureSession();
}
header('Cache-Control: no-store');

$router = new Router();
$request = new Request();

// Public SEO & Product Landing Routes
$router->get('/', [LandingController::class, 'index']);
$router->get('/health', [LandingController::class, 'health']);
$router->get('/api/health', [LandingController::class, 'health']);

$router->get('/inquire', [LandingController::class, 'inquire']);
$router->get('/playground', [LandingController::class, 'playground']);
$router->get('/logs', [LandingController::class, 'logsIndex']);
$router->get('/logs/{slug}', [LandingController::class, 'logsShow']);

// Public Investigation Inquiry Intake & Authenticated Office/Admin Triage Desk
$router->post('/inquiries', [InquiryController::class, 'store']);
$router->get('/inquiries', [InquiryController::class, 'index']);
$router->get('/admin', [InquiryController::class, 'index']);
$router->get('/admin/inquiries', [InquiryController::class, 'index']);
$router->post('/inquiries/{id}/status', [InquiryController::class, 'updateStatus']);
$router->post('/inquiries/{id}/dispatch', [InquiryController::class, 'dispatch']);

// Authentication & User Onboarding Routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/account', [AuthController::class, 'account']);
$router->get('/staff', [StaffController::class, 'index']);
$router->post('/staff/invite', [StaffController::class, 'invite']);
$router->post('/staff/revoke-invite', [StaffController::class, 'revokeInvite']);
$router->post('/staff/change', [StaffController::class, 'change']);
$router->post('/api/onboarding/complete', [AuthController::class, 'completeOnboarding']);
$router->post('/api/onboarding/reset', [AuthController::class, 'resetOnboarding']);

// Investigation Workspace Routes
$router->get('/dashboard', [RoleDeskController::class, 'home']);
$router->get('/desk/examiner', [RoleDeskController::class, 'examiner']);
$router->get('/desk/responder', [RoleDeskController::class, 'responder']);
$router->get('/desk/intel', [RoleDeskController::class, 'intel']);
$router->get('/desk/auditor', [RoleDeskController::class, 'auditor']);
$router->get('/desk/faculty', [RoleDeskController::class, 'faculty']);
$router->post('/desk/faculty/assessment', [RoleDeskController::class, 'assess']);
$router->post('/desk/auditor/compare', [RoleDeskController::class, 'compare']);
$router->post('/desk/{kind}/record', [RoleDeskController::class, 'record']);
$router->get('/investigations', [InvestigationController::class, 'index']);
$router->get('/investigations/create', [InvestigationController::class, 'create']);
$router->post('/investigations', [InvestigationController::class, 'store']);
$router->get('/investigations/{id}', [InvestigationController::class, 'show']);
$router->get('/investigations/{id}/analytics/data', [InvestigationController::class, 'analyticsData']);
$router->post('/investigations/{id}/access/preview', [CaseAccessController::class, 'preview']);
$router->post('/investigations/{id}/access/grant', [CaseAccessController::class, 'grant']);
$router->post('/investigations/{id}/access/revoke', [CaseAccessController::class, 'revoke']);

// Step 1: Ingestion & SHA-256 Fingerprint
$router->get('/investigations/{id}/import', [ImportController::class, 'show']);
$router->post('/investigations/{id}/import', [ImportController::class, 'upload']);

// Step 2: Unified Chronological Timeline (vis-timeline)
$router->get('/investigations/{id}/timeline', [TimelineController::class, 'show']);
$router->get('/investigations/{id}/timeline/data', [TimelineController::class, 'data']);
$router->get('/investigations/{id}/events/{eventId}', [TimelineController::class, 'eventDetails']);

// Step 3: Entity Relationship Graph (Cytoscape.js)
$router->get('/investigations/{id}/graph', [GraphController::class, 'show']);
$router->get('/investigations/{id}/graph/data', [GraphController::class, 'data']);

// Step 4: Dual Anomaly Detections (3 Rules + Isolation Forest ML)
$router->get('/investigations/{id}/detections', [DetectionController::class, 'show']);
$router->post('/investigations/{id}/detections/rerun', [DetectionController::class, 'rerun']);

// Step 5: Official Report & Provenance Export (PDF / JSON)
$router->get('/investigations/{id}/report', [ReportController::class, 'show']);
$router->get('/investigations/{id}/report/json', [ReportController::class, 'exportJson']);
$router->get('/investigations/{id}/report/draft/json', [ReportController::class, 'exportDraft']);
$router->get('/investigations/{id}/report/final-status', [ReportController::class, 'finalStatus']);

// Dispatch HTTP request
$router->dispatch($request);
