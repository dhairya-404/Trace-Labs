<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow"><i class="bi bi-lightning-charge-fill text-suspicious" aria-hidden="true"></i> Incident Responder &bull; Rapid Triage &amp; Containment Desk</span>
        <h1 class="tl-page-title">Active Threat &amp; Anomaly Queue</h1>
        <p class="tl-page-subtitle">Contain active intrusions by triaging CRITICAL and HIGH rule hits, brute-force bursts, and anti-forensic tampering alerts.</p>
    </div>
    <a href="/investigations" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-folder2-open" aria-hidden="true"></i> All Workspaces
    </a>
</div>

<div class="row g-3 mb-4 tl-stagger">
    <div class="col-6 col-md-4">
        <div class="metric-tile" style="border-left: 3px solid var(--signal-critical);">
            <div class="metric-label">Critical Alerts</div>
            <div class="metric-value text-danger" data-count="<?= (int)$critCount ?>"><?= (int)$critCount ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="metric-tile" style="border-left: 3px solid var(--signal-suspicious);">
            <div class="metric-label">High Severity</div>
            <div class="metric-value text-suspicious" data-count="<?= (int)$highCount ?>"><?= (int)$highCount ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="metric-tile">
            <div class="metric-label">Monitored Cases</div>
            <div class="metric-value" data-count="<?= count($investigations) ?>"><?= count($investigations) ?></div>
        </div>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold mb-0">Prioritized Incident Triage Feed</h2>
        <span class="tl-badge tl-badge-critical"><?= count($alerts) ?> Flagged</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($alerts)): ?>
            <div class="state-panel m-3">
                <p class="text-secondary small mb-0">No active anomaly flags across your workspaces.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-minimal align-middle">
                    <thead>
                        <tr>
                            <th>Severity</th>
                            <th>Rule / Indicator</th>
                            <th>Actor &amp; IP</th>
                            <th>Timestamp</th>
                            <th>Case</th>
                            <th class="text-end">Triage</th>
                        </tr>
                    </thead>
                    <tbody class="font-mono small">
                        <?php foreach ($alerts as $a):
                            $sev = strtoupper((string)$a['severity']);
                            $badge = $sev === 'CRITICAL' ? 'tl-badge-critical' : ($sev === 'HIGH' ? 'tl-badge-suspicious' : 'tl-badge-warning');
                        ?>
                            <tr>
                                <td><span class="tl-badge <?= $badge ?>"><?= \Tracelabs\Core\View::escape($sev) ?></span></td>
                                <td class="fw-semibold"><?= \Tracelabs\Core\View::escape($a['rule_name']) ?></td>
                                <td><?= \Tracelabs\Core\View::escape($a['account']) ?> <span class="text-muted">@ <?= \Tracelabs\Core\View::escape($a['ip_address']) ?></span></td>
                                <td class="text-info"><?= \Tracelabs\Core\View::escape($a['timestamp']) ?></td>
                                <td class="text-secondary"><?= \Tracelabs\Core\View::escape($a['investigation_title']) ?></td>
                                <td class="text-end">
                                    <a href="/investigations/<?= (int)$a['investigation_id'] ?>/detections" class="btn btn-xs btn-outline-danger">Inspect</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
