<div class="container py-4">
    <div class="tl-page-header">
        <div>
            <span class="tl-eyebrow"><i class="bi bi-play-circle-fill text-warning" aria-hidden="true"></i> Client-Side DFIR Utility</span>
            <h1 class="tl-page-title">Interactive Log Timeline Playground</h1>
            <p class="tl-page-subtitle">
                Paste raw log records below to calculate the SHA-256 digest and reconstruct visual timeline swimlanes directly in your browser.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="/logs" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-book" aria-hidden="true"></i> SIEM Format Directory
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Left: Input & Preset Selector -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="font-mono small fw-semibold"><i class="bi bi-terminal text-info me-1" aria-hidden="true"></i>Raw Log Input</span>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Sample presets">
                        <button type="button" class="btn btn-xs btn-outline-danger font-mono" onclick="loadPreset('bruteforce')">Brute Force</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary font-mono" onclick="loadPreset('exfil')">Exfiltration</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary font-mono" onclick="loadPreset('clean')">Clean Normal</button>
                    </div>
                </div>
                <div class="card-body p-3 d-flex flex-column">
                    <label for="rawLogInput" class="visually-hidden">Raw log input</label>
                    <textarea id="rawLogInput" class="form-control font-mono small flex-grow-1" rows="12" placeholder="timestamp,account,ip_address,action,status&#10;2026-11-07 02:14:05,admin.finance,198.51.100.44,login_failed,failed" style="resize: vertical; font-size: 0.82rem;"><?= \Tracelabs\Core\View::escape($guideSample ?? '') ?></textarea>

                    <div class="d-flex align-items-center flex-wrap gap-2 mt-2 small">
                        <label for="logYear">Year for yearless syslog:</label>
                        <input id="logYear" type="number" min="1000" max="9999" class="form-control form-control-sm w-auto" placeholder="YYYY" aria-describedby="yearHelp">
                        <span id="yearHelp" class="text-secondary">Required only when the original record omits a year.</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearPlayground()">
                            <i class="bi bi-trash3" aria-hidden="true"></i> Clear
                        </button>
                        <button type="button" class="btn btn-primary btn-sm px-3" onclick="processPlayground()">
                            <i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Parse &amp; Render Timeline
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Real-time Cryptographic Provenance & Stats -->
        <div class="col-lg-7">
            <div class="card h-100 p-3 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom font-mono small">
                    <span class="fw-semibold"><i class="bi bi-fingerprint text-info me-1" aria-hidden="true"></i>Evidence Digest &amp; Metadata</span>
                    <span class="tl-badge tl-badge-info" id="parseStatus" role="status">
                        Waiting for input
                    </span>
                </div>

                <div class="mb-3">
                    <div class="form-label-mono">SHA-256 fingerprint of pasted text</div>
                    <div class="tl-hash-box" id="playgroundSha256">
                        Waiting for input...
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="metric-tile text-center">
                            <div class="metric-label">Parsed Events</div>
                            <div class="metric-value" id="statEventsCount">0</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="metric-tile text-center">
                            <div class="metric-label">Unique Entities</div>
                            <div class="metric-value text-warning" id="statEntitiesCount">0</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="metric-tile text-center">
                            <div class="metric-label">Potential Threats</div>
                            <div class="metric-value text-danger" id="statThreatsCount">0</div>
                        </div>
                    </div>
                </div>

                <div class="small mb-3" id="parseFeedback" role="status" aria-live="polite"></div>
                <div class="small text-secondary mb-2">Timestamps without an offset are interpreted as UTC; the timeline displays your browser's local time. A fingerprint verifies content integrity, not authenticity.</div>
                <div class="tl-callout tl-callout-info mt-auto">
                    <i class="bi bi-info-circle text-info" aria-hidden="true"></i>
                    <div class="small text-secondary">
                        <strong class="text-light d-block mb-1">Zero-Upload Security Guarantee</strong>
                        Pasted log text is parsed and hashed in your browser, not submitted to TraceLab. Full-file byte-level hashing is available in the authenticated import workspace.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Interactive Timeline Canvas -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 font-mono small">
                <span class="tl-badge tl-badge-info">vis-timeline</span>
                <span class="text-secondary">Interactive Chronological Swimlanes</span>
            </div>
            <button type="button" class="btn btn-xs btn-outline-secondary" onclick="timelinePlaygroundFit()">
                <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i> Fit All
            </button>
        </div>
        <div class="card-body p-2">
            <div id="playgroundTimeline" style="height: 280px; width: 100%;"></div><ol class="small font-mono" id="playgroundFallback" hidden></ol>
        </div>
    </div>
