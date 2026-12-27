<?php
$flaggedCount = count(array_filter($events, fn($e) => !empty($e['is_flagged'])));
?>

<?php if (!empty($importedSha256)): ?>
    <div class="tl-callout tl-callout-info justify-content-between align-items-center flex-wrap mb-4" role="alert">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-fingerprint fs-4 text-info" aria-hidden="true"></i>
            <div>
                <strong class="d-block small">File Ingested and Normalized</strong>
                <span class="font-mono small text-secondary">SHA-256: <code class="text-info"><?= \Tracelabs\Core\View::escape($importedSha256) ?></code></span>
            </div>
        </div>
        <span class="tl-badge tl-badge-success">SHA-256 FINGERPRINT RECORDED</span>
    </div>
<?php endif; ?>
<?php if (!empty($rejectedCount)): ?>
    <div class="tl-callout tl-callout-danger mb-4" role="alert">
        <?= (int)$rejectedCount ?> file(s) were rejected; other valid files were imported. Correct the rejected inputs before retrying. Do not re-upload accepted files.
    </div>
<?php endif; ?>

<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow">Step 02 &bull; Chronological Reconstruction</span>
        <h1 class="tl-page-title">Unified Chronological Timeline</h1>
        <p class="tl-page-subtitle">
            Multi-source logs consolidated into a synchronized time sequence. Click or press Enter on any event to inspect its provenance.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/investigations/<?= (int)$investigation['id'] ?>/detections" class="btn btn-outline-danger btn-sm">
            Anomaly Flags (<?= $flaggedCount ?>) <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
        <a href="/investigations/<?= (int)$investigation['id'] ?>/graph" class="btn btn-outline-secondary btn-sm">
            Entity Graph <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</div>

<?php if ($flaggedCount > 0): ?>
    <div class="tl-callout tl-callout-danger justify-content-between align-items-center flex-wrap mb-4" role="status">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-shield-exclamation fs-4 text-danger" aria-hidden="true"></i>
            <div>
                <strong class="d-block small"><?= $flaggedCount ?> flagged events in this workspace</strong>
                <span class="small text-secondary">
                    Review anomalous bursts, off-hours logins, outbound exfiltration, and tampering indicators.
                </span>
            </div>
        </div>
        <button type="button" class="btn btn-outline-danger btn-sm" onclick="showTodaysAlerts()">
            <i class="bi bi-crosshair" aria-hidden="true"></i> Jump to Alerts
        </button>
    </div>
<?php endif; ?>

<!-- Timeline Visualization -->
<div class="card" style="margin-bottom: var(--sp-4);">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <!-- View Mode Switcher -->
        <div class="d-flex align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="Timeline view mode">
                <button type="button" class="btn btn-sm btn-outline-secondary active" id="modeSwimlanesBtn" onclick="switchTimelineMode('swimlanes')" title="Categorized domain swimlanes">Swimlanes</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="modeUnifiedBtn" onclick="switchTimelineMode('unified')" title="Flat unified stream">Flat</button>
            </div>
        </div>

        <!-- Zoom & Focus Controls -->
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="showTodaysAlerts()" title="Jump to flagged events">
                    <i class="bi bi-exclamation-triangle me-1"></i>Alerts (<?= $flaggedCount ?>)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="focusAttackWindow()" title="Focus incident window">Window</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="zoomPreset(1)">1h</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="zoomPreset(24)">24h</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="timelineFit()"><i class="bi bi-arrows-angle-expand"></i> Fit</button>
            </div>

            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="timelineMove(-0.3)" title="Pan left"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="timelineZoom(0.5)" title="Zoom in"><i class="bi bi-zoom-in"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="timelineZoom(-0.5)" title="Zoom out"><i class="bi bi-zoom-out"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="timelineMove(0.3)" title="Pan right"><i class="bi bi-chevron-right"></i></button>
            </div>

            <!-- Legend -->
            <div class="d-none d-lg-flex align-items-center gap-2" style="font-family: var(--font-mono); font-size: var(--text-xs);">
                <span style="color: var(--cat-auth);"><i class="bi bi-person-badge me-1"></i>Auth</span>
                <span style="color: var(--cat-network);"><i class="bi bi-hdd-network me-1"></i>Network</span>
                <span style="color: var(--cat-system);"><i class="bi bi-terminal me-1"></i>System</span>
                <span style="color: var(--signal-critical);"><i class="bi bi-exclamation-triangle me-1"></i>Anomaly</span>
            </div>
        </div>
    </div>
    <div class="card-body p-2" style="background: transparent;">
        <div id="visualization" style="height: 400px; width: 100%;"></div>
    </div>
