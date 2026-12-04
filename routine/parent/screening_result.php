<?php
include '../includes/functions.php';

$result = get_screening((int)get('id'));
if ($result == null) {
    set_message('Screening not found.', 'err');
    redirect('screening.php');
}
$child = $_SESSION['children'][$result['child_id']];
$questions = get_questions();
$flagged = get_flagged($result['answers']);

$page_title = 'Screening Result';
$active = 'home';
$crumb = '<a href="home.php">Parent Home</a> / <a href="screening.php">M-CHAT-R Screening</a> / Result';
include '../includes/parent_header.php';
?>
<div class="pg-row">
  <h1 class="pg">Screening Result</h1>
  <div class="no-print">
    <button class="btn ghost" type="button" onclick="window.print()">Download PDF</button>
    <a class="btn" href="home.php">Go to home</a>
  </div>
</div>
<p class="sub"><?= h($child['name']) ?> · <?= $result['date'] ?></p>

<section class="result risk-box-<?= strtolower($result['risk']) ?>">
  <div class="score"><strong><?= $result['score'] ?></strong><small>out of 20</small></div>
  <div>
    <h2><?= $result['risk'] ?> risk</h2>
    <p><?= h(get_advice($result['risk'])) ?></p>
  </div>
</section>

<section class="panel">
  <h3>Answers that counted toward the score (<?= count($flagged) ?>)</h3>
  <?php if (count($flagged) == 0) { ?><p class="empty">None of the answers were flagged.</p><?php } ?>
  <ul class="flag-list">
    <?php foreach ($flagged as $number) { ?>
      <li><?= $number ?>. <?= h($questions[$number]) ?> <b>(<?= ($result['answers'][$number] == 'yes') ? 'Yes' : 'No' ?>)</b></li>
    <?php } ?>
  </ul>
  <p class="disclaimer">This result is not a medical diagnosis. Please talk to a healthcare professional if you have any concerns about your child's development.</p>
</section>
<p class="no-print"><a class="btn ghost" href="screening.php">Back to screenings</a></p>
<?php include '../includes/parent_footer.php'; ?>
