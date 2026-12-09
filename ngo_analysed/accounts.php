<?php
/*
 * accounts.php  -  "Account Management" tab of Report Management
 *
 * Shows every registered PARENT and CHILD with its role, so the NGO administrator can monitor
 * who is registered. The administrator can only VIEW (Business Rule 9): there is no edit
 * or delete button on this page.
 *
 *   Search box  : type a name (parent or child) OR a Child ID
 *   Role filter : All / Parent / Child
 *   Action      : View -> account_view.php
 */
require 'includes/auth.php';
require 'includes/db.php';
require 'includes/functions.php';

$pageTitle  = 'Report Management';
$activePage = 'accounts';

$q    = trim($_GET['q'] ?? '');          // what the administrator typed in the search box
$role = $_GET['role'] ?? '';             // '' (all), 'Parent' or 'Child'
if (!in_array($role, ['', 'Parent', 'Child'], true)) {
    $role = '';
}

// ---- Build the SQL ----------------------------------------------------------
// A parent and a child are in different tables, so UNION ALL puts them in ONE list:
// every row has a role, a reference (email or child ID), a name and the parent's email.
// IMPORTANT: the Parent table and the Child table may store text with different
// "collations" (the rules MySQL uses to compare letters). MySQL refuses to UNION two columns
// with different collations (error 1271). So every text column is first converted to the same
// character set and collation:   CONVERT(column USING utf8mb4) COLLATE utf8mb4_general_ci
$sql = "SELECT * FROM (
            SELECT 'Parent' AS acc_role,
                   CONVERT(p.Pemail USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_ref,
                   CONVERT(p.Pname  USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_name,
                   NULL AS acc_child_id,
                   CONVERT(p.Pemail USING utf8mb4) COLLATE utf8mb4_general_ci AS acc_parent_email
              FROM Parent p
            UNION ALL
            SELECT 'Child',
                   CONVERT(CAST(c.ChildID AS CHAR) USING utf8mb4) COLLATE utf8mb4_general_ci,
                   CONVERT(c.Cname   USING utf8mb4) COLLATE utf8mb4_general_ci,
                   c.ChildID,
                   CONVERT(c.CPemail USING utf8mb4) COLLATE utf8mb4_general_ci
              FROM Child c
        ) AS accounts";

$conditions = [];
$params     = [];

if ($role !== '') {
    $conditions[]    = 'acc_role = :role';
    $params[':role'] = $role;
}
if ($q !== '') {
    // match part of a name ...
    $text = 'acc_name LIKE :like';
    $params[':like'] = '%' . $q . '%';
    // ... or an exact Child ID (then the child AND its parent are listed)
    if (ctype_digit($q)) {
        $text .= " OR acc_child_id = :cid1
                   OR (acc_role = 'Parent' AND acc_parent_email IN (SELECT CPemail FROM Child WHERE ChildID = :cid2))";
        $params[':cid1'] = (int)$q;
        $params[':cid2'] = (int)$q;
    }
    $conditions[] = '(' . $text . ')';
}
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY acc_name LIMIT 300';

$accounts = dbRows($pdo, $sql, $params);

$totalParents  = dbValue($pdo, 'SELECT COUNT(*) FROM Parent');
$totalChildren = dbValue($pdo, 'SELECT COUNT(*) FROM Child');

require 'includes/header.php';
reportTabs('accounts');                   // tabs: Account Management | Statistics
?>

<!-- Search box (same as the Figma: "Name or Child ID") -->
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
                // link to the details page: a parent is found by email, a child by Child ID
                $link = 'account_view.php?type=' . ($isParent ? 'parent' : 'child') . '&id=' . urlencode($a['acc_ref']);
            ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td>
                    <!-- round circle with the first letter of the name -->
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
