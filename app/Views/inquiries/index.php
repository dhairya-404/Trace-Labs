<?php
use Tracelabs\Core\View;
use Tracelabs\Core\Security;
$esc = static fn($value): string => View::escape((string)$value);
$link = static function(array $changes) use ($activeStatus, $activeUrgency, $search): string {
    return '/admin/inquiries?' . http_build_query(array_merge(['status'=>$activeStatus,'urgency'=>$activeUrgency,'q'=>$search],$changes));
};
$labels = ['NEW'=>'New','IN_REVIEW'=>'In review','ASSIGNED'=>'Assigned','CLOSED'=>'Closed'];
?>
<div class="tl-page-header">
  <div>
    <span class="tl-eyebrow"><i class="bi bi-shield-check"></i> Restricted operations · <?= $esc($authority) ?></span>
    <h1 class="tl-page-title">Inquiry Command Center</h1>
    <p class="tl-page-subtitle">Triage incoming client requests, dispatch to approved Investigators, track ownership and status.</p>
  </div>
  <a href="/investigations" class="btn btn-outline-secondary">My workspaces</a>
</div>
<?php if ($updated || $dispatched): ?><div class="tl-callout tl-callout-success mb-3" role="status"><?= $dispatched ? 'Docket dispatched. The Investigator’s private workspace and audit entry are ready.' : 'Docket status updated.' ?></div><?php endif; ?>
<div class="row g-3 mb-4">
  <?php foreach (['ALL'=>'Total inquiries','NEW'=>'New requests','IN_REVIEW'=>'In review','ASSIGNED'=>'Active assignments','CLOSED'=>'Closed'] as $key=>$label): ?>
  <div class="col-6 col-md"><a class="metric-tile text-decoration-none d-block" href="<?= $esc($link(['status'=>$key,'page'=>1])) ?>"><div class="metric-label"><?= $esc($label) ?></div><div class="metric-value"><?= (int)$counts[$key] ?></div></a></div>
  <?php endforeach; ?>
</div>
<section class="card mb-4" aria-label="Approved Investigator roster">
  <div class="card-body">
    <h2 class="h6">Approved Investigator roster <span class="tl-badge tl-badge-info"><?= count($officers) ?> <?= count($officers)===1?'Investigator':'Investigators' ?></span></h2>
    <p class="small text-secondary mb-3">New dockets are assigned to Investigators only. Fewer active assignments rank first. The case owner can later assign specialists and submit the dossier for examiner review.</p>
    <?php if (!$officers): ?><p class="tl-callout tl-callout-info mb-0">No eligible Investigators are available for dispatch.</p>
    <?php else: ?><div class="row g-2">
    <?php foreach ($officers as $officer): ?><div class="col-12 col-md-4"><div class="border rounded p-2"><strong><?= $esc($officer['name']) ?></strong><div class="small text-secondary"><?= $esc($officer['role']) ?> · #<?= (int)$officer['id'] ?> · <?= (int)$officer['active_dockets'] ?> active</div></div></div><?php endforeach; ?>
    </div><?php endif; ?>
  </div>
