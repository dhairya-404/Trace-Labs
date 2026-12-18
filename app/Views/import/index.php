<?php if (!empty($welcome)): ?>
    <div class="tl-callout tl-callout-info justify-content-between align-items-center flex-wrap mb-4" role="status">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-shield-lock fs-4 text-info" aria-hidden="true"></i>
            <div>
                <div class="fw-semibold">Welcome to your isolated Detective's Desk</div>
                <div class="small text-secondary font-mono">
                    Your workspace is private to your account. Upload any sample CSV/JSON below or select a 1-click scenario.
                </div>
            </div>
        </div>
        <span class="tl-badge tl-badge-info">ISOLATED WORKSPACE</span>
    </div>
<?php endif; ?>

<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow">Step 01 &bull; Evidence Intake Boundary</span>
        <h1 class="tl-page-title">Upload &amp; Fingerprint Raw Activity Logs</h1>
        <p class="tl-page-subtitle">
            Ingest CSV or JSON logs. TraceLab computes a cryptographic SHA-256 fingerprint at intake, normalizes disparate timestamps, and extracts security entities.
        </p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-4 mb-4">
            <?php if (!empty($error)): ?>
                <div class="tl-callout tl-callout-danger mb-3" role="alert">
                    <i class="bi bi-exclamation-octagon-fill text-danger" aria-hidden="true"></i>
                    <span class="small"><?= \Tracelabs\Core\View::escape($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="/investigations/<?= (int)$investigation['id'] ?>/import" method="POST" enctype="multipart/form-data">
                <?= \Tracelabs\Core\Security::csrfField() ?>
                <div class="mb-3">
                    <label for="log_file" class="form-label-mono">Select Evidence File (.csv, .json, .jsonl, .log, .syslog, .xml)</label>
                    <input class="form-control" type="file" id="log_file" name="log_file" accept=".csv,.json,.jsonl,.ndjson,.log,.txt,.syslog,.xml">
                    <div class="form-text font-mono small mt-2">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>Supports Windows Event XML, Perimeter Firewall/VPN key-value, Linux SSH/Syslog, Cloud Audit (AWS CloudTrail/NDJSON), and Apache/Nginx Web Access logs.
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-cpu" aria-hidden="true"></i> Upload, Hash &amp; Ingest
                    </button>
                    <span class="text-secondary small font-mono">
                        <i class="bi bi-shield-check text-success me-1" aria-hidden="true"></i>SHA-256 Non-Repudiation
                    </span>
                </div>
            </form>
        </div>

        <!-- 4 Pre-Packaged Incident Scenarios -->
        <div class="card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="tl-badge">Incident Scenarios</span>
                    <h2 class="h6 fw-semibold mb-0">Pre-Bundled Forensic Datasets</h2>
                </div>
                <span class="text-muted small font-mono"><i class="bi bi-lightning-charge text-warning me-1" aria-hidden="true"></i>1-Click Ingestion</span>
            </div>
            <p class="text-secondary small mb-3">
                Select a simulated enterprise security scenario to demonstrate cryptographic intake, timeline synchronization, entity linking, and anomaly detection:
            </p>

            <div class="row g-3">
                <div class="col-md-6">
                    <form action="/investigations/<?= (int)$investigation['id'] ?>/import" method="POST" class="h-100">
                        <?= \Tracelabs\Core\Security::csrfField() ?>
                        <input type="hidden" name="sample_dataset" value="auth">
                        <button type="submit" class="tl-scenario-btn d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <strong class="small"><i class="bi bi-key-fill text-danger me-1" aria-hidden="true"></i>Scenario 1: Brute Force</strong>
                                <span class="tl-badge tl-badge-critical">CSV</span>
                            </div>
                            <div class="text-muted font-mono mb-2" style="font-size: 0.72rem;">17 records &bull; Remote Auth</div>
                            <div class="small text-secondary mt-auto">
                                Rapid failed logins + success from 198.51.100.44 + privilege escalation.
                            </div>
                        </button>
                    </form>
                </div>

                <div class="col-md-6">
                    <form action="/investigations/<?= (int)$investigation['id'] ?>/import" method="POST" class="h-100">
                        <?= \Tracelabs\Core\Security::csrfField() ?>
                        <input type="hidden" name="sample_dataset" value="firewall">
                        <button type="submit" class="tl-scenario-btn d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <strong class="small"><i class="bi bi-shield-shaded text-suspicious me-1" aria-hidden="true"></i>Scenario 2: Network Exfil</strong>
                                <span class="tl-badge tl-badge-suspicious">JSON</span>
                            </div>
                            <div class="text-muted font-mono mb-2" style="font-size: 0.72rem;">6 records &bull; Perimeter Flows</div>
                            <div class="small text-secondary mt-auto">
                                SSL VPN handshake + 4.8 GB outbound egress + shadow copy purge.
                            </div>
                        </button>
                    </form>
                </div>

                <div class="col-md-6">
                    <form action="/investigations/<?= (int)$investigation['id'] ?>/import" method="POST" class="h-100">
                        <?= \Tracelabs\Core\Security::csrfField() ?>
                        <input type="hidden" name="sample_dataset" value="insider">
                        <button type="submit" class="tl-scenario-btn d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <strong class="small"><i class="bi bi-person-x-fill text-info me-1" aria-hidden="true"></i>Scenario 3: Insider Threat</strong>
                                <span class="tl-badge tl-badge-info">CSV</span>
                            </div>
                            <div class="text-muted font-mono mb-2" style="font-size: 0.72rem;">8 records &bull; Midnight Access</div>
                            <div class="small text-secondary mt-auto">
                                Resigning engineer syncing token archives to unauthorized S3 bucket at 11:45 PM.
                            </div>
                        </button>
                    </form>
                </div>

                <div class="col-md-6">
                    <form action="/investigations/<?= (int)$investigation['id'] ?>/import" method="POST" class="h-100">
                        <?= \Tracelabs\Core\Security::csrfField() ?>
                        <input type="hidden" name="sample_dataset" value="baseline">
                        <button type="submit" class="tl-scenario-btn d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <strong class="small"><i class="bi bi-check2-circle text-success me-1" aria-hidden="true"></i>Scenario 4: Clean Baseline</strong>
                                <span class="tl-badge tl-badge-success">CSV</span>
                            </div>
                            <div class="text-muted font-mono mb-2" style="font-size: 0.72rem;">11 records &bull; 9-5 Working Day</div>
                            <div class="small text-secondary mt-auto">
                                Validates false-positive resilience with clean normal operational activity.
                            </div>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Evidence Fingerprint Manifest -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-fingerprint text-info" aria-hidden="true"></i>
                    <span>Evidence Manifest</span>
                </span>
                <span class="tl-badge tl-badge-info"><?= count($files) ?> Stored</span>
            </div>
            <div class="card-body p-3">
                <p class="text-secondary small mb-3">
                    Every ingested file is cryptographically stamped for provenance and judicial auditability.
                </p>

                <?php if (empty($files)): ?>
                    <div class="state-panel">
                        <i class="bi bi-file-earmark-lock fs-1 text-muted d-block mb-2" aria-hidden="true"></i>
                        <div class="font-mono small fw-semibold mb-1">Evidence Ledger Empty</div>
                        <p class="text-muted small mb-0">Select a demo scenario on the left or upload a raw log file to begin.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($files as $f): ?>
                            <div class="tl-surface-subtle p-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="font-mono small">
                                        <i class="bi bi-file-earmark-binary text-info me-1" aria-hidden="true"></i>
                                        <?= \Tracelabs\Core\View::escape($f['filename']) ?>
                                    </strong>
                                    <span class="tl-badge"><?= \Tracelabs\Core\View::escape($f['file_format']) ?></span>
                                </div>
                                <div class="text-secondary small mb-2 font-mono" style="font-size: 0.72rem;">
                                    <span><?= number_format((int)$f['file_size'] / 1024, 1) ?> KB</span> &bull;
                                    <span class="text-info"><?= number_format((int)$f['raw_event_count']) ?> records</span> &bull;
                                    <span class="text-muted"><?= \Tracelabs\Core\View::escape($f['uploaded_at']) ?></span>
                                </div>
                                <div class="form-label-mono mb-1" style="font-size: 0.65rem;">SHA-256 Provenance Fingerprint</div>
                                <div class="tl-hash-box" style="font-size: 0.72rem;">
                                    <?= \Tracelabs\Core\View::escape($f['sha256_hash']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