</div>

<div id="entityIsolationBanner" class="tl-callout tl-callout-info align-items-center justify-content-between flex-wrap gap-2 mb-3" style="display: none;" role="status">
    <div class="d-flex align-items-center gap-2 font-mono small">
        <i class="bi bi-funnel-fill text-info" aria-hidden="true"></i>
        <span>Isolated Timeline for <strong id="isolatedEntityType">ENTITY</strong>: <code class="text-info fw-semibold" id="isolatedEntityValue"></code></span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="/investigations/<?= (int)$investigation['id'] ?>/graph" class="btn btn-xs tl-glass-pill px-3">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Entities
        </a>
        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3" onclick="clearEntityIsolation()">
            <i class="bi bi-x-lg me-1" aria-hidden="true"></i>Show All Events
        </button>
    </div>
</div>

<!-- Live Search & Filter Bar -->
<div class="card p-3" style="margin-bottom: var(--sp-4);">
    <div class="row g-2 align-items-center">
        <div class="col-lg-6">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text"
                       id="liveSearchInput"
                       class="form-control"
                       placeholder="Search by user, IP, or action..."
                       autocomplete="off">
                <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn" onclick="clearLiveSearch()" style="display: none;" title="Clear search (Esc)">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <div class="col-lg-6 d-flex align-items-center justify-content-lg-end gap-1 flex-wrap">
            <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);" class="d-none d-md-inline me-1">Quick:</span>
            <button type="button" class="btn btn-sm btn-outline-danger" id="flaggedOnlyBtn" aria-pressed="false" onclick="toggleFlaggedOnly()">Alerts (<?= $flaggedCount ?>)</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickSearch('alice')">alice</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickSearch('admin.finance')">admin.finance</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickSearch('198.51')">198.51.x</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickSearch('login_failed')">failed_logins</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearLiveSearch()">Reset</button>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2 px-1" style="font-family: var(--font-mono); font-size: var(--text-xs);">
        <span id="matchCounterText" style="color: var(--ink-secondary);">
            Showing all <strong style="color: var(--signal-info);"><?= count($events) ?></strong> events
        </span>
        <span style="color: var(--ink-muted);" class="d-none d-md-inline">Filter synced with timeline</span>
    </div>
</div>

