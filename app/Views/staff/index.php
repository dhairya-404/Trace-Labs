<?php use Tracelabs\Core\View; use Tracelabs\Core\Security; use Tracelabs\Services\RoleProfile; use Tracelabs\Models\User; ?>
<section class="container py-2 tl-staff-management">
    <div class="mb-4">
        <span class="tl-eyebrow">RESTRICTED STAFF ADMINISTRATION</span>
        <h1 class="h2 fw-bold mt-2">Staff management</h1>
        <p class="text-secondary mb-0">Approve known employees, issue expiring invitations and revoke access. Administrative authority does not grant access to private forensic cases.</p>
        <span class="tl-badge tl-badge-info mt-2"><?= View::escape($staffAuthority==='SUPER_ADMIN'?'Super Admin':'Admin') ?></span>
    </div>
    <?php if ($staffError): ?><div role="alert" class="tl-callout tl-callout-danger mb-3"><?= View::escape($staffError) ?></div><?php endif; ?>
    <?php if ($newInvitation): ?>
        <div class="card p-4 mb-4 border-success">
            <h2 class="h5 fw-bold">Invitation created</h2>
            <p class="small text-secondary">For <?= View::escape($inviteRecipient) ?> only. Valid for 24 hours, one use. Copy now and securely deliver to the intended employee; no automated email was sent. The link is not stored in plaintext and cannot be retrieved later.</p>
            <label for="newInvite" class="form-label">Private invitation link</label>
            <div class="input-group"><input readonly class="form-control font-mono" id="newInvite" value="/register#invite=<?= View::escape($newInvitation) ?>"><button class="btn btn-outline-secondary" type="button" id="copyInvite">Copy link</button></div>
            <div id="copyNotice" class="small mt-2 text-secondary" role="status"></div>
        </div>
        <script>
        (function(){
            const input=document.getElementById('newInvite'),notice=document.getElementById('copyNotice');
            input.value=location.origin+input.value;
            document.getElementById('copyInvite').addEventListener('click',async()=>{
                input.select();
                try{await navigator.clipboard.writeText(input.value);notice.textContent='Copied. Send privately to the named recipient.';}
                catch{notice.textContent='Select and copy the link manually.';}
            });
        })();
        </script>
    <?php endif; ?>
    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <form action="/staff/invite" method="post" class="card p-4 h-100">
                <?= Security::csrfField() ?>
                <h2 class="h5 fw-bold">Invite new staff</h2>
                <p class="small text-secondary">Confirm the employee's exact email and operational role before inviting.</p>
                <label for="inviteEmail" class="form-label">Employee email</label><input id="inviteEmail" class="form-control mb-3" type="email" name="email" maxlength="128" required>
                <label for="inviteRole" class="form-label">Forensic role</label>
                <select id="inviteRole" name="role" class="form-select mb-3" required><option value="">Choose role</option><?php foreach(RoleProfile::PUBLIC_ROLES as $role): ?><option><?= View::escape($role) ?></option><?php endforeach; ?></select>
                <button type="submit" class="btn btn-primary">Create private invitation</button>
            </form>
        </div>
        <div class="col-lg-7">
            <div class="card p-4 h-100">
                <h2 class="h5 fw-bold">Outstanding invitations</h2>
                <?php if (!$pendingInvites): ?><p class="small text-secondary">No active invitations.</p><?php endif; ?>
                <?php foreach($pendingInvites as $invite): ?>
                    <form method="post" action="/staff/revoke-invite" class="border-top pt-3 mb-3">
                        <?= Security::csrfField() ?><input type="hidden" name="email" value="<?= View::escape($invite['email']) ?>">
                        <div class="fw-semibold text-break"><?= View::escape($invite['email']) ?></div>
                        <div class="small text-secondary"><?= View::escape($invite['role']) ?> · Expires <?= gmdate('Y-m-d H:i',(int)$invite['expires_at']) ?> UTC</div>
                        <label class="small d-block my-2"><input type="checkbox" name="confirm" value="1" required> Confirm revocation</label>
                        <button type="submit" class="btn btn-sm btn-outline-danger">Revoke invitation</button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="card p-4">
        <h2 class="h5 fw-bold">Existing staff accounts</h2>
        <p class="small text-secondary">Verify the employee owns their existing account before approval. Existing roles and evidence remain intact. Approval or suspension revokes old delegated case access; owners keep their case records but cannot access them while suspended. Appointing or revoking an Admin requires Super Admin authority and a fresh sign in.</p>
        <div class="table-responsive"><table class="table align-middle tl-mobile-stack" role="table">
            <thead role="rowgroup"><tr role="row"><th role="columnheader">Identity</th><th role="columnheader">Role</th><th role="columnheader">Access status</th><th role="columnheader">Action</th></tr></thead>
            <tbody role="rowgroup">
            <?php foreach($staffRows as $member):
                if (User::isDemoIdentity($member['email'])) continue;
                $isSelf=(int)$member['id']===(int)$_SESSION['user_id'];
                $authority=$member['authority']??'STAFF'; $state=$member['state']??'PENDING';
                $actions=[];
                if (!$isSelf && RoleProfile::isPublicRole($member['role']) && $authority!=='SUPER_ADMIN') {
                    if ($authority==='STAFF') {
                        if ($state==='ACTIVE') $actions['SUSPEND']='Suspend staff access';
                        else $actions['APPROVE']='Approve existing account';
                        if ($state==='ACTIVE' && $staffAuthority==='SUPER_ADMIN') $actions['APPOINT_ADMIN']='Appoint Admin';
                    } elseif ($authority==='ADMIN' && $staffAuthority==='SUPER_ADMIN') $actions['REVOKE_ADMIN']='Revoke Admin authority';
                }
            ?>
            <tr role="row"><td role="cell" data-label="Identity" data-wide><span class="fw-semibold"><?= View::escape($member['name']) ?></span><br><span class="small text-secondary text-break"><?= View::escape($member['email']) ?></span></td>
                <td role="cell" data-label="Role"><?= View::escape($member['role']) ?></td><td role="cell" data-label="Access status"><?= View::escape($state) ?><?= $authority!=='STAFF'?' · '.View::escape($authority==='SUPER_ADMIN'?'Super Admin':'Admin'):'' ?></td>
                <td role="cell" data-wide><?php if ($actions): ?><form action="/staff/change" method="post">
                    <?= Security::csrfField() ?><input type="hidden" name="email" value="<?= View::escape($member['email']) ?>"><input type="hidden" name="role" value="<?= View::escape($member['role']) ?>">
                    <label class="visually-hidden" for="action-<?= (int)$member['id'] ?>">Account action</label>
                    <select id="action-<?= (int)$member['id'] ?>" class="form-select form-select-sm mb-1" name="action" required><option value="">Choose action</option><?php foreach($actions as $value=>$label): ?><option value="<?= View::escape($value) ?>"><?= View::escape($label) ?></option><?php endforeach; ?></select>
                    <label class="small my-1 d-block"><input type="checkbox" name="confirm" value="1" required> Confirm verified identity, role and action</label>
                    <button class="btn btn-outline-secondary btn-sm" type="submit">Apply change</button>
                </form><?php else: ?><span class="small text-secondary">No available actions</span><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</section>
