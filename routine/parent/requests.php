<?php
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $decision = post('decision');
    if ($decision == 'approve' || $decision == 'dismiss' || $decision == 'seen') {
        review_request((int)post('id'), $decision);
        if ($decision == 'approve') {
            set_message('Request approved. The routine was updated.');
        } elseif ($decision == 'dismiss') {
            set_message('Request dismissed. The routine was not changed.');
        } else {
            set_message('Marked as seen.');
        }
    }
    redirect('requests.php');
}

$tab = 'pending';
if (get('tab') == 'history') {
    $tab = 'history';
}

// split the requests into pending and history (newest first)
$pending = array();
$history = array();
foreach (array_reverse($_SESSION['requests']) as $r) {
    if ($r['status'] == 'Pending' || $r['status'] == 'New') {
        $pending[] = $r;
    } else {
        $history[] = $r;
    }
}

// builds the sentence shown on the card
function request_text($r) {
    $name = $_SESSION['children'][$r['child_id']]['name'];
    if ($r['type'] == 'Change Activity') {
        return $name . ' wants to do a different activity (' . strtolower($r['detail']) . ').';
    } elseif ($r['type'] == 'Give Up') {
        return $name . ' feels tired and wants a break. ' . $r['activity_name'] . ' was skipped.';
    }
    return $name . ' needs help with ' . strtolower($r['activity_name']) . '.';
}

function request_icon($type) {
    if ($type == 'Change Activity') { return '🍀'; }
    if ($type == 'Give Up') { return '😴'; }
    return '🆘';
}

function request_color($type) {
    if ($type == 'Change Activity') { return 'purple'; }
    if ($type == 'Give Up') { return 'yellow'; }
    return 'red';
}

$page_title = 'Change Requests';
$active = 'routine';
$crumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / Change Requests';
include '../includes/parent_header.php';
?>
<h1 class="pg">Change Requests</h1>
<div class="tabs">
  <a class="tab <?= ($tab == 'pending') ? 'on' : '' ?>" href="requests.php">Pending (<?= count($pending) ?>)</a>
  <a class="tab <?= ($tab == 'history') ? 'on' : '' ?>" href="requests.php?tab=history">History</a>
</div>

<?php if ($tab == 'pending') { ?>
  <?php if (count($pending) == 0) { ?><p class="empty">No pending requests. New ones from your child will appear here.</p><?php } ?>
  <div class="req-grid">
  <?php foreach ($pending as $r) { ?>
    <div class="req-card <?= request_color($r['type']) ?>">
      <span class="req-ic"><?= request_icon($r['type']) ?></span>
      <div>
        <strong><?= h(request_text($r)) ?></strong>
        <small>Requested at <?= $r['time'] ?></small>
        <form method="post" class="req-actions">
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <?php if ($r['type'] == 'Change Activity') { ?>
            <button class="btn" name="decision" value="approve">Approve</button>
            <button class="btn light" name="decision" value="dismiss">Not Now</button>
          <?php } else { ?>
            <button class="btn" name="decision" value="seen">Got it</button>
          <?php } ?>
        </form>
      </div>
    </div>
  <?php } ?>
  </div>
<?php } else { ?>
  <?php if (count($history) == 0) { ?><p class="empty">No past requests yet.</p><?php } ?>
  <div class="req-grid">
  <?php foreach ($history as $r) { ?>
    <div class="req-card <?= request_color($r['type']) ?> done">
      <span class="req-ic"><?= request_icon($r['type']) ?></span>
      <div><strong><?= h(request_text($r)) ?></strong><small><?= $r['created'] ?> · <b><?= $r['status'] ?></b></small></div>
    </div>
  <?php } ?>
  </div>
<?php } ?>
<?php include '../includes/parent_footer.php'; ?>
