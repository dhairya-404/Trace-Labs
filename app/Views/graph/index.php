<div class="tl-page-header">
    <div>
        <span class="tl-eyebrow">Step 03 &bull; Topological Correlation</span>
        <h1 class="tl-page-title">Entity Relationship Graph</h1>
        <p class="tl-page-subtitle">
            Topological network correlating identity accounts, internal hosts, and remote IP addresses.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/investigations/<?= (int)$investigation['id'] ?>/timeline" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-clock-history" aria-hidden="true"></i> Timeline
        </a>
        <a href="/investigations/<?= (int)$investigation['id'] ?>/detections" class="btn btn-outline-danger btn-sm">
            Anomaly Flags <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Graph Canvas -->
    <div class="col-lg-9">
        <div class="card" style="overflow: hidden;">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <!-- Legend -->
                <div class="d-flex align-items-center gap-3" style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-secondary);">
                    <span class="d-flex align-items-center gap-1">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--cat-auth); display: inline-block;"></span> Account
                    </span>
                    <span class="d-flex align-items-center gap-1">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--ink-muted); display: inline-block;"></span> Internal IP
                    </span>
                    <span class="d-flex align-items-center gap-1">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--cat-network); display: inline-block;"></span> External IP
                    </span>
                    <span class="d-flex align-items-center gap-1">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--cat-system); display: inline-block;"></span> Endpoint
                    </span>
                    <span class="d-flex align-items-center gap-1" style="color: var(--signal-critical);">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--signal-critical); display: inline-block;"></span> Flagged
                    </span>
                </div>

                <!-- Graph Actions -->
                <div class="d-flex align-items-center gap-2">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cyZoom(0.25)" title="Zoom in"><i class="bi bi-zoom-in"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cyZoom(-0.25)" title="Zoom out"><i class="bi bi-zoom-out"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cyFit()">Fit</button>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-sm btn-outline-secondary active" onclick="changeLayout('concentric')">Concentric</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="changeLayout('cose')">Force</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="changeLayout('breadthfirst')">Tree</button>
                    </div>
                </div>
            </div>

            <div class="card-body p-0" style="background-color: var(--bg-sheet);">
                <div id="cy" style="height: 560px; width: 100%;"></div>
            </div>
        </div>
    </div>

    <!-- Entity Inspector -->
    <div class="col-lg-3">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Entity Inspector</span>
            </div>
            <div class="card-body p-3" id="inspectorContent" style="font-family: var(--font-mono);">
                <div class="text-center" style="padding: var(--sp-8) 0; color: var(--ink-muted);">
                    <i class="bi bi-crosshair" style="font-size: 1.5rem; display: block; margin-bottom: var(--sp-2);"></i>
                    <p style="font-size: var(--text-sm); margin: 0;">Click any node on the graph to inspect forensic properties and linked edges.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let cyInstance = null;

/* Theme-aware palette: reads CSS tokens so the graph follows light/dark */
function graphPalette() {
    const css = (name, fallback) => (getComputedStyle(document.documentElement).getPropertyValue(name) || fallback).trim();
    return {
        label:      css('--ink-secondary', '#57534E'),
        nodeBorder: css('--bg-sheet', '#FFFFFF'),
        suspect:    css('--signal-critical', '#B91C1C'),
        select:     css('--focus-ring', '#1D4ED8'),
        edge:       css('--rule-strong', '#D6D3D1')
    };
}

function cyStyles(p) {
    return [
        {
            selector: 'node',
            style: {
                'background-color': 'data(node_color)',
                'label': 'data(label)',
                'color': p.label,
                'font-size': '10px',
                'font-family': 'JetBrains Mono, monospace',
                'text-valign': 'bottom',
                'text-margin-y': 4,
                'width': 16,
                'height': 16,
                'border-width': 2,
                'border-color': p.nodeBorder
            }
        },
        {
            selector: 'node[?is_suspect]',
            style: {
                'background-color': p.suspect,
                'border-color': p.suspect,
                'border-width': 2,
                'width': 20,
                'height': 20
            }
        },
        {
            selector: 'node:selected',
            style: {
                'border-color': p.select,
                'border-width': 3
            }
        },
        {
            selector: 'edge',
            style: {
                'width': 1,
                'line-color': p.edge,
                'target-arrow-color': p.edge,
                'target-arrow-shape': 'triangle',
                'curve-style': 'bezier',
                'opacity': 0.8,
                'arrow-scale': 0.7
            }
        },
        {
            selector: '.highlighted',
            style: {
                'line-color': p.select,
                'target-arrow-color': p.select,
                'width': 2,
                'opacity': 1.0
            }
        }
    ];
}

window.addEventListener('tracelab-theme-change', function() {
    if (cyInstance) cyInstance.style(cyStyles(graphPalette()));
});

