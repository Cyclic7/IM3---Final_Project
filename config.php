<?php
// config.php — Single PDO connection for the entire application

define('DB_HOST', 'localhost');
define('DB_NAME', 'marketplace_db');
define('DB_USER', 'root');          // ← change to your DB username
define('DB_PASS', '');              // ← change to your DB password
define('DB_CHARSET', 'utf8mb4');

$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    DB_HOST,
    DB_NAME,
    DB_CHARSET
);

$pdo_options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $pdo_options);
} catch (PDOException $e) {
    // Show a safe error to the user; never expose credentials
    die('<div style="font-family:sans-serif;color:#c0392b;padding:2rem;">
            <strong>Database connection failed.</strong><br>
            ' . htmlspecialchars($e->getMessage()) . '
         </div>');
}