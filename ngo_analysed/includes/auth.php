<?php
/*
 * auth.php  -  only a logged-in NGO Administrator may open these pages.
 * (Business Rule 1: administrators must log in before accessing the dashboard.)
 *
 * It starts the PHP session and checks that $_SESSION['Ausername'] exists.
 * Your real admin login page (auth/admin_login.php) must set this value after
 * the username and password are correct:
 *
 *      $_SESSION['Ausername'] = $username;
 *
 * While testing without the real login, use dev_login.php.
 */
session_start();

// Where to send people who are not logged in.
// In the real project change this to '../auth/admin_login.php'
define('LOGIN_PAGE', 'dev_login.php');

if (!isset($_SESSION['Ausername'])) {
    header('Location: ' . LOGIN_PAGE);
    exit;
}

// Username of the administrator who is using the system now.
$adminUsername = $_SESSION['Ausername'];
