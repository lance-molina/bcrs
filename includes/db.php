<?php
// includes/db.php
// Creates $pdo, the one database connection used by the pages.

require_once __DIR__ . '/config.php';

$dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // errors become exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // rows as ['column' => value]
        PDO::ATTR_EMULATE_PREPARES   => false,                   // real prepared statements
    ]);

    // Make CURRENT_TIMESTAMP in MySQL use Philippine time too
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    // Log the real reason, show a friendly message
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Cannot connect to the database. Please check that MySQL is running and try again.');
}
