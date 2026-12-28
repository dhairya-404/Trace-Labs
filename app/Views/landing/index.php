<!-- Hero Section -->
<section class="hero-vanta-wrapper py-5">
    <div id="vantaHeroBg" class="hero-vanta-canvas" aria-hidden="true"></div>
    <div class="container py-3 hero-vanta-content">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <p class="font-mono small text-uppercase mb-2 anim-hero-badge" style="color: var(--accent-primary);">Digital Forensics &amp; Incident Triage</p>
                <h1 class="h1 fw-bold text-light mb-3 anim-hero-title" style="letter-spacing: -0.02em;">
                    A Focused Detective's Desk for Digital Activity Logs
                </h1>
                <p class="text-secondary mb-4 anim-hero-sub" style="max-width: 580px;">
                    Ingest heterogeneous server, authentication, and firewall logs. Compute SHA-256 file fingerprints, reconstruct chronological timelines, map entity relationships, and triage threats with explainable rules and anomaly scores.
                </p>

                <div class="d-flex align-items-center gap-2 flex-wrap mb-4 anim-hero-cta">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="<?= \Tracelabs\Services\RoleProfile::home($_SESSION['user_role'] ?? null) ?>" class="btn btn-primary px-4">
                            <i class="bi bi-folder2-open me-1" aria-hidden="true"></i> Open Investigation Desk
                        </a>
                    <?php else: ?>
                        <a href="/login" class="btn btn-primary px-4">
                            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Sign In to Desk
                        </a>
                        <a href="/register" class="btn btn-outline-secondary px-4">
                            Create Account
                        </a>
                    <?php endif; ?>
                    <a href="/playground" class="btn btn-outline-secondary px-3">
                        <i class="bi bi-play-circle me-1" aria-hidden="true"></i> Client-Side Playground
                    </a>
                    <a href="/inquire" class="btn btn-outline-secondary px-3">Request an Investigation</a>
                </div>

                <div class="d-flex flex-wrap gap-4 pt-3 border-top small text-secondary anim-hero-bullets" style="border-color: var(--border-color) !important;">
                    <span><i class="bi bi-check2 text-success me-1" aria-hidden="true"></i>SHA-256 Fingerprinting</span>
                    <span><i class="bi bi-check2 text-success me-1" aria-hidden="true"></i>Timeline Swimlanes</span>
                    <span><i class="bi bi-check2 text-success me-1" aria-hidden="true"></i>Optional Isolation Forest</span>
                </div>
            </div>

            <div class="col-lg-5">
                <!-- Incident Triage Preview Card -->
                <div class="card p-3 shadow-md anim-hero-mockup tl-scan-card tl-spotlight">
                    <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom font-mono small">
                        <span class="text-danger fw-semibold d-inline-flex align-items-center gap-2"><span class="tl-live-dot" aria-hidden="true"></span>SAMPLE INVESTIGATION</span>
                        <span class="tl-badge tl-badge-critical">SIMULATED BREACH</span>
                    </div>

                    <div class="mb-3">
                        <div class="form-label-mono mb-1">Example fingerprint (empty-input SHA-256)</div>
                        <div class="tl-hash-box text-truncate">
                            <i class="bi bi-fingerprint me-1" aria-hidden="true"></i>e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855
                        </div>
                    </div>

                    <div class="tl-surface-subtle p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center small font-mono text-secondary mb-2" style="font-size: 0.72rem;">
                            <span>CHRONOLOGICAL SWIMLANES</span>
                            <span class="text-warning">Sat 7 Nov 02:14 UTC</span>
                        </div>
                        <div class="d-flex flex-column gap-2 font-mono" style="font-size: 0.74rem;">
                            <div class="tl-callout tl-callout-danger py-2 px-2 align-items-center swimlane-anim-1">
                                <i class="bi bi-x-octagon-fill text-danger" aria-hidden="true"></i>
                                <span><strong>login_failed</strong> &bull; admin.finance (198.51.100.44)</span>
                            </div>
                            <div class="tl-callout tl-callout-danger py-2 px-2 align-items-center swimlane-anim-2">
                                <i class="bi bi-x-octagon-fill text-danger" aria-hidden="true"></i>
                                <span><strong>login_failed</strong> &bull; admin.finance (198.51.100.44)</span>
                            </div>
                            <div class="tl-callout tl-callout-info py-2 px-2 align-items-center swimlane-anim-3">
                                <i class="bi bi-shield-lock-fill text-info" aria-hidden="true"></i>
                                <span><strong class="text-info">login_success</strong> &bull; admin.finance (COMPROMISED)</span>
                            </div>
                            <div class="tl-callout tl-callout-suspicious py-2 px-2 align-items-center swimlane-anim-4">
                                <i class="bi bi-arrow-up-right-circle-fill text-suspicious" aria-hidden="true"></i>
                                <span><strong class="text-suspicious">data_export</strong> &bull; 4.8 GB outbound egress</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center font-mono small text-secondary">
                        <span>Example triage result</span>
                        <span class="tl-badge tl-badge-critical">REVIEW SUGGESTED</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Forensic Architecture & Capabilities -->
