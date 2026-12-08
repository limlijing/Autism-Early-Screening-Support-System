<?php
/*
 * history.php  -  Process 6.3  Review Screening History
 *
 * Step 1: choose a child                      -> history.php?child_id=1
 * Step 2: the screenings of that child appear  (Query d)
 * Step 3: click one screening to see every answer (Query e)
 *                                             -> history.php?child_id=1&screening_id=6
 *
 * Business Rule 14: the answers of an individual child are shown ONLY on this page.
 */
require 'includes/auth.php';
require 'includes/db.php';
require 'includes/functions.php';

$pageTitle  = 'Screening History';
$activePage = 'history';

$childId     = (int)($_GET['child_id'] ?? 0);
$screeningId = (int)($_GET['screening_id'] ?? 0);

// All children for the drop-down list
$children = dbRows($pdo,
    'SELECT c.ChildID, c.Cname, p.Pname
       FROM Child c JOIN Parent p ON p.Pemail = c.CPemail
      ORDER BY c.Cname');

$child = $screenings = $screening = $answers = null;

if ($childId > 0) {
    // The chosen child
    $child = dbRow($pdo,
        'SELECT c.*, p.Pname, p.Pemail FROM Child c JOIN Parent p ON p.Pemail = c.CPemail WHERE c.ChildID = :id',
        [':id' => $childId]);
}
if ($child) {
    // (d) screening history of the child, newest first
    $screenings = dbRows($pdo,
        'SELECT s.ScreeningID, s.SscreeningDate, r.SRscore, r.SRriskLevel
           FROM Screening s
           JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.SChildID = :id
          ORDER BY s.SscreeningDate DESC', [':id' => $childId]);
}
if ($child && $screeningId > 0) {
    // The chosen screening (it must belong to the chosen child)
    $screening = dbRow($pdo,
        'SELECT s.ScreeningID, s.SscreeningDate, r.SRscore, r.SRriskLevel
           FROM Screening s JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
          WHERE s.ScreeningID = :sid AND s.SChildID = :cid',
        [':sid' => $screeningId, ':cid' => $childId]);
}
if ($screening) {
    // (e) every answer of that screening with the question number and text
    $answers = dbRows($pdo,
        'SELECT q.SQquestionNumber AS num, q.SQquestionText AS text, a.SAanswerValue AS answer
           FROM Screening_Answer a
           JOIN Screening_Question q ON q.QuestionID = a.SAQuestionID
          WHERE a.SAScreeningID = :sid
          ORDER BY q.SQquestionNumber', [':sid' => $screeningId]);
}

require 'includes/header.php';
?>

<!-- Step 1: choose a child -->
<form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-auto">
        <label class="form-label mb-0">Child</label>
        <select name="child_id" class="form-select" onchange="this.form.submit()">
            <option value="">-- choose a child --</option>
            <?php foreach ($children as $c): ?>
                <option value="<?= (int)$c['ChildID'] ?>" <?= $childId === (int)$c['ChildID'] ? 'selected' : '' ?>>
                    <?= e($c['Cname']) ?> (parent: <?= e($c['Pname']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <noscript><div class="col-auto"><button class="btn btn-danger">Show</button></div></noscript>
</form>

<?php if ($child): ?>
    <!-- Step 2: list of screenings -->
    <div class="card p-3 mb-4">
        <h5><?= e($child['Cname']) ?> <small class="text-muted">| Parent: <?= e($child['Pname']) ?> (<?= e($child['Pemail']) ?>)</small></h5>
        <table class="table align-middle mb-0">
            <thead><tr><th>Screening ID</th><th>Date</th><th>Score</th><th>Risk level</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($screenings as $s): ?>
                <tr <?= $screeningId === (int)$s['ScreeningID'] ? 'class="table-active"' : '' ?>>
                    <td>#<?= (int)$s['ScreeningID'] ?></td>
                    <td><?= e($s['SscreeningDate']) ?></td>
                    <td><?= (int)$s['SRscore'] ?> / 20</td>
                    <td><?= riskBadge($s['SRriskLevel']) ?></td>
                    <td><a class="btn btn-sm btn-outline-primary"
                           href="history.php?child_id=<?= $childId ?>&screening_id=<?= (int)$s['ScreeningID'] ?>">View answers</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$screenings): ?><tr><td colspan="5" class="text-muted">No previous screening history found for this child.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($childId > 0): ?>
    <div class="alert alert-warning">Child not found.</div>
<?php endif; ?>

<?php if ($screening && $answers !== null): ?>
    <!-- Step 3: the answers -->
    <div class="card p-3">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Answers of screening #<?= (int)$screening['ScreeningID'] ?> (<?= e($screening['SscreeningDate']) ?>)
                <?= riskBadge($screening['SRriskLevel']) ?></h5>
            <a class="btn btn-danger" href="notes.php?screening_id=<?= (int)$screening['ScreeningID'] ?>">Write recommendation note</a>
        </div>
        <table class="table table-sm mt-3 mb-0">
            <thead><tr><th>No.</th><th>Question</th><th>Answer</th></tr></thead>
            <tbody>
            <?php foreach ($answers as $a): ?>
                <tr><td><?= (int)$a['num'] ?></td><td><?= e($a['text']) ?></td>
                    <td><span class="badge text-bg-<?= $a['answer'] === 'Yes' ? 'primary' : 'secondary' ?>"><?= e($a['answer']) ?></span></td></tr>
            <?php endforeach; ?>
            <?php if (!$answers): ?><tr><td colspan="3" class="text-muted">No answers were saved for this screening.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
