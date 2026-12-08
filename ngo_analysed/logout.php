<?php
/* logout.php - ends the session and goes back to the login page. */
session_start();
session_destroy();
header('Location: dev_login.php');   // in the real project: '../auth/admin_login.php'
exit;
