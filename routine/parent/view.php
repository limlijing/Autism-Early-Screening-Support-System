<?php
$title = 'View routine'; $active = 'view';
require_once __DIR__ . '/../includes/header.php';
$acts = get_activities(); $s = stats();
function badge_class($st) {
    $m = ['Completed'=>'st-completed','In Progress'=>'st-progress','Skipped'=>'st-skipped','Stopped'=>'st-stopped','Not Started'=>'st-notstarted'];
    return $m[$st] ?? '';
}
?>
<h1>Today's routine</h1>
<div class="progress"><div class="bar" style="width:<?= $s['percent'] ?>%"></div></div>
<p><?= $s['percent'] ?>% done &middot; ⭐ <?= (int)db()['stars'] ?> stars</p>

<?php if (!$acts): ?>
  <p class="empty">No activities yet. Go to Customise routine to add some.</p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>#</th><th>Activity</th><th>Time</th><th>Duration</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($acts as $i => $a): ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><span class="thumb sm"><?php if ($a['picture']): ?><img src="<?= BASE ?>/assets/uploads/<?= e($a['picture']) ?>" alt=""><?php else: ?><?= e($a['icon']) ?><?php endif; ?></span> <?= e($a['name']) ?></td>
      <td><?= e(date('h:i A', strtotime($a['time']))) ?></td>
      <td><?= (int)$a['duration'] ?> min</td>
      <td><span class="pill <?= badge_class($a['status']) ?>"><?= e($a['status']) ?></span></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
