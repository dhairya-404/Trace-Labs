<?php
$roleProfile = \Tracelabs\Services\RoleProfile::forRole($_SESSION['user_role'] ?? null);
?>

<!-- Page Header -->
<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: var(--sp-3); margin-bottom: var(--sp-6);">
    <div>
        <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink-muted); display: block; margin-bottom: var(--sp-1);">
            <i class="bi <?= $roleProfile['badge_icon'] ?> me-1"></i><?= $roleProfile['desk_label'] ?>
        </span>
        <h1 style="font-size: var(--text-xl); font-weight: 600; color: var(--ink-primary); margin-bottom: 4px;">
            <?= \Tracelabs\Core\View::escape($_SESSION['user_name'] ?? 'Analyst') ?>'s Desk
        </h1>
        <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); margin: 0;">
            <?= \Tracelabs\Core\View::escape($roleProfile['mission']) ?>
        </p>
    </div>
    <a href="/investigations/create" class="btn btn-primary" style="flex-shrink: 0;">
        <i class="bi bi-plus-lg me-1"></i> New Investigation
    </a>
</div>

<?php if (empty($investigations)): ?>
    <!-- Empty State -->
    <div style="background: var(--bg-sheet); border: 1px dashed var(--rule-strong); border-radius: 2px; padding: var(--sp-12); text-align: center; margin-top: var(--sp-4);">
        <i class="bi bi-folder2" style="font-size: 2rem; color: var(--ink-muted); display: block; margin-bottom: var(--sp-3);"></i>
        <div style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: var(--ink-primary); margin-bottom: var(--sp-2);">No investigations yet</div>
        <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); max-width: 440px; margin: 0 auto var(--sp-4);">
            Initialize a workspace to ingest log files, reconstruct timelines, map entity relationships, and triage anomalies.
        </p>
        <a href="/investigations/create" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Initialize First Workspace
        </a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($investigations as $inv): ?>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <!-- Header -->
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: var(--sp-2); margin-bottom: var(--sp-2);">
                            <div>
                                <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); display: block; margin-bottom: 2px;">
                                    #INV-<?= str_pad((string)$inv['id'], 3, '0', STR_PAD_LEFT) ?>
                                </span>
                                <span style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: var(--ink-primary);">
                                    <a href="/investigations/<?= $inv['id'] ?>" style="color: inherit; text-decoration: none;">
                                        <?= \Tracelabs\Core\View::escape($inv['title']) ?>
                                    </a>
                                </span>
                            </div>
                            <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; background: var(--signal-info-bg); color: var(--signal-info); border: 1px solid var(--tint-info-border); padding: 2px 8px; border-radius: 2px; white-space: nowrap;">
                                <?= strtoupper(\Tracelabs\Core\View::escape($inv['status'] ?: 'ACTIVE')) ?>
                            </span>
                        </div>

                        <!-- Description -->
                        <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); line-height: 1.5; margin-bottom: var(--sp-3); flex: 1;">
                            <?= \Tracelabs\Core\View::escape($inv['description'] ?: 'Digital event timeline, topological entity reconstruction, and explainable ML anomaly triage workspace.') ?>
                        </p>

                        <!-- Stats Row -->
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px; margin-bottom: var(--sp-3); overflow: hidden;">
                            <?php
                            $stats = [
                                ['label' => 'Files',     'value' => (int)$inv['file_count'],                          'color' => 'var(--ink-primary)'],
                                ['label' => 'Events',    'value' => number_format((int)$inv['event_count']),            'color' => 'var(--signal-info)'],
                                ['label' => 'Entities',  'value' => (int)$inv['entity_count'],                         'color' => 'var(--ink-primary)'],
                                ['label' => 'Anomalies', 'value' => (int)$inv['finding_count'],                        'color' => (int)$inv['finding_count'] > 0 ? 'var(--signal-critical)' : 'var(--signal-low)'],
                            ];
                            foreach ($stats as $si => $stat):
                            ?>
                            <div style="padding: var(--sp-2) var(--sp-3); text-align: center; <?= $si < 3 ? 'border-right: 1px solid var(--rule-hairline);' : '' ?>">
                                <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 2px;"><?= $stat['label'] ?></div>
                                <div style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: <?= $stat['color'] ?>;"><?= $stat['value'] ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Footer -->
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--sp-2); padding-top: var(--sp-2); border-top: 1px solid var(--rule-hairline);">
                            <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
                                <i class="bi bi-shield-person me-1"></i><?= \Tracelabs\Core\View::escape($inv['lead_analyst']) ?>
                            </span>
                            <div style="display: flex; gap: var(--sp-1);">
                                <a href="/investigations/<?= $inv['id'] ?>/<?= $roleProfile['primary_step'] ?>"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="<?= $roleProfile['primary_label'] ?>">
                                    <i class="bi <?= $roleProfile['primary_icon'] ?>"></i>
                                </a>
                                <a href="/investigations/<?= $inv['id'] ?>" class="btn btn-sm btn-primary">
                                    Open <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>