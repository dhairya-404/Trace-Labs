<?php
$caseId=(int)$investigation['id'];
$e=\Tracelabs\Core\View::escape(...);
$role=(string)($_SESSION['user_role']??'');
?>
<section class="role-panel mb-3" id="case-handoff">
    <header><h2>Case handoff &amp; examiner review</h2><span class="tl-badge"><?= $canManage?'Case owner':'Assigned or review access' ?></span></header>
    <?php if ($canManage): ?>
    <?php if (($_GET['handoff']??'')==='assigned'): ?><p role="status" class="alert alert-success">Assignment saved. The recipient can open this case from their desk.</p><?php endif; ?>
    <?php if (($_GET['handoff']??'')==='revoked'): ?><p role="status" class="alert alert-success">Assignment revoked. The recipient no longer has access through that assignment.</p><?php endif; ?>
    <p class="small text-secondary">Assign only this case to a colleague. Enter their exact registered email and role; verify the registered account on the next screen. For final review, select Lead Examiner to submit the dossier. One lead reviewer per case; revoke the previous lead before assigning another. No role receives access automatically. Inactive assignments are retained for your review and may be explicitly revoked.</p>
    <?php if ($role!=='Investigator'): ?><div class="alert alert-info small">Assign an Investigator to upload evidence and run analysis in this case. Your own role keeps its specialist tasks.</div><?php endif; ?>
    <form method="post" action="/investigations/<?= $caseId ?>/access/preview" class="row g-2 align-items-end mb-3">
        <?= \Tracelabs\Core\Security::csrfField() ?>
        <div class="col-md-5"><label class="form-label" for="handoffEmail">Recipient's registered email</label><input required type="email" id="handoffEmail" name="email" maxlength="254" class="form-control" autocomplete="off" placeholder="colleague@example.com"></div>
        <div class="col-md-4"><label class="form-label" for="handoffRole">Assign role</label><select required id="handoffRole" name="role" class="form-select"><option value="">Choose role</option><?php foreach (\Tracelabs\Services\RoleProfile::PUBLIC_ROLES as $r): ?><option value="<?= $e($r) ?>"><?= $e($r==='Lead Examiner'?'Lead Examiner · submit for review':$r) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Review assignment</button></div>
    </form>
    <?php foreach ($members as $m): ?>
    <article class="role-ledger d-flex align-items-start justify-content-between gap-2 flex-wrap">
        <div class="text-break"><strong><?= $e($m['name']) ?> · <?= $e($m['role']) ?></strong>
            <?php if (!$m['active']): ?><span class="tl-badge tl-badge-warning">Inactive assignment</span><?php endif; ?>
            <p class="small text-secondary mb-0"><?= $e($m['email']) ?> · <?= $m['active']?($m['role']==='Investigator'?'Evidence writer':'Specialist access'):'No current case access; revoke this old assignment if no longer needed.' ?></p></div>
        <form method="post" action="/investigations/<?= $caseId ?>/access/revoke">
            <?= \Tracelabs\Core\Security::csrfField() ?><input type="hidden" name="member_id" value="<?= (int)$m['user_id'] ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Revoke</button>
        </form>
    </article>
    <?php endforeach; ?>
    <?php if (!$members): ?><p class="small text-secondary">No case assignments yet.</p><?php endif; ?>
    <?php else: ?><p class="small text-secondary">Only the case owner can confirm additional assignments or revoke them. Your permissions follow your own role.</p><?php endif; ?>
    <h3 class="h6 mt-3">Examiner decisions</h3>
    <p class="small text-secondary"><?= $caseReady?'Evidence and rule/scoring snapshots are ready for examiner review.':'Evidence and current rule/scoring analyses are required before final approval.' ?> <a href="/investigations/<?= $caseId ?>/report">Open dossier</a></p>
    <?php foreach ($caseReviews as $review): ?>
        <div class="role-ledger">
            <strong><?= $e($review['name']) ?> · <?= $review['stale']?'Review stale — resubmission needed':$e(\Tracelabs\Services\RoleWorkflow::OPTIONS['examiner'][$review['state']]??'Needs review') ?></strong>
            <p class="small text-break mb-0"><?= $e($review['note']) ?> · Revision <?= (int)$review['revision'] ?></p>
        </div>
    <?php endforeach; ?>
    <?php if (!$caseReviews): ?><p class="small text-secondary">No current examiner decision. Assign a Lead Examiner to begin review.</p><?php endif; ?>
    <h3 class="h6 mt-3">Current specialist contributions</h3>
    <?php foreach ($contributions as $c): ?><div class="role-ledger"><strong><?= $e($c['name']) ?> · <?= $c['kind']==='responder'?'Incident Responder':'Threat Intel Analyst' ?></strong><p class="small text-break mb-1"><?= $e($c['subject']) ?> · <?= $e(\Tracelabs\Services\RoleWorkflow::OPTIONS[$c['kind']][$c['state']]??$c['state']) ?></p><p class="small text-break mb-0"><?= $e($c['note']) ?></p></div><?php endforeach; ?>
    <?php if (!$contributions): ?><p class="small text-secondary">No current triage or intelligence decisions.</p><?php endif; ?>
</section>
