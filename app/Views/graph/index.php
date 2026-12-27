<?php
use Tracelabs\Core\View;

$invId = (int)$investigation['id'];
$entities = $entities ?? [];
$links = $links ?? [];
$summary = $summary ?? [
    'total_entities' => count($entities),
    'flagged_entities' => 0,
    'normal_entities' => count($entities),
    'total_links' => count($links),
    'total_events' => 0,
    'type_counts' => [],
    'relation_counts' => [],
];

$payloadJson = json_encode(
    [
        'investigation_id' => $invId,
        'entities' => $entities,
        'links' => $links,
        'summary' => $summary,
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
?>

<style>
/* Minimal Splunk-style Data Explorer — scoped to .sp-explorer */
.sp-explorer {
    font-size: 0.8125rem;
}

.sp-search-bar {
    display: flex;
    align-items: stretch;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.sp-search-input-wrap {
    flex: 1 1 320px;
    display: flex;
    align-items: center;
    background: var(--bg-input);
    border: 1px solid var(--border-color-strong);
    border-radius: var(--radius-sm);
    padding: 0 0.75rem;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.sp-search-input-wrap:focus-within {
    border-color: var(--border-focus);
    box-shadow: 0 0 0 2px var(--signal-info-bg);
}

.sp-prompt {
    font-family: var(--font-mono);
    font-size: 0.75rem;
    color: var(--accent-primary);
    font-weight: 600;
    margin-right: 0.5rem;
    white-space: nowrap;
    user-select: none;
}

.sp-search-input {
    width: 100%;
    border: 0;
    background: transparent;
    color: var(--text-primary);
    font-family: var(--font-mono);
    font-size: 0.8125rem;
    padding: 0.5rem 0;
    outline: none;
}

.sp-search-input::placeholder {
    color: var(--text-muted);
}

.sp-metrics-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.75rem;
}

@media (max-width: 767.98px) {
    .sp-metrics-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

.sp-metric {
    background: var(--bg-surface);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-sm);
    padding: 0.65rem 0.85rem;
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.5rem;
}

.sp-metric-label {
    font-family: var(--font-mono);
    font-size: 0.6875rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-secondary);
}

.sp-metric-value {
    font-family: var(--font-mono);
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--text-primary);
    line-height: 1;
}

.sp-metric-value.is-critical {
    color: var(--signal-critical);
}

.sp-dist-bar {
    height: 6px;
    width: 100%;
    background: var(--bg-surface-subtle);
    border: 1px solid var(--border-color);
    border-radius: 3px;
    overflow: hidden;
    display: flex;
}

.sp-dist-seg {
    height: 100%;
    transition: width 0.2s ease;
}

.sp-layout {
    display: grid;
    grid-template-columns: 230px minmax(0, 1fr);
    gap: 0.75rem;
    align-items: start;
}

@media (max-width: 991.98px) {
    .sp-layout {
        grid-template-columns: minmax(0, 1fr);
    }
}

.sp-sidebar {
    background: var(--bg-surface);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-sm);
    overflow: hidden;
}

.sp-sidebar-head {
    padding: 0.55rem 0.75rem;
    border-bottom: 1px solid var(--border-color);
    background: var(--bg-surface-subtle);
    font-family: var(--font-mono);
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--text-secondary);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.sp-facet-group {
    padding: 0.6rem 0.75rem;
    border-bottom: 1px solid var(--border-color);
}

.sp-facet-group:last-child {
    border-bottom: 0;
}

.sp-facet-title {
    font-family: var(--font-mono);
    font-size: 0.6875rem;
    font-weight: 600;
    color: var(--text-secondary);
    margin-bottom: 0.35rem;
}

.sp-facet-btn {
    width: 100%;
    border: 1px solid transparent;
    background: transparent;
    color: var(--text-primary);
    font-family: var(--font-mono);
    font-size: 0.75rem;
    padding: 0.25rem 0.4rem;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    cursor: pointer;
    text-align: left;
    transition: background-color 0.12s ease, border-color 0.12s ease;
}

.sp-facet-btn:hover {
    background: var(--bg-surface-hover);
}

.sp-facet-btn.active {
    background: var(--signal-info-bg);
    border-color: var(--tint-info-border);
    color: var(--signal-info);
    font-weight: 600;
}

.sp-facet-count {
    font-size: 0.6875rem;
    color: var(--text-muted);
    font-variant-numeric: tabular-nums;
}

.sp-facet-btn.active .sp-facet-count {
    color: var(--signal-info);
}

.sp-main {
    background: var(--bg-surface);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-sm);
    overflow: hidden;
    min-width: 0;
}

