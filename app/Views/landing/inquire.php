<?php
$supportEmail = trim((string)getenv('TRACELAB_CONTACT_EMAIL'));
$supportEmail = filter_var($supportEmail, FILTER_VALIDATE_EMAIL) ? $supportEmail : '';
?>
<style>
    .inquiry-page { max-width: 1180px; }
    .inquiry-form-card, .inquiry-side-card { min-width: 0; padding: clamp(1rem, 3vw, 2rem); }
    .inquiry-page fieldset { min-width: 0; margin: 0; padding: 1.5rem 0; border: 0; border-top: 1px solid var(--border-color); }
    .inquiry-page legend { float: none; width: auto; font-size: 1.1rem; font-weight: 600; margin-bottom: 1rem; }
    .inquiry-page .form-label { font-size: .95rem; font-weight: 600; margin-bottom: .5rem; }
    .inquiry-page .form-control, .inquiry-page .form-select { font-size: 1rem; min-height: 3rem; padding: .7rem .85rem; }
    .inquiry-page textarea.form-control { min-height: 9rem; resize: vertical; }
    .inquiry-page .form-text { font-size: .86rem; color: var(--text-secondary); margin-top: .5rem; }
    .inquiry-sources { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .65rem; }
    .inquiry-source { display: flex; align-items: center; gap: .7rem; min-width: 0; min-height: 3rem; border: 1px solid var(--border-color); background: var(--bg-surface-subtle); border-radius: var(--radius-sm); cursor: pointer; padding: .75rem; }
    .inquiry-source input { flex: 0 0 auto; margin: 0; }
    .inquiry-source:focus-within, .inquiry-source:has(input:checked) { border-color: var(--accent-primary); }
    .inquiry-source span, .inquiry-contact { overflow-wrap: anywhere; min-width: 0; }
    .inquiry-page [hidden] { display: none !important; }
    .inquiry-steps { list-style: none; padding: 0; margin: 0; }
    .inquiry-steps li { display: flex; gap: .8rem; margin-bottom: 1.15rem; }
    .inquiry-steps li:last-child { margin-bottom: 0; }
    .inquiry-step-index { flex: 0 0 2rem; height: 2rem; display: grid; place-items: center; border: 1px solid var(--border-color); border-radius: 50%; font-family: var(--font-mono); color: var(--accent-primary); }
    @media (max-width: 575.98px) {
        .inquiry-sources { grid-template-columns: minmax(0, 1fr); }
        .inquiry-form-card, .inquiry-side-card { padding: 1rem; }
    }
