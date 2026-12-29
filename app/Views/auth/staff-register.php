<?php use Tracelabs\Core\View; use Tracelabs\Core\Security; ?>
<div class="tl-auth-card tl-staff-auth-card">
    <div class="text-center mb-4">
        <span class="tl-eyebrow">TRACELAB / STAFF ENROLLMENT</span>
        <h1 class="h3 fw-bold mt-2">Accept your invitation</h1>
        <p class="small text-secondary">Staff registration requires a valid invitation from your organization. Your forensic role is assigned when the invitation is issued.</p>
    </div>
    <?php if (!empty($registerError)): ?><div class="tl-callout tl-callout-danger mb-3" role="alert"><?= View::escape($registerError) ?></div><?php endif; ?>
    <form action="/register" method="post">
        <?= Security::csrfField() ?>
        <div class="mb-3"><label for="invite_token" class="form-label">Invitation code</label><input id="invite_token" name="invite_token" type="password" autocomplete="off" class="form-control" minlength="64" maxlength="64" pattern="[a-f0-9]{64}" required aria-describedby="invite-help"><p id="invite-help" class="small text-secondary mt-1 mb-0">Open the private invitation link or enter the code you received. Never share it publicly.</p></div>
        <div class="mb-3"><label for="reg_name" class="form-label">Full name</label><input id="reg_name" name="name" class="form-control" minlength="2" maxlength="80" autocomplete="name" value="<?= View::escape($old['name']??'') ?>" required></div>
        <div class="mb-3"><label for="reg_email" class="form-label">Invited email</label><input id="reg_email" name="email" type="email" class="form-control" maxlength="128" autocomplete="email" value="<?= View::escape($old['email']??'') ?>" required></div>
        <div class="mb-3"><label for="reg_password" class="form-label">New password (12+ characters)</label><input id="reg_password" name="password" type="password" class="form-control" minlength="12" maxlength="72" autocomplete="new-password" required></div>
        <div class="mb-3"><label for="reg_password_confirm" class="form-label">Confirm password</label><input id="reg_password_confirm" name="password_confirm" type="password" class="form-control" minlength="12" maxlength="72" autocomplete="new-password" required></div>
        <button type="submit" class="btn btn-primary w-100 py-3">Accept invitation</button>
    </form>
    <div class="mt-3 text-center small"><a href="/login">Already registered? Sign in</a></div>
</div>
<script>
(function(){
  const token=new URLSearchParams(location.hash.slice(1)).get('invite');
  if(token && /^[a-f0-9]{64}$/.test(token)) document.getElementById('invite_token').value=token;
  if(location.hash) history.replaceState(null,'',location.pathname+location.search);
})();
</script>
