<?php
$password = ""; // same password you type at the phpMyAdmin login

try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3307;dbname=hospital_db;charset=utf8mb4",
        "root",
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    exit("Database connection failed: " . $e->getMessage());
}