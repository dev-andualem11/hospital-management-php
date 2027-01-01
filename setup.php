<?php
// Allow setup only from the computer running XAMPP
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Setup is only available on the server computer.');
}
require "config/database.php";
if ($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() > 0) exit("Setup already done. <a href='login.php'>Log in</a>");
 
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $sql = "INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'admin')";
    $pdo->prepare($sql)->execute([trim($_POST["username"]), password_hash($_POST["password"], PASSWORD_DEFAULT)]);
    header("Location: login.php");
    exit;
}
?>
<h2>Create Administrator</h2>
<form method="post">
    <input name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" minlength="8" required>
    <button>Create</button>
</form>
 