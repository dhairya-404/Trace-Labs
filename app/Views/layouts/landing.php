<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Digital Forensics & Activity Investigation Platform') ?></title>

    <!-- Theme bootstrap (pre-paint, avoids flash) -->
    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}})();
    </script>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64' fill='none'%3E%3Crect width='64' height='64' rx='4' fill='%23FAFAF9'/%3E%3Ccircle cx='32' cy='32' r='22' stroke='%23D6D3D1' stroke-width='2' stroke-dasharray='8 6'/%3E%3Cpath d='M 32 16 A 16 16 0 1 1 16 32' stroke='%231D4ED8' stroke-width='4' stroke-linecap='round'/%3E%3Cpath d='M 22 32 A 10 10 0 0 1 32 22' stroke='%23B91C1C' stroke-width='3' stroke-linecap='round'/%3E%3Ccircle cx='32' cy='32' r='5' fill='%231D4ED8'/%3E%3Ccircle cx='32' cy='32' r='2.5' fill='%23FFFFFF'/%3E%3Cline x1='32' y1='32' x2='48' y2='16' stroke='%231D4ED8' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.png">

    <!-- SEO Meta Tags -->
    <meta name="description" content="<?= \Tracelabs\Core\View::escape($metaDescription ?? 'TraceLab is an open-source forensic detective workbench that normalizes heterogeneous activity logs, reconstructs chronological timeline swimlanes, maps entity relationships, and triages threats with hybrid rules and Isolation Forest ML.') ?>">
    <meta name="keywords" content="<?= \Tracelabs\Core\View::escape($metaKeywords ?? 'digital forensics, log normalization, timeline reconstruction, SIEM, incident response, DFIR, entity linking, anomaly detection, isolation forest, cyber investigation') ?>">
    <meta name="author" content="Dhairya Patel (@dhairya-404)">
    <link rel="canonical" href="https://trace-labs.vercel.app<?= \Tracelabs\Core\View::escape($_SERVER['REQUEST_URI'] ?? '') ?>">

    <!-- OpenGraph -->
    <meta property="og:title" content="<?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Digital Activity Forensics & Anomaly Triage') ?>">
    <meta property="og:description" content="<?= \Tracelabs\Core\View::escape($metaDescription ?? 'Ingest messy server logs, calculate SHA-256 digital fingerprints, reconstruct synchronized timelines, and triage anomalies with explainable rules + ML.') ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://trace-labs.vercel.app<?= \Tracelabs\Core\View::escape($_SERVER['REQUEST_URI'] ?? '') ?>">
    <meta property="og:site_name" content="TraceLab DFIR">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Digital Activity Forensics & Anomaly Triage') ?>">
    <meta name="twitter:description" content="<?= \Tracelabs\Core\View::escape($metaDescription ?? 'The detective desk for digital event logs: timeline reconstruction, entity graphs, and dual-engine anomaly triage.') ?>">

    <!-- Schema.org JSON-LD -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "TraceLab",
      "operatingSystem": "All (Web-based)",
      "applicationCategory": "SecurityApplication",
      "description": "Digital Activity Log Normalization, Timeline Reconstruction, Entity Linking, and Dual-Engine Anomaly Detection Workbench.",
      "url": "https://trace-labs.vercel.app",
      "offers": { "@type": "Offer", "price": "0", "priceCurrency": "USD" },
      "author": { "@type": "Person", "name": "Dhairya Patel" }
    }
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Serif:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- vis-timeline CSS -->
    <link href="https://unpkg.com/vis-timeline@latest/styles/vis-timeline-graph2d.min.css" rel="stylesheet" type="text/css" />

    <!-- TraceLab Evidence Room Design System -->
    <link rel="stylesheet" href="/assets/css/minimal.css?v=<?= time() ?>">

    <style>
        .landing-hero {
            background: var(--bg-sheet);
            border-bottom: 1px solid var(--rule-hairline);
            padding: var(--sp-16) 0 var(--sp-12);
        }

        .feature-card {
            background: var(--bg-sheet);
            border: 1px solid var(--rule-hairline);
            border-radius: 2px;
            padding: var(--sp-6);
            height: 100%;
            transition: border-color 0.1s ease;
        }

        .feature-card:hover {
            border-color: var(--rule-strong);
        }

        .stat-box {
            background: var(--bg-paper);
            border: 1px solid var(--rule-hairline);
            border-radius: 2px;
            padding: var(--sp-4);
            text-align: center;
        }

        .section-label {
            font-family: var(--font-mono);
            font-size: var(--text-xs);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--ink-muted);
            margin-bottom: var(--sp-3);
            display: block;
        }

        .reveal {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.5s ease, transform 0.5s ease;
        }

        .reveal.revealed {
            opacity: 1;
            transform: translateY(0);
        }

        .delay-1 { transition-delay: 0.06s; }
        .delay-2 { transition-delay: 0.12s; }
        .delay-3 { transition-delay: 0.18s; }
        .delay-4 { transition-delay: 0.24s; }
        .delay-5 { transition-delay: 0.30s; }
        .delay-6 { transition-delay: 0.36s; }

        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1 !important; transform: none !important; transition: none !important; }
        }
    </style>
