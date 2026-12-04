<?php
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // form 1: personal information
    if (post('action') == 'info') {
        $name = post('name');
        $email = post('email');
        $phone = post('phone');
        if ($name == '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_message('Please enter your name and a valid email address.', 'err');
        } else {
            $_SESSION['parent']['name'] = $name;
            $_SESSION['parent']['email'] = $email;
            $_SESSION['parent']['phone'] = $phone;
            set_message('Profile updated.');
        }
    }

    // form 2: change password
    if (post('action') == 'password') {
        $old = post('old');
        $new = post('new');
        $confirm = post('confirm');
        if (!password_verify($old, $_SESSION['parent']['password'])) {
            set_message('Current password is incorrect.', 'err');
        } elseif (strlen($new) < 8) {
            set_message('New password must be at least 8 characters.', 'err');
        } elseif ($new != $confirm) {
            set_message('New password and confirmation do not match.', 'err');
        } else {
            $_SESSION['parent']['password'] = password_hash($new, PASSWORD_DEFAULT);
            set_message('Password changed.');
        }
    }
    redirect('profile.php');
}

$parent = get_parent();

$page_title = 'Profile';
$active = 'profile';
$crumb = '<a href="home.php">Parent Home</a> / Profile';
include '../includes/parent_header.php';
?>
<h1 class="pg">Profile</h1>

<div class="grid-2">
  <section class="panel">
    <h3>Personal information</h3>
    <form method="post">
      <input type="hidden" name="action" value="info">
      <label class="field">Full name <input type="text" name="name" value="<?= h($parent['name']) ?>"></label>
      <label class="field">Email <input type="email" name="email" value="<?= h($parent['email']) ?>"></label>
      <label class="field">Phone <input type="tel" name="phone" value="<?= h($parent['phone']) ?>"></label>
      <button class="btn">Save changes</button>
    </form>
  </section>

  <section class="panel">
    <h3>Change password</h3>
    <form method="post">
      <input type="hidden" name="action" value="password">
      <label class="field">Current password <input type="password" name="old"></label>
      <label class="field">New password (8+ characters) <input type="password" name="new"></label>
      <label class="field">Confirm new password <input type="password" name="confirm"></label>
      <button class="btn">Update password</button>
      <p><small>Demo password is <b>parent123</b> until you change it.</small></p>
    </form>
  </section>
</div>
<?php include '../includes/parent_footer.php'; ?>
