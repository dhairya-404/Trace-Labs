<div class="container" style="padding: var(--sp-8) 0;">
    <!-- Breadcrumbs -->
    <nav aria-label="breadcrumb" style="margin-bottom: var(--sp-4); font-family: var(--font-mono); font-size: var(--text-xs);">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="/" style="color: var(--ink-muted); text-decoration: none;">Home</a></li>
            <li class="breadcrumb-item"><a href="/logs" style="color: var(--ink-muted); text-decoration: none;">Directory</a></li>
            <li class="breadcrumb-item active" style="color: var(--ink-secondary);"><?= \Tracelabs\Core\View::escape($article['title']) ?></li>
        </ol>
    </nav>

    <div class="row g-5">
        <!-- Main Article Content -->
        <div class="col-lg-8">
            <span style="display: inline-flex; align-items: center; gap: 6px; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: var(--signal-info); background: var(--signal-info-bg); border: 1px solid var(--tint-info-border); padding: 3px 10px; border-radius: 2px; margin-bottom: var(--sp-3);">
                <i class="bi bi-shield-check"></i> <?= \Tracelabs\Core\View::escape($article['category']) ?>
            </span>

            <h1 style="font-size: var(--text-2xl); font-weight: 600; margin-bottom: var(--sp-2);"><?= \Tracelabs\Core\View::escape($article['title']) ?></h1>
            <p style="font-size: var(--text-base); color: var(--ink-secondary); margin-bottom: var(--sp-4);"><?= \Tracelabs\Core\View::escape($article['description']) ?></p>

            <div style="background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px; padding: var(--sp-3) var(--sp-4); margin-bottom: var(--sp-4);">
                <div style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-muted); margin-bottom: var(--sp-1);">Schema header &amp; canonical fields</div>
                <code style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--signal-info); word-break: break-word;"><?= \Tracelabs\Core\View::escape($article['schema']) ?></code>
            </div>

            <!-- Deep Technical Analysis -->
            <h3 style="font-size: var(--text-base); font-weight: 600; border-bottom: 1px solid var(--rule-hairline); padding-bottom: var(--sp-2); margin: var(--sp-6) 0 var(--sp-3);">1. Log anatomy &amp; key threat fields</h3>
            <div style="font-size: var(--text-sm); color: var(--ink-secondary); line-height: 1.75;">
                <?= $article['anatomy'] ?>
            </div>

            <!-- Sample Attack Snippet -->
            <h3 style="font-size: var(--text-base); font-weight: 600; border-bottom: 1px solid var(--rule-hairline); padding-bottom: var(--sp-2); margin: var(--sp-6) 0 var(--sp-3);">2. Raw log snippet</h3>
            <div style="background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px; padding: var(--sp-3) var(--sp-4);">
                <pre style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-primary); margin: 0; overflow-x: auto; line-height: 1.7;"><?= \Tracelabs\Core\View::escape($article['sample_snippet']) ?></pre>
            </div>

            <!-- Timeline Reconstruction Pattern -->
            <h3 style="font-size: var(--text-base); font-weight: 600; border-bottom: 1px solid var(--rule-hairline); padding-bottom: var(--sp-2); margin: var(--sp-6) 0 var(--sp-3);">3. How TraceLab visualizes this</h3>
            <p style="font-size: var(--text-sm); color: var(--ink-secondary); line-height: 1.75;">
                Ingested records receive a calculated <strong style="color: var(--ink-primary);">SHA-256 fingerprint</strong> for chain-of-custody. Events are mapped into the <strong style="color: var(--ink-primary);"><?= \Tracelabs\Core\View::escape($article['target_swimlane']) ?></strong> swimlane on the timeline, while accounts and source IPs are linked on the <strong style="color: var(--ink-primary);">entity graph</strong>.
            </p>

            <!-- CTA Card -->
            <div class="card my-5" style="padding: var(--sp-4); background: var(--bg-paper);">
                <h4 style="font-size: var(--text-base); font-weight: 600; margin-bottom: var(--sp-2);">Test this format in the playground</h4>
                <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); margin-bottom: var(--sp-3);">
                    Paste the snippet into the client-side playground for real-time SHA-256 fingerprinting and timeline swimlanes.
                </p>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="/playground" class="btn btn-primary px-3">
                        <i class="bi bi-play-circle me-1"></i> Open playground
                    </a>
                    <a href="/login" class="btn btn-outline-secondary px-3">
                        Full workspace &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Sidebar -->
        <div class="col-lg-4">
            <div class="card" style="padding: var(--sp-4); margin-bottom: var(--sp-3);">
                <h5 style="font-size: var(--text-sm); font-weight: 600; border-bottom: 1px solid var(--rule-hairline); padding-bottom: var(--sp-2); margin-bottom: var(--sp-3);">Quick facts</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-secondary);">
                    <li><strong style="color: var(--ink-primary);">Source:</strong> <?= \Tracelabs\Core\View::escape($article['source']) ?></li>
                    <li><strong style="color: var(--ink-primary);">Format:</strong> <?= \Tracelabs\Core\View::escape($article['format']) ?></li>
                    <li><strong style="color: var(--ink-primary);">Swimlane:</strong> <?= \Tracelabs\Core\View::escape($article['target_swimlane']) ?></li>
                    <li><strong style="color: var(--ink-primary);">Triage rule:</strong> <?= \Tracelabs\Core\View::escape($article['triage_rule']) ?></li>
                    <li><strong style="color: var(--ink-primary);">ML metric:</strong> Volumetric + time outlier</li>
                </ul>
            </div>

            <div class="card" style="padding: var(--sp-4);">
                <h5 style="font-size: var(--text-sm); font-weight: 600; border-bottom: 1px solid var(--rule-hairline); padding-bottom: var(--sp-2); margin-bottom: var(--sp-3);">More guides</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0" style="font-family: var(--font-mono); font-size: var(--text-xs);">
                    <li><a href="/logs/windows-event-4624-logon-analyzer" style="color: var(--signal-info); text-decoration: none;">Windows Event 4624/4625 &rarr;</a></li>
                    <li><a href="/logs/palo-alto-traffic-exfiltration-timeline" style="color: var(--signal-medium); text-decoration: none;">Palo Alto egress &rarr;</a></li>
                    <li><a href="/logs/ssh-auth-log-brute-force-visualizer" style="color: var(--signal-critical); text-decoration: none;">Linux SSH brute-force &rarr;</a></li>
                    <li><a href="/logs/apache-access-log-analyzer" style="color: var(--signal-info); text-decoration: none;">Apache &amp; Nginx access logs &rarr;</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>