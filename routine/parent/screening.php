<?php
include '../includes/functions.php';

$child = get_active_child();
$questions = get_questions();
$answers = array();
$missing = array();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // read the answer of each question
    for ($i = 1; $i <= 20; $i++) {
        $answers[$i] = '';
        if (isset($_POST['q'][$i]) && ($_POST['q'][$i] == 'yes' || $_POST['q'][$i] == 'no')) {
            $answers[$i] = $_POST['q'][$i];
        } else {
            $missing[] = $i;
        }
    }

    if (count($missing) > 0) {
        set_message('Please answer all 20 questions before submitting.', 'err');
    } else {
        $id = save_screening($child['id'], $answers);
        redirect('screening_result.php?id=' . $id);
    }
}

$history = get_child_screenings($child['id']);

$page_title = 'M-CHAT-R Screening';
$active = 'home';
$crumb = '<a href="home.php">Parent Home</a> / M-CHAT-R Screening';
include '../includes/parent_header.php';
?>
<h1 class="pg">M-CHAT-R Screening</h1>
<p class="sub">Early autism screening for <strong><?= h($child['name']) ?></strong> (<?= age_text($child['dob']) ?>). Answer based on how your child usually behaves. This is a screening tool, not a diagnosis.</p>

<form method="post" id="scrForm">
  <div class="scr-progress no-print">
    <div class="bar-w"><div class="bar-w-in" id="scrBar" style="width:0"></div></div>
    <small><span id="scrCount">0</span> of 20 answered</small>
  </div>

  <?php foreach ($questions as $number => $text) { ?>
  <fieldset class="q <?= in_array($number, $missing) ? 'miss' : '' ?>">
    <legend><?= $number ?>. <?= h($text) ?></legend>
    <label><input type="radio" name="q[<?= $number ?>]" value="yes" <?php if (isset($answers[$number]) && $answers[$number] == 'yes') { echo 'checked'; } ?>> Yes</label>
    <label><input type="radio" name="q[<?= $number ?>]" value="no" <?php if (isset($answers[$number]) && $answers[$number] == 'no') { echo 'checked'; } ?>> No</label>
  </fieldset>
  <?php } ?>

  <div class="form-actions"><button class="btn">Submit screening</button></div>
</form>

<section class="panel">
  <h3>Past screenings for <?= h($child['name']) ?></h3>
  <?php if (count($history) == 0) { ?>
    <p class="empty">No screenings yet.</p>
  <?php } else { ?>
  <div class="table-wrap">
  <table>
    <tr><th>Date</th><th>Score</th><th>Risk</th><th></th></tr>
    <?php foreach ($history as $s) { ?>
    <tr>
      <td><?= $s['date'] ?></td>
      <td><?= $s['score'] ?>/20</td>
      <td><span class="risk risk-<?= strtolower($s['risk']) ?>"><?= $s['risk'] ?></span></td>
      <td><a href="screening_result.php?id=<?= $s['id'] ?>">View result</a></td>
    </tr>
    <?php } ?>
  </table>
  </div>
  <?php } ?>
</section>
<?php include '../includes/parent_footer.php'; ?>