<!-- Normalized Events Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Normalized Event Sequence</span>
        <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">Click a row to open the provenance inspector</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($events)): ?>
            <div class="text-center" style="padding: var(--sp-12); color: var(--ink-secondary);">
                <p style="margin-bottom: var(--sp-3);">No events ingested. Ingest a log file to begin.</p>
                <a href="/investigations/<?= $investigation['id'] ?>/import" class="btn btn-sm btn-primary">Go to ingestion</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-cyber mb-0 align-middle" id="eventsTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Timestamp (UTC)</th>
                            <th>Account</th>
                            <th>Source IP</th>
                            <th>Device</th>
                            <th>Action</th>
                            <th>Status</th>
                            <th>Flag</th>
                            <th>Provenance</th>
                        </tr>
                    </thead>
                    <tbody id="eventsTableBody">
                        <?php foreach ($events as $ev): ?>
                            <tr class="event-row <?= $ev['is_flagged'] ? 'is-flagged-row' : '' ?>"
                                tabindex="0"
                                data-id="<?= $ev['id'] ?>"
                                data-account="<?= \Tracelabs\Core\View::escape($ev['account']) ?>"
                                data-ip="<?= \Tracelabs\Core\View::escape($ev['ip_address']) ?>"
                                data-device="<?= \Tracelabs\Core\View::escape($ev['device_id']) ?>"
                                data-action="<?= \Tracelabs\Core\View::escape($ev['action']) ?>"
                                data-details="<?= strtolower(htmlspecialchars($ev['details'], ENT_QUOTES)) ?>"
                                data-flagged="<?= $ev['is_flagged'] ? '1' : '0' ?>"
                                onclick="openEventModal(<?= $ev['id'] ?>)"
                                onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openEventModal(<?= $ev['id'] ?>);}">
                                <td style="color: var(--ink-muted);"><?= $ev['id'] ?></td>
                                <td class="col-ts" style="color: var(--signal-info);"><?= $ev['timestamp'] ?></td>
                                <td class="col-account" style="font-weight: 500;"><?= \Tracelabs\Core\View::escape($ev['account']) ?></td>
                                <td class="col-ip">
                                    <?php if (!str_starts_with($ev['ip_address'], '10.') && $ev['ip_address'] !== '127.0.0.1' && $ev['ip_address'] !== '0.0.0.0'): ?>
                                        <span class="badge badge-cyber-danger"><?= \Tracelabs\Core\View::escape($ev['ip_address']) ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--ink-secondary);"><?= \Tracelabs\Core\View::escape($ev['ip_address']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-device" style="color: var(--ink-secondary);"><?= \Tracelabs\Core\View::escape($ev['device_id']) ?></td>
                                <td class="col-action">
                                    <span class="badge <?= in_array($ev['action'], ['privilege_escalation', 'data_export', 'shadow_copy_delete', 'file_download_bulk']) ? 'badge-cyber-danger' : '' ?>"
                                          style="<?= in_array($ev['action'], ['privilege_escalation', 'data_export', 'shadow_copy_delete', 'file_download_bulk']) ? '' : 'background: var(--bg-ruled); color: var(--ink-secondary); border: 1px solid var(--rule-hairline);' ?>">
                                        <?= \Tracelabs\Core\View::escape($ev['action']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= str_contains($ev['status'], 'fail') ? 'badge-cyber-danger' : 'badge-cyber-success' ?>">
                                        <?= \Tracelabs\Core\View::escape($ev['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($ev['is_flagged']): ?>
                                        <span class="badge badge-cyber-danger" title="<?= \Tracelabs\Core\View::escape($ev['flag_rule']) ?>">
                                            <i class="bi bi-exclamation-triangle"></i> Flagged
                                        </span>
                                    <?php else: ?>
                                        <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted);">Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary" style="padding: 1px 8px; font-size: var(--text-xs);" onclick="event.stopPropagation(); openEventModal(<?= $ev['id'] ?>)">
                                        <?= in_array($ev['file_format'], ['JSON','XML'], true) ? 'Record' : 'Line' ?> <?= (int)$ev['raw_line_number'] ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Empty match message -->
                        <tr id="noMatchRow" style="display: none;">
                            <td colspan="9" class="text-center" style="padding: var(--sp-12); color: var(--ink-secondary);">
                                <i class="bi bi-search" style="font-size: 1.5rem; display: block; margin-bottom: var(--sp-2); color: var(--ink-muted);"></i>
                                <div style="font-weight: 600; color: var(--ink-primary);">No events match your search</div>
                                <div style="font-size: var(--text-xs); color: var(--ink-muted); margin-top: 4px;">Try another keyword or <button type="button" style="background: none; border: none; color: var(--signal-info); cursor: pointer; text-decoration: underline; font-family: var(--font-mono); font-size: var(--text-xs); padding: 0;" onclick="clearLiveSearch()">reset</button>.</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Event Provenance Modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="eventModalLabel">Event Provenance Inspector</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="eventModalBody">
                <div class="text-center" style="padding: var(--sp-8) 0; color: var(--ink-secondary);"><div class="spinner-border spinner-border-sm" role="status"></div> Loading event metadata...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
let timelineInstance = null;
let timelineDataSet = null;
let timelineGroupsDataSet = null;
let rawTimelineItems = [];
let rawTimelineGroups = [];
let currentViewMode = 'swimlanes';
const totalEventsCount = <?= count($events) ?>;
let filterFlaggedOnly = false;
let isolatedField = null;
let eventRequest = 0;
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const motion = duration => reduceMotion.matches ? false : { duration, easingFunction: 'easeInOutQuad' };
function resetIsolation() {
    isolatedField = null;
    const banner = document.getElementById('entityIsolationBanner');
    if (banner) banner.style.display = 'none';
    if (location.search) history.replaceState({}, document.title, location.pathname);
}

document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('visualization');
    if (container) {
        fetch('/investigations/<?= $investigation['id'] ?>/timeline/data')
            .then(res => {
                if (!res.ok) throw new Error();
                return res.json();
            })
            .then(data => {
                let items = [];
                let groups = [];
                if (Array.isArray(data)) {
                    items = data;
                } else if (data && data.items) {
                    items = data.items;
                    groups = data.groups || [];
                }

                if (items.length === 0) {
                    container.innerHTML = '<div class="text-center" style="padding: var(--sp-8); color: var(--ink-secondary);">No timeline events recorded yet.</div>';
                    return;
                }

                rawTimelineItems = items;
                rawTimelineGroups = groups;
                timelineDataSet = new vis.DataSet(items);
                timelineGroupsDataSet = new vis.DataSet(groups);

                const options = {
                    height: '400px',
                    maxHeight: 460,
                    verticalScroll: true,
                    horizontalScroll: true,
                    zoomKey: 'ctrlKey',
                    stack: true,
                    showCurrentTime: false,
                    moment: date => vis.moment(date).utc(),
                    zoomMin: 1000 * 10,
                    zoomMax: 1000 * 60 * 60 * 24 * 60,
                    margin: { item: { horizontal: 8, vertical: 8 }, axis: 10 },
                    orientation: 'top',
                    groupHeightMode: 'auto',
                    selectable: true,
                    multiselect: false
                };

                timelineInstance = new vis.Timeline(container, timelineDataSet, timelineGroupsDataSet, options);

                timelineInstance.on('select', function(properties) {
                    if (properties.items.length > 0) {
                        openEventModal(properties.items[0]);
                    }
                });

                const urlParams = new URLSearchParams(window.location.search);
                isolatedField = ['ip', 'account', 'device', 'action'].find(field => urlParams.get(field));
                const isoVal = isolatedField ? urlParams.get(isolatedField) : urlParams.get('q');
                const isoLabel = (isolatedField || 'query').toUpperCase();

                if (isoVal) {
                    const input = document.getElementById('liveSearchInput');
                    const banner = document.getElementById('entityIsolationBanner');
                    const typeEl = document.getElementById('isolatedEntityType');
                    const valEl = document.getElementById('isolatedEntityValue');
                    if (input) input.value = isoVal;
                    if (typeEl) typeEl.textContent = isoLabel;
                    if (valEl) valEl.textContent = isoVal;
                    if (banner) banner.style.display = 'flex';
                    performLiveFilter();
                } else if (urlParams.get('focus') === 'alerts' || urlParams.get('filter') === 'flagged') {
                    showTodaysAlerts();
                } else {
                    timelineInstance.fit({ animation: motion(400) });
                }
            })
            .catch(() => {
                container.setAttribute('role', 'alert');
                container.textContent = 'Timeline unavailable. Refresh to retry. The event table remains available.';
            });
    }

    const searchInput = document.getElementById('liveSearchInput');
    if (searchInput) {
        let filterFrame;
        searchInput.addEventListener('input', function() {
            resetIsolation();
            cancelAnimationFrame(filterFrame);
            filterFrame = requestAnimationFrame(performLiveFilter);
        });
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                clearLiveSearch();
            }
        });
    }
});

