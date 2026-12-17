//result.php
<?php
include "../routine/includes/functions.php";
require_once "../ngo_analysed/includes/db.php";

$activeChildId = $_SESSION["activeChild"] ?? 1;
$activeUserId  = $_SESSION["user_id"] ?? 1;

$stmtChild = $pdo->prepare("SELECT ChildID AS id, Cname AS name FROM Child WHERE ChildID = :id");
$stmtChild->execute([':id' => $activeChildId]);
$child = $stmtChild->fetch(PDO::FETCH_ASSOC);

if (!$child) {
    die("Child record not found in MySQL database.");
}

$answers = $_SESSION["mchatr_answers"] ?? [];
ksort($answers);

$activeCount = (int)$pdo->query("SELECT COUNT(*) FROM Screening_Question WHERE SQactiveStatus = 1")->fetchColumn();
if ($activeCount === 0 || count($answers) < $activeCount) {
    header("Location: mchatr.php?step=1");
    exit;
}

$score = 0;
$reverseQuestions = [2, 5, 12];

foreach ($answers as $questionNumber => $answer) {
    if (in_array($questionNumber, $reverseQuestions)) {
        if ($answer === "yes") $score++;
    } else {
        if ($answer === "no") $score++;
    }
}

if ($score <= 2) {
    $risk = "Low Risk";
    $pillClass = "risk-low";
    $nextStepClass = "next-steps-low";
} elseif ($score <= 7) {
    $risk = "Moderate Risk";
    $pillClass = "risk-moderate";
    $nextStepClass = "next-steps-moderate";
} else {
    $risk = "High Risk";
    $pillClass = "risk-high";
    $nextStepClass = "next-steps-high";
}

$riskDatabase = str_replace(" Risk", "", $risk);
$childId = $child["id"];

// Map score cleanly to the 3 visual SVG segments:
// Green (-90° to -25°), Yellow (-20° to +20°), Red (+25° to +90°)
if ($score <= 2) {
    $needleAngle = -80 + ($score * 25); // 0 -> -80°, 1 -> -55°, 2 -> -30°
} elseif ($score <= 7) {
    $needleAngle = -18 + (($score - 3) * 9); // 3 -> -18°, 4 -> -9°, 7 -> +18°
} else {
    $needleAngle = 30 + ((($score - 8) / 12) * 55); // 8 -> +30°, 20 -> +85°
}

