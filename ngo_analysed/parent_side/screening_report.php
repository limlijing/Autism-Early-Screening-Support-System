<?php
/*
 * parent_side/screening_report.php  -  Parent M-CHAT-R Result & 5-Step Full Report
 *
 * Connects directly to ../includes/repo.php (works in both 'demo' and 'mysql' modes).
 *
 * HOW PARENT PAGES CONNECT TO THIS FILE:
 *   Link or redirect after screening submission / from the Parent Report tab:
 *   ../ngo_analysed/parent_side/screening_report.php?child_id=1&screening_id=6
 *
 *   Optional: pass &step=1 to jump straight to "Screening Report - Social Interaction"
 *   (step 0 = M-CHAT-R Result, steps 1..3 = Domain Summaries, step 4 = Overall Summary, step 5 = Recommendation)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/repo.php';

// ---- 1. Resolve Parent, Child & Screening -----------------------------------
$parents = repoParentsList();
$parentEmail = $_SESSION['Pemail'] ?? ($_GET['parent'] ?? ($parents[0]['Pemail'] ?? ''));
$parent = $parentEmail !== '' ? repoParent($parentEmail) : null;

$children = $parent ? repoChildrenOfParent($parent['Pemail']) : [];
$childId  = (int)($_GET['child_id'] ?? ($children[0]['ChildID'] ?? 1));
$child    = repoChild($childId);

// Keep parent aligned if child_id was passed directly in demo mode
if ($child && (!$parent || $child['Pemail'] !== $parent['Pemail'])) {
    $parent   = repoParent($child['Pemail']);
    $children = $parent ? repoChildrenOfParent($parent['Pemail']) : [];
}

$screenings  = $child ? repoScreeningsOfChild((int)$child['ChildID']) : [];
$screeningId = (int)($_GET['screening_id'] ?? ($screenings[0]['ScreeningID'] ?? 0));
$screening   = ($child && $screeningId > 0) ? repoScreeningOfChild($screeningId, (int)$child['ChildID']) : null;

if (!$screening && $child) {
    $screening   = repoLatestScreening((int)$child['ChildID']);
    $screeningId = $screening ? (int)$screening['ScreeningID'] : 0;
}

$initialStep = max(0, min(5, (int)($_GET['step'] ?? 0)));
$homeUrl     = $_GET['home_url'] ?? '../index.php';

// ---- 2. Compute Domain Scores (7 + 7 + 6 = 20) from Answers -----------------
$answers = $screening ? repoAnswers((int)$screening['ScreeningID']) : [];
$totalScore = $screening ? (int)$screening['SRscore'] : 0;
$riskLevel  = $screening ? $screening['SRriskLevel'] : 'Low';
$monthName  = $screening ? date('F', strtotime($screening['SscreeningDate'])) : date('F');

// M-CHAT-R question mapping into the 3 wireframe domains
$domainMap = [
    'social'        => [1, 3, 4, 6, 7, 8, 9],       // 7 questions
    'communication' => [10, 11, 14, 15, 16, 17, 18], // 7 questions
    'repetitive'    => [2, 5, 12, 13, 19, 20],       // 6 questions
];
// In M-CHAT-R, Q2, Q5, Q12 indicate risk when answered "No"; all others when answered "Yes"
$reverseItems = [2, 5, 12];

$domainScores = ['social' => 0, 'communication' => 0, 'repetitive' => 0];
if ($answers) {
    foreach ($answers as $a) {
        $qNum = (int)$a['num'];
        $ans  = $a['answer'];
        $isRiskPoint = in_array($qNum, $reverseItems, true) ? ($ans === 'No') : ($ans === 'Yes');
        if (!$isRiskPoint) {
            continue;
        }
        foreach ($domainMap as $key => $qList) {
            if (in_array($qNum, $qList, true)) {
                $domainScores[$key]++;
                break;
            }
        }
    }
} elseif ($totalScore > 0) {
    // Fallback split if a demo record has SRscore without individual answer rows
    $domainScores['social']        = min(7, (int)ceil($totalScore * 0.45));
    $domainScores['communication'] = min(7, (int)round($totalScore * 0.35));
    $domainScores['repetitive']    = max(0, min(6, $totalScore - $domainScores['social'] - $domainScores['communication']));
}

function domainConcernMeta(int $score, int $max, string $domain): array
{
    $ratio = $max > 0 ? ($score / $max) : 0;
    if ($ratio >= 0.42) {
        $level = 'Higher concern';
        $barColor = '#f4b400';
    } elseif ($ratio >= 0.25) {
        $level = 'Some concern';
        $barColor = '#2eb85c';
    } else {
        $level = 'Low concern';
        $barColor = '#2eb85c';
    }

    $copy = [
        'social' => [
            'title' => 'Social Interaction',
            'max'   => 7,
            'summary' => $score > 0
                ? "showed {$score} sign(s) that they may find social interaction harder, such as responding to their name, making eye contact, or sharing attention with others."
                : "showed strong engagement in responding to others, making eye contact, and sharing social attention.",
            'meaning' => $score > 0
                ? "These are common early signs that are worth following up. They do not mean a diagnosis."
                : "Social interaction responses are within the expected range for now.",
            'tips' => [
                "Play simple turn-taking games like rolling a ball or peek-a-boo.",
                "Get down to your child's eye level when you talk to them.",
            ],
        ],
        'communication' => [
            'title' => 'Communication',
            'max'   => 7,
            'summary' => $score > 0
                ? "showed {$score} sign(s) that they may find it harder to communicate, for example pointing to show interest or using gestures and words to share what they wants."
                : "is using gestures, facial expressions, and early communication cues as expected.",
            'meaning' => $score > 0
                ? "Some areas may need a closer look. Development may still be on track."
                : "Communication milestones look steady for now.",
            'tips' => [
                "Name objects clearly as you point to them during daily routines.",
                "Give your child extra time to respond before speaking again.",
            ],
        ],
        'repetitive' => [
            'title' => 'Repetitive Behaviour',
            'max'   => 6,
            'summary' => $score > 0
                ? "showed {$score} sign(s) of repetitive movements or strong reactions to changes in routine or sensory sounds."
                : "showed very few signs of repetitive movements or sensory sensitivity.",
            'meaning' => $score > 0
                ? "Noting when these behaviours happen helps a specialist understand your child better."
                : "This area is within the expected range for now.",
            'tips' => [
                "Keep daily routines predictable with simple visual cues.",
                "Note any new repeated behaviours so you can mention them at the next screening.",
            ],
        ],
    ];

    return $copy[$domain] + ['score' => $score, 'level' => $level, 'barColor' => $barColor];
}

$domains = [
    domainConcernMeta($domainScores['social'], 7, 'social'),
    domainConcernMeta($domainScores['communication'], 7, 'communication'),
    domainConcernMeta($domainScores['repetitive'], 6, 'repetitive'),
];

// ---- 3. Load NGO Recommendation Notes & Mark as Read ------------------------
$ngoNotes = [];
if ($screening && $parent) {
    $ngoNotes = repoNotesForParent((int)$screening['ScreeningID'], $parent['Pemail']);
    if ($ngoNotes) {
        repoMarkNotesRead((int)$screening['ScreeningID'], $parent['Pemail']);
    }
}

$riskDotColor = $riskLevel === 'High' ? '#dc3545' : ($riskLevel === 'Moderate' ? '#f4b400' : '#2eb85c');
$riskShortDesc = match ($riskLevel) {
    'High'     => 'Higher likelihood of developmental differences. Prompt follow-up with a specialist is strongly recommended.',
    'Moderate' => 'Moderate risk for Autism Spectrum Disorder (ASD). Continue regular screening as recommended.',
    default    => 'Low risk for Autism Spectrum Disorder (ASD). Continue routine developmental monitoring.',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-CHAT-R Screening Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f3eff2;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1f1f24;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 12px 40px;
        }
        .phone-shell {
            width: 100%;
            max-width: 410px;
            background: #faf5f7;
            border-radius: 28px;
            box-shadow: 0 14px 36px rgba(31, 24, 34, 0.12);
            border: 1px solid #eadfe4;
            overflow: hidden;
            padding: 18px 18px 22px;
        }
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .circle-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: none;
            background: #e6e2e5;
            color: #222;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            cursor: pointer;
        }
        .pill-header {
            background: #fff;
            border-radius: 999px;
            padding: 7px 22px;
            font-weight: 700;
            font-size: 0.98rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .soft-card {
            background: #fff;
            border-radius: 18px;
            padding: 16px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            margin-bottom: 14px;
        }
        .avatar-circle {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ffd8e4, #ffe9cf);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #9c3654;
            flex-shrink: 0;
        }
        .risk-pill {
            display: inline-block;
            padding: 8px 32px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 1rem;
            margin: 6px 0 10px;
        }
        .risk-Low      { background: #2eb85c; color: #fff; }
        .risk-Moderate { background: #f4c414; color: #1f1f24; }
        .risk-High     { background: #dc3545; color: #fff; }
        .progress-track {
            height: 16px;
            background: #fff;
            border: 1.5px solid #6c6c75;
            border-radius: 999px;
            overflow: hidden;
            flex: 1;
        }
        .progress-fill {
            height: 100%;
            border-radius: 999px;
            transition: width .35s ease;
        }
        .action-main-btn {
            width: 100%;
            border: none;
            border-radius: 14px;
            padding: 12px 16px;
            background: #e2e4e9;
            color: #1a66cc;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            transition: background .15s ease;
        }
        .action-main-btn:hover {
            background: #d5d8e0;
        }
        .step-screen { display: none; }
        .step-screen.active { display: block; }
        .dots-nav {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 12px;
        }
        .dot-btn {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            border: 1.5px solid #555;
            background: transparent;
            padding: 0;
            cursor: pointer;
        }
        .dot-btn.active {
            background: #222;
        }
        .ngo-note-box {
            background: #fff5f7;
            border-left: 4px solid #dc3545;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
            font-size: 0.85rem;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .phone-shell { max-width: 100%; box-shadow: none; border: none; border-radius: 0; }
            .step-screen { display: block !important; page-break-inside: avoid; margin-bottom: 18px; }
        }
    </style>
</head>
<body>

<!-- Quick Switcher Bar for Testing / Multi-Child Parents -->
<div class="no-print mb-3" style="width:100%; max-width:410px;">
    <form method="get" class="d-flex gap-2">
        <select name="child_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php foreach ($children as $c): ?>
                <option value="<?= (int)$c['ChildID'] ?>" <?= $child && (int)$child['ChildID'] === (int)$c['ChildID'] ? 'selected' : '' ?>>
                    Child: <?= e($c['Cname']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($screenings): ?>
            <select name="screening_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($screenings as $s): ?>
                    <option value="<?= (int)$s['ScreeningID'] ?>" <?= $screeningId === (int)$s['ScreeningID'] ? 'selected' : '' ?>>
                        #<?= (int)$s['ScreeningID'] ?> (<?= e($s['SscreeningDate']) ?> - <?= e($s['SRriskLevel']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
    </form>
</div>

<?php if (!$child || !$screening): ?>
    <div class="phone-shell text-center py-5">
        <h5>No screening result found</h5>
        <p class="text-muted small">Complete an M-CHAT-R screening first to view the report summary.</p>
        <a href="<?= e($homeUrl) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
<?php else: ?>
    <?php
        $childName = $child['Cname'];
        $childAge  = ageText($child['Cdateofbirth']);
        $initial   = mb_substr_safe($childName);
    ?>
    <div class="phone-shell">

        <!-- ==================== SCREEN 0: M-CHAT-R RESULT ==================== -->
        <div class="step-screen <?= $initialStep === 0 ? 'active' : '' ?>" id="screen-0">
            <div class="top-bar no-print">
                <a href="<?= e($homeUrl) ?>" class="circle-btn text-decoration-none">&larr;</a>
                <div class="pill-header">M-CHAT-R Result</div>
                <span style="width:34px;"></span>
            </div>

            <div class="soft-card d-flex align-items-center gap-3">
                <div class="avatar-circle"><?= e($initial) ?></div>
                <div>
                    <div class="fw-bold"><?= e($childName) ?></div>
                    <div class="small text-muted"><?= e($childAge) ?> &middot; Autism Level: <?= e($riskLevel) ?></div>
                </div>
            </div>

            <div class="soft-card text-center">
                <h5 class="fw-bold mb-1">Screening Result</h5>
                <div class="small fw-semibold text-muted">Risk Result :</div>
                <div class="risk-pill risk-<?= e($riskLevel) ?>"><?= e($riskLevel) ?></div>
                <p class="small text-muted mb-3"><?= e($riskShortDesc) ?></p>
                <button type="button" class="action-main-btn no-print" onclick="goStep(1)">
                    View Full Report &rarr;
                </button>
            </div>

            <div class="soft-card mb-0">
                <div class="fw-bold small mb-2">Domain Summary</div>
                <table class="table table-sm mb-0 small">
                    <tbody>
                    <?php foreach ($domains as $idx => $dom): ?>
                        <tr style="cursor:pointer;" onclick="goStep(<?= $idx + 1 ?>)">
                            <td><?= e($dom['title']) ?></td>
                            <td class="text-end fw-semibold"><?= $dom['score'] ?>/<?= $dom['max'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== SCREENS 1-3: DOMAIN SUMMARIES ================= -->
        <?php foreach ($domains as $idx => $dom): ?>
            <?php
                $stepNum = $idx + 1;
                $pct = $dom['max'] > 0 ? round(($dom['score'] / $dom['max']) * 100) : 0;
            ?>
            <div class="step-screen <?= $initialStep === $stepNum ? 'active' : '' ?>" id="screen-<?= $stepNum ?>">
                <div class="top-bar no-print">
                    <button type="button" class="circle-btn" onclick="goStep(<?= $stepNum - 1 ?>)">&larr;</button>
                    <div class="pill-header">Screening Report</div>
                    <span style="width:34px;"></span>
                </div>

                <div class="soft-card d-flex align-items-center gap-3">
                    <div class="avatar-circle"><?= e($initial) ?></div>
                    <div class="text-center flex-grow-1">
                        <div class="fw-bold"><?= e($childName) ?></div>
                        <div class="small fw-semibold"><?= e($monthName) ?> Screening Result</div>
                        <div class="small">
                            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?= $riskDotColor ?>;margin-right:4px;"></span>
                            <?= e($riskLevel) ?>
                        </div>
                    </div>
                </div>

                <div class="soft-card mb-0">
                    <div class="text-center small fw-semibold text-muted">Assessment Summary :</div>
                    <h5 class="text-center fw-bold mb-3"><?= e($dom['title']) ?></h5>

                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="progress-track">
                            <div class="progress-fill" style="width:<?= $pct ?>%; background:<?= $dom['barColor'] ?>;"></div>
                        </div>
                        <strong class="small"><?= $dom['score'] ?>/<?= $dom['max'] ?></strong>
                    </div>

                    <div class="small mb-2"><strong>Level:</strong> <?= e($dom['level']) ?></div>
                    <p class="small mb-2"><strong>Summary:</strong> <?= e($childName) ?> <?= e($dom['summary']) ?></p>
                    <p class="small mb-2"><strong>What this means:</strong> <?= e($dom['meaning']) ?></p>
                    <div class="small mb-3">
                        <strong>Try at home:</strong>
                        <ul class="ps-3 mb-0 mt-1">
                            <?php foreach ($dom['tips'] as $tip): ?>
                                <li><?= e($tip) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <button type="button" class="action-main-btn no-print" onclick="goStep(<?= $stepNum + 1 ?>)">
                        Next Summary &rarr;
                    </button>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- ==================== SCREEN 4: OVERALL SUMMARY ==================== -->
        <?php $totalPct = round(($totalScore / 20) * 100); ?>
        <div class="step-screen <?= $initialStep === 4 ? 'active' : '' ?>" id="screen-4">
            <div class="top-bar no-print">
                <button type="button" class="circle-btn" onclick="goStep(3)">&larr;</button>
                <div class="pill-header">Overall Summary</div>
                <span style="width:34px;"></span>
            </div>

            <div class="soft-card mb-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="avatar-circle"><?= e($initial) ?></div>
                    <div class="text-center flex-grow-1">
                        <div class="fw-bold"><?= e($monthName) ?> Screening Result</div>
                        <div class="fw-bold"><?= e($childName) ?></div>
                        <div class="small">
                            Risk Result :
                            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?= $riskDotColor ?>;margin:0 3px;"></span>
                            <strong><?= e($riskLevel) ?></strong>
                        </div>
                    </div>
                </div>

                <h6 class="text-center fw-bold mb-2">Total Score : <?= $totalScore ?>/20</h6>
                <div class="progress-track mb-3" style="width:100%;">
                    <div class="progress-fill" style="width:<?= $totalPct ?>%; background:<?= $riskDotColor ?>;"></div>
                </div>

                <p class="small mb-3">
                    <?= e($childName) ?> scored <strong><?= $totalScore ?> out of 20</strong> on the M-CHAT-R screening.
                    This is a screening result, not a medical diagnosis.
                </p>

                <div class="small mb-3">
                    <strong>Domain overview:</strong>
                    <ul class="ps-3 mb-0 mt-1">
                        <?php foreach ($domains as $dom): ?>
                            <li><?= e($dom['title']) ?>: <strong><?= $dom['score'] ?>/<?= $dom['max'] ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <button type="button" class="action-main-btn no-print" onclick="goStep(5)">
                    Next Recommendations &rarr;
                </button>
            </div>
        </div>

        <!-- ==================== SCREEN 5: RECOMMENDATION ===================== -->
        <div class="step-screen <?= $initialStep === 5 ? 'active' : '' ?>" id="screen-5">
            <div class="top-bar no-print">
                <button type="button" class="circle-btn" onclick="goStep(4)">&larr;</button>
                <div class="pill-header">Recommendation</div>
                <span style="width:34px;"></span>
            </div>

            <div class="soft-card mb-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="avatar-circle"><?= e($initial) ?></div>
                    <div class="text-center flex-grow-1">
                        <div class="fw-bold"><?= e($monthName) ?> Screening Result</div>
                        <div class="fw-bold"><?= e($childName) ?></div>
                        <div class="small">
                            Risk Result :
                            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?= $riskDotColor ?>;margin:0 3px;"></span>
                            <strong><?= e($riskLevel) ?></strong>
                        </div>
                    </div>
                </div>

                <div class="text-center mb-3">
                    <span class="pill-header d-inline-block border" style="font-size:0.88rem;">Recommended next steps:</span>
                </div>

                <ol class="small ps-3 mb-3">
                    <li class="mb-2">Do the M-CHAT-R follow-up questions to check the answers that raised concern.</li>
                    <li class="mb-2">Talk to your child's doctor or a child development specialist about the result.</li>
                    <li class="mb-2">Keep using the home tips from each domain page.</li>
                    <li class="mb-2">Repeat the screening if you notice new changes or as recommended.</li>
                </ol>

                <!-- Live NGO Recommendation Notes from ngo_analysed/notes.php -->
                <?php if ($ngoNotes): ?>
                    <div class="mb-3">
                        <div class="small fw-bold text-danger mb-1">Recommendation from the NGO:</div>
                        <?php foreach ($ngoNotes as $note): ?>
                            <div class="ngo-note-box">
                                <div><?= nl2br(e($note['NoteMessage'])) ?></div>
                                <div class="text-muted mt-1" style="font-size:0.74rem;">Sent <?= e($note['SentDateTime']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex gap-2 justify-content-center mb-3 no-print">
                    <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3" onclick="window.print()">
                        Download PDF
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3" onclick="shareReport()">
                        Share with Doctor
                    </button>
                </div>

                <button type="button" class="action-main-btn no-print" onclick="goStep(0)">
                    Go to Home &rarr;
                </button>
            </div>
        </div>

        <!-- Pagination Dots (Steps 1 to 5) -->
        <div class="dots-nav no-print" id="dotsNav" style="<?= $initialStep === 0 ? 'display:none;' : '' ?>">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <button type="button" class="dot-btn <?= $initialStep === $i ? 'active' : '' ?>" id="dot-<?= $i ?>" onclick="goStep(<?= $i ?>)"></button>
            <?php endfor; ?>
        </div>

    </div>
<?php endif; ?>

<script>
function goStep(step) {
    document.querySelectorAll('.step-screen').forEach(el => el.classList.remove('active'));
    const target = document.getElementById('screen-' + step);
    if (target) {
        target.classList.add('active');
    }
    const dotsNav = document.getElementById('dotsNav');
    if (dotsNav) {
        dotsNav.style.display = step === 0 ? 'none' : 'flex';
    }
    for (let i = 1; i <= 5; i++) {
        const dot = document.getElementById('dot-' + i);
        if (dot) {
            dot.classList.toggle('active', i === step);
        }
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function shareReport() {
    const summary = <?= json_encode(
        ($child ? $child['Cname'] : 'Child') . ' — M-CHAT-R Screening Summary (' .
        ($screening ? $screening['SscreeningDate'] : '') . '): ' .
        $riskLevel . ' Risk (Total Score: ' . $totalScore . '/20). ' .
        'Social Interaction: ' . $domains[0]['score'] . '/7, ' .
        'Communication: ' . $domains[1]['score'] . '/7, ' .
        'Repetitive Behaviour: ' . $domains[2]['score'] . '/6.'
    ) ?>;

    if (navigator.share) {
        navigator.share({ title: 'M-CHAT-R Screening Summary', text: summary, url: window.location.href });
    } else if (navigator.clipboard) {
        navigator.clipboard.writeText(summary + '\n' + window.location.href).then(() => {
            alert('Screening summary copied to clipboard so you can paste and share it with your doctor.');
        });
    } else {
        alert(summary);
    }
}
</script>

</body>
</html>