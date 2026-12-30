<?php
session_save_path(sys_get_temp_dir());
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('UTC');

// --- Database Configuration ---
// Copy this file to config.php and fill in your values
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_username');   // Default XAMPP: root
define('DB_PASS', 'your_db_password');   // Default XAMPP: (empty)
define('DB_NAME', 'postify_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
