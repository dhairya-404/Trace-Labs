<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow"><i class="bi bi-diagram-3-fill text-info" aria-hidden="true"></i> Threat Intel Analyst &bull; Entity Graph Lab</span>
        <h1 class="tl-page-title">Entity Pivot &amp; Infrastructure Map</h1>
        <p class="tl-page-subtitle">Pivot across attacker IPs, compromised accounts, and endpoints extracted from normalized activity logs.</p>
    </div>
    <a href="/investigations" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-folder2-open" aria-hidden="true"></i> All Workspaces
    </a>
</div>

<div class="row g-3 mb-4 tl-stagger">
    <div class="col-4">
        <div class="metric-tile">
            <div class="metric-label">Network IPs</div>
            <div class="metric-value text-suspicious" data-count="<?= (int)$ipCount ?>"><?= (int)$ipCount ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="metric-tile">
            <div class="metric-label">Accounts</div>
            <div class="metric-value text-info" data-count="<?= (int)$accCount ?>"><?= (int)$accCount ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="metric-tile">
            <div class="metric-label">Endpoints</div>
            <div class="metric-value text-success" data-count="<?= (int)$devCount ?>"><?= (int)$devCount ?></div>
        </div>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold mb-0">High-Frequency Correlated Entities</h2>
        <span class="tl-badge tl-badge-info"><?= count($entities) ?> Entities</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($entities)): ?>
            <div class="state-panel m-3">
                <p class="text-secondary small mb-0">No entities mapped yet. Ingest a log file to build topology.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-minimal align-middle">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Identifier</th>
                            <th>Events</th>
                            <th>First Seen</th>
                            <th>Last Seen</th>
                            <th class="text-end">Pivot</th>
                        </tr>
                    </thead>
                    <tbody class="font-mono small">
                        <?php foreach ($entities as $en): ?>
                            <tr>
                                <td><span class="tl-badge"><?= strtoupper(\Tracelabs\Core\View::escape($en['type'])) ?></span></td>
                                <td class="fw-semibold"><?= \Tracelabs\Core\View::escape($en['value']) ?></td>
                                <td class="text-info"><?= number_format((int)$en['event_count']) ?></td>
                                <td class="text-muted"><?= \Tracelabs\Core\View::escape($en['first_seen']) ?></td>
                                <td class="text-muted"><?= \Tracelabs\Core\View::escape($en['last_seen']) ?></td>
                                <td class="text-end">
                                    <a href="/investigations/<?= (int)$en['investigation_id'] ?>/graph" class="btn btn-xs btn-primary">Graph</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
