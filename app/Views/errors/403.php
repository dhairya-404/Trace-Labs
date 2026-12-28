<div class="container py-5">
    <div class="state-panel mx-auto" style="max-width: 520px;">
        <div class="mb-3">
            <i class="bi bi-shield-lock text-danger fs-1" aria-hidden="true"></i>
        </div>
        <h1 class="h4 fw-bold mb-2">403 — Access Denied</h1>
        <p class="text-secondary mb-4">
            <?= \Tracelabs\Core\View::escape($message ?? 'You do not have permission to access this investigation workspace.') ?>
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="<?= \Tracelabs\Services\RoleProfile::home($_SESSION['user_role'] ?? null) ?>" class="btn btn-primary">Return to Desk</a>
            <a href="/" class="btn btn-outline-secondary">Home</a>
        </div>
    </div>
</div>
