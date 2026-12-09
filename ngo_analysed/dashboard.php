<?php
/*
 * dashboard.php  -  Process 6.4  Monitor and Analyse Screening Data
 *
 * What this page does (read it from top to bottom):
 *   1. Checks the administrator is logged in.
 *   2. Reads the date filter (default = last 12 months).
 *   3. Runs SQL queries to get the numbers.   (Queries f, g, h, i, j, k, l, m, o)
 *   4. Shows the numbers as cards, charts and tables.
 */
require 'includes/auth.php';       // 1. must be logged in
require 'includes/db.php';         //    database connection ($pdo)
require 'includes/functions.php';  //    helper functions

$pageTitle  = 'Report Management';
$activePage = 'dashboard';

// ---- 2. Date filter ---------------------------------------------------------
$defaultStart = date('Y-m-d', strtotime('-12 months'));
$defaultEnd   = date('Y-m-d');
$start = $_GET['start'] ?? $defaultStart;
$end   = $_GET['end']   ?? $defaultEnd;

// Business Rule 11: both must be real dates and the start must not be after the end
if (!isValidDate($start) || !isValidDate($end) || $start > $end) {
    setFlash('warning', 'Invalid date range: the start date must not be later than the end date. Showing the last 12 months.');
    $start = $defaultStart;
    $end   = $defaultEnd;
}
$range = [':start' => $start, ':end' => $end];   // values given to the SQL queries

// ---- 3. Queries -------------------------------------------------------------
// (m) total registered parents and children
$totalParents  = dbValue($pdo, 'SELECT COUNT(*) FROM Parent');
$totalChildren = dbValue($pdo, 'SELECT COUNT(*) FROM Child');

// (f) total screenings completed in the date range
$totalScreenings = dbValue($pdo,
    'SELECT COUNT(*) FROM Screening WHERE SscreeningDate BETWEEN :start AND :end', $range);

