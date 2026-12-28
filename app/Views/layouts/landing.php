<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'TraceLab — Digital Forensics & Activity Investigation Platform') ?></title>

    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t='dark';}document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark');}})();
    </script>

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.png">

    <meta name="description" content="<?= \Tracelabs\Core\View::escape($metaDescription ?? 'TraceLab is a forensic detective workbench for log normalization, SHA-256 fingerprinting, timeline reconstruction, entity graphs, and anomaly triage.') ?>">
    <meta name="keywords" content="<?= \Tracelabs\Core\View::escape($metaKeywords ?? 'digital forensics, log normalization, timeline reconstruction, SIEM, incident response, DFIR') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <link href="/assets/vendor/bootstrap-5.3.3/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css">
    <?php if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/playground')): ?>
    <link rel="stylesheet" href="/assets/vendor/vis-timeline-7.7.3/vis-timeline-graph2d.min.css">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/style.css?v=23">
</head>
<body>
    <div id="scrollProgressBar" aria-hidden="true"></div>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <header class="tl-nav-shell sticky-top" role="banner">
        <nav class="navbar navbar-expand-lg tl-floating-nav" aria-label="Primary Navigation">
            <div class="container-fluid px-2 px-lg-3">
                <a class="navbar-brand d-flex align-items-center gap-2 font-mono fw-semibold text-light me-0" href="/">
                    <svg width="24" height="24" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                        <rect width="64" height="64" rx="12" fill="currentColor" fill-opacity="0.06" stroke="currentColor" stroke-opacity="0.25" stroke-width="2"/>
                        <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#38bdf8" stroke-width="4" stroke-linecap="round"/>
                        <circle cx="32" cy="32" r="5" fill="#38bdf8"/>
                        <line x1="32" y1="32" x2="46" y2="18" stroke="#38bdf8" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                    <span>TRACELAB</span>
                </a>

                <button class="navbar-toggler tl-glass-pill border-0 px-2 py-1" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="landingNav">
                    <ul class="navbar-nav mx-lg-auto my-2 my-lg-0 gap-1 tl-nav-center-group" id="tlNavCenterGroup">
                        <span class="tl-nav-glide" id="tlNavGlide" aria-hidden="true"></span>
                        <li class="nav-item">
                            <a class="nav-link tl-nav-pill-link" href="/#features">Capabilities</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tl-nav-pill-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/playground') ? 'active' : '' ?>" href="/playground">Playground</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tl-nav-pill-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/logs') ? 'active' : '' ?>" href="/logs">SIEM Formats</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tl-nav-pill-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/inquire') ? 'active' : '' ?>" href="/inquire">Request investigation</a>
                        </li>
                    </ul>

                    <div class="d-flex align-items-center gap-2 pt-2 pt-lg-0">
                        <button type="button" class="btn btn-sm tl-glass-pill tl-nav-icon-btn" id="themeToggleBtn" aria-label="Toggle light or dark theme" title="Toggle Light / Dark Mode">
                            <i class="bi bi-moon-stars" id="themeToggleIcon" aria-hidden="true"></i>
                        </button>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="<?= \Tracelabs\Services\RoleProfile::home($_SESSION['user_role'] ?? null) ?>" class="btn btn-primary btn-sm tl-nav-cta-pill">
                                <i class="bi bi-folder2-open me-1" aria-hidden="true"></i> Open Desk
                            </a>
                            <form method="post" action="/logout" class="d-inline"><?= \Tracelabs\Core\Security::csrfField() ?><button type="submit" class="btn btn-sm tl-glass-pill px-3">Sign Out</button></form>
                        <?php else: ?>
                            <a href="/login" class="btn btn-sm tl-glass-pill px-3">Sign In</a>
                            <a href="/register" class="btn btn-primary btn-sm tl-nav-cta-pill px-3">Create Account</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>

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

    <main id="main-content" tabindex="-1" class="tl-enter">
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
                        <li><a href="/inquire" class="text-secondary text-decoration-none">Request investigation</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-4">
                    <h6 class="text-light small fw-semibold text-uppercase mb-2">Access</h6>
                    <ul class="list-unstyled small text-secondary d-flex flex-column gap-1 mb-0">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li><a href="<?= \Tracelabs\Services\RoleProfile::home($_SESSION['user_role'] ?? null) ?>" class="text-secondary text-decoration-none">Investigation Desk</a></li>
                            <li><form method="post" action="/logout" class="d-inline"><?= \Tracelabs\Core\Security::csrfField() ?><button type="submit" class="btn btn-link p-0 text-secondary text-decoration-none">Sign Out</button></form></li>
                        <?php else: ?>
                            <li><a href="/login" class="text-secondary text-decoration-none">Analyst Sign In</a></li>
                            <li><a href="/register" class="text-secondary text-decoration-none">Create Account</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="border-top pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2 small text-muted" style="border-color: var(--border-color) !important;">
                <span>&copy; 2026 TraceLab DFIR &bull; <a href="/#privacy">Privacy &amp; service information</a></span>
                <span>Evidence import &bull; Timeline &bull; Triage</span>
            </div>
        </div>
    </footer>

    <!-- Toast notification container (motion.js ensures it if absent) -->
    <div id="tlToastContainer" class="tl-toast-container" aria-live="polite" aria-atomic="true"></div>

    <script src="/assets/vendor/bootstrap-5.3.3/bootstrap.bundle.min.js"></script>
    <?php if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/playground')): ?>
    <script src="/assets/vendor/vis-timeline-7.7.3/vis-timeline-graph2d.min.js"></script>
    <?php endif; ?>
    <script src="/assets/js/theme.js?v=4"></script>
    <script src="/assets/js/motion.js?v=3"></script>
    <script src="/assets/vendor/lenis-1.1.18/lenis.min.js" defer></script>
    <script>
    (function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        window.addEventListener('DOMContentLoaded', function () {
            if (typeof Lenis === 'undefined') return;
            var lenis = new Lenis({
                lerp: 0.18,
                smoothWheel: true,
                wheelMultiplier: 1.0,
                touchMultiplier: 1.2,
                syncTouch: false
            });
            document.documentElement.classList.add('lenis');
            var rafId;
            function raf(time) {
                lenis.raf(time);
                rafId = window.requestAnimationFrame(raf);
            }
            rafId = window.requestAnimationFrame(raf);
            window.addEventListener('beforeunload', function () {
                if (rafId) window.cancelAnimationFrame(rafId);
                lenis.destroy();
            });
        });
    })();
    </script>
    <script>
    (function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) return;

        window.addEventListener('DOMContentLoaded', function () {
            var group = document.getElementById('tlNavCenterGroup');
            var glide = document.getElementById('tlNavGlide');
            if (!group || !glide) return;

            var links = group.querySelectorAll('.tl-nav-pill-link');
            if (!links.length) return;

            var activeLink = group.querySelector('.tl-nav-pill-link.active');
            var rafId = null;

            function moveTo(el, instant) {
                if (!el) {
                    glide.style.opacity = '0';
                    return;
                }
                if (rafId) window.cancelAnimationFrame(rafId);
                rafId = window.requestAnimationFrame(function () {
                    var gr = group.getBoundingClientRect();
                    var er = el.getBoundingClientRect();
                    var x = er.left - gr.left;
                    var w = er.width;
                    if (instant) glide.style.transition = 'none';
                    glide.style.width = w + 'px';
                    glide.style.transform = 'translate3d(' + x + 'px, 0, 0)';
                    glide.style.opacity = '1';
                    if (instant) {
                        void glide.offsetWidth;
                        glide.style.transition = '';
                    }
                    rafId = null;
                });
            }

            if (activeLink) moveTo(activeLink, true);

            links.forEach(function (link) {
                link.addEventListener('pointerenter', function () {
                    group.classList.add('is-hovering');
                    moveTo(link, false);
                });
                link.addEventListener('focus', function () {
                    group.classList.add('is-hovering');
                    moveTo(link, false);
                });
            });

            group.addEventListener('pointerleave', function () {
                group.classList.remove('is-hovering');
                moveTo(activeLink, false);
            });

            window.addEventListener('resize', function () {
                if (activeLink) moveTo(activeLink, true);
            });
        });
    })();
    </script>
</body>
</html>
