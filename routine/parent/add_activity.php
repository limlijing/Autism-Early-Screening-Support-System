<?php
require_once __DIR__ . '/../includes/layout.php';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$a = $id ? get_activity($id) : null;
$d = $a ? $a['date'] : sel_date();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $time = trim($_POST['time'] ?? '');
    $back = 'add_activity.php?' . ($a ? 'id=' . $id : 'd=' . $d);
    if ($name === '' || $time === '') { flash('Please provide an activity name and scheduled time.', 'err'); go($back); }
    $duration = min(120, max(1, (int)($_POST['duration'] ?? 10)));
    $icon = trim($_POST['icon'] ?? '⭐'); $instr = trim($_POST['instructions'] ?? '');
    $picture = save_upload('picture');
    if ($picture === false) { flash('Picture must be JPG, PNG, GIF or WEBP and under 2 MB.', 'err'); go($back); }
    if ($a) { update_activity($id, $name, $time, $duration, $icon, $picture, $instr); flash('Activity updated.'); }
    else    { add_activity($name, $time, $duration, $icon, $picture, $instr, $d); flash('Activity added.'); }
    go('customise.php?d=' . $d);
}
$icon0 = $a ? $a['icon'] : '⭐';
parent_head($a ? 'Edit Activity' : 'Add Activity', 'routine', [['Parent Home', 'home.php'], ['Daily Routine', 'routine.php'], ['Customize Routine', 'customise.php?d=' . $d], [$a ? 'Edit Activity' : 'Add Activity']]);
?>
<h1 class="pg"><?= $a ? 'Edit Activity' : 'Add Activity' ?></h1>
<form method="post" enctype="multipart/form-data" class="grid-2 narrow-left">
  <input type="hidden" name="d" value="<?= e($d) ?>"><input type="hidden" name="id" value="<?= $id ?>">
  <section class="panel">
    <h3>Activity Image</h3>
    <div class="preview" id="previewTile"><?php if ($a && $a['picture']): ?><img src="<?= BASE ?>/assets/uploads/<?= e($a['picture']) ?>" alt=""><?php else: ?><span id="previewIcon"><?= e($icon0) ?></span><?php endif; ?></div>
    <p class="small-h">Choose a preset</p>
    <div class="presets">
      <?php foreach (preset_icons() as $ic): ?>
        <label><input type="radio" name="icon" value="<?= $ic ?>" <?= $ic === $icon0 ? 'checked' : '' ?>><span><?= $ic ?></span></label>
      <?php endforeach; ?>
    </div>
    <label class="field">Or upload a picture (optional)<input type="file" name="picture" id="pictureInput" accept="image/*"></label>
  </section>
  <section class="panel">
    <h3>Activity details</h3>
    <label class="field">Activity Name<input type="text" name="name" maxlength="100" placeholder="e.g. Take a nap" value="<?= e($a['name'] ?? '') ?>"></label>
    <div class="two">
      <label class="field">Time <input type="time" name="time" value="<?= e($a['time'] ?? '') ?>"></label>
      <label class="field">Duration
        <select name="duration">
          <?php foreach ([3, 5, 10, 15, 20, 30, 45, 60] as $m): ?><option value="<?= $m ?>" <?= $m == ($a['duration'] ?? 10) ? 'selected' : '' ?>><?= $m ?> min</option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <label class="field">Instructions (optional)<textarea name="instructions" rows="3" maxlength="255" placeholder="e.g. Brush for two minutes"><?= e($a['instructions'] ?? '') ?></textarea></label>
    <div class="form-actions">
      <a class="btn ghost" href="customise.php?d=<?= e($d) ?>">Cancel</a>
      <button class="btn" type="submit">Save</button>
    </div>
  </section>
</form>
<?php parent_foot(); ?>