// (g) number of screenings for each risk level in the date range
$riskRows = dbRows($pdo,
    'SELECT r.SRriskLevel AS risk, COUNT(*) AS total
       FROM Screening s
       JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
      WHERE s.SscreeningDate BETWEEN :start AND :end
      GROUP BY r.SRriskLevel', $range);

$risk = ['Low' => 0, 'Moderate' => 0, 'High' => 0];      // start every level at 0
foreach ($riskRows as $row) {
    $risk[$row['risk']] = (int)$row['total'];
}
// (h) percentage of each risk level
$riskPercent = [];
foreach ($risk as $level => $count) {
    $riskPercent[$level] = $totalScreenings > 0 ? round($count / $totalScreenings * 100, 1) : 0;
}

// (j) number of screenings and average total score for each month
$monthRows = dbRows($pdo,
    "SELECT DATE_FORMAT(s.SscreeningDate, '%Y-%m') AS ym,
            COUNT(*)                 AS total,
            ROUND(AVG(r.SRscore), 1) AS avg_score
       FROM Screening s
       JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
      WHERE s.SscreeningDate BETWEEN :start AND :end
      GROUP BY ym
      ORDER BY ym", $range);

// (i) children whose LATEST screening is High risk
$highRiskChildren = dbRows($pdo,
    "SELECT c.ChildID, c.Cname, p.Pname, s.SscreeningDate, r.SRscore, s.ScreeningID
       FROM Child c
       JOIN Parent p           ON p.Pemail = c.CPemail
       JOIN Screening s        ON s.SChildID = c.ChildID
       JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
      WHERE s.SscreeningDate = (SELECT MAX(s2.SscreeningDate) FROM Screening s2 WHERE s2.SChildID = c.ChildID)
        AND r.SRriskLevel = 'High'
      ORDER BY s.SscreeningDate DESC");

// (l) children with NO screening in the date range
$notScreened = dbRows($pdo,
    'SELECT c.ChildID, c.Cname, p.Pname
       FROM Child c
       JOIN Parent p ON p.Pemail = c.CPemail
      WHERE c.ChildID NOT IN (SELECT SChildID FROM Screening WHERE SscreeningDate BETWEEN :start AND :end)
      ORDER BY c.Cname', $range);

// (k) number of Yes and No answers for each question (inside the date range)
$questionStats = dbRows($pdo,
    "SELECT q.SQquestionNumber AS num, q.SQquestionText AS text,
            SUM(CASE WHEN a.SAanswerValue = 'Yes' THEN 1 ELSE 0 END) AS yes_count,
            SUM(CASE WHEN a.SAanswerValue = 'No'  THEN 1 ELSE 0 END) AS no_count
       FROM Screening_Question q
       LEFT JOIN (SELECT a2.*
                    FROM Screening_Answer a2
                    JOIN Screening s ON s.ScreeningID = a2.SAScreeningID
                   WHERE s.SscreeningDate BETWEEN :start AND :end) a
              ON a.SAQuestionID = q.QuestionID
      GROUP BY q.QuestionID, q.SQquestionNumber, q.SQquestionText
      ORDER BY q.SQquestionNumber", $range);

// (o) daily routine activities: completed / in progress / skipped (from the Daily Routine module)
$activityRows = dbRows($pdo,
    'SELECT ActivityStatus AS status, COUNT(*) AS total FROM Activity_Progress GROUP BY ActivityStatus');

// ---- 4. Show the page -------------------------------------------------------
require 'includes/header.php';
reportTabs('statistics');           // tabs: Account Management | Statistics
?>

<!-- Date filter form (Process 6.2 style filter, applied to the whole dashboard) -->
<form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-auto">
        <label class="form-label mb-0">From</label>
        <input type="date" name="start" class="form-control" value="<?= e($start) ?>">
    </div>
    <div class="col-auto">
        <label class="form-label mb-0">To</label>
        <input type="date" name="end" class="form-control" value="<?= e($end) ?>">
    </div>
    <div class="col-auto"><button class="btn btn-danger">Apply</button></div>
    <div class="col-auto"><a href="dashboard.php" class="btn btn-outline-secondary">Reset</a></div>
</form>

<!-- Number cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card stat-card p-3">
        <div class="text-muted">Registered parents</div><div class="stat-number"><?= (int)$totalParents ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card p-3">
        <div class="text-muted">Registered children</div><div class="stat-number"><?= (int)$totalChildren ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card p-3">
        <div class="text-muted">Screenings (selected dates)</div><div class="stat-number"><?= (int)$totalScreenings ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card p-3">
        <div class="text-muted">High risk screenings</div><div class="stat-number"><?= $risk['High'] ?></div></div></div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-lg-4"><div class="card p-3">
        <h6>Risk level distribution</h6>
        <?php if ($totalScreenings > 0): ?>
            <canvas id="riskChart"></canvas>
            <ul class="list-unstyled small mt-3 mb-0">
                <?php foreach ($riskPercent as $level => $percent): ?>
                    <li><?= riskBadge($level) ?> <?= $risk[$level] ?> screenings (<?= $percent ?>%)</li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?><p class="text-muted mb-0">No screening data for the selected dates.</p><?php endif; ?>
    </div></div>

    <div class="col-lg-4"><div class="card p-3">
        <h6>Screenings per month</h6>
        <?php if ($monthRows): ?><canvas id="monthChart"></canvas>
        <?php else: ?><p class="text-muted mb-0">No data.</p><?php endif; ?>
    </div></div>

    <div class="col-lg-4"><div class="card p-3">
        <h6>Average total score per month</h6>
        <?php if ($monthRows): ?><canvas id="scoreChart"></canvas>
        <?php else: ?><p class="text-muted mb-0">No data.</p><?php endif; ?>
    </div></div>
</div>

<div class="row g-3 mb-4">
    <!-- High risk children -->
    <div class="col-lg-6"><div class="card p-3">
        <h6>Children with High risk in their latest screening</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th>Child</th><th>Parent</th><th>Date</th><th>Score</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($highRiskChildren as $row): ?>
                <tr>
                    <td><?= e($row['Cname']) ?></td><td><?= e($row['Pname']) ?></td>
                    <td><?= e($row['SscreeningDate']) ?></td><td><?= (int)$row['SRscore'] ?></td>
                    <td><a class="btn btn-sm btn-outline-danger" href="notes.php?screening_id=<?= (int)$row['ScreeningID'] ?>">Write note</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$highRiskChildren): ?><tr><td colspan="5" class="text-muted">None.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div>

    <!-- Children not screened -->
    <div class="col-lg-6"><div class="card p-3">
        <h6>Children with no screening in the selected dates</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th>Child</th><th>Parent</th></tr></thead>
            <tbody>
            <?php foreach ($notScreened as $row): ?>
                <tr><td><?= e($row['Cname']) ?></td><td><?= e($row['Pname']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$notScreened): ?><tr><td colspan="2" class="text-muted">Every child has been screened.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div>
</div>

<div class="row g-3 mb-4">
    <!-- Activity statistics -->
    <div class="col-lg-4"><div class="card p-3">
        <h6>Daily routine activities (all children)</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th>Status</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($activityRows as $row): ?>
                <tr><td><?= e($row['status']) ?></td><td><?= (int)$row['total'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$activityRows): ?><tr><td colspan="2" class="text-muted">No activity data.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div>

    <!-- Yes / No answers per question -->
    <div class="col-lg-8"><div class="card p-3">
        <h6>Yes / No answers for each question</h6>
        <div class="table-responsive" style="max-height:320px; overflow:auto;">
        <table class="table table-sm mb-0">
            <thead><tr><th>No.</th><th>Question</th><th>Yes</th><th>No</th></tr></thead>
            <tbody>
            <?php foreach ($questionStats as $row): ?>
                <tr><td><?= (int)$row['num'] ?></td><td><?= e($row['text']) ?></td>
                    <td><?= (int)$row['yes_count'] ?></td><td><?= (int)$row['no_count'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
</div>

<!-- Chart.js draws the charts in the browser. PHP gives it the numbers with json_encode(). -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const riskData  = <?= json_encode(array_values($risk)) ?>;                        // [Low, Moderate, High]
const months    = <?= json_encode(array_column($monthRows, 'ym')) ?>;
const monthly   = <?= json_encode(array_map('intval', array_column($monthRows, 'total'))) ?>;
const avgScores = <?= json_encode(array_map('floatval', array_column($monthRows, 'avg_score'))) ?>;

if (document.getElementById('riskChart')) {
    new Chart(document.getElementById('riskChart'), {
        type: 'doughnut',
        data: { labels: ['Low', 'Moderate', 'High'],
                datasets: [{ data: riskData, backgroundColor: ['#198754', '#ffc107', '#dc3545'] }] }
    });
}
if (document.getElementById('monthChart')) {
    new Chart(document.getElementById('monthChart'), {
        type: 'bar',
        data: { labels: months, datasets: [{ label: 'Screenings', data: monthly, backgroundColor: '#f06f8f' }] },
        options: { scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });
}
if (document.getElementById('scoreChart')) {
    new Chart(document.getElementById('scoreChart'), {
        type: 'line',
        data: { labels: months, datasets: [{ label: 'Average score', data: avgScores, borderColor: '#b83a5c', tension: 0.3 }] },
        options: { scales: { y: { beginAtZero: true, max: 20 } } }
    });
}
</script>

<?php require 'includes/footer.php'; ?>
