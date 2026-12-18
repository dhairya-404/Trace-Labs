<?php
$roleProfile = \Tracelabs\Services\RoleProfile::forRole($_SESSION['user_role'] ?? null);
?>

<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow">
            <i class="bi <?= $roleProfile['badge_icon'] ?>" aria-hidden="true"></i>
            <?= \Tracelabs\Core\View::escape($roleProfile['desk_label']) ?>
        </span>
        <h1 class="tl-page-title"><?= \Tracelabs\Core\View::escape($_SESSION['user_name'] ?? 'Analyst') ?>'s Desk</h1>
        <p class="tl-page-subtitle"><?= \Tracelabs\Core\View::escape($roleProfile['mission']) ?></p>
    </div>
    <a href="/investigations/create" class="btn btn-primary">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> New Investigation
    </a>
</div>

<?php if (empty($investigations)): ?>
    <div class="state-panel mt-3">
        <i class="bi bi-folder2 fs-1 text-muted d-block mb-3" aria-hidden="true"></i>
        <h2 class="h5 fw-semibold mb-2">No Investigations Yet</h2>
        <p class="text-secondary small mx-auto mb-4" style="max-width: 440px;">
            Initialize a workspace to ingest log files, reconstruct timelines, map entity relationships, and triage anomalies.
        </p>
        <a href="/investigations/create" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Initialize First Workspace
        </a>
    </div>
<?php else: ?>
    <div class="row g-3 tl-stagger">
        <?php foreach ($investigations as $inv): ?>
            <div class="col-lg-6">
                <div class="card tl-interactive tl-spotlight h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <span class="font-mono small text-muted d-block mb-1">#INV-<?= str_pad((string)$inv['id'], 3, '0', STR_PAD_LEFT) ?></span>
                                <h2 class="h6 fw-semibold mb-0">
                                    <a href="/investigations/<?= (int)$inv['id'] ?>" class="text-decoration-none text-light">
                                        <?= \Tracelabs\Core\View::escape($inv['title']) ?>
                                    </a>
                                </h2>
                            </div>
                            <span class="tl-badge tl-badge-info">
                                <?= strtoupper(\Tracelabs\Core\View::escape($inv['status'] ?: 'ACTIVE')) ?>
                            </span>
                        </div>

                        <p class="small text-secondary mb-3 flex-grow-1">
                            <?= \Tracelabs\Core\View::escape($inv['description'] ?: 'Digital event timeline, topological entity reconstruction, and explainable ML anomaly triage workspace.') ?>
                        </p>

                        <div class="tl-mini-stats mb-3">
                            <div class="tl-mini-stat">
                                <div class="font-mono text-muted" style="font-size: 0.68rem; text-transform: uppercase;">Files</div>
                                <div class="font-mono fw-semibold"><?= (int)$inv['file_count'] ?></div>
                            </div>
                            <div class="tl-mini-stat">
                                <div class="font-mono text-muted" style="font-size: 0.68rem; text-transform: uppercase;">Events</div>
                                <div class="font-mono fw-semibold text-info"><?= number_format((int)$inv['event_count']) ?></div>
                            </div>
                            <div class="tl-mini-stat">
                                <div class="font-mono text-muted" style="font-size: 0.68rem; text-transform: uppercase;">Entities</div>
                                <div class="font-mono fw-semibold"><?= (int)$inv['entity_count'] ?></div>
                            </div>
                            <div class="tl-mini-stat">
                                <div class="font-mono text-muted" style="font-size: 0.68rem; text-transform: uppercase;">Anomalies</div>
                                <div class="font-mono fw-semibold <?= (int)$inv['finding_count'] > 0 ? 'text-danger' : 'text-success' ?>"><?= (int)$inv['finding_count'] ?></div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                            <span class="font-mono small text-muted">
                                <i class="bi bi-person-badge me-1" aria-hidden="true"></i><?= \Tracelabs\Core\View::escape($inv['lead_analyst']) ?>
                            </span>
                            <div class="d-flex gap-2">
                                <a href="/investigations/<?= (int)$inv['id'] ?>/<?= $roleProfile['primary_step'] ?>"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="<?= \Tracelabs\Core\View::escape($roleProfile['primary_label']) ?>"
                                   aria-label="<?= \Tracelabs\Core\View::escape($roleProfile['primary_label']) ?>">
                                    <i class="bi <?= $roleProfile['primary_icon'] ?>" aria-hidden="true"></i>
                                </a>
                                <a href="/investigations/<?= (int)$inv['id'] ?>" class="btn btn-sm btn-primary">
                                    Open <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
