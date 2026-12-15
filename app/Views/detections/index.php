<!-- Page Header -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
        <span class="section-label" style="margin-bottom: 4px;">Step 04</span>
        <h1 style="font-size: var(--text-xl); margin-bottom: 4px;">Dual-Engine Anomaly Detection</h1>
        <p style="color: var(--ink-secondary); font-size: var(--text-sm); margin: 0;">
            Deterministic rules paired with an unsupervised Isolation Forest triage model.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/investigations/<?= $investigation['id'] ?>/timeline?focus=alerts" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-clock-history me-1"></i> View on Timeline (<?= $ruleCount + $mlCount ?>)
        </a>
        <form action="/investigations/<?= $investigation['id'] ?>/detections/rerun" method="POST">
            <button type="submit" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-repeat me-1"></i> Re-run Pipeline
            </button>
        </form>
        <a href="/investigations/<?= $investigation['id'] ?>/report" class="btn btn-primary btn-sm">
            Final Report <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
</div>

<!-- Detection Metrics -->
<div class="row g-3" style="margin-bottom: var(--sp-4);">
    <div class="col-md-6">
        <div class="card p-3" style="border-left: 3px solid var(--signal-critical) !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--signal-critical); margin-bottom: 4px;">Deterministic Heuristics</span>
                    <span style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: var(--ink-primary);">Rule-based attack flags</span>
                    <p style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin: 4px 0 0;">Brute-force · Off-hours logins · Shadow copy purges</p>
                </div>
                <div style="font-family: var(--font-mono); font-size: 2rem; font-weight: 600; color: var(--signal-critical); margin-left: var(--sp-3);"><?= $ruleCount ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3" style="border-left: 3px solid var(--signal-info) !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--signal-info); margin-bottom: 4px;">Unsupervised ML</span>
                    <span style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: var(--ink-primary);">Isolation Forest outliers</span>
                    <p style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin: 4px 0 0;">Statistical deviation in feature space</p>
                </div>
                <div style="font-family: var(--font-mono); font-size: 2rem; font-weight: 600; color: var(--signal-info); margin-left: var(--sp-3);"><?= $mlCount ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Methodological Disclaimer -->
<div class="card p-3" style="margin-bottom: var(--sp-4); background: var(--bg-ruled) !important;">
    <div class="d-flex align-items-start gap-3">
        <i class="bi bi-info-circle" style="font-size: 1.1rem; color: var(--ink-secondary); margin-top: 2px;"></i>
        <div>
            <strong style="display: block; font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-primary); margin-bottom: 4px;">ML as screening lead, not judicial proof</strong>
            <p style="font-family: var(--font-serif); font-size: var(--text-sm); color: var(--ink-secondary); line-height: 1.5; margin: 0;">
                The Isolation Forest algorithm scores mathematical rarity across feature dimensions (off-hours timing, failure bursts, egress magnitude).
                ML anomaly scores are investigatory leads &mdash; deterministically verified rules and cryptographic logs form the admissible evidence.
            </p>
        </div>
    </div>
</div>

<!-- Findings List -->
<div class="card" style="margin-bottom: var(--sp-4); overflow: hidden;">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Flagged Findings &amp; Provenance</span>
        <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);"><?= count($findings) ?> active leads</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($findings)): ?>
            <div class="text-center" style="padding: var(--sp-12);">
                <i class="bi bi-check2-circle" style="font-size: 1.75rem; color: var(--signal-low); display: block; margin-bottom: var(--sp-3);"></i>
                <h2 style="font-size: var(--text-base); margin-bottom: var(--sp-2);">No anomalies detected</h2>
                <p style="color: var(--ink-secondary); font-size: var(--text-sm); margin-bottom: var(--sp-3);">The dataset matches baseline behavior, or no log files have been ingested yet.</p>
                <a href="/investigations/<?= $investigation['id'] ?>/import" class="btn btn-sm btn-primary">Go to ingestion</a>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column">
                <?php foreach ($findings as $idx => $f): ?>
                    <div class="p-4 <?= $idx > 0 ? 'border-top' : '' ?>"
                         style="border-color: var(--rule-hairline); background: <?= $f['severity'] === 'CRITICAL' ? 'var(--bg-critical)' : 'var(--bg-sheet)' ?>;">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; padding: 2px 8px; border-radius: 2px; <?= $f['detection_source'] === 'RULE_BASED' ? 'background: var(--bg-critical); color: var(--signal-critical); border: 1px solid var(--tint-critical-border);' : 'background: var(--signal-info-bg); color: var(--signal-info); border: 1px solid var(--tint-info-border);' ?>">
                                    <?= $f['detection_source'] ?>
                                </span>
                                <strong style="font-size: var(--text-sm); color: var(--ink-primary); font-family: var(--font-mono);"><?= \Tracelabs\Core\View::escape($f['rule_name']) ?></strong>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($f['ml_anomaly_score'] > 0): ?>
                                    <span class="badge" style="background: var(--bg-medium); color: var(--signal-medium); border: 1px solid var(--tint-medium-border);">
                                        IF Score: <?= number_format($f['ml_anomaly_score'], 2) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($f['severity'] === 'CRITICAL'): ?>
                                    <span class="badge badge-cyber-danger">Critical</span>
                                <?php else: ?>
                                    <span class="badge badge-cyber-warning"><?= $f['severity'] ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Plain-English Reason -->
                        <div style="padding: var(--sp-3); background: var(--bg-sheet); border: 1px solid var(--rule-hairline); border-left: 3px solid <?= $f['severity'] === 'CRITICAL' ? 'var(--signal-critical)' : 'var(--signal-medium)' ?>; border-radius: 2px; margin-bottom: var(--sp-3);">
                            <span style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-muted); margin-bottom: 4px;">Diagnostic</span>
                            <div style="font-family: var(--font-serif); font-size: var(--text-sm); color: var(--ink-primary); line-height: 1.5;"><?= \Tracelabs\Core\View::escape($f['plain_english_reason']) ?></div>
                        </div>

                        <!-- Provenance -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
                            <div>
                                <i class="bi bi-file-earmark me-1"></i><?= \Tracelabs\Core\View::escape($f['filename']) ?>
                                (line #<?= $f['raw_line_number'] ?>) &bull;
                                SHA-256: <code style="font-size: var(--text-xs); color: var(--signal-info);"><?= substr($f['sha256_hash'], 0, 16) ?>...</code>
                            </div>
                            <div>
                                Actor: <strong style="color: var(--ink-primary);"><?= \Tracelabs\Core\View::escape($f['account']) ?></strong> &bull;
                                IP: <?= $f['ip_address'] ?> &bull;
                                <?= $f['timestamp'] ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ML Model Evaluation -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>ML Model Evaluation</span>
        <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">scikit-learn 1.4</span>
    </div>
    <div class="card-body p-4">
        <p style="color: var(--ink-secondary); font-size: var(--text-sm); margin-bottom: var(--sp-3);">
            Empirical evaluation metrics for the Isolation Forest model, validated against a labeled synthetic log dataset:
        </p>

        <div class="row g-3">
            <?php
            $metrics = [
                ['label' => 'Precision', 'value' => $evalReport['academic_validation_metrics']['precision'] * 100 . '%', 'color' => 'var(--signal-low)'],
                ['label' => 'Recall',    'value' => $evalReport['academic_validation_metrics']['recall'] * 100 . '%',    'color' => 'var(--signal-info)'],
                ['label' => 'F1-Score',  'value' => $evalReport['academic_validation_metrics']['f1_score'] * 100 . '%',  'color' => 'var(--signal-info)'],
                ['label' => 'ROC-AUC',   'value' => $evalReport['academic_validation_metrics']['roc_auc'],               'color' => 'var(--signal-medium)'],
            ];
            foreach ($metrics as $m):
            ?>
            <div class="col-md-3 col-6">
                <div class="stat-box">
                    <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;"><?= $m['label'] ?></div>
                    <div style="font-family: var(--font-mono); font-size: var(--text-xl); font-weight: 600; color: <?= $m['color'] ?>;"><?= $m['value'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>