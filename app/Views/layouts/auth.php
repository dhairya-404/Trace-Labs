<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'Sign In — TraceLab') ?></title>

    <!-- Theme bootstrap (pre-paint, avoids flash) -->
    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}})();
    </script>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64' fill='none'%3E%3Crect width='64' height='64' rx='4' fill='%23FAFAF9'/%3E%3Ccircle cx='32' cy='32' r='22' stroke='%23D6D3D1' stroke-width='2' stroke-dasharray='8 6'/%3E%3Cpath d='M 32 16 A 16 16 0 1 1 16 32' stroke='%231D4ED8' stroke-width='4' stroke-linecap='round'/%3E%3Ccircle cx='32' cy='32' r='5' fill='%231D4ED8'/%3E%3Ccircle cx='32' cy='32' r='2.5' fill='%23FFFFFF'/%3E%3Cline x1='32' y1='32' x2='48' y2='16' stroke='%231D4ED8' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.png">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Serif:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- TraceLab Evidence Room Design System -->
    <link rel="stylesheet" href="/assets/css/minimal.css?v=<?= time() ?>">

    <style>
        body {
            background-color: var(--bg-paper);
            color: var(--ink-primary);
            font-family: var(--font-mono);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: var(--sp-6);
        }

        .auth-container {
            width: 100%;
            max-width: 400px;
        }

        .auth-card {
            background: var(--bg-sheet);
            border: 1px solid var(--rule-hairline);
            border-radius: 2px;
            padding: var(--sp-8) var(--sp-6);
        }

        .auth-brand {
            display: flex;
            align-items: center;
            gap: var(--sp-2);
            margin-bottom: var(--sp-6);
        }

        .auth-brand-name {
            font-family: var(--font-mono);
            font-size: var(--text-sm);
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--ink-primary);
        }

        .auth-title {
            font-family: var(--font-mono);
            font-size: var(--text-lg);
            font-weight: 600;
            color: var(--ink-primary);
            margin-bottom: var(--sp-1);
        }

        .auth-subtitle {
            font-family: var(--font-mono);
            font-size: var(--text-sm);
            color: var(--ink-secondary);
            margin-bottom: var(--sp-6);
        }

        .auth-divider {
            border: none;
            border-top: 1px solid var(--rule-hairline);
            margin: var(--sp-4) 0;
        }

        .auth-footer-text {
            font-family: var(--font-mono);
            font-size: var(--text-xs);
            color: var(--ink-muted);
            text-align: center;
            margin-top: var(--sp-4);
        }

        .auth-footer-text a {
            color: var(--signal-info);
            text-decoration: none;
        }

        .auth-footer-text a:hover {
            text-decoration: underline;
        }

        .form-label-auth {
            font-family: var(--font-mono);
            font-size: var(--text-xs);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--ink-secondary);
            margin-bottom: var(--sp-1);
            display: block;
        }
    </style>
</head>
<body>
    <button type="button" class="btn btn-sm btn-outline-secondary theme-toggle" title="Toggle theme" aria-label="Toggle dark mode" style="position: fixed; top: var(--sp-3); right: var(--sp-3);"><i class="bi bi-moon"></i></button>
    <div class="auth-container">
        <?= $content ?>
    </div>
    <script src="/assets/js/theme.js?v=<?= time() ?>"></script>
</body>
</html>