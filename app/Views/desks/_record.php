<?php
// Required: $kind, $caseId, $subjectId, $record, optional $snapshot.
$opts = \Tracelabs\Services\RoleWorkflow::OPTIONS[$kind];
$e = static fn($value): string => \Tracelabs\Core\View::escape((string)$value);
?>
<details class="role-decision">
    <summary class="btn btn-sm btn-outline-secondary"><?= $record ? 'Update decision' : 'Record decision' ?></summary>
    <form method="post" action="/desk/<?= $e($kind) ?>/record" class="role-form mt-3">
        <?= \Tracelabs\Core\Security::csrfField() ?>
        <input type="hidden" name="investigation_id" value="<?= (int)$caseId ?>">
        <input type="hidden" name="subject_id" value="<?= (int)$subjectId ?>">
        <?php if ($kind==='examiner'): ?><input type="hidden" name="snapshot" value="<?= $e($snapshot) ?>">
        <?php elseif (in_array($kind,['responder','intel'],true)):
            $specialistEpochs[$caseId] ??= \Tracelabs\Services\RoleWorkflow::specialistEpoch((int)$caseId,(int)$_SESSION['user_id']);
        ?><input type="hidden" name="access_epoch" value="<?= $e($specialistEpochs[$caseId]??'') ?>"><?php endif; ?>
        <label class="form-label small">Disposition
            <select name="state" class="form-select form-select-sm mt-1" required>
                <?php foreach ($opts as $value=>$label): ?>
                    <option value="<?= $e($value) ?>" <?= ($record['state'] ?? '')===$value ? 'selected' : '' ?>><?= $e($kind==='examiner' && $value==='REVIEWED'?'Approve final report (Reviewed)':$label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="form-label small">Reason / next step
            <textarea class="form-control form-control-sm mt-1" name="note" rows="2" maxlength="1000" required placeholder="Record your reasoning"><?= $e($record['note'] ?? '') ?></textarea>
        </label>
        <button class="btn btn-primary btn-sm align-self-start" type="submit">Save decision</button>
    </form>
</details>