function switchTimelineMode(mode) {
    if (!timelineInstance) return;
    currentViewMode = mode;
    const swimBtn = document.getElementById('modeSwimlanesBtn');
    const uniBtn = document.getElementById('modeUnifiedBtn');

    if (mode === 'swimlanes') {
        timelineInstance.setGroups(timelineGroupsDataSet);
        if (swimBtn) { swimBtn.classList.add('active'); swimBtn.classList.remove('btn-outline-secondary'); swimBtn.classList.add('btn-primary'); }
        if (uniBtn) { uniBtn.classList.remove('active'); uniBtn.classList.add('btn-outline-secondary'); uniBtn.classList.remove('btn-primary'); }
    } else {
        timelineInstance.setGroups(null);
        if (uniBtn) { uniBtn.classList.add('active'); uniBtn.classList.remove('btn-outline-secondary'); uniBtn.classList.add('btn-primary'); }
        if (swimBtn) { swimBtn.classList.remove('active'); swimBtn.classList.add('btn-outline-secondary'); swimBtn.classList.remove('btn-primary'); }
    }
}

function showTodaysAlerts() {
    resetIsolation();
    const searchInput = document.getElementById('liveSearchInput');
    if (searchInput) searchInput.value = '';

    filterFlaggedOnly = true;
    const btn = document.getElementById('flaggedOnlyBtn');
    if (btn) {
        btn.classList.remove('btn-outline-danger');
        btn.classList.add('btn-danger');
    }

    performLiveFilter();
    focusAttackWindow();
}

