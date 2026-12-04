<?php
require_once __DIR__ . '/../includes/layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['sent'] = redeem($_POST['item'] ?? '') ? 'Reward redeemed. Enjoy!' : 'You need more stars for that one.';
    go('rewards.php');
}
$c = cur_child(); $stars = (int)$c['stars'];
$sent = $_SESSION['sent'] ?? ''; unset($_SESSION['sent']);
child_head('Rewards', 'rewards', 'lav');
?>
<div class="pg-row"><h1>Rewards</h1><span class="star-chip">⭐ <?= $stars ?> star<?= $stars === 1 ? '' : 's' ?></span></div>
<?php if ($sent): ?><div class="notice"><?= e($sent) ?></div><?php endif; ?>
<section class="star-banner">
  <span class="big-star">🌟</span>
  <div><h2>You have <?= $stars ?> star<?= $stars === 1 ? '' : 's' ?>!</h2><p>Keep doing little steps and collect more for your favourite rewards.</p></div>
</section>
<section class="c-card">
  <h3>🎁 Reward Shop</h3>
  <form method="post" class="shop">
    <?php foreach (reward_items() as $key => $it): ?>
      <div class="shop-item">
        <span class="shop-ic"><?= $it[1] ?></span><strong><?= e($it[0]) ?></strong><small>⭐ <?= $it[2] ?></small>
        <button class="big-btn indigo sm" name="item" value="<?= $key ?>" <?= $stars < $it[2] ? 'disabled' : '' ?>>Redeem</button>
      </div>
    <?php endforeach; ?>
  </form>
</section>
<?php if ($c['redeemed']): ?>
<section class="c-card"><h3>My rewards</h3><p><?= e(implode(', ', array_count_values($c['redeemed']) ? array_map(function ($n, $k) { return $k . ($n > 1 ? ' ×' . $n : ''); }, array_count_values($c['redeemed']), array_keys(array_count_values($c['redeemed']))) : [])) ?></p></section>
<?php endif; ?>
<?php child_foot(); ?>
