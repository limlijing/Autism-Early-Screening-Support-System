<?php
include "../routine/includes/functions.php";

$child = getChild();

$answers = $_SESSION["mchatr_answers"] ?? [];

ksort($answers);

if (count($answers) < 20) {

    header("Location: mchatr.php?step=1");
    exit;
}

$score = 0;

foreach ($answers as $answer) {

    if ($answer === "no") {
        $score++;
    }
}

?>

<!DOCTYPE html>
<html>

<head>
    <title>Screening Result</title>
</head>

<body>

    <h1>Screening Result</h1>

    <p>
        Child: <?php echo h($child["name"]); ?>
    </p>

    <hr>

    <?php

    if ($score <= 2) {
        $risk = "Low Risk";
    } elseif ($score <= 7) {
        $risk = "Moderate Risk";
    } else {
        $risk = "High Risk";
    }

    if ($risk == "Low Risk") {

        $explanation =
            "The screening result indicates a low risk for Autism Spectrum Disorder (ASD). No immediate follow-up testing is needed at this time.";

        $recommendation =
            "Continue standard developmental monitoring and repeat screening at the recommended age.";
    } elseif ($risk == "Moderate Risk") {

        $explanation =
            "The screening result indicates a moderate risk for Autism Spectrum Disorder (ASD). Additional information is needed to accurately assess your child development profile.";

        $recommendation =
            "Additional follow-up screening is recommended before further assessment.";
    } else {

        $explanation =
            "The screening result indicates a high risk for Autism Spectrum Disorder (ASD). Secondary follow-up questions are not required.";

        $recommendation =
            "Professional diagnostic evaluation is recommended.";
    }

    ?>

    <h2>
        Risk Level: <?php echo $risk; ?>
    </h2>

    <p>
        Total Score: <?php echo $score; ?>
    </p>

    <div>

        <h3>Screening Result</h3>

        <p>
            <?php echo $explanation; ?>
        </p>

    </div>

    <div>

        <h3>Recommended Next Steps</h3>

        <p>
            <?php echo $recommendation; ?>
        </p>

    </div>

    <?php if ($risk == "High Risk"): ?>

        <button>
            Download PDF
        </button>

        <button>
            Book Appointment
        </button>

    <?php elseif ($risk == "Moderate Risk"): ?>

        <button>
            Download PDF
        </button>

        <button>
            Re-Test
        </button>

    <?php else: ?>

        <button>
            Download PDF
        </button>

        <button>
            OK
        </button>

    <?php endif; ?>


    <?php
    /*foreach ($answers as $question => $answer): ?>

            <p>
                Question <?php echo $question; ?> :
                <?php echo strtoupper($answer); ?>
            </p>

        <?php endforeach; */
    ?>

    <a href="start.php">
        <button>
            Start New Screening
        </button>
    </a>

</body>

</html>