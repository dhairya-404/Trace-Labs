<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow">Office &amp; Admin Intake Desk</span>
        <h1 class="tl-page-title">Investigation Inquiries</h1>
        <p class="tl-page-subtitle">
            Review, assign, and track incoming DFIR consultation and incident triage requests submitted via the public intake form.
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="/investigations" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-folder2-open" aria-hidden="true"></i> Workspaces
        </a>
        <a href="/#inquire" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> New Inquiry Form
        </a>
    </div>
</div>

<?php if (!empty($updated)): ?>
    <div class="tl-callout tl-callout-success mb-4" role="status">
        <i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i>
        <span class="small">Inquiry status and assignment updated.</span>
    </div>
<?php endif; ?>

<!-- Summary Metrics -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="metric-tile">
            <div class="metric-label">Total Queries</div>
            <div class="metric-value"><?= (int)($counts['ALL'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-tile">
            <div class="metric-label">New / Unassigned</div>
            <div class="metric-value text-info"><?= (int)($counts['NEW'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-tile">
            <div class="metric-label">In Review / Assigned</div>
            <div class="metric-value text-warning"><?= (int)(($counts['IN_REVIEW'] ?? 0) + ($counts['ASSIGNED'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-tile">
            <div class="metric-label">Closed</div>
            <div class="metric-value text-success"><?= (int)($counts['CLOSED'] ?? 0) ?></div>
        </div>
    </div>
</div>

<!-- Filter Tabs -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div class="btn-group btn-group-sm" role="group" aria-label="Filter inquiries by status">
        <?php
        $tabs = ['ALL' => 'All', 'NEW' => 'New', 'IN_REVIEW' => 'In Review', 'ASSIGNED' => 'Assigned', 'CLOSED' => 'Closed'];
        foreach ($tabs as $key => $label):
            $isActive = ($activeStatus === $key);
            $href = ($key === 'ALL') ? '/inquiries' : '/inquiries?status=' . urlencode($key);
        ?>
            <a href="<?= $href ?>" class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-outline-secondary' ?>">
                <?= $label ?> (<?= (int)($counts[$key] ?? 0) ?>)
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-body p-0">
        <?php if (empty($inquiries)): ?>
            <div class="state-panel m-3">
                <i class="bi bi-inbox fs-1 text-muted d-block mb-2" aria-hidden="true"></i>
                <h2 class="h6 fw-semibold mb-1">No Inquiries Found</h2>
                <p class="text-secondary small mb-0">No investigation inquiries match this filter yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-minimal align-middle">
                    <thead>
                        <tr>
                            <th>Docket</th>
                            <th>Organization &amp; Contact</th>
                            <th>Urgency</th>
                            <th>Sources &amp; Scope</th>
                            <th>Status &amp; Assignment</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inquiries as $inq):
                            $urg = strtolower((string)$inq['urgency']);
                            $urgBadge = match ($urg) {
                                'critical'   => 'tl-badge-critical',
                                'insider'    => 'tl-badge-suspicious',
                                'audit'      => 'tl-badge-warning',
                                default      => 'tl-badge-info',
                            };
                            $st = strtoupper((string)$inq['status']);
                            $stBadge = match ($st) {
                                'NEW'       => 'tl-badge-info',
                                'IN_REVIEW' => 'tl-badge-warning',
                                'ASSIGNED'  => 'tl-badge-suspicious',
                                'CLOSED'    => 'tl-badge-success',
                                default     => '',
                            };
                        ?>
                            <tr>
                                <td class="font-mono small fw-semibold text-info">
                                    <?= \Tracelabs\Core\View::escape($inq['docket_code']) ?>
                                </td>
                                <td>
                                    <div class="fw-semibold small"><?= \Tracelabs\Core\View::escape($inq['company']) ?></div>
                                    <div class="font-mono small text-secondary">
                                        <a href="mailto:<?= \Tracelabs\Core\View::escape($inq['contact_email']) ?>" class="text-decoration-none">
                                            <?= \Tracelabs\Core\View::escape($inq['contact_email']) ?>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <span class="tl-badge <?= $urgBadge ?>"><?= strtoupper(\Tracelabs\Core\View::escape($urg)) ?></span>
                                </td>
                                <td style="max-width: 280px;">
                                    <?php if (!empty($inq['sources'])): ?>
                                        <div class="font-mono small text-muted mb-1" style="font-size: 0.72rem;">
                                            <?= \Tracelabs\Core\View::escape($inq['sources']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="small text-secondary text-truncate" title="<?= \Tracelabs\Core\View::escape($inq['details']) ?>">
                                        <?= \Tracelabs\Core\View::escape($inq['details'] ?: 'No additional notes provided.') ?>
                                    </div>
                                </td>
                                <td>
                                    <form action="/inquiries/<?= (int)$inq['id'] ?>/status" method="POST" class="d-flex align-items-center gap-2 flex-wrap">
                                        <?= \Tracelabs\Core\Security::csrfField() ?>
                                        <span class="tl-badge <?= $stBadge ?>"><?= \Tracelabs\Core\View::escape($st) ?></span>
                                        <select name="status" class="form-select form-select-sm" style="width: auto;" aria-label="Update status">
                                            <?php foreach (['NEW', 'IN_REVIEW', 'ASSIGNED', 'CLOSED'] as $opt): ?>
                                                <option value="<?= $opt ?>" <?= $st === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" name="assigned_to" class="form-control form-control-sm" style="width: 130px;" placeholder="Assignee..." value="<?= \Tracelabs\Core\View::escape($inq['assigned_to'] ?? '') ?>" aria-label="Assigned investigator">
                                        <button type="submit" class="btn btn-xs btn-outline-secondary">Save</button>
                                    </form>
                                </td>
                                <td class="font-mono small text-muted">
                                    <?= \Tracelabs\Core\View::escape($inq['created_at']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
