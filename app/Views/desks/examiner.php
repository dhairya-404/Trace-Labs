<?php
$e=static fn($v)=>\Tracelabs\Core\View::escape((string)$v);
$reviewed=count(array_filter($investigations,fn($c)=>($c['review']['state']??'')==='REVIEWED' && !$c['stale']));
$kind='examiner';
?>
<div class="role-workspace role-examiner" data-role-workspace="examiner">
<section class="role-hero">
    <div><span class="role-kicker"><i class="bi bi-shield-shaded"></i> LEAD EXAMINER / 01</span>
    <h1>Case command</h1><p>Review the evidence ledger, assess case readiness, and record a decision for the current evidence and analysis version.</p></div>
    <div class="role-hero-actions"><a class="btn btn-primary" href="/investigations">Assigned &amp; owned cases</a>
    <?php if (\Tracelabs\Models\User::canAccessIntake((int)$_SESSION['user_id'])): ?><a class="btn btn-outline-secondary" href="/admin/inquiries">Command center · <?= (int)($inquiryCounts['NEW']??0) ?> new</a><?php endif; ?></div>
</section>
<?php require __DIR__.'/_scope.php'; ?>
<?php if (($_GET['saved']??'')==='1'): ?><p class="alert alert-success" role="status">Case review saved.</p><?php endif; ?>
<div class="role-metrics">
    <div><span>Available cases</span><strong><?= count($investigations) ?></strong></div>
    <div><span>Final reports, current</span><strong><?= $reviewed ?></strong></div>
    <div><span>Awaiting review</span><strong><?= count($investigations)-$reviewed ?></strong></div>
    <div><span>Evidence artifacts</span><strong><?= array_sum(array_column($investigations,'file_count')) ?></strong></div>
</div>
<div class="role-split">
<section class="role-panel"><header><h2>Case review board</h2><span class="tl-badge">Submitted &amp; owned case reviews</span></header>
<p class="small text-secondary">Review decisions do not certify evidence or grant access to other users. New evidence, analysis or specialist contributions make an existing review stale. Reviewed is the final report approval for the current version.</p>
<?php foreach($investigations as $c): $caseId=(int)$c['id']; $subjectId=$caseId; $record=$c['review']; $snapshot=$c['snapshot']; ?>
<article class="role-case">
    <div class="d-flex justify-content-between flex-wrap gap-2"><h3><?= $e($c['title']) ?></h3><span class="tl-badge"><?= (int)$c['user_id']===(int)$_SESSION['user_id']?'Owned case':'Submitted for review' ?></span>
    <span class="tl-badge <?= !$c['stale'] && ($record['state']??'')==='REVIEWED'?'tl-badge-success':'tl-badge-warning' ?>"><?= $c['stale']?'Review stale':$e(\Tracelabs\Services\RoleWorkflow::OPTIONS['examiner'][$record['state']??'NEEDS_REVIEW']) ?></span></div>
    <p class="small text-secondary"><?= $c['ready']?'Ready for review':'Waiting for evidence/current analysis' ?> · <?= (int)$c['file_count'] ?> files · <?= (int)$c['event_count'] ?> events · <?= (int)$c['finding_count'] ?> findings</p>
    <div class="d-flex gap-2 flex-wrap mb-2"><a class="btn btn-sm btn-outline-secondary" href="/investigations/<?= $caseId ?>#case-handoff">Case handoff</a><a class="btn btn-sm btn-outline-secondary" href="/investigations/<?= $caseId ?>/import">Evidence manifest</a><a class="btn btn-sm btn-outline-secondary" href="/investigations/<?= $caseId ?>/detections">Review detections</a><a class="btn btn-sm btn-outline-secondary" href="/investigations/<?= $caseId ?>/report"><?= ($record['state']??'')==='REVIEWED' && !$c['stale']?'Final dossier':'Draft dossier' ?></a></div>
    <?php if ($record): ?><p class="role-note"><?= $e($record['note']) ?><small class="d-block text-secondary">Review #<?= (int)$record['revision'] ?> · <?= $e($record['created_at']) ?></small></p><?php endif; ?>
    <?php require __DIR__.'/_record.php'; ?>
</article>
<?php endforeach; ?>
<?php if (!$investigations): ?><p class="text-secondary">No cases yet. Ask an Investigator to submit a dossier to your registered account.</p><?php endif; ?>
</section>
<aside class="role-panel"><header><h2>Evidence ledger</h2><i class="bi bi-fingerprint"></i></header>
<p class="small text-secondary">Latest 100 accessible artifacts. Digests describe uploaded bytes, not origin or authenticity.</p>
<?php foreach ($files as $f): ?><div class="role-ledger"><strong><?= $e($f['filename']) ?></strong><small class="d-block text-secondary"><?= $e($f['investigation_title']) ?> · <?= (int)$f['raw_event_count'] ?> records</small><code class="d-block text-break"><?= $e($f['sha256_hash']) ?></code><a class="small" href="/investigations/<?= (int)$f['investigation_id'] ?>/import">Open manifest</a></div><?php endforeach; ?>
<?php if (!$files): ?><div class="role-empty"><i class="bi bi-file-earmark-lock"></i><p>No evidence yet. An Investigator can add evidence to assigned cases.</p></div><?php endif; ?>
</aside>
</div>
</div>
