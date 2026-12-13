//start.php
<?php
include "../routine/includes/functions.php";
require_once "../ngo_analysed/includes/db.php";

$parent = getParent();
$childSession = getChild();

$activeUserId  = $parent["id"] ?? $parent["UserID"] ?? ($_SESSION["user_id"] ?? 1);
$activeChildId = $childSession["id"] ?? $childSession["ChildID"] ?? ($_SESSION["activeChild"] ?? 1);

$stmtChild = $pdo->prepare("SELECT ChildID AS id, Cname AS name FROM Child WHERE ChildID = :id");
$stmtChild->execute([':id' => $activeChildId]);
$child = $stmtChild->fetch(PDO::FETCH_ASSOC);

if (!$child) {
    die("Child record not found in MySQL database.");
}

// Clear previous screening session data
unset($_SESSION["mchatr_answers"], $_SESSION["mchatr_notes"], $_SESSION["mchatr_saved_id"]);

$stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM Notification WHERE NUserID = :uid AND NisRead = 0");
$stmtUnread->execute([':uid' => $activeUserId]);
$unreadCount = (int)$stmtUnread->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-CHAT-R Screening — Start</title>
    <link rel="stylesheet" href="css/screening.css">
</head>

<body>

    <header class="topbar">
        <a href="start.php" class="brand">
            <div class="brand-icon">ES</div>
            <div class="brand-text">
                <strong>Early Support</strong>
                <span>SCREEN • SUPPORT • GROW</span>
            </div>
        </a>
        <nav class="topbar-nav">
            <a href="../routine/parent/home.php">Home</a>
            <a href="start.php" class="active">Screening</a>
            <a href="notification.php" class="notif-bell">
                🔔<?php if ($unreadCount > 0): ?><span class="notif-badge"><?php echo $unreadCount; ?></span><?php endif; ?>
            </a>
        </nav>
    </header>

    <main class="page-container">
        <div class="breadcrumb">Home &gt; Parent Mode &gt; <span>M-CHAT-R</span></div>
        <div class="page-header">
            <div>
                <h1>M-CHAT-R Screening</h1>
                <p>A little understanding today. Better support tomorrow.</p>
            </div>
        </div>

        <div class="card" style="max-width: 620px; margin: 0 auto;">
            <span class="q-badge">Selected Child</span>
            <h2 class="question-title"><?php echo h($child["name"]); ?></h2>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
                This 20-question developmental checklist takes about 5 minutes. Answer based on your child's usual behaviour.
            </p>
            <div class="card-footer">
                <a href="../routine/parent/home.php" class="btn btn-outline">Cancel</a>
                <a href="mchatr.php?step=1" class="btn btn-primary">Start Screening</a>
            </div>
        </div>
    </main>

</body>

</html>