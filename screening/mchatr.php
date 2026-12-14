//mchatr.php
<?php
include "../routine/includes/functions.php";
require_once "../ngo_analysed/includes/db.php";

$activeChildId = $_SESSION["activeChild"] ?? 1;
$activeUserId  = $_SESSION["user_id"] ?? 1;

// Fetch 20 active questions from MySQL
$stmtQ = $pdo->query("
    SELECT QuestionID, SQquestionText
    FROM screening_question
    WHERE SQactiveStatus = 'Active'
    ORDER BY QuestionID ASC
    LIMIT 20
");
$rows = $stmtQ->fetchAll(PDO::FETCH_ASSOC);

$questions = [];
foreach ($rows as $r) {
    $questions[(int)$r['QuestionID']] = $r['SQquestionText'];
}

$totalQuestions = count($questions);
if ($totalQuestions === 0) {
    die("No active questions found in screening_question table.");
}

$step = isset($_GET["step"]) ? (int)$_GET["step"] : 1;
if ($step < 1) $step = 1;
if ($step > $totalQuestions) $step = $totalQuestions;

if (!isset($_SESSION["mchatr_answers"])) {
    $_SESSION["mchatr_answers"] = [];
}
if (!isset($_SESSION["mchatr_notes"])) {
    $_SESSION["mchatr_notes"] = [];
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $currentStep = (int)($_POST["step"] ?? $step);
    $action      = $_POST["action"] ?? "next";
    $note        = trim($_POST["note"] ?? "");
    $_SESSION["mchatr_notes"][$currentStep] = $note;

    if (isset($_POST["answer"]) && in_array($_POST["answer"], ["yes", "no"], true)) {
        $_SESSION["mchatr_answers"][$currentStep] = $_POST["answer"];
    }

    if ($action === "back") {
        $prevStep = max(1, $currentStep - 1);
        header("Location: mchatr.php?step=" . $prevStep);
        exit;
    }

    if (!isset($_SESSION["mchatr_answers"][$currentStep])) {
        $error = "Please select Yes or No before continuing.";
        $step  = $currentStep;
    } elseif ($currentStep < $totalQuestions) {
        header("Location: mchatr.php?step=" . ($currentStep + 1));
        exit;
    } else {
        header("Location: result.php");
        exit;
    }
}

$selectedAnswer = $_SESSION["mchatr_answers"][$step] ?? "";
$savedNote      = $_SESSION["mchatr_notes"][$step] ?? "";
$answeredCount  = count($_SESSION["mchatr_answers"]);
$progressPct    = round(($answeredCount / $totalQuestions) * 100);

$stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM Notification WHERE NUserID = :uid AND NisRead = 0");
$stmtUnread->execute([':uid' => $activeUserId]);
$unreadCount = (int)$stmtUnread->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-CHAT-R Question <?php echo $step; ?></title>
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
                <h1>M-CHAT-R TM</h1>
                <p>A little understanding today. Better support tomorrow.</p>
            </div>
        </div>

        <div class="screening-grid">
            <!-- Left Column: Progress & 1–20 Grid -->
            <div>
                <div class="card">
                    <div class="progress-header">
                        <span>Progress: <?php echo $step; ?> / <?php echo $totalQuestions; ?></span>
                        <span><?php echo $progressPct; ?>%</span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?php echo $progressPct; ?>%;"></div>
                    </div>

                    <div class="q-grid">
                        <?php
                        // Allow jumping to any already-answered question or the next unanswered question
                        $maxReachable = min($totalQuestions, count($_SESSION["mchatr_answers"]) + 1);
                        for ($i = 1; $i <= $totalQuestions; $i++):
                            $pillClass = "q-pill";
                            if ($i === $step) {
                                $pillClass .= " active";
                            } elseif (isset($_SESSION["mchatr_answers"][$i])) {
                                $pillClass .= " done";
                            }
                            $canJump = ($i <= $maxReachable);
                        ?>
                            <?php if ($canJump): ?>
                                <a href="mchatr.php?step=<?php echo $i; ?>" class="<?php echo $pillClass; ?>" title="Go to Question <?php echo $i; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php else: ?>
                                <span class="<?php echo $pillClass; ?> disabled" title="Answer previous questions first">
                                    <?php echo $i; ?>
                                </span>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <small style="color: var(--text-muted); font-size: 11px;">● Current question</small>
                </div>

                <div class="tip-card">
                    <strong>One question at a time</strong>
                    Take your time. Choose the answer that best describes your child's usual behaviour.
                </div>
            </div>

            <!-- Right Column: Active Question Card -->
            <div class="card question-card">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <span class="q-badge">Question <?php echo $step; ?></span>
                    <small style="color: var(--text-muted);">Select one answer</small>
                </div>

                <h2 class="question-title"><?php echo h($questions[$step] ?? ""); ?></h2>

                <?php if ($error !== ""): ?>
                    <p style="color: #dc2626; font-size: 13px; margin-bottom: 12px; font-weight: 600;">
                        <?php echo h($error); ?>
                    </p>
                <?php endif; ?>

                <form method="post" action="mchatr.php?step=<?php echo $step; ?>">
                    <input type="hidden" name="step" value="<?php echo $step; ?>">

                    <div class="radio-row">
                        <label class="radio-card">
                            <input type="radio" name="answer" value="yes" <?php if ($selectedAnswer === "yes") echo "checked"; ?>>
                            <span>Yes</span>
                        </label>
                        <label class="radio-card">
                            <input type="radio" name="answer" value="no" <?php if ($selectedAnswer === "no") echo "checked"; ?>>
                            <span>No</span>
                        </label>
                    </div>

                    <textarea name="note" class="note-box" placeholder="Optional note"><?php echo h($savedNote); ?></textarea>

                    <div class="card-footer">
                        <?php if ($step > 1): ?>
                            <button type="submit" name="action" value="back" class="btn btn-outline">Back</button>
                        <?php endif; ?>

                        <button type="submit" name="action" value="next" class="btn btn-primary">
                            <?php echo ($step < $totalQuestions) ? "Next" : "Submit"; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

</body>

</html>