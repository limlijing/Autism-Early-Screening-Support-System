<?php
require_once __DIR__ . '/store.php';

function logo() {
    return '<span class="logo"><b>ES</b><span><strong>Early Support</strong><small>Autism early screening &amp; support</small></span></span>';
}
function pic_html($a) {
    if (!empty($a['picture'])) return '<img src="' . BASE . '/assets/uploads/' . e($a['picture']) . '" alt="">';
    return e($a['icon']);
}
function sel_date() { return valid_date($_GET['d'] ?? $_POST['d'] ?? '', today()); }
function day_tabs($page, $sel) {
    echo '<div class="tabs">'; $shown = [];
    for ($i = 0; $i < 4; $i++) {
        $d = date('Y-m-d', strtotime("+$i day")); $shown[] = $d;
        echo '<a class="tab' . ($d === $sel ? ' on' : '') . '" href="' . e($page) . '?d=' . $d . '">' . ($i === 0 ? 'Today' : e(date('D j', strtotime($d)))) . '</a>';
    }
    if (!in_array($sel, $shown)) echo '<a class="tab on" href="' . e($page) . '?d=' . e($sel) . '">' . e(date('D j M', strtotime($sel))) . '</a>';
    echo '<form class="tab-date" method="get" action="' . e($page) . '"><input type="date" name="d" value="' . e($sel) . '" aria-label="Pick another date"><button class="btn ghost sm" type="submit">Go</button></form></div>';
}
function initials($name) {
    $out = '';
    foreach (preg_split('/\s+/', trim($name)) as $w) if ($w !== '') $out .= mb_strtoupper(mb_substr($w, 0, 1));
    return mb_substr($out, 0, 2);
}

/* ================= PARENT LAYOUT ================= */
function parent_head($title, $active, $crumbs = []) {
    $u = unread_count(); $p = parent_info(); $kids = children(); $cur = cur_child();
    $nav = [
        ['home', 'Home', 'home.php', '🏠'], ['routine', 'Daily Routine', 'routine.php', '📅'],
        ['report', 'Report', 'report.php', '📊'], ['children', 'My Children', 'children.php', '👧'],
        ['profile', 'Profile', 'profile.php', '👤'], ['notif', 'Notifications', 'notifications.php', '🔔'],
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
  <div class="p-right">
    <a href="<?= BASE ?>/parent/support.php">Support</a>
    <a class="bell" href="<?= BASE ?>/parent/notifications.php" aria-label="Notifications">🔔<?php if ($u): ?><b class="dot"><?= $u ?></b><?php endif; ?></a>
    <a class="who" href="<?= BASE ?>/parent/profile.php"><i><?= e(initials($p['name'])) ?></i> <?= e($p['name']) ?></a>
  </div>
</header>
<div class="p-shell">
  <aside class="p-side">
    <form method="post" action="<?= BASE ?>/parent/children.php" class="switcher">
      <label>Active child
        <select name="child" onchange="this.form.submit()">
          <?php foreach ($kids as $k): ?><option value="<?= $k['id'] ?>" <?= $k['id'] == $cur['id'] ? 'selected' : '' ?>><?= e($k['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <input type="hidden" name="action" value="activate">
      <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
    </form>
    <nav>
    <?php foreach ($nav as $n): ?>
      <a class="<?= $active === $n[0] ? 'on' : '' ?>" href="<?= BASE ?>/parent/<?= $n[2] ?>"><?= $n[3] ?> <?= e($n[1]) ?><?php if ($n[0] === 'notif' && $u): ?><b class="dot"><?= $u ?></b><?php endif; ?></a>
    <?php endforeach; ?>
    </nav>
    <div class="side-help"><strong>Need support?</strong><small>Visit our help centre.</small>
      <a href="<?= BASE ?>/parent/support.php">Get support</a>
      <a href="<?= BASE ?>/child/home.php" target="_blank">Open Child Mode</a></div>
  </aside>
  <main class="p-main">
    <?php if ($crumbs): ?>
    <p class="crumbs no-print"><?php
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

/* ================= CHILD LAYOUT ================= */
function child_head($title, $active, $bg = 'blue') {
    $nav = [['home', 'Home', 'home.php', '🏠'], ['tasks', 'Tasks', 'tasks.php', '📋'], ['rewards', 'Rewards', 'rewards.php', '⭐']];
    $c = cur_child();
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
  <div class="c-right"><a class="chip-mode" href="<?= BASE ?>/index.php" title="Back to mode selection">Child mode</a><a class="c-avatar" href="<?= BASE ?>/child/home.php" title="<?= e($c['name']) ?>"><?= child_avatar($c) ?></a></div>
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
