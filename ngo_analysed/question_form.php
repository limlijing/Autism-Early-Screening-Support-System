<?php
/*
 * question_form.php  -  Process 6.1  Manage Screening Questions  (add / edit form)
 *
 * Business Rules checked before saving:
 *   Rule 3  question number and text must be filled
 *   Rule 4  question number must be unique
 *   Rule 5  status must be Active or Inactive
 */
require_once 'includes/auth.php';
require_once 'includes/repo.php';

$pageTitle  = 'Screening Question';
$activePage = 'questions';

$id      = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$editing = $id > 0;

$form = ['number' => '', 'text' => '', 'status' => 'Active'];

if ($editing) {
    $row = repoQuestion($id);
    if (!$row) {
        setFlash('danger', 'Question not found.');
        header('Location: questions.php');
        exit;
    }
    $form = [
        'number' => $row['SQquestionNumber'],
        'text'   => $row['SQquestionText'],
        'status' => $row['SQactiveStatus'],
    ];
}

$errors = [];

// ---- The form was submitted -------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $form = [
        'number' => trim($_POST['number'] ?? ''),
        'text'   => trim($_POST['text'] ?? ''),
        'status' => $_POST['status'] ?? '',
    ];

    if (filter_var($form['number'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        $errors[] = 'Question number must be a whole number of 1 or more.';
    }
    if ($form['text'] === '') {
        $errors[] = 'Question text is required.';
    } elseif (textLength($form['text']) > 500) {
        $errors[] = 'Question text must not be longer than 500 characters.';
    }
    if (!in_array($form['status'], ['Active', 'Inactive'], true)) {
        $errors[] = 'Status must be Active or Inactive.';
    }
    if (!$errors) {
        if (repoQuestionNumberExists((int)$form['number'], $id)) {
            $errors[] = 'Question number ' . (int)$form['number'] . ' is already used by another question.';
        }
    }

    if (!$errors) {
        repoSaveQuestion($id, (int)$form['number'], $form['text'], $form['status'], $adminUsername);
        setFlash('success', $editing ? 'Question updated.' : 'Question added.');
        header('Location: questions.php');
        exit;
    }
}

require 'includes/header.php';
?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card p-4" style="max-width:720px">
    <h5><?= $editing ? 'Edit question' : 'Add a new question' ?></h5>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <div class="mb-3">
            <label class="form-label">Question number</label>
            <input type="number" name="number" min="1" class="form-control" value="<?= e($form['number']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Question text</label>
            <textarea name="text" rows="3" maxlength="500" class="form-control" required><?= e($form['text']) ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="Active"   <?= $form['status'] === 'Active'   ? 'selected' : '' ?>>Active (shown to parents)</option>
                <option value="Inactive" <?= $form['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive (hidden)</option>
            </select>
        </div>
        <button class="btn btn-danger">Save</button>
        <a href="questions.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
</div>

<?php require 'includes/footer.php'; ?>