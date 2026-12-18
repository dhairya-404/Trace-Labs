<div class="container py-5">
    <div class="text-center mb-5">
        <span class="tl-badge tl-badge-info mb-3">SIEM Format Directory</span>
        <h1 class="h2 fw-bold mb-2">Log Format &amp; Triage Guides</h1>
        <p class="text-secondary mx-auto mb-0" style="max-width: 620px;">
            Format breakdowns and forensic timeline patterns for major OS, firewall, and authentication server logs.
        </p>
    </div>

    <div class="row g-3">
        <?php
        $guideCards = [
            [
                'badge_cls' => 'tl-badge-info',
                'tag' => 'Windows Security',
                'meta' => 'Event ID 4624 / 4625',
                'title' => 'Windows logon &amp; Kerberos analyzer',
                'href' => '/logs/windows-event-4624-logon-analyzer',
                'body' => 'Analyze Windows Event ID 4624 (successful logon) and 4625 (failed logon). Spot pass-the-hash, Kerberoasting, and abnormal off-hours interactive logons.',
                'vector' => 'Credential stuffing',
            ],
            [
                'badge_cls' => 'tl-badge-warning',
                'tag' => 'Perimeter Firewall',
                'meta' => 'Traffic &amp; threat logs',
                'title' => 'Palo Alto egress &amp; exfiltration visualizer',
                'href' => '/logs/palo-alto-traffic-exfiltration-timeline',
                'body' => 'Parse PAN-OS traffic and threat logs. Timeline anomalous outbound flows, DNS tunneling, and lateral subnet scans.',
                'vector' => 'Data exfiltration',
            ],
            [
                'badge_cls' => 'tl-badge-critical',
                'tag' => 'Linux auth.log',
                'meta' => 'sshd &amp; PAM sessions',
                'title' => 'SSH authentication &amp; brute-force triage',
                'href' => '/logs/ssh-auth-log-brute-force-visualizer',
                'body' => 'Standardize /var/log/auth.log records. Reconstruct SSH burst attempts, detect password sprays, and alert on sudo escalations.',
                'vector' => 'SSH password spray',
            ],
            [
                'badge_cls' => '',
                'tag' => 'Web server access',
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
            <div class="feature-card d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="tl-badge <?= $card['badge_cls'] ?>"><?= $card['tag'] ?></span>
                    <span class="font-mono small text-muted"><?= $card['meta'] ?></span>
                </div>
                <h2 class="h5 fw-semibold mb-2">
                    <a href="<?= $card['href'] ?>" class="text-decoration-none text-light"><?= $card['title'] ?></a>
                </h2>
                <p class="small text-secondary mb-3 flex-grow-1"><?= $card['body'] ?></p>
                <div class="d-flex justify-content-between align-items-center pt-3 border-top font-mono small">
                    <span class="text-muted">Vector: <?= $card['vector'] ?></span>
                    <a href="<?= $card['href'] ?>" class="text-decoration-none fw-semibold">Read guide &rarr;</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
