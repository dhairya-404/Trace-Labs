<!-- Hero Section -->
<section class="landing-hero">
    <div class="container">
        <div class="row align-items-start g-5">
            <div class="col-lg-7">
                <span style="display: inline-flex; align-items: center; gap: 6px; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink-muted); border: 1px solid var(--rule-hairline); padding: 4px 10px; border-radius: 2px; margin-bottom: var(--sp-4);">
                    <i class="bi bi-shield" aria-hidden="true"></i> Open Source DFIR Workbench
                </span>

                <h1 style="font-size: var(--text-2xl); font-weight: 600; letter-spacing: -0.03em; color: var(--ink-primary); margin-bottom: var(--sp-4); line-height: 1.2;">
                    A Detective's Desk for<br>
                    <span style="color: var(--signal-info);">Digital Activity Logs</span>
                </h1>

                <p style="font-family: var(--font-mono); font-size: var(--text-base); color: var(--ink-secondary); line-height: 1.6; max-width: 600px; margin-bottom: var(--sp-6);">
                    Ingest server, login, and firewall records. Compute immutable SHA-256 fingerprints, reconstruct synchronized timeline swimlanes, map entity relationship topologies, and triage threats with hybrid rules + Isolation Forest ML.
                </p>

                <div class="d-flex align-items-center gap-2 flex-wrap" style="margin-bottom: var(--sp-6);">
                    <a href="/playground" class="btn btn-primary">
                        <i class="bi bi-play me-1"></i> Try Live Playground
                    </a>
                    <a href="/login" class="btn btn-outline-secondary">
                        <i class="bi bi-folder2-open me-1"></i> Launch Investigation Desk
                    </a>
                    <a href="https://github.com/dhairya-404/Trace-Labs" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                        <i class="bi bi-github me-1"></i> GitHub
                    </a>
                </div>

                <div class="d-flex gap-4 flex-wrap" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); border-top: 1px solid var(--rule-hairline); padding-top: var(--sp-4);">
                    <span><i class="bi bi-check2 me-1" style="color: var(--signal-low);"></i>SHA-256 Chain of Custody</span>
                    <span><i class="bi bi-check2 me-1" style="color: var(--signal-low);"></i>vis-timeline Swimlanes</span>
                    <span><i class="bi bi-check2 me-1" style="color: var(--signal-low);"></i>Isolation Forest ML</span>
                </div>
            </div>

            <div class="col-lg-5">
                <!-- Evidence Mockup Card -->
                <div style="background: var(--bg-sheet); border: 1px solid var(--rule-hairline); border-radius: 2px; padding: var(--sp-4);">
                    <div class="d-flex justify-content-between align-items-center pb-2 mb-3" style="border-bottom: 1px solid var(--rule-hairline); font-family: var(--font-mono); font-size: var(--text-xs);">
                        <span style="color: var(--signal-critical); font-weight: 600;">
                            <i class="bi bi-shield-exclamation me-1"></i>INCIDENT #1 TRIAGE
                        </span>
                        <span style="background: var(--bg-critical); color: var(--signal-critical); border: 1px solid var(--tint-critical-border); padding: 2px 8px; border-radius: 2px; font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">
                            Critical
                        </span>
                    </div>

                    <div class="mb-3">
                        <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin-bottom: 4px;">SHA-256 Fingerprint</div>
                        <div style="font-family: var(--font-mono); font-size: 11px; color: var(--ink-secondary); background: var(--bg-paper); border: 1px solid var(--rule-hairline); padding: 6px 10px; border-radius: 2px; word-break: break-all;">
                            e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855
                        </div>
                    </div>

                    <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin-bottom: var(--sp-2); text-transform: uppercase; letter-spacing: 0.06em;">Chronological Events</div>
                    <div class="d-flex flex-column gap-1" style="font-family: var(--font-mono); font-size: 11px;">
                        <div style="padding: 5px 10px; border: 1px solid var(--signal-critical); border-left: 3px solid var(--signal-critical); border-radius: 2px; background: var(--bg-critical); color: var(--signal-critical);">
                            login_failed &bull; admin.finance (198.51.100.44)
                        </div>
                        <div style="padding: 5px 10px; border: 1px solid var(--signal-critical); border-left: 3px solid var(--signal-critical); border-radius: 2px; background: var(--bg-critical); color: var(--signal-critical);">
                            login_failed &bull; admin.finance (198.51.100.44)
                        </div>
                        <div style="padding: 5px 10px; border: 1px solid var(--cat-auth); border-left: 3px solid var(--cat-auth); border-radius: 2px; background: var(--signal-info-bg); color: var(--cat-auth);">
                            login_success &bull; admin.finance (COMPROMISED)
                        </div>
                        <div style="padding: 5px 10px; border: 1px solid var(--cat-network); border-left: 3px solid var(--cat-network); border-radius: 2px; background: var(--bg-high); color: var(--cat-network);">
                            data_export &bull; 4.8 GB outbound egress
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2" style="border-top: 1px solid var(--rule-hairline); font-family: var(--font-mono); font-size: var(--text-xs);">
                        <span style="color: var(--ink-muted);">Isolation Forest Score</span>
                        <span style="background: var(--bg-critical); color: var(--signal-critical); border: 1px solid var(--signal-critical); padding: 2px 8px; border-radius: 2px; font-weight: 600;">
                            0.941 / 1.00 &bull; Anomalous
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Capabilities Grid -->
<section class="py-5" id="features">
    <div class="container py-4">
        <div class="mb-5 reveal">
            <span class="section-label">Engineering Capabilities</span>
            <h2 style="font-size: var(--text-xl); font-weight: 600; color: var(--ink-primary); margin-bottom: var(--sp-2);">Built for Incident Responders &amp; Forensic Examiners</h2>
            <p style="color: var(--ink-secondary); font-family: var(--font-mono); font-size: var(--text-sm); max-width: 560px;">
                Designed to solve the cognitive overload of reviewing thousands of disjointed log records during high-stakes security incidents.
            </p>
        </div>

        <div class="row g-3">
            <?php
            $features = [
                ['icon' => 'bi-shield-check',   'num' => '1', 'title' => 'SHA-256 Provenance',    'body' => 'Every imported CSV or JSON log artifact is cryptographically hashed at intake, generating an immutable chain of custody for court admissibility.', 'tag' => 'Non-Repudiation'],
                ['icon' => 'bi-clock-history',  'num' => '2', 'title' => 'Domain Swimlanes',       'body' => 'Consolidates heterogeneous timestamps into chronological swimlanes: Authentication, Network Flows, and Host Operations via vis-timeline.', 'tag' => 'Zero Stacking Clutter'],
                ['icon' => 'bi-diagram-3',      'num' => '3', 'title' => 'Entity Topology',        'body' => 'Automatically converts tabular events into an interactive Cytoscape.js network graph connecting user accounts, internal hosts, and suspect foreign IPs.', 'tag' => 'Concentric Layout'],
                ['icon' => 'bi-robot',          'num' => '4', 'title' => 'Dual-Engine Triage',     'body' => 'Combines explainable deterministic rules (brute-force bursts, off-hours access, shadow copy deletion) with unsupervised Isolation Forest outlier scoring.', 'tag' => 'FastAPI Microservice'],
                ['icon' => 'bi-file-earmark-text','num' => '5', 'title' => 'Court Reports',        'body' => 'One-click printable and exportable incident dossiers with complete end-to-end provenance traces linking original line numbers to final findings.', 'tag' => 'PDF · JSON Export'],
                ['icon' => 'bi-lightning',      'num' => '6', 'title' => 'Dynamic Live Search',    'body' => 'As-you-type search filtering that instantaneously updates both the tabular records and the graphical timeline canvas with zero page reloads.', 'tag' => 'Sub-Millisecond Filter'],
            ];
            foreach ($features as $i => $feat):
            ?>
            <div class="col-md-6 col-lg-4 reveal delay-<?= $i + 1 ?>">
                <div class="feature-card">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi <?= $feat['icon'] ?>" style="font-size: 18px; color: var(--ink-secondary);" aria-hidden="true"></i>
                        <span style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: var(--ink-primary);"><?= $feat['num'] ?>. <?= $feat['title'] ?></span>
                    </div>
                    <p style="color: var(--ink-secondary); font-family: var(--font-mono); font-size: var(--text-sm); line-height: 1.5; margin-bottom: var(--sp-3);">
                        <?= $feat['body'] ?>
                    </p>
                    <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); background: var(--bg-paper); border: 1px solid var(--rule-hairline); padding: 2px 8px; border-radius: 2px;">
                        <?= $feat['tag'] ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA Banner -->
