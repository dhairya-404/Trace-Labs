<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'Sign In — TraceLab') ?></title>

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
    <link rel="stylesheet" href="/assets/css/style.css?v=13">
</head>
<body class="tl-auth-body">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <div class="d-flex justify-content-between align-items-center w-100 px-3 py-2" style="position: fixed; top: 0; left: 0; z-index: 10;">
        <a href="/" class="btn btn-sm btn-outline-secondary tl-glass-pill px-3">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Home
        </a>
        <button type="button" class="btn btn-sm btn-outline-secondary theme-toggle tl-glass-pill" id="themeToggleBtn" aria-label="Toggle light or dark theme" title="Toggle Light / Dark Mode">
            <i class="bi bi-moon-stars" id="themeToggleIcon" aria-hidden="true"></i>
        </button>
    </div>

    <main id="main-content" class="tl-auth-container tl-enter">
        <?= $content ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/theme.js?v=4"></script>
    <script src="/assets/js/motion.js?v=3"></script>
</body>
</html>
