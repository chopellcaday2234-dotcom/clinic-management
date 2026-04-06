<?php
// ============================================================
// config/connection.php - Database Connection
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clinic_db');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("<div style='font-family:sans-serif;padding:40px;background:#fff0f0;color:#c00;border:1px solid #f00;margin:20px;border-radius:8px;'>
        <h2>❌ Database Connection Failed</h2>
        <p><strong>Error:</strong> " . mysqli_connect_error() . "</p>
        <p>Please make sure:</p>
        <ul>
            <li>XAMPP is running (Apache + MySQL)</li>
            <li>You imported <strong>database.sql</strong> in phpMyAdmin</li>
            <li>Database name is <strong>clinic_db</strong></li>
        </ul>
    </div>");
}

mysqli_set_charset($conn, 'utf8');
?>