<section style="border-top: 1px solid var(--rule-hairline); border-bottom: 1px solid var(--rule-hairline); background: var(--bg-paper); padding: var(--sp-12) 0;">
    <div class="container text-center py-2 reveal">
        <h2 style="font-size: var(--text-xl); font-weight: 600; color: var(--ink-primary); margin-bottom: var(--sp-2);">Ready to Analyze Evidence?</h2>
        <p style="color: var(--ink-secondary); font-family: var(--font-mono); font-size: var(--text-sm); max-width: 520px; margin: 0 auto var(--sp-4);">
            Test with the free client-side browser playground, or initialize a full workspace with 4 pre-packaged cyber attack evaluation scenarios.
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="/playground" class="btn btn-primary">
                <i class="bi bi-play me-1"></i> Open Playground
            </a>
            <a href="/login" class="btn btn-outline-secondary">
                <i class="bi bi-shield-lock me-1"></i> Enter Investigation Desk
            </a>
            <a href="/logs" class="btn btn-outline-secondary">
                <i class="bi bi-search me-1"></i> Browse SIEM Directory
            </a>
        </div>
    </div>
</section>

<!-- Inquire Section -->
<section class="py-5" id="inquire">
    <div class="container py-4">
        <div class="mb-5 reveal">
            <span class="section-label">Enterprise DFIR &amp; Incident Consultation</span>
            <h2 style="font-size: var(--text-xl); font-weight: 600; color: var(--ink-primary); margin-bottom: var(--sp-2);">Inquire an Investigation or Retain Our Team</h2>
            <p style="color: var(--ink-secondary); font-family: var(--font-mono); font-size: var(--text-sm); max-width: 600px;">
                Facing a suspected security incident, unauthorized data egress, or needing specialized digital forensics expertise? Retain TraceLab's incident response team or deploy our investigation engine within your organization.
            </p>
        </div>

        <div class="row g-4 align-items-start">
            <!-- Engagement Models -->
            <div class="col-lg-6 reveal delay-1">
                <div class="d-flex flex-column gap-3">
                    <?php
                    $engagements = [
                        ['icon' => 'bi-shield-fill-exclamation', 'tag' => 'RAPID RESPONSE SLA',    'title' => '1. Emergency Incident Response & Triage',      'body' => 'Active credential stuffing, abnormal outbound data flows, or lateral movement in progress. Examiners calculate intake SHA-256 fingerprints, reconstruct synchronized swimlanes, and deliver court-admissible dossiers.', 'meta' => '2-Hour Response SLA · Root-Cause Attribution'],
                        ['icon' => 'bi-person-x',                'tag' => 'INSIDER EXFILTRATION',   'title' => '2. Insider Threat & Compromise Audit',          'body' => 'Suspecting unauthorized intellectual property sync, credential sharing, or off-hours privileged command execution. We correlate heterogeneous logs and isolate statistical anomalies.', 'meta' => 'Complete Provenance Trace · Entity Topological Map'],
                        ['icon' => 'bi-hdd-network',             'tag' => 'ON-PREMISES & VPC',      'title' => '3. Enterprise Platform Deployment',             'body' => "Deploy the complete TraceLab forensics suite within your organization's air-gapped datacenter or private cloud VPC. Features continuous syslog daemons, Sigma YAML rule auto-importers, and zero external telemetry leakage.", 'meta' => 'Zero-Trust Air-Gapped · Sigma Rules & TimescaleDB'],
                    ];
                    foreach ($engagements as $eng):
                    ?>
                    <div class="feature-card" style="padding: var(--sp-4);">
                        <div class="d-flex align-items-start gap-3 mb-2">
                            <i class="bi <?= $eng['icon'] ?>" style="font-size: 18px; color: var(--ink-secondary); margin-top: 2px;" aria-hidden="true"></i>
                            <div>
                                <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-muted); display: block; margin-bottom: 2px;"><?= $eng['tag'] ?></span>
                                <span style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: var(--ink-primary);"><?= $eng['title'] ?></span>
                            </div>
                        </div>
                        <p style="color: var(--ink-secondary); font-family: var(--font-mono); font-size: var(--text-sm); line-height: 1.5; margin-bottom: var(--sp-2);">
                            <?= $eng['body'] ?>
                        </p>
                        <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);"><?= $eng['meta'] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Intake Form -->
            <div class="col-lg-6 reveal delay-2">
                <div style="background: var(--bg-sheet); border: 1px solid var(--rule-hairline); border-radius: 2px; padding: var(--sp-6);">
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-4" style="border-bottom: 1px solid var(--rule-hairline);">
                        <div>
                            <span class="section-label" style="margin-bottom: 2px;">Intake Desk</span>
                            <span style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: var(--ink-primary);">Submit Investigation Inquiry</span>
                        </div>
                        <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); border: 1px solid var(--rule-hairline); padding: 2px 8px; border-radius: 2px;">
                            <i class="bi bi-lock me-1"></i>Confidential
                        </span>
                    </div>

                    <!-- Success State -->
                    <div id="inquirySuccessState" style="display: none; text-align: center; padding: var(--sp-6) 0;">
                        <i class="bi bi-check-circle" style="font-size: 2rem; color: var(--signal-low); display: block; margin-bottom: var(--sp-3);"></i>
                        <div style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 600; color: var(--ink-primary); margin-bottom: var(--sp-2);">Inquiry Docket Logged</div>
                        <div id="inquiryRefCode" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); border: 1px solid var(--rule-hairline); padding: 2px 10px; border-radius: 2px; display: inline-block; margin-bottom: var(--sp-3);">#INQ-2026-9481</div>
                        <p style="color: var(--ink-secondary); font-family: var(--font-mono); font-size: var(--text-sm); max-width: 360px; margin: 0 auto;">
                            Your confidential forensic briefing has been queued. A Lead Incident Responder will review the parameters and reach out.
                        </p>
                        <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); margin-top: var(--sp-3);">
                            Emergency Dispatch: <a href="mailto:dspats1975@gmail.com" style="color: var(--signal-info);">dspats1975@gmail.com</a>
                        </div>
                    </div>

                    <!-- Intake Form -->
                    <form id="inquiryForm" onsubmit="handleInquirySubmit(event)" autocomplete="off">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="inq_company" class="form-label-auth" style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); display: block; margin-bottom: 4px;">
                                    Organization <span style="color: var(--signal-critical);">*</span>
                                </label>
                                <input type="text" class="form-control" id="inq_company" placeholder="Acme Financial Technologies" required>
                            </div>
                            <div class="col-md-6">
                                <label for="inq_email" class="form-label-auth" style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); display: block; margin-bottom: 4px;">
                                    Work Email <span style="color: var(--signal-critical);">*</span>
                                </label>
                                <input type="email" class="form-control" id="inq_email" placeholder="ciso@organization.com" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="inq_urgency" style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); display: block; margin-bottom: 4px;">
                                Urgency &amp; Objective <span style="color: var(--signal-critical);">*</span>
                            </label>
                            <select class="form-select" id="inq_urgency" required>
                                <option value="" disabled selected>Select urgency level...</option>
                                <option value="critical">Critical: Active Incursion / Data Breach</option>
                                <option value="insider">Urgent: Suspected Insider Threat / Account Compromise</option>
                                <option value="audit">Forensic Audit: Retrospective Post-Mortem</option>
                                <option value="enterprise">Enterprise Deployment: On-Premises Architecture</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); display: block; margin-bottom: var(--sp-2);">
                                Evidence / Log Sources
                            </span>
                            <div class="d-flex flex-wrap gap-2" style="font-family: var(--font-mono); font-size: var(--text-xs);">
                                <?php foreach ([['windows','Windows Event Logs'],['firewall','Perimeter Firewalls / VPN'],['linux','Linux SSH / Syslog'],['cloud','Cloud Audit (AWS/GCP/Azure)'],['web','Web Application Feeds']] as $val => $src): ?>
                                <label style="display: inline-flex; align-items: center; gap: 4px; cursor: pointer; background: var(--bg-paper); border: 1px solid var(--rule-hairline); padding: 3px 8px; border-radius: 2px; color: var(--ink-secondary);">
                                    <input type="checkbox" name="sources[]" value="<?= $src[0] ?>" style="margin: 0;"> <?= $src[1] ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="inq_details" style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); display: block; margin-bottom: 4px;">
                                Incident Scope &amp; Brief Description
                            </label>
                            <textarea class="form-control" id="inq_details" rows="3" placeholder="Brief outline of observed anomalies, affected systems, or investigative goals..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Transmit Confidential Inquiry <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                        <div class="d-flex justify-content-between mt-2" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
                            <span><i class="bi bi-shield me-1"></i>Strict NDA Protocol</span>
                            <span>Emergency: <a href="mailto:dspats1975@gmail.com" style="color: var(--signal-info);">dspats1975@gmail.com</a></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Trust Badges -->
        <div class="row g-3 mt-4 pt-4 text-center" style="border-top: 1px solid var(--rule-hairline); font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">
            <div class="col-md-3 col-6"><i class="bi bi-shield-lock me-1"></i>End-to-End Cryptographic Custody</div>
            <div class="col-md-3 col-6"><i class="bi bi-lightning me-1"></i>2-Hour Emergency Response SLA</div>
            <div class="col-md-3 col-6"><i class="bi bi-file-earmark-check me-1"></i>Court-Admissible Forensic Dossiers</div>
            <div class="col-md-3 col-6"><i class="bi bi-hdd-network me-1"></i>Zero-Knowledge On-Premises Ready</div>
        </div>
    </div>
