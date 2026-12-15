<div class="container" style="padding: var(--sp-6) 0;">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
        <div>
            <span style="display: inline-flex; align-items: center; gap: 6px; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: var(--signal-medium); background: var(--bg-medium); border: 1px solid var(--tint-medium-border); padding: 3px 10px; border-radius: 2px; margin-bottom: var(--sp-2);">
                <i class="bi bi-play-circle"></i> Free client-side DFIR utility
            </span>
            <h2 style="font-size: var(--text-xl); font-weight: 600; margin-bottom: 4px;">Timeline playground</h2>
            <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); margin: 0;">
                Paste raw log records to calculate the SHA-256 digest and reconstruct timeline swimlanes in your browser.
            </p>
        </div>
        <a href="/login" class="btn btn-primary btn-sm">
            <i class="bi bi-folder2-open me-1"></i> Open full workspace &rarr;
        </a>
    </div>

    <!-- Playground Working Grid -->
    <div class="row g-3 mb-3">
        <!-- Left: Input & Preset Selector -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span><i class="bi bi-terminal me-1" style="color: var(--signal-info);"></i> Raw log input</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="loadPreset('bruteforce')">Brute force</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="loadPreset('exfil')">Exfiltration</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="loadPreset('clean')">Clean</button>
                    </div>
                </div>
                <div class="card-body d-flex flex-column" style="padding: var(--sp-3);">
                    <textarea id="rawLogInput" class="form-control flex-grow-1" rows="12" placeholder="timestamp,account,ip_address,action,status&#10;2026-11-07 02:14:05,admin.finance,198.51.100.44,login_failed,failed" style="resize: none; font-size: var(--text-xs); font-family: var(--font-mono);"></textarea>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2" style="border-top: 1px solid var(--rule-hairline);">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearPlayground()">
                            <i class="bi bi-trash3 me-1"></i> Clear
                        </button>
                        <button type="button" class="btn btn-primary btn-sm px-3" onclick="processPlayground()">
                            <i class="bi bi-lightning-charge me-1"></i> Parse &amp; render
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Cryptographic Provenance & Stats -->
        <div class="col-lg-7">
            <div class="card h-100" style="padding: var(--sp-3);">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-3 flex-wrap gap-2" style="border-bottom: 1px solid var(--rule-hairline);">
                    <span style="font-family: var(--font-mono); font-size: var(--text-sm); font-weight: 500;"><i class="bi bi-shield-check me-1" style="color: var(--signal-low);"></i> Evidence digest</span>
                    <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--signal-low); background: var(--bg-low); border: 1px solid var(--tint-low-border); padding: 2px 8px; border-radius: 2px;">
                        Client-side verified
                    </span>
                </div>

                <div class="mb-3">
                    <label style="display: block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ink-secondary); margin-bottom: var(--sp-1);">SHA-256 fingerprint</label>
                    <div id="playgroundSha256" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--signal-info); word-break: break-all; background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px; padding: var(--sp-2) var(--sp-3);">
                        e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855
                    </div>
                </div>

                <div class="row g-2 mb-3 text-center">
                    <div class="col-4">
                        <div class="stat-box">
                            <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">Events</div>
                            <div id="statEventsCount" style="font-family: var(--font-mono); font-size: var(--text-xl); font-weight: 600;">0</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-box">
                            <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">Entities</div>
                            <div id="statEntitiesCount" style="font-family: var(--font-mono); font-size: var(--text-xl); font-weight: 600; color: var(--signal-medium);">0</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-box">
                            <div style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px;">Threats</div>
                            <div id="statThreatsCount" style="font-family: var(--font-mono); font-size: var(--text-xl); font-weight: 600; color: var(--signal-critical);">0</div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info p-3 mb-0 mt-auto" style="font-size: var(--text-sm);">
                    <strong><i class="bi bi-info-circle me-1"></i> Zero-upload guarantee:</strong>
                    logs pasted here are parsed and hashed strictly inside your browser. Nothing leaves your machine unless you import it into a workspace.
                </div>
            </div>
        </div>
    </div>

    <!-- Live Interactive Timeline Canvas -->
    <div class="card mb-3" style="overflow: hidden;">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span style="font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--signal-info); background: var(--signal-info-bg); border: 1px solid var(--tint-info-border); padding: 2px 8px; border-radius: 2px;">vis-timeline</span>
                <span style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary);">Chronological swimlanes</span>
            </div>
            <button type="button" class="btn btn-xs btn-outline-secondary" onclick="timelinePlaygroundFit()"><i class="bi bi-arrows-angle-expand"></i> Fit all</button>
        </div>
        <div class="card-body p-2" style="background: var(--bg-sheet);">
            <div id="playgroundTimeline" style="height: 280px; width: 100%;"></div>
        </div>
    </div>

    <!-- CTA Card -->
    <div class="card text-center" style="padding: var(--sp-8) var(--sp-4); background: var(--bg-paper);">
        <h4 style="font-size: var(--text-lg); font-weight: 600; margin-bottom: var(--sp-2);">Need entity graphing and ML triage?</h4>
        <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); max-width: 600px; margin: 0 auto var(--sp-3);">
            The playground gives instant timeline reconstruction. The full workspace connects accounts to IPs with Cytoscape.js, runs unsupervised Python ML triage, and exports incident reports.
        </p>
        <div>
            <a href="/login" class="btn btn-primary px-4">
                <i class="bi bi-folder2-open me-1"></i> Enter full workspace &rarr;
            </a>
        </div>
    </div>
