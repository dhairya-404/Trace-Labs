<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3 font-mono small">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="/" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item"><a href="/logs" class="text-decoration-none">SIEM Directory</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= \Tracelabs\Core\View::escape($article['title']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <span class="tl-badge tl-badge-info mb-3">
                <i class="bi bi-shield-check" aria-hidden="true"></i><?= \Tracelabs\Core\View::escape($article['category']) ?>
            </span>

            <h1 class="h2 fw-bold mb-2"><?= \Tracelabs\Core\View::escape($article['title']) ?></h1>
            <p class="text-secondary mb-4"><?= \Tracelabs\Core\View::escape($article['description']) ?></p>

            <div class="tl-surface-subtle p-3 mb-4">
                <div class="form-label-mono">Schema Header &amp; Canonical Fields</div>
                <code class="small text-info text-break"><?= \Tracelabs\Core\View::escape($article['schema']) ?></code>
            </div>

            <h2 class="h5 fw-semibold border-bottom pb-2 mt-4 mb-3">1. Log Anatomy &amp; Key Threat Fields</h2>
            <div class="small text-secondary" style="line-height: 1.75;">
                <?= $article['anatomy'] ?>
            </div>

            <h2 class="h5 fw-semibold border-bottom pb-2 mt-4 mb-3">2. Raw Log Snippet</h2>
            <div class="tl-surface-subtle p-3 mb-4">
                <pre class="small mb-0" style="overflow-x: auto; line-height: 1.7;"><?= \Tracelabs\Core\View::escape($article['sample_snippet']) ?></pre>
            </div>

            <h2 class="h5 fw-semibold border-bottom pb-2 mt-4 mb-3">3. How TraceLab Visualizes This</h2>
            <p class="small text-secondary" style="line-height: 1.75;">
                Ingested records receive a calculated <strong class="text-light">SHA-256 fingerprint</strong> for chain-of-custody. Events are mapped into the <strong class="text-light"><?= \Tracelabs\Core\View::escape($article['target_swimlane']) ?></strong> swimlane on the timeline, while accounts and source IPs are linked on the <strong class="text-light">entity graph</strong>.
            </p>

            <div class="card p-4 my-4">
                <h3 class="h6 fw-semibold mb-2">Test this format in the playground</h3>
                <p class="small text-secondary mb-3">
                    Open the snippet directly in the client-side playground for real-time SHA-256 fingerprinting and timeline swimlanes.
                </p>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="/playground?sample=<?= rawurlencode($article['slug']) ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-play-circle" aria-hidden="true"></i> Open Playground
                    </a>
                    <a href="/login" class="btn btn-outline-secondary btn-sm">
                        Full Workspace &rarr;
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-3 mb-3">
                <h2 class="h6 fw-semibold border-bottom pb-2 mb-3">Quick Facts</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0 font-mono small text-secondary">
                    <li><strong class="text-light">Source:</strong> <?= \Tracelabs\Core\View::escape($article['source']) ?></li>
                    <li><strong class="text-light">Format:</strong> <?= \Tracelabs\Core\View::escape($article['format']) ?></li>
                    <li><strong class="text-light">Swimlane:</strong> <?= \Tracelabs\Core\View::escape($article['target_swimlane']) ?></li>
                    <li><strong class="text-light">Triage rule:</strong> <?= \Tracelabs\Core\View::escape($article['triage_rule']) ?></li>
                    <li><strong class="text-light">Scoring:</strong> See the recorded method in Detections</li>
                </ul>
            </div>

            <div class="card p-3">
                <h2 class="h6 fw-semibold border-bottom pb-2 mb-3">More Guides</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0 font-mono small">
                    <li><a href="/logs/windows-event-4624-logon-analyzer" class="text-decoration-none">Windows Event 4624/4625 &rarr;</a></li>
                    <li><a href="/logs/palo-alto-traffic-exfiltration-timeline" class="text-decoration-none">Palo Alto egress &rarr;</a></li>
                    <li><a href="/logs/ssh-auth-log-brute-force-visualizer" class="text-decoration-none">Linux SSH brute-force &rarr;</a></li>
                    <li><a href="/logs/apache-access-log-analyzer" class="text-decoration-none">Apache &amp; Nginx access logs &rarr;</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>
