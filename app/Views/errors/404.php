<div class="container py-5">
    <div class="state-panel mx-auto" style="max-width: 520px;">
        <div class="mb-3">
            <i class="bi bi-shield-x text-danger fs-1" aria-hidden="true"></i>
        </div>
        <span class="tl-badge tl-badge-critical mb-3">Error 404 &bull; Route Not Found</span>
        <h1 class="h4 fw-bold mb-2">Page Not Found</h1>
        <p class="text-secondary small mb-4">
            The requested endpoint <code class="text-info"><?= \Tracelabs\Core\View::escape($uri ?? '') ?></code> does not exist.
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="/investigations" class="btn btn-primary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to Workspaces
            </a>
            <a href="/" class="btn btn-outline-secondary">Home</a>
        </div>
    </div>
</div>
