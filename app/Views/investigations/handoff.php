<?php $e=\Tracelabs\Core\View::escape(...); $caseId=(int)$investigation['id']; ?>
<div class="tl-page-header"><div><span class="tl-eyebrow">Case handoff · Confirm</span><h1 class="tl-page-title">Confirm case assignment</h1><p class="tl-page-subtitle">Verify the recipient before granting access to this investigation.</p></div></div>
<section class="role-panel mx-auto" style="max-width:680px">
    <h2 class="h5"><?= $e($investigation['title']) ?></h2>
    <div class="role-ledger">
        <strong><?= $e($recipient['name']) ?> · <?= $e($recipient['role']) ?></strong>
        <p class="small text-break mb-0"><?= $e($recipient['email']) ?></p>
    </div>
    <p class="small text-secondary">This is the exact registered account identifier, not proof of a real-world identity. Confirm it with your colleague before sharing.</p>
    <p><?= $recipient['role']==='Investigator'?'This Investigator can read this case, append evidence and rerun its analysis.':'This recipient can read the complete case evidence and dossier, and record their role-specific decisions.' ?> They cannot redistribute access through TraceLab. The owner can revoke this assignment; previously downloaded copies cannot be recalled.</p>
    <form method="post" action="/investigations/<?= $caseId ?>/access/grant">
        <?= \Tracelabs\Core\Security::csrfField() ?>
        <input type="hidden" name="recipient_id" value="<?= (int)$recipient['id'] ?>">
        <input type="hidden" name="email" value="<?= $e($recipient['email']) ?>">
        <input type="hidden" name="role" value="<?= $e($recipient['role']) ?>">
        <label class="form-check mb-3"><input required class="form-check-input" type="checkbox" name="confirm" value="1"> I confirm this recipient is authorized to see this case and its evidence.</label>
        <div class="d-flex gap-2 flex-wrap"><button type="submit" class="btn btn-primary"><?= $recipient['role']==='Lead Examiner'?'Submit for review':'Confirm assignment' ?></button><a href="/investigations/<?= $caseId ?>#case-handoff" class="btn btn-outline-secondary">Cancel</a></div>
    </form>
</section>
