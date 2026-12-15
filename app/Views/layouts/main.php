<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Forensic Investigation Desk') ?></title>

    <!-- Theme bootstrap (pre-paint, avoids flash) -->
    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}})();
    </script>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64' fill='none'%3E%3Crect width='64' height='64' rx='4' fill='%23FAFAF9'/%3E%3Ccircle cx='32' cy='32' r='22' stroke='%23D6D3D1' stroke-width='2' stroke-dasharray='8 6'/%3E%3Cpath d='M 32 16 A 16 16 0 1 1 16 32' stroke='%231D4ED8' stroke-width='4' stroke-linecap='round'/%3E%3Cpath d='M 22 32 A 10 10 0 0 1 32 22' stroke='%23B91C1C' stroke-width='3' stroke-linecap='round'/%3E%3Ccircle cx='32' cy='32' r='5' fill='%231D4ED8'/%3E%3Ccircle cx='32' cy='32' r='2.5' fill='%23FFFFFF'/%3E%3Cline x1='32' y1='32' x2='48' y2='16' stroke='%231D4ED8' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.png">

    <!-- Google Fonts: JetBrains Mono + IBM Plex Serif -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Serif:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- vis-timeline CSS -->
    <link href="https://unpkg.com/vis-timeline@latest/styles/vis-timeline-graph2d.min.css" rel="stylesheet" type="text/css" />

    <!-- TraceLab Evidence Room Design System -->
    <link rel="stylesheet" href="/assets/css/minimal.css?v=<?= time() ?>">
</head>
<body>
<?php
$roleProfile = \Tracelabs\Services\RoleProfile::forRole($_SESSION['user_role'] ?? null);
?>

<!-- Top Forensic Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-cyber px-3 sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2" href="/investigations">
            <svg width="20" height="20" viewBox="0 0 64 64" fill="none">
                <rect width="64" height="64" rx="4" fill="#FAFAF9"/>
                <circle cx="32" cy="32" r="22" stroke="#D6D3D1" stroke-width="2" stroke-dasharray="8 6"/>
                <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#1D4ED8" stroke-width="4" stroke-linecap="round"/>
                <circle cx="32" cy="32" r="6" fill="#1D4ED8"/>
                <circle cx="32" cy="32" r="3" fill="#FFFFFF"/>
                <line x1="32" y1="32" x2="48" y2="16" stroke="#1D4ED8" stroke-width="3" stroke-linecap="round"/>
            </svg>
            <span>TRACELAB</span>
            <span class="badge" style="background: var(--bg-ruled); color: var(--ink-muted); border: 1px solid var(--rule-hairline); font-size: var(--text-xs); font-weight: 400; padding: 1px 5px; border-radius: 2px; text-transform: none; letter-spacing: 0;">v1.0</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navContent" style="border: none; box-shadow: none;">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navContent">
            <?php if (isset($investigation)): ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-0">
                    <?php
                    $steps = [
                        ['id' => 'import',     'label' => 'Ingestion',    'icon' => 'bi-file-earmark-arrow-up'],
                        ['id' => 'timeline',   'label' => 'Timeline',     'icon' => 'bi-clock-history'],
                        ['id' => 'graph',      'label' => 'Entity Graph', 'icon' => 'bi-diagram-3'],
                        ['id' => 'detections', 'label' => 'Anomaly Flags','icon' => 'bi-shield-exclamation'],
                        ['id' => 'report',     'label' => 'Final Report', 'icon' => 'bi-file-earmark-text'],
                    ];
                    foreach ($steps as $i => $step):
                        $isActive = str_contains($_SERVER['REQUEST_URI'] ?? '', '/' . $step['id']);
                    ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isActive ? 'active' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/<?= $step['id'] ?>">
                            <i class="bi <?= $step['icon'] ?> me-1" aria-hidden="true"></i><?= $i + 1 ?>. <?= $step['label'] ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary theme-toggle" title="Toggle theme" aria-label="Toggle dark mode"><i class="bi bi-moon"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#demoCheatSheetModal">
                        <i class="bi bi-play-circle me-1"></i> Demo Guide
                    </button>
                    <span class="d-none d-xl-inline" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
                        <i class="bi bi-folder-check me-1"></i><?= \Tracelabs\Core\View::escape($investigation['title']) ?>
                    </span>
                    <a href="/investigations" class="btn btn-sm btn-outline-secondary">Switch</a>

                    <?php if (isset($_SESSION['user_name'])): ?>
                        <div class="d-none d-lg-flex align-items-center gap-2 ps-3 ms-1" style="border-left: 1px solid var(--rule-hairline);">
                            <div class="d-flex flex-column text-end" style="line-height: 1.2; font-family: var(--font-mono);">
                                <span style="font-size: var(--text-xs); font-weight: 500; color: var(--ink-primary);"><?= \Tracelabs\Core\View::escape($_SESSION['user_name']) ?></span>
                                <span style="font-size: 10px; color: var(--ink-muted);"><?= \Tracelabs\Core\View::escape($roleProfile['role']) ?></span>
                            </div>
                            <span style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 600; background: var(--bg-ruled); color: var(--ink-secondary); border: 1px solid var(--rule-hairline); border-radius: 2px; font-family: var(--font-mono);">
                                <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <a href="/logout" class="btn btn-sm btn-outline-danger" title="Sign out">
                        <i class="bi bi-box-arrow-right"></i>
                    </a>
                </div>
            <?php else: ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" href="/investigations"><i class="bi bi-collection me-1"></i> Workspaces</a>
                    </li>
                </ul>
                <div class="d-flex gap-2 align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-secondary theme-toggle" title="Toggle theme" aria-label="Toggle dark mode"><i class="bi bi-moon"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#demoCheatSheetModal">
                        <i class="bi bi-play-circle me-1"></i> Demo Guide
                    </button>
                    <a href="/investigations/create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> New Investigation</a>

                    <?php if (isset($_SESSION['user_name'])): ?>
                        <div class="d-none d-lg-flex align-items-center gap-2 ps-3 ms-1" style="border-left: 1px solid var(--rule-hairline);">
                            <div class="d-flex flex-column text-end" style="line-height: 1.2; font-family: var(--font-mono);">
                                <span style="font-size: var(--text-xs); font-weight: 500; color: var(--ink-primary);"><?= \Tracelabs\Core\View::escape($_SESSION['user_name']) ?></span>
                                <span style="font-size: 10px; color: var(--ink-muted);"><?= \Tracelabs\Core\View::escape($roleProfile['role']) ?></span>
                            </div>
                            <span style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 600; background: var(--bg-ruled); color: var(--ink-secondary); border: 1px solid var(--rule-hairline); border-radius: 2px; font-family: var(--font-mono);">
                                <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <a href="/logout" class="btn btn-sm btn-outline-danger" title="Sign out">
                        <i class="bi bi-box-arrow-right"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Role Context Sub-Bar -->
