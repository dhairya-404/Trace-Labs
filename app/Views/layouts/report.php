<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Tracelabs\Core\View::escape($pageTitle ?? 'Official Investigation Report — TraceLab') ?></title>

    <script>
    (function(){try{var t=localStorage.getItem('tracelab-theme');if(t!=='dark'&&t!=='light'){t='dark';}document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark');}})();
    </script>

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.ico">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Serif:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <link href="/assets/vendor/bootstrap-5.3.3/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css?v=23">
</head>
<body>
    <a class="skip-link no-print" href="#main-content">Skip to report</a>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 no-print mx-auto" style="max-width: 900px;">
            <a href="/investigations/<?= $investigation['id'] ?? '' ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to Workspace
            </a>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-secondary btn-sm theme-toggle" id="themeToggleBtn" title="Toggle Light / Dark Mode" aria-label="Toggle light or dark theme">
                    <i class="bi bi-moon-stars" id="themeToggleIcon" aria-hidden="true"></i>
                </button>
                <?php if ($canExportFinal): ?>
                <a href="/investigations/<?= (int)$investigation['id'] ?>/report/json" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-json" aria-hidden="true"></i> Export final JSON</a>
                <button id="printFinal" type="button" class="btn btn-primary btn-sm"><i class="bi bi-printer" aria-hidden="true"></i> Print final / Save PDF</button>
                <?php elseif ($canExportDraft): ?>
                <a href="/investigations/<?= (int)$investigation['id'] ?>/report/draft/json" class="btn btn-outline-secondary btn-sm">Export draft JSON</a>
                <a href="/investigations/<?= (int)$investigation['id'] ?>#case-handoff" class="btn btn-primary btn-sm">Submit for examiner review</a>
                <?php else: ?><span class="tl-badge">Dossier preview · no final export</span><?php endif; ?>
            </div>
        </div>

        <main id="main-content" class="tl-report-sheet">
            <?= $content ?>
        </main>
    </div>
    <?php if ($canExportFinal): ?>
    <script>
    document.getElementById('printFinal').addEventListener('click',async function(){
        try {
            const result=await fetch('/investigations/<?= (int)$investigation['id'] ?>/report/final-status',{cache:'no-store'});
            const current=await result.json();
            if (!result.ok || current.snapshot!==<?= json_encode($ownApproval['snapshot']) ?> || current.revision!==<?= (int)$ownApproval['revision'] ?>) {
                alert('Review or access changed. Reopen the report before printing.'); return;
            }
            window.print();
        } catch(e) { alert('Could not confirm final review status. Retry before printing.'); }
    });
    </script>
    <?php endif; ?>
    <script src="/assets/js/theme.js?v=4"></script>
</body>
</html>
