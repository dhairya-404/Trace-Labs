<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= \Tracelabs\Core\View::escape(\Tracelabs\Core\Security::csrfToken()) ?>">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Investigation Desk') ?></title>

    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t='light';}document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','light');document.documentElement.setAttribute('data-bs-theme','light');}})();
    </script>

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://unpkg.com/vis-timeline@latest/styles/vis-timeline-graph2d.min.css" rel="stylesheet" type="text/css">
    <link rel="stylesheet" href="/assets/css/style.css?v=10">
</head>
<body>
<?php
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
?>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <nav class="navbar navbar-expand-lg navbar-minimal px-3 py-2 sticky-top" aria-label="Desk Navigation" id="deskMainNav">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center gap-2 font-mono fw-semibold text-light" href="/investigations" id="navBrandDesk">
                <svg width="22" height="22" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                    <rect width="64" height="64" rx="12" fill="#111827" stroke="#374151" stroke-width="2"/>
                    <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#38bdf8" stroke-width="4" stroke-linecap="round"/>
                    <circle cx="32" cy="32" r="5" fill="#38bdf8"/>
                    <line x1="32" y1="32" x2="46" y2="18" stroke="#38bdf8" stroke-width="3" stroke-linecap="round"/>
                </svg>
                <span>TRACELAB</span>
            </a>

            <button class="navbar-toggler border-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#navContent" aria-controls="navContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navContent">
                <?php if (isset($investigation)):
                    $navPath = strtok($currentUri, '?');
                    $navInvId = (int)$investigation['id'];
                    $navItems = [
                        ['href' => "/investigations/{$navInvId}", 'label' => 'Overview', 'icon' => 'bi-grid', 'active' => (bool)preg_match('#^/investigations/\d+$#', $navPath)],
                        ['href' => "/investigations/{$navInvId}/import", 'label' => 'Ingest', 'icon' => 'bi-upload', 'active' => str_contains($currentUri, '/import')],
                        ['href' => "/investigations/{$navInvId}/timeline", 'label' => 'Timeline', 'icon' => 'bi-clock-history', 'active' => str_contains($currentUri, '/timeline')],
                        ['href' => "/investigations/{$navInvId}/graph", 'label' => 'Entities', 'icon' => 'bi-table', 'active' => str_contains($currentUri, '/graph')],
                        ['href' => "/investigations/{$navInvId}/detections", 'label' => 'Detections', 'icon' => 'bi-shield-exclamation', 'active' => str_contains($currentUri, '/detections')],
                        ['href' => "/investigations/{$navInvId}/report", 'label' => 'Report', 'icon' => 'bi-file-earmark-text', 'active' => str_contains($currentUri, '/report')],
                    ];
                ?>
                    <span class="nav-brand-divider d-none d-lg-inline-block" aria-hidden="true"></span>
                    <ul class="navbar-nav nav-desk-group me-auto mb-2 mb-lg-0 gap-1" id="navDeskSteps">
                        <?php foreach ($navItems as $item): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $item['active'] ? 'active' : '' ?>" href="<?= $item['href'] ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>>
                                <i class="bi <?= $item['icon'] ?>" aria-hidden="true"></i>
                                <span><?= $item['label'] ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <?php
                    $roleSlugMap = [
                        'lead examiner' => '/desk/examiner',
                        'incident responder' => '/desk/responder',
                        'threat intel analyst' => '/desk/intel',
                        'legal auditor' => '/desk/auditor',
                        'faculty evaluator' => '/desk/auditor',
                    ];
                    $roleDeskHref = $roleSlugMap[strtolower(trim((string)($_SESSION['user_role'] ?? '')))] ?? '/desk/examiner';
                    ?>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-1" id="navDeskSteps">
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentUri, '/investigations') ? 'active' : '' ?>" href="/investigations">
                                Workspaces
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentUri, '/desk/') ? 'active' : '' ?>" href="<?= $roleDeskHref ?>">
                                Role Desk
                            </a>
                        </li>
                        <?php if (in_array($_SESSION['user_role'] ?? '', ['Lead Examiner', 'Faculty Evaluator', 'Admin'], true)): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= str_starts_with($currentUri, '/inquiries') ? 'active' : '' ?>" href="/inquiries">
                                Inquiries
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if (isset($investigation)): ?>
                        <a href="/investigations" class="btn btn-sm btn-outline-secondary">All Workspaces</a>
                    <?php else: ?>
                        <a href="/investigations/create" class="btn btn-sm btn-primary" id="navNewWorkspaceBtn">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New Workspace
                        </a>
                    <?php endif; ?>

                    <button type="button" class="btn btn-sm btn-outline-secondary" id="themeToggleBtn" aria-label="Toggle light or dark theme" title="Toggle Light / Dark Mode">
                        <i class="bi bi-moon-stars" id="themeToggleIcon" aria-hidden="true"></i>
                    </button>

                    <?php if (isset($_SESSION['user_name'])): ?>
                        <div class="d-flex align-items-center gap-2 ps-2 border-start" style="border-color: var(--border-color) !important;" id="navAccountBadge">
                            <span class="small text-secondary d-none d-xl-inline">
                                <?= \Tracelabs\Core\View::escape($_SESSION['user_name']) ?>
                                <span class="text-muted">(<?= \Tracelabs\Core\View::escape($_SESSION['user_role'] ?? 'Investigator') ?>)</span>
                            </span>
                            <a href="/logout" class="btn btn-sm btn-outline-secondary" title="Sign Out" aria-label="Sign Out">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main id="main-content" class="container-fluid py-4 px-md-4 tl-enter">
        <?= $content ?>
    </main>

    <footer class="py-3 text-secondary small mt-5 border-top" style="border-color: var(--border-color) !important; background: var(--bg-surface);">
        <div class="container-fluid px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>TRACELAB &bull; Digital Forensics &amp; Incident Triage</span>
            <span class="text-muted">SHA-256 Provenance &bull; Isolated Workspaces</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/vis-timeline@latest/standalone/umd/vis-timeline-graph2d.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cytoscape/3.28.1/cytoscape.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    <script src="/assets/js/theme.js?v=6"></script>
    <script src="/assets/js/motion.js?v=2"></script>
</body>
</html>
