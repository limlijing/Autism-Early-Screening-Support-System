<?php
/*
 * repo.php  -  the "data door" of the NGO module.
 *
 * Every page asks for data with simple function names, for example:
 *      repoCountParents()         repoScreeningRecords($start, $end, $risk)
 * and does not care where the data comes from. This file chooses the source:
 *      repo_demo.php   -> sample data in a file   (DATA_MODE = 'demo')
 *      repo_mysql.php  -> the MySQL database      (DATA_MODE = 'mysql')
 * Both files have the SAME function names and return the SAME kind of arrays.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if (DATA_MODE === 'mysql') {
    require_once __DIR__ . '/repo_mysql.php';
} else {
    require_once __DIR__ . '/repo_demo.php';
}
