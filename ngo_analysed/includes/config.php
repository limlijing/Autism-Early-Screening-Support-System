<?php
/*
 * config.php  -  ONE setting that decides where the NGO pages get their data.
 *
 *   'demo'  = NO database needed. The pages use sample data saved in the file data/store.json.
 *             Use this while the modules are still separate, so everybody can open the pages at once.
 *
 *   'mysql' = the pages use the MySQL database (database name, user and password are in includes/db.php).
 *             Use this when the modules are merged and the real tables exist.
 *
 * The pages themselves do NOT change. Only this one word changes.
 */
define('DATA_MODE', 'demo');       // change to 'mysql' after the merge
