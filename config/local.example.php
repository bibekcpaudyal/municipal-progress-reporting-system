<?php
/**
 * Local / Production Database Credentials Template
 * ------------------------------------------------
 * On cPanel / Live Server:
 *   1. Copy this file to: config/local.php
 *   2. Fill in your cPanel MySQL database name, username, and password.
 *   3. Set 'app_env' => 'production'
 *
 * NOTE: config/local.php is listed in .gitignore and will NEVER be pushed to GitHub.
 */

return array(
    'app_env'  => 'production', // 'production' on live cPanel, 'development' on local XAMPP
    'db_host'  => 'localhost',
    'db_port'  => '3306',
    'db_name'  => 'your_cpanel_dbname',
    'db_user'  => 'your_cpanel_dbuser',
    'db_pass'  => 'your_strong_db_password',
    'auto_seed' => false // Set true only on first run if you did not import database.sql
);
