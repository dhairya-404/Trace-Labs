<?php if (\Tracelabs\Services\RoleProfile::isReadOnly($_SESSION['user_role'] ?? null)): ?>
<div class="tl-page-header"><div><span class="tl-eyebrow">Read-only evidence review</span><h1 class="tl-page-title">Evidence manifest</h1><p class="tl-page-subtitle">Stored fingerprints for this accessible case. Evidence ingestion is not permitted for this role.</p></div></div>
<div class="role-panel">
<?php foreach ($files as $f): ?><article class="role-ledger"><strong><?= \Tracelabs\Core\View::escape($f['filename']) ?></strong><p class="small text-secondary"><?= (int)$f['raw_event_count'] ?> records · <?= \Tracelabs\Core\View::escape($f['uploaded_at']) ?></p><code class="d-block text-break"><?= \Tracelabs\Core\View::escape($f['sha256_hash']) ?></code></article><?php endforeach; ?>
<?php if (!$files): ?><p class="text-secondary">No evidence artifacts in this case.</p><?php endif; ?>
</div>
<?php return; endif; ?>
<?php if (!empty($welcome)): ?>
    <div class="tl-callout tl-callout-info justify-content-between align-items-center flex-wrap mb-4" role="status">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-shield-lock fs-4 text-info" aria-hidden="true"></i>
            <div>
                <div class="fw-semibold">Welcome to your isolated Detective's Desk</div>
                <div class="small text-secondary font-mono">
                    Your workspace is private unless you explicitly assign access. Drop or select one or more log files below to begin.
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
            Drop or select one or multiple log files. TraceLab automatically hashes, normalizes, and extracts security entities.
        </p>
    </div>
</div>

<style>
.tl-dropzone {
    border: 1.5px dashed var(--border-color-strong);
    border-radius: var(--radius-md);
    background: var(--bg-surface-subtle);
    padding: 2.25rem 1.5rem;
    text-align: center;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}