</div>

<script src="/assets/js/playground-parser.js?v=1"></script>
<script>
let pgTimeline = null;
let pgItemsDataSet = null;
let pgGroupsDataSet = null;

// Preset Log Snippets
const PRESETS = {
    bruteforce: `timestamp,account,ip_address,action,status\n2026-11-07 02:14:05,admin.finance,198.51.100.44,login_failed,failed\n2026-11-07 02:14:22,admin.finance,198.51.100.44,login_failed,failed\n2026-11-07 02:14:41,admin.finance,198.51.100.44,login_failed,failed\n2026-11-07 02:15:02,admin.finance,198.51.100.44,login_failed,failed\n2026-11-07 02:15:19,admin.finance,198.51.100.44,login_failed,failed\n2026-11-07 02:15:45,admin.finance,198.51.100.44,login_success,success\n2026-11-07 02:22:10,admin.finance,198.51.100.44,privilege_escalation,success`,
    exfil: `timestamp,account,ip_address,action,status,volume_mb\n2026-11-07 03:00:15,admin.finance,198.51.100.44,login_success,success,0\n2026-11-07 03:10:00,admin.finance,198.51.100.44,data_export,success,4800\n2026-11-07 03:25:00,admin.finance,198.51.100.44,shadow_copy_delete,success,0`,
    clean: `timestamp,account,ip_address,action,status\n2026-11-06 09:00:15,alice.miller,10.0.1.45,login_success,success\n2026-11-06 09:02:40,bob.chen,10.0.1.72,login_success,success\n2026-11-06 11:30:10,alice.miller,10.0.1.45,file_access,success\n2026-11-06 12:00:00,alice.miller,10.0.1.45,firewall_allowed,success\n2026-11-06 17:55:00,alice.miller,10.0.1.45,logout,success`
};

