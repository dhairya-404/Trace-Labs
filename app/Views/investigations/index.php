<?php
$readOnly = \Tracelabs\Services\RoleProfile::isReadOnly($_SESSION['user_role'] ?? null);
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
    <div class="d-flex gap-2 flex-wrap">
        <?php if (!$readOnly): ?><button type="button" id="startOnboardingBtn" class="btn btn-outline-secondary">Help &amp; Tour</button><?php endif; ?>
        <?php if (!$readOnly): ?><a href="/investigations/create" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> New Investigation
        </a><?php endif; ?>
    </div>
</div>

<?php if (($_SESSION['user_role'] ?? '') === 'Investigator') require __DIR__.'/../desks/_scope.php'; ?>

<?php if (!empty($assignedInquiries)): ?>
<section id="assigned-dockets" class="mb-4" aria-label="Assigned docket inbox">
    <div class="card overflow-hidden">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-inbox-fill text-info" aria-hidden="true"></i>
                <h2 class="h6 fw-semibold mb-0">Assigned Dockets Inbox</h2>
            </div>
            <span class="tl-badge tl-badge-info"><?= count($assignedInquiries) ?> Dispatched</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-minimal align-middle tl-mobile-stack" role="table">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader">Docket</th>
                            <th role="columnheader">Assigned work</th>
                            <th role="columnheader">Urgency</th>
                            <th role="columnheader">Status</th>
                            <th role="columnheader">Scope</th>
                            <th role="columnheader" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <?php foreach ($assignedInquiries as $inq):
                            $urg = strtolower((string)($inq['urgency'] ?? 'audit'));
                            $urgBadge = match ($urg) {
                                'critical' => 'tl-badge-critical',
                                'insider'  => 'tl-badge-suspicious',
                                'audit'    => 'tl-badge-warning',
                                default    => 'tl-badge-info',
                            };
                            $st = strtoupper((string)($inq['status'] ?? 'ASSIGNED'));
                            $stBadge = match ($st) {
                                'ASSIGNED'  => 'tl-badge-suspicious',
                                'IN_REVIEW' => 'tl-badge-warning',
                                'CLOSED'    => 'tl-badge-success',
                                default     => 'tl-badge-info',
                            };
                        ?>
                            <tr role="row">
                                <td role="cell" class="font-mono small fw-semibold text-info" data-label="Docket" data-wide><?= \Tracelabs\Core\View::escape($inq['docket_code']) ?></td>
                                <td role="cell" data-label="Assigned work" data-wide>
                                    <div class="fw-semibold small">Assigned investigation</div>
                                    <div class="font-mono small text-muted">Client contact held by intake</div>
                                </td>
                                <td role="cell" data-label="Urgency"><span class="tl-badge <?= $urgBadge ?>"><?= strtoupper(\Tracelabs\Core\View::escape($urg)) ?></span></td>
                                <td role="cell" data-label="Status"><span class="tl-badge <?= $stBadge ?>"><?= \Tracelabs\Core\View::escape($st) ?></span></td>
                                <td role="cell" class="small text-secondary text-truncate" data-label="Scope" data-wide style="max-width: 260px;" title="<?= \Tracelabs\Core\View::escape($inq['task_brief']) ?>">
                                    <?= \Tracelabs\Core\View::escape($inq['task_brief'] ?: ($inq['sources'] ?: 'Dispatched inquiry')) ?>
                                </td>
                                <td role="cell" class="text-end" data-wide>
                                    <?php if (!empty($inq['investigation_id'])): ?>
                                        <a href="/investigations/<?= (int)$inq['investigation_id'] ?>" class="btn btn-xs btn-primary tl-arrow-link">
                                            Open Workspace <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="tl-badge">Queued</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (empty($investigations)): ?>
    <div class="state-panel mt-3">
        <i class="bi bi-folder2 fs-1 text-muted d-block mb-3" aria-hidden="true"></i>
        <h2 class="h5 fw-semibold mb-2">No Investigations Yet</h2>
        <p class="text-secondary small mx-auto mb-4" style="max-width: 440px;">
            <?= $readOnly ? 'No cases have been assigned to you. Ask the case owner to assign your existing account.' : 'Create your first investigation to import evidence, reconstruct timelines, and review findings.' ?>
        </p>
        <?php if (!$readOnly): ?><a href="/investigations/create" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Create First Investigation
        </a><?php endif; ?>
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
                                <?= (int)$inv['user_id'] === (int)$_SESSION['user_id'] ? 'OWNED' : 'ASSIGNED' ?> · <?= strtoupper(\Tracelabs\Core\View::escape($inv['status'] ?: 'ACTIVE')) ?>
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

<?php if (!$readOnly): ?>
<dialog id="onboardingPopover" class="card p-4" style="width:min(90vw, 32rem); color:var(--bs-body-color); background:var(--bs-body-bg);" aria-labelledby="onboardingTitle">
    <p class="small font-mono text-secondary" id="onboardingProgress" aria-live="polite">Step 1 of 7</p>
    <h2 class="h5" id="onboardingTitle">Welcome</h2>
    <p id="onboardingText" class="text-secondary"></p>
    <div class="d-flex gap-2 justify-content-between">
        <button type="button" id="onboardingSkipBtn" class="btn btn-outline-secondary">Close tour</button>
        <button type="button" id="onboardingNextBtn" class="btn btn-primary">Next</button>
    </div>
</dialog>
<style>
#onboardingPopover:not([open]) { display:none; }
#onboardingPopover::backdrop { background:rgba(0,0,0,.65); }
</style>
<script>
(function(){
    const steps=[
        ['Workspaces','Start a new investigation or open your private desk.'],
        ['Evidence intake','Upload synthetic CSV or JSON data. Each file receives a SHA-256 fingerprint.'],
        ['Timeline','Inspect UTC-normalized event times and use search or swimlanes.'],
        ['Entity graph','Look at relationships between accounts, IP addresses and devices.'],
        ['Detection','Review rule flags and anomaly scores as indicators, not proof.'],
        ['Draft and handoff','Inspect the draft dossier and submit the case to a Lead Examiner for final review.'],
        ['Safety and sign out','Use only authorized data; sign out after completing your session.']
    ];
    const dialog=document.getElementById('onboardingPopover');
    const launch=document.getElementById('startOnboardingBtn');
    const next=document.getElementById('onboardingNextBtn');
    let index=0;
    function render(){
        document.getElementById('onboardingTitle').textContent=steps[index][0];
        document.getElementById('onboardingText').textContent=steps[index][1];
        document.getElementById('onboardingProgress').textContent='Step '+(index+1)+' of '+steps.length;
        next.textContent=index===steps.length-1?'Finish':'Next';
    }
    launch.addEventListener('click',()=>{index=0;render();dialog.showModal();});
    next.addEventListener('click', async () => {
        if (index < steps.length-1) {
            index++;
            render();
            return;
        }
        next.disabled = true;
        try {
            const res = await fetch('/api/onboarding/complete', {
                method: 'POST',
                headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
            });
            if (!res.ok) throw new Error();
            dialog.close();
        } catch {
            document.getElementById('onboardingProgress').textContent = 'Unable to save completion. Try again or close the tour.';
        } finally {
            next.disabled = false;
        }
    });
    document.getElementById('onboardingSkipBtn').addEventListener('click',()=>dialog.close());
    dialog.addEventListener('close',()=>launch.focus());
})();
</script>

<?php endif; ?>
