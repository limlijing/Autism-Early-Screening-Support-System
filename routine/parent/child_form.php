<?php
require_once __DIR__ . '/../includes/layout.php';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$kids = children(); $k = $kids[$id] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $dob = trim($_POST['dob'] ?? '');
    $gender = in_array($_POST['gender'] ?? '', ['Male', 'Female']) ? $_POST['gender'] : 'Female';
    $diag = trim($_POST['diagnosis'] ?? ''); $notes = trim($_POST['notes'] ?? '');
    $back = 'child_form.php' . ($k ? '?id=' . $id : '');
    if ($name === '' || !valid_date($dob, '') || $dob > today()) { flash('Please fill in the name and a valid date of birth.', 'err'); go($back); }
    $photo = save_upload('photo');
    if ($photo === false) { flash('Photo must be JPG, PNG, GIF or WEBP and under 2 MB.', 'err'); go($back); }
    if ($k) { update_child($id, $name, $dob, $gender, $diag, $notes, $photo); flash('Child profile saved.'); }
    else { $nid = add_child($name, $dob, $gender, $diag, $notes, $photo); set_active_child($nid); flash('Child profile added and set as active.'); }
    go('children.php');
}
$diags = ['Autism Spectrum Disorder', 'Under screening', 'No diagnosis', 'Other'];
parent_head($k ? 'Edit Child' : 'Add Child', 'children', [['Parent Home', 'home.php'], ['My Children', 'children.php'], [$k ? 'Edit Child' : 'Add Child']]);
?>
<h1 class="pg"><?= $k ? 'Edit Child' : 'Add Child' ?></h1>
<form method="post" enctype="multipart/form-data" class="grid-2 narrow-left">
  <input type="hidden" name="id" value="<?= $id ?>">
  <section class="panel">
    <h3>Photo</h3>
    <div class="preview" id="previewTile"><?php if ($k && $k['photo']): ?><img src="<?= BASE ?>/assets/uploads/<?= e($k['photo']) ?>" alt=""><?php else: ?><span id="previewIcon"><?= $k ? child_avatar($k) : '📷' ?></span><?php endif; ?></div>
    <label class="field">Add photo (optional)<input type="file" name="photo" id="pictureInput" accept="image/*"></label>
  </section>
  <section class="panel">
    <h3>Child details</h3>
    <label class="field">Name<input type="text" name="name" maxlength="100" value="<?= e($k['name'] ?? '') ?>"></label>
    <div class="two">
      <label class="field">Date of birth<input type="date" name="dob" max="<?= today() ?>" value="<?= e($k['dob'] ?? '') ?>"></label>
      <label class="field">Gender<select name="gender"><option <?= ($k['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option><option <?= ($k['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option></select></label>
    </div>
    <label class="field">Diagnosis<select name="diagnosis"><?php foreach ($diags as $dg): ?><option <?= ($k['diagnosis'] ?? '') === $dg ? 'selected' : '' ?>><?= e($dg) ?></option><?php endforeach; ?></select></label>
    <label class="field">Additional notes<textarea name="notes" rows="3" maxlength="255"><?= e($k['notes'] ?? '') ?></textarea></label>
    <div class="form-actions"><a class="btn ghost" href="children.php">Cancel</a><button class="btn">Save</button></div>
  </section>
</form>
<?php parent_foot(); ?>