</style>
<section class="container inquiry-page py-4 py-lg-5">
    <a href="/" class="small text-secondary text-decoration-none d-inline-flex align-items-center gap-2 mb-4"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to home</a>
    <header class="mb-4 mb-lg-5">
        <span class="tl-eyebrow">Investigation intake</span>
        <h1 class="display-5 fw-bold mb-3">Request an Investigation</h1>
        <p class="lead text-secondary mb-3" style="max-width: 780px;">Report a suspected incident or request evidence review, deployment discussion or account assistance. Describe your objective for intake review.</p>
        <span class="tl-badge tl-badge-info"><i class="bi bi-person-check me-1" aria-hidden="true"></i>No account required</span>
    </header>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="card inquiry-form-card">
                <div id="inquirySuccessState" tabindex="-1" role="status" class="tl-callout tl-callout-success flex-column align-items-center text-center p-4" hidden>
                    <i class="bi bi-check-circle-fill text-success fs-1 mb-2" aria-hidden="true"></i>
                    <h2 class="h3 fw-bold mb-2">Investigation request recorded</h2>
                    <p class="text-secondary mb-2">Your reference number</p>
                    <div class="font-mono fs-5 fw-semibold mb-3" id="inquiryRefCode"></div>
                    <p class="text-secondary mb-3">Keep this reference for follow-up. Response times and secure communication arrangements are agreed separately.</p>
                    <?php if ($supportEmail !== ''): ?>
                    <p class="inquiry-contact small">Contact: <a href="mailto:<?= \Tracelabs\Core\View::escape($supportEmail) ?>"><?= \Tracelabs\Core\View::escape($supportEmail) ?></a></p>
                    <?php endif; ?>
                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <a href="/" class="btn btn-primary">Back to home</a>
                        <a href="/inquire" class="btn btn-outline-secondary">Submit another request</a>
                    </div>
                </div>

                <form id="inquiryForm" method="post" action="/inquiries">
                    <?= \Tracelabs\Core\Security::csrfField() ?>
                    <h2 class="h4 fw-bold mb-1">Tell us about your request</h2>
                    <p class="text-secondary small mb-4">Fields marked <span class="text-danger">*</span> are required. Do not attach or paste evidence.</p>
                    <div id="inquiryErrorAlert" class="tl-callout tl-callout-danger mb-3 d-none" role="alert" tabindex="-1">
                        <i class="bi bi-exclamation-circle-fill text-danger" aria-hidden="true"></i>
                        <span id="inquiryErrorText"></span>
                    </div>

                    <fieldset>
                        <legend>01 · Organization &amp; contact</legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="inq_company" class="form-label">Organization / company name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="inq_company" name="company" placeholder="e.g. Acme Technologies" autocomplete="organization" minlength="2" maxlength="160" required>
                            </div>
                            <div class="col-md-6">
                                <label for="inq_email" class="form-label">Contact email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="inq_email" name="contact_email" placeholder="you@organization.com" maxlength="160" autocomplete="email" aria-describedby="inq_email_help" required>
                                <div id="inq_email_help" class="form-text">Work email preferred.</div>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>02 · Engagement objective</legend>
                        <label for="inq_urgency" class="form-label">Urgency &amp; type of request <span class="text-danger">*</span></label>
                        <select class="form-select" id="inq_urgency" name="urgency" required>
                            <option value="" disabled <?= empty($accessHelp) ? 'selected' : '' ?>>Select an objective</option>
                            <option value="critical">Critical: suspected active incident / breach</option>
                            <option value="support" <?= !empty($accessHelp) ? 'selected' : '' ?>>Account access / password recovery help</option>
                            <option value="insider">Urgent: suspected insider threat / account compromise</option>
                            <option value="audit">Forensic audit / retrospective evidence review</option>
                            <option value="enterprise">Enterprise / on-premises deployment</option>
                        </select>
                    </fieldset>

                    <fieldset>
                        <legend>03 · Log sources <span class="text-secondary small fw-normal">(optional)</span></legend>
                        <p class="text-secondary small mb-3">Select the source categories relevant to your request. No file uploads here.</p>
                        <div class="inquiry-sources">
                            <?php foreach (['windows'=>'Windows Event Logs','firewall'=>'Perimeter Firewalls / VPN','linux'=>'Linux SSH / Syslog','cloud'=>'Cloud Audit (AWS/GCP/Azure)','web'=>'Web Application Feeds'] as $key=>$label): ?>
                            <label class="inquiry-source">
                                <input type="checkbox" name="sources[]" value="<?= $key ?>" class="form-check-input">
                                <span><?= \Tracelabs\Core\View::escape($label) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>04 · Brief description</legend>
                        <label for="inq_details" class="form-label">Incident scope &amp; brief description <span class="text-danger" id="inq_details_required" hidden>*</span></label>
                        <textarea class="form-control" id="inq_details" name="details" rows="6" maxlength="2000" aria-describedby="inq_details_help inq_details_count" placeholder="Briefly describe the objective and context. No passwords, personal identifiers or raw evidence."></textarea>
                        <div class="d-flex justify-content-between flex-wrap gap-2 mt-2">
                            <span id="inq_details_help" class="form-text">Required for critical, insider and account-access requests (at least 10 characters).</span>
                            <span class="font-mono small text-secondary" id="inq_details_count">0 / 2000</span>
                        </div>
                    </fieldset>

                    <div class="tl-callout tl-callout-warning align-items-start mb-4">
                        <i class="bi bi-exclamation-triangle text-warning" aria-hidden="true"></i>
                        <p class="small mb-0"><strong>Do not submit sensitive material.</strong> This is a public intake form, not an evidence upload or emergency response channel.</p>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-3 fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <span id="inquirySubmitLabel">Submit investigation request</span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
                    <p class="small text-secondary mt-3 mb-0">Review the <a href="/#privacy">privacy &amp; service information</a> before sending your request.</p>
                    <noscript><p class="small text-secondary mt-3 mb-0">Enable JavaScript to see the confirmation and reference number within this page.</p></noscript>
                </form>
            </div>
        </div>

        <aside class="col-lg-4" aria-label="Inquiry guidance">
            <div class="card inquiry-side-card mb-3">
                <h2 class="h5 fw-bold mb-4">What happens next?</h2>
                <ol class="inquiry-steps">
                    <li><span class="inquiry-step-index">1</span><div><h3 class="h6 fw-semibold mb-1">Receive a docket reference</h3><p class="small text-secondary mb-0">Your request is recorded with a reference for follow-up.</p></div></li>
                    <li><span class="inquiry-step-index">2</span><div><h3 class="h6 fw-semibold mb-1">Intake review</h3><p class="small text-secondary mb-0">The requested scope and objective are reviewed.</p></div></li>
                    <li><span class="inquiry-step-index">3</span><div><h3 class="h6 fw-semibold mb-1">Agree on next steps</h3><p class="small text-secondary mb-0">Confirm confidentiality, secure evidence transfer and response arrangements separately.</p></div></li>
                </ol>
            </div>
            <div class="card inquiry-side-card">
                <h2 class="h5 fw-bold mb-2">Just exploring TraceLab?</h2>
                <p class="small text-secondary mb-3">Try synthetic log examples in the browser. No account or request required.</p>
                <a href="/playground" class="btn btn-outline-secondary">Open log playground <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </aside>
    </div>