</section>
<section aria-label="Inquiry queue">
  <form action="/admin/inquiries" method="get" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
      <div class="col-12 col-md-5"><label for="inqSearch" class="form-label">Search docket, organization or contact</label><input id="inqSearch" name="q" class="form-control" value="<?= $esc($search) ?>" maxlength="128"></div>
      <div class="col-6 col-md-2"><label for="inqStatus" class="form-label">Status</label><select name="status" id="inqStatus" class="form-select"><?php foreach (['ALL'=>'All']+$labels as $v=>$label): ?><option value="<?= $esc($v) ?>" <?= $activeStatus===$v?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach; ?></select></div>
      <div class="col-6 col-md-3"><label for="inqUrgency" class="form-label">Urgency</label><select name="urgency" id="inqUrgency" class="form-select"><?php foreach ([''=>'All','critical'=>'Critical','insider'=>'Insider','support'=>'Support','enterprise'=>'Enterprise','audit'=>'Audit'] as $v=>$label): ?><option value="<?= $esc($v) ?>" <?= $activeUrgency===$v?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach; ?></select></div>
      <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-outline-secondary" href="/admin/inquiries">Reset</a></div>
    </div>
  </form>
  <div class="d-flex justify-content-between align-items-center flex-wrap mb-3"><h2 class="h5 mb-0">Incoming requests</h2><span class="small text-secondary"><?= (int)$queue['total'] ?> <?= $queue['total']===1?'match':'matches' ?> · Page <?= (int)$queue['page'] ?> of <?= (int)$queue['pages'] ?></span></div>
  <?php if (!$queue['items']): ?><div class="state-panel"><h3 class="h6">No inquiries match these filters</h3><p class="small text-secondary">Change filters or wait for a new client inquiry.</p></div><?php endif; ?>
  <?php foreach ($queue['items'] as $inq):
      $id=(int)$inq['id']; $status=$inq['status'];
      $open=in_array($status,['NEW','IN_REVIEW'],true) && $inq['assigned_user_id']===null && $inq['investigation_id']===null;
      $badge=match($inq['urgency']){'critical'=>'tl-badge-critical','insider'=>'tl-badge-suspicious','audit'=>'tl-badge-warning',default=>'tl-badge-info'};
      $statusBadge=match($status){'NEW'=>'tl-badge-info','IN_REVIEW'=>'tl-badge-warning','ASSIGNED'=>'tl-badge-suspicious',default=>'tl-badge-success'};
  ?>
  <article class="card mb-3 inquiry-docket" data-docket-id="<?= $id ?>">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
        <div><span class="font-mono small text-info"><?= $esc($inq['docket_code']) ?></span><h3 class="h5 mt-1 mb-1 text-break"><?= $esc($inq['company']) ?></h3><p class="small text-secondary mb-1 text-break"><?= $esc($inq['contact_email']) ?> · <?= $esc($inq['created_at']) ?> UTC</p></div>
        <div class="d-flex gap-2 flex-wrap"><span class="tl-badge <?= $badge ?>"><?= $esc(strtoupper($inq['urgency'])) ?></span><span class="tl-badge <?= $statusBadge ?>"><?= $esc($labels[$status]??$status) ?></span></div>
      </div>
      <p class="small mt-2 mb-1"><strong>Evidence sources:</strong> <?= $esc($inq['sources'] ?: 'Not specified') ?></p>
      <details class="mb-3"><summary class="small">Confidential client narrative</summary><p class="small text-break mt-2" style="white-space:pre-wrap"><?= $esc($inq['details'] ?: 'No additional notes.') ?></p></details>
      <?php if ($open): ?>
        <form method="post" action="/inquiries/<?= $id ?>/dispatch" class="border rounded p-3 mb-2">
          <?= Security::csrfField() ?>
          <div class="small mb-2"><strong>Primary role:</strong> <?= $esc($inq['preferred']) ?> · <?= count($inq['eligible']) ?> eligible Investigators</div>
          <?php if ($inq['eligible']): ?>
          <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5"><label class="form-label" for="officer-<?= $id ?>">Allocate Investigator</label><select name="assigned_user_id" id="officer-<?= $id ?>" class="form-select" required><option value="">Choose eligible Investigator</option><?php foreach ($inq['eligible'] as $u): ?><option value="<?= (int)$u['id'] ?>"><?= $esc($u['name']) ?> · <?= $esc($u['role']) ?> · <?= (int)$u['active_dockets'] ?> active</option><?php endforeach; ?></select></div>
            <div class="col-12 col-md-5"><label class="form-label" for="brief-<?= $id ?>">Investigator task brief</label><textarea id="brief-<?= $id ?>" name="brief" class="form-control" maxlength="1000" rows="2" required placeholder="What should the Investigator examine?"></textarea><div class="form-text">Only this brief and the docket scope are shared. Do not copy confidential contact details.</div></div>
            <div class="col-12 col-md-2"><button type="submit" class="btn btn-primary w-100">Dispatch</button></div>
          </div>
          <?php else: ?><p class="small text-warning mb-0">No eligible Investigator is available. Leave the docket in review.</p><?php endif; ?>
        </form>
      <?php elseif ($inq['assigned_user_id'] !== null): ?>
        <div class="tl-callout tl-callout-info mb-2"><strong>Assigned to <?= $esc($inq['assigned_to'] ?: 'Officer') ?></strong> · User #<?= (int)$inq['assigned_user_id'] ?><?php if ($inq['dispatched_by']): ?> · By <?= $esc($inq['dispatched_by']) ?> at <?= $esc($inq['dispatched_at']) ?> UTC<?php endif; ?><div class="small">Linked workspace #<?= (int)$inq['investigation_id'] ?> (private to assignee)</div></div>
      <?php endif; ?>
      <?php if ($status !== 'CLOSED'): ?>
        <form method="post" action="/inquiries/<?= $id ?>/status" class="d-flex gap-2 flex-wrap align-items-center mb-2">
          <?= Security::csrfField() ?><label class="small" for="status-<?= $id ?>">Update status</label><select id="status-<?= $id ?>" name="status" class="form-select form-select-sm w-auto"><?php foreach ($status==='ASSIGNED'?['ASSIGNED','CLOSED']:['NEW','IN_REVIEW','CLOSED'] as $v): ?><option value="<?= $v ?>" <?= $status===$v?'selected':'' ?>><?= $esc($labels[$v]) ?></option><?php endforeach; ?></select><button type="submit" class="btn btn-sm btn-outline-secondary">Save status</button>
        </form>
      <?php endif; ?>
      <details><summary class="small">Dispatch and status history (<?= count($inq['history']) ?>)</summary>
          <?php if (!$inq['history']): ?><p class="small text-secondary mt-2">No recorded actions. Legacy assignments may predate the ledger.</p><?php endif; ?>
          <?php foreach ($inq['history'] as $entry): ?><div class="small border-top py-2 text-break"><strong><?= $esc($entry['actor_name']) ?></strong> · <?= $esc($entry['event_type']) ?> · <?= $esc($entry['previous_status']) ?> → <?= $esc($entry['new_status']) ?><?php if ($entry['recipient_name']): ?> · <?= $esc($entry['recipient_name']) ?><?php endif; ?><div><?= $esc($entry['reason']) ?></div><div class="text-secondary"><?= $esc($entry['created_at']) ?> UTC</div></div><?php endforeach; ?>
      </details>
    </div>
  </article>
  <?php endforeach; ?>
  <nav aria-label="Inquiry pagination" class="d-flex gap-2 align-items-center justify-content-center flex-wrap mb-4">
    <?php if ($queue['page']>1): ?><a class="btn btn-outline-secondary" href="<?= $esc($link(['page'=>$queue['page']-1])) ?>">Previous</a><?php endif; ?>
    <span class="small">Page <?= (int)$queue['page'] ?> / <?= (int)$queue['pages'] ?></span>
    <?php if ($queue['page']<$queue['pages']): ?><a class="btn btn-outline-secondary" href="<?= $esc($link(['page'=>$queue['page']+1])) ?>">Next</a><?php endif; ?>
  </nav>
</section>