function focusAttackWindow() {
    if (!timelineInstance || rawTimelineItems.length === 0) return;

    const flagged = rawTimelineItems.filter(i => i.is_flagged === true);
    if (flagged.length > 0) {
        const times = flagged.map(i => new Date(i.start).getTime());
        const minTime = Math.min(...times);
        const maxTime = Math.max(...times);
        const pad = 1000 * 60 * 15;
        timelineInstance.setWindow(new Date(minTime - pad), new Date(maxTime + pad), {
            animation: motion(600)
        });
    } else {
        timelineFit();
    }
}

function zoomPreset(hours) {
    if (!timelineInstance || rawTimelineItems.length === 0) return;
    const range = timelineInstance.getWindow();
    const midPoint = (range.start.getTime() + range.end.getTime()) / 2;
    const span = hours * 60 * 60 * 1000;
    timelineInstance.setWindow(
        new Date(midPoint - span / 2),
        new Date(midPoint + span / 2),
        { animation: motion(400) }
    );
}

function performLiveFilter() {
    const searchInput = document.getElementById('liveSearchInput');
    const query = (searchInput.value || '').trim().toLowerCase();
    const clearBtn = document.getElementById('clearSearchBtn');
    const counterText = document.getElementById('matchCounterText');
    const noMatchRow = document.getElementById('noMatchRow');

    clearBtn.style.display = (query.length > 0 || filterFlaggedOnly) ? 'inline-block' : 'none';

    document.getElementById('flaggedOnlyBtn')?.setAttribute('aria-pressed', String(filterFlaggedOnly));
    const visibleIds = new Set();
    let visibleCount = 0;
    let flaggedInResults = 0;
    const rows = document.querySelectorAll('.event-row');

    rows.forEach(row => {
        const isFlagged = row.dataset.flagged === '1';
        const matchesQuery = isolatedField ? row.dataset[isolatedField] === searchInput.value :
            !query || ['account','ip','device','action','details'].some(key =>
                (row.dataset[key] || '').toLowerCase().includes(query));

        const matchesFlagged = !filterFlaggedOnly || isFlagged;

        if (matchesQuery && matchesFlagged) {
            row.style.display = '';
            visibleIds.add(row.dataset.id);
            visibleCount++;
            if (isFlagged) flaggedInResults++;
        } else {
            row.style.display = 'none';
        }
    });

    if (noMatchRow) {
        noMatchRow.style.display = (visibleCount === 0) ? '' : 'none';
    }

    const totalAlertsCount = rawTimelineItems.filter(i => i.is_flagged).length;

    if (query) {
        counterText.innerHTML = 'Showing <strong style="color: var(--signal-critical);">' + visibleCount + '</strong> of ' + totalEventsCount + ' events matching "<strong style="color: var(--signal-info);">' + escapeHtml(query) + '</strong>"' + (flaggedInResults > 0 ? ' <span style="color: var(--signal-critical);">(' + flaggedInResults + ' flagged)</span>' : '');
    } else if (filterFlaggedOnly) {
        counterText.innerHTML = 'Showing <strong style="color: var(--signal-critical);">' + visibleCount + '</strong> flagged events &bull; <button type="button" style="background: none; border: none; color: var(--signal-info); cursor: pointer; text-decoration: underline; font-family: var(--font-mono); font-size: var(--text-xs); padding: 0;" onclick="clearLiveSearch()">reset</button>';
    } else {
        counterText.innerHTML = 'Showing all <strong style="color: var(--signal-info);">' + totalEventsCount + '</strong> events';
    }

    if (timelineInstance && timelineDataSet && rawTimelineItems.length > 0) {
        const filteredTimelineData = rawTimelineItems.filter(item => visibleIds.has(String(item.id)));
        const currentIds = new Set(timelineDataSet.getIds());
        const remove = [...currentIds].filter(id => !visibleIds.has(String(id)));
        const add = filteredTimelineData.filter(item => !currentIds.has(item.id));
        if (remove.length) timelineDataSet.remove(remove);
        if (add.length) timelineDataSet.add(add);

        if (filteredTimelineData.length > 0) {
            timelineInstance.fit({ animation: motion(350) });
        }
    }
}

