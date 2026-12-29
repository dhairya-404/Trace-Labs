<?php use Tracelabs\Core\View; use Tracelabs\Core\Security; ?>
<div class="tl-auth-card tl-staff-auth-card">
    <div class="text-center mb-4">
        <span class="tl-eyebrow">TRACELAB / PRIVATE WORKSPACE</span>
        <h1 class="h3 fw-bold mt-2">Staff sign in</h1>
        <p class="small text-secondary">Access is restricted to approved staff. Clients can request assistance without creating an account.</p>
    </div>
    <?php if (!empty($error)): ?><div class="tl-callout tl-callout-danger mb-3" role="alert"><?= View::escape($error) ?></div><?php endif; ?>
    <form action="/login" method="post">
        <?= Security::csrfField() ?>
        <?php if (!empty($next)): ?><input type="hidden" name="next" value="<?= View::escape($next) ?>"><?php endif; ?>
        <div class="mb-3"><label for="email" class="form-label">Staff email</label><input name="email" id="email" type="email" maxlength="128" autocomplete="username" value="<?= View::escape($old['email']??'') ?>" class="form-control" required></div>
        <div class="mb-3"><label for="password" class="form-label">Password</label><input name="password" id="password" type="password" autocomplete="current-password" class="form-control" required></div>
        <button class="btn btn-primary w-100 py-3" type="submit">Sign in</button>
    </form>
    <div class="d-flex flex-column gap-2 mt-4 small text-center">
        <a href="/register">Accept a staff invitation</a>
        <a href="/inquire?help=access">Need help signing in?</a>
        <a href="/inquire" class="text-secondary">Request an Investigation</a>
    </div>
</div>
