<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Forensic Investigation Desk') ?></title>
    
    <!-- Favicon & Brand Marks (Data URI Instant Tab Render + SVG + PNG + ICO) -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64' fill='none'%3E%3Crect width='64' height='64' rx='14' fill='%23070c18'/%3E%3Ccircle cx='32' cy='32' r='22' stroke='%23334155' stroke-width='2' stroke-dasharray='8 6'/%3E%3Cpath d='M 32 16 A 16 16 0 1 1 16 32' stroke='%2338bdf8' stroke-width='4' stroke-linecap='round'/%3E%3Cpath d='M 22 32 A 10 10 0 0 1 32 22' stroke='%2300f0ff' stroke-width='3' stroke-linecap='round'/%3E%3Ccircle cx='32' cy='32' r='5' fill='%2338bdf8'/%3E%3Ccircle cx='32' cy='32' r='2.5' fill='%23ffffff'/%3E%3Cline x1='32' y1='32' x2='48' y2='16' stroke='%2338bdf8' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.png">

    <!-- Google Fonts: IBM Plex Sans & JetBrains Mono (ui-ux-pro-max design system) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- vis-timeline CSS -->
    <link href="https://unpkg.com/vis-timeline@latest/styles/vis-timeline-graph2d.min.css" rel="stylesheet" type="text/css" />
    
    <!-- TraceLab Custom Cyber-Forensic Theme (with Cache Buster) -->
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<?php
$roleProfile = \Tracelabs\Services\RoleProfile::forRole($_SESSION['user_role'] ?? null);
?>
    <!-- Role-Adaptive Top Accent Bar -->
    <div style="height: 3px; background: <?= $roleProfile['gradient'] ?>; width: 100%;"></div>

    <!-- Top Forensic Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-cyber px-3 py-2 sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center gap-2 font-mono text-uppercase" href="/investigations">
                <svg width="24" height="24" viewBox="0 0 64 64" fill="none" class="rounded" style="border: 1px solid rgba(56, 189, 248, 0.4); box-shadow: 0 0 8px rgba(56, 189, 248, 0.25);">
                    <rect width="64" height="64" rx="14" fill="#070c18"/>
                    <circle cx="32" cy="32" r="22" stroke="#334155" stroke-width="2" stroke-dasharray="8 6"/>
                    <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#38bdf8" stroke-width="4" stroke-linecap="round"/>
                    <circle cx="32" cy="32" r="6" fill="#38bdf8"/>
                    <circle cx="32" cy="32" r="3" fill="#ffffff"/>
                    <line x1="32" y1="32" x2="48" y2="16" stroke="#38bdf8" stroke-width="3" stroke-linecap="round"/>
                </svg>
                <span class="text-light fw-bold">TRACELAB</span>
                <span class="badge border border-secondary text-secondary font-mono small py-0 px-1">v1.0</span>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navContent">
                <?php if (isset($investigation)): ?>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-1">
                        <li class="nav-item">
                            <a class="nav-link px-3 <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/import') ? 'active text-primary fw-bold' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/import">
                                <i class="bi bi-file-earmark-arrow-up"></i> 1. Ingestion & Hash
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/timeline') ? 'active text-primary fw-bold' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/timeline">
                                <i class="bi bi-clock-history"></i> 2. Timeline
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/graph') ? 'active text-primary fw-bold' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/graph">
                                <i class="bi bi-diagram-3"></i> 3. Entity Graph
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/detections') ? 'active text-primary fw-bold' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/detections">
                                <i class="bi bi-shield-exclamation"></i> 4. Anomaly Flags
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/report') ? 'active text-primary fw-bold' : '' ?>" href="/investigations/<?= $investigation['id'] ?>/report">
                                <i class="bi bi-file-earmark-text"></i> 5. Final Report
                            </a>
                        </li>
                    </ul>
                    <div class="d-flex align-items-center gap-2">
                        <!-- Interactive Forensic Walkthrough Modal Trigger -->
                        <button type="button" class="btn btn-sm btn-outline-info font-mono" data-bs-toggle="modal" data-bs-target="#demoCheatSheetModal">
                            <i class="bi bi-play-circle-fill me-1"></i> Demo Guide
                        </button>
                        <span class="badge border border-info-subtle text-info font-mono py-1 px-2 d-none d-xl-inline">
                            <i class="bi bi-folder-check"></i> <?= \Tracelabs\Core\View::escape($investigation['title']) ?>
                        </span>
                        <a href="/investigations" class="btn btn-sm btn-outline-secondary">Switch</a>
                        
                        <?php if (isset($_SESSION['user_name'])): ?>
                            <div class="d-none d-lg-flex align-items-center gap-2 border-start border-secondary ps-3 ms-1">
                                <div class="d-flex flex-column text-end font-mono" style="line-height: 1.2;">
                                    <span class="text-light small fw-bold" style="font-size: 0.76rem;"><?= \Tracelabs\Core\View::escape($_SESSION['user_name']) ?></span>
                                    <span style="font-size: 0.65rem; color: <?= $roleProfile['accent_hex'] ?>;">
                                        <i class="bi <?= $roleProfile['badge_icon'] ?> me-1"></i><?= \Tracelabs\Core\View::escape($roleProfile['role']) ?>
                                    </span>
                                </div>
                                <span class="badge rounded-circle text-dark p-0" style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: bold; background: <?= $roleProfile['accent_hex'] ?>;">
                                    <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <a href="/logout" class="btn btn-sm btn-outline-danger font-mono" title="Lock & Sign Out">
                            <i class="bi bi-box-arrow-right"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link active" href="/investigations"><i class="bi bi-collection"></i> Workspaces</a>
                        </li>
                    </ul>
                    <div class="d-flex gap-2 align-items-center">
                        <button type="button" class="btn btn-sm btn-outline-info font-mono" data-bs-toggle="modal" data-bs-target="#demoCheatSheetModal">
                            <i class="bi bi-play-circle-fill me-1"></i> Demo Guide
                        </button>
                        <a href="/investigations/create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> New Investigation</a>

                        <?php if (isset($_SESSION['user_name'])): ?>
                            <div class="d-none d-lg-flex align-items-center gap-2 border-start border-secondary ps-3 ms-1">
                                <div class="d-flex flex-column text-end font-mono" style="line-height: 1.2;">
                                    <span class="text-light small fw-bold" style="font-size: 0.76rem;"><?= \Tracelabs\Core\View::escape($_SESSION['user_name']) ?></span>
                                    <span style="font-size: 0.65rem; color: <?= $roleProfile['accent_hex'] ?>;">
                                        <i class="bi <?= $roleProfile['badge_icon'] ?> me-1"></i><?= \Tracelabs\Core\View::escape($roleProfile['role']) ?>
                                    </span>
                                </div>
                                <span class="badge rounded-circle text-dark p-0" style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: bold; background: <?= $roleProfile['accent_hex'] ?>;">
                                    <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <a href="/logout" class="btn btn-sm btn-outline-danger font-mono" title="Lock & Sign Out">
                            <i class="bi bi-box-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Role-Adaptive Telemetry Sub-Bar -->
    <div class="border-bottom py-2 px-md-4" style="background: rgba(<?= $roleProfile['accent_rgb'] ?>, 0.05); border-color: rgba(<?= $roleProfile['accent_rgb'] ?>, 0.2) !important;">
        <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 font-mono small">
                <span class="badge py-1 px-2" style="background: rgba(<?= $roleProfile['accent_rgb'] ?>, 0.16); color: <?= $roleProfile['accent_hex'] ?>; border: 1px solid rgba(<?= $roleProfile['accent_rgb'] ?>, 0.35); font-size: 0.68rem;">
                    <i class="bi <?= $roleProfile['badge_icon'] ?> me-1"></i><?= $roleProfile['desk_label'] ?>
                </span>
                <span class="text-secondary d-none d-md-inline" style="font-size: 0.74rem;"><?= \Tracelabs\Core\View::escape($roleProfile['mission']) ?></span>
            </div>
            <?php if (isset($investigation)): ?>
                <div class="d-flex align-items-center gap-2 font-mono">
                    <span class="text-muted small d-none d-lg-inline" style="font-size: 0.7rem;">ROLE PRIORITY:</span>
                    <a href="/investigations/<?= $investigation['id'] ?>/<?= $roleProfile['primary_step'] ?>"
                       class="btn btn-sm py-0 px-2"
                       style="font-size: 0.72rem; background: rgba(<?= $roleProfile['accent_rgb'] ?>, 0.18); color: <?= $roleProfile['accent_hex'] ?>; border: 1px solid rgba(<?= $roleProfile['accent_rgb'] ?>, 0.4);">
                        <i class="bi <?= $roleProfile['primary_icon'] ?> me-1"></i><?= $roleProfile['primary_label'] ?>
                    </a>
                    <a href="/investigations/<?= $investigation['id'] ?>/<?= $roleProfile['secondary_step'] ?>"
                       class="btn btn-sm btn-outline-secondary py-0 px-2"
                       style="font-size: 0.72rem;">
                        <i class="bi <?= $roleProfile['secondary_icon'] ?> me-1"></i><?= $roleProfile['secondary_label'] ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Content Area -->
    <main class="container-fluid py-4 px-md-4">
        <?= $content ?>
    </main>

    <!-- Footer -->
    <footer class="py-4 text-secondary small mt-5" style="background: #030712; border-top: 1px solid rgba(255, 255, 255, 0.08);">
        <div class="container-fluid px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="font-mono fw-bold text-light" style="letter-spacing: 0.05em;">TRACELAB</span>
                <span class="text-muted">&bull;</span>
                <span class="text-secondary">High-Fidelity Cyber-Forensics &amp; Digital Investigation Platform</span>
            </div>
            <div class="d-flex align-items-center gap-3 font-mono text-muted" style="font-size: 0.75rem;">
                <span><i class="bi bi-shield-lock-fill text-info me-1"></i> SHA-256 Provenance</span>
                <span>&bull;</span>
                <span>Deterministic Heuristics + Isolation Forest ML</span>
                <span>&bull;</span>
                <span class="text-secondary">Zero-Trust Telemetry</span>
            </div>
        </div>
    </footer>

    <!-- Demo Cheat Sheet Modal (Available everywhere in the app!) -->
    <div class="modal fade" id="demoCheatSheetModal" tabindex="-1" aria-labelledby="demoCheatSheetLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-mono fw-bold" id="demoCheatSheetLabel">
                        <i class="bi bi-lightning-charge-fill text-warning me-2"></i>5-Minute Presentation Demo Walkthrough
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-secondary small mb-3">
                        Use this exact step-by-step script when presenting to your project examiner or classmates:
                    </p>

                    <div class="list-group list-group-flush border border-secondary rounded">
                        <div class="list-group-item bg-dark text-light p-3 border-secondary">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-primary font-mono">STEP 1</span>
                                <strong>Start an Investigation & Ingest a File</strong>
                            </div>
                            <p class="text-secondary small mb-0">
                                Open the Ingestion page and click one of the <strong>1-Click Demo Scenarios</strong> (e.g. <em>Scenario 1: Brute Force Attack</em>). Point out the <strong>SHA-256 fingerprint</strong> calculated on intake to guarantee evidence immutability.
                            </p>
                        </div>

                        <div class="list-group-item bg-dark text-light p-3 border-secondary">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-info text-dark font-mono">STEP 2</span>
                                <strong>Explore the Unified Chronological Timeline</strong>
                            </div>
                            <p class="text-secondary small mb-0">
                                Click <strong>Timeline</strong>. Show how events from disparate files are unified in time sequence using <code>vis-timeline</code>. Zoom in, pan, and filter by user <code>admin.finance</code>.
                            </p>
                        </div>

                        <div class="list-group-item bg-dark text-light p-3 border-secondary">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-warning text-dark font-mono">STEP 3</span>
                                <strong>Connect the Dots with the Entity Graph</strong>
                            </div>
                            <p class="text-secondary small mb-0">
                                Click <strong>Entity Graph</strong>. Show the <code>Cytoscape.js</code> topological map. <strong>Click node <code>198.51.100.44</code></strong> to demonstrate interactive entity isolation and connected account tracking.
                            </p>
                        </div>

                        <div class="list-group-item bg-dark text-light p-3 border-secondary">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-danger font-mono">STEP 4</span>
                                <strong>Review Explainable Rules & Machine Learning Scores</strong>
                            </div>
                            <p class="text-secondary small mb-0">
                                Click <strong>Anomaly Flags</strong>. Explain <em>Rule 1 (5 failed logins in 2 minutes)</em>, then show the <strong>Isolation Forest</strong> outlier score. State clearly: <em>"The ML model is an unsupervised triage consultant, not definitive legal proof."</em>
                            </p>
                        </div>

                        <div class="list-group-item bg-dark text-light p-3 border-secondary">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-success font-mono">STEP 5 (THE WOW MOMENT)</span>
                                <strong>Generate the Official Report</strong>
                            </div>
                            <p class="text-secondary small mb-0">
                                Click <strong>Final Report</strong>. Show the complete provenance trail linking:
                                <code>Original File (Line #) &rarr; Normalized Event &rarr; Graph Entity &rarr; Plain-English Reason &rarr; Report</code>.
                                Click <strong>Print / Save as PDF</strong>!
                            </p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close Guide</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- vis-timeline JS -->
    <script src="https://unpkg.com/vis-timeline@latest/standalone/umd/vis-timeline-graph2d.min.js"></script>
    <!-- Cytoscape JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cytoscape/3.28.1/cytoscape.min.js"></script>
</body>
</html>
