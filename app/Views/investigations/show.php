<?php
// Compute IP & Anomaly aggregations from real events and findings for the Splunk 4-Part Workbench
$ipStats = [];
$flaggedEventIds = [];
foreach ($findings as $f) {
    $flaggedEventIds[(int)$f['event_id']] = $f;
}
foreach ($events as $ev) {
    $ip = (string)($ev['ip_address'] ?? '0.0.0.0');
    if (!isset($ipStats[$ip])) {
        $ipStats[$ip] = ['ip' => $ip, 'count' => 0, 'flagged' => 0, 'actions' => []];
    }
    $ipStats[$ip]['count']++;
    if (isset($flaggedEventIds[(int)$ev['id']])) {
        $ipStats[$ip]['flagged']++;
    }
    $act = (string)($ev['action'] ?? 'event');
    $ipStats[$ip]['actions'][$act] = ($ipStats[$ip]['actions'][$act] ?? 0) + 1;
}
uasort($ipStats, fn($a, $b) => $b['flagged'] <=> $a['flagged'] ?: $b['count'] <=> $a['count']);
$topIps = array_slice(array_values($ipStats), 0, 12);
?>

<div class="tl-page-header">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="tl-badge tl-badge-info">#INV-<?= str_pad((string)$investigation['id'], 3, '0', STR_PAD_LEFT) ?></span>
            <span class="small text-secondary">Lead Analyst: <strong class="text-light"><?= \Tracelabs\Core\View::escape($investigation['lead_analyst']) ?></strong></span>
        </div>
        <h1 class="tl-page-title"><?= \Tracelabs\Core\View::escape($investigation['title']) ?></h1>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/investigations/<?= (int)$investigation['id'] ?>/import" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-plus" aria-hidden="true"></i> <?= \Tracelabs\Services\RoleProfile::isReadOnly($_SESSION['user_role'] ?? null)?'Evidence Manifest':'Ingest Logs' ?>
        </a>
        <a href="/investigations/<?= (int)$investigation['id'] ?>/timeline" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-clock-history" aria-hidden="true"></i> Swimlanes
        </a>
        <a href="/investigations/<?= (int)$investigation['id'] ?>/report" class="btn btn-primary btn-sm">
            <i class="bi bi-file-earmark-text" aria-hidden="true"></i> Report
        </a>
    </div>
</div>

<?php require __DIR__."/_handoff.php"; ?>

<!-- Compact SIEM Summary Strip -->
<div class="row g-2 mb-3 tl-stagger">
    <div class="col-6 col-xl-3">
        <div class="metric-tile py-2 px-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="metric-label mb-0">Evidence Files</div>
                <div class="metric-value fs-4" data-count="<?= count($files) ?>"><?= count($files) ?></div>
            </div>
            <a href="/investigations/<?= (int)$investigation['id'] ?>/import" class="small font-mono text-decoration-none tl-arrow-link">Manifest <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="metric-tile py-2 px-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="metric-label mb-0">Normalized Events</div>
                <div class="metric-value fs-4 text-info" data-count="<?= (int)$totalEvents ?>"><?= number_format($totalEvents) ?></div>
            </div>
            <a href="/investigations/<?= (int)$investigation['id'] ?>/timeline" class="small font-mono text-decoration-none tl-arrow-link">Timeline <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="metric-tile py-2 px-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="metric-label mb-0">Linked Entities</div>
                <div class="metric-value fs-4 text-warning" data-count="<?= count($entities) ?>"><?= count($entities) ?></div>
            </div>
            <a href="/investigations/<?= (int)$investigation['id'] ?>/graph" class="small font-mono text-decoration-none tl-arrow-link">Graph <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="metric-tile py-2 px-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="metric-label mb-0">Anomaly Findings</div>
                <div class="metric-value fs-4 <?= count($findings) > 0 ? 'text-danger' : 'text-success' ?>" data-count="<?= count($findings) ?>"><?= count($findings) ?></div>
            </div>
            <a href="/investigations/<?= (int)$investigation['id'] ?>/detections" class="small font-mono text-decoration-none tl-arrow-link">Triage <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</div>

