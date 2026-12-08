<?php
include "includes/functions.php";

// This page is only for testing. It lets us choose Parent Mode or Child Mode.
// Later the login page will send the user to the correct mode.

// index.php?reset=1 puts the demo data back to the start
if (isset($_GET["reset"])) {
    resetData();
    redirect("index.php");
}

$child = getChild();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Early Support</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/index.css">
</head>

<body class="landing-page">

    <div class="choose-box">
        <?php include "includes/logo.php"; ?>

        <h1>Who is using the app?</h1>

        <div class="choose-row">
            <a class="choose-card" href="parent/home.php">
                <span>👩</span>
                Parent Mode
            </a>
            <a class="choose-card choose-child" href="child/home.php">
                <span><?= getAvatar($child, "") ?></span>
                Child Mode
            </a>
        </div>

        <a class="reset-link" href="index.php?reset=1">Reset demo data</a>
    </div>

</body>

</html>
