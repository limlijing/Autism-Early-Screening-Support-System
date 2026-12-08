<?php
/*
 * db.php  -  connects PHP to the MySQL database.
 *
 * Every page in this module does:  require 'includes/db.php';
 * After that, the variable $pdo can be used to run SQL queries.
 *
 * Laragon default settings: user = root, password = (empty).
 * Change the four values below if your team uses different settings.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'aess');      // the database name used by your team
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // show SQL errors as exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // rows come back as arrays
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}