<!-- SUB-PART 4 (TOP): Splunk-Style Search Bar & Telemetry Histogram -->
<section id="deskChartsSection" class="mb-3" aria-label="SIEM Search and Volume Histogram">
    <div class="tl-splunk-panel">
        <div class="tl-splunk-header flex-wrap">
            <div class="d-flex align-items-center gap-2">
                <span>SIEM Event Histogram &amp; Query</span>
                <span class="text-muted fw-normal text-lowercase" id="analyticsSummaryLabel">Loading telemetry...</span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="input-group input-group-sm" style="width: 260px;">
                    <span class="input-group-text font-mono">SPL&gt;</span>
                    <input type="text" id="splunkSearchInput" class="form-control font-mono" placeholder="Filter IP, account, action..." aria-label="Filter case events" autocomplete="off">
                    <button type="button" id="splunkClearBtn" class="btn btn-outline-secondary d-none" title="Clear filter" aria-label="Clear case event filter"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                </div>
                <select id="chartRangeFilter" class="form-select form-select-sm font-mono" style="width: auto;" aria-label="Time Range">
                    <option value="all">All Time</option>
                    <option value="1h">Last 1h</option>
                    <option value="24h">Last 24h</option>
                    <option value="7d">Last 7d</option>
                </select>
                <select id="chartCategoryFilter" class="form-select form-select-sm font-mono" style="width: auto;" aria-label="Event Category">
                    <option value="ALL">All Categories</option>
                    <option value="AUTH">Auth</option>
                    <option value="NETWORK">Network</option>
                    <option value="SYSTEM">Host &amp; Files</option>
                </select>
            </div>
        </div>
        <div class="p-3">
            <div id="analyticsError" class="alert alert-danger small d-none" role="alert"></div>
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="font-mono text-muted mb-1" style="font-size: 0.68rem; text-transform: uppercase;">Event Volume Histogram (Events / Hour)</div>
                    <div style="position: relative; height: 185px;" class="tl-skeleton tl-skeleton-active" id="skel-volume">
                        <canvas id="timelineVolumeChart" aria-label="Event volume over time chart" role="img"></canvas>
                        <div id="timelineVolumeEmpty" class="state-panel small text-secondary d-none py-4">No event timestamps for filter.</div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="font-mono text-muted mb-1" style="font-size: 0.68rem; text-transform: uppercase;">Top Actions</div>
                    <div style="position: relative; height: 185px;" class="tl-skeleton tl-skeleton-active" id="skel-actions">
                        <canvas id="actionsBarChart" aria-label="Top normalized actions chart" role="img"></canvas>
                        <div id="actionsBarEmpty" class="state-panel small text-secondary d-none py-4">No action records.</div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="font-mono text-muted mb-1" style="font-size: 0.68rem; text-transform: uppercase;">Severity Distribution</div>
                    <div style="position: relative; height: 185px;" class="tl-skeleton tl-skeleton-active" id="skel-severity">
                        <canvas id="severityChart" aria-label="Findings by severity chart" role="img"></canvas>
                        <div id="severityEmpty" class="state-panel small text-secondary d-none py-4">No anomaly findings.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4-PART SPLUNK WORKBENCH GRID -->
