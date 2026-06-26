<?php
/**
 * Database connection using PDO for Kedai Seuhah
 * Standard configurations for XAMPP
 */

$host = 'localhost';
$db   = 'kedai_seuhah';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Output a user-friendly error message if database connection fails
     die("Koneksi database gagal: " . $e->getMessage());
}
?>
