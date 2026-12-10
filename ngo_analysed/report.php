<?php
/*
 * report.php  -  Process 6.5  Generate Report
 */
require_once 'includes/auth.php';
require_once 'includes/repo.php';
require_once 'includes/report_data.php';

$pageTitle  = 'Reports';
$activePage = 'reports';

$errors = [];
$defaultStart = date('Y-m-d', strtotime('-12 months'));
$defaultEnd   = date('Y-m-d');
$form = ['type' => REPORT_TYPES[0], 'format' => 'PDF', 'start' => $defaultStart, 'end' => $defaultEnd];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $action = $_POST['action'] ?? '';

    if ($action === 'generate') {
        $form = [
            'type'   => $_POST['type'] ?? '',
            'format' => $_POST['format'] ?? '',
            'start'  => $_POST['start'] ?? '',
            'end'    => $_POST['end'] ?? '',
        ];
        if (!in_array($form['type'], REPORT_TYPES, true)) {
            $errors[] = 'Please choose a report type.';
        }
        if (!in_array($form['format'], ['PDF', 'Excel'], true)) {
            $errors[] = 'Please choose a report format (PDF or Excel).';
        }
        if (!isValidDate($form['start']) || !isValidDate($form['end'])) {
            $errors[] = 'Please enter a start date and an end date.';
        } elseif ($form['start'] > $form['end']) {
            $errors[] = 'The start date must not be later than the end date.';
        }

        if (!$errors) {
            try {
                $newId = repoAddReport($adminUsername, $form['type'], $form['format'], $form['start'], $form['end']);

                if ($form['format'] === 'Excel') {
                    header('Location: report_export.php?id=' . $newId);
                } else {
                    header('Location: report_view.php?id=' . $newId . '&print=1');
                }
                exit;
            } catch (Throwable $ex) {
                $errors[] = 'Failed to generate report. Please try again.';
            }
        }
    }

    if ($action === 'delete') {
        repoDeleteReport((int)($_POST['id'] ?? 0), $adminUsername);
        setFlash('success', 'Report record deleted.');
        header('Location: report.php');
        exit;
    }
}

$reports = repoReports($adminUsername);

require 'includes/header.php';
?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card p-4 mb-4" style="max-width:820px">
    <h5>Generate a new report</h5>
    <form method="post" class="row g-3">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="generate">
        <div class="col-md-6">
            <label class="form-label">Report type</label>
            <select name="type" class="form-select">
                <?php foreach (REPORT_TYPES as $type): ?>
                    <option <?= $form['type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Format</label>
            <select name="format" class="form-select">
                <option value="PDF"   <?= $form['format'] === 'PDF'   ? 'selected' : '' ?>>PDF</option>
                <option value="Excel" <?= $form['format'] === 'Excel' ? 'selected' : '' ?>>Excel</option>
            </select>
        </div>
        <div class="col-md-6"><label class="form-label">From</label>
            <input type="date" name="start" class="form-control" value="<?= e($form['start']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">To</label>
            <input type="date" name="end" class="form-control" value="<?= e($form['end']) ?>" required></div>
        <div class="col-12"><button class="btn btn-danger">Generate report</button></div>
    </form>
</div>

<div class="card p-3">
    <h5>Reports you generated</h5>
    <table class="table align-middle mb-0">
        <thead><tr><th>ID</th><th>Type</th><th>Format</th><th>Date range</th><th>Generated</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($reports as $r): ?>
            <tr>
                <td>#<?= (int)$r['ReportID'] ?></td>
                <td><?= e($r['ReportType']) ?></td>
                <td><span class="badge text-bg-secondary"><?= e($r['ReportFormat']) ?></span></td>
                <td><?= e($r['StartDate']) ?> to <?= e($r['EndDate']) ?></td>
                <td><?= e($r['GeneratedDateTime']) ?></td>
                <td class="d-flex gap-1">
                    <a class="btn btn-sm btn-outline-primary" href="report_view.php?id=<?= (int)$r['ReportID'] ?>">View / PDF</a>
                    <a class="btn btn-sm btn-outline-success" href="report_export.php?id=<?= (int)$r['ReportID'] ?>">Excel</a>
                    <form method="post" onsubmit="return confirm('Delete this report record?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$r['ReportID'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$reports): ?><tr><td colspan="6" class="text-muted">You have not generated any report yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/footer.php'; ?>