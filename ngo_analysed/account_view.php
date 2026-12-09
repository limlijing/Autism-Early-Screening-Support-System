<?php
/*
 * account_view.php  -  details of ONE parent or ONE child (opened with the "View" button)
 *
 *   account_view.php?type=parent&id=lee@example.com
 *   account_view.php?type=child&id=1
 *
 * View only (Business Rule 9): nothing can be changed here.
 * The MyKid number is hidden except for the last 4 digits.
 */
require 'includes/auth.php';
require 'includes/db.php';
require 'includes/functions.php';

$pageTitle  = 'Report Management';
$activePage = 'accounts';

$type = $_GET['type'] ?? '';
$id   = $_GET['id'] ?? '';

$parent = $child = null;
$children = [];

if ($type === 'parent') {
    $parent = dbRow($pdo, 'SELECT * FROM Parent WHERE Pemail = :id', [':id' => $id]);
    if ($parent) {
        // the children of this parent, with the number of screenings and the latest risk level
        $children = dbRows($pdo,
            'SELECT c.ChildID, c.Cname, c.Cdateofbirth, c.Cgender,
                    (SELECT COUNT(*) FROM Screening s WHERE s.SChildID = c.ChildID) AS screenings,
                    (SELECT r.SRriskLevel
                       FROM Screening s JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
                      WHERE s.SChildID = c.ChildID
                      ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC LIMIT 1) AS latest_risk
               FROM Child c WHERE c.CPemail = :id ORDER BY c.Cname', [':id' => $id]);
    }
} elseif ($type === 'child') {
    $child = dbRow($pdo,
        'SELECT c.*, p.Pname, p.Pemail,
                (SELECT COUNT(*) FROM Screening s WHERE s.SChildID = c.ChildID) AS screenings
           FROM Child c JOIN Parent p ON p.Pemail = c.CPemail
          WHERE c.ChildID = :id', [':id' => (int)$id]);
    if ($child) {
        // the latest screening of the child (used for the risk level and the "Write note" button)
        $latest = dbRow($pdo,
            'SELECT s.ScreeningID, s.SscreeningDate, r.SRscore, r.SRriskLevel
               FROM Screening s JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
              WHERE s.SChildID = :id ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC LIMIT 1',
            [':id' => (int)$id]);
    }
}

if (!$parent && !$child) {
    setFlash('danger', 'Account not found.');
    header('Location: accounts.php');
    exit;
}

require 'includes/header.php';
reportTabs('accounts');
?>

<a href="accounts.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to accounts</a>

<?php if ($parent): ?>
    <div class="card p-4 mb-4" style="max-width:820px">
        <h5>Parent account <span class="badge text-bg-danger">Parent</span></h5>
        <table class="table table-sm mb-0">
            <tr><th style="width:200px">Name</th><td><?= e($parent['Pname']) ?></td></tr>
            <tr><th>Email</th><td><?= e($parent['Pemail']) ?></td></tr>
            <tr><th>Email verified</th><td><?= $parent['Pemailverified'] ? 'Yes' : 'No' ?></td></tr>
            <tr><th>Number of children</th><td><?= count($children) ?></td></tr>
        </table>
    </div>

    <div class="card p-3">
        <h6>Children of this parent</h6>
        <table class="table align-middle mb-0">
            <thead><tr><th>Child ID</th><th>Name</th><th>Age</th><th>Gender</th><th>Screenings</th><th>Latest risk</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($children as $c): ?>
                <tr>
                    <td><?= (int)$c['ChildID'] ?></td>
                    <td><?= e($c['Cname']) ?></td>
                    <td><?= e(ageText($c['Cdateofbirth'])) ?></td>
                    <td><?= e($c['Cgender']) ?></td>
                    <td><?= (int)$c['screenings'] ?></td>
                    <td><?= $c['latest_risk'] ? riskBadge($c['latest_risk']) : '<span class="text-muted">-</span>' ?></td>
                    <td><a class="btn btn-sm btn-outline-dark rounded-pill" href="account_view.php?type=child&id=<?= (int)$c['ChildID'] ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$children): ?><tr><td colspan="7" class="text-muted">No child registered.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

<?php else: ?>
    <div class="card p-4 mb-4" style="max-width:820px">
        <h5>Child profile <span class="badge text-bg-primary">Child</span></h5>
        <table class="table table-sm mb-3">
            <tr><th style="width:200px">Child ID</th><td><?= (int)$child['ChildID'] ?></td></tr>
            <tr><th>Name</th><td><?= e($child['Cname']) ?></td></tr>
            <tr><th>Date of birth</th><td><?= e($child['Cdateofbirth'] ?: '-') ?> (<?= e(ageText($child['Cdateofbirth'])) ?>)</td></tr>
            <tr><th>Gender</th><td><?= e($child['Cgender'] ?: '-') ?></td></tr>
            <tr><th>MyKid</th><td><?= e(maskMykad($child['CMykad'])) ?></td></tr>
            <tr><th>Parent</th>
                <td><a href="account_view.php?type=parent&id=<?= urlencode($child['Pemail']) ?>"><?= e($child['Pname']) ?></a>
                    <small class="text-muted">(<?= e($child['Pemail']) ?>)</small></td></tr>
            <tr><th>Screenings completed</th><td><?= (int)$child['screenings'] ?></td></tr>
            <tr><th>Latest result</th>
                <td><?php if (!empty($latest)): ?>
                        <?= riskBadge($latest['SRriskLevel']) ?> score <?= (int)$latest['SRscore'] ?> / 20 on <?= e($latest['SscreeningDate']) ?>
                    <?php else: ?><span class="text-muted">No screening yet</span><?php endif; ?></td></tr>
        </table>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="history.php?child_id=<?= (int)$child['ChildID'] ?>">Screening history</a>
            <?php if (!empty($latest)): ?>
                <a class="btn btn-danger" href="notes.php?screening_id=<?= (int)$latest['ScreeningID'] ?>">Write recommendation note</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
