<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow"><i class="bi bi-journal-check text-success" aria-hidden="true"></i> Legal Auditor &bull; Compliance &amp; Audit Desk</span>
        <h1 class="tl-page-title">Provenance Audit &amp; Dossier Exports</h1>
        <p class="tl-page-subtitle">Inspect SHA-256 evidence fingerprints, inspect Isolation Forest ML validation benchmarks, and export review-ready dossiers.</p>
    </div>
    <a href="/investigations" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-folder2-open" aria-hidden="true"></i> All Workspaces
    </a>
</div>

<div class="row g-3 mb-4 tl-stagger">
    <div class="col-6 col-md-3">
        <div class="metric-tile text-center">
            <div class="metric-label">ML Precision</div>
            <div class="metric-value text-success"><?= $evalReport['academic_validation_metrics']['precision'] * 100 ?>%</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-tile text-center">
            <div class="metric-label">ML Recall</div>
            <div class="metric-value text-info"><?= $evalReport['academic_validation_metrics']['recall'] * 100 ?>%</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-tile text-center">
            <div class="metric-label">Hashed Files</div>
            <div class="metric-value" data-count="<?= (int)$totalFiles ?>"><?= (int)$totalFiles ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-tile text-center">
            <div class="metric-label">Flagged Findings</div>
            <div class="metric-value text-danger" data-count="<?= (int)$totalFindings ?>"><?= (int)$totalFindings ?></div>
        </div>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold mb-0">Case Dossiers &amp; JSON Provenance Exports</h2>
        <span class="tl-badge tl-badge-success">Audit Ready</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($investigations)): ?>
            <div class="state-panel m-3">
                <p class="text-secondary small mb-0">No investigation dossiers available for audit.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-minimal align-middle">
                    <thead>
                        <tr>
                            <th>Case</th>
                            <th>Lead Analyst</th>
                            <th>Files</th>
                            <th>Events</th>
                            <th>Findings</th>
                            <th class="text-end">Export</th>
                        </tr>
                    </thead>
                    <tbody class="font-mono small">
                        <?php foreach ($investigations as $inv): ?>
                            <tr>
                                <td class="fw-semibold"><?= \Tracelabs\Core\View::escape($inv['title']) ?></td>
                                <td class="text-secondary"><?= \Tracelabs\Core\View::escape($inv['lead_analyst']) ?></td>
                                <td><?= (int)$inv['file_count'] ?></td>
                                <td class="text-info"><?= number_format((int)$inv['event_count']) ?></td>
                                <td class="<?= (int)$inv['finding_count'] > 0 ? 'text-danger' : 'text-success' ?>"><?= (int)$inv['finding_count'] ?></td>
                                <td class="text-end d-flex justify-content-end gap-2">
                                    <a href="/investigations/<?= (int)$inv['id'] ?>/report/json" class="btn btn-xs btn-outline-secondary">JSON</a>
                                    <a href="/investigations/<?= (int)$inv['id'] ?>/report" class="btn btn-xs btn-primary">Court Report</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
