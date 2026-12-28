<?php
use Tracelabs\Core\View;
use Tracelabs\Models\User;
use Tracelabs\Services\RoleProfile;
$scopeRole = (string)($_SESSION['user_role'] ?? '');
$scopeAuthority = User::intakeAuthority((int)($_SESSION['user_id'] ?? 0));
$scopeDetails = RoleProfile::operationalScope($scopeRole, $scopeAuthority);
$scopeEscape = static fn($value): string => View::escape((string)$value);
?>
<?php if ($scopeDetails): ?>
<section class="card mb-3 role-permission-card" data-role-scope="<?= $scopeEscape($scopeRole) ?>" aria-label="Role scope and permissions">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <div>
                <span class="tl-eyebrow"><?= $scopeEscape($scopeDetails['rank']) ?></span>
                <h2 class="h5 mb-1">Role scope &amp; permissions</h2>
                <p class="small text-secondary mb-0"><?= $scopeEscape($scopeDetails['heading']) ?> · <?= $scopeEscape($scopeDetails['summary']) ?></p>
            </div>
            <?php if ($scopeAuthority): ?>
                <a class="btn btn-sm btn-outline-primary" href="/admin/inquiries"><?= $scopeEscape($scopeAuthority) ?> access <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <?php else: ?>
                <span class="tl-badge tl-badge-info text-wrap text-break">Private case workflow · no dispatch authority</span>
            <?php endif; ?>
        </div>
        <div class="row g-2">
            <section class="col-12 col-lg-6">
                <div class="border rounded p-3 h-100">
                    <h3 class="h6 text-success"><i class="bi bi-check-circle" aria-hidden="true"></i> What you can do</h3>
                    <ul class="small mb-0 ps-3"><?php foreach ($scopeDetails['can'] as $text): ?><li class="mb-1"><?= $scopeEscape($text) ?></li><?php endforeach; ?></ul>
                </div>
            </section>
            <section class="col-12 col-lg-6">
                <div class="border rounded p-3 h-100">
                    <h3 class="h6 text-warning"><i class="bi bi-lock" aria-hidden="true"></i> What you cannot do</h3>
                    <ul class="small mb-0 ps-3"><?php foreach ($scopeDetails['cannot'] as $text): ?><li class="mb-1"><?= $scopeEscape($text) ?></li><?php endforeach; ?></ul>
                </div>
            </section>
        </div>
    </div>
</section>
<?php endif; ?>
