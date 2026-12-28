<?php $e=static fn($v)=>\Tracelabs\Core\View::escape((string)$v); $kind='responder'; ?>
<div class="role-workspace role-responder" data-role-workspace="responder">
<section class="role-hero"><div><span class="role-kicker"><i class="bi bi-lightning-charge-fill"></i> INCIDENT RESPONDER / 02</span><h1>Incident triage</h1><p>Prioritize alerts, inspect their source events, and record a reasoned disposition. TraceLabs does not execute containment actions.</p></div><div class="role-hero-actions"><a class="btn btn-primary" href="/investigations#assigned-dockets">Assigned dockets (<?= (int)$assignedDocketCount ?>) &amp; cases</a></div></section>
<?php require __DIR__.'/_scope.php'; ?>
<?php if (($_GET['saved']??'')==='1'): ?><p class="alert alert-success" role="status">Triage decision saved.</p><?php endif; ?>
<div class="role-metrics">
<?php foreach (['CRITICAL','HIGH','MEDIUM','LOW'] as $s): ?><a class="role-metric-link <?= $filter===$s?'selected':'' ?>" href="/desk/responder?severity=<?= $s ?>"><span><?= $s ?></span><strong><?= (int)($counts[$s]??0) ?></strong></a><?php endforeach; ?>
</div>
<section class="role-panel">
<header><h2>Priority queue</h2><a class="btn btn-sm <?= $filter==='ALL'?'btn-primary':'btn-outline-secondary' ?>" href="/desk/responder">All severities</a></header>
<p class="small text-secondary">Showing up to 100 current <?= $e($filter==='ALL'?'findings':strtolower($filter).' findings') ?>. Re-running the pipeline produces new finding IDs; old review decisions are not carried over automatically.</p>
<?php if (!$alerts): ?><div class="role-empty"><i class="bi bi-shield-check"></i>
<?php if (!$investigations): ?><p>No investigations yet. Create a case and import evidence to begin triage.</p><a class="btn btn-primary" href="/investigations/create">Create first investigation</a>
<?php else: ?><p>No matching current findings. A clear queue does not prove the absence of threats.</p><?php endif; ?>
</div><?php endif; ?>
<div class="role-alert-grid">
<?php foreach($alerts as $a): $caseId=(int)$a['investigation_id']; $subjectId=(int)$a['id']; $record=$records[$subjectId]??null; ?>
<article class="role-alert" data-severity="<?= $e($a['severity']) ?>">
    <div class="d-flex justify-content-between flex-wrap gap-2"><span class="tl-badge"><?= $e($a['severity']) ?></span><span class="tl-badge"><?= $e(\Tracelabs\Services\RoleWorkflow::OPTIONS['responder'][$record['state']??'OPEN']) ?></span></div>
    <h3><?= $e($a['rule_name']??'Review lead') ?></h3><p class="small text-secondary mb-1"><?= $e($a['investigation_title']) ?> · <?= $e($a['timestamp']) ?> UTC</p>
    <p class="role-note"><?= $e($a['account']) ?> · <?= $e($a['ip_address']) ?> · <?= $e($a['action']) ?></p>
    <p class="small"><?= $e($a['plain_english_reason']) ?></p>
    <div class="d-flex gap-2 flex-wrap mb-2"><a class="btn btn-sm btn-outline-secondary" href="/investigations/<?= $caseId ?>/timeline?focus=alerts">Timeline</a><a class="btn btn-sm btn-outline-secondary" href="/investigations/<?= $caseId ?>/detections">Detection detail</a></div>
    <?php if ($record): ?><p class="role-note"><?= $e($record['note']) ?><small class="d-block text-secondary">Decision #<?= (int)$record['revision'] ?> · <?= $e($record['created_at']) ?></small></p><?php endif; ?>
    <?php require __DIR__.'/_record.php'; ?>
</article>
<?php endforeach; ?>
</div></section>
</div>
