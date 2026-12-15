<!-- Page Header -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
        <span style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin-bottom: 4px;">
            #INV-<?= str_pad((string)$investigation['id'], 3, '0', STR_PAD_LEFT) ?> &bull; Forensic Incident Dossier
        </span>
        <h1 style="font-size: var(--text-xl); font-weight: 600; margin-bottom: 4px;"><?= \Tracelabs\Core\View::escape($investigation['title']) ?></h1>
        <div class="d-flex align-items-center gap-3 flex-wrap" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-secondary);">
            <span><i class="bi bi-person-badge me-1"></i> Lead: <strong style="color: var(--ink-primary);"><?= \Tracelabs\Core\View::escape($investigation['lead_analyst']) ?></strong></span>
            <span>&bull;</span>
            <span><i class="bi bi-clock-history me-1"></i> Created <?= $investigation['created_at'] ?></span>
            <span style="background: var(--bg-low); color: var(--signal-low); border: 1px solid var(--tint-low-border); padding: 1px 8px; border-radius: 2px; font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Evidence Locked</span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="/investigations/<?= $investigation['id'] ?>/import" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-plus me-1"></i> Import Logs
        </a>
        <a href="/investigations/<?= $investigation['id'] ?>/report" class="btn btn-primary btn-sm">
            <i class="bi bi-file-earmark-text me-1"></i> Generate Report
        </a>
    </div>
</div>

<!-- Workflow Tiles -->
<div class="row g-3" style="margin-bottom: var(--sp-4);">
    <?php
    $tiles = [
        ['num' => '01', 'label' => 'Fingerprints',     'icon' => 'bi-shield-check',      'count' => count($files),          'color' => 'var(--signal-low)',    'desc' => 'Ingested log manifests with SHA-256 fingerprints for non-repudiation.',       'href' => '/import',     'cta' => 'View manifest'],
        ['num' => '02', 'label' => 'Timeline',          'icon' => 'bi-clock-history',     'count' => number_format($totalEvents), 'color' => 'var(--signal-info)',  'desc' => 'Synchronized timeline across all auth, firewall, and server streams.',    'href' => '/timeline',   'cta' => 'Open timeline'],
        ['num' => '03', 'label' => 'Entity Topology',   'icon' => 'bi-diagram-3',         'count' => count($entities),       'color' => 'var(--ink-primary)',   'desc' => 'Topological graph interconnecting accounts, IPs, and endpoints.',          'href' => '/graph',      'cta' => 'Explore graph'],
        ['num' => '04', 'label' => 'Anomaly Leads',     'icon' => 'bi-shield-exclamation','count' => count($findings),       'color' => 'var(--signal-critical)', 'desc' => 'Deterministic rules fused with Isolation Forest ML scoring.',            'href' => '/detections', 'cta' => 'Inspect findings'],
    ];
    foreach ($tiles as $tile):
    ?>
    <div class="col-md-6 col-xl-3">
        <div class="card h-100 p-3 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center" style="margin-bottom: var(--sp-2);">
                <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-muted);"><?= $tile['num'] ?> // <?= $tile['label'] ?></span>
                <i class="bi <?= $tile['icon'] ?>" style="color: <?= $tile['color'] ?>;"></i>
            </div>
            <div style="font-family: var(--font-mono); font-size: var(--text-2xl); font-weight: 600; color: <?= $tile['color'] ?>; margin-bottom: var(--sp-1); line-height: 1;"><?= $tile['count'] ?></div>
            <p style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-secondary); line-height: 1.5; margin-bottom: var(--sp-3); flex: 1;">
                <?= $tile['desc'] ?>
            </p>
            <a href="/investigations/<?= $investigation['id'] ?>/<?= $tile['href'] ?>" class="btn btn-sm btn-outline-secondary w-100" style="font-size: var(--text-xs);">
                <?= $tile['cta'] ?> <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Evidence Manifest Table -->
<div class="card" style="overflow: hidden;">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Evidence Manifest &amp; SHA-256 Hashes</span>
        <a href="/investigations/<?= $investigation['id'] ?>/import" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Ingest New File
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($files)): ?>
            <div class="text-center" style="padding: var(--sp-12);">
                <i class="bi bi-file-earmark" style="font-size: 1.75rem; color: var(--ink-muted); display: block; margin-bottom: var(--sp-3);"></i>
                <h2 style="font-size: var(--text-base); margin-bottom: var(--sp-2);">No evidence files ingested</h2>
                <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); margin-bottom: var(--sp-3);">Upload a CSV or JSON file, or select a sample scenario.</p>
                <a href="/investigations/<?= $investigation['id'] ?>/import" class="btn btn-sm btn-primary">Go to ingestion</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-cyber mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Evidence File</th>
                            <th>Format</th>
                            <th>SHA-256 Fingerprint</th>
                            <th>Records</th>
                            <th>Size</th>
                            <th>Ingested</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($files as $f): ?>
                            <tr>
                                <td style="color: var(--ink-muted);"><?= $f['id'] ?></td>
                                <td style="font-weight: 500;">
                                    <i class="bi bi-file-earmark me-1" style="color: var(--ink-muted);"></i>
                                    <?= \Tracelabs\Core\View::escape($f['filename']) ?>
                                </td>
                                <td>
                                    <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); border: 1px solid var(--rule-hairline); padding: 1px 6px; border-radius: 2px;">
                                        <?= $f['file_format'] ?>
                                    </span>
                                </td>
                                <td>
                                    <code style="font-size: var(--text-xs); color: var(--signal-info); word-break: break-all;">
                                        <?= $f['sha256_hash'] ?>
                                    </code>
                                </td>
                                <td style="color: var(--signal-info);"><?= number_format($f['raw_event_count']) ?></td>
                                <td style="color: var(--ink-secondary);"><?= number_format($f['file_size'] / 1024, 1) ?> KB</td>
                                <td style="color: var(--ink-muted);"><?= $f['uploaded_at'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>