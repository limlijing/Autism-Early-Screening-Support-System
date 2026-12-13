//admin_notification.php
<?php
include "../routine/includes/functions.php";
require_once "../ngo_analysed/includes/db.php";

// Resolve logged-in Admin User ID (checks session first, then falls back to DB admin record)
$adminUserId = $_SESSION["admin_id"] ?? $_SESSION["user_id"] ?? null;

if (!$adminUserId) {
    try {
        $adminUserId = $pdo->query("SELECT user_id FROM administrators LIMIT 1")->fetchColumn();
    } catch (PDOException $e) {
        try {
            $adminUserId = $pdo->query("SELECT NUserID FROM ngo_administrator LIMIT 1")->fetchColumn();
        } catch (PDOException $e2) {
            $adminUserId = 1;
        }
    }
    if (!$adminUserId) {
        $adminUserId = 1;
    }
}

// Handle Mark Single as Read / Mark All as Read
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["mark_read_id"])) {
        $notifId = (int)$_POST["mark_read_id"];
        $stmt = $pdo->prepare("UPDATE Notification SET NisRead = 1 WHERE NotificationID = :nid AND NUserID = :uid");
        $stmt->execute([':nid' => $notifId, ':uid' => $adminUserId]);
    } elseif (isset($_POST["mark_all_read"])) {
        $stmt = $pdo->prepare("UPDATE Notification SET NisRead = 1 WHERE NUserID = :uid AND NisRead = 0");
        $stmt->execute([':uid' => $adminUserId]);
    }
    $redirectFilter = isset($_GET["filter"]) && $_GET["filter"] === "unread" ? "?filter=unread" : "";
    header("Location: admin_notification.php" . $redirectFilter);
    exit;
}

$filter = (isset($_GET["filter"]) && $_GET["filter"] === "unread") ? "unread" : "all";

$stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM Notification WHERE NUserID = :uid AND NisRead = 0");
$stmtUnread->execute([':uid' => $adminUserId]);
$unreadCount = (int)$stmtUnread->fetchColumn();

if ($filter === "unread") {
    $stmtList = $pdo->prepare("
        SELECT NotificationID, NotificationMessage, NotificationDate, NisRead
        FROM Notification
        WHERE NUserID = :uid AND NisRead = 0
        ORDER BY NotificationDate DESC, NotificationID DESC
    ");
} else {
    $stmtList = $pdo->prepare("
        SELECT NotificationID, NotificationMessage, NotificationDate, NisRead
        FROM Notification
        WHERE NUserID = :uid
        ORDER BY NotificationDate DESC, NotificationID DESC
    ");
}
$stmtList->execute([':uid' => $adminUserId]);
$notifications = $stmtList->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Screening Notifications</title>
    <link rel="stylesheet" href="css/screening.css">
</head>

<body>

    <header class="topbar">
        <a href="admin_notification.php" class="brand">
            <div class="brand-icon">ES</div>
            <div class="brand-text">
                <strong>Early Support</strong>
                <span>ADMIN MODE • SCREENING ALERTS</span>
            </div>
        </a>
        <nav class="topbar-nav">
            <a href="../ngo_analysed/index.php">Dashboard</a>
            <a href="admin_notification.php" class="active notif-bell">
                🔔<?php if ($unreadCount > 0): ?><span class="notif-badge"><?php echo $unreadCount; ?></span><?php endif; ?>
            </a>
        </nav>
    </header>

    <main class="page-container">
        <div class="breadcrumb">Admin Mode &gt; <span>Notifications</span></div>

        <div class="page-header">
            <div>
                <h1>Screening Notifications</h1>
                <p>Monitor parent M-CHAT-R screening submissions and high-risk alerts.</p>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="admin_notification.php" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-outline'; ?>">All</a>
                <a href="admin_notification.php?filter=unread" class="btn <?php echo $filter === 'unread' ? 'btn-primary' : 'btn-outline'; ?>">
                    Unread (<?php echo $unreadCount; ?>)
                </a>
                <?php if ($unreadCount > 0): ?>
                    <form method="POST" style="margin:0;">
                        <button type="submit" name="mark_all_read" value="1" class="btn btn-outline">Mark All Read</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="card" style="text-align:center; padding: 36px 20px;">
                <h3 style="margin-bottom:6px;">No notifications yet</h3>
                <p style="color: var(--text-muted); font-size: 14px;">
                    <?php echo $filter === "unread" ? "You have read all incoming screening alerts." : "Alerts will appear here when parents complete an M-CHAT-R screening."; ?>
                </p>
            </div>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <?php foreach ($notifications as $item): ?>
                    <?php
                    $isUnread = ((int)$item["NisRead"] === 0);
                    $isHighRisk = (stripos($item["NotificationMessage"], "High Risk") !== false);
                    ?>
                    <div class="card" style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; border-left: 4px solid <?php echo $isHighRisk ? '#ef4444' : ($isUnread ? 'var(--primary)' : '#e5e7eb'); ?>; opacity: <?php echo $isUnread ? '1' : '0.78'; ?>;">
                        <div>
                            <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                                <?php if ($isHighRisk): ?>
                                    <span class="risk-pill risk-high">High Risk Alert</span>
                                <?php else: ?>
                                    <span class="risk-pill risk-moderate">Screening Update</span>
                                <?php endif; ?>

                                <?php if ($isUnread): ?>
                                    <span style="font-size:12px; font-weight:600; color:var(--primary);">• New</span>
                                <?php endif; ?>
                            </div>

                            <p style="font-size:15px; font-weight: <?php echo $isUnread ? '600' : '400'; ?>; margin-bottom:4px;">
                                <?php echo h($item["NotificationMessage"]); ?>
                            </p>
                            <small style="color: var(--text-muted);">
                                <?php echo date("d M Y, h:i A", strtotime($item["NotificationDate"])); ?>
                            </small>
                        </div>

                        <?php if ($isUnread): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="mark_read_id" value="<?php echo (int)$item["NotificationID"]; ?>">
                                <button type="submit" class="btn btn-outline">Mark as Read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

</body>

</html>