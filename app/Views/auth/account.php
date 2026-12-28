<?php use Tracelabs\Core\View; ?>
<section class="container py-3">
    <span class="tl-eyebrow">PRIVATE WORKSPACE</span>
    <h1 class="h2 fw-bold mt-2 mb-4">My account</h1>
    <div class="card p-4 mx-auto" style="max-width:680px">
        <dl class="mb-0">
            <dt class="text-secondary small mt-2">Full name</dt><dd class="fw-semibold"><?= View::escape($account['name']) ?></dd>
            <dt class="text-secondary small mt-3">Email address</dt><dd class="text-break"><?= View::escape($account['email']) ?></dd>
            <dt class="text-secondary small mt-3">Account ID</dt><dd class="font-mono" id="myAccountId"><?= (int)$account['id'] ?></dd>
            <dt class="text-secondary small mt-3">Workspace role</dt><dd><?= View::escape($account['role']) ?></dd>
        </dl>
    </div>
</section>
