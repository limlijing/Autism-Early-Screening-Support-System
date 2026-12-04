<?php
require_once __DIR__ . '/../includes/layout.php';
$c = cur_child(); $qs = mchat_questions(); $ans = []; $missing = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($qs as $i => $q) {
        $v = $_POST['q'][$i] ?? '';
        $ans[$i] = in_array($v, ['yes', 'no']) ? $v : '';
        if ($ans[$i] === '') $missing[] = $i;
    }
    if ($missing) flash('Please answer all 20 questions before submitting.', 'err');
    else go('screening_result.php?id=' . save_screening($c['id'], $ans));
}
$hist = child_screenings($c['id']);
parent_head('M-CHAT-R Screening', 'home', [['Parent Home', 'home.php'], ['M-CHAT-R Screening']]);
?>
<h1 class="pg">M-CHAT-R Screening</h1>
<p class="sub">Early autism screening for <strong><?= e($c['name']) ?></strong> (<?= e(age_text($c['dob'])) ?>). Answer based on how your child usually behaves. This is a screening tool, not a diagnosis.</p>

<form method="post" id="scrForm">
  <div class="scr-progress no-print"><div class="bar-w"><div class="bar-w-in" id="scrBar" style="width:0"></div></div><small><span id="scrCount">0</span> of 20 answered</small></div>
  <?php foreach ($qs as $i => $q): ?>
  <fieldset class="q <?= in_array($i, $missing) ? 'miss' : '' ?>">
    <legend><?= $i ?>. <?= e($q) ?></legend>
    <label><input type="radio" name="q[<?= $i ?>]" value="yes" <?= ($ans[$i] ?? '') === 'yes' ? 'checked' : '' ?>> Yes</label>
    <label><input type="radio" name="q[<?= $i ?>]" value="no" <?= ($ans[$i] ?? '') === 'no' ? 'checked' : '' ?>> No</label>
  </fieldset>
  <?php endforeach; ?>
  <div class="form-actions"><button class="btn">Submit screening</button></div>
</form>

<section class="panel">
  <h3>Past screenings for <?= e($c['name']) ?></h3>
  <?php if (!$hist): ?><p class="empty">No screenings yet.</p><?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Score</th><th>Risk</th><th></th></tr></thead><tbody>
    <?php foreach ($hist as $x): ?>
      <tr><td><?= e($x['date']) ?></td><td><?= $x['score'] ?>/20</td><td><span class="risk risk-<?= strtolower($x['risk']) ?>"><?= e($x['risk']) ?></span></td><td><a href="screening_result.php?id=<?= $x['id'] ?>">View result</a></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
<?php parent_foot(); ?>
