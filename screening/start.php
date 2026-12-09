<?php
include "../routine/includes/functions.php";

unset($_SESSION["mchatr_answers"]);

$child = getChild();
?>

<!DOCTYPE html>
<html>
<head>
    <title>M-CHAT-R Screening</title>
</head>
<body>

    <h1>M-CHAT-R Screening</h1>

    <h3>Selected Child</h3>

    <p>Name: <?php echo h($child["name"]); ?></p>

    <p>Diagnosis: <?php echo h($child["diagnosis"]); ?></p>

    <a href="mchatr.php">
        <button>Start Screening</button>
    </a>

</body>
</html>