<div class="role-subbar d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2" style="font-family: var(--font-mono); font-size: var(--text-xs);">
        <span style="background: var(--bg-ruled); color: var(--ink-secondary); border: 1px solid var(--rule-hairline); padding: 2px 8px; border-radius: 2px; font-size: var(--text-xs);">
            <i class="bi <?= $roleProfile['badge_icon'] ?> me-1" aria-hidden="true"></i><?= $roleProfile['desk_label'] ?>
        </span>
        <span style="color: var(--ink-muted); font-size: var(--text-xs);" class="d-none d-md-inline"><?= \Tracelabs\Core\View::escape($roleProfile['mission']) ?></span>
    </div>
    <?php if (isset($investigation)): ?>
        <div class="d-flex align-items-center gap-2" style="font-family: var(--font-mono);">
            <span style="color: var(--ink-muted); font-size: var(--text-xs);">PRIORITY:</span>
            <a href="/investigations/<?= $investigation['id'] ?>/<?= $roleProfile['primary_step'] ?>"
               class="btn btn-sm"
               style="font-size: var(--text-xs); background: var(--bg-ruled); color: var(--ink-primary); border: 1px solid var(--rule-hairline); padding: 2px 8px; border-radius: 2px;">
                <i class="bi <?= $roleProfile['primary_icon'] ?> me-1"></i><?= $roleProfile['primary_label'] ?>
            </a>
            <a href="/investigations/<?= $investigation['id'] ?>/<?= $roleProfile['secondary_step'] ?>"
               class="btn btn-sm"
               style="font-size: var(--text-xs); background: transparent; color: var(--ink-secondary); border: 1px solid var(--rule-hairline); padding: 2px 8px; border-radius: 2px;">
                <i class="bi <?= $roleProfile['secondary_icon'] ?> me-1"></i><?= $roleProfile['secondary_label'] ?>
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Main Content Area -->
<main class="container-fluid py-4 px-md-4" style="max-width: 1280px;">
    <?= $content ?>
