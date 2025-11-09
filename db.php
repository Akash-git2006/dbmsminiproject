<?php
// includes/db.php
// Update these settings to match your MySQL server
$db_host = '127.0.0.1';
$db_name = 'timetable_db';
$db_user = 'root';
$db_pass = 'Akash@2006'; // XAMPP default is empty

$dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (Exception $e) {
    exit('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}
