<?php
require_once __DIR__ . '/store.php';

function logo() {
    return '<span class="logo"><b>ES</b><span><strong>Early Support</strong><small>Autism early screening &amp; support</small></span></span>';
}
function pic_html($a) {
    if (!empty($a['picture'])) return '<img src="' . BASE . '/assets/uploads/' . e($a['picture']) . '" alt="">';
    return e($a['icon']);
}
function sel_date() {
    $d = $_GET['d'] ?? $_POST['d'] ?? today();
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : today();
}
function day_tabs($page, $sel) {
    echo '<div class="tabs">';
    for ($i = 0; $i < 4; $i++) {
        $d = date('Y-m-d', strtotime("+$i day"));
        $label = $i === 0 ? 'Today' : date('D j', strtotime($d));
        echo '<a class="tab' . ($d === $sel ? ' on' : '') . '" href="' . e($page) . '?d=' . $d . '">' . e($label) . '</a>';
    }
    echo '</div>';
}

/* ================= PARENT LAYOUT (pink, sidebar) ================= */
function parent_head($title, $active, $crumbs = [], $js = false) {
    $nav = [
        ['home', 'Home', 'home.php', '🏠'], ['routine', 'Daily Routine', 'routine.php', '📅'],
        ['report', 'Report', '', '📊'], ['children', 'My Children', '', '👧'],
        ['profile', 'Profile', '', '👤'], ['notif', 'Notifications', '', '🔔'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Early Support</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body class="parent">
<header class="p-top">
  <?= logo() ?>
  <a class="p-mode" href="<?= BASE ?>/index.php" title="Switch mode">Parent Mode</a>
  <div class="p-right"><span>Support</span><span class="bell">🔔</span><span class="who"><i>ML</i> Mrs Lee</span></div>
</header>
<div class="p-shell">
  <aside class="p-side">
    <p class="side-h">Your workspace</p>
    <nav>
    <?php foreach ($nav as $n): ?>
      <?php if ($n[2] === ''): ?>
        <span class="soon" title="Handled by another module"><?= $n[3] ?> <?= e($n[1]) ?></span>
      <?php else: ?>
        <a class="<?= $active === $n[0] ? 'on' : '' ?>" href="<?= BASE ?>/parent/<?= $n[2] ?>"><?= $n[3] ?> <?= e($n[1]) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
    </nav>
    <div class="side-help"><strong>Need support?</strong><small>Visit our help centre.</small><a href="<?= BASE ?>/child/home.php" target="_blank">Open Child Mode</a></div>
  </aside>
  <main class="p-main">
    <?php if ($crumbs): ?>
    <p class="crumbs"><?php
        $parts = [];
        foreach ($crumbs as $c) $parts[] = isset($c[1]) ? '<a href="' . BASE . '/parent/' . $c[1] . '">' . e($c[0]) . '</a>' : e($c[0]);
        echo implode(' / ', $parts);
    ?></p>
    <?php endif; ?>
    <?php show_flash(); ?>
<?php
}
function parent_foot() {
    ?>
  </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="<?= BASE ?>/assets/js/app.js"></script>
</body>
</html>
<?php
}

/* ================= CHILD LAYOUT (soft blue, big buttons) ================= */
function child_head($title, $active, $bg = 'blue') {
    $nav = [['home', 'Home', 'home.php', '🏠'], ['tasks', 'Tasks', 'tasks.php', '📋'], ['rewards', 'Rewards', 'rewards.php', '⭐']];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Early Support</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body class="child bg-<?= e($bg) ?>">
<header class="c-top">
  <?= logo() ?>
  <nav class="c-nav">
    <?php foreach ($nav as $n): ?>
      <a class="<?= $active === $n[0] ? 'on' : '' ?>" href="<?= BASE ?>/child/<?= $n[2] ?>"><?= $n[3] ?> <?= e($n[1]) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="c-right"><a class="chip-mode" href="<?= BASE ?>/index.php" title="Back to mode selection">Child mode</a><span class="c-avatar">👧</span></div>
</header>
<main class="c-main">
<?php
}
function child_foot() {
    ?>
</main>
<script src="<?= BASE ?>/assets/js/app.js"></script>
</body>
</html>
<?php
}
