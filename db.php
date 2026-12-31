<?php
declare(strict_types=1);

/*
 * WampServer database connection.
 * Change DB_PORT if your MariaDB/MySQL service uses a non-default port.
 */
$DB_HOST = 'localhost';
$DB_NAME = 'subscription_tracker';
$DB_USER = 'root';
$DB_PASS = '';
$DB_PORT = 3306;

try {
    $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit(
        '<h1>Database connection failed</h1>' .
        '<p>Check that WampServer MySQL/MariaDB is running, the database ' .
        '<code>subscription_tracker</code> exists, and the credentials/port in ' .
        '<code>includes/db.php</code> are correct.</p>'
    );
}
