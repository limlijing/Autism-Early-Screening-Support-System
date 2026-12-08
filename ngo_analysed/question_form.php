<?php
/*
 * question_form.php  -  Process 6.1  Manage Screening Questions  (add / edit form)
 *
 *   question_form.php          -> empty form to ADD a question
 *   question_form.php?id=5     -> form filled with question 5 to EDIT it
 *
 * Business Rules checked before saving:
 *   Rule 3  question number and text must be filled
 *   Rule 4  question number must be unique
 *   Rule 5  status must be Active or Inactive
 */
require 'includes/auth.php';
require 'includes/db.php';
require 'includes/functions.php';

$pageTitle  = 'Screening Question';
$activePage = 'questions';

$id      = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$editing = $id > 0;

// Values shown in the form (empty for a new question)
$form = ['number' => '', 'text' => '', 'status' => 'Active'];

if ($editing) {
    $row = dbRow($pdo, 'SELECT * FROM Screening_Question WHERE QuestionID = :id', [':id' => $id]);
    if (!$row) {
        setFlash('danger', 'Question not found.');
        header('Location: questions.php');
        exit;
    }
    $form = ['number' => $row['SQquestionNumber'], 'text' => $row['SQquestionText'], 'status' => $row['SQactiveStatus']];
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

    // Validation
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
        // Rule 4: no other question may already use this number
        $same = dbValue($pdo,
            'SELECT COUNT(*) FROM Screening_Question WHERE SQquestionNumber = :n AND QuestionID <> :id',
            [':n' => (int)$form['number'], ':id' => $id]);
        if ($same > 0) {
            $errors[] = 'Question number ' . (int)$form['number'] . ' is already used by another question.';
        }
    }

    // Save
    if (!$errors) {
        if ($editing) {
            $stmt = $pdo->prepare(
                'UPDATE Screening_Question
                    SET SQquestionNumber = :n, SQquestionText = :t, SQactiveStatus = :s, SQAusername = :a
                  WHERE QuestionID = :id');
            $stmt->execute([':n' => (int)$form['number'], ':t' => $form['text'], ':s' => $form['status'],
                            ':a' => $adminUsername, ':id' => $id]);
            setFlash('success', 'Question updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO Screening_Question (SQquestionNumber, SQquestionText, SQactiveStatus, SQAusername)
                 VALUES (:n, :t, :s, :a)');
            $stmt->execute([':n' => (int)$form['number'], ':t' => $form['text'], ':s' => $form['status'], ':a' => $adminUsername]);
            setFlash('success', 'Question added.');
        }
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
