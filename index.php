<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION["role"] === "patient") {
    header("Location: my_appointments.php");
    exit;
}
require "config/database.php";

$canManage = in_array($_SESSION["role"], ["admin", "receptionist"]);
$total = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <h1>Hospital Management System</h1>
    <p>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?></p>

    <?php if ($canManage): ?>
        <a href="patients.php">Patients</a> |
    <?php endif ?>
    <?php if ($_SESSION["role"] === "admin"): ?>
        <a href="patient_account.php">Patient accounts</a> |
    <?php endif ?>
    <a href="logout.php">Log out</a>

    <h3>Registered patients: <?= (int)$total ?></h3>
</body>
</html>