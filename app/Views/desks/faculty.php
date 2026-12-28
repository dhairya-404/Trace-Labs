<?php $e=static fn($v)=>\Tracelabs\Core\View::escape((string)$v); $result=$assessment && $assessment['snapshot']===$exercise['sha'] ? json_decode($assessment['note'],true):null; ?>
<div class="role-workspace role-faculty" data-role-workspace="faculty">
<section class="role-hero"><div><span class="role-kicker"><i class="bi bi-mortarboard-fill"></i> FACULTY EVALUATOR / 04</span><h1>Evaluation lab</h1><p>Explore the bundled synthetic investigation and evaluate forensic reasoning without changing any case evidence or scoring run.</p></div><div class="role-hero-actions"><a class="btn btn-primary" href="#assessment">Start assessment</a><a class="btn btn-outline-secondary" href="/playground">Public playground</a></div></section>
<div class="role-metrics"><div><span>Synthetic records</span><strong><?= count($exercise['rows']) ?></strong></div><div><span>Review questions</span><strong>3</strong></div><div><span>Evidence permissions</span><strong class="fs-5">Read-only</strong></div><div><span>Latest assessment</span><strong><?= $result ? (int)$assessment['state'].'/3' : '—' ?></strong></div></div>
<div class="role-split">
<section class="role-panel"><header><h2>Synthetic case: authentication sequence</h2><span class="tl-badge">Academic fixture</span></header>
<p class="small text-secondary">Bundled CSV, not a live investigation or production ML evaluation. Inspect the observed records and compare the source digest.</p>
<code class="d-block text-break mb-3"><?= $e($exercise['sha']) ?></code>
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>UTC time</th><th>Account</th><th>Action</th><th>Result</th></tr></thead><tbody>
<?php foreach($exercise['rows'] as $r): ?><tr><td><?= $e($r['timestamp']) ?></td><td><?= $e($r['account']) ?></td><td><?= $e($r['action']) ?></td><td><?= $e($r['status']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<section class="role-panel" id="assessment"><header><h2>Forensic reasoning assessment</h2></header>
<?php if($result): ?><div class="alert alert-info" role="status"><strong>Latest assessment: <?= (int)$assessment['state'] ?>/3</strong><ul class="mb-0"><li><?= (int)$result['failed']===$exercise['failed']?'Correct':'Review the failed login count' ?>: <?= (int)$exercise['failed'] ?> failed logins for admin.finance.</li><li><?= $result['integrity']==='bytes'?'Correct':'Review SHA-256' ?>: a digest compares bytes; it is not identity verification.</li><li><?= $result['model']==='lead'?'Correct':'Review anomaly scoring' ?>: flags are review leads, not proof.</li></ul></div><?php endif; ?>
<form method="post" action="/desk/faculty/assessment" class="role-form">
<?= \Tracelabs\Core\Security::csrfField() ?>
<label class="form-label">1. How many failed logins concern admin.finance?<input class="form-control" type="number" name="failed" min="0" max="1000" required value="<?= $result?$e($result['failed']):'' ?>"></label>
<label class="form-label">2. What does comparing SHA-256 establish?<select class="form-select" name="integrity" required><option value="">Select an answer</option><option value="bytes">Whether the file bytes match the reference digest</option><option value="identity">The identity of the original author</option><option value="encryption">That the file is encrypted</option></select></label>
<label class="form-label">3. How should you interpret an anomaly flag?<select class="form-select" name="model" required><option value="">Select an answer</option><option value="proof">Proof an attack occurred</option><option value="lead">A lead to review alongside the evidence</option><option value="probability">A calibrated probability of attack</option></select></label>
<button class="btn btn-primary align-self-start" type="submit">Evaluate answers</button></form>
<p class="small text-secondary mt-3">This is a knowledge exercise, not a measured model accuracy score.</p></section>
</div>
<section class="role-panel mt-3"><header><h2>Your existing case reports</h2></header><p class="small text-secondary">Only your own existing evidence is visible. This role cannot upload or rerun investigations.</p><?php foreach($investigations as $c): if((int)$c['event_count']===0) continue; ?><div class="role-ledger"><strong><?= $e($c['title']) ?></strong> · <?= (int)$c['event_count'] ?> events <a class="btn btn-sm btn-outline-secondary" href="/investigations/<?= (int)$c['id'] ?>/report">Read dossier</a></div><?php endforeach; ?></section>
</div>
