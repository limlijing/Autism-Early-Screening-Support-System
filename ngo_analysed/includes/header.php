<?php
/*
 * header.php  -  the top of every page (menu + page title).
 * The page that includes it must set two variables first:
 *      $pageTitle  = 'Dashboard';     (text shown in the browser tab and heading)
 *      $activePage = 'dashboard';     (which menu item is highlighted)
 */
$menu = [
    'accounts'  => ['accounts.php',  'Account Management'],
    'dashboard' => ['dashboard.php', 'Statistics'],
    'records'   => ['records.php',   'Screening Records'],
    'history'   => ['history.php',   'Screening History'],
    'reports'   => ['report.php',    'Reports'],
    'notes'     => ['notes.php',     'Recommendation Notes'],
    'questions' => ['questions.php', 'Screening Questions']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | AESS NGO Mode</title>
    <!-- Bootstrap gives us the ready-made layout, buttons and tables -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/ngo.css" rel="stylesheet">
</head>
<body>
<nav class="navbar top-bar px-3">
    <span class="navbar-brand mb-0 fw-bold">Early Support <small class="text-muted fw-normal">| NGO Mode</small></span>
    <span class="text-muted small">Logged in as <strong><?= e($adminUsername) ?></strong></span>
</nav>

<div class="container-fluid">
    <div class="row">
        <!-- Left menu -->
        <aside class="col-md-3 col-lg-2 side-menu py-3 no-print">
            <?php foreach ($menu as $key => [$link, $label]): ?>
                <a href="<?= $link ?>" class="menu-link <?= $activePage === $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <hr>
            <a href="logout.php" class="menu-link">Logout</a>
        </aside>

        <!-- Page content starts here -->
        <main class="col-md-9 col-lg-10 py-4 px-4">
            <h2 class="page-title mb-3"><?= e($pageTitle) ?></h2>
            <?php showFlash(); ?>
