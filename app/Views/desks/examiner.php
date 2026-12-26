<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow"><i class="bi bi-shield-shaded" aria-hidden="true"></i> Lead Examiner &bull; Command &amp; Provenance Desk</span>
        <h1 class="tl-page-title">Evidence Custody &amp; Case Command</h1>
        <p class="tl-page-subtitle">Oversee multi-source evidence intake, verify SHA-256 chain of custody, and review incoming investigations when authorized.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (\Tracelabs\Models\User::canAccessIntake((int)($_SESSION['user_id'] ?? 0))): ?>
        <a href="/inquiries" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-inbox" aria-hidden="true"></i> Intake Queue (<?= (int)($inquiryCounts['NEW'] ?? 0) ?> New)
        </a>
        <?php endif; ?>
        <a href="/investigations/create" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> New Investigation
        </a>
    </div>
</div>

<div class="row g-3 mb-4 tl-stagger">
    <div class="col-6 col-md-3">
        <div class="metric-tile">
            <div class="metric-label">Active Cases</div>
            <div class="metric-value" data-count="<?= count($investigations) ?>"><?= count($investigations) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-tile">
            <div class="metric-label">Hashed Artifacts</div>
            <div class="metric-value text-info" data-count="<?= count($files) ?>"><?= count($files) ?></div>
        </div>
    </div>
    <?php if (\Tracelabs\Models\User::canAccessIntake((int)($_SESSION['user_id'] ?? 0))): ?>
    <div class="col-6 col-md-3">
        <div class="metric-tile">
            <div class="metric-label">New Inquiries</div>
            <div class="metric-value text-warning" data-count="<?= (int)($inquiryCounts['NEW'] ?? 0) ?>"><?= (int)($inquiryCounts['NEW'] ?? 0) ?></div>
        </div>
    </div>
    <?php endif; ?>
    <div class="col-6 col-md-3">
        <div class="metric-tile">
            <div class="metric-label">Custody Standard</div>
            <div class="metric-value text-success fs-5">SHA-256</div>
        </div>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold mb-0">Recent Cryptographic Intake Ledger</h2>
        <a href="/investigations" class="small text-decoration-none tl-arrow-link">All Workspaces <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($files)): ?>
            <div class="state-panel m-3">
                <p class="text-secondary small mb-2">No evidence artifacts hashed yet.</p>
                <a href="/investigations" class="btn btn-sm btn-primary">Open Workspaces</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-minimal align-middle">
                    <thead>
                        <tr>
                            <th>Investigation</th>
                            <th>Artifact</th>
                            <th>Format</th>
                            <th>SHA-256 Fingerprint</th>
                            <th>Events</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody class="font-mono small">
                        <?php foreach ($files as $f): ?>
                            <tr>
                                <td class="fw-semibold"><?= \Tracelabs\Core\View::escape($f['investigation_title']) ?></td>
                                <td><?= \Tracelabs\Core\View::escape($f['filename']) ?></td>
                                <td><span class="tl-badge"><?= \Tracelabs\Core\View::escape($f['file_format']) ?></span></td>
                                <td><code class="text-info"><?= \Tracelabs\Core\View::escape(substr($f['sha256_hash'], 0, 24)) ?>...</code></td>
                                <td><?= number_format((int)$f['raw_event_count']) ?></td>
                                <td class="text-end">
                                    <a href="/investigations/<?= (int)$f['investigation_id'] ?>/import" class="btn btn-xs btn-outline-secondary">Manifest</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
