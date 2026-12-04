<?php
require_once __DIR__ . '/../includes/layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dec = $_POST['decision'] ?? '';
    if (in_array($dec, ['approve', 'dismiss', 'seen'])) {
        review_request((int)$_POST['id'], $dec);
        if ($dec === 'approve') flash('Request approved. The routine was updated.');
        elseif ($dec === 'dismiss') flash('Request dismissed. The routine was not changed.');
        else flash('Marked as seen.');
    }
    go('requests.php');
}
$tab = ($_GET['tab'] ?? '') === 'history' ? 'history' : 'pending';
$pending = []; $history = [];
foreach (array_reverse(db()['requests']) as $r) {
    if (in_array($r['status'], ['Pending', 'New'])) $pending[] = $r; else $history[] = $r;
}
$name = db()['child']['name'];
function req_text($r, $name) {
    if ($r['type'] === 'Change Activity') return $name . ' wants to do a different activity (' . strtolower($r['detail'] ?: 'something else') . ').';
    if ($r['type'] === 'Give Up')         return $name . ' feels tired and wants a break. ' . $r['activity_name'] . ' was skipped.';
    return $name . ' needs help with ' . strtolower($r['activity_name']) . '.';
}
function req_icon($t) { return $t === 'Change Activity' ? '🍀' : ($t === 'Give Up' ? '😴' : '🆘'); }
function req_class($t) { return $t === 'Change Activity' ? 'purple' : ($t === 'Give Up' ? 'yellow' : 'red'); }

parent_head('Change Requests', 'routine', [['Parent Home', 'home.php'], ['Daily Routine', 'routine.php'], ['Change Requests']]);
?>
<h1 class="pg">Change Requests</h1>
<div class="tabs">
  <a class="tab <?= $tab === 'pending' ? 'on' : '' ?>" href="requests.php">Pending (<?= count($pending) ?>)</a>
  <a class="tab <?= $tab === 'history' ? 'on' : '' ?>" href="requests.php?tab=history">History</a>
</div>

<?php if ($tab === 'pending'): ?>
  <?php if (!$pending): ?><p class="empty">No pending requests. New ones from <?= e($name) ?> will appear here.</p><?php endif; ?>
  <div class="req-grid">
  <?php foreach ($pending as $r): ?>
    <div class="req-card <?= req_class($r['type']) ?>">
      <span class="req-ic"><?= req_icon($r['type']) ?></span>
      <div>
        <strong><?= e(req_text($r, $name)) ?></strong>
        <small>Requested at <?= e($r['time']) ?></small>
        <form method="post" class="req-actions">
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <?php if ($r['type'] === 'Change Activity'): ?>
            <button class="btn" name="decision" value="approve">Approve</button>
            <button class="btn light" name="decision" value="dismiss">Not Now</button>
          <?php else: ?>
            <button class="btn" name="decision" value="seen">Got it</button>
          <?php endif; ?>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
<?php else: ?>
  <?php if (!$history): ?><p class="empty">No past requests yet.</p><?php endif; ?>
  <div class="req-grid">
  <?php foreach ($history as $r): ?>
    <div class="req-card <?= req_class($r['type']) ?> done">
      <span class="req-ic"><?= req_icon($r['type']) ?></span>
      <div><strong><?= e(req_text($r, $name)) ?></strong>
        <small><?= e($r['created']) ?> · <b><?= e($r['status']) ?></b></small></div>
    </div>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php parent_foot(); ?>
