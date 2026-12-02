<?php
// Default XAMPP MySQL settings.
// Change these if you changed your MySQL username, password, or port.
$host = '127.0.0.1';
$port = '3306';
$dbname = 'barangay123';
$username = 'root';
$password = '';

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $exception) {
    http_response_code(500);
    error_log('Database connection error: ' . $exception->getMessage());

    exit(
        'Database connection failed. Start MySQL in XAMPP and check that ' .
        'database.sql has been imported and the connection settings in db.php are correct.'
    );
}