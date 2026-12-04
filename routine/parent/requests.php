<?php
require_once __DIR__ . '/../includes/store.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = $_POST['decision'] ?? '';
    if (in_array($d, ['approve', 'dismiss', 'seen'])) {
        review_request((int)$_POST['id'], $d);
        if ($d === 'approve') flash('Request approved. The activity moved to the end of the routine.');
        elseif ($d === 'dismiss') flash('Request dismissed. The routine was not changed.');
        else flash('Marked as seen.');
    }
    go('requests.php');
}
$title = 'Change requests'; $active = 'req';
require_once __DIR__ . '/../includes/header.php';
$pending = []; $history = [];
foreach (array_reverse(db()['requests']) as $r) {
    if (in_array($r['status'], ['Pending', 'New'])) $pending[] = $r; else $history[] = $r;
}
?>
<h1>Requests from <?= e(db()['child']['name']) ?></h1>

<section class="card">
  <h2>Needs your attention (<?= count($pending) ?>)</h2>
  <?php if (!$pending): ?><p class="empty">No pending requests.</p><?php endif; ?>
  <?php foreach ($pending as $r): ?>
    <div class="req">
      <div>
        <strong><?= e($r['type']) ?></strong> &middot; <?= e($r['activity_name']) ?><br>
        <small class="muted"><?= e($r['created']) ?></small>
      </div>
      <form method="post" class="req-actions">
        <input type="hidden" name="id" value="<?= $r['id'] ?>">
        <?php if ($r['type'] === 'Change Activity'): ?>
          <button class="btn" name="decision" value="approve">Approve</button>
          <button class="btn ghost" name="decision" value="dismiss">Not now</button>
        <?php else: ?>
          <button class="btn" name="decision" value="seen">Got it</button>
        <?php endif; ?>
      </form>
    </div>
  <?php endforeach; ?>
</section>

<section class="card">
  <h2>History</h2>
  <?php if (!$history): ?><p class="empty">Nothing here yet.</p><?php endif; ?>
  <?php foreach ($history as $r): ?>
    <div class="req done">
      <div><strong><?= e($r['type']) ?></strong> &middot; <?= e($r['activity_name']) ?><br>
        <small class="muted"><?= e($r['created']) ?></small></div>
      <span class="pill"><?= e($r['status']) ?></span>
    </div>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