</head>
<body>
    <!-- Top Public Navigation -->
    <nav class="navbar navbar-expand-lg nav-landing sticky-top py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="/">
                <svg width="22" height="22" viewBox="0 0 64 64" fill="none">
                    <rect width="64" height="64" rx="4" fill="#FAFAF9"/>
                    <circle cx="32" cy="32" r="22" stroke="#D6D3D1" stroke-width="2" stroke-dasharray="8 6"/>
                    <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#1D4ED8" stroke-width="4" stroke-linecap="round"/>
                    <circle cx="32" cy="32" r="6" fill="#1D4ED8"/>
                    <circle cx="32" cy="32" r="3" fill="#FFFFFF"/>
                    <line x1="32" y1="32" x2="48" y2="16" stroke="#1D4ED8" stroke-width="3" stroke-linecap="round"/>
                </svg>
                <span style="font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; font-size: var(--text-sm);">TRACELAB</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" style="border: none; box-shadow: none;">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="landingNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-0" style="font-family: var(--font-mono); font-size: var(--text-sm);">
                    <li class="nav-item">
                        <a class="nav-link" href="/#features">Capabilities</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/playground') ? 'active' : '' ?>" href="/playground">Playground</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/logs') ? 'active' : '' ?>" href="/logs">SIEM Directory</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="https://github.com/dhairya-404/Trace-Labs" target="_blank" rel="noopener">GitHub</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary theme-toggle" title="Toggle theme" aria-label="Toggle dark mode"><i class="bi bi-moon"></i></button>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="/investigations" class="btn btn-primary btn-sm">
                            Open Desk <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    <?php else: ?>
                        <a href="/login" class="btn btn-outline-secondary btn-sm">Sign In</a>
                        <a href="/investigations" class="btn btn-primary btn-sm">Launch Desk</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content Injection -->
    <main>
        <?= $content ?>
    </main>

    <!-- Footer -->
    <footer style="background: var(--bg-paper); border-top: 1px solid var(--rule-hairline); padding: var(--sp-12) 0 var(--sp-8);">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-2 mb-2" style="font-family: var(--font-mono);">
                        <svg width="22" height="22" viewBox="0 0 64 64" fill="none">
                            <rect width="64" height="64" rx="4" fill="#FAFAF9"/>
                            <circle cx="32" cy="32" r="22" stroke="#D6D3D1" stroke-width="2" stroke-dasharray="8 6"/>
                            <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#1D4ED8" stroke-width="4" stroke-linecap="round"/>
                            <circle cx="32" cy="32" r="6" fill="#1D4ED8"/>
                            <circle cx="32" cy="32" r="3" fill="#FFFFFF"/>
                            <line x1="32" y1="32" x2="48" y2="16" stroke="#1D4ED8" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                        <span style="font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; font-size: var(--text-sm);">TRACELAB</span>
                    </div>
                    <p style="color: var(--ink-secondary); font-size: var(--text-sm); max-width: 400px; font-family: var(--font-mono);">
                        An open-source investigative platform for digital activity log normalization, chronological timeline reconstruction, entity linking, and dual-engine anomaly triage.
                    </p>
                    <div class="d-flex gap-2 mt-3">
                        <a href="https://github.com/dhairya-404/Trace-Labs" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" style="font-family: var(--font-mono); font-size: var(--text-xs);">
                            <i class="bi bi-star me-1"></i> Star on GitHub
                        </a>
                        <a href="/playground" class="btn btn-sm btn-outline-secondary" style="font-family: var(--font-mono); font-size: var(--text-xs);">
                            <i class="bi bi-play me-1"></i> Playground
                        </a>
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <span class="section-label">Product</span>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0" style="font-family: var(--font-mono); font-size: var(--text-xs);">
                        <li><a href="/playground" style="color: var(--ink-secondary);">Live Playground</a></li>
                        <li><a href="/#features" style="color: var(--ink-secondary);">Dual Anomaly Engine</a></li>
                        <li><a href="/#features" style="color: var(--ink-secondary);">Entity Graph</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3">
                    <span class="section-label">SIEM Directory</span>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0" style="font-family: var(--font-mono); font-size: var(--text-xs);">
                        <li><a href="/logs/windows-event-4624-logon-analyzer" style="color: var(--ink-secondary);">Windows Event 4624</a></li>
                        <li><a href="/logs/palo-alto-traffic-exfiltration-timeline" style="color: var(--ink-secondary);">Palo Alto Exfiltration</a></li>
                        <li><a href="/logs/ssh-auth-log-brute-force-visualizer" style="color: var(--ink-secondary);">SSH Brute Force</a></li>
                        <li><a href="/logs/apache-access-log-analyzer" style="color: var(--ink-secondary);">Apache Web Access</a></li>
                    </ul>
                </div>

                <div class="col-lg-2">
                    <span class="section-label">Security</span>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
                        <li>MIT License</li>
                        <li>SHA-256 Provenance</li>
                        <li>Zero-Trust Ready</li>
                    </ul>
                </div>
            </div>

            <div style="border-top: 1px solid var(--rule-hairline); padding-top: var(--sp-4); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--sp-2); font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
                <div>
                    &copy; 2026 <strong>TraceLab</strong> &mdash; <a href="https://github.com/dhairya-404" target="_blank" rel="noopener" style="color: var(--signal-info);">Dhairya Patel</a>
                </div>
                <div>
                    Pure PHP 8.3 MVC &bull; scikit-learn ML
                </div>
            </div>
        </div>
    </footer>

    <!-- TraceLab theme toggle -->
    <script src="/assets/js/theme.js?v=<?= time() ?>"></script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- vis-timeline JS -->
    <script src="https://unpkg.com/vis-timeline@latest/standalone/umd/vis-timeline-graph2d.min.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const revealElements = document.querySelectorAll('.reveal');
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('revealed');
                        observer.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '0px 0px -40px 0px', threshold: 0.06 });
            revealElements.forEach(function(el) { observer.observe(el); });
        } else {
            revealElements.forEach(function(el) { el.classList.add('revealed'); });
        }
    });
    </script>
</body>
</html>