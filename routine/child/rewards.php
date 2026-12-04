<?php
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (redeem_reward(post('item'))) {
        $_SESSION['sent'] = 'Reward redeemed. Enjoy!';
    } else {
        $_SESSION['sent'] = 'You need more stars for that one.';
    }
    redirect('rewards.php');
}

$child = get_active_child();
$stars = $child['stars'];

$sent = '';
if (isset($_SESSION['sent'])) {
    $sent = $_SESSION['sent'];
    unset($_SESSION['sent']);
}

$page_title = 'Rewards';
$active = 'rewards';
$bg = 'lav';
include '../includes/child_header.php';
?>
<div class="pg-row"><h1>Rewards</h1><span class="star-chip">⭐ <?= $stars ?> stars</span></div>
<?php if ($sent != '') { ?><div class="notice"><?= h($sent) ?></div><?php } ?>

<section class="star-banner">
  <span class="big-star">🌟</span>
  <div>
    <h2>You have <?= $stars ?> stars!</h2>
    <p>Keep doing little steps and collect more for your favourite rewards.</p>
  </div>
</section>

<section class="c-card">
  <h3>🎁 Reward Shop</h3>
  <form method="post" class="shop">
    <?php foreach (reward_list() as $key => $reward) { ?>
      <div class="shop-item">
        <span class="shop-ic"><?= $reward[1] ?></span>
        <strong><?= h($reward[0]) ?></strong>
        <small>⭐ <?= $reward[2] ?></small>
        <button class="big-btn indigo sm" name="item" value="<?= $key ?>" <?php if ($stars < $reward[2]) { echo 'disabled'; } ?>>Redeem</button>
      </div>
    <?php } ?>
  </form>
</section>

<?php if (count($child['rewards']) > 0) { ?>
<section class="c-card">
  <h3>My rewards</h3>
  <?php foreach ($child['rewards'] as $name) { ?>
    <p>🎉 <?= h($name) ?></p>
  <?php } ?>
</section>
<?php } ?>
<?php include '../includes/child_footer.php'; ?>
