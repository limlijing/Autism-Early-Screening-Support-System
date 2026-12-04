<?php
require_once __DIR__ . '/../includes/store.php';

/* ---------- handle form actions (Post-Redirect-Get) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $time = trim($_POST['time'] ?? '');
        if ($name === '' || $time === '') {
            flash('Please provide an activity name and scheduled time.', 'err');
            go('customise.php');
        }
        $duration = max(1, (int)($_POST['duration'] ?? 10));
        $icon = trim($_POST['icon'] ?? '⭐');
        $instr = trim($_POST['instructions'] ?? '');

        // optional picture upload
        $picture = '';
        if (!empty($_FILES['picture']['name']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) && $_FILES['picture']['size'] <= 2 * 1024 * 1024) {
                $picture = uniqid('act_') . '.' . $ext;
                move_uploaded_file($_FILES['picture']['tmp_name'], __DIR__ . '/../assets/uploads/' . $picture);
            } else {
                flash('Picture must be JPG, PNG, GIF or WEBP and under 2 MB.', 'err');
                go('customise.php');
            }
        }
        add_activity($name, $time, $duration, $icon, $picture, $instr);
        flash('Activity added.');
    }

    if ($action === 'delete') {
        delete_activity((int)$_POST['id']);
        flash('Activity removed.');
    }

    if ($action === 'save_order') {
        $ids = array_filter(explode(',', $_POST['order'] ?? ''), 'strlen');
        reorder_activities(array_map('intval', $ids));
        flash('Routine saved.');
    }
    go('customise.php');
}

$title = 'Customise routine'; $active = 'custom';
require_once __DIR__ . '/../includes/header.php';
$icons = ['🪥','🥣','👕','🎨','📖','🧩','🚿','🍎','🛏️','🎵','⚽','🧸','🚌','🧼','📚'];
?>
<h1>Customise routine</h1>

<div class="two-col">
  <section class="card">
    <h2>Add activity</h2>
    <form method="post" enctype="multipart/form-data" class="form">
      <input type="hidden" name="action" value="add">

      <label>Activity name
        <input type="text" name="name" maxlength="100" placeholder="e.g. Brush teeth">
      </label>
      <div class="row">
        <label>Scheduled time <input type="time" name="time"></label>
        <label>Duration (minutes) <input type="number" name="duration" value="10" min="1" max="120"></label>
      </div>

      <label>Icon
        <select name="icon">
          <?php foreach ($icons as $ic): ?><option value="<?= $ic ?>"><?= $ic ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Picture (optional, replaces the icon)
        <input type="file" name="picture" accept="image/*">
      </label>
      <label>Instructions (optional)
        <textarea name="instructions" rows="2" maxlength="255"></textarea>
      </label>
      <button class="btn" type="submit">Save activity</button>
    </form>
  </section>

  <section class="card">
    <h2>Activity order</h2>
    <p class="muted">Drag the handle to reorder, then press Save routine.</p>

    <?php $acts = get_activities(); if (!$acts): ?>
      <p class="empty">No activities yet. Add the first activity using the form.</p>
    <?php else: ?>
    <ul id="sortlist" class="sortlist">
      <?php foreach ($acts as $a): ?>
      <li data-id="<?= $a['id'] ?>">
        <span class="handle" title="Drag to reorder">⠿</span>
        <span class="thumb">
          <?php if ($a['picture']): ?><img src="<?= BASE ?>/assets/uploads/<?= e($a['picture']) ?>" alt=""><?php else: ?><?= e($a['icon']) ?><?php endif; ?>
        </span>
        <span class="info"><strong><?= e($a['name']) ?></strong>
          <small><?= e(date('h:i A', strtotime($a['time']))) ?> &middot; <?= (int)$a['duration'] ?> min</small></span>
        <form method="post" onsubmit="return confirm('Remove this activity?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $a['id'] ?>">
          <button class="icon-btn" title="Delete" aria-label="Delete <?= e($a['name']) ?>">🗑️</button>
        </form>
      </li>
      <?php endforeach; ?>
    </ul>
    <form method="post" id="orderForm">
      <input type="hidden" name="action" value="save_order">
      <input type="hidden" name="order" id="orderInput">
      <button class="btn" type="submit">Save routine</button>
    </form>
    <?php endif; ?>
  </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="<?= BASE ?>/assets/js/app.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
