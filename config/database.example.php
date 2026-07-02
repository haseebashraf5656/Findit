<?php
// ============================================================
// Database Configuration — EXAMPLE FILE
// ============================================================
// 1. Copy this file:  cp config/database.example.php config/database.php
// 2. Fill in your own values below.
// 3. NEVER commit config/database.php  (it is listed in .gitignore)
// ============================================================

define('DB_HOST', 'localhost');       // e.g. localhost or 127.0.0.1
define('DB_USER', 'your_db_user');    // MySQL username
define('DB_PASS', 'your_db_password');// MySQL password
define('DB_NAME', 'findit_db');       // Database name

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
