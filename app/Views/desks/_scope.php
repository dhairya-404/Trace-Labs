<?php
use Tracelabs\Core\View;
use Tracelabs\Services\RoleProfile;
$scopeRole = (string)($_SESSION['user_role'] ?? '');
$scopeDetails = RoleProfile::operationalScope($scopeRole);
$scopeEscape = static fn($value): string => View::escape((string)$value);
?>
<?php if ($scopeDetails): ?>
<section class="card mb-3 role-permission-card" data-role-scope="<?= $scopeEscape($scopeRole) ?>" aria-label="Role scope and permissions">
    <div class="card-body">
        <header class="role-scope-header mb-3">
            <span class="tl-eyebrow"><?= $scopeEscape($scopeDetails['rank']) ?></span>
            <h2 class="h5 mb-1">Role scope &amp; permissions</h2>
            <p class="small text-secondary mb-0"><?= $scopeEscape($scopeDetails['summary']) ?></p>
        </header>
        <div class="row g-2">
            <section class="col-12 col-lg-6">
                <div class="role-scope-box p-3 h-100">
                    <h3 class="h6 text-success"><i class="bi bi-check-circle" aria-hidden="true"></i> What you can do</h3>
                    <ul class="small mb-0 ps-3"><?php foreach ($scopeDetails['can'] as $text): ?><li class="mb-1"><?= $scopeEscape($text) ?></li><?php endforeach; ?></ul>
                </div>
            </section>
            <section class="col-12 col-lg-6">
                <div class="role-scope-box p-3 h-100">
                    <h3 class="h6 text-warning"><i class="bi bi-lock" aria-hidden="true"></i> What you cannot do</h3>
                    <ul class="small mb-0 ps-3"><?php foreach ($scopeDetails['cannot'] as $text): ?><li class="mb-1"><?= $scopeEscape($text) ?></li><?php endforeach; ?></ul>
                </div>
            </section>
        </div>
    </div>
</section>
<?php endif; ?>
