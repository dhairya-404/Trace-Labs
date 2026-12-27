<div class="row justify-content-center py-4">
    <div class="col-lg-7">
        <div class="card p-4">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <a href="/investigations" class="btn btn-sm btn-outline-secondary" title="Back to Workspaces" aria-label="Back to Workspaces">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                </a>
                <div>
                    <span class="tl-eyebrow mb-1">Case Initialization</span>
                    <h1 class="h4 fw-bold mb-0">Create Investigation</h1>
                    <p class="small text-secondary mb-0">Define the objective and scope for log normalization and triage.</p>
                </div>
            </div>

            <?php if (isset($error)): ?><p class="alert alert-danger" role="alert"><?= \Tracelabs\Core\View::escape($error) ?></p><?php endif; ?>
            <form action="/investigations" method="POST" autocomplete="off">
                <?= \Tracelabs\Core\Security::csrfField() ?>
                <div class="mb-3">
                    <label for="title" class="form-label-mono">
                        Investigation Title <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           class="form-control"
                           id="title"
                           name="title" maxlength="255" value="<?= \Tracelabs\Core\View::escape($old['title'] ?? '') ?>"
                           placeholder="e.g. Incident Alpha: Credential Stuffing &amp; Lateral Breach"
                           required
                           autofocus>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label-mono">Objective &amp; Scope</label>
                    <textarea class="form-control"
                              id="description"
                              name="description" maxlength="10000"
                              rows="3"
                              placeholder="Summary of reported anomaly, initial triage alerts, or suspect actor footprints..."><?= \Tracelabs\Core\View::escape($old['description'] ?? '') ?></textarea>
                </div>

                <div class="mb-4">
                    <label for="lead_analyst" class="form-label-mono">Lead Investigator</label>
                    <input type="text"
                           class="form-control"
                           id="lead_analyst"
                           name="lead_analyst" maxlength="128"
                           value="<?= \Tracelabs\Core\View::escape($old['analyst'] ?? $_SESSION['user_name'] ?? 'Lead Forensic Examiner') ?>">
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top flex-wrap gap-2">
                    <a href="/investigations" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-folder-plus" aria-hidden="true"></i> Create &amp; Proceed to Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