.sp-toolbar {
    padding: 0.45rem 0.75rem;
    border-bottom: 1px solid var(--border-color);
    background: var(--bg-surface-subtle);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.sp-tabs {
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.sp-tab {
    border: 0;
    border-bottom: 2px solid transparent;
    background: transparent;
    color: var(--text-secondary);
    font-family: var(--font-mono);
    font-size: 0.75rem;
    font-weight: 500;
    padding: 0.35rem 0.65rem;
    cursor: pointer;
    transition: color 0.12s ease, border-color 0.12s ease;
}

.sp-tab:hover {
    color: var(--text-primary);
}

.sp-tab.active {
    color: var(--accent-primary);
    border-bottom-color: var(--accent-primary);
    font-weight: 600;
}

.sp-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.sp-table {
    width: 100%;
    border-collapse: collapse;
    font-family: var(--font-mono);
    font-size: 0.75rem;
    margin: 0;
}

.sp-table thead th {
    position: sticky;
    top: 0;
    background: var(--bg-surface-subtle);
    color: var(--text-secondary);
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.5rem 0.65rem;
    border-bottom: 1px solid var(--border-color);
    white-space: nowrap;
    text-align: left;
}

.sp-table tbody tr.sp-row {
    border-bottom: 1px solid var(--border-color);
    cursor: pointer;
    transition: background-color 0.1s ease;
}

.sp-table tbody tr.sp-row:hover {
    background: var(--bg-surface-hover);
}

.sp-table tbody tr.sp-row.is-expanded {
    background: var(--bg-surface-subtle);
}

.sp-table tbody td {
    padding: 0.48rem 0.65rem;
    color: var(--text-primary);
    vertical-align: middle;
    white-space: nowrap;
}

.sp-table tbody tr.sp-detail-row {
    background: var(--bg-surface-subtle);
    border-bottom: 1px solid var(--border-color-strong);
}

.sp-table tbody tr.sp-detail-row td {
    padding: 0.75rem 1rem 0.85rem 2.25rem;
    white-space: normal;
}

.sp-chevron {
    display: inline-block;
    width: 14px;
    color: var(--text-muted);
    transition: transform 0.15s ease;
}

.sp-row.is-expanded .sp-chevron {
    transform: rotate(90deg);
    color: var(--accent-primary);
}

.sp-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.12rem 0.45rem;
    border-radius: 3px;
    font-size: 0.65rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    border: 1px solid var(--border-color);
    background: var(--bg-surface-subtle);
    color: var(--text-secondary);
}

.sp-pill-account {
    color: var(--cat-auth);
    border-color: var(--tint-info-border);
    background: var(--signal-info-bg);
}

.sp-pill-ip {
    color: var(--cat-network);
    border-color: var(--tint-high-border);
    background: var(--bg-high);
}

.sp-pill-device {
    color: var(--cat-system);
    border-color: var(--tint-low-border);
    background: var(--bg-low);
}

.sp-pill-flagged {
    color: var(--signal-critical);
    border-color: var(--tint-critical-border);
    background: var(--bg-critical);
}

.sp-pill-normal {
    color: var(--text-secondary);
    border-color: var(--border-color);
    background: transparent;
}

.sp-event-bar-wrap {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.45rem;
    min-width: 72px;
}

.sp-event-bar {
    width: 44px;
    height: 4px;
    background: var(--border-color);
    border-radius: 2px;
    overflow: hidden;
    display: inline-block;
}

.sp-event-bar-fill {
    display: block;
    height: 100%;
    background: var(--accent-primary);
}

.sp-event-bar-fill.is-flagged {
    background: var(--signal-critical);
}

.sp-kv-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
    gap: 0.4rem 1rem;
    margin-bottom: 0.75rem;
    padding-bottom: 0.65rem;
    border-bottom: 1px dashed var(--border-color-strong);
}

.sp-kv-key {
    color: var(--text-muted);
    font-size: 0.6875rem;
    margin-right: 0.35rem;
}

.sp-kv-val {
    color: var(--text-primary);
    font-size: 0.75rem;
    word-break: break-all;
}

.sp-raw-json {
    margin: 0;
    padding: 0.85rem;
    max-height: 560px;
    overflow: auto;
    background: var(--bg-page);
    color: var(--text-primary);
    font-family: var(--font-mono);
    font-size: 0.75rem;
    line-height: 1.5;
}

.sp-empty {
    padding: 2.5rem 1rem;
    text-align: center;
    color: var(--text-secondary);
    font-family: var(--font-mono);
    font-size: 0.8125rem;
}

.sp-copy-btn {
    border: 0;
    background: transparent;
    color: var(--text-muted);
    padding: 0 0.2rem;
    cursor: pointer;
    font-size: 0.7rem;
}

.sp-copy-btn:hover {
    color: var(--accent-primary);
}

.sp-neighbor-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    border: 1px solid var(--border-color);
    background: var(--bg-surface);
    color: var(--text-primary);
    border-radius: 3px;
    padding: 0.2rem 0.5rem;
    font-size: 0.7rem;
    cursor: pointer;
    transition: border-color 0.12s ease, color 0.12s ease;
}

.sp-neighbor-chip:hover {
    border-color: var(--accent-primary);
    color: var(--accent-primary);
}

.sp-active-chips {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: wrap;
}

.sp-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.12rem 0.45rem;
    border-radius: 3px;
    background: var(--signal-info-bg);
    border: 1px solid var(--tint-info-border);
    color: var(--signal-info);
    font-family: var(--font-mono);
    font-size: 0.6875rem;
}

.sp-chip button {
    border: 0;
    background: transparent;
    color: inherit;
    padding: 0;
    line-height: 1;
    cursor: pointer;
}
</style>

<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow">Step 03 &bull; Entity Data Explorer</span>
        <h1 class="tl-page-title">Entity Search &amp; Correlation</h1>
        <p class="tl-page-subtitle">
            Minimal Splunk-style log explorer for inspecting accounts, IP addresses, endpoints, and correlation links.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/investigations/<?= $invId ?>/timeline" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-clock-history" aria-hidden="true"></i> Timeline
        </a>
        <a href="/investigations/<?= $invId ?>/detections" class="btn btn-outline-danger btn-sm">
            Anomaly Flags <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</div>

<div class="sp-explorer d-flex flex-column gap-3">
    <!-- Splunk-style Search Bar -->
    <div class="sp-search-bar">
        <div class="sp-search-input-wrap">
            <span class="sp-prompt">search &gt;</span>
            <input
                type="search"
                id="spSearchInput"
                class="sp-search-input"
                placeholder="Filter entities or links (e.g. type=ip status=flagged admin 192.168)"
                aria-label="Search entities and correlations"
                autocomplete="off"
                spellcheck="false"
            >
        </div>
        <select id="spSortSelect" class="form-select form-select-sm font-mono" style="width: auto;" aria-label="Sort results">
            <option value="events_desc">Events &darr;</option>
            <option value="events_asc">Events &uarr;</option>
            <option value="links_desc">Links &darr;</option>
            <option value="last_seen_desc">Last Seen &darr;</option>
            <option value="value_asc">Value A&ndash;Z</option>
        </select>
        <div class="btn-group btn-group-sm" role="group" aria-label="Export filtered data">
            <button type="button" class="btn btn-outline-secondary font-mono" id="spExportCsvBtn" title="Export filtered rows as CSV">
                <i class="bi bi-download me-1" aria-hidden="true"></i>CSV
            </button>
            <button type="button" class="btn btn-outline-secondary font-mono" id="spExportJsonBtn" title="Export filtered rows as JSON">
                JSON
            </button>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary font-mono" id="spResetBtn">Clear</button>
    </div>

    <!-- Summary Strip -->
    <div class="sp-metrics-strip">
        <div class="sp-metric">
            <span class="sp-metric-label">Entities</span>
            <span class="sp-metric-value" id="spStatEntities"><?= (int)$summary['total_entities'] ?></span>
        </div>
        <div class="sp-metric">
            <span class="sp-metric-label">Flagged</span>
            <span class="sp-metric-value <?= (int)$summary['flagged_entities'] > 0 ? 'is-critical' : '' ?>" id="spStatFlagged"><?= (int)$summary['flagged_entities'] ?></span>
        </div>
        <div class="sp-metric">
            <span class="sp-metric-label">Correlations</span>
            <span class="sp-metric-value" id="spStatLinks"><?= (int)$summary['total_links'] ?></span>
        </div>
        <div class="sp-metric">
            <span class="sp-metric-label">Event Hits</span>
            <span class="sp-metric-value" id="spStatEvents"><?= (int)$summary['total_events'] ?></span>
        </div>
    </div>

    <!-- Subtle Distribution Bar -->
    <div class="sp-dist-bar" id="spDistBar" title="Distribution of matching entities by type and flag status" aria-hidden="true"></div>

    <!-- Main 2-column Splunk Layout -->
    <div class="sp-layout">
        <!-- Left Fields Sidebar -->
        <aside class="sp-sidebar" aria-label="Interesting Fields">
            <div class="sp-sidebar-head">
                <span>Fields</span>
                <span id="spFieldMatchHint" class="text-muted">All</span>
            </div>

            <div class="sp-facet-group">
                <div class="sp-facet-title">status</div>
                <div id="spFacetStatus"></div>
            </div>

            <div class="sp-facet-group">
                <div class="sp-facet-title">type</div>
                <div id="spFacetType"></div>
            </div>

            <div class="sp-facet-group">
                <div class="sp-facet-title">relation</div>
                <div id="spFacetRelation"></div>
            </div>
        </aside>

        <!-- Right Data Panel -->
        <section class="sp-main" aria-label="Entity Explorer Results">
            <div class="sp-toolbar">
                <div class="sp-tabs" role="tablist">
                    <button type="button" class="sp-tab active" role="tab" aria-selected="true" data-tab="entities">
                        Entities (<span id="spCountEntities"><?= count($entities) ?></span>)
                    </button>
                    <button type="button" class="sp-tab" role="tab" aria-selected="false" data-tab="links">
                        Correlations (<span id="spCountLinks"><?= count($links) ?></span>)
                    </button>
                    <button type="button" class="sp-tab" role="tab" aria-selected="false" data-tab="raw">
                        Raw JSON
                    </button>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="sp-active-chips" id="spActiveChips"></div>
                    <span class="font-mono text-secondary" style="font-size: 0.7rem;" id="spStatusText" role="status"></span>
                </div>
            </div>

            <!-- Entities Table Pane -->
            <div id="spPaneEntities" class="sp-table-wrap">
                <table class="sp-table" aria-label="Entities Table">
                    <thead>
                        <tr>
                            <th style="width: 28px;"></th>
                            <th>Entity</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th class="text-end">Events</th>
                            <th class="text-end">Links</th>
                            <th>First Seen</th>
                            <th>Last Seen</th>
                            <th class="text-end">Pivot</th>
                        </tr>
                    </thead>
                    <tbody id="spEntitiesTbody"></tbody>
                </table>
                <div id="spEntitiesEmpty" class="sp-empty" hidden>No matching entities found.</div>
            </div>

            <!-- Correlations (Links) Table Pane -->
            <div id="spPaneLinks" class="sp-table-wrap" hidden>
                <table class="sp-table" aria-label="Correlations Table">
                    <thead>
                        <tr>
                            <th>Source</th>
                            <th>Type</th>
                            <th>Relation</th>
                            <th>Target</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th class="text-end">Weight</th>
                        </tr>
                    </thead>
                    <tbody id="spLinksTbody"></tbody>
                </table>
                <div id="spLinksEmpty" class="sp-empty" hidden>No matching correlation links found.</div>
            </div>

            <!-- Raw JSON Pane -->
            <div id="spPaneRaw" hidden>
                <pre class="sp-raw-json" id="spRawJson"></pre>
            </div>
        </section>
    </div>
</div>

<script id="spExplorerData" type="application/json"><?= $payloadJson ?></script>
<script>
(function() {
    'use strict';

    const dataEl = document.getElementById('spExplorerData');
    let payload = { investigation_id: <?= $invId ?>, entities: [], links: [], summary: {} };
    try {
        payload = JSON.parse(dataEl ? dataEl.textContent : '{}');
    } catch (e) {
        payload = { investigation_id: <?= $invId ?>, entities: [], links: [], summary: {} };
    }

    const invId = Number(payload.investigation_id || <?= $invId ?>);
    const allEntities = Array.isArray(payload.entities) ? payload.entities : [];
    const allLinks = Array.isArray(payload.links) ? payload.links : [];

    const state = {
        query: '',
        status: '',
        type: '',
        relation: '',
        sort: 'events_desc',
        tab: 'entities',
        expanded: new Set(),
    };

    const el = {
        search: document.getElementById('spSearchInput'),
        sort: document.getElementById('spSortSelect'),
        reset: document.getElementById('spResetBtn'),
        exportCsv: document.getElementById('spExportCsvBtn'),
        exportJson: document.getElementById('spExportJsonBtn'),
        statEntities: document.getElementById('spStatEntities'),
        statFlagged: document.getElementById('spStatFlagged'),
        statLinks: document.getElementById('spStatLinks'),
        statEvents: document.getElementById('spStatEvents'),
        distBar: document.getElementById('spDistBar'),
        fieldHint: document.getElementById('spFieldMatchHint'),
        facetStatus: document.getElementById('spFacetStatus'),
        facetType: document.getElementById('spFacetType'),
        facetRelation: document.getElementById('spFacetRelation'),
        activeChips: document.getElementById('spActiveChips'),
        statusText: document.getElementById('spStatusText'),
        countEntities: document.getElementById('spCountEntities'),
        countLinks: document.getElementById('spCountLinks'),
        entitiesTbody: document.getElementById('spEntitiesTbody'),
        entitiesEmpty: document.getElementById('spEntitiesEmpty'),
        linksTbody: document.getElementById('spLinksTbody'),
        linksEmpty: document.getElementById('spLinksEmpty'),
        rawJson: document.getElementById('spRawJson'),
        paneEntities: document.getElementById('spPaneEntities'),
        paneLinks: document.getElementById('spPaneLinks'),
        paneRaw: document.getElementById('spPaneRaw'),
    };

    function escHtml(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtTs(ts) {
        if (!ts) return '—';
        return String(ts).replace('T', ' ').substring(0, 19);
    }

    function typeBadge(type) {
        const t = String(type || 'other').toLowerCase();
        const cls = t === 'account' ? 'sp-pill-account'
                  : t === 'ip' ? 'sp-pill-ip'
                  : t === 'device' ? 'sp-pill-device'
                  : '';
        return `<span class="sp-pill ${cls}">${escHtml(t)}</span>`;
    }

    function statusBadge(isSuspect) {
        return isSuspect
            ? '<span class="sp-pill sp-pill-flagged">flagged</span>'
            : '<span class="sp-pill sp-pill-normal">normal</span>';
    }

    function timelineHref(type, value) {
        const param = ['ip', 'device', 'account'].includes(type) ? type : 'q';
        return `/investigations/${invId}/timeline?${param}=${encodeURIComponent(value)}`;
    }

    // Parse inline Splunk-style tokens like type=ip, status:flagged, relation=used_device
    function parseQuery(raw) {
        const tokens = { type: '', status: '', relation: '', terms: [] };
        const parts = String(raw || '').trim().split(/\s+/).filter(Boolean);
        for (const p of parts) {
            const m = p.match(/^([a-z_]+)[:=](.+)$/i);
            if (m) {
                const k = m[1].toLowerCase();
                const v = m[2].toLowerCase();
                if (k === 'type' || k === 'status' || k === 'relation') {
                    tokens[k] = v;
                    continue;
                }
            }
            tokens.terms.push(p.toLowerCase());
        }
        return tokens;
    }

    function getEffectiveFilters() {
        const parsed = parseQuery(state.query);
        return {
            type: state.type || parsed.type,
            status: state.status || parsed.status,
            relation: state.relation || parsed.relation,
            terms: parsed.terms,
        };
    }

    function filterData() {
        const f = getEffectiveFilters();

        const entities = allEntities.filter(ent => {
            if (f.type && String(ent.type).toLowerCase() !== f.type) return false;
            if (f.status === 'flagged' && !ent.is_suspect) return false;
            if (f.status === 'normal' && ent.is_suspect) return false;
            if (f.relation) {
                const hasRel = (ent.neighbors || []).some(n => String(n.relation_type).toLowerCase() === f.relation);
                if (!hasRel) return false;
            }
            if (f.terms.length > 0) {
                const hay = [
                    ent.value,
                    ent.type,
                    ent.is_suspect ? 'flagged suspect critical' : 'normal clean',
                    ...(ent.neighbors || []).map(n => `${n.value} ${n.relation_type}`),
                ].join(' ').toLowerCase();
                if (!f.terms.every(t => hay.includes(t))) return false;
            }
            return true;
        });

        entities.sort((a, b) => {
            switch (state.sort) {
                case 'events_asc': return a.event_count - b.event_count;
                case 'links_desc': return b.link_count - a.link_count || b.event_count - a.event_count;
                case 'last_seen_desc': return String(b.last_seen).localeCompare(String(a.last_seen));
                case 'value_asc': return String(a.value).localeCompare(String(b.value));
                case 'events_desc':
                default:
                    return b.event_count - a.event_count || String(a.value).localeCompare(String(b.value));
            }
        });

        const links = allLinks.filter(lnk => {
            if (f.type && String(lnk.source_type).toLowerCase() !== f.type && String(lnk.target_type).toLowerCase() !== f.type) return false;
            if (f.status === 'flagged' && !lnk.is_suspect) return false;
            if (f.status === 'normal' && lnk.is_suspect) return false;
            if (f.relation && String(lnk.relation_type).toLowerCase() !== f.relation) return false;
            if (f.terms.length > 0) {
                const hay = `${lnk.source_value} ${lnk.source_type} ${lnk.relation_type} ${lnk.target_value} ${lnk.target_type} ${lnk.is_suspect ? 'flagged' : 'normal'}`.toLowerCase();
                if (!f.terms.every(t => hay.includes(t))) return false;
            }
            return true;
        });

        return { entities, links, filters: f };
    }

    function renderFacets(container, entries, activeValue, onToggle) {
        if (entries.length === 0) {
            container.innerHTML = '<div class="text-muted font-mono" style="font-size: 0.7rem;">None</div>';
            return;
        }
        container.innerHTML = entries.map(([val, count]) => {
            const isActive = activeValue === val;
            return `<button type="button" class="sp-facet-btn ${isActive ? 'active' : ''}" data-val="${escHtml(val)}">
                <span class="text-truncate">${escHtml(val)}</span>
                <span class="sp-facet-count">${count}</span>
            </button>`;
        }).join('');
        container.querySelectorAll('.sp-facet-btn').forEach(btn => {
            btn.addEventListener('click', () => onToggle(btn.getAttribute('data-val') || ''));
        });
    }

    function renderSidebar() {
        const statusCounts = [
            ['flagged', allEntities.filter(e => e.is_suspect).length],
            ['normal', allEntities.filter(e => !e.is_suspect).length],
        ].filter(([, c]) => c > 0);

        const typeMap = {};
        allEntities.forEach(e => {
            const k = String(e.type || 'other').toLowerCase();
            typeMap[k] = (typeMap[k] || 0) + 1;
        });
        const typeCounts = Object.entries(typeMap).sort((a, b) => b[1] - a[1]);

        const relMap = {};
        allLinks.forEach(l => {
            const k = String(l.relation_type || 'linked').toLowerCase();
            relMap[k] = (relMap[k] || 0) + 1;
        });
        const relCounts = Object.entries(relMap).sort((a, b) => b[1] - a[1]);

        renderFacets(el.facetStatus, statusCounts, state.status, val => {
            state.status = state.status === val ? '' : val;
            render();
        });
        renderFacets(el.facetType, typeCounts, state.type, val => {
            state.type = state.type === val ? '' : val;
            render();
        });
        renderFacets(el.facetRelation, relCounts, state.relation, val => {
            state.relation = state.relation === val ? '' : val;
            render();
        });
    }

    function renderActiveChips(filters) {
        const chips = [];
        if (state.status) chips.push(['status', state.status]);
        if (state.type) chips.push(['type', state.type]);
        if (state.relation) chips.push(['relation', state.relation]);

        el.activeChips.innerHTML = chips.map(([k, v]) =>
            `<span class="sp-chip">${escHtml(k)}=${escHtml(v)} <button type="button" data-clear="${escHtml(k)}" aria-label="Remove ${escHtml(k)} filter">&times;</button></span>`
        ).join('');

        el.activeChips.querySelectorAll('button[data-clear]').forEach(btn => {
            btn.addEventListener('click', () => {
                const k = btn.getAttribute('data-clear');
                if (k === 'status') state.status = '';
                if (k === 'type') state.type = '';
                if (k === 'relation') state.relation = '';
                render();
            });
        });

        const hasFilter = Boolean(filters.type || filters.status || filters.relation || filters.terms.length);
        el.fieldHint.textContent = hasFilter ? 'Filtered' : 'All';
    }

    function renderEntitiesTable(entities) {
        if (entities.length === 0) {
            el.entitiesTbody.innerHTML = '';
            el.entitiesEmpty.hidden = false;
            return;
        }
        el.entitiesEmpty.hidden = true;

        const maxEvents = Math.max(1, ...entities.map(e => Number(e.event_count || 0)));
        const rowsHtml = [];

        for (const ent of entities) {
            const id = ent.id;
            const expanded = state.expanded.has(id);
            const pct = Math.max(4, Math.round((Number(ent.event_count || 0) / maxEvents) * 100));

            rowsHtml.push(`
                <tr class="sp-row ${expanded ? 'is-expanded' : ''}" data-entity-id="${id}" tabindex="0" aria-expanded="${expanded ? 'true' : 'false'}">
                    <td><span class="sp-chevron" aria-hidden="true">&#9656;</span></td>
                    <td>
                        <span class="fw-semibold">${escHtml(ent.value)}</span>
                        <button type="button" class="sp-copy-btn" data-copy="${escHtml(ent.value)}" title="Copy value" aria-label="Copy ${escHtml(ent.value)}">
                            <i class="bi bi-clipboard" aria-hidden="true"></i>
                        </button>
                    </td>
                    <td>${typeBadge(ent.type)}</td>
                    <td>${statusBadge(ent.is_suspect)}</td>
                    <td class="text-end">
                        <span class="sp-event-bar-wrap">
                            <span class="sp-event-bar" aria-hidden="true"><span class="sp-event-bar-fill ${ent.is_suspect ? 'is-flagged' : ''}" style="width:${pct}%"></span></span>
                            <span>${Number(ent.event_count || 0)}</span>
                        </span>
                    </td>
                    <td class="text-end">${Number(ent.link_count || 0)}</td>
                    <td class="text-secondary">${escHtml(fmtTs(ent.first_seen))}</td>
                    <td class="text-secondary">${escHtml(fmtTs(ent.last_seen))}</td>
                    <td class="text-end">
                        <a href="${escHtml(timelineHref(ent.type, ent.value))}" class="sp-pivot-link text-decoration-none" title="Filter in Timeline" onclick="event.stopPropagation();">
                            Timeline &rarr;
                        </a>
                    </td>
                </tr>
            `);

            if (expanded) {
                const neighbors = Array.isArray(ent.neighbors) ? ent.neighbors : [];
                const neighborsHtml = neighbors.length
                    ? neighbors.map(n => `
                        <button type="button" class="sp-neighbor-chip" data-pivot-val="${escHtml(n.value)}">
                            <span class="text-muted">${n.direction === 'out' ? '&rarr;' : '&larr;'}</span>
                            <span>${escHtml(n.relation_type)}</span>
                            <span class="fw-semibold">${escHtml(n.value)}</span>
                            <span class="text-muted">(${Number(n.weight || 1)})</span>
                        </button>
                    `).join('')
                    : '<span class="text-muted">No direct correlation links.</span>';

                rowsHtml.push(`
                    <tr class="sp-detail-row">
                        <td colspan="9">
                            <div class="sp-kv-grid">
                                <div><span class="sp-kv-key">entity_id=</span><span class="sp-kv-val">${id}</span></div>
                                <div><span class="sp-kv-key">type=</span><span class="sp-kv-val">${escHtml(ent.type)}</span></div>
                                <div><span class="sp-kv-key">value=</span><span class="sp-kv-val">${escHtml(ent.value)}</span></div>
                                <div><span class="sp-kv-key">status=</span><span class="sp-kv-val">${ent.is_suspect ? 'flagged' : 'normal'}</span></div>
                                <div><span class="sp-kv-key">event_count=</span><span class="sp-kv-val">${Number(ent.event_count || 0)}</span></div>
                                <div><span class="sp-kv-key">degree=</span><span class="sp-kv-val">${Number(ent.link_count || 0)}</span></div>
                                <div><span class="sp-kv-key">first_seen=</span><span class="sp-kv-val">${escHtml(fmtTs(ent.first_seen))}</span></div>
                                <div><span class="sp-kv-key">last_seen=</span><span class="sp-kv-val">${escHtml(fmtTs(ent.last_seen))}</span></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="sp-kv-key">connected (${neighbors.length}):</span>
                                    ${neighborsHtml}
                                </div>
                                <a href="${escHtml(timelineHref(ent.type, ent.value))}" class="btn btn-sm btn-outline-secondary font-mono" style="font-size: 0.7rem;">
                                    Open in Timeline <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                `);
            }
        }

        el.entitiesTbody.innerHTML = rowsHtml.join('');

        el.entitiesTbody.querySelectorAll('tr.sp-row').forEach(row => {
            const toggle = () => {
                const id = Number(row.getAttribute('data-entity-id'));
                if (state.expanded.has(id)) state.expanded.delete(id);
                else state.expanded.add(id);
                render();
                el.entitiesTbody.querySelector('[data-entity-id="' + id + '"]')?.focus({preventScroll:true});
            };
            row.addEventListener('click', toggle);
            row.addEventListener('keydown', e => {
                if (e.target !== row) return;
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    toggle();
                }
            });
        });

        el.entitiesTbody.querySelectorAll('.sp-copy-btn').forEach(btn => {
            btn.addEventListener('click', async e => {
                e.stopPropagation();
                try {
                    await navigator.clipboard.writeText(btn.getAttribute('data-copy') || '');
                    el.statusText.textContent = 'Value copied.';
                    const icon = btn.querySelector('i');
                    if (icon) {
                        icon.className = 'bi bi-check2 text-success';
                        setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 900);
                    }
                } catch {
                    el.statusText.textContent = 'Copy unavailable. Select the text and copy it manually.';
                }
            });
        });

        el.entitiesTbody.querySelectorAll('.sp-neighbor-chip').forEach(btn => {
            btn.addEventListener('click', e => {
                e.stopPropagation();
                const val = btn.getAttribute('data-pivot-val') || '';
                state.query = val;
                el.search.value = val;
                render();
            });
        });
    }

    function renderLinksTable(links) {
        if (links.length === 0) {
            el.linksTbody.innerHTML = '';
            el.linksEmpty.hidden = false;
            return;
        }
        el.linksEmpty.hidden = true;

        el.linksTbody.innerHTML = links.map(lnk => `
            <tr class="sp-row">
                <td class="fw-semibold">${escHtml(lnk.source_value)}</td>
                <td>${typeBadge(lnk.source_type)}</td>
                <td><span class="text-secondary">${escHtml(lnk.relation_type)}</span></td>
                <td class="fw-semibold">${escHtml(lnk.target_value)}</td>
                <td>${typeBadge(lnk.target_type)}</td>
                <td>${statusBadge(lnk.is_suspect)}</td>
                <td class="text-end">${Number(lnk.weight || 1)}</td>
            </tr>
        `).join('');
    }

    function renderDistBar(entities) {
        const total = entities.length;
        if (total === 0) {
            el.distBar.innerHTML = '';
            return;
        }
        const accounts = entities.filter(e => e.type === 'account' && !e.is_suspect).length;
        const ips = entities.filter(e => e.type === 'ip' && !e.is_suspect).length;
        const devices = entities.filter(e => e.type === 'device' && !e.is_suspect).length;
        const flagged = entities.filter(e => e.is_suspect).length;
        const seg = (count, color, label) => count > 0
            ? `<div class="sp-dist-seg" style="width:${(count / total) * 100}%; background:${color};" title="${label}: ${count}"></div>`
            : '';
        el.distBar.innerHTML =
            seg(flagged, 'var(--signal-critical)', 'Flagged') +
            seg(accounts, 'var(--cat-auth)', 'Accounts') +
            seg(ips, 'var(--cat-network)', 'IPs') +
            seg(devices, 'var(--cat-system)', 'Devices');
    }

    function render() {
        const { entities, links, filters } = filterData();
        const flaggedCount = entities.filter(e => e.is_suspect).length;
        const totalEvents = entities.reduce((sum, e) => sum + Number(e.event_count || 0), 0);

        el.statEntities.textContent = String(entities.length);
        el.statFlagged.textContent = String(flaggedCount);
        el.statFlagged.classList.toggle('is-critical', flaggedCount > 0);
        el.statLinks.textContent = String(links.length);
        el.statEvents.textContent = String(totalEvents);

        el.countEntities.textContent = String(entities.length);
        el.countLinks.textContent = String(links.length);
        el.statusText.textContent = `${entities.length} of ${allEntities.length} entities`;

        renderSidebar();
        renderActiveChips(filters);
        renderDistBar(entities);
        if (state.tab === 'entities') renderEntitiesTable(entities);
        if (state.tab === 'links') renderLinksTable(links);
        if (state.tab === 'raw') el.rawJson.textContent = JSON.stringify({ entities, links }, null, 2);

        el.paneEntities.hidden = state.tab !== 'entities';
        el.paneLinks.hidden = state.tab !== 'links';
        el.paneRaw.hidden = state.tab !== 'raw';
    }

    function downloadFile(filename, content, mime) {
        const blob = new Blob([content], { type: mime });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    function csvCell(v) {
        const raw = String(v ?? '');
        // Spreadsheet programs may execute values even inside quoted CSV fields.
        // The JSON export remains a verbatim representation of the filtered data.
        const s = /^[\t\r\n]|^\s*[=+@-]/u.test(raw) ? "'" + raw : raw;
        return /[",\n\r]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
    }

    let searchFrame;
    el.search.addEventListener('input', () => {
        state.query = el.search.value;
        cancelAnimationFrame(searchFrame);
        searchFrame = requestAnimationFrame(render);
    });

    el.sort.addEventListener('change', () => {
        state.sort = el.sort.value;
        render();
    });

    el.reset.addEventListener('click', () => {
        state.query = '';
        state.status = '';
        state.type = '';
        state.relation = '';
        state.expanded.clear();
        el.sort.value = state.sort = 'events_desc';
        el.search.value = '';
        render();
    });

    const tabs = [...document.querySelectorAll('.sp-tab')];
    tabs.forEach((btn, i) => {
        btn.tabIndex = i === 0 ? 0 : -1;
        btn.addEventListener('keydown', event => {
            const index = { ArrowLeft: (i + tabs.length - 1) % tabs.length,
                ArrowRight: (i + 1) % tabs.length, Home: 0, End: tabs.length - 1 }[event.key];
            if (index === undefined) return;
            event.preventDefault();
            tabs[index].click();
            tabs[index].focus();
        });
        btn.addEventListener('click', () => {
            state.tab = btn.getAttribute('data-tab') || 'entities';
            document.querySelectorAll('.sp-tab').forEach(b => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.tabIndex = active ? 0 : -1;
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            render();
        });
    });

    el.exportCsv.addEventListener('click', () => {
        const { entities, links } = filterData();
        if (state.tab === 'links') {
            const rows = [['source', 'source_type', 'relation_type', 'target', 'target_type', 'status', 'weight']];
            links.forEach(l => rows.push([l.source_value, l.source_type, l.relation_type, l.target_value, l.target_type, l.is_suspect ? 'flagged' : 'normal', l.weight]));
            downloadFile(`investigation-${invId}-correlations.csv`, rows.map(r => r.map(csvCell).join(',')).join('\n'), 'text/csv;charset=utf-8;');
        } else {
            const rows = [['entity', 'type', 'status', 'event_count', 'link_count', 'first_seen', 'last_seen']];
            entities.forEach(e => rows.push([e.value, e.type, e.is_suspect ? 'flagged' : 'normal', e.event_count, e.link_count, e.first_seen, e.last_seen]));
            downloadFile(`investigation-${invId}-entities.csv`, rows.map(r => r.map(csvCell).join(',')).join('\n'), 'text/csv;charset=utf-8;');
        }
    });

    el.exportJson.addEventListener('click', () => {
        const { entities, links } = filterData();
        downloadFile(`investigation-${invId}-entities.json`, JSON.stringify({ entities, links }, null, 2), 'application/json');
    });

    render();
})();
</script>