<section class="py-5" id="features">
    <div class="container py-3">
        <div class="row align-items-end g-3 mb-4">
            <div class="col-lg-7">
                <span class="tl-eyebrow">Engineering Architecture</span>
                <h2 class="h3 fw-bold mb-1">Purpose-Built Forensic Investigation Pipeline</h2>
                <p class="text-secondary small mb-0" style="max-width: 58ch;">
                    Evidence intake fingerprints source files, then normalizes supported records for timeline reconstruction, entity correlation and reviewable reports.
                </p>
            </div>
            <div class="col-lg-5 text-lg-end">
                <a href="/playground" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-terminal" aria-hidden="true"></i> Inspect Parser in Playground
                </a>
            </div>
        </div>

        <!-- 3-Stage Pipeline Strip -->
        <div class="tl-pipeline-strip mb-5 tl-reveal">
            <div class="tl-pipeline-stage">
                <div class="font-mono small text-info fw-semibold mb-1">01 &bull; INTAKE</div>
                <div class="fw-semibold small mb-1">Hash &amp; Normalize</div>
                <div class="text-secondary small">SHA-256 digest computed at upload; CSV/JSON timestamps and entities standardized.</div>
            </div>
            <div class="tl-pipeline-stage">
                <div class="font-mono small text-info fw-semibold mb-1">02 &bull; CORRELATE</div>
                <div class="fw-semibold small mb-1">Timeline &amp; Topology</div>
                <div class="text-secondary small">Synchronize domain swimlanes and map account-to-IP-to-host relationships.</div>
            </div>
            <div class="tl-pipeline-stage">
                <div class="font-mono small text-info fw-semibold mb-1">03 &bull; TRIAGE</div>
                <div class="fw-semibold small mb-1">Detect &amp; Export</div>
                <div class="text-secondary small">Review rule matches and anomaly scores. Print a PDF or download a JSON dossier.</div>
            </div>
        </div>

        <!-- 2-Column Editorial Specification Matrix -->
        <div class="row g-4">
            <div class="col-lg-6 tl-reveal" data-delay="1">
                <div class="tl-spec-group">
                    <div class="form-label-mono mb-2">Evidence &amp; Correlation</div>

                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-fingerprint"></i></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">SHA-256 Provenance</h3>
                                <span class="tl-badge">Non-Repudiation</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Every imported CSV or JSON log artifact is hashed at the intake boundary, binding normalized events and findings back to the original file and line number.
                            </p>
                        </div>
                    </div>

                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-clock-history"></i></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">Domain Swimlanes</h3>
                                <span class="tl-badge">vis-timeline</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Consolidates heterogeneous timestamps into synchronized Authentication, Network, and Host &amp; File swimlanes with zoom and window presets.
                            </p>
                        </div>
                    </div>

                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">Entity Topology</h3>
                                <span class="tl-badge">Cytoscape.js</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Converts tabular events into an interactive network graph linking user accounts, internal endpoints, and external IP addresses with an entity inspector.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 tl-reveal" data-delay="2">
                <div class="tl-spec-group">
                    <div class="form-label-mono mb-2">Detection &amp; Reporting</div>

                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-shield-exclamation"></i></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">Dual-Engine Triage</h3>
                                <span class="tl-badge">Rules + ML</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Rules flag patterns such as repeated login failures. The scoring panel identifies whether contextual Isolation Forest or a heuristic fallback ran.
                            </p>
                        </div>
                    </div>

                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-search"></i></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">Dynamic Live Search</h3>
                                <span class="tl-badge">Instant Filter</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Real-time filtering by account, IP address, device, or action simultaneously updates both the event table and the timeline canvas without page reloads.
                            </p>
                        </div>
                    </div>

                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">Review-Ready Reports</h3>
                                <span class="tl-badge">PDF &bull; JSON</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Generates printable incident dossiers and structured JSON exports containing SHA-256 manifests and end-to-end provenance traces.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Banner -->
<section class="py-5 border-top border-bottom" style="background-color: var(--bg-surface-subtle);">
    <div class="container text-center py-3">
        <h2 class="h4 fw-bold mb-2">Ready to Analyze Evidence?</h2>
        <p class="text-secondary small mb-4 mx-auto" style="max-width: 560px;">
            Test log normalization and SHA-256 hashing in the browser playground, or sign in to open an isolated investigation workspace.
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?= \Tracelabs\Services\RoleProfile::home($_SESSION['user_role'] ?? null) ?>" class="btn btn-primary px-4">
                    <i class="bi bi-folder2-open" aria-hidden="true"></i> Open Investigation Desk
                </a>
            <?php else: ?>
                <a href="/login" class="btn btn-primary px-4">
                    <i class="bi bi-shield-lock" aria-hidden="true"></i> Enter Investigation Desk
                </a>
            <?php endif; ?>
            <a href="/playground" class="btn btn-outline-secondary px-3">
                <i class="bi bi-play-circle" aria-hidden="true"></i> Open Log Playground
            </a>
            <a href="/logs" class="btn btn-outline-secondary px-3">
                <i class="bi bi-book" aria-hidden="true"></i> SIEM Format Directory
            </a>
        </div>
    </div>
