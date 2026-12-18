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
            <i class="bi bi-file-earmark-plus" aria-hidden="true"></i> Ingest Logs
        </a>
        <a href="/investigations/<?= (int)$investigation['id'] ?>/report" class="btn btn-primary btn-sm">
            <i class="bi bi-file-earmark-text" aria-hidden="true"></i> View Report
        </a>
    </div>
</div>

<!-- Summary Metrics -->
<div class="row g-3 mb-4 tl-stagger">
    <div class="col-6 col-xl-3">
        <div class="metric-tile h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="metric-label">Evidence Files</div>
                <div class="metric-value" data-count="<?= count($files) ?>"><?= count($files) ?></div>
            </div>
            <a href="/investigations/<?= $investigation['id'] ?>/import" class="small text-info text-decoration-none mt-2 tl-arrow-link">View manifest <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="metric-tile h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="metric-label">Normalized Events</div>
                <div class="metric-value text-info" data-count="<?= (int)$totalEvents ?>"><?= number_format($totalEvents) ?></div>
            </div>
            <a href="/investigations/<?= $investigation['id'] ?>/timeline" class="small text-info text-decoration-none mt-2 tl-arrow-link">Open timeline <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="metric-tile h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="metric-label">Linked Entities</div>
                <div class="metric-value text-warning" data-count="<?= count($entities) ?>"><?= count($entities) ?></div>
            </div>
            <a href="/investigations/<?= $investigation['id'] ?>/graph" class="small text-info text-decoration-none mt-2 tl-arrow-link">Open entity graph <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="metric-tile h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="metric-label">Anomaly Findings</div>
                <div class="metric-value <?= count($findings) > 0 ? 'text-danger' : 'text-success' ?>" data-count="<?= count($findings) ?>"><?= count($findings) ?></div>
            </div>
            <a href="/investigations/<?= $investigation['id'] ?>/detections" class="small text-info text-decoration-none mt-2 tl-arrow-link">Inspect detections <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</div>

