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
    <link rel="stylesheet" href="/assets/css/style.css?v=16">
</head>
<body>
<?php
$currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$onboardingCompleted = $currentUserId > 0 ? \Tracelabs\Models\User::getOnboardingCompleted($currentUserId) : true;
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
                <?php if (isset($investigation)): ?>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-1" id="navDeskSteps">
                        <li class="nav-item">
                            <a class="nav-link <?= preg_match('#^/investigations/\d+$#', strtok($currentUri, '?')) ? 'active' : '' ?>" href="/investigations/<?= $investigation['id'] ?>">
                                Overview
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentUri, '/import') ? 'active' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/import">
                                Ingest
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentUri, '/timeline') ? 'active' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/timeline">
                                Timeline
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentUri, '/graph') ? 'active' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/graph">
                                Entity Graph
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentUri, '/detections') ? 'active' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/detections">
                                Detections
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentUri, '/report') ? 'active' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/report">
                                Report
                            </a>
                        </li>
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

                    <button type="button" class="btn btn-sm btn-outline-secondary" id="startOnboardingBtn" title="Help &amp; Guided Walkthrough">
                        <i class="bi bi-question-circle me-1" aria-hidden="true"></i>Help &amp; Tour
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
        <?php if (isset($investigation)):
            $invId = (int)$investigation['id'];
            $pathOnly = strtok($currentUri, '?');
        ?>
        <nav class="tl-stepper" aria-label="Investigation Pipeline Steps">
            <a class="tl-step-link <?= preg_match('#^/investigations/\d+$#', $pathOnly) ? 'active' : '' ?>" href="/investigations/<?= $invId ?>">
                <span class="tl-step-num">00</span> Overview
            </a>
            <a class="tl-step-link <?= str_contains($currentUri, '/import') ? 'active' : '' ?>" href="/investigations/<?= $invId ?>/import">
                <span class="tl-step-num">01</span> Ingest
            </a>
            <a class="tl-step-link <?= str_contains($currentUri, '/timeline') ? 'active' : '' ?>" href="/investigations/<?= $invId ?>/timeline">
                <span class="tl-step-num">02</span> Timeline
            </a>
            <a class="tl-step-link <?= str_contains($currentUri, '/graph') ? 'active' : '' ?>" href="/investigations/<?= $invId ?>/graph">
                <span class="tl-step-num">03</span> Entity Graph
            </a>
            <a class="tl-step-link <?= str_contains($currentUri, '/detections') ? 'active' : '' ?>" href="/investigations/<?= $invId ?>/detections">
                <span class="tl-step-num">04</span> Detections
            </a>
            <a class="tl-step-link <?= str_contains($currentUri, '/report') ? 'active' : '' ?>" href="/investigations/<?= $invId ?>/report">
                <span class="tl-step-num">05</span> Report
            </a>
        </nav>
        <?php endif; ?>
        <?= $content ?>
    </main>

    <footer class="py-3 text-secondary small mt-5 border-top" style="border-color: var(--border-color) !important; background: var(--bg-surface);">
        <div class="container-fluid px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>TRACELAB &bull; Digital Forensics &amp; Incident Triage</span>
            <span class="text-muted">SHA-256 Provenance &bull; Isolated Workspaces</span>
        </div>
    </footer>

    <!-- Toast notification container (motion.js ensures it if absent) -->
    <div id="tlToastContainer" class="tl-toast-container" aria-live="polite" aria-atomic="true"></div>

    <!-- First-Time Authenticated Onboarding Walkthrough -->
    <div id="onboardingRoot" hidden aria-live="polite">
        <div class="onboarding-backdrop" id="onboardingBackdrop"></div>
        <div class="onboarding-popover" id="onboardingPopover" role="dialog" aria-modal="true" aria-labelledby="onboardingTitle">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="font-mono small text-info" id="onboardingProgress">Step 1 of 7</span>
                <button type="button" class="btn-close btn-sm" id="onboardingCloseBtn" aria-label="Close walkthrough"></button>
            </div>
            <h2 class="h6 fw-bold mb-2" id="onboardingTitle">Welcome to TraceLab</h2>
            <p class="small text-secondary mb-3" id="onboardingBody"></p>
            <div class="d-flex justify-content-between align-items-center gap-2">
                <button type="button" class="btn btn-xs btn-outline-secondary" id="onboardingSkipBtn">Skip</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-xs btn-outline-secondary" id="onboardingBackBtn">Back</button>
                    <button type="button" class="btn btn-xs btn-primary" id="onboardingNextBtn">Next</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/vis-timeline@latest/standalone/umd/vis-timeline-graph2d.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cytoscape/3.28.1/cytoscape.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    <script src="/assets/js/theme.js?v=4"></script>
    <script src="/assets/js/motion.js?v=3"></script>
    <script>
    (function() {
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
        var userId = <?= (int)$currentUserId ?>;
        var tourStorageKey = 'tracelab-onboarding-done-' + userId;
        var localDone = false;
        try { localDone = localStorage.getItem(tourStorageKey) === '1'; } catch (e) {}
        var shouldAutoStart = <?= $onboardingCompleted ? 'false' : 'true' ?> && !localDone;

        var steps = [
            {
                selector: '#navBrandDesk',
                title: 'Welcome to TraceLab',
                body: 'TraceLab is your private forensic workbench for normalizing security logs, verifying SHA-256 chain-of-custody, and triaging anomalies.'
            },
            {
                selector: '#navDeskSteps',
                title: 'Main Navigation',
                body: 'Move cleanly between your Workspaces, Ingestion, Chronological Timeline, Entity Graph, Detections, and Court-Ready Report.'
            },
            {
                selector: '#navNewWorkspaceBtn',
                title: 'Create & Ingest Workspaces',
                body: 'Start a new investigation workspace or open an existing Desk to upload CSV/JSON logs or test built-in incident scenarios.'
            },
            {
                selector: '#main-content',
                title: 'Desk & Investigation Overview',
                body: 'Each Desk isolates your files, normalized events, entities, and findings to your authenticated account.'
            },
            {
                selector: '#deskChartsSection',
                title: 'Analytics & Graphs',
                body: 'Inside any Desk, inspect event volume over time, top actions, and anomaly severity charts—or open the interactive Timeline and Entity Graph.'
            },
            {
                selector: '#navAccountBadge',
                title: 'Account & Session Security',
                body: 'Your session is protected with CSRF verification, strict ownership checks, and automatic idle timeout. Use Sign Out to lock your session.'
            },
            {
                selector: '#startOnboardingBtn',
                title: 'Help & Restart Tour',
                body: 'You can replay this walkthrough anytime from Help & Tour in the top navigation bar.'
            }
        ];

        var root = document.getElementById('onboardingRoot');
        var popover = document.getElementById('onboardingPopover');
        var titleEl = document.getElementById('onboardingTitle');
        var bodyEl = document.getElementById('onboardingBody');
        var progressEl = document.getElementById('onboardingProgress');
        var backBtn = document.getElementById('onboardingBackBtn');
        var nextBtn = document.getElementById('onboardingNextBtn');
        var skipBtn = document.getElementById('onboardingSkipBtn');
        var closeBtn = document.getElementById('onboardingCloseBtn');
        var startBtn = document.getElementById('startOnboardingBtn');

        var currentIdx = 0;
        var highlightedEl = null;

        function clearHighlight() {
            if (highlightedEl) {
                highlightedEl.classList.remove('onboarding-highlight');
                highlightedEl = null;
            }
        }

        function positionPopover(targetEl) {
            var vw = window.innerWidth;
            var vh = window.innerHeight;
            var pw = Math.min(380, vw - 24);
            popover.style.width = pw + 'px';

            if (!targetEl) {
                popover.style.left = Math.max(12, (vw - pw) / 2) + 'px';
                popover.style.top = Math.max(24, (vh - popover.offsetHeight) / 2) + 'px';
                return;
            }

            var rect = targetEl.getBoundingClientRect();
            var top = rect.bottom + 12;
            if (top + popover.offsetHeight > vh - 12) {
                top = Math.max(12, rect.top - popover.offsetHeight - 12);
            }
            var left = Math.min(Math.max(12, rect.left), vw - pw - 12);
            popover.style.top = top + 'px';
            popover.style.left = left + 'px';
        }

        function renderStep() {
            clearHighlight();
            var step = steps[currentIdx];
            progressEl.textContent = 'Step ' + (currentIdx + 1) + ' of ' + steps.length;
            titleEl.textContent = step.title;
            bodyEl.textContent = step.body;
            backBtn.disabled = currentIdx === 0;
            nextBtn.textContent = (currentIdx === steps.length - 1) ? 'Finish' : 'Next';

            var target = step.selector ? document.querySelector(step.selector) : null;
            if (target && target.offsetParent !== null) {
                target.classList.add('onboarding-highlight');
                highlightedEl = target;
                target.scrollIntoView({ behavior: 'auto', block: 'nearest' });
            }
            positionPopover(highlightedEl);
        }

        function persistCompletion(completed) {
            if (!csrfToken) return;
            var url = completed ? '/api/onboarding/complete' : '/api/onboarding/reset';
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({})
            }).catch(function() {});
        }

        function closeTour(markDone) {
            clearHighlight();
            root.hidden = true;
            if (markDone) {
                try { localStorage.setItem(tourStorageKey, '1'); } catch (e) {}
                persistCompletion(true);
            }
        }

        function openTour(resetServer) {
            currentIdx = 0;
            root.hidden = false;
            renderStep();
            if (resetServer) {
                persistCompletion(false);
            }
        }

        if (backBtn) {
            backBtn.addEventListener('click', function() {
                if (currentIdx > 0) {
                    currentIdx--;
                    renderStep();
                }
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function() {
                if (currentIdx < steps.length - 1) {
                    currentIdx++;
                    renderStep();
                } else {
                    closeTour(true);
                }
            });
        }
        if (skipBtn) {
            skipBtn.addEventListener('click', function() { closeTour(true); });
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', function() { closeTour(true); });
        }
        if (startBtn) {
            startBtn.addEventListener('click', function() { openTour(true); });
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !root.hidden) {
                closeTour(true);
            }
        });
        window.addEventListener('resize', function() {
            if (!root.hidden) {
                positionPopover(highlightedEl);
            }
        });

        if (shouldAutoStart) {
            document.addEventListener('DOMContentLoaded', function() {
                openTour(false);
            });
        }
    })();
    </script>
</body>
</html>