document.addEventListener('DOMContentLoaded', function() {
    fetch('/investigations/<?= $investigation['id'] ?>/graph/data')
        .then(res => res.json())
        .then(elements => {
            if (elements.length === 0) {
                document.getElementById('cy').innerHTML = '<div class="text-center" style="padding: 48px 0; color: var(--ink-secondary); font-size: var(--text-sm);">No entities mapped. Ingest an activity file first.</div>';
                return;
            }

            cyInstance = cytoscape({
                container: document.getElementById('cy'),
                elements: elements,
                style: cyStyles(graphPalette()),
                layout: {
                    name: 'concentric',
                    padding: 40,
                    animate: false
                }
            });

            cyInstance.on('tap', 'node', function(evt) {
                const node = evt.target;
                const d = node.data();

                cyInstance.elements().removeClass('highlighted');
                node.connectedEdges().addClass('highlighted');
                const neighbors = node.neighborhood().nodes();

                const neighborItems = [];
                neighbors.forEach(n => {
                    const nd = n.data();
                    neighborItems.push(`
                        <div style="display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px solid var(--rule-hairline); font-size: var(--text-xs);">
                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-right: 8px; color: var(--ink-primary);">${nd.label}</span>
                            <span style="text-transform: uppercase; color: var(--ink-muted); font-size: 10px;">${nd.type}</span>
                        </div>
                    `);
                });

                const inspector = document.getElementById('inspectorContent');
                inspector.innerHTML = `
                    <div style="margin-bottom: var(--sp-3);">
                        <div style="text-transform: uppercase; color: var(--ink-muted); font-size: var(--text-xs); letter-spacing: 0.06em; margin-bottom: 2px;">${d.type}</div>
                        <div style="font-weight: 600; color: var(--ink-primary); word-break: break-all; font-size: var(--text-base);">${d.label}</div>
                        <div style="margin-top: var(--sp-1);">
                            ${d.is_suspect
                                ? '<span style="background: var(--bg-critical); color: var(--signal-critical); border: 1px solid var(--tint-critical-border); font-size: var(--text-xs); font-weight: 600; padding: 2px 8px; border-radius: 2px; text-transform: uppercase;">Flagged</span>'
                                : '<span style="background: var(--bg-ruled); color: var(--ink-secondary); border: 1px solid var(--rule-hairline); font-size: var(--text-xs); padding: 2px 8px; border-radius: 2px;">Normal</span>'}
                        </div>
                    </div>

                    <div style="border-top: 1px solid var(--rule-hairline); border-bottom: 1px solid var(--rule-hairline); padding: var(--sp-2) 0; margin-bottom: var(--sp-3); font-size: var(--text-xs);">
                        <div style="display: flex; justify-content: space-between; padding: 3px 0;">
                            <span style="color: var(--ink-muted);">Total events:</span>
                            <span style="font-weight: 600; color: var(--ink-primary);">${d.event_count}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 3px 0;">
                            <span style="color: var(--ink-muted);">First observed:</span>
                            <span style="color: var(--ink-primary);">${d.first_seen.substring(11, 19)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 3px 0;">
                            <span style="color: var(--ink-muted);">Last observed:</span>
                            <span style="color: var(--ink-primary);">${d.last_seen.substring(11, 19)}</span>
                        </div>
                    </div>

                    <div style="margin-bottom: var(--sp-3);">
                        <div style="text-transform: uppercase; color: var(--ink-muted); font-size: var(--text-xs); letter-spacing: 0.06em; margin-bottom: var(--sp-2);">Connected entities (${neighbors.length})</div>
                        ${neighborItems.length ? neighborItems.join('') : '<div style="color: var(--ink-muted); font-size: var(--text-xs);">No direct links</div>'}
                    </div>

                    <a href="/investigations/<?= $investigation['id'] ?>/timeline?${d.type === 'ip' ? 'ip' : 'account'}=${encodeURIComponent(d.label)}" class="btn btn-sm btn-outline-secondary w-100" style="font-size: var(--text-xs);">
                        Filter in Timeline <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                `;
            });
        });
});

function cyZoom(amount) {
    if (cyInstance) cyInstance.zoom(cyInstance.zoom() * (1 + amount));
}

function cyFit() {
    if (cyInstance) cyInstance.fit(40);
}

function changeLayout(name) {
    if (cyInstance) {
        document.querySelectorAll('.btn-group .btn').forEach(b => b.classList.remove('active'));
        if (window.event && window.event.target) window.event.target.classList.add('active');

        const anim = !(window.tlReducedMotion && window.tlReducedMotion());
        const opts = (name === 'concentric') ? { name: 'concentric', padding: 40, animate: anim, animationDuration: 320 } :
                     (name === 'cose') ? { name: 'cose', padding: 40, nodeRepulsion: 6000, animate: anim, animationDuration: 320 } :
                     { name: 'breadthfirst', directed: true, padding: 40, animate: anim, animationDuration: 320 };
        cyInstance.layout(opts).run();
    }
}
</script>