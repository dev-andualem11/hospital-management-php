<?php
require 'includes/app.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = rows('SELECT * FROM users WHERE username = ?', [trim($_POST['username'] ?? '')]);
    if ($user && password_verify($_POST['password'] ?? '', $user[0]['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user[0]['id'];
        $_SESSION['username'] = $user[0]['username'];
        $_SESSION['role'] = $user[0]['role'];
        header('Location: index.php');
        exit;
    }
    $error = 'Wrong username or password.';
}
?>
<!doctype html>
<link rel="stylesheet" href="css/style.css">
<h2>Hospital Login</h2>
<p style="color:red"><?= e($error) ?></p>
<form method="post">
    <?= token() ?>
    <input name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <button>Log in</button>
</form>