let revision = 0;
let presetText = '';
const el = id => document.getElementById(id);
document.addEventListener('DOMContentLoaded', function() {
    el('rawLogInput').addEventListener('input', markDirty);
    el('logYear').addEventListener('input', markDirty);
    if (el('rawLogInput').value.trim()) {
        presetText = el('rawLogInput').value;
        processPlayground();
    } else {
        loadPreset('bruteforce');
    }
});
function resetOutput(status, message) {
    el('parseStatus').textContent = status;
    el('playgroundSha256').textContent = 'Waiting for input...';
    el('statEventsCount').textContent = '0';
    el('statEntitiesCount').textContent = '0';
    el('statThreatsCount').textContent = '0';
    el('parseFeedback').textContent = message || '';
    if (pgItemsDataSet) pgItemsDataSet.clear();
    el('playgroundFallback').replaceChildren();
    el('playgroundFallback').hidden = true;
    el('playgroundTimeline').hidden = false;
}
function markDirty() {
    revision++;
    resetOutput('Input changed', 'Parse again to calculate a fingerprint and timeline for the updated input.');
}
function mayReplace() {
    const value = el('rawLogInput').value;
    return !value.trim() || value === presetText || window.confirm('Replace your custom logs? This clears the current input.');
}
function loadPreset(key) {
    if (!PRESETS[key] || !mayReplace()) return;
    el('rawLogInput').value = PRESETS[key];
    presetText = PRESETS[key];
    processPlayground();
}
function clearPlayground() {
    if (!mayReplace()) return;
    revision++;
    el('rawLogInput').value = '';
    el('logYear').value = '';
    presetText = '';
    resetOutput('Waiting for input', 'Paste logs or choose a sample to begin.');
}
async function processPlayground() {
    const version = ++revision;
    const text = el('rawLogInput').value || '';
    if (!text.trim()) {
        resetOutput('No input', 'Paste logs before parsing.');
        return;
    }
    resetOutput('Processing', 'Locally validating records…');
    try {
        const digest = await TraceLabPlayground.hash(text);
        if (version !== revision) return;
        const result = TraceLabPlayground.parse(text, {year:el('logYear').value});
        el('playgroundSha256').textContent = digest;
        el('statEventsCount').textContent = result.events.length;
        el('statEntitiesCount').textContent = result.entityCount;
        el('statThreatsCount').textContent = result.threatCount;
        el('parseStatus').textContent = !result.events.length ? 'No valid events' : result.errors.length ? 'Partial results' : 'SHA-256 computed';
        el('parseFeedback').textContent = result.errors.length
            ? result.errors.length + ' rejected record(s): ' + result.errors.slice(0, 5).map(e => 'Line ' + e.line + ': ' + e.message).join(' | ') + (result.errors.length > 5 ? ' …' : '')
            : result.format + ' · ' + result.events.length + ' valid event(s). Threat flags are review indicators, not proof of compromise.';
        const items = result.events.map((event, i) => ({
            id: i + 1, group: event.group, start: event.start,
            content: '<div class="tl-chip ' + (event.threat ? 'tl-chip-danger' : 'tl-chip-system') + '"><span class="tl-act">' + escapeHtml(event.action) + '</span> • <span class="tl-who">' + escapeHtml(event.account || event.ip || 'unidentified') + '</span></div>',
            className: event.threat ? 'vis-pill-danger' : 'vis-pill-system',
            title: escapeHtml(event.action + ' · ' + (event.account || event.ip || 'unidentified') + ' · ' + event.start + ' · record ' + event.line)
        }));
        if (items.length) {
            try {
                if (!window.vis?.Timeline) throw Error('Timeline library unavailable');
                renderPlaygroundTimeline(items);
            } catch (_) {
                // Results remain useful even if the visualization library fails to load.
                const fallback = el('playgroundFallback');
                fallback.replaceChildren(...result.events.slice().sort((a,b)=>a.start.localeCompare(b.start)).map(event => {
                    const li = document.createElement('li');
                    li.textContent = event.start + ' · ' + event.group + ' · ' + event.action + ' · ' + (event.account || event.ip || 'unidentified');
                    return li;
                }));
                fallback.hidden = false;
                el('playgroundTimeline').hidden = true;
                el('parseFeedback').textContent += ' Interactive timeline unavailable; chronological text view shown.';
            }
        }
    } catch (error) {
        if (version !== revision) return;
        resetOutput('Analysis failed', 'Unable to process these logs in this browser. Try again with a supported format.');
    }
}

function renderPlaygroundTimeline(events) {
    const container = document.getElementById('playgroundTimeline');
    if (!container) return;

    const groups = [
        { id: 'AUTH', content: '<div class="tl-group-header"><i class="bi bi-person-badge text-primary me-2"></i><strong>Authentication</strong></div>', order: 1 },
        { id: 'NETWORK', content: '<div class="tl-group-header"><i class="bi bi-hdd-network text-warning me-2"></i><strong>Network</strong></div>', order: 2 },
        { id: 'SYSTEM', content: '<div class="tl-group-header"><i class="bi bi-terminal text-info me-2"></i><strong>Host &amp; Files</strong></div>', order: 3 }
    ];

    if (!pgTimeline) {
        pgItemsDataSet = new vis.DataSet(events);
        pgGroupsDataSet = new vis.DataSet(groups);

        const options = {
            height: '270px',
            stack: true,
            showCurrentTime: false,
            zoomMin: 1000 * 5,
            zoomMax: 1000 * 60 * 60 * 24 * 30,
            margin: { item: { horizontal: 6, vertical: 8 }, axis: 6 },
            orientation: 'top',
            groupHeightMode: 'auto'
        };

        pgTimeline = new vis.Timeline(container, pgItemsDataSet, pgGroupsDataSet, options);
    } else {
        pgItemsDataSet.clear();
        pgItemsDataSet.add(events);
    }

    pgTimeline.fit({ animation: false });
}

function timelinePlaygroundFit() {
    if (pgTimeline && pgItemsDataSet && pgItemsDataSet.length) pgTimeline.fit({ animation: false });
}

function escapeHtml(text) {
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}
</script>
