<?php
session_start();
require "config/database.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $q = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $q->execute([trim($_POST["username"])]);
    $user = $q->fetch();

    if ($user && password_verify($_POST["password"], $user["password_hash"])) {
        session_regenerate_id(true);
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];
        header("Location: index.php");
        exit;
    }
    $error = "Wrong username or password.";
}
?>
<h2>Hospital Login</h2>
<p style="color:red"><?= $error ?></p>
<form method="post">
    <input name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <button>Log in</button>
</form>