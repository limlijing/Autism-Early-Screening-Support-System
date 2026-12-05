<?php
include '../includes/functions.php';

// if there is an id we are editing, if not we are adding a new child
$id = (int)get('id');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)post('id');
}
$kid = null;
if (isset($_SESSION['children'][$id])) {
    $kid = $_SESSION['children'][$id];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = post('name');
    $dob = post('dob');
    $gender = post('gender');
    $diagnosis = post('diagnosis');
    $notes = post('notes');

    $back = 'child_form.php';
    if ($kid != null) {
        $back = 'child_form.php?id=' . $id;
    }

    // the name is needed, and the date of birth must be a real date and not in the future
    if ($name == '' || valid_date($dob, '') == '' || $dob > today()) {
        set_message('Please fill in the name and a valid date of birth.', 'err');
        redirect($back);
    }
    if ($gender != 'Male') {
        $gender = 'Female';
    }

    $photo = upload_picture('photo');
    if ($photo == 'error') {
        set_message('Photo must be JPG, PNG, GIF or WEBP and under 2 MB.', 'err');
        redirect($back);
    }

    if ($kid != null) {
        update_child($id, $name, $dob, $gender, $diagnosis, $notes, $photo);
        set_message('Child profile saved.');
    } else {
        $new_id = add_child($name, $dob, $gender, $diagnosis, $notes, $photo);
        $_SESSION['active_child'] = $new_id;
        set_message('Child profile added and set as the active child.');
    }
    redirect('children.php');
}

// values to show in the form
$f_name = '';
$f_dob = '';
$f_gender = 'Female';
$f_diagnosis = '';
$f_notes = '';
if ($kid != null) {
    $f_name = $kid['name'];
    $f_dob = $kid['dob'];
    $f_gender = $kid['gender'];
    $f_diagnosis = $kid['diagnosis'];
    $f_notes = $kid['notes'];
}
$title = 'Add Child';
if ($kid != null) {
    $title = 'Edit Child';
}
$diagnosis_list = array('Autism Spectrum Disorder', 'Under screening', 'No diagnosis', 'Other');

$page_title = $title;
$active = 'children';
$crumb = '<a href="home.php">Parent Home</a> / <a href="children.php">My Children</a> / ' . $title;
include '../includes/parent_header.php';
?>
<h1 class="pg"><?= $title ?></h1>

<form method="post" enctype="multipart/form-data" class="grid-2 narrow-left">
  <input type="hidden" name="id" value="<?= $id ?>">

  <section class="panel">
    <h3>Photo</h3>
    <div class="preview" id="previewTile">
      <?php if ($kid != null) { ?><span><?= show_avatar($kid) ?></span><?php } else { ?><span>📷</span><?php } ?>
    </div>
    <label class="field">Add photo (optional)
      <input type="file" name="photo" id="pictureInput" accept="image/*">
    </label>
  </section>

  <section class="panel">
    <h3>Child details</h3>
    <label class="field">Name
      <input type="text" name="name" maxlength="100" value="<?= h($f_name) ?>">
    </label>
    <div class="two">
      <label class="field">Date of birth
        <input type="date" name="dob" max="<?= today() ?>" value="<?= h($f_dob) ?>">
      </label>
      <label class="field">Gender
        <select name="gender">
          <option <?php if ($f_gender == 'Female') { echo 'selected'; } ?>>Female</option>
          <option <?php if ($f_gender == 'Male') { echo 'selected'; } ?>>Male</option>
        </select>
      </label>
    </div>
    <label class="field">Diagnosis
      <select name="diagnosis">
        <?php foreach ($diagnosis_list as $d) { ?>
          <option <?php if ($d == $f_diagnosis) { echo 'selected'; } ?>><?= $d ?></option>
        <?php } ?>
      </select>
    </label>
    <label class="field">Additional notes
      <textarea name="notes" rows="3" maxlength="255"><?= h($f_notes) ?></textarea>
    </label>
    <div class="form-actions">
      <a class="btn ghost" href="children.php">Cancel</a>
      <button class="btn">Save</button>
    </div>
  </section>
</form>
<?php include '../includes/parent_footer.php'; ?>