</section>

<script>
(function () {
    const form = document.getElementById('inquiryForm');
    const company = document.getElementById('inq_company');
    const urgency = document.getElementById('inq_urgency');
    const details = document.getElementById('inq_details');
    const detailRequired = document.getElementById('inq_details_required');
    const detailCount = document.getElementById('inq_details_count');
    const errBox = document.getElementById('inquiryErrorAlert');
    const errText = document.getElementById('inquiryErrorText');
    const submitBtn = form.querySelector('button[type="submit"]');
    const submitLabel = document.getElementById('inquirySubmitLabel');

    function validateCompany() {
        company.setCustomValidity(company.value.trim().length < 2 ? 'Enter at least two non-space characters.' : '');
    }
    function validateInquiryDetails() {
        const required = ['critical', 'insider', 'support'].includes(urgency.value);
        details.required = required;
        detailRequired.hidden = !required;
        details.setCustomValidity(required && details.value.trim().length < 10 ? 'Describe the request using at least 10 characters.' : '');
        detailCount.textContent = details.value.length + ' / 2000';
    }
    company.addEventListener('input', validateCompany);
    urgency.addEventListener('change', validateInquiryDetails);
    details.addEventListener('input', validateInquiryDetails);
    validateInquiryDetails();

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        validateCompany();
        validateInquiryDetails();
        if (submitBtn.disabled || !form.reportValidity()) return;

        errBox.classList.add('d-none');
        submitBtn.disabled = true;
        submitLabel.textContent = 'Submitting…';
        form.setAttribute('aria-busy', 'true');

        try {
            const res = await fetch('/inquiries', {method: 'POST', body: new FormData(form), headers: {'Accept': 'application/json'}});
            let data;
            try { data = await res.json(); }
            catch (_) { throw new Error('Unable to submit inquiry right now. Please try again.'); }
            if (!res.ok || !data.ok || !data.docket_code) {
                throw new Error(data.error || 'Unable to submit inquiry right now. Please try again.');
            }

            const successState = document.getElementById('inquirySuccessState');
            document.getElementById('inquiryRefCode').textContent = data.docket_code;
            form.reset();
            form.hidden = true;
            successState.hidden = false;
            successState.style.display = 'flex';
            successState.focus();
            if (typeof window.tlToast === 'function') {
                window.tlToast({type: 'success', title: 'Investigation request recorded', message: 'Reference: ' + data.docket_code, duration: 5000});
            }
        } catch (err) {
            errText.textContent = err.message || 'Submission failed. Please try again.';
            errBox.classList.remove('d-none');
            errBox.focus();
        } finally {
            submitBtn.disabled = false;
            submitLabel.textContent = 'Submit investigation request';
            form.removeAttribute('aria-busy');
        }
    });
})();
</script>
