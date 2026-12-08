<?php
/*
 * notes.php  -  Process 6.6  Send Recommendation Note
 *
 * The administrator writes a recommendation note for the parent of a screened child.
 * The note is saved in the table Recommendation_Note and appears at the end of the
 * parent's M-CHAT-R result (see parent_side/show_recommendation_notes.php).
 *
 * Business Rules used here:
 *   Rule 15  a note is written by ONE administrator to ONE registered parent
 *   Rule 17  a note is linked to ONE screening record (a record can have many notes)
 *   Rule 18  the delivery status of each note is recorded (Sent / Read / Failed)
 *   Queries (r) (s) (t): list notes by parent, by screening record, by status
 */
require 'includes/auth.php';
require 'includes/db.php';
require 'includes/functions.php';

$pageTitle  = 'Recommendation Notes';
$activePage = 'notes';

$errors    = [];
$preselect = (int)($_GET['screening_id'] ?? 0);   // opened from "Write note" buttons
$message   = '';

// ---- A. A form was submitted ------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $action = $_POST['action'] ?? '';

    if ($action === 'send') {
        $screeningId = (int)($_POST['screening_id'] ?? 0);
        $message     = trim($_POST['note_message'] ?? '');
        $preselect   = $screeningId;

        // Find the screening, and from it the child and the PARENT who will receive the note
        $info = dbRow($pdo,
            'SELECT s.ScreeningID, c.Cname, c.CPemail
               FROM Screening s JOIN Child c ON c.ChildID = s.SChildID
              WHERE s.ScreeningID = :id', [':id' => $screeningId]);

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
                $stmt = $pdo->prepare(
                    "INSERT INTO Recommendation_Note
                            (NAusername, NPemail, NScreeningID, NoteMessage, SentDateTime, DeliveryStatus)
                     VALUES (:admin, :parent, :screening, :msg, NOW(), 'Sent')");
                $stmt->execute([
                    ':admin'     => $adminUsername,
                    ':parent'    => $info['CPemail'],
                    ':screening' => $screeningId,
                    ':msg'       => $message,
                ]);
                setFlash('success', 'Recommendation note sent to the parent of ' . $info['Cname'] . '.');
                header('Location: notes.php');
                exit;
            } catch (PDOException $ex) {
                $errors[] = 'The note could not be saved. Please try again.';
            }
        }
    } elseif ($action === 'delete') {
        // Only a note that was never delivered (status Failed) may be deleted
        $id     = (int)($_POST['id'] ?? 0);
        $status = dbValue($pdo, 'SELECT DeliveryStatus FROM Recommendation_Note WHERE NoteID = :id', [':id' => $id]);
        if ($status === 'Failed') {
            $stmt = $pdo->prepare('DELETE FROM Recommendation_Note WHERE NoteID = :id');
            $stmt->execute([':id' => $id]);
            setFlash('success', 'Note deleted.');
        } else {
            setFlash('danger', 'Only notes with the status Failed can be deleted.');
        }
        header('Location: notes.php');
        exit;
    }
}

// ---- B. Data for the page ---------------------------------------------------
// screening records for the drop-down list (newest first)
$screeningList = dbRows($pdo,
    'SELECT s.ScreeningID, s.SscreeningDate, c.Cname, p.Pname, r.SRriskLevel
       FROM Screening s
       JOIN Child c  ON c.ChildID = s.SChildID
       JOIN Parent p ON p.Pemail  = c.CPemail
       LEFT JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
      ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC
      LIMIT 200');

$parents = dbRows($pdo, 'SELECT Pemail, Pname FROM Parent ORDER BY Pname');

// filters for the notes list
$fStatus = $_GET['status'] ?? '';
$fParent = $_GET['parent'] ?? '';
if (!in_array($fStatus, ['', 'Sent', 'Read', 'Failed'], true)) {
    $fStatus = '';
}

// (r) notes sent to a given parent, (t) notes with a given status, (s) notes of a screening record
$sql = 'SELECT n.NoteID, n.NoteMessage, n.SentDateTime, n.DeliveryStatus, n.NScreeningID,
               p.Pname, n.NPemail, c.Cname, s.SscreeningDate, r.SRriskLevel
          FROM Recommendation_Note n
          JOIN Parent p    ON p.Pemail = n.NPemail
          JOIN Screening s ON s.ScreeningID = n.NScreeningID
          JOIN Child c     ON c.ChildID = s.SChildID
          LEFT JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID';
$conditions = [];
$params     = [];
if ($fStatus !== '') {
    $conditions[]       = 'n.DeliveryStatus = :status';
    $params[':status']  = $fStatus;
}
if ($fParent !== '') {
    $conditions[]       = 'n.NPemail = :parent';
    $params[':parent']  = $fParent;
}
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql  .= ' ORDER BY n.SentDateTime DESC';
$notes = dbRows($pdo, $sql, $params);

require 'includes/header.php';
?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<!-- Write a new note -->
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

<!-- Notes already sent -->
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
