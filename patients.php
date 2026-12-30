<?php
session_start();
if (!isset($_SESSION["username"])) { header("Location: login.php"); exit; }
if (!in_array($_SESSION["role"], ["admin", "receptionist"])) exit("Access denied.");
require "config/database.php";
$_SESSION["token"] ??= bin2hex(random_bytes(32));

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["token"], $_POST["token"] ?? "")) exit("Invalid request.");
    $name = trim($_POST["full_name"]);
    $phone = trim($_POST["phone"]);
    if ($name !== "" && preg_match('/^0[79]\d{8}$/', $phone)) {
        $pdo->prepare("INSERT INTO patients (full_name, gender, phone, address) VALUES (?, ?, ?, ?)")
            ->execute([$name, $_POST["gender"], $phone, trim($_POST["address"])]);
        header("Location: patients.php");
        exit;
    }
    $error = "Enter a name and a phone like 09XXXXXXXX.";
}
$patients = $pdo->query("SELECT * FROM patients ORDER BY id DESC")->fetchAll();
?>
<link rel="stylesheet" href="css/style.css">
<h1>Patients</h1>
<a href="index.php">Back</a>
<p style="color:red"><?= $error ?? "" ?></p>
<form method="post">
    <input type="hidden" name="token" value="<?= $_SESSION["token"] ?>">
    <input name="full_name" placeholder="Full name" required>
    <select name="gender"><option>Male</option><option>Female</option></select>
    <input name="phone" placeholder="Phone" required>
    <input name="address" placeholder="Address">
    <button>Add patient</button>
</form>
<table>
    <tr><th>ID</th><th>Name</th><th>Gender</th><th>Phone</th><th>Address</th></tr>
    <?php foreach ($patients as $p): ?>
    <tr>
        <?php foreach (["id","full_name","gender","phone","address"] as $f): ?>
        <td><?= htmlspecialchars((string)$p[$f]) ?></td>
        <?php endforeach ?>
    </tr>
    <?php endforeach ?>
</table>