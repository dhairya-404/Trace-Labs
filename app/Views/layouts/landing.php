<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Digital Forensics & Activity Investigation Platform') ?></title>

    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','light');document.documentElement.setAttribute('data-bs-theme','light');}})();
    </script>

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.png">

    <meta name="description" content="<?= \Tracelabs\Core\View::escape($metaDescription ?? 'TraceLab is a forensic detective workbench for log normalization, SHA-256 chain-of-custody, timeline reconstruction, entity graphs, and anomaly triage.') ?>">
    <meta name="keywords" content="<?= \Tracelabs\Core\View::escape($metaKeywords ?? 'digital forensics, log normalization, timeline reconstruction, SIEM, incident response, DFIR') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://unpkg.com/vis-timeline@latest/styles/vis-timeline-graph2d.min.css" rel="stylesheet" type="text/css">
    <link rel="stylesheet" href="/assets/css/style.css?v=4">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <nav class="navbar navbar-expand-lg navbar-minimal sticky-top py-2" aria-label="Primary Navigation">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 font-mono fw-semibold text-light" href="/">
                <svg width="24" height="24" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                    <rect width="64" height="64" rx="12" fill="currentColor" fill-opacity="0.06" stroke="currentColor" stroke-opacity="0.25" stroke-width="2"/>
                    <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#0284c7" stroke-width="4" stroke-linecap="round"/>
                    <circle cx="32" cy="32" r="5" fill="#0284c7"/>
                    <line x1="32" y1="32" x2="46" y2="18" stroke="#0284c7" stroke-width="3" stroke-linecap="round"/>
                </svg>
                <span>TRACELAB</span>
            </a>

            <button class="navbar-toggler border-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="landingNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-1">
                    <li class="nav-item">
                        <a class="nav-link" href="/#features">Capabilities</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/playground') ? 'active' : '' ?>" href="/playground">Playground</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/logs') ? 'active' : '' ?>" href="/logs">SIEM Formats</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="themeToggleBtn" aria-label="Toggle light or dark theme" title="Toggle Light / Dark Mode">
                        <i class="bi bi-moon-stars" id="themeToggleIcon" aria-hidden="true"></i>
                    </button>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="/investigations" class="btn btn-primary btn-sm">
                            <i class="bi bi-folder2-open me-1" aria-hidden="true"></i> Open Desk
                        </a>
                        <a href="/logout" class="btn btn-outline-secondary btn-sm">Sign Out</a>
                    <?php else: ?>
                        <a href="/login" class="btn btn-outline-secondary btn-sm">Sign In</a>
                        <a href="/register" class="btn btn-primary btn-sm">Create Account</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <?php if (!isset($_SESSION['user_id'])): ?>
    <div id="publicWelcomeBanner" class="border-bottom" style="background: var(--bg-surface-subtle); border-color: var(--border-color) !important; display: none;">
        <div class="container py-2 d-flex align-items-center justify-content-between flex-wrap gap-2 small">
            <div class="text-secondary">
                <strong class="text-light">Welcome to TraceLab:</strong>
                Explore client-side log parsing in the <a href="/playground" class="text-decoration-none" style="color: var(--accent-primary);">Playground</a>, or <a href="/register" class="text-decoration-none" style="color: var(--accent-primary);">create an account</a> / <a href="/login" class="text-decoration-none" style="color: var(--accent-primary);">sign in</a> to access your private Investigation Desk.
            </div>
            <button type="button" class="btn btn-xs btn-outline-secondary" id="dismissPublicWelcome">Dismiss</button>
        </div>
    </div>
    <script>
    (function() {
        try {
            var banner = document.getElementById('publicWelcomeBanner');
            if (banner && !sessionStorage.getItem('tl_public_welcome_dismissed')) {
                banner.style.display = 'block';
                document.getElementById('dismissPublicWelcome').addEventListener('click', function() {
                    sessionStorage.setItem('tl_public_welcome_dismissed', '1');
                    banner.style.display = 'none';
                });
            }
        } catch (e) {}
    })();
    </script>
    <?php endif; ?>

    <main id="main-content">
        <?= $content ?>
    </main>

    <footer class="border-top py-4 mt-5" style="border-color: var(--border-color) !important; background-color: var(--bg-surface);">
        <div class="container">
            <div class="row g-4 mb-3">
                <div class="col-lg-5">
                    <div class="fw-semibold font-mono text-light mb-2">TRACELAB</div>
                    <p class="text-secondary small mb-0" style="max-width: 400px;">
                        Digital activity log normalization, chronological timeline reconstruction, entity linking, and dual-engine anomaly triage.
                    </p>
                </div>
                <div class="col-6 col-lg-3">
                    <h6 class="text-light small fw-semibold text-uppercase mb-2">Platform</h6>
                    <ul class="list-unstyled small text-secondary d-flex flex-column gap-1 mb-0">
                        <li><a href="/#features" class="text-secondary text-decoration-none">Capabilities</a></li>
                        <li><a href="/playground" class="text-secondary text-decoration-none">Client-Side Playground</a></li>
                        <li><a href="/logs" class="text-secondary text-decoration-none">SIEM Format Directory</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-4">
                    <h6 class="text-light small fw-semibold text-uppercase mb-2">Access</h6>
                    <ul class="list-unstyled small text-secondary d-flex flex-column gap-1 mb-0">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li><a href="/investigations" class="text-secondary text-decoration-none">Investigation Desk</a></li>
                            <li><a href="/logout" class="text-secondary text-decoration-none">Sign Out</a></li>
                        <?php else: ?>
                            <li><a href="/login" class="text-secondary text-decoration-none">Analyst Sign In</a></li>
                            <li><a href="/register" class="text-secondary text-decoration-none">Create Account</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="border-top pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2 small text-muted" style="border-color: var(--border-color) !important;">
                <span>&copy; 2026 TraceLab DFIR</span>
                <span>PHP 8.3 MVC &bull; SQLite &bull; Isolation Forest ML</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/vis-timeline@latest/standalone/umd/vis-timeline-graph2d.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/vanta@0.5.24/dist/vanta.net.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.14/dist/lenis.min.js"></script>

    <script>
    (function() {
        var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var vantaEffect = null;
        var lenis = null;

        function getTheme() {
            return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        }

        function updateThemeIcon() {
            var icon = document.getElementById('themeToggleIcon');
            if (!icon) return;
            icon.className = getTheme() === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
        }

        function initVanta() {
            var el = document.getElementById('vantaHeroBg');
            if (!el || reducedMotion || window.innerWidth < 768) return;
            if ((navigator.hardwareConcurrency || 4) < 2) return;
            if (typeof VANTA === 'undefined' || typeof THREE === 'undefined') return;

            if (vantaEffect && typeof vantaEffect.destroy === 'function') {
                vantaEffect.destroy();
                vantaEffect = null;
            }

            var dark = getTheme() === 'dark';
            try {
                vantaEffect = VANTA.NET({
                    el: el,
                    THREE: THREE,
                    mouseControls: true,
                    touchControls: false,
                    gyroControls: false,
                    minHeight: 200.0,
                    minWidth: 200.0,
                    scale: 1.0,
                    scaleMobile: 1.0,
                    color: dark ? 0x38bdf8 : 0x0284c7,
                    backgroundColor: dark ? 0x0e1420 : 0xf1f5f9,
                    points: 8.0,
                    maxDistance: 20.0,
                    spacing: 18.0
                });
            } catch (e) {}
        }

        function setTheme(next) {
            document.documentElement.setAttribute('data-theme', next);
            document.documentElement.setAttribute('data-bs-theme', next);
            try { localStorage.setItem('tracelab-theme', next); } catch (e) {}
            updateThemeIcon();
            initVanta();
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateThemeIcon();
            initVanta();

            var toggleBtn = document.getElementById('themeToggleBtn');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    setTheme(getTheme() === 'dark' ? 'light' : 'dark');
                });
            }

            if (!reducedMotion && typeof Lenis !== 'undefined' && typeof gsap !== 'undefined') {
                if (typeof ScrollTrigger !== 'undefined') {
                    gsap.registerPlugin(ScrollTrigger);
                }
                lenis = new Lenis({ duration: 1.05, smoothWheel: true });
                if (typeof ScrollTrigger !== 'undefined') {
                    lenis.on('scroll', ScrollTrigger.update);
                }
                var tickerCb = function(time) { lenis.raf(time * 1000); };
                gsap.ticker.add(tickerCb);
                gsap.ticker.lagSmoothing(0);

                gsap.from('.gsap-hero-item', {
                    opacity: 0,
                    y: 16,
                    duration: 0.55,
                    stagger: 0.08,
                    ease: 'power2.out',
                    clearProps: 'transform,opacity'
                });
            }
        });

        window.addEventListener('beforeunload', function() {
            if (vantaEffect && typeof vantaEffect.destroy === 'function') {
                vantaEffect.destroy();
                vantaEffect = null;
            }
            if (lenis && typeof lenis.destroy === 'function') {
                lenis.destroy();
                lenis = null;
            }
        });
    })();
    </script>
</body>
</html>