</div>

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

document.addEventListener('DOMContentLoaded', function() {
    loadPreset('bruteforce');
});

function loadPreset(key) {
    const input = document.getElementById('rawLogInput');
    if (input && PRESETS[key]) {
        input.value = PRESETS[key];
        processPlayground();
    }
}

function clearPlayground() {
    document.getElementById('rawLogInput').value = '';
    document.getElementById('playgroundSha256').innerText = 'Waiting for input...';
    document.getElementById('statEventsCount').innerText = '0';
    document.getElementById('statEntitiesCount').innerText = '0';
    document.getElementById('statThreatsCount').innerText = '0';
    if (pgItemsDataSet) pgItemsDataSet.clear();
}

async function computeSha256(text) {
    const encoder = new TextEncoder();
    const data = encoder.encode(text);
    const hashBuffer = await crypto.subtle.digest('SHA-256', data);
    const hashArray = Array.from(new Uint8Array(hashBuffer));
    return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
}

async function processPlayground() {
    const text = (document.getElementById('rawLogInput').value || '').trim();
    if (!text) {
        clearPlayground();
        return;
    }

    // 1. Calculate SHA-256 client-side
    const hash = await computeSha256(text);
    document.getElementById('playgroundSha256').innerText = hash;

    // 2. Parse CSV rows
    const lines = text.split('\n').map(l => l.trim()).filter(l => l.length > 0);
    if (lines.length <= 1) return;

    const headers = lines[0].split(',').map(h => h.trim().toLowerCase());
    const events = [];
    const entities = new Set();
    let threats = 0;

    for (let i = 1; i < lines.length; i++) {
        const parts = lines[i].split(',').map(p => p.trim());
        if (parts.length !== headers.length) continue;

        const row = {};
        headers.forEach((h, idx) => row[h] = parts[idx]);

        const ts = row['timestamp'] || new Date().toISOString();
        const account = row['account'] || 'unknown';
        const ip = row['ip_address'] || '0.0.0.0';
        const action = (row['action'] || 'generic').toLowerCase();
        const status = (row['status'] || 'success').toLowerCase();

        entities.add(account);
        entities.add(ip);

        const isFail = status.includes('fail') || action.includes('fail');
        const isCritical = action.includes('privilege') || action.includes('shadow') || action.includes('export');
        if (isFail || isCritical) threats++;

        // Group assignment
        let group = 'SYSTEM';
        if (action.includes('login') || action.includes('logout') || action.includes('auth')) {
            group = 'AUTH';
        } else if (action.includes('firewall') || action.includes('traffic') || action.includes('conn')) {
            group = 'NETWORK';
        }

        let chipClass = 'tl-chip tl-chip-system';
        let icon = '<i class="bi bi-terminal me-1"></i>';
        if (isFail || isCritical) {
            chipClass = 'tl-chip tl-chip-danger';
            icon = '<i class="bi bi-shield-fill-x me-1"></i>';
        } else if (group === 'AUTH') {
            chipClass = 'tl-chip tl-chip-auth';
            icon = '<i class="bi bi-person-check-fill me-1"></i>';
        } else if (group === 'NETWORK') {
            chipClass = 'tl-chip tl-chip-network';
            icon = '<i class="bi bi-hdd-network-fill me-1"></i>';
        }

        const chipHtml = `<div class="${chipClass}">${icon}<span class="tl-act">${escapeHtml(action)}</span><span class="tl-sep">&bull;</span><span class="tl-who">${escapeHtml(account)}</span></div>`;

        events.push({
            id: i,
            group: group,
            content: chipHtml,
            start: ts,
            className: isFail || isCritical ? 'vis-pill-danger' : (group === 'AUTH' ? 'vis-pill-auth' : (group === 'NETWORK' ? 'vis-pill-network' : 'vis-pill-system')),
            title: `${action} by ${account} (${ip}) at ${ts}`
        });
    }

    // 3. Update stats
    document.getElementById('statEventsCount').innerText = events.length;
    document.getElementById('statEntitiesCount').innerText = entities.size;
    document.getElementById('statThreatsCount').innerText = threats;

    // 4. Render or update Timeline
    renderPlaygroundTimeline(events);
}

function renderPlaygroundTimeline(events) {
    const container = document.getElementById('playgroundTimeline');
    if (!container) return;

    const groups = [
        { id: 'AUTH', content: '<div class="tl-group-header"><i class="bi bi-person-badge me-2"></i><strong>Authentication</strong></div>', order: 1 },
        { id: 'NETWORK', content: '<div class="tl-group-header"><i class="bi bi-hdd-network me-2"></i><strong>Network</strong></div>', order: 2 },
        { id: 'SYSTEM', content: '<div class="tl-group-header"><i class="bi bi-terminal me-2"></i><strong>Host &amp; Files</strong></div>', order: 3 }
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

    pgTimeline.fit({ animation: { duration: 400, easingFunction: 'easeInOutQuad' } });
}

function timelinePlaygroundFit() {
    if (pgTimeline) pgTimeline.fit();
}

function escapeHtml(text) {
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}
</script>