<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'Official Investigation Report — TraceLab') ?></title>

    <!-- Theme bootstrap (pre-paint, avoids flash) -->
    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}})();
    </script>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64' fill='none'%3E%3Crect width='64' height='64' rx='4' fill='%23FAFAF9'/%3E%3Ccircle cx='32' cy='32' r='22' stroke='%23D6D3D1' stroke-width='2' stroke-dasharray='8 6'/%3E%3Cpath d='M 32 16 A 16 16 0 1 1 16 32' stroke='%231D4ED8' stroke-width='4' stroke-linecap='round'/%3E%3Ccircle cx='32' cy='32' r='5' fill='%231D4ED8'/%3E%3Ccircle cx='32' cy='32' r='2.5' fill='%23FFFFFF'/%3E%3Cline x1='32' y1='32' x2='48' y2='16' stroke='%231D4ED8' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Serif:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/minimal.css?v=<?= time() ?>">

    <style>
        body {
            background-color: var(--bg-paper);
            color: var(--ink-primary);
            font-family: var(--font-mono);
            font-size: var(--text-sm);
        }

        .report-page {
            background: var(--bg-sheet);
            border: 1px solid var(--rule-hairline);
            border-radius: 2px;
            padding: var(--sp-12);
            margin-top: var(--sp-6);
            margin-bottom: var(--sp-12);
            max-width: 860px;
            margin-left: auto;
            margin-right: auto;
        }

        .report-page h1,
        .report-page h2,
        .report-page h3 {
            font-family: var(--font-mono);
            color: var(--ink-primary);
        }

        .report-narrative {
            font-family: var(--font-serif);
            font-size: 1rem;
            line-height: 1.6;
            color: var(--ink-primary);
        }

        .hash-code {
            font-family: var(--font-mono);
            font-size: var(--text-xs);
            word-break: break-all;
            background: var(--bg-paper);
            border: 1px solid var(--rule-hairline);
            padding: 2px 6px;
            border-radius: 2px;
            color: var(--ink-secondary);
        }

        @media print {
            body { background: white !important; }
            .no-print { display: none !important; }
            .report-page {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3 no-print" style="max-width: 860px; margin-left: auto; margin-right: auto;">
            <a href="/investigations/<?= $investigation['id'] ?? '' ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Back to Workspace
            </a>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm theme-toggle" title="Toggle theme" aria-label="Toggle dark mode"><i class="bi bi-moon"></i></button>
                <a href="/investigations/<?= $investigation['id'] ?? '' ?>/report/json" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-filetype-json"></i> Export JSON
                </a>
                <button onclick="window.print()" class="btn btn-primary btn-sm">
                    <i class="bi bi-printer"></i> Print / Save as PDF
                </button>
            </div>
        </div>

        <div class="report-page">
            <?= $content ?>
        </div>
    </div>
    <script src="/assets/js/theme.js?v=<?= time() ?>"></script>
</body>
</html>