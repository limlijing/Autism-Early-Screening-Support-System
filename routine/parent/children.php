<?php
require_once __DIR__ . '/../includes/layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'activate') {
        set_active_child((int)($_POST['child'] ?? 0));
        $back = $_POST['back'] ?? '';
        if ($back === '' || $back[0] !== '/' || strpos($back, '//') === 0) $back = BASE . '/parent/children.php';
        go($back);
    }
    if ($action === 'delete') {
        $okDel = delete_child((int)$_POST['id']); flash($okDel ? 'Child profile removed.' : 'You need at least one child profile.', $okDel ? 'ok' : 'err');
    }
    go('children.php');
}
$kids = children(); $cur = cur_child();
parent_head('My Children', 'children', [['Parent Home', 'home.php'], ['My Children']]);
?>
<div class="pg-row"><div><h1 class="pg">My Children</h1><p class="sub">Manage your children's profiles.</p></div>
  <a class="btn" href="child_form.php">+ Add Child</a></div>
<?php foreach ($kids as $k): ?>
<section class="panel child-card big">
  <span class="av"><?= child_avatar($k) ?></span>
  <div><h3><?= e($k['name']) ?> <?php if ($k['id'] == $cur['id']): ?><span class="tag-soft">Active</span><?php endif; ?></h3>
    <small><?= e(child_info($k)) ?> · <?= e($k['gender']) ?></small>
    <?php if ($k['notes']): ?><br><small><?= e($k['notes']) ?></small><?php endif; ?></div>
  <div class="card-actions">
    <?php if ($k['id'] != $cur['id']): ?>
      <form method="post"><input type="hidden" name="action" value="activate"><input type="hidden" name="child" value="<?= $k['id'] ?>"><button class="btn ghost sm">Set active</button></form>
    <?php endif; ?>
    <a class="btn ghost sm" href="child_form.php?id=<?= $k['id'] ?>">Edit</a>
    <form method="post" onsubmit="return confirm('Remove <?= e($k['name']) ?> and all of their routines, requests and screenings?')">
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $k['id'] ?>"><button class="btn light sm">Remove</button></form>
  </div>
</section>
<?php endforeach; ?>
<?php parent_foot(); ?>
