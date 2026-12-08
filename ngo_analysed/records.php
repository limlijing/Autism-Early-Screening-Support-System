<?php
/*
 * records.php  -  Process 6.2  Filter Screening Records
 *
 * The administrator chooses a start date, an end date and (optionally) a risk level.
 * The page lists every screening record that matches.      (Queries c)
 * Administrators can only VIEW these records (Business Rule 8).
 */
require 'includes/auth.php';
require 'includes/db.php';
require 'includes/functions.php';

$pageTitle  = 'Screening Records';
$activePage = 'records';

// ---- Read the filter --------------------------------------------------------
$defaultStart = date('Y-m-d', strtotime('-12 months'));
$defaultEnd   = date('Y-m-d');
$start = $_GET['start'] ?? $defaultStart;
$end   = $_GET['end']   ?? $defaultEnd;
$risk  = $_GET['risk']  ?? '';                       // '' means "all risk levels"

if (!isValidDate($start) || !isValidDate($end) || $start > $end) {       // Rule 11
    setFlash('warning', 'Invalid date range: the start date must not be later than the end date. Showing the last 12 months.');
    $start = $defaultStart;
    $end   = $defaultEnd;
}
if (!in_array($risk, ['', 'Low', 'Moderate', 'High'], true)) {
    $risk = '';
}

// ---- Build the SQL ----------------------------------------------------------
$sql = 'SELECT s.ScreeningID, s.SscreeningDate, c.ChildID, c.Cname, p.Pname, p.Pemail,
               r.SRscore, r.SRriskLevel
          FROM Screening s
          JOIN Child c            ON c.ChildID = s.SChildID
          JOIN Parent p           ON p.Pemail  = c.CPemail
          JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
         WHERE s.SscreeningDate BETWEEN :start AND :end';
$params = [':start' => $start, ':end' => $end];

if ($risk !== '') {                                  // add the risk condition only when chosen
    $sql .= ' AND r.SRriskLevel = :risk';
    $params[':risk'] = $risk;
}
$sql .= ' ORDER BY s.SscreeningDate DESC, s.ScreeningID DESC';

$records = dbRows($pdo, $sql, $params);

require 'includes/header.php';
?>

<form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-auto"><label class="form-label mb-0">From</label>
        <input type="date" name="start" class="form-control" value="<?= e($start) ?>"></div>
    <div class="col-auto"><label class="form-label mb-0">To</label>
        <input type="date" name="end" class="form-control" value="<?= e($end) ?>"></div>
    <div class="col-auto"><label class="form-label mb-0">Risk level</label>
        <select name="risk" class="form-select">
            <option value="">All</option>
            <?php foreach (['Low', 'Moderate', 'High'] as $level): ?>
                <option value="<?= $level ?>" <?= $risk === $level ? 'selected' : '' ?>><?= $level ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-auto"><button class="btn btn-danger">Filter</button></div>
    <div class="col-auto"><a href="records.php" class="btn btn-outline-secondary">Reset</a></div>
</form>

<div class="card p-3">
    <p class="text-muted"><?= count($records) ?> record(s) found.</p>
    <table class="table align-middle mb-0">
        <thead><tr><th>Screening ID</th><th>Date</th><th>Child</th><th>Parent</th><th>Score</th><th>Risk level</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($records as $r): ?>
            <tr>
                <td>#<?= (int)$r['ScreeningID'] ?></td>
                <td><?= e($r['SscreeningDate']) ?></td>
                <td><?= e($r['Cname']) ?></td>
                <td><?= e($r['Pname']) ?></td>
                <td><?= (int)$r['SRscore'] ?> / 20</td>
                <td><?= riskBadge($r['SRriskLevel']) ?></td>
                <td class="d-flex gap-1">
                    <a class="btn btn-sm btn-outline-primary" href="history.php?child_id=<?= (int)$r['ChildID'] ?>&screening_id=<?= (int)$r['ScreeningID'] ?>">View history</a>
                    <a class="btn btn-sm btn-outline-danger" href="notes.php?screening_id=<?= (int)$r['ScreeningID'] ?>">Write note</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$records): ?><tr><td colspan="7" class="text-muted">No screening data available for the selected criteria.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/footer.php'; ?>