</main>

<!-- Footer -->
<footer class="py-4 mt-5" style="background: var(--bg-paper); border-top: 1px solid var(--rule-hairline);">
    <div class="container-fluid px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-2" style="font-family: var(--font-mono); font-size: var(--text-xs);">
            <span style="font-weight: 600; color: var(--ink-secondary); letter-spacing: 0.06em;">TRACELAB</span>
            <span style="color: var(--ink-muted);">&bull;</span>
            <span style="color: var(--ink-muted);">Digital Forensics &amp; Investigation Platform</span>
        </div>
        <div class="d-flex align-items-center gap-3" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
            <span><i class="bi bi-shield-lock me-1"></i> SHA-256 Provenance</span>
            <span>&bull;</span>
            <span>Deterministic Heuristics + Isolation Forest ML</span>
        </div>
    </div>
</footer>

<!-- Demo Cheat Sheet Modal -->
<div class="modal fade" id="demoCheatSheetModal" tabindex="-1" aria-labelledby="demoCheatSheetLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="demoCheatSheetLabel">
                    <i class="bi bi-play-circle me-2" aria-hidden="true"></i>5-Minute Presentation Walkthrough
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p style="color: var(--ink-secondary); font-size: var(--text-sm); margin-bottom: var(--sp-3);">
                    Step-by-step script for presenting to examiners or classmates.
                </p>

                <div class="d-flex flex-column gap-2">
                    <?php
                    $demoSteps = [
                        ['step' => 'STEP 1', 'title' => 'Start an Investigation &amp; Ingest a File', 'body' => 'Open the Ingestion page and click one of the <strong>1-Click Demo Scenarios</strong> (e.g. Scenario 1: Brute Force Attack). Point out the <strong>SHA-256 fingerprint</strong> calculated on intake to guarantee evidence immutability.'],
                        ['step' => 'STEP 2', 'title' => 'Explore the Unified Chronological Timeline', 'body' => 'Click <strong>Timeline</strong>. Show how events from disparate files are unified in time sequence using <code>vis-timeline</code>. Zoom in, pan, and filter by user.'],
                        ['step' => 'STEP 3', 'title' => 'Connect the Dots with the Entity Graph', 'body' => 'Click <strong>Entity Graph</strong>. Show the <code>Cytoscape.js</code> topological map. Click a node to demonstrate interactive entity isolation.'],
                        ['step' => 'STEP 4', 'title' => 'Review Rules &amp; Machine Learning Scores', 'body' => 'Click <strong>Anomaly Flags</strong>. Explain Rule 1 (5 failed logins in 2 minutes), then show the <strong>Isolation Forest</strong> outlier score. State clearly: <em>"The ML model is an unsupervised triage consultant, not definitive legal proof."</em>'],
                        ['step' => 'STEP 5', 'title' => 'Generate the Official Report', 'body' => 'Click <strong>Final Report</strong>. Show the complete provenance trail: Original File (Line #) &rarr; Normalized Event &rarr; Graph Entity &rarr; Plain-English Reason &rarr; Report. Click <strong>Print / Save as PDF</strong>.'],
                    ];
                    foreach ($demoSteps as $ds):
                    ?>
                    <div style="background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px; padding: var(--sp-3) var(--sp-4);">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span style="background: var(--bg-ruled); color: var(--ink-muted); border: 1px solid var(--rule-hairline); font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; padding: 1px 6px; border-radius: 2px; letter-spacing: 0.06em;"><?= $ds['step'] ?></span>
                            <strong style="font-size: var(--text-sm); color: var(--ink-primary);"><?= $ds['title'] ?></strong>
                        </div>
                        <p style="color: var(--ink-secondary); font-size: var(--text-sm); margin: 0; font-family: var(--font-mono);"><?= $ds['body'] ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- TraceLab theme toggle -->
<script src="/assets/js/theme.js?v=<?= time() ?>"></script>
<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- vis-timeline JS -->
<script src="https://unpkg.com/vis-timeline@latest/standalone/umd/vis-timeline-graph2d.min.js"></script>
<!-- Cytoscape JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/cytoscape/3.28.1/cytoscape.min.js"></script>
</body>
</html>