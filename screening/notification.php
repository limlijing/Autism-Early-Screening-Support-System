//notification.php
<?php
include "../routine/includes/functions.php";
require_once "../ngo_analysed/includes/db.php";

$activeUserId = $_SESSION["user_id"] ?? 1;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["mark_read_id"])) {
    $notifId = (int)$_POST["mark_read_id"];
    $stmtMark = $pdo->prepare("UPDATE Notification SET NisRead = 1 WHERE NotificationID = :id AND NUserID = :userId");
    $stmtMark->execute([':id' => $notifId, ':userId' => $activeUserId]);
    header("Location: notification.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["mark_all_read"])) {
    $stmtMarkAll = $pdo->prepare("UPDATE Notification SET NisRead = 1 WHERE NUserID = :userId AND NisRead = 0");
    $stmtMarkAll->execute([':userId' => $activeUserId]);
    header("Location: notification.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $deleteId = (int)$_POST["delete_id"];
    $stmtDelete = $pdo->prepare("DELETE FROM Notification WHERE NotificationID = :id AND NUserID = :userId");
    $stmtDelete->execute([':id' => $deleteId, ':userId' => $activeUserId]);
    header("Location: notification.php");
    exit;
}

$stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM Notification WHERE NUserID = :userId AND NisRead = 0");
$stmtUnread->execute([':userId' => $activeUserId]);
$unreadCount = (int)$stmtUnread->fetchColumn();

$stmtList = $pdo->prepare("
    SELECT NotificationID, NotificationMessage, NotificationDate, NisRead
    FROM Notification
    WHERE NUserID = :userId
    ORDER BY NotificationDate DESC
");
$stmtList->execute([':userId' => $activeUserId]);
$notifications = $stmtList->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications</title>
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
        <a href="../routine/parent_home.php">Home</a>
        <a href="start.php">Screening</a>
        <a href="notification.php" class="notif-bell active">
            🔔<?php if ($unreadCount > 0): ?><span class="notif-badge"><?php echo $unreadCount; ?></span><?php endif; ?>
        </a>
    </nav>
</header>

<main class="page-container">
    <div class="breadcrumb">Parent Mode &gt; <span>Notifications</span></div>
    <div class="page-header">
        <div>
            <h1>Notifications (<?php echo $unreadCount; ?> Unread)</h1>
            <p>Stay updated with your child's screening results and alerts.</p>
        </div>
        <?php if ($unreadCount > 0): ?>
            <form method="post" action="">
                <button type="submit" name="mark_all_read" class="btn btn-outline">Mark All as Read</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="card">
            <p style="color: var(--text-muted);">No notifications available.</p>
        </div>
    <?php else: ?>
        <?php foreach ($notifications as $notif): ?>
            <div class="notif-card <?php echo $notif['NisRead'] ? '' : 'unread'; ?>">
                <div>
                    <p style="font-weight: 600; margin-bottom: 4px;">
                        <?php if (!$notif["NisRead"]): ?>
                            <span class="risk-pill risk-high" style="margin-right: 6px; margin-bottom: 0;">NEW</span>
                        <?php endif; ?>
                        <?php echo h($notif["NotificationMessage"]); ?>
                    </p>
                    <small style="color: var(--text-muted);">
                        <?php echo date("d M Y, h:i A", strtotime($notif["NotificationDate"])); ?>
                    </small>
                </div>

                <div class="notif-actions">
                    <?php if (!$notif["NisRead"]): ?>
                        <form method="post" action="">
                            <input type="hidden" name="mark_read_id" value="<?php echo (int)$notif["NotificationID"]; ?>">
                            <button type="submit" class="btn btn-primary">Mark as Read</button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="" onsubmit="return confirm('Delete this notification?');">
                        <input type="hidden" name="delete_id" value="<?php echo (int)$notif["NotificationID"]; ?>">
                        <button type="submit" class="btn btn-danger-outline">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div style="margin-top: 20px;">
        <a href="start.php" class="btn btn-outline">Back to Screening</a>
    </div>
</main>

</body>
</html>