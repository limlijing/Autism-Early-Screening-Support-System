<?php
$title = 'Dashboard'; $active = 'dash';
require_once __DIR__ . '/../includes/header.php';
$child = db()['child']; $s = stats();
?>
<h1>Daily Routine Management</h1>

<section class="card child-summary">
  <div class="avatar">🧒</div>
  <div>
    <h2><?= e($child['name']) ?></h2>
    <p class="muted">Age <?= (int)$child['age'] ?> &middot; <?= date('l, d M Y') ?></p>
  </div>
  <div class="stars-total">⭐ <?= (int)db()['stars'] ?> stars earned</div>
</section>

<section class="card">
  <h2>Today's routine</h2>
  <div class="progress" role="progressbar" aria-valuenow="<?= $s['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
    <div class="bar" style="width:<?= $s['percent'] ?>%"></div>
  </div>
  <p><?= $s['Completed'] ?> of <?= $s['total'] ?> activities completed (<?= $s['percent'] ?>%)</p>
  <ul class="chips">
    <li class="st-completed">Completed <?= $s['Completed'] ?></li>
    <li class="st-progress">In progress <?= $s['In Progress'] ?></li>
    <li class="st-skipped">Skipped <?= $s['Skipped'] ?></li>
    <li class="st-notstarted">Not started <?= $s['Not Started'] ?></li>
  </ul>
</section>

<div class="actions">
  <a class="btn" href="customise.php">Customise routine</a>
  <a class="btn ghost" href="view.php">View routine</a>
  <a class="btn ghost" href="requests.php">Change requests<?php if (pending_count()): ?> (<?= pending_count() ?>)<?php endif; ?></a>
  <a class="btn kid" href="<?= BASE ?>/child/index.php" target="_blank">Open Child Mode</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