function setQuickSearch(val) {
    resetIsolation();
    const input = document.getElementById('liveSearchInput');
    filterFlaggedOnly = false;
    const btn = document.getElementById('flaggedOnlyBtn');
    if (btn) {
        btn.classList.remove('btn-danger');
        btn.classList.add('btn-outline-danger');
    }
    input.value = val;
    input.focus();
    performLiveFilter();
}

function toggleFlaggedOnly() {
    resetIsolation();
    filterFlaggedOnly = !filterFlaggedOnly;
    const btn = document.getElementById('flaggedOnlyBtn');
    const searchInput = document.getElementById('liveSearchInput');

    if (filterFlaggedOnly && searchInput && searchInput.value) {
        searchInput.value = '';
    }

    if (filterFlaggedOnly) {
        if (btn) { btn.classList.remove('btn-outline-danger'); btn.classList.add('btn-danger'); }
        performLiveFilter();
        focusAttackWindow();
    } else {
        if (btn) { btn.classList.remove('btn-danger'); btn.classList.add('btn-outline-danger'); }
        performLiveFilter();
        timelineFit();
    }
}

function clearEntityIsolation() {
    clearLiveSearch();
}

function clearLiveSearch() {
    resetIsolation();
    const input = document.getElementById('liveSearchInput');
    if (input) input.value = '';
    filterFlaggedOnly = false;
    const btn = document.getElementById('flaggedOnlyBtn');
    if (btn) {
        btn.classList.remove('btn-danger');
        btn.classList.add('btn-outline-danger');
    }
    performLiveFilter();
    if (input) input.focus();
    timelineFit();
}