<!-- Rebuilt Desk Telemetry Charts (Real Data) -->
<section id="deskChartsSection" class="mb-4" aria-label="Investigation Analytics">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="h6 fw-semibold mb-0">Desk Telemetry &amp; Anomaly Breakdown</h2>
                <span class="small text-secondary" id="analyticsSummaryLabel">Loading real investigation metrics...</span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <label for="chartRangeFilter" class="visually-hidden">Time Range</label>
                <select id="chartRangeFilter" class="form-select form-select-sm" style="width: auto;">
                    <option value="all">All Time</option>
                    <option value="1h">Last 1 Hour</option>
                    <option value="24h">Last 24 Hours</option>
                    <option value="7d">Last 7 Days</option>
                </select>
                <label for="chartCategoryFilter" class="visually-hidden">Event Category</label>
                <select id="chartCategoryFilter" class="form-select form-select-sm" style="width: auto;">
                    <option value="ALL">All Categories</option>
                    <option value="AUTH">Authentication</option>
                    <option value="NETWORK">Network</option>
                    <option value="SYSTEM">Host &amp; Files</option>
                </select>
            </div>
        </div>
        <div class="card-body">
            <div id="analyticsError" class="alert alert-danger small d-none" role="alert"></div>
            <div class="row g-4">
                <div class="col-lg-6">
                    <h3 class="small font-mono text-secondary text-uppercase mb-2">Event Volume Over Time (Events / Hour)</h3>
                    <div class="chart-container">
                        <canvas id="timelineVolumeChart" aria-label="Event volume over time chart" role="img"></canvas>
                        <div id="timelineVolumeEmpty" class="state-panel small text-secondary d-none">No event timestamps available for this filter.</div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <h3 class="small font-mono text-secondary text-uppercase mb-2">Top Normalized Actions</h3>
                    <div class="chart-container">
                        <canvas id="actionsBarChart" aria-label="Top normalized actions chart" role="img"></canvas>
                        <div id="actionsBarEmpty" class="state-panel small text-secondary d-none">No action records available.</div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <h3 class="small font-mono text-secondary text-uppercase mb-2">Findings by Severity</h3>
                    <div class="chart-container">
                        <canvas id="severityChart" aria-label="Findings by severity chart" role="img"></canvas>
                        <div id="severityEmpty" class="state-panel small text-secondary d-none">No anomaly findings for this filter.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Ingested Evidence Files Manifest Table -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="h6 fw-semibold mb-0">Evidence Manifest &amp; SHA-256 Hashes</h2>
        <a href="/investigations/<?= $investigation['id'] ?>/import" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Ingest File
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($files)): ?>
            <div class="p-5 text-center text-secondary">
                <p class="mb-2">No evidence files ingested yet.</p>
                <a href="/investigations/<?= $investigation['id'] ?>/import" class="btn btn-sm btn-primary">Go to Ingestion</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-minimal mb-0 align-middle">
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
                    <tbody class="font-mono small">
                        <?php foreach ($files as $f): ?>
                            <tr>
                                <td class="text-muted"><?= (int)$f['id'] ?></td>
                                <td class="fw-semibold text-light"><?= \Tracelabs\Core\View::escape($f['filename']) ?></td>
                                <td><span class="tl-badge"><?= \Tracelabs\Core\View::escape($f['file_format']) ?></span></td>
                                <td><code class="text-info"><?= \Tracelabs\Core\View::escape($f['sha256_hash']) ?></code></td>
                                <td><?= number_format((int)$f['raw_event_count']) ?></td>
                                <td class="text-secondary"><?= number_format((int)$f['file_size'] / 1024, 1) ?> KB</td>
                                <td class="text-muted"><?= \Tracelabs\Core\View::escape($f['uploaded_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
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
            text: (s.getPropertyValue('--text-secondary') || '#52647A').trim(),
            grid: (s.getPropertyValue('--border-color') || '#DCE4EF').trim(),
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
        var commonGrid = { color: t.grid };
        var commonTicks = { color: t.text, font: { size: 11 } };

        // 1. Timeline Volume Chart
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
                            label: 'Total Events',
                            data: data.timeline_series.total,
                            backgroundColor: t.brand,
                            borderColor: t.brand,
                            borderWidth: 1,
                            borderRadius: 4
                        },
                        {
                            label: 'Flagged Anomalies',
                            data: data.timeline_series.flagged,
                            backgroundColor: t.danger,
                            borderColor: t.danger,
                            borderWidth: 1,
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: t.text, boxWidth: 12 } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: commonTicks },
                        y: { beginAtZero: true, ticks: Object.assign({ precision: 0 }, commonTicks), grid: commonGrid, title: { display: true, text: 'Events', color: t.text } }
                    }
                }
            });
        }

        // 2. Top Actions Bar Chart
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
                        borderColor: t.secondary,
                        borderWidth: 1,
                        borderRadius: 4
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: Object.assign({ precision: 0 }, commonTicks), grid: commonGrid },
                        y: { grid: { display: false }, ticks: commonTicks }
                    }
                }
            });
        }

        // 3. Severity Chart
        var sevCounts = (data.severity_series && data.severity_series.counts) ? data.severity_series.counts : [];
        var totalSev = sevCounts.reduce(function(a, b) { return a + b; }, 0);
        setEmptyState('severityChart', 'severityEmpty', totalSev === 0);
        if (charts.severity) charts.severity.destroy();
        if (totalSev > 0 && typeof Chart !== 'undefined') {
            charts.severity = new Chart(document.getElementById('severityChart'), {
                type: 'doughnut',
                data: {
                    labels: data.severity_series.labels,
                    datasets: [{
                        data: sevCounts,
                        backgroundColor: [t.danger, t.suspicious, t.warning, t.muted],
                        borderColor: t.surface,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: t.text, boxWidth: 12, padding: 10 } }
                    }
                }
            });
        }
    }

    window.addEventListener('tracelab-theme-change', function() {
        if (lastData) renderCharts(lastData);
    });

    function loadAnalytics() {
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
                summaryLabel.textContent = data.summary.events + ' events • ' + data.summary.findings + ' findings matching filter';
                renderCharts(data);
            })
            .catch(function(err) {
                summaryLabel.textContent = 'Analytics unavailable';
                errorBanner.textContent = 'Unable to load Desk analytics (' + err.message + ').';
                errorBanner.classList.remove('d-none');
            });
    }

    if (rangeSelect) rangeSelect.addEventListener('change', loadAnalytics);
    if (catSelect) catSelect.addEventListener('change', loadAnalytics);
    loadAnalytics();
});
</script>
