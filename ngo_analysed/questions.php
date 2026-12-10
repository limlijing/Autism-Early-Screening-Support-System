<?php
/*
 * questions.php  -  Process 6.1  Manage Screening Questions  (list page)
 *
 * Business Rules used here:  Rule 5 (Active / Inactive),  Rule 6 (used question can only be Inactive)
 */
require_once 'includes/auth.php';
require_once 'includes/repo.php';

$pageTitle  = 'Screening Questions';
$activePage = 'questions';

// ---- A. A button was pressed (POST) -----------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle') {
        $new = repoToggleQuestion($id, $adminUsername);
        if ($new !== null) {
            setFlash('success', "Question status changed to $new.");
        }
    } elseif ($action === 'delete') {
        if (repoDeleteQuestion($id)) {
            setFlash('success', 'Question deleted.');
        } else {
            setFlash('danger', 'This question is already used in screening answers, so it cannot be deleted. Set it to Inactive instead.');
        }
    }
    header('Location: questions.php');
    exit;
}

// ---- B. Normal page load: get the list --------------------------------------
$questions = repoQuestions();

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

                <!-- Delete button: disabled when the question is already used (Rule 6) -->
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