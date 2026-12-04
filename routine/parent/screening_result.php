<?php
require_once __DIR__ . '/../includes/layout.php';
$x = get_screening((int)($_GET['id'] ?? 0));
if (!$x) { flash('Screening not found.', 'err'); go('screening.php'); }
$kids = children(); $k = $kids[$x['child_id']] ?? cur_child();
$qs = mchat_questions(); $flag = mchat_flagged($x['answers']);
parent_head('Screening Result', 'home', [['Parent Home', 'home.php'], ['M-CHAT-R Screening', 'screening.php'], ['Result']]);
?>
<div class="pg-row"><h1 class="pg">Screening Result</h1>
  <div class="no-print"><button class="btn ghost" type="button" onclick="window.print()">Download PDF</button> <a class="btn" href="home.php">Go to home</a></div></div>
<p class="sub"><?= e($k['name']) ?> · <?= e($x['date']) ?></p>
<section class="result risk-box-<?= strtolower($x['risk']) ?>">
  <div class="score"><strong><?= $x['score'] ?></strong><small>out of 20</small></div>
  <div><h2><?= e($x['risk']) ?> risk</h2><p><?= e(mchat_advice($x['risk'])) ?></p></div>
</section>
<section class="panel">
  <h3>Answers that counted toward the score (<?= count($flag) ?>)</h3>
  <?php if (!$flag): ?><p class="empty">None of the answers were flagged.</p><?php endif; ?>
  <ul class="flag-list"><?php foreach ($flag as $i): ?><li><?= $i ?>. <?= e($qs[$i]) ?> <b>(<?= $x['answers'][$i] === 'yes' ? 'Yes' : 'No' ?>)</b></li><?php endforeach; ?></ul>
  <p class="disclaimer">This result is not a medical diagnosis. Please talk to a healthcare professional if you have any concerns about your child's development.</p>
</section>
<p class="no-print"><a class="btn ghost" href="screening.php">Back to screenings</a></p>
<?php parent_foot(); ?>