<div class="row g-3 mb-3">
    <!-- SUB-PART 1: Dense SIEM Events Table -->
    <div class="col-lg-7">
        <div class="tl-splunk-panel h-100">
            <div class="tl-splunk-header">
                <span>1. Events Table (<span id="splunkMatchCount"><?= count($events) ?></span>)</span>
                <span class="text-muted fw-normal text-lowercase">Click any row to inspect details &rarr;</span>
            </div>
            <div class="tl-splunk-scroll" tabindex="0" role="region" aria-label="Events table, scroll for more columns">
                <?php if (empty($events)): ?>
                    <div class="p-4 text-center text-secondary small">
                        No events ingested yet. <a href="/investigations/<?= (int)$investigation['id'] ?>/import"><?= \Tracelabs\Services\RoleProfile::isReadOnly($_SESSION['user_role']??null)?'View manifest':'Ingest logs' ?></a>.
                    </div>
                <?php else: ?>
                    <table class="table table-minimal" id="splunkEventsTable">
                        <thead>
                            <tr>
                                <th>_time (UTC)</th>
                                <th>account</th>
                                <th>src_ip</th>
                                <th>action</th>
                                <th>status</th>
                            </tr>
                        </thead>
                        <tbody class="font-mono" id="splunkEventsBody">
                            <?php foreach ($events as $idx => $ev):
                                $isFlagged = isset($flaggedEventIds[(int)$ev['id']]);
                                $finding = $flaggedEventIds[(int)$ev['id']] ?? null;
                                $evPayload = [
                                    'id' => (int)$ev['id'],
                                    'timestamp' => $ev['timestamp'],
                                    'account' => $ev['account'],
                                    'ip_address' => $ev['ip_address'],
                                    'device_id' => $ev['device_id'],
                                    'action' => $ev['action'],
                                    'status' => $ev['status'],
                                    'raw_line_number' => (int)$ev['raw_line_number'],
                                    'details' => $ev['details'],
                                    'raw_data_json' => $ev['raw_data_json'],
                                    'rule_name' => $finding['rule_name'] ?? null,
                                    'severity' => $finding['severity'] ?? null,
                                    'plain_english_reason' => $finding['plain_english_reason'] ?? null,
                                ];
                            ?>
                                <tr class="splunk-event-row <?= $idx === 0 ? 'is-selected-row' : '' ?> <?= $isFlagged ? 'is-flagged-row' : '' ?>"
                                    tabindex="0"
                                    data-search="<?= \Tracelabs\Core\View::escape(strtolower($ev['timestamp'] . ' ' . $ev['account'] . ' ' . $ev['ip_address'] . ' ' . $ev['action'] . ' ' . $ev['status'] . ' ' . $ev['device_id'])) ?>"
                                    data-event='<?= htmlspecialchars((string)json_encode($evPayload, JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?>'
                                    style="cursor: pointer;">
                                    <td class="text-info text-nowrap"><?= \Tracelabs\Core\View::escape($ev['timestamp']) ?></td>
                                    <td class="fw-semibold"><?= \Tracelabs\Core\View::escape($ev['account']) ?></td>
                                    <td><?= \Tracelabs\Core\View::escape($ev['ip_address']) ?></td>
                                    <td><?= \Tracelabs\Core\View::escape($ev['action']) ?></td>
                                    <td>
                                        <span class="tl-badge <?= $isFlagged ? 'tl-badge-critical' : (str_contains((string)$ev['status'], 'fail') ? 'tl-badge-warning' : '') ?>">
                                            <?= \Tracelabs\Core\View::escape($ev['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- SUB-PART 2: Event Details & Raw Inspector -->
    <div class="col-lg-5">
        <div class="tl-splunk-panel h-100">
            <div class="tl-splunk-header">
                <span>2. Event Details &amp; Raw Provenance</span>
                <span id="detailSeverityBadge" class="tl-badge">NORMAL</span>
            </div>
            <div class="p-3 tl-splunk-scroll" id="splunkEventDetail">
                <div class="text-secondary small font-mono">Select an event row from the table to inspect normalized fields and raw payload.</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <!-- SUB-PART 3: IP Addresses & Anomalies -->
    <div class="col-lg-6">
        <div class="tl-splunk-panel h-100">
            <div class="tl-splunk-header">
                <span>3. Source IP Addresses &amp; Anomalies</span>
                <span class="text-muted fw-normal text-lowercase">Filter first 100 events by IP</span>
            </div>
            <div class="tl-splunk-scroll">
                <?php if (empty($topIps)): ?>
                    <div class="p-3 text-secondary small">No source IP telemetry recorded.</div>
                <?php else: ?>
                    <table class="table table-minimal">
                        <thead>
                            <tr>
                                <th>Source IP</th>
                                <th>Scope</th>
                                <th>Events</th>
                                <th>Anomalies</th>
                            </tr>
                        </thead>
                        <tbody class="font-mono">
                            <?php foreach ($topIps as $ipRow):
                                $isInternal = str_starts_with($ipRow['ip'], '10.') || str_starts_with($ipRow['ip'], '192.168.') || $ipRow['ip'] === '127.0.0.1' || $ipRow['ip'] === '0.0.0.0';
                            ?>
                                <tr class="splunk-ip-filter" tabindex="0" data-ip="<?= \Tracelabs\Core\View::escape($ipRow['ip']) ?>" style="cursor: pointer;">
                                    <td class="fw-semibold text-info"><?= \Tracelabs\Core\View::escape($ipRow['ip']) ?></td>
                                    <td><span class="tl-badge <?= $isInternal ? '' : 'tl-badge-suspicious' ?>"><?= $isInternal ? 'INTERNAL' : 'EXTERNAL' ?></span></td>
                                    <td><?= (int)$ipRow['count'] ?></td>
                                    <td>
                                        <?php if ($ipRow['flagged'] > 0): ?>
                                            <span class="tl-badge tl-badge-critical"><?= (int)$ipRow['flagged'] ?> Flagged</span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- SUB-PART 4: Flagged Anomalies & Evidence Manifest -->
    <div class="col-lg-6">
        <div class="tl-splunk-panel h-100">
            <div class="tl-splunk-header">
                <span>4. Active Anomaly Rules &amp; Hashes</span>
                <a href="/investigations/<?= (int)$investigation['id'] ?>/detections" class="text-decoration-none">Full Triage &rarr;</a>
            </div>
            <div class="tl-splunk-scroll">
                <?php if (empty($findings)): ?>
                    <div class="p-3 text-secondary small">No anomalies flagged in this workspace.</div>
                <?php else: ?>
                    <table class="table table-minimal">
                        <thead>
                            <tr>
                                <th>Severity</th>
                                <th>Rule / Model</th>
                                <th>Account</th>
                                <th>Source IP</th>
                            </tr>
                        </thead>
                        <tbody class="font-mono">
                            <?php foreach (array_slice($findings, 0, 20) as $f):
                                $sev = strtoupper((string)$f['severity']);
                                $sevBadge = $sev === 'CRITICAL' ? 'tl-badge-critical' : ($sev === 'HIGH' ? 'tl-badge-suspicious' : 'tl-badge-warning');
                            ?>
                                <tr>
                                    <td><span class="tl-badge <?= $sevBadge ?>"><?= \Tracelabs\Core\View::escape($sev) ?></span></td>
                                    <td class="fw-semibold"><?= \Tracelabs\Core\View::escape($f['rule_name']) ?></td>
                                    <td><?= \Tracelabs\Core\View::escape($f['account']) ?></td>
                                    <td class="text-info"><?= \Tracelabs\Core\View::escape($f['ip_address']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Evidence Files Manifest -->
<div class="tl-splunk-panel mb-4">
    <div class="tl-splunk-header">
        <span>Ingested Evidence Manifest &amp; SHA-256 Chain of Custody</span>
        <a href="/investigations/<?= (int)$investigation['id'] ?>/import" class="btn btn-xs btn-primary"><?= \Tracelabs\Services\RoleProfile::isReadOnly($_SESSION['user_role']??null)?'View manifest':'+ Ingest File' ?></a>
    </div>
    <div class="table-responsive">
        <?php if (empty($files)): ?>
            <div class="p-4 text-center text-secondary small">No evidence files ingested yet.</div>
        <?php else: ?>
            <table class="table table-minimal">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Evidence File</th>
                        <th>Format</th>
                        <th>SHA-256 Fingerprint</th>
                        <th>Events</th>
                        <th>Size</th>
                        <th>Ingested At</th>
                    </tr>
                </thead>
                <tbody class="font-mono">
                    <?php foreach ($files as $f): ?>
                        <tr>
                            <td class="text-muted"><?= (int)$f['id'] ?></td>
                            <td class="fw-semibold"><?= \Tracelabs\Core\View::escape($f['filename']) ?></td>
                            <td><span class="tl-badge"><?= \Tracelabs\Core\View::escape($f['file_format']) ?></span></td>
                            <td><code class="text-info"><?= \Tracelabs\Core\View::escape($f['sha256_hash']) ?></code></td>
                            <td><?= number_format((int)$f['raw_event_count']) ?></td>
                            <td class="text-secondary"><?= number_format((int)$f['file_size'] / 1024, 1) ?> KB</td>
                            <td class="text-muted"><?= \Tracelabs\Core\View::escape($f['uploaded_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var invId = <?= (int)$investigation['id'] ?>;
    var rangeSelect = document.getElementById('chartRangeFilter');
    var catSelect = document.getElementById('chartCategoryFilter');
    var summaryLabel = document.getElementById('analyticsSummaryLabel');
    var errorBanner = document.getElementById('analyticsError');

    var charts = { volume: null, actions: null, severity: null };
    var lastData = null;

    function themeTokens() {
        var s = getComputedStyle(document.documentElement);
        return {
            text: (s.getPropertyValue('--text-secondary') || '#64748B').trim(),
            grid: (s.getPropertyValue('--border-color') || '#E5EAF1').trim(),
            surface: (s.getPropertyValue('--bg-surface') || '#FFFFFF').trim(),
            brand: (s.getPropertyValue('--accent-primary') || '#2457D6').trim(),
            secondary: (s.getPropertyValue('--accent-secondary') || '#167FA3').trim(),
            info: (s.getPropertyValue('--signal-info') || '#2675C9').trim(),
            danger: (s.getPropertyValue('--signal-critical') || '#D43D4F').trim(),
            suspicious: (s.getPropertyValue('--signal-suspicious') || '#C46B32').trim(),
            warning: (s.getPropertyValue('--signal-medium') || '#B7791F').trim(),
            muted: (s.getPropertyValue('--semantic-neutral') || '#64748B').trim()
        };
    }

    function setEmptyState(canvasId, emptyId, isEmpty) {
        var canvas = document.getElementById(canvasId);
        var empty = document.getElementById(emptyId);
        if (canvas) canvas.classList.toggle('d-none', isEmpty);
        if (empty) empty.classList.toggle('d-none', !isEmpty);
    }

    function renderCharts(data) {
        lastData = data;
        var t = themeTokens();
        var commonGrid = { color: t.grid, lineWidth: 1 };
        var commonTicks = { color: t.text, font: { size: 10, family: 'JetBrains Mono, monospace' } };
        var animDur = (window.tlReducedMotion && window.tlReducedMotion()) ? 0 : 280;

        // 1. Splunk-Style Event Volume Histogram
        var hasTimeline = data.timeline_series && data.timeline_series.labels.length > 0;
        setEmptyState('timelineVolumeChart', 'timelineVolumeEmpty', !hasTimeline);
        if (charts.volume) charts.volume.destroy();
        if (hasTimeline && typeof Chart !== 'undefined') {
            charts.volume = new Chart(document.getElementById('timelineVolumeChart'), {
                type: 'bar',
                data: {
                    labels: data.timeline_series.labels,
                    datasets: [
                        {
                            label: 'Events',
                            data: data.timeline_series.total,
                            backgroundColor: t.brand,
                            borderWidth: 0,
                            borderRadius: 1,
                            barPercentage: 0.9,
                            categoryPercentage: 0.9
                        },
                        {
                            label: 'Anomalies',
                            data: data.timeline_series.flagged,
                            backgroundColor: t.danger,
                            borderWidth: 0,
                            borderRadius: 1,
                            barPercentage: 0.9,
                            categoryPercentage: 0.9
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: animDur },
                    plugins: { legend: { labels: { color: t.text, boxWidth: 10, font: { size: 10, family: 'JetBrains Mono, monospace' } } } },
                    scales: {
                        x: { grid: { display: false }, ticks: commonTicks },
                        y: { beginAtZero: true, ticks: Object.assign({ precision: 0 }, commonTicks), grid: commonGrid }
                    }
                }
            });
        }

        // 2. Top Actions Compact Horizontal Bars
        var hasActions = data.actions_series && data.actions_series.labels.length > 0;
        setEmptyState('actionsBarChart', 'actionsBarEmpty', !hasActions);
        if (charts.actions) charts.actions.destroy();
        if (hasActions && typeof Chart !== 'undefined') {
            charts.actions = new Chart(document.getElementById('actionsBarChart'), {
                type: 'bar',
                data: {
                    labels: data.actions_series.labels,
                    datasets: [{
                        label: 'Count',
                        data: data.actions_series.counts,
                        backgroundColor: t.secondary,
                        borderWidth: 0,
                        borderRadius: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: animDur },
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: Object.assign({ precision: 0 }, commonTicks), grid: commonGrid },
                        y: { grid: { display: false }, ticks: commonTicks }
                    }
                }
            });
        }

        // 3. Severity Breakdown (Horizontal Bar instead of Cartoonish Doughnut)
        var sevCounts = (data.severity_series && data.severity_series.counts) ? data.severity_series.counts : [];
        var totalSev = sevCounts.reduce(function(a, b) { return a + b; }, 0);
        setEmptyState('severityChart', 'severityEmpty', totalSev === 0);
        if (charts.severity) charts.severity.destroy();
        if (totalSev > 0 && typeof Chart !== 'undefined') {
            charts.severity = new Chart(document.getElementById('severityChart'), {
                type: 'bar',
                data: {
                    labels: data.severity_series.labels,
                    datasets: [{
                        label: 'Findings',
                        data: sevCounts,
                        backgroundColor: [t.danger, t.suspicious, t.warning, t.muted],
                        borderWidth: 0,
                        borderRadius: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: animDur },
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: Object.assign({ precision: 0 }, commonTicks), grid: commonGrid },
                        y: { grid: { display: false }, ticks: commonTicks }
                    }
                }
            });
        }
    }

    // Skeleton shimmer clears once charts are drawn (or empties are shown)
    ['skel-volume', 'skel-actions', 'skel-severity'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.classList.remove('tl-skeleton-active');
    });

    let requestVersion = 0;
    function loadAnalytics() {
        const version = ++requestVersion;
        var range = rangeSelect ? rangeSelect.value : 'all';
        var category = catSelect ? catSelect.value : 'ALL';
        errorBanner.classList.add('d-none');
        summaryLabel.textContent = 'Loading telemetry...';

        fetch('/investigations/' + invId + '/analytics/data?range=' + encodeURIComponent(range) + '&category=' + encodeURIComponent(category))
            .then(function(res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function(data) {
                if (version !== requestVersion) return;
                summaryLabel.textContent = data.summary.events + ' events • ' + data.summary.findings + ' findings';
                renderCharts(data);
            })
            .catch(function(err) {
                if (version !== requestVersion) return;
                summaryLabel.textContent = 'Analytics unavailable';
                errorBanner.textContent = 'Unable to load Desk analytics (' + err.message + ').';
                errorBanner.classList.remove('d-none');
            });
    }

    // Splunk Event Details Inspector
    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function showEventDetail(row) {
        if (!row) return;
        document.querySelectorAll('.splunk-event-row').forEach(function(r) { r.classList.remove('is-selected-row'); });
        row.classList.add('is-selected-row');
        var raw = row.getAttribute('data-event');
        if (!raw) return;
        try {
            var ev = JSON.parse(raw);
            var badge = document.getElementById('detailSeverityBadge');
            if (badge) {
                if (ev.severity) {
                    badge.className = 'tl-badge ' + (ev.severity === 'CRITICAL' ? 'tl-badge-critical' : 'tl-badge-suspicious');
                    badge.textContent = ev.severity;
                } else {
                    badge.className = 'tl-badge';
                    badge.textContent = 'NORMAL';
                }
            }
            var detailEl = document.getElementById('splunkEventDetail');
            if (detailEl) {
                var html = '';
                if (ev.plain_english_reason) {
                    html += '<div class="tl-callout tl-callout-danger py-2 px-3 mb-2"><i class="bi bi-exclamation-triangle-fill text-danger"></i><div class="small"><strong>' + esc(ev.rule_name) + '</strong>: ' + esc(ev.plain_english_reason) + '</div></div>';
                }
                var pairs = [
                    ['_time', ev.timestamp],
                    ['account', ev.account],
                    ['src_ip', ev.ip_address],
                    ['device_id', ev.device_id],
                    ['action', ev.action],
                    ['status', ev.status],
                    ['line_number', '#' + ev.raw_line_number],
                    ['details', ev.details || '—']
                ];
                pairs.forEach(function(p) {
                    html += '<div class="tl-kv-row"><div class="tl-kv-key">' + esc(p[0]) + '</div><div class="tl-kv-val">' + esc(p[1]) + '</div></div>';
                });
                if (ev.raw_data_json) {
                    html += '<div class="mt-2"><div class="form-label-mono mb-1" style="font-size:0.65rem;">_raw</div><pre class="tl-hash-box mb-0" style="font-size:0.72rem; max-height:110px; overflow:auto;">' + esc(ev.raw_data_json) + '</pre></div>';
                }
                detailEl.innerHTML = html;
            }
        } catch (e) {}
    }

    var firstRow = document.querySelector('.splunk-event-row');
    if (firstRow) showEventDetail(firstRow);

    document.querySelectorAll('.splunk-event-row').forEach(function(row) {
        row.addEventListener('click', function() { showEventDetail(row); });
        row.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); showEventDetail(row); }
        });
    });

    // Live SPL Filter (wired to Search Input & IP rows)
    var searchInput = document.getElementById('splunkSearchInput');
    var clearBtn = document.getElementById('splunkClearBtn');
    var countEl = document.getElementById('splunkMatchCount');

    function applySplunkFilter(q) {
        var term = (q || '').trim().toLowerCase();
        if (clearBtn) clearBtn.classList.toggle('d-none', term === '');
        var shown = 0;
        var firstVisible = null;
        document.querySelectorAll('.splunk-event-row').forEach(function(row) {
            var hay = row.getAttribute('data-search') || '';
            var match = term === '' || hay.indexOf(term) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) {
                shown++;
                if (!firstVisible) firstVisible = row;
            }
        });
        if (countEl) countEl.textContent = shown;
        if (firstVisible) {
            showEventDetail(firstVisible);
        } else {
            document.getElementById('splunkEventDetail').textContent = 'No matching events.';
            document.getElementById('detailSeverityBadge').textContent = '';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() { applySplunkFilter(searchInput.value); });
    }
    if (clearBtn) {
        clearBtn.addEventListener('click', function() { searchInput.value = ''; applySplunkFilter(''); });
    }
    document.querySelectorAll('.splunk-ip-filter').forEach(function(row) {
        row.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); row.click(); }
        });
        row.addEventListener('click', function() {
            var ip = row.getAttribute('data-ip') || '';
            if (searchInput) { searchInput.value = ip; applySplunkFilter(ip); }
        });
    });

    window.addEventListener('tracelab-theme-change', function() {
        if (lastData) renderCharts(lastData);
    });
    if (rangeSelect) rangeSelect.addEventListener('change', loadAnalytics);
    if (catSelect) catSelect.addEventListener('change', loadAnalytics);
    loadAnalytics();
});
</script>
