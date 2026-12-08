<?php
/*
 * dev_login.php  -  TEMPORARY login for testing only.
 * It pretends that the administrator "admin1" logged in.
 * DELETE this file when the real auth/admin_login.php sets $_SESSION['Ausername'].
 */
session_start();
$_SESSION['Ausername'] = 'admin1';
header('Location: dashboard.php');
exit;
