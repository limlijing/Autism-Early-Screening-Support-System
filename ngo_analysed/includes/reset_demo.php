<?php
/*
 * reset_demo.php  -  demo mode only: throw away all changes and go back to the sample data.
 */
require 'includes/auth.php';
require 'includes/repo.php';

if (DATA_MODE !== 'demo') {
    header('Location: dashboard.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    storeReset();
    setFlash('success', 'Demo data was reset to the original sample data.');
    header('Location: dashboard.php');
    exit;
}

$pageTitle  = 'Reset demo data';
$activePage = 'accounts';
require 'includes/header.php';
?>
<div class="card p-4" style="max-width:620px">
    <p>This removes every note and report you created and puts back the original sample data.</p>
    <form method="post" class="d-flex gap-2">
        <?= csrfField() ?>
        <button class="btn btn-danger">Reset demo data</button>
        <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
</div>
<?php require 'includes/footer.php'; ?>
