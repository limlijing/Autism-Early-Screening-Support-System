
<?php
/*
 * notes.php  -  Process 6.6  Send Recommendation Note
 */
require_once 'includes/auth.php';
require_once 'includes/repo.php';

$pageTitle  = 'Recommendation Notes';
$activePage = 'notes';

$errors    = [];
$preselect = (int)($_GET['screening_id'] ?? 0);
$message   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $action = $_POST['action'] ?? '';

    if ($action === 'send') {
        $screeningId = (int)($_POST['screening_id'] ?? 0);
        $message     = trim($_POST['note_message'] ?? '');
        $preselect   = $screeningId;

        $info = repoScreeningOwner($screeningId);

        if (!$info) {
            $errors[] = 'Please choose a screening record.';
        }
        if ($message === '') {
            $errors[] = 'The note message is required.';
        } elseif (textLength($message) > 1000) {
            $errors[] = 'The note message must not be longer than 1000 characters.';
        }

        if (!$errors) {
            try {
                repoAddNote($adminUsername, $info['CPemail'], $screeningId, $message);
                setFlash('success', 'Recommendation note sent to the parent of ' . $info['Cname'] . '.');
                header('Location: notes.php');
                exit;
            } catch (Throwable $ex) {
                $errors[] = 'The note could not be saved. Please try again.';
            }
        }
    } elseif ($action === 'delete') {
        $id     = (int)($_POST['id'] ?? 0);
        $status = repoNoteStatus($id);
        if ($status === 'Failed') {
            repoDeleteNote($id);
            setFlash('success', 'Note deleted.');
        } else {
            setFlash('danger', 'Only notes with the status Failed can be deleted.');
        }
        header('Location: notes.php');
        exit;
    }
}

$screeningList = repoScreeningOptions(200);
$parents       = repoParentsList();

$fStatus = $_GET['status'] ?? '';
$fParent = $_GET['parent'] ?? '';
if (!in_array($fStatus, ['', 'Sent', 'Read', 'Failed'], true)) {
    $fStatus = '';
}

$notes = repoNotes($fStatus, $fParent);

require 'includes/header.php';
?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card p-4 mb-4" style="max-width:820px">
    <h5>Write a recommendation note</h5>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="send">
        <div class="mb-3">
            <label class="form-label">Screening record</label>
            <select name="screening_id" class="form-select" required>
                <option value="">-- choose a screening record --</option>
                <?php foreach ($screeningList as $s): ?>
                    <option value="<?= (int)$s['ScreeningID'] ?>" <?= $preselect === (int)$s['ScreeningID'] ? 'selected' : '' ?>>
                        #<?= (int)$s['ScreeningID'] ?> | <?= e($s['SscreeningDate']) ?> | <?= e($s['Cname']) ?> (parent: <?= e($s['Pname']) ?>) | <?= e($s['SRriskLevel'] ?? '-') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Note for the parent</label>
            <textarea name="note_message" rows="4" maxlength="1000" class="form-control" required><?= e($message) ?></textarea>
            <div class="form-text">The parent will see this note at the end of the M-CHAT-R result.</div>
        </div>
        <button class="btn btn-danger">Send note</button>
    </form>
</div>

<form method="get" class="row g-2 align-items-end mb-3">
    <div class="col-auto"><label class="form-label mb-0">Parent</label>
        <select name="parent" class="form-select">
            <option value="">All parents</option>
            <?php foreach ($parents as $p): ?>
                <option value="<?= e($p['Pemail']) ?>" <?= $fParent === $p['Pemail'] ? 'selected' : '' ?>><?= e($p['Pname']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-auto"><label class="form-label mb-0">Delivery status</label>
        <select name="status" class="form-select">
            <option value="">All</option>
            <?php foreach (['Sent', 'Read', 'Failed'] as $st): ?>
                <option value="<?= $st ?>" <?= $fStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-auto"><button class="btn btn-outline-danger">Filter</button></div>
    <div class="col-auto"><a href="notes.php" class="btn btn-outline-secondary">Reset</a></div>
</form>

<div class="card p-3">
    <table class="table align-middle mb-0">
        <thead><tr><th>Sent</th><th>Parent</th><th>Child / Screening</th><th>Note</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($notes as $n): ?>
            <tr>
                <td><?= e($n['SentDateTime']) ?></td>
                <td><?= e($n['Pname']) ?><br><small class="text-muted"><?= e($n['NPemail']) ?></small></td>
                <td><?= e($n['Cname']) ?><br><small class="text-muted">#<?= (int)$n['NScreeningID'] ?> | <?= e($n['SscreeningDate']) ?> <?= riskBadge($n['SRriskLevel']) ?></small></td>
                <td style="max-width:320px"><?= nl2br(e($n['NoteMessage'])) ?></td>
                <td><span class="badge text-bg-<?= ['Sent' => 'primary', 'Read' => 'success', 'Failed' => 'danger'][$n['DeliveryStatus']] ?? 'secondary' ?>"><?= e($n['DeliveryStatus']) ?></span></td>
                <td>
                    <?php if ($n['DeliveryStatus'] === 'Failed'): ?>
                        <form method="post" onsubmit="return confirm('Delete this note?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$n['NoteID'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$notes): ?><tr><td colspan="6" class="text-muted">No recommendation notes found.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/footer.php'; ?>