<?php
require_once __DIR__ . '/../includes/layout.php';
$d = sel_date();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $time = trim($_POST['time'] ?? '');
    if ($name === '' || $time === '') {
        flash('Please provide an activity name and scheduled time.', 'err');
        go('add_activity.php?d=' . $d);
    }
    $duration = min(120, max(1, (int)($_POST['duration'] ?? 10)));
    $icon  = trim($_POST['icon'] ?? '⭐');
    $instr = trim($_POST['instructions'] ?? '');

    $picture = '';   // optional uploaded picture
    if (!empty($_FILES['picture']['name']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) && $_FILES['picture']['size'] <= 2 * 1024 * 1024) {
            $picture = uniqid('act_') . '.' . $ext;
            move_uploaded_file($_FILES['picture']['tmp_name'], __DIR__ . '/../assets/uploads/' . $picture);
        } else {
            flash('Picture must be JPG, PNG, GIF or WEBP and under 2 MB.', 'err');
            go('add_activity.php?d=' . $d);
        }
    }
    add_activity($name, $time, $duration, $icon, $picture, $instr, $d);
    flash('Activity added.');
    go('customise.php?d=' . $d);
}

parent_head('Add Activity', 'routine', [['Parent Home', 'home.php'], ['Daily Routine', 'routine.php'], ['Customize Routine', 'customise.php?d=' . $d], ['Add Activity']]);
?>
<h1 class="pg">Add Activity</h1>
<form method="post" enctype="multipart/form-data" class="grid-2 narrow-left">
  <input type="hidden" name="d" value="<?= e($d) ?>">
  <section class="panel">
    <h3>Activity Image</h3>
    <div class="preview" id="previewTile"><span id="previewIcon">⭐</span></div>
    <p class="small-h">Choose a preset</p>
    <div class="presets">
      <?php foreach (preset_icons() as $k => $ic): ?>
        <label><input type="radio" name="icon" value="<?= $ic ?>" <?= $k === 0 ? 'checked' : '' ?>><span><?= $ic ?></span></label>
      <?php endforeach; ?>
    </div>
    <label class="field">Or upload a picture (optional)
      <input type="file" name="picture" id="pictureInput" accept="image/*">
    </label>
  </section>
  <section class="panel">
    <h3>Activity details</h3>
    <label class="field">Activity Name
      <input type="text" name="name" maxlength="100" placeholder="e.g. Take a nap">
    </label>
    <div class="two">
      <label class="field">Time <input type="time" name="time"></label>
      <label class="field">Duration
        <select name="duration">
          <?php foreach ([3, 5, 10, 15, 20, 30, 45, 60] as $m): ?><option value="<?= $m ?>" <?= $m === 10 ? 'selected' : '' ?>><?= $m ?> min</option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <label class="field">Instructions (optional)
      <textarea name="instructions" rows="3" maxlength="255" placeholder="e.g. Brush for two minutes"></textarea>
    </label>
    <div class="form-actions">
      <a class="btn ghost" href="customise.php?d=<?= e($d) ?>">Cancel</a>
      <button class="btn" type="submit">Save</button>
    </div>
  </section>
</form>
<?php parent_foot(); ?>
