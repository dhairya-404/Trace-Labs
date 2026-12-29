<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow">Step 04 &bull; Forensic Incident Triage</span>
        <h1 class="tl-page-title">Dual-Engine Anomaly Detection</h1>
        <p class="tl-page-subtitle">
            Review rule matches and scores against the source records.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/investigations/<?= (int)$investigation['id'] ?>/timeline?focus=alerts" class="btn btn-outline-danger btn-sm font-mono">
            <i class="bi bi-clock-history" aria-hidden="true"></i> View on Timeline (<?= count(array_unique(array_column($findings, 'event_id'))) ?>)
        </a>
        <?php if (!\Tracelabs\Services\RoleProfile::isReadOnly($_SESSION['user_role'] ?? null)): ?>
        <form action="/investigations/<?= (int)$investigation['id'] ?>/detections/rerun" method="POST">
            <?= \Tracelabs\Core\Security::csrfField() ?>
            <button type="submit" class="btn btn-outline-secondary btn-sm font-mono">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Re-Run Pipeline
            </button>
        </form>
        <?php endif; ?>
        <a href="/investigations/<?= (int)$investigation['id'] ?>/report" class="btn btn-primary btn-sm font-mono">
            <i class="bi bi-file-earmark-text" aria-hidden="true"></i> View Dossier
        </a>
    </div>
</div>

<!-- Detection Metrics Banner -->
<div class="row g-3 mb-4 tl-stagger">
    <div class="col-md-6">
        <div class="metric-tile h-100 d-flex justify-content-between align-items-center" style="border-left: 3px solid var(--signal-critical);">
            <div>
                <span class="tl-badge tl-badge-critical mb-2">Deterministic Heuristics</span>
                <h2 class="h6 fw-semibold mb-1">Rule matches</h2>
                <p class="text-secondary small mb-0">Rapid Brute-Force &bull; Off-Hours Logins &bull; Shadow Copy Purges</p>
            </div>
            <div class="fs-1 fw-bold text-danger font-mono ms-3" data-count="<?= (int)$ruleCount ?>"><?= $ruleCount ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="metric-tile h-100 d-flex justify-content-between align-items-center" style="border-left: 3px solid var(--signal-suspicious);">
            <div>
                <span class="tl-badge tl-badge-suspicious mb-2">Scoring method</span>
                <h2 class="h6 fw-semibold mb-1"><?= \Tracelabs\Core\View::escape($scoring['label']) ?></h2>
                <p class="text-secondary small mb-0"><?= (int)$scoring['event_count'] ?> events scored in the last run</p>
            </div>
            <div class="fs-1 fw-bold text-suspicious font-mono ms-3" data-count="<?= (int)$mlCount ?>"><?= $mlCount ?></div>
        </div>
    </div>
</div>

<!-- Methodological Principle Callout -->
<div class="tl-callout tl-callout-info mb-4">
    <i class="bi bi-info-circle-fill text-info fs-5 mt-1" aria-hidden="true"></i>
    <div class="small">
        <strong class="font-mono d-block mb-1">How to interpret these results</strong>
        <p class="text-secondary mb-0">
            <?php if (str_starts_with($scoring['engine'], 'HEURISTIC_')): ?>
                The model was unavailable. Fallback flags start at 0.70 using UTC hours, failure status and operation type.
            <?php elseif ($scoring['engine'] === 'CONTEXTUAL_IF_V2'): ?>
                The contextual model combines explicit forensic risk signals (authentication sequences and sensitive operations) with relative Isolation Forest novelty. It uses an unlabelled lower-risk reference subset, not verified normal training data. Strong context can flag known patterns independently of novelty. The score is not an attack probability.
            <?php elseif ($scoring['engine'] === 'ISOLATION_FOREST'): ?>
                The model identifies unusual combinations of event timing, operation, failure status and account or source frequency within this investigation.
            <?php else: ?>
                Rerun analysis to establish the scoring method for the current records.
            <?php endif; ?>
            Review these leads with the original evidence. A score cannot establish an attack or legal admissibility.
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
                <p class="small text-secondary mb-3">No review indicators crossed the configured thresholds, or no log files have been ingested yet. Absence of flags does not establish normal or safe behavior.</p>
                <a href="/investigations/<?= (int)$investigation['id'] ?>/import" class="btn btn-sm btn-primary"><?= \Tracelabs\Services\RoleProfile::isReadOnly($_SESSION['user_role']??null)?'View evidence manifest':'Go to Ingestion Desk' ?></a>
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
                                    <span class="tl-badge tl-badge-suspicious">Score: <?= number_format((float)$f['ml_anomaly_score'], 2) ?></span>
                                <?php endif; ?>
                                <span class="tl-badge <?= $sevBadge ?>"><?= \Tracelabs\Core\View::escape($sev) ?></span>
                            </div>
                        </div>

                        <div class="tl-diagnostic-box <?= $isCritical ? 'is-critical' : '' ?> mb-3">
                            <div class="form-label-mono mb-1" style="font-size: 0.66rem;">Plain-English Forensic Diagnostic</div>
                            <div class="small"><?= \Tracelabs\Core\View::escape($f['plain_english_reason']) ?></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small text-secondary font-mono tl-provenance-text">
                            <div>
                                <i class="bi bi-file-earmark-text text-info me-1" aria-hidden="true"></i>
                                <strong class="text-light"><?= \Tracelabs\Core\View::escape($f['filename']) ?></strong>
                                (<?= in_array($f['file_format'], ['JSON', 'XML'], true) ? 'Record' : 'Line' ?> #<?= (int)$f['raw_line_number'] ?>) &bull;
                                SHA-256: <code class="text-info"><?= \Tracelabs\Core\View::escape($f['sha256_hash']) ?></code>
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

<section class="card p-4">
    <h2 class="h6 fw-semibold">Model evaluation</h2>
    <p class="small text-secondary mb-0">Not validated. Precision, recall, F1 and ROC-AUC require a labeled evaluation dataset. No independently validated real-world results are available.</p>
</section>