function escapeHtml(text) {
    return String(text ?? '')
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function timelineZoom(percentage) {
    if (timelineInstance) {
        const range = timelineInstance.getWindow();
        const interval = range.end - range.start;
        timelineInstance.setWindow({
            start: range.start.valueOf() + interval * percentage * 0.5,
            end: range.end.valueOf() - interval * percentage * 0.5,
            animation: motion(250)
        });
    }
}

function timelineMove(percentage) {
    if (timelineInstance) {
        const range = timelineInstance.getWindow();
        const interval = range.end - range.start;
        timelineInstance.setWindow({
            start: range.start.valueOf() + interval * percentage,
            end: range.end.valueOf() + interval * percentage,
            animation: motion(250)
        });
    }
}

function timelineFit() {
    if (timelineInstance) {
        timelineInstance.fit({animation: motion(250)});
    }
}

function openEventModal(eventId) {
    const modalEl = document.getElementById('eventModal');
    if (modalEl && modalEl.parentNode !== document.body) {
        document.body.appendChild(modalEl);
    }
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const body = document.getElementById('eventModalBody');
    body.innerHTML = '<div class="text-center" style="padding: 32px 0; color: var(--ink-secondary);"><div class="spinner-border spinner-border-sm" role="status"></div> Fetching record...</div>';
    modal.show();

    const request = ++eventRequest;
    fetch(`/investigations/<?= (int)$investigation['id'] ?>/events/${eventId}`)
        .then(res => {
            if (!res.ok) throw new Error();
            return res.json();
        })
        .then(ev => {
            if (request !== eventRequest) return;
            const anomalyHtml = ev.findings.map(f => `
                <div class="alert alert-danger mb-3">
                    <strong class="d-block">${escapeHtml(f.rule_name)}</strong>
                    <div class="small">${escapeHtml(f.plain_english_reason)}</div>
                    ${f.ml_anomaly_score > 0 ? '<div class="font-mono small">Review score: ' + escapeHtml(f.ml_anomaly_score) + '</div>' : ''}
                </div>`).join('');

            body.innerHTML = `
                ${anomalyHtml}
                <div class="row g-3 mb-3" style="font-family: var(--font-mono); font-size: var(--text-sm);">
                    <div class="col-md-6">
                        <div style="padding: 10px 12px; background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px;">
                            <span style="display: block; font-size: var(--text-xs); color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 2px;">Origin log file</span>
                            <strong style="color: var(--signal-info);">${escapeHtml(ev.filename)}</strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div style="padding: 10px 12px; background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px;">
                            <span style="display: block; font-size: var(--text-xs); color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 2px;">SHA-256 fingerprint</span>
                            <code style="font-size: var(--text-xs); word-break: break-all;">${escapeHtml(ev.sha256_hash)}</code>
                        </div>
                    </div>
                </div>

                <div class="table-responsive mb-3" style="font-family: var(--font-mono); font-size: var(--text-sm);">
                    <table class="table table-cyber mb-0">
                        <tr><th style="width: 30%;">Timestamp (UTC)</th><td style="color: var(--signal-info);">${escapeHtml(ev.timestamp)}</td></tr>
                        <tr><th>Account</th><td style="font-weight: 500;">${escapeHtml(ev.account)}</td></tr>
                        <tr><th>Source IP</th><td><code>${escapeHtml(ev.ip_address)}</code></td></tr>
                        <tr><th>Device</th><td>${escapeHtml(ev.device_id)}</td></tr>
                        <tr><th>Action</th><td><span class="badge" style="background: var(--signal-info-bg); color: var(--signal-info); border: 1px solid var(--tint-info-border);">${escapeHtml(ev.action)}</span></td></tr>
                        <tr><th>Status</th><td><span class="badge" style="background: var(--bg-ruled); color: var(--ink-secondary); border: 1px solid var(--rule-hairline);">${escapeHtml(ev.status)}</span></td></tr>
                        <tr><th>Details</th><td>${escapeHtml(ev.details)}</td></tr>
                    </table>
                </div>

                <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">Parsed source fields (${['JSON','XML'].includes(ev.file_format) ? 'record' : 'line'} #${escapeHtml(ev.raw_line_number)})</div>
                <pre style="margin: 0;">${escapeHtml(ev.raw_data_json || 'Source fields unavailable')}</pre>
            `;
        })
        .catch(() => {
            if (request !== eventRequest) return;
            body.innerHTML = '<div class="alert alert-danger">Error retrieving event record.</div>';
        });
}
</script>