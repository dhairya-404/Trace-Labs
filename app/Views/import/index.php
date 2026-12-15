<?php if (!empty($welcome)): ?>
    <div class="alert alert-success d-flex align-items-center justify-content-between flex-wrap gap-2" style="margin-bottom: var(--sp-6);">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-shield-check" style="font-size: 1.25rem;"></i>
            <div>
                <strong style="display: block; font-size: var(--text-sm);">Workspace ready</strong>
                <span style="font-size: var(--text-xs); color: var(--ink-secondary);">
                    Your workspace is private to your account. Upload a CSV below or select a sample scenario to begin.
                </span>
            </div>
        </div>
        <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--signal-low); border: 1px solid var(--tint-low-border); background: var(--bg-low); padding: 2px 8px; border-radius: 2px;">ISOLATED WORKSPACE</span>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left Column: Upload Form & Sample Scenarios -->
    <div class="col-lg-7">
        <div class="card p-4" style="margin-bottom: var(--sp-4);">
            <span class="section-label" style="margin-bottom: var(--sp-1);">Step 01 — Evidence Intake</span>
            <h2 style="font-size: var(--text-lg); margin-bottom: var(--sp-2);">Ingest log file</h2>
            <p style="color: var(--ink-secondary); font-size: var(--text-sm); margin-bottom: var(--sp-4);">
                Ingest raw CSV or JSON files (authentication logs, firewall flows, cloud audit trails). TraceLab computes a SHA-256 fingerprint at intake, normalizes timestamp formats, and extracts security entities.
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-octagon me-2"></i><?= \Tracelabs\Core\View::escape($error) ?>
                </div>
            <?php endif; ?>

            <form action="/investigations/<?= $investigation['id'] ?>/import" method="POST" enctype="multipart/form-data">
                <div style="margin-bottom: var(--sp-4);">
                    <label for="log_file" class="form-label">Source file (.csv or .json)</label>
                    <input class="form-control" type="file" id="log_file" name="log_file" accept=".csv,.json">
                    <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin-top: var(--sp-2);">
                        Supports CSV and JSON feeds with timestamp, account, IP, action, and status fields.
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 flex-wrap gap-2" style="border-top: 1px solid var(--rule-hairline);">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i> Upload, hash &amp; ingest
                    </button>
                    <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
                        <i class="bi bi-shield-check me-1" style="color: var(--signal-low);"></i>SHA-256 non-repudiation
                    </span>
                </div>
            </form>
        </div>

        <!-- Sample Scenarios -->
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2" style="margin-bottom: var(--sp-1);">
                <span class="section-label" style="margin-bottom: 0;">Incident Scenarios</span>
                <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">1-click ingestion</span>
            </div>
            <p style="color: var(--ink-secondary); font-size: var(--text-sm); margin-bottom: var(--sp-3);">
                Select a simulated scenario to demonstrate intake, timeline synchronization, entity linking, and dual anomaly detection.
            </p>

            <div class="row g-3">
                <?php
                $scenarios = [
                    ['dataset' => 'auth',     'icon' => 'bi-key',        'title' => 'Scenario 1: Brute Force',   'format' => 'CSV',  'meta' => '17 records · Remote Authentication',      'desc' => '5 rapid failed logins + success from 198.51.100.44 + privilege escalation', 'sig' => 'critical'],
                    ['dataset' => 'firewall', 'icon' => 'bi-hdd-network','title' => 'Scenario 2: Network Exfil', 'format' => 'JSON', 'meta' => '6 records · Network Perimeter Flows',      'desc' => 'SSL VPN handshake + 4.8 GB outbound egress + shadow copy purge',           'sig' => 'high'],
                    ['dataset' => 'insider',  'icon' => 'bi-person-x',   'title' => 'Scenario 3: Insider Threat','format' => 'CSV',  'meta' => '8 records · Midnight Data Access',        'desc' => 'Resigning engineer syncing token archives to unauthorized S3 at 23:45',     'sig' => 'info'],
                    ['dataset' => 'baseline', 'icon' => 'bi-check2',     'title' => 'Scenario 4: Clean Baseline','format' => 'CSV',  'meta' => '11 records · Standard Working Day',       'desc' => 'Validates false-positive resilience · Clean operational activity, 0 flags',   'sig' => 'low'],
                ];
                foreach ($scenarios as $sc):
                    $sigColor = 'var(--signal-' . ($sc['sig'] === 'info' ? 'info' : $sc['sig']) . ')';
                ?>
                <div class="col-md-6">
                    <form action="/investigations/<?= $investigation['id'] ?>/import" method="POST" style="height: 100%;">
                        <input type="hidden" name="sample_dataset" value="<?= $sc['dataset'] ?>">
                        <button type="submit" class="card w-100 text-start p-3 h-100" style="cursor: pointer; background: var(--bg-sheet);">
                            <div class="d-flex justify-content-between align-items-start" style="margin-bottom: var(--sp-1);">
                                <strong style="font-size: var(--text-sm); color: var(--ink-primary);">
                                    <i class="bi <?= $sc['icon'] ?> me-1" style="color: <?= $sigColor ?>;"></i><?= $sc['title'] ?>
                                </strong>
                                <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); border: 1px solid var(--rule-hairline); padding: 1px 6px; border-radius: 2px;"><?= $sc['format'] ?></span>
                            </div>
                            <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin-bottom: var(--sp-2);"><?= $sc['meta'] ?></div>
                            <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-secondary); line-height: 1.4;"><?= $sc['desc'] ?></div>
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Evidence Manifest -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Chain of Custody</span>
                <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);"><?= count($files) ?> stored</span>
            </div>
            <div class="card-body p-3">
                <p style="color: var(--ink-secondary); font-size: var(--text-sm); margin-bottom: var(--sp-3);">
                    Every ingested file is cryptographically stamped for provenance and auditability.
                </p>

                <?php if (empty($files)): ?>
                    <div class="text-center" style="padding: var(--sp-8) var(--sp-4); border: 1px dashed var(--rule-strong); border-radius: 2px; color: var(--ink-muted);">
                        <i class="bi bi-file-earmark" style="font-size: 1.75rem; display: block; margin-bottom: var(--sp-2);"></i>
                        <span style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); display: block; margin-bottom: 4px;">No events ingested</span>
                        <span style="font-size: var(--text-xs);">Select a scenario or upload a file to begin.</span>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($files as $f): ?>
                            <div style="background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px; padding: var(--sp-3);">
                                <div class="d-flex justify-content-between align-items-center" style="margin-bottom: 4px;">
                                    <strong style="font-size: var(--text-sm); color: var(--ink-primary); font-family: var(--font-mono);">
                                        <?= \Tracelabs\Core\View::escape($f['filename']) ?>
                                    </strong>
                                    <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); border: 1px solid var(--rule-hairline); padding: 1px 6px; border-radius: 2px;"><?= $f['file_format'] ?></span>
                                </div>
                                <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin-bottom: var(--sp-2);">
                                    <?= number_format($f['file_size'] / 1024, 1) ?> KB &bull;
                                    <span style="color: var(--signal-info);"><?= number_format($f['raw_event_count']) ?> records</span> &bull;
                                    <?= $f['uploaded_at'] ?>
                                </div>
                                <div style="font-family: var(--font-mono); font-size: 10px; color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">SHA-256 Fingerprint</div>
                                <div style="font-family: var(--font-mono); font-size: var(--text-xs); word-break: break-all; background: var(--bg-sheet); border: 1px solid var(--rule-hairline); padding: 6px 8px; border-radius: 2px; color: var(--ink-secondary);">
                                    <?= $f['sha256_hash'] ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>