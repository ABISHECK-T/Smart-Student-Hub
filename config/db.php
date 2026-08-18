<?php
// Database configuration
// TODO: Update these credentials to match your MySQL setup
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sih_activity_portal');

$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_errno) {
    http_response_code(500);
    die('Database connection failed: ' . $mysqli->connect_error);
}

// Ensure proper charset
$mysqli->set_charset('utf8mb4');
?>