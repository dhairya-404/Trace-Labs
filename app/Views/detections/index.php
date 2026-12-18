<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow">Step 04 &bull; Forensic Incident Triage</span>
        <h1 class="tl-page-title">Dual-Engine Anomaly Detection</h1>
        <p class="tl-page-subtitle">
            Deterministic explainable detection rules paired with an unsupervised <strong>Isolation Forest</strong> machine learning triage model.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/investigations/<?= (int)$investigation['id'] ?>/timeline?focus=alerts" class="btn btn-outline-danger btn-sm font-mono">
            <i class="bi bi-clock-history" aria-hidden="true"></i> View on Timeline (<?= $ruleCount + $mlCount ?>)
        </a>
        <form action="/investigations/<?= (int)$investigation['id'] ?>/detections/rerun" method="POST">
            <?= \Tracelabs\Core\Security::csrfField() ?>
            <button type="submit" class="btn btn-outline-secondary btn-sm font-mono">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Re-Run Pipeline
            </button>
        </form>
        <a href="/investigations/<?= (int)$investigation['id'] ?>/report" class="btn btn-primary btn-sm font-mono">
            <i class="bi bi-file-earmark-text" aria-hidden="true"></i> Final Report
        </a>
    </div>
</div>

<!-- Detection Metrics Banner -->
<div class="row g-3 mb-4 tl-stagger">
    <div class="col-md-6">
        <div class="metric-tile h-100 d-flex justify-content-between align-items-center" style="border-left: 3px solid var(--signal-critical);">
            <div>
                <span class="tl-badge tl-badge-critical mb-2">Deterministic Heuristics</span>
                <h2 class="h6 fw-semibold mb-1">Rule-Based Attack Flags</h2>
                <p class="text-secondary small mb-0">Rapid Brute-Force &bull; Off-Hours Logins &bull; Shadow Copy Purges</p>
            </div>
            <div class="fs-1 fw-bold text-danger font-mono ms-3" data-count="<?= (int)$ruleCount ?>"><?= $ruleCount ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="metric-tile h-100 d-flex justify-content-between align-items-center" style="border-left: 3px solid var(--signal-suspicious);">
            <div>
                <span class="tl-badge tl-badge-suspicious mb-2">Unsupervised ML</span>
                <h2 class="h6 fw-semibold mb-1">Isolation Forest Outliers</h2>
                <p class="text-secondary small mb-0">Multi-dimensional statistical deviation in feature space</p>
            </div>
            <div class="fs-1 fw-bold text-suspicious font-mono ms-3" data-count="<?= (int)$mlCount ?>"><?= $mlCount ?></div>
        </div>
    </div>
</div>

<!-- Methodological Principle Callout -->
<div class="tl-callout tl-callout-info mb-4">
    <i class="bi bi-info-circle-fill text-info fs-5 mt-1" aria-hidden="true"></i>
    <div class="small">
        <strong class="font-mono d-block mb-1">Methodological Principle: AI as Screening Lead, Not Judicial Proof</strong>
        <p class="text-secondary mb-0">
            The scikit-learn Isolation Forest algorithm operates as an unsupervised triage consultant, scoring mathematical rarity across high-dimensional feature spaces (off-hours timing, failure bursts, egress magnitude).
            <strong class="text-light">In digital forensic jurisprudence, ML anomaly scores are strictly investigatory leads &mdash; deterministically verified rules and cryptographic logs form the admissible evidence.</strong>
        </p>
    </div>
</div>

