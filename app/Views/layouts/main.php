<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= \Tracelabs\Core\View::escape(\Tracelabs\Core\Security::csrfToken()) ?>">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Investigation Desk') ?></title>

    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t='dark';}document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark');}})();
    </script>

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <link href="/assets/vendor/bootstrap-5.3.3/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css">
    <?php if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/timeline')): ?>
    <link href="/assets/vendor/vis-timeline-7.7.3/vis-timeline-graph2d.min.css" rel="stylesheet" type="text/css">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/style.css?v=26">
</head>
<body>
<?php
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$roleHome = \Tracelabs\Services\RoleProfile::home($_SESSION['user_role'] ?? null);
$roleReadOnly = \Tracelabs\Services\RoleProfile::isReadOnly($_SESSION['user_role'] ?? null);
$roleHomeLabel = match ($roleHome) {
    '/desk/examiner' => 'Case Command',
    '/desk/responder' => 'Incident Triage',
    '/desk/intel' => 'Intelligence Lab',
    '/desk/faculty' => 'Evaluation Lab',
    '/desk/auditor' => 'Evidence Audit',
    default => 'Investigation Desk',
};
?>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <header class="tl-nav-shell sticky-top no-print" role="banner">
    <nav class="navbar navbar-expand-lg tl-floating-nav tl-floating-nav-wide" aria-label="Desk Navigation" id="deskMainNav">
        <div class="container-fluid px-2 px-lg-3">
            <a class="navbar-brand d-flex align-items-center gap-2 font-mono fw-semibold text-light me-0" href="<?= $roleHome ?>" id="navBrandDesk">
                <svg width="22" height="22" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                    <rect width="64" height="64" rx="12" fill="currentColor" fill-opacity="0.06" stroke="currentColor" stroke-opacity="0.25" stroke-width="2"/>
                    <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#38bdf8" stroke-width="4" stroke-linecap="round"/>
                    <circle cx="32" cy="32" r="5" fill="#38bdf8"/>
                    <line x1="32" y1="32" x2="46" y2="18" stroke="#38bdf8" stroke-width="3" stroke-linecap="round"/>
                </svg>
                <span>TRACELAB</span>
            </a>

            <button class="navbar-toggler tl-glass-pill border-0 px-2 py-1" type="button" data-bs-toggle="collapse" data-bs-target="#navContent" aria-controls="navContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navContent">
                <?php if (isset($investigation)):
                    $navPath = strtok($currentUri, '?');
                    $navInvId = (int)$investigation['id'];
                    $navItems = [
                        ['href' => "/investigations/{$navInvId}", 'label' => 'Overview', 'icon' => 'bi-grid', 'active' => (bool)preg_match('#^/investigations/\d+$#', $navPath)],
                        ['href' => "/investigations/{$navInvId}/import", 'label' => $roleReadOnly ? 'Manifest' : 'Ingest', 'icon' => 'bi-upload', 'active' => str_contains($currentUri, '/import')],
                        ['href' => "/investigations/{$navInvId}/timeline", 'label' => 'Timeline', 'icon' => 'bi-clock-history', 'active' => str_contains($currentUri, '/timeline')],
                        ['href' => "/investigations/{$navInvId}/graph", 'label' => 'Entities', 'icon' => 'bi-table', 'active' => str_contains($currentUri, '/graph')],
                        ['href' => "/investigations/{$navInvId}/detections", 'label' => 'Detections', 'icon' => 'bi-shield-exclamation', 'active' => str_contains($currentUri, '/detections')],
                        ['href' => "/investigations/{$navInvId}/report", 'label' => 'Report', 'icon' => 'bi-file-earmark-text', 'active' => str_contains($currentUri, '/report')],
                    ];
                    $order = match ($roleHome) {
                        '/desk/responder' => ['Detections','Timeline','Overview','Entities','Manifest','Report'],
                        '/desk/intel' => ['Entities','Timeline','Overview','Detections','Manifest','Report'],
                        '/desk/faculty', '/desk/auditor' => ['Report','Manifest','Detections','Timeline','Entities','Overview'],
                        default => ['Overview',$roleReadOnly?'Manifest':'Ingest','Timeline','Entities','Detections','Report'],
                    };
                    usort($navItems, static fn($a,$b) => array_search($a['label'],$order) <=> array_search($b['label'],$order));
                ?>
                    <ul class="navbar-nav nav-desk-group tl-nav-center-group mx-lg-auto my-2 my-lg-0 gap-1" id="navDeskSteps">
                        <span class="tl-nav-glide" id="tlDeskGlide" aria-hidden="true"></span>
                        <?php foreach ($navItems as $item): ?>
                        <li class="nav-item">
                            <a class="nav-link tl-nav-pill-link <?= $item['active'] ? 'active' : '' ?>" href="<?= $item['href'] ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>>
                                <i class="bi <?= $item['icon'] ?> me-1" aria-hidden="true"></i>
                                <span><?= $item['label'] ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <ul class="navbar-nav tl-nav-center-group mx-lg-auto my-2 my-lg-0 gap-1" id="navDeskSteps">
                        <span class="tl-nav-glide" id="tlDeskGlide" aria-hidden="true"></span>
                        <li class="nav-item">
                            <a class="nav-link tl-nav-pill-link <?= strtok($currentUri,'?') === $roleHome ? 'active' : '' ?>" href="<?= $roleHome ?>"><?= $roleHomeLabel ?></a>
                        </li>
                        <?php if ($roleHome !== '/investigations'): ?>
                        <li class="nav-item">
                            <a class="nav-link tl-nav-pill-link <?= str_starts_with($currentUri, '/investigations') ? 'active' : '' ?>" href="/investigations"><?= $roleReadOnly?'My Dossiers':'Workspaces' ?></a>
                        </li>
                        <?php endif; ?>
                        <?php if (\Tracelabs\Services\StaffAccess::canManage((int)($_SESSION['user_id'] ?? 0))): ?>
                        <li class="nav-item"><a class="nav-link tl-nav-pill-link <?= str_starts_with($currentUri,'/staff')?'active':'' ?>" href="/staff">Staff management</a></li>
                        <?php endif; ?>
                        <?php if (\Tracelabs\Models\User::canAccessIntake((int)($_SESSION['user_id'] ?? 0))): ?>
                        <li class="nav-item">
                            <a class="nav-link tl-nav-pill-link <?= (str_starts_with($currentUri, '/inquiries') || str_starts_with($currentUri, '/admin')) ? 'active' : '' ?>" href="/admin/inquiries">
                                Command Center
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>

                <div class="d-flex align-items-center gap-2 flex-wrap pt-2 pt-lg-0">
                    <?php if (isset($investigation)): ?>
                        <a href="<?= $roleHome ?>" class="btn btn-sm tl-glass-pill px-3"><?= $roleHomeLabel ?></a>
                    <?php elseif (!$roleReadOnly): ?>
                        <a href="/investigations/create" class="btn btn-sm btn-primary tl-nav-cta-pill px-3" id="navNewWorkspaceBtn">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New Workspace
                        </a>
                    <?php endif; ?>

                    <button type="button" class="btn btn-sm tl-glass-pill tl-nav-icon-btn" id="themeToggleBtn" aria-label="Toggle light or dark theme" title="Toggle Light / Dark Mode">
                        <i class="bi bi-moon-stars" id="themeToggleIcon" aria-hidden="true"></i>
                    </button>

                    <?php if (isset($_SESSION['user_name'])): ?>
                        <div class="d-flex align-items-center gap-2 ps-2 border-start" style="border-color: var(--glass-border) !important;" id="navAccountBadge">
                            <a href="/account" class="small text-secondary text-decoration-none d-inline" aria-label="My account">
                                <span class="d-xl-none"><i class="bi bi-person" aria-hidden="true"></i> Account</span>
                                <span class="d-none d-xl-inline"><?= \Tracelabs\Core\View::escape($_SESSION['user_name']) ?>
                                <span class="text-muted">(<?= \Tracelabs\Core\View::escape($_SESSION['user_role'] ?? 'Investigator') ?>)</span></span>
                            </a>
                            <form method="post" action="/logout" class="d-inline"><?= \Tracelabs\Core\Security::csrfField() ?><button type="submit" class="btn btn-sm btn-outline-secondary" title="Sign Out" aria-label="Sign Out">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            </button></form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    </header>

    <main id="main-content" class="container-fluid py-4 px-md-4 tl-enter">
        <?= $content ?>
    </main>

    <footer class="py-3 text-secondary small mt-5 border-top" style="border-color: var(--border-color) !important; background: var(--bg-surface);">
        <div class="container-fluid px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>TRACELAB &bull; Digital Forensics &amp; Incident Triage</span>
            <span class="text-muted">SHA-256 Provenance &bull; Isolated Workspaces</span>
        </div>
    </footer>

    <script src="/assets/vendor/bootstrap-5.3.3/bootstrap.bundle.min.js"></script>
    <?php $reqUri = $_SERVER['REQUEST_URI'] ?? ''; ?>
    <?php if (str_contains($reqUri, '/timeline')): ?>
    <script src="/assets/vendor/vis-timeline-7.7.3/vis-timeline-graph2d.min.js"></script>
    <?php endif; ?>
    <?php if (preg_match('#^/investigations/\d+(\?.*)?$#', $reqUri)): ?>
    <script src="/assets/vendor/chart.js-4.4.4/chart.umd.js"></script>
    <?php endif; ?>

    <script src="/assets/js/theme.js?v=6"></script>
    <script src="/assets/js/motion.js?v=3"></script>
    <script>
    (function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) return;
        window.addEventListener('DOMContentLoaded', function () {
            var group = document.getElementById('navDeskSteps');
            var glide = document.getElementById('tlDeskGlide');
            if (!group || !glide) return;
            var links = group.querySelectorAll('.tl-nav-pill-link');
            if (!links.length) return;
            var activeLink = group.querySelector('.tl-nav-pill-link.active');
            var rafId = null;

            function moveTo(el, instant) {
                if (!el) { glide.style.opacity = '0'; return; }
                if (rafId) window.cancelAnimationFrame(rafId);
                rafId = window.requestAnimationFrame(function () {
                    var gr = group.getBoundingClientRect();
                    var er = el.getBoundingClientRect();
                    if (instant) glide.style.transition = 'none';
                    glide.style.width = er.width + 'px';
                    glide.style.transform = 'translate3d(' + (er.left - gr.left) + 'px, 0, 0)';
                    glide.style.opacity = '1';
                    if (instant) { void glide.offsetWidth; glide.style.transition = ''; }
                    rafId = null;
                });
            }

            if (activeLink) moveTo(activeLink, true);
            links.forEach(function (link) {
                link.addEventListener('pointerenter', function () { moveTo(link, false); });
                link.addEventListener('focus', function () { moveTo(link, false); });
            });
            group.addEventListener('pointerleave', function () { moveTo(activeLink, false); });
            window.addEventListener('resize', function () { if (activeLink) moveTo(activeLink, true); });
        });
    })();
    </script>
</body>
</html>
