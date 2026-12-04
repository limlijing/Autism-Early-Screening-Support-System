<?php
require_once __DIR__ . '/../includes/layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'info') {
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Please enter your name and a valid email address.', 'err');
        else { update_parent($name, $email, $phone); flash('Profile updated.'); }
    }
    if (($_POST['action'] ?? '') === 'password') {
        $new = $_POST['new'] ?? '';
        if (strlen($new) < 8) flash('New password must be at least 8 characters.', 'err');
        elseif ($new !== ($_POST['confirm'] ?? '')) flash('New password and confirmation do not match.', 'err');
        elseif (!change_password($_POST['old'] ?? '', $new)) flash('Current password is incorrect.', 'err');
        else flash('Password changed.');
    }
    go('profile.php');
}
$p = parent_info();
parent_head('Profile', 'profile', [['Parent Home', 'home.php'], ['Profile']]);
?>
<h1 class="pg">Profile</h1>
<div class="grid-2">
  <section class="panel">
    <h3>Personal information</h3>
    <form method="post">
      <input type="hidden" name="action" value="info">
      <label class="field">Full name<input type="text" name="name" value="<?= e($p['name']) ?>"></label>
      <label class="field">Email<input type="email" name="email" value="<?= e($p['email']) ?>"></label>
      <label class="field">Phone<input type="tel" name="phone" value="<?= e($p['phone']) ?>"></label>
      <button class="btn">Save changes</button>
    </form>
  </section>
  <section class="panel">
    <h3>Change password</h3>
    <form method="post">
      <input type="hidden" name="action" value="password">
      <label class="field">Current password<input type="password" name="old" autocomplete="current-password"></label>
      <label class="field">New password (8+ characters)<input type="password" name="new" autocomplete="new-password"></label>
      <label class="field">Confirm new password<input type="password" name="confirm" autocomplete="new-password"></label>
      <button class="btn">Update password</button>
      <p><small>Demo password is <b>parent123</b> until you change it.</small></p>
    </form>
  </section>
</div>
<?php parent_foot(); ?>