<!-- Findings List -->
<div class="card mb-4 overflow-hidden">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="tl-badge tl-badge-critical">Incident Triage</span>
            <h2 class="h6 fw-semibold mb-0">Flagged Findings &amp; Provenance Trace</h2>
        </div>
        <span class="tl-badge"><?= count($findings) ?> Active Leads</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($findings)): ?>
            <div class="state-panel m-3">
                <i class="bi bi-check2-circle fs-1 text-success d-block mb-2" aria-hidden="true"></i>
                <h3 class="h6 fw-semibold mb-1">No Anomalies Detected</h3>
                <p class="small text-secondary mb-3">The ingested dataset matches baseline normal behavior, or no log files have been ingested yet.</p>
                <a href="/investigations/<?= (int)$investigation['id'] ?>/import" class="btn btn-sm btn-primary">Go to Ingestion Desk</a>
            </div>
        <?php else: ?>
            <div>
                <?php foreach ($findings as $f): ?>
                    <?php
                    $sev = strtoupper((string)($f['severity'] ?? 'MEDIUM'));
                    $isCritical = ($sev === 'CRITICAL');
                    $sevBadge = match ($sev) {
                        'CRITICAL' => 'tl-badge-critical',
                        'HIGH'     => 'tl-badge-suspicious',
                        'MEDIUM'   => 'tl-badge-warning',
                        default    => 'tl-badge-info',
                    };
                    ?>
                    <div class="tl-finding-item <?= $isCritical ? 'is-critical' : '' ?>">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="tl-badge <?= $f['detection_source'] === 'RULE_BASED' ? 'tl-badge-critical' : 'tl-badge-suspicious' ?>">
                                    <?= \Tracelabs\Core\View::escape($f['detection_source']) ?>
                                </span>
                                <strong class="font-mono small"><?= \Tracelabs\Core\View::escape($f['rule_name']) ?></strong>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <?php if ($f['ml_anomaly_score'] > 0): ?>
                                    <span class="tl-badge tl-badge-suspicious">IF Score: <?= number_format((float)$f['ml_anomaly_score'], 2) ?></span>
                                <?php endif; ?>
                                <span class="tl-badge <?= $sevBadge ?>"><?= \Tracelabs\Core\View::escape($sev) ?></span>
                            </div>
                        </div>

                        <div class="tl-diagnostic-box <?= $isCritical ? 'is-critical' : '' ?> mb-3">
                            <div class="form-label-mono mb-1" style="font-size: 0.66rem;">Plain-English Forensic Diagnostic</div>
                            <div class="small"><?= \Tracelabs\Core\View::escape($f['plain_english_reason']) ?></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small text-secondary font-mono">
                            <div>
                                <i class="bi bi-file-earmark-text text-info me-1" aria-hidden="true"></i>
                                <strong class="text-light"><?= \Tracelabs\Core\View::escape($f['filename']) ?></strong>
                                (Line #<?= (int)$f['raw_line_number'] ?>) &bull;
                                SHA-256: <code class="text-info"><?= \Tracelabs\Core\View::escape(substr($f['sha256_hash'], 0, 16)) ?>...</code>
                            </div>
                            <div>
                                Actor: <strong class="text-light"><?= \Tracelabs\Core\View::escape($f['account']) ?></strong> &bull;
                                <span class="text-warning">IP: <?= \Tracelabs\Core\View::escape($f['ip_address']) ?></span> &bull;
                                <span class="text-muted"><?= \Tracelabs\Core\View::escape($f['timestamp']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Machine Learning Model Evaluation Report -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="tl-badge tl-badge-info">Benchmarks</span>
            <h2 class="h6 fw-semibold mb-0">Machine Learning Model Evaluation Report</h2>
        </div>
        <span class="tl-badge">scikit-learn 1.4</span>
    </div>
    <div class="card-body p-4">
        <p class="text-secondary small mb-3">
            Empirical evaluation metrics for the scikit-learn Isolation Forest model, validated against a ground-truth labeled synthetic log dataset:
        </p>

        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="metric-tile text-center">
                    <div class="metric-label">Precision</div>
                    <div class="metric-value text-success"><?= $evalReport['academic_validation_metrics']['precision'] * 100 ?>%</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-tile text-center">
                    <div class="metric-label">Recall</div>
                    <div class="metric-value text-info"><?= $evalReport['academic_validation_metrics']['recall'] * 100 ?>%</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-tile text-center">
                    <div class="metric-label">F1-Score</div>
                    <div class="metric-value text-info"><?= $evalReport['academic_validation_metrics']['f1_score'] * 100 ?>%</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-tile text-center">
                    <div class="metric-label">ROC-AUC</div>
                    <div class="metric-value text-warning"><?= $evalReport['academic_validation_metrics']['roc_auc'] ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
