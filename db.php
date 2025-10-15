<?php
$host = 'localhost';
$db   = 'cit173n_dma_student';
$user = 'student';
$pass = '123qwe';

$dsnNoDb = "mysql:host=$host;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    // Connect without selecting DB first (so we can create it if needed)
    $pdo = new PDO($dsnNoDb, $user, $pass, $options);

    // Create database if missing
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

    // Connect to the database
    $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Create table if not exists (with all necessary columns)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(200) NOT NULL,
            birthday DATE DEFAULT NULL,
            age INT DEFAULT NULL,
            email VARCHAR(255) NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (PDOException $e) {
    // Show error while debugging â€” remove in production
    die("DB setup failed: " . $e->getMessage());
}