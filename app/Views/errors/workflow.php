<div class="container py-5">
    <div class="state-panel mx-auto" style="max-width:520px">
        <h1 class="h4 fw-bold"><?= (int)$status ?> — <?= $status===403?'Access denied':($status===409?'Review changed':'Action unavailable') ?></h1>
        <p class="text-secondary"><?= \Tracelabs\Core\View::escape($message) ?></p>
        <a class="btn btn-primary" href="<?= \Tracelabs\Services\RoleProfile::home($_SESSION['user_role'] ?? null) ?>">Return to your desk</a>
    </div>
</div>
