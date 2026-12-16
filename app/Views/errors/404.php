<div class="card text-center" style="padding: var(--sp-12); margin: var(--sp-8) auto; max-width: 560px;">
    <div class="mb-3">
        <i class="bi bi-shield-x" style="font-size: 2.5rem; color: var(--signal-critical);"></i>
    </div>
    <span style="display: inline-block; font-family: var(--font-mono); font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: var(--signal-critical); background: var(--bg-critical); border: 1px solid var(--tint-critical-border); padding: 3px 10px; border-radius: 2px; margin-bottom: var(--sp-3);">
        Error 404 &bull; Route not found
    </span>
    <h3 style="font-size: var(--text-lg); font-weight: 600; margin-bottom: var(--sp-2);">Page not found</h3>
    <p style="font-family: var(--font-mono); font-size: var(--text-sm); color: var(--ink-secondary); max-width: 420px; margin: 0 auto var(--sp-4);">
        The requested endpoint <code style="color: var(--signal-info);"><?= \Tracelabs\Core\View::escape($uri ?? '') ?></code> does not exist.
    </p>
    <div>
        <a href="/investigations" class="btn btn-primary px-4"><i class="bi bi-arrow-left me-1"></i> Back to workspaces</a>
    </div>
</div>