.tl-dropzone:hover,
.tl-dropzone:focus-within,
.tl-dropzone.is-dragover {
    border-color: var(--accent-primary);
    background: var(--signal-info-bg);
}
.tl-dropzone.is-uploading {
    pointer-events: none;
    opacity: 0.75;
}
</style>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-4">
            <?php if (!empty($error)): ?>
                <div class="tl-callout tl-callout-danger mb-3" role="alert">
                    <i class="bi bi-exclamation-octagon-fill text-danger" aria-hidden="true"></i>
                    <span class="small"><?= \Tracelabs\Core\View::escape($error) ?></span>
                </div>
            <?php endif; ?>

            <?php $limits = \Tracelabs\Controllers\ImportController::limits(); ?>
            <div class="alert alert-danger small" id="fileFeedback" role="alert" hidden></div>
            <form id="autoIngestForm" action="/investigations/<?= (int)$investigation['id'] ?>/import" method="POST" enctype="multipart/form-data">
                <?= \Tracelabs\Core\Security::csrfField() ?>

                <label for="log_file" id="dropzoneLabel" class="tl-dropzone w-100 d-block">
                    <input
                        class="visually-hidden"
                        type="file"
                        id="log_file"
                        name="log_files[]"
                        multiple
                    >
                    <div id="dropzoneIdle">
                        <i class="bi bi-cloud-arrow-up fs-1 text-info d-block mb-2" aria-hidden="true"></i>
                        <div class="fw-semibold mb-1">Drop log files here or click to browse</div>
                        <div class="font-mono small text-secondary mb-2">
                            Select one or multiple files &mdash; ingestion starts automatically
                        </div>
                        <div class="font-mono text-muted" style="font-size: 0.72rem;">
                            .csv &bull; .tsv &bull; .w3c &bull; .json &bull; .jsonl &bull; .ndjson &bull; .log &bull; .syslog &bull; .xml &bull; .txt <br>Up to <?= round($limits['file'] / 1048576, 2) ?> MiB per file, <?= round($limits['batch'] / 1048576, 2) ?> MiB per batch and <?= $limits['count'] ?> files.
                        <br>Up to 10,000 events per file. Duplicate files are skipped.
                        <br>Use UTF-8 or UTF-16 with a byte order mark. Include the year and time. Times without a zone use UTC.
                        <br>For binary Windows EVTX, archives or packet captures, export supported text records first. The fingerprint covers the uploaded export.
                        </div>
                    </div>
                    <div id="dropzoneBusy" hidden>
                        <div class="spinner-border spinner-border-sm text-info mb-2" role="status" aria-hidden="true"></div>
                        <div class="fw-semibold small mb-1" id="dropzoneBusyText">Hashing &amp; ingesting files...</div>
                        <div class="font-mono text-muted" style="font-size: 0.72rem;">Computing SHA-256 fingerprints and normalizing records</div>
                    </div>
                </label>

                <div class="d-flex justify-content-between align-items-center pt-3 mt-3 border-top flex-wrap gap-2">
                    <span class="font-mono small text-secondary">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>Windows XML, Firewall/VPN KV, Linux Syslog, Cloud Audit, Web Access
                    </span>
                    <span class="text-secondary small font-mono">
                        <i class="bi bi-shield-check text-success me-1" aria-hidden="true"></i>SHA-256 at intake
                    </span>
                </div>
            </form>
        </div>

        <!-- Automated Intake Pipeline Summary -->
        <div class="row g-2 mb-3">
            <div class="col-6 col-md-3">
                <div class="tl-surface-subtle p-3 h-100">
                    <div class="font-mono text-info small mb-1"><i class="bi bi-fingerprint me-1" aria-hidden="true"></i>01</div>
                    <div class="fw-semibold small">SHA-256 Hash</div>
                    <div class="text-muted font-mono" style="font-size: 0.7rem;">File fingerprint</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="tl-surface-subtle p-3 h-100">
                    <div class="font-mono text-info small mb-1"><i class="bi bi-diagram-2 me-1" aria-hidden="true"></i>02</div>
                    <div class="fw-semibold small">Normalize</div>
                    <div class="text-muted font-mono" style="font-size: 0.7rem;">UTC ISO schema</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="tl-surface-subtle p-3 h-100">
                    <div class="font-mono text-info small mb-1"><i class="bi bi-table me-1" aria-hidden="true"></i>03</div>
                    <div class="fw-semibold small">Link Entities</div>
                    <div class="text-muted font-mono" style="font-size: 0.7rem;">Accounts &amp; IPs</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="tl-surface-subtle p-3 h-100">
                    <div class="font-mono text-info small mb-1"><i class="bi bi-shield-exclamation me-1" aria-hidden="true"></i>04</div>
                    <div class="fw-semibold small">Triage Scan</div>
                    <div class="text-muted font-mono" style="font-size: 0.7rem;">Rules + scoring</div>
                </div>
            </div>
        </div>

        <!-- Supported Formats Reference -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-filetype-json text-info" aria-hidden="true"></i>
                    <span>Supported Log Formats &amp; Auto-Extracted Fields</span>
                </span>
                <span class="tl-badge">Auto-Detect</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 font-mono" style="font-size: 0.75rem;">
                    <thead>
                        <tr>
                            <th>Format</th>
                            <th>Extensions</th>
                            <th>Mapped Fields</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">Structured CSV / TSV</td>
                            <td class="text-secondary">.csv, .tsv</td>
                            <td class="text-secondary">timestamp, account, ip_address, device_id, action, status</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">JSON / Cloud Audit</td>
                            <td class="text-secondary">.json, .jsonl, .ndjson</td>
                            <td class="text-secondary">eventTime, userIdentity, sourceIPAddress, eventName</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Linux SSH / Syslog</td>
                            <td class="text-secondary">.log, .syslog, .txt, secure, messages, auth.log.1</td>
                            <td class="text-secondary">timestamp, host, user, src_ip, action, outcome</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Windows Event XML</td>
                            <td class="text-secondary">.xml</td>
                            <td class="text-secondary">TimeCreated, EventID, TargetUserName, IpAddress</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Firewall / VPN KV</td>
                            <td class="text-secondary">.log, .txt</td>
                            <td class="text-secondary">time, src, dst, user, action, bytes_out</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Web servers</td>
                            <td class="text-secondary">.log, .txt, .w3c</td>
                            <td>Apache and Nginx access or error logs, IIS W3C with #Fields</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Containers</td>
                            <td class="text-secondary">.log, .jsonl, .ndjson</td>
                            <td>Docker JSON logs or complete CRI records (.log)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Evidence Fingerprint Manifest -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-fingerprint text-info" aria-hidden="true"></i>
                    <span>Evidence Manifest</span>
                </span>
                <span class="tl-badge tl-badge-info"><?= count($files) ?> Stored</span>
            </div>
            <div class="card-body p-3">
                <p class="text-secondary small mb-3">
                    Compare the stored SHA-256 digest with the original upload to check for byte changes.
                </p>

                <?php if (empty($files)): ?>
                    <div class="state-panel">
                        <i class="bi bi-file-earmark-lock fs-1 text-muted d-block mb-2" aria-hidden="true"></i>
                        <div class="font-mono small fw-semibold mb-1">Evidence Ledger Empty</div>
                        <p class="text-muted small mb-0">Drop or select one or more raw log files to begin.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3 pe-1" style="max-height: 490px; overflow-y: auto;">
                        <?php foreach ($files as $f): ?>
                            <div class="tl-surface-subtle p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1 tl-evidence-file-heading">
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

<script>
(function() {
    'use strict';
    var form = document.getElementById('autoIngestForm');
    var input = document.getElementById('log_file');
    var zone = document.getElementById('dropzoneLabel');
    var idle = document.getElementById('dropzoneIdle');
    var busy = document.getElementById('dropzoneBusy');
    var busyText = document.getElementById('dropzoneBusyText');
    if (!form || !input || !zone) return;

    const limits = <?= json_encode($limits) ?>;
    const feedback = document.getElementById('fileFeedback');
    let submitting = false;
    function startUpload(count) {
        if (submitting) return;
        const files = Array.from(input.files);
        if (count > limits.count || files.some(file => !file.size || file.size > limits.file)
            || files.reduce((n, file) => n + file.size, 0) > limits.batch) {
            feedback.hidden = false;
            feedback.textContent = 'Select nonempty files within the size and batch limits below.';
            input.value = '';
            return;
        }
        feedback.hidden = true;
        submitting = true;
        if (idle) idle.hidden = true;
        if (busy) busy.hidden = false;
        if (busyText) {
            busyText.textContent = count > 1
                ? 'Hashing & ingesting ' + count + ' files...'
                : 'Hashing & ingesting file...';
        }
        zone.classList.add('is-uploading');
        form.submit();
    }

    window.addEventListener('pageshow', () => {
        submitting = false;
        zone.classList.remove('is-uploading');
        idle.hidden = false;
        busy.hidden = true;
        input.value = '';
    });
    input.addEventListener('change', function() {
        if (input.files && input.files.length > 0) {
            startUpload(input.files.length);
        }
    });

    ['dragenter', 'dragover'].forEach(function(evtName) {
        zone.addEventListener(evtName, function(e) {
            e.preventDefault();
            e.stopPropagation();
            zone.classList.add('is-dragover');
        });
    });

    ['dragleave', 'drop'].forEach(function(evtName) {
        zone.addEventListener(evtName, function(e) {
            e.preventDefault();
            e.stopPropagation();
            zone.classList.remove('is-dragover');
        });
    });

    zone.addEventListener('drop', function(e) {
        var dt = e.dataTransfer;
        if (!dt || !dt.files || dt.files.length === 0) return;
        input.files = dt.files;
        startUpload(dt.files.length);
    });
})();
</script>
