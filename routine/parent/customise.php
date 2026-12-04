<?php
include '../includes/functions.php';

$date = valid_date(get('d'), today());
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = valid_date(post('d'), today());
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = post('action');

    if ($action == 'delete') {
        delete_activity((int)post('id'));
        set_message('Activity removed.');
    }

    if ($action == 'save_order') {
        // the order comes as a text like "3,1,2"
        $ids = explode(',', post('order'));
        $clean_ids = array();
        foreach ($ids as $id) {
            if ($id != '') {
                $clean_ids[] = (int)$id;
            }
        }
        reorder_activities($clean_ids);
        set_message('Routine saved.');
    }
    redirect('customise.php?d=' . $date);
}

$activities = get_activities($date);

$page_title = 'Customize Routine';
$active = 'routine';
$crumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / Customize Routine';
include '../includes/parent_header.php';
?>
<div class="pg-row">
  <h1 class="pg">Customize Routine</h1>
  <form id="orderForm" method="post">
    <input type="hidden" name="action" value="save_order">
    <input type="hidden" name="d" value="<?= $date ?>">
    <input type="hidden" name="order" id="orderInput">
    <button class="btn" type="submit">Save</button>
  </form>
</div>
<?php show_day_tabs('customise.php', $date); ?>

<section class="panel">
  <p class="sub">Drag the handle to reorder, then press Save.</p>

  <?php if (count($activities) == 0) { ?>
    <p class="empty">No activities yet. Press "Add Activity" to create the first one.</p>
  <?php } ?>

  <ul id="sortlist" class="sortlist">
    <?php foreach ($activities as $a) { ?>
    <li data-id="<?= $a['id'] ?>">
      <span class="handle">⋮⋮</span>
      <span class="act-ic"><?php if ($a['picture'] != '') { ?><img src="../assets/uploads/<?= h($a['picture']) ?>" alt=""><?php } else { echo $a['icon']; } ?></span>
      <span class="grow"><strong><?= h($a['name']) ?></strong>
        <small><?= date('h:i A', strtotime($a['time'])) ?> · <?= $a['duration'] ?> min</small></span>
      <a class="icon-btn" href="add_activity.php?id=<?= $a['id'] ?>">✏️</a>
      <form method="post" onsubmit="return confirm('Remove this activity?')">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="d" value="<?= $date ?>">
        <input type="hidden" name="id" value="<?= $a['id'] ?>">
        <button class="icon-btn">🗑️</button>
      </form>
    </li>
    <?php } ?>
  </ul>

  <div class="add-row"><a class="btn ghost" href="add_activity.php?d=<?= $date ?>">+ Add Activity</a></div>
</section>
<?php include '../includes/parent_footer.php'; ?>
