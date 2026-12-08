<?php
/*
 * questions.php  -  Process 6.1  Manage Screening Questions  (list page)
 *
 * Shows all M-CHAT-R questions. The administrator can:
 *   - open the Add / Edit form           (question_form.php)
 *   - switch a question Active <-> Inactive
 *   - delete a question that has NEVER been used in a screening answer
 *
 * Business Rules used here:  Rule 5 (Active / Inactive),  Rule 6 (used question can only be Inactive)
 */
require 'includes/auth.php';
require 'includes/db.php';
require 'includes/functions.php';

$pageTitle  = 'Screening Questions';
$activePage = 'questions';

// ---- A. A button was pressed (the form was sent with POST) ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();                                   // check the secret form token
    $id     = (int)($_POST['id'] ?? 0);            // which question
    $action = $_POST['action'] ?? '';              // which button

    if ($action === 'toggle') {
        // Switch the status: Active -> Inactive, or Inactive -> Active
        $current = dbValue($pdo, 'SELECT SQactiveStatus FROM Screening_Question WHERE QuestionID = :id', [':id' => $id]);
        if ($current) {
            $new  = ($current === 'Active') ? 'Inactive' : 'Active';
            $stmt = $pdo->prepare('UPDATE Screening_Question SET SQactiveStatus = :s, SQAusername = :a WHERE QuestionID = :id');
            $stmt->execute([':s' => $new, ':a' => $adminUsername, ':id' => $id]);
            setFlash('success', "Question status changed to $new.");
        }
    } elseif ($action === 'delete') {
        // Rule 6: a question that is already used in an answer must NOT be deleted
        $used = dbValue($pdo, 'SELECT COUNT(*) FROM Screening_Answer WHERE SAQuestionID = :id', [':id' => $id]);
        if ($used > 0) {
            setFlash('danger', 'This question is already used in screening answers, so it cannot be deleted. Set it to Inactive instead.');
        } else {
            $stmt = $pdo->prepare('DELETE FROM Screening_Question WHERE QuestionID = :id');
            $stmt->execute([':id' => $id]);
            setFlash('success', 'Question deleted.');
        }
    }
    header('Location: questions.php');             // reload the page (stops "resubmit form" problem)
    exit;
}

// ---- B. Normal page load: get the list --------------------------------------
// (a) all questions ordered by number;  used_count = how many answers use the question
$questions = dbRows($pdo,
    'SELECT q.*,
            (SELECT COUNT(*) FROM Screening_Answer a WHERE a.SAQuestionID = q.QuestionID) AS used_count
       FROM Screening_Question q
      ORDER BY q.SQquestionNumber');

require 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Only <strong>Active</strong> questions are shown to parents in a new screening. Changes do not affect screenings that are already completed.</p>
    <a href="question_form.php" class="btn btn-danger">+ Add question</a>
</div>

<div class="card p-3">
<table class="table align-middle mb-0">
    <thead><tr><th>No.</th><th>Question</th><th>Status</th><th>Used in answers</th><th>Maintained by</th><th style="width:260px">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($questions as $q): ?>
        <tr>
            <td><?= (int)$q['SQquestionNumber'] ?></td>
            <td><?= e($q['SQquestionText']) ?></td>
            <td><span class="badge text-bg-<?= $q['SQactiveStatus'] === 'Active' ? 'success' : 'secondary' ?>"><?= e($q['SQactiveStatus']) ?></span></td>
            <td><?= (int)$q['used_count'] ?></td>
            <td><?= e($q['SQAusername']) ?></td>
            <td class="d-flex gap-1">
                <a class="btn btn-sm btn-outline-primary" href="question_form.php?id=<?= (int)$q['QuestionID'] ?>">Edit</a>

                <!-- Active / Inactive button -->
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$q['QuestionID'] ?>">
                    <button class="btn btn-sm btn-outline-secondary"><?= $q['SQactiveStatus'] === 'Active' ? 'Set Inactive' : 'Set Active' ?></button>
                </form>

                <!-- Delete button: switched off when the question is already used (Rule 6) -->
                <form method="post" onsubmit="return confirm('Delete this question?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$q['QuestionID'] ?>">
                    <button class="btn btn-sm btn-outline-danger" <?= $q['used_count'] > 0 ? 'disabled title="Already used in answers"' : '' ?>>Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$questions): ?><tr><td colspan="6" class="text-muted">No questions yet. Click "Add question".</td></tr><?php endif; ?>
    </tbody>
</table>
</div>

<?php require 'includes/footer.php'; ?>
