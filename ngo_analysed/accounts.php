<?php
/*
 * accounts.php  -  "Account Management" tab of Report Management
 */
require_once 'includes/auth.php';
require_once 'includes/repo.php';

$pageTitle  = 'Report Management';
$activePage = 'accounts';

$q    = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
if (!in_array($role, ['', 'Parent', 'Child'], true)) {
    $role = '';
}

$accounts      = repoAccounts($role, $q);
$totalParents  = repoCountParents();
$totalChildren = repoCountChildren();

require 'includes/header.php';
reportTabs('accounts');
?>

<form method="get" class="row g-2 align-items-center mb-3">
    <div class="col-md-5">
        <input type="text" name="q" class="form-control rounded-pill" placeholder="Name or Child ID" value="<?= e($q) ?>">
    </div>
    <div class="col-auto">
        <select name="role" class="form-select rounded-pill">
            <option value="">All roles</option>
            <option value="Parent" <?= $role === 'Parent' ? 'selected' : '' ?>>Parent</option>
            <option value="Child"  <?= $role === 'Child'  ? 'selected' : '' ?>>Child</option>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-danger rounded-pill px-4">Search</button></div>
    <div class="col-auto"><a href="accounts.php" class="btn btn-outline-secondary rounded-pill">Reset</a></div>
</form>

<div class="card p-3">
    <p class="text-muted mb-2">
        Registered: <strong><?= (int)$totalParents ?></strong> parent(s) and <strong><?= (int)$totalChildren ?></strong> child(ren).
        Showing <?= count($accounts) ?> result(s).
    </p>
    <table class="table align-middle mb-0">
        <thead><tr><th style="width:60px">#</th><th>Name</th><th>Role</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($accounts as $i => $a): ?>
            <?php
                $isParent = ($a['acc_role'] === 'Parent');
                $link = 'account_view.php?type=' . ($isParent ? 'parent' : 'child') . '&id=' . urlencode($a['acc_ref']);
            ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td>
                    <span style="display:inline-flex;width:34px;height:34px;border-radius:50%;align-items:center;justify-content:center;
                                 background:<?= $isParent ? '#f8c9d4' : '#cfe2ff' ?>;font-weight:600;margin-right:8px;">
                        <?= e(mb_substr_safe($a['acc_name'])) ?>
                    </span>
                    <?= e($a['acc_name']) ?>
                    <?php if (!$isParent): ?><small class="text-muted">(ID <?= (int)$a['acc_child_id'] ?>)</small><?php endif; ?>
                </td>
                <td><span class="badge text-bg-<?= $isParent ? 'danger' : 'primary' ?>"><?= e($a['acc_role']) ?></span></td>
                <td><a class="btn btn-sm btn-outline-dark rounded-pill px-3" href="<?= e($link) ?>">View</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$accounts): ?>
            <tr><td colspan="4" class="text-muted">No account found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/footer.php'; ?>