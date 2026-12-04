<?php
include '../includes/functions.php';

// if there is an id we are editing, if not we are adding a new activity
$id = (int)get('id');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)post('id');
}
$activity = null;
if ($id > 0) {
    $activity = get_activity($id);
}

if ($activity != null) {
    $date = $activity['date'];
} else {
    $date = valid_date(get('d'), today());
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $date = valid_date(post('d'), today());
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = post('name');
    $time = post('time');
    $duration = (int)post('duration');
    $icon = post('icon');
    $instructions = post('instructions');

    if ($name == '' || $time == '') {
        set_message('Please provide an activity name and scheduled time.', 'err');
        redirect('add_activity.php?' . ($activity != null ? 'id=' . $id : 'd=' . $date));
    }

    $picture = upload_picture('picture');
    if ($picture == 'error') {
        set_message('Picture must be JPG, PNG, GIF or WEBP and under 2 MB.', 'err');
        redirect('add_activity.php?' . ($activity != null ? 'id=' . $id : 'd=' . $date));
    }

    if ($activity != null) {
        update_activity($id, $name, $time, $duration, $icon, $picture, $instructions);
        set_message('Activity updated.');
    } else {
        add_activity($_SESSION['active_child'], $name, $time, $duration, $icon, $picture, $instructions, $date);
        set_message('Activity added.');
    }
    redirect('customise.php?d=' . $date);
}

// values to show in the form
$f_name = '';
$f_time = '';
$f_duration = 10;
$f_icon = '⭐';
$f_instructions = '';
$f_picture = '';
if ($activity != null) {
    $f_name = $activity['name'];
    $f_time = $activity['time'];
    $f_duration = $activity['duration'];
    $f_icon = $activity['icon'];
    $f_instructions = $activity['instructions'];
    $f_picture = $activity['picture'];
}
$title = ($activity != null) ? 'Edit Activity' : 'Add Activity';

$page_title = $title;
$active = 'routine';
$crumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / <a href="customise.php?d=' . $date . '">Customize Routine</a> / ' . $title;
include '../includes/parent_header.php';
?>
<h1 class="pg"><?= $title ?></h1>

<form method="post" enctype="multipart/form-data" class="grid-2 narrow-left">
  <input type="hidden" name="d" value="<?= $date ?>">
  <input type="hidden" name="id" value="<?= $id ?>">

  <section class="panel">
    <h3>Activity Image</h3>
    <div class="preview" id="previewTile">
      <?php if ($f_picture != '') { ?>
        <img src="../assets/uploads/<?= h($f_picture) ?>" alt="">
      <?php } else { ?>
        <span id="previewIcon"><?= $f_icon ?></span>
      <?php } ?>
    </div>
    <p class="small-h">Choose a preset</p>
    <div class="presets">
      <?php foreach (icon_list() as $ic) { ?>
        <label><input type="radio" name="icon" value="<?= $ic ?>" <?php if ($ic == $f_icon) { echo 'checked'; } ?>><span><?= $ic ?></span></label>
      <?php } ?>
    </div>
    <label class="field">Or upload a picture (optional)
      <input type="file" name="picture" id="pictureInput" accept="image/*">
    </label>
  </section>

  <section class="panel">
    <h3>Activity details</h3>
    <label class="field">Activity Name
      <input type="text" name="name" maxlength="100" placeholder="e.g. Take a nap" value="<?= h($f_name) ?>">
    </label>
    <div class="two">
      <label class="field">Time
        <input type="time" name="time" value="<?= h($f_time) ?>">
      </label>
      <label class="field">Duration
        <select name="duration">
          <?php foreach (array(3, 5, 10, 15, 20, 30, 45, 60) as $m) { ?>
            <option value="<?= $m ?>" <?php if ($m == $f_duration) { echo 'selected'; } ?>><?= $m ?> min</option>
          <?php } ?>
        </select>
      </label>
    </div>
    <label class="field">Instructions (optional)
      <textarea name="instructions" rows="3" maxlength="255"><?= h($f_instructions) ?></textarea>
    </label>
    <div class="form-actions">
      <a class="btn ghost" href="customise.php?d=<?= $date ?>">Cancel</a>
      <button class="btn" type="submit">Save</button>
    </div>
  </section>
</form>
<?php include '../includes/parent_footer.php'; ?>