</section>

<!-- Investigation Inquiry -->
<section class="py-5" id="inquire">
    <div class="container py-3">
        <div class="row g-4 align-items-start">
            <!-- Left Column: Engagement Scopes (Restrained Editorial List) -->
            <div class="col-lg-6">
                <span class="tl-eyebrow">DFIR Consultation</span>
                <h2 class="h3 fw-bold mb-2">Request an Investigation</h2>
                <p class="text-secondary small mb-4">
                    Facing a suspected security incident, unauthorized data egress, or need specialized log correlation? Start with a brief inquiry.
                </p>

                <div class="tl-spec-group">
                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-shield-exclamation"></i></div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">Emergency Incident Response &amp; Triage</h3>
                                <span class="tl-badge">Priority intake</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Intake SHA-256 fingerprinting, synchronized timeline reconstruction, and structured dossiers for active credential stuffing or lateral movement.
                            </p>
                        </div>
                    </div>

                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-person-badge"></i></div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">Insider Threat &amp; Compromise Audit</h3>
                                <span class="tl-badge">Provenance Trace</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Correlate Windows Event, SSH, firewall, and cloud audit logs to isolate off-hours access and anomalous outbound transfers.
                            </p>
                        </div>
                    </div>

                    <div class="tl-spec-item">
                        <div class="tl-spec-icon" aria-hidden="true"><i class="bi bi-hdd-network"></i></div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">On-Premises &amp; Isolated Deployment</h3>
                                <span class="tl-badge">Self-Hosted</span>
                            </div>
                            <p class="text-secondary small mb-0">
                                Deploy TraceLab within private networks with isolated analyst workspaces and a deployment configuration to be agreed with the operator.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Public intake has its own spacious form; keep this anchor as an invitation. -->
            <div class="col-lg-6">
                <div class="card p-4 p-lg-5 h-100">
                    <span class="tl-eyebrow">Start here</span>
                    <h3 class="h4 fw-bold mb-3">Start your investigation request</h3>
                    <p class="text-secondary mb-4">Tell us your objective, available log sources and a brief non-sensitive description. You do not need an account to send an inquiry.</p>
                    <div class="tl-callout tl-callout-info align-items-start gap-2 mb-4">
                        <i class="bi bi-info-circle text-info" aria-hidden="true"></i>
                        <p class="small mb-0">Keep raw evidence, passwords and personal information out of the request. A docket reference will be issued after submission.</p>
                    </div>
                    <a class="btn btn-primary align-self-start px-4 py-3" href="/inquire">
                        Request an Investigation <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                    <a class="small text-secondary mt-3 align-self-start" href="/#privacy">Privacy &amp; service information</a>
                </div>
            </div>
        </div>

        <!-- Trust & Assurance Badges Below Engagement Models -->
        <div class="row g-3 mt-4 pt-4 border-top border-secondary border-opacity-25 text-center font-mono small text-secondary">
            <div class="col-md-3 col-6">
                <i class="bi bi-shield-lock-fill text-info me-1"></i> File fingerprints at intake
            </div>
            <div class="col-md-3 col-6">
                <i class="bi bi-lightning-charge-fill text-danger me-1"></i> Priority Triage Requests
            </div>
            <div class="col-md-3 col-6">
                <i class="bi bi-file-earmark-check-fill text-success me-1"></i> Reviewable Forensic Dossiers
            </div>
            <div class="col-md-3 col-6">
                <i class="bi bi-hdd-network-fill text-warning me-1"></i> Isolated Workspace Design
            </div>
        </div>
    </div>
</section>

<section class="container py-4" id="privacy">
    <div class="card p-4">
        <h2 class="h5 fw-semibold">Privacy &amp; service information</h2>
        <p class="text-secondary small">TraceLab is a forensic investigation project. The inquiry form stores your organization, contact email, selected objective and brief description in the application database for authorized intake review. Do not submit raw evidence, credentials, personal or confidential incident details via this public form. Use synthetic data for demonstrations.</p>
        <p class="text-secondary small">The playground processes text in your browser. The signed-in workspace stores parsed records and file fingerprints. Keep the original files separately. If the operator enables a scoring service, it receives event IDs, times, actions, statuses and per-batch codes for accounts and addresses. An inquiry is reviewed to determine the appropriate next steps. Assigned work may include a case brief. Agree on confidentiality, retention and response times before sharing information.</p>
        <p class="text-secondary small mb-0">For sign-in or account recovery assistance, select Account access / password recovery help in the <a href="/inquire?help=access">inquiry form</a>. Never share a password. Automated reset email is not configured.</p>
    </div>
</section>
