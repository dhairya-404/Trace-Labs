<?php $e=static fn($v)=>\Tracelabs\Core\View::escape((string)$v); $kind='intel'; ?>
<div class="role-workspace role-intel" data-role-workspace="intel">
<section class="role-hero"><div><span class="role-kicker"><i class="bi bi-diagram-3-fill"></i> THREAT INTELLIGENCE ANALYST / 03</span><h1>Intelligence lab</h1><p>Search observed entities, pivot to their case graph, and maintain a watchlist with analyst context. Observed entities are not confirmed indicators of compromise.</p></div><div class="role-hero-actions"><a class="btn btn-primary" href="/desk/intel?watch=1">My watchlist</a><a class="btn btn-outline-secondary" href="/investigations#assigned-dockets">Assigned dockets (<?= (int)$assignedDocketCount ?>) &amp; cases</a></div></section>
<?php require __DIR__.'/_scope.php'; ?>
<?php if (($_GET['saved']??'')==='1'): ?><p class="alert alert-success" role="status">Entity decision saved.</p><?php endif; ?>
<div class="role-metrics"><?php foreach (['ip'=>'IP addresses','account'=>'Accounts','device'=>'Devices'] as $k=>$label): ?><a class="role-metric-link <?= $type===$k?'selected':'' ?>" href="/desk/intel?type=<?= $k ?>"><span><?= $label ?></span><strong><?= (int)($counts[$k]??0) ?></strong></a><?php endforeach; ?><div><span>View</span><strong class="fs-5"><?= $watch?'Watchlist':'All entities' ?></strong></div></div>
<section class="role-panel"><header><h2><?= $watch?'Personal watchlist':'Entity explorer' ?></h2><span class="tl-badge"><?= count($entities) ?> shown</span></header>
<form method="get" action="/desk/intel" class="role-filters mb-3">
    <label class="form-label small">Search identifier<input class="form-control" type="search" name="q" value="<?= $e($query) ?>" maxlength="128" placeholder="IP, account, device"></label>
    <label class="form-label small">Entity type<select name="type" class="form-select"><?php foreach(['ALL'=>'All types','ip'=>'IP address','account'=>'Account','device'=>'Device'] as $k=>$v): ?><option value="<?= $k ?>" <?= $type===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select></label>
    <label class="form-check mb-2"><input type="checkbox" name="watch" value="1" class="form-check-input" <?= $watch?'checked':'' ?>> Watchlist only</label>
    <button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-outline-secondary" href="/desk/intel">Reset</a>
</form>
<p class="small text-secondary">Up to 100 matching entities in accessible cases, sorted by observed events.</p>
<div class="role-entity-grid">
<?php foreach($entities as $en): $caseId=(int)$en['investigation_id']; $subjectId=(int)$en['id']; $record=$records[$subjectId]??null; ?>
<article class="role-entity">
    <div class="d-flex justify-content-between gap-2"><span class="tl-badge"><?= $e(strtoupper($en['type'])) ?></span><span class="small text-secondary"><?= (int)$en['event_count'] ?> events</span></div>
    <h3 class="text-break font-mono"><?= $e($en['value']) ?></h3><p class="small text-secondary"><?= $e($en['investigation_title']) ?><br>First <?= $e($en['first_seen']) ?><br>Last <?= $e($en['last_seen']) ?> UTC</p>
    <a class="btn btn-sm btn-outline-secondary mb-2" href="/investigations/<?= $caseId ?>/graph">Open relationship graph</a>
    <?php if ($record): ?><p class="role-note"><strong><?= $e(\Tracelabs\Services\RoleWorkflow::OPTIONS['intel'][$record['state']]) ?></strong><br><?= $e($record['note']) ?><small class="d-block text-secondary">Decision #<?= (int)$record['revision'] ?></small></p><?php endif; ?>
    <?php require __DIR__.'/_record.php'; ?>
</article>
<?php endforeach; ?>
</div><?php if (!$entities): ?><div class="role-empty"><i class="bi bi-diagram-3"></i>
<?php if (!$investigations): ?><p>No assigned cases yet. Ask the case owner to assign your account for intelligence analysis.</p><a class="btn btn-outline-secondary" href="/investigations">Open my cases</a>
<?php else: ?><p>No matching entities. Ask the assigned Investigator to add evidence, or change your filters.</p><?php endif; ?>
</div><?php endif; ?>
</section></div>
