<?php
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = post('action');

    // change the active child (used by the menu on the left side)
    if ($action == 'activate') {
        $child_id = (int)post('child');
        if (isset($_SESSION['children'][$child_id])) {
            $_SESSION['active_child'] = $child_id;
        }
        // go back to the page we came from (only simple page names are allowed)
        $back = post('back');
        if (preg_match('/^[a-z_]+\.php$/', $back)) {
            redirect($back);
        }
        redirect('children.php');
    }

    if ($action == 'delete') {
        if (delete_child((int)post('id'))) {
            set_message('Child profile removed.');
        } else {
            set_message('You need at least one child profile.', 'err');
        }
        redirect('children.php');
    }
}

$kids = $_SESSION['children'];
$current = get_active_child();

$page_title = 'My Children';
$active = 'children';
$crumb = '<a href="home.php">Parent Home</a> / My Children';
include '../includes/parent_header.php';
?>
<div class="pg-row">
  <div><h1 class="pg">My Children</h1><p class="sub">Manage your children's profiles.</p></div>
  <a class="btn" href="child_form.php">+ Add Child</a>
</div>

<?php foreach ($kids as $kid) { ?>
<section class="panel child-card big">
  <span class="av"><?= show_avatar($kid) ?></span>
  <div>
    <h3><?= h($kid['name']) ?> <?php if ($kid['id'] == $current['id']) { ?><span class="tag-soft">Active</span><?php } ?></h3>
    <small><?= h(child_info($kid)) ?> · <?= $kid['gender'] ?></small>
    <?php if ($kid['notes'] != '') { ?><br><small><?= h($kid['notes']) ?></small><?php } ?>
  </div>
  <div class="card-actions">
    <?php if ($kid['id'] != $current['id']) { ?>
      <form method="post">
        <input type="hidden" name="action" value="activate">
        <input type="hidden" name="child" value="<?= $kid['id'] ?>">
        <button class="btn ghost sm">Set active</button>
      </form>
    <?php } ?>
    <a class="btn ghost sm" href="child_form.php?id=<?= $kid['id'] ?>">Edit</a>
    <form method="post" onsubmit="return confirm('Remove this child and all of their routines, requests and screenings?')">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= $kid['id'] ?>">
      <button class="btn light sm">Remove</button>
    </form>
  </div>
</section>
<?php } ?>
<?php include '../includes/parent_footer.php'; ?>