</section>

<script>
function handleInquirySubmit(event) {
    event.preventDefault();
    const company = document.getElementById('inq_company').value;
    const email   = document.getElementById('inq_email').value;
    const urgency = document.getElementById('inq_urgency').value;
    const details = document.getElementById('inq_details').value;
    const sources = Array.from(document.querySelectorAll('input[name="sources[]"]:checked')).map(cb => cb.value).join(', ');

    const randCode = Math.floor(1000 + Math.random() * 9000);
    const docketId = '#INQ-2026-' + randCode;

    const refCodeEl = document.getElementById('inquiryRefCode');
    const form      = document.getElementById('inquiryForm');
    const success   = document.getElementById('inquirySuccessState');

    if (refCodeEl) refCodeEl.innerText = docketId;
    if (form)      form.style.display  = 'none';
    if (success)   success.style.display = 'block';

    const subject = encodeURIComponent('[' + docketId + '] Investigation Inquiry: ' + company + ' (' + urgency + ')');
    const body    = encodeURIComponent(
        'INCIDENT INQUIRY BRIEF:\n' +
        '----------------------------------------\n' +
        'Docket Code: ' + docketId + '\n' +
        'Organization: ' + company + '\n' +
        'Contact Email: ' + email + '\n' +
        'Urgency Level: ' + urgency + '\n' +
        'Evidence Sources: ' + (sources || 'Not specified') + '\n\n' +
        'Incident Summary:\n' + details + '\n' +
        '----------------------------------------\n' +
        'Transmitted via TraceLab Emergency Incident Desk'
    );

    setTimeout(() => {
        window.location.href = 'mailto:dspats1975@gmail.com?subject=' + subject + '&body=' + body;
    }, 1200);
}
</script>