if (!isset($_SESSION["mchatr_saved_id"])) {
    try {
        $pdo->beginTransaction();

        $stmtScreening = $pdo->prepare("
            INSERT INTO Screening (ChildID, SscreeningDate, Sstatus)
            VALUES (:childId, NOW(), 'Completed')
        ");
        $stmtScreening->execute([':childId' => $childId]);
        $screeningId = $pdo->lastInsertId();

        $stmtResult = $pdo->prepare("
            INSERT INTO Screening_Result (ScreeningID, SRscore, SRriskLevel)
            VALUES (:screeningId, :score, :risk)
        ");
        $stmtResult->execute([
            ':screeningId' => $screeningId,
            ':score'       => $score,
            ':risk'        => $riskDatabase
        ]);

        $stmtAnswer = $pdo->prepare("
            INSERT INTO Screening_Answer (ScreeningID, QuestionID, SAanswerValue, AnswerNote)
            VALUES (:screeningId, :questionId, :answer, :note)
        ");
        foreach ($answers as $questionNumber => $answer) {
            $stmtAnswer->execute([
                ':screeningId' => $screeningId,
                ':questionId'  => $questionNumber,
                ':answer'      => ucfirst($answer),
                ':note'        => $_SESSION['mchatr_notes'][$questionNumber] ?? null
            ]);
        }

        $notifMessage = "M-CHAT-R Screening (" . $risk . ", Score: " . $score . "/20) completed for " . $child["name"] . ".";
        $stmtNotif = $pdo->prepare("
            INSERT INTO Notification (UserID, NotificationMessage, NotificationDate)
            VALUES (:userId, :message, NOW())
        ");
        $stmtNotif->execute([
            ':userId'  => $activeUserId,
            ':message' => $notifMessage
        ]);

        $pdo->commit();
        $_SESSION["mchatr_saved_id"] = $screeningId;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Database Error: " . $e->getMessage());
    }
}

if ($risk == "Low Risk") {
    $explanation = "The screening result indicates a low risk for Autism Spectrum Disorder (ASD). No immediate follow-up testing is needed at this time.";
    $recommendation = "Continue standard developmental monitoring and repeat screening at the recommended age.";
} elseif ($risk == "Moderate Risk") {
    $explanation = "The screening result indicates a moderate risk for Autism Spectrum Disorder (ASD). Additional information is needed to accurately assess your child's development profile.";
    $recommendation = "Additional follow-up screening is recommended before further assessment.";
} else {
    $explanation = "The screening result indicates a high risk for Autism Spectrum Disorder (ASD). Secondary follow-up questions are not required.";
    $recommendation = "Direct referral for formal diagnostic evaluation is recommended.";
}

$stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM Notification WHERE UserID = :uid");
$stmtUnread->execute([':uid' => $activeUserId]);
$unreadCount = (int)$stmtUnread->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-CHAT-R Screening Result</title>
    <link rel="stylesheet" href="css/screening.css">
</head>

<script>
function printResult() {
    window.print();
}

window.addEventListener("afterprint", function () {
    document.querySelectorAll(".no-print").forEach(function (el) {
        el.style.display = "";
    });
    document.body.offsetHeight; // Force browser repaint after print dialog closes
});
</script>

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
            <a href="start.php" class="active">Screening</a>
            <a href="notification.php" class="notif-bell">
                🔔<?php if ($unreadCount > 0): ?><span class="notif-badge"><?php echo $unreadCount; ?></span><?php endif; ?>
            </a>
        </nav>
    </header>

    <main class="page-container">
        <div class="breadcrumb">Parent Mode &gt; <span>M-CHAT-R TM</span></div>
        <div class="page-header">
            <div>
                <h1>M-CHAT-R TM</h1>
                <p>Screening Result — Child: <strong><?php echo h($child["name"]); ?></strong></p>
            </div>
            <button type="button" id="downloadPdfBtn" onclick="printResult()" class="btn btn-outline no-print">Download PDF</button>
        </div>

        <div class="result-grid">
            <!-- Left Card: SVG Semi-Circular Gauge -->
            <div class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <span class="risk-pill <?php echo $pillClass; ?>">Risk Level: <?php echo $riskDatabase; ?></span>
                </div>

                <div style="text-align:center; margin: 14px 0;">
                    <svg viewBox="0 0 220 130" width="100%" style="max-width: 260px;">
                        <!-- Green Segment (Low: 0-2) -->
                        <path d="M 20 110 A 90 90 0 0 1 75 27" fill="none" stroke="#22c55e" stroke-width="24" />
                        <!-- Yellow Segment (Moderate: 3-7) -->
                        <path d="M 78 26 A 90 90 0 0 1 142 26" fill="none" stroke="#facc15" stroke-width="24" />
                        <!-- Red Segment (High: 8-20) -->
                        <path d="M 145 27 A 90 90 0 0 1 200 110" fill="none" stroke="#ef4444" stroke-width="24" />
                        <!-- Needle -->
                        <g transform="rotate(<?php echo $needleAngle; ?> 110 110)">
                            <line x1="110" y1="110" x2="110" y2="32" stroke="#1e2438" stroke-width="4" stroke-linecap="round" />
                        </g>
                        <circle cx="110" cy="110" r="10" fill="#1e2438" />
                    </svg>
                </div>

                <div>
                    <strong style="font-size: 18px;">Score: <?php echo $score; ?> / 20</strong>
                </div>
            </div>

            <!-- Right Stack: Screening Result & Recommended Next Steps -->
            <div style="display:flex; flex-direction:column; gap: 18px;">
                <div class="card">
                    <h3 style="margin-bottom: 8px;">Screening Result</h3>
                    <p style="color: var(--text-muted); font-size: 14px;"><?php echo $explanation; ?></p>
                </div>

                <div class="card <?php echo $nextStepClass; ?>">
                    <h3 style="margin-bottom: 8px;">Recommended Next Steps</h3>
                    <p style="font-size: 14px; margin-bottom: 18px;"><?php echo $recommendation; ?></p>

                    <div class="no-print" style="display:flex; flex-wrap:wrap; gap: 10px;">
                        <?php if ($risk == "High Risk"): ?>
                            <a href="notification.php" class="btn btn-primary">Book Appointment</a>
                        <?php elseif ($risk == "Moderate Risk"): ?>
                            <a href="start.php" class="btn btn-primary">Re-Test</a>
                        <?php else: ?>
                            <a href="notification.php" class="btn btn-primary">Ok</a>
                        <?php endif; ?>

                        <a href="notification.php" class="btn btn-outline">View Notifications</a>
                        <a href="start.php" class="btn btn-outline">Start New Screening</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>

</html>