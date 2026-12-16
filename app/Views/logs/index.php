<div class="container" style="padding: var(--sp-12) 0;">
    <div class="text-center" style="margin-bottom: var(--sp-8);">
        <span style="display: inline-block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: var(--signal-info); border: 1px solid var(--tint-info-border); background: var(--signal-info-bg); padding: 3px 10px; border-radius: 2px; margin-bottom: var(--sp-3);">Log format directory</span>
        <h1 style="font-size: var(--text-2xl); font-weight: 600; margin-bottom: var(--sp-2);">Log format &amp; triage guides</h1>
        <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); max-width: 650px; margin: 0 auto;">
            Format breakdowns and forensic timeline patterns for major OS, firewall, and authentication server logs.
        </p>
    </div>

    <div class="row g-3">
        <?php
        $guideCards = [
            [
                'tag' => 'Windows Security', 'tag_bg' => 'var(--signal-info-bg)', 'tag_fg' => 'var(--signal-info)', 'tag_bd' => 'var(--tint-info-border)',
                'meta' => 'Event ID 4624 / 4625',
                'title' => 'Windows logon &amp; Kerberos analyzer',
                'href' => '/logs/windows-event-4624-logon-analyzer',
                'body' => 'Analyze Windows Event ID 4624 (successful logon) and 4625 (failed logon). Spot pass-the-hash, Kerberoasting, and abnormal off-hours interactive logons.',
                'vector' => 'Credential stuffing',
            ],
            [
                'tag' => 'Perimeter Firewall', 'tag_bg' => 'var(--bg-medium)', 'tag_fg' => 'var(--signal-medium)', 'tag_bd' => 'var(--tint-medium-border)',
                'meta' => 'Traffic &amp; threat logs',
                'title' => 'Palo Alto egress &amp; exfiltration visualizer',
                'href' => '/logs/palo-alto-traffic-exfiltration-timeline',
                'body' => 'Parse PAN-OS traffic and threat logs. Timeline anomalous outbound flows, DNS tunneling, and lateral subnet scans.',
                'vector' => 'Data exfiltration',
            ],
            [
                'tag' => 'Linux auth.log', 'tag_bg' => 'var(--bg-critical)', 'tag_fg' => 'var(--signal-critical)', 'tag_bd' => 'var(--tint-critical-border)',
                'meta' => 'sshd &amp; PAM sessions',
                'title' => 'SSH authentication &amp; brute-force triage',
                'href' => '/logs/ssh-auth-log-brute-force-visualizer',
                'body' => 'Standardize /var/log/auth.log records. Reconstruct SSH burst attempts, detect password sprays, and alert on sudo escalations.',
                'vector' => 'SSH password spray',
            ],
            [
                'tag' => 'Web server access', 'tag_bg' => 'var(--bg-paper)', 'tag_fg' => 'var(--ink-secondary)', 'tag_bd' => 'var(--rule-hairline)',
                'meta' => 'Combined log format',
                'title' => 'Apache &amp; Nginx access log analyzer',
                'href' => '/logs/apache-access-log-analyzer',
                'body' => 'Timeline directory fuzzing, SQL injection probes, and web shell execution trails from Combined Access Logs.',
                'vector' => 'Web reconnaissance',
            ],
        ];
        foreach ($guideCards as $card):
        ?>
        <div class="col-md-6">
            <div class="card h-100" style="padding: var(--sp-4);">
                <div class="d-flex justify-content-between align-items-start gap-2" style="margin-bottom: var(--sp-2);">
                    <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: <?= $card['tag_fg'] ?>; background: <?= $card['tag_bg'] ?>; border: 1px solid <?= $card['tag_bd'] ?>; padding: 2px 8px; border-radius: 2px;"><?= $card['tag'] ?></span>
                    <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); white-space: nowrap;"><?= $card['meta'] ?></span>
                </div>
                <h4 style="font-size: var(--text-base); font-weight: 600; margin-bottom: var(--sp-2);">
                    <a href="<?= $card['href'] ?>" style="color: var(--ink-primary); text-decoration: none;"><?= $card['title'] ?></a>
                </h4>
                <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); line-height: 1.6; margin-bottom: var(--sp-3); flex: 1;">
                    <?= $card['body'] ?>
                </p>
                <div class="d-flex justify-content-between align-items-center pt-3" style="border-top: 1px solid var(--rule-hairline); font-family: var(--font-mono); font-size: var(--text-xs);">
                    <span style="color: var(--ink-muted);">Attack vector: <?= $card['vector'] ?></span>
                    <a href="<?= $card['href'] ?>" style="color: var(--signal-info); text-decoration: none; font-weight: 600;">Read guide &rarr;</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>