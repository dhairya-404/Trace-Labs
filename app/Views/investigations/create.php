<div class="row justify-content-center" style="padding: var(--sp-6) 0;">
    <div class="col-lg-7">
        <div class="card p-4">
            <div class="d-flex align-items-center gap-3" style="margin-bottom: var(--sp-4); padding-bottom: var(--sp-3); border-bottom: 1px solid var(--rule-hairline);">
                <a href="/investigations" class="btn btn-sm btn-outline-secondary" title="Back to Workspaces">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <span style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: var(--signal-info); margin-bottom: 2px;">
                        Case Initialization
                    </span>
                    <h4 style="font-size: var(--text-lg); font-weight: 600; margin-bottom: 2px;">Create investigation</h4>
                    <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-secondary);">
                        Define the objective and scope for log normalization and triage.
                    </span>
                </div>
            </div>

            <form action="/investigations" method="POST" autocomplete="off">
                <?= \Tracelabs\Core\Security::csrfField() ?>
                <div class="mb-3">
                    <label for="title" style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); margin-bottom: var(--sp-1);">
                        Investigation title <span style="color: var(--signal-critical);">*</span>
                    </label>
                    <input type="text"
                           class="form-control"
                           id="title"
                           name="title"
                           placeholder="e.g. Incident Alpha: Credential Stuffing &amp; Lateral Breach"
                           required
                           autofocus>
                </div>

                <div class="mb-3">
                    <label for="description" style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); margin-bottom: var(--sp-1);">
                        Objective &amp; scope
                    </label>
                    <textarea class="form-control"
                              id="description"
                              name="description"
                              rows="3"
                              placeholder="Summary of reported anomaly, initial triage alerts, or suspect actor footprints..."></textarea>
                </div>

                <div style="margin-bottom: var(--sp-4);">
                    <label for="lead_analyst" style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); margin-bottom: var(--sp-1);">
                        Lead investigator
                    </label>
                    <input type="text"
                           class="form-control"
                           id="lead_analyst"
                           name="lead_analyst"
                           value="<?= \Tracelabs\Core\View::escape($_SESSION['user_name'] ?? 'Lead Forensic Examiner') ?>">
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3" style="border-top: 1px solid var(--rule-hairline);">
                    <a href="/investigations" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-folder-plus me-1"></i> Create &amp; proceed to import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>