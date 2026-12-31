<?php
// Every logged-in user can change their own password
require 'includes/app.php';
auth(['admin', 'receptionist', 'doctor', 'patient']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    // The account comes from the session, never from the form
    $user = rows('SELECT id, password_hash FROM users WHERE username=?', [$_SESSION['username']]);

    if (!$user || !password_verify($current, $user[0]['password_hash'])) done('change_password.php', 'Current password is wrong.');
    if (strlen($new) < 8) done('change_password.php', 'New password needs at least 8 characters.');
    if ($new !== $confirm) done('change_password.php', 'The new passwords do not match.');
    if ($new === $current) done('change_password.php', 'Choose a different password.');

    rows('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $user[0]['id']]);
    session_regenerate_id(true);
    done('change_password.php', 'Password changed.');
}
top('Change Password', 'style');
?>
<form method="post" class="panel"><?= token() ?>
  <input type="password" name="current" placeholder="Current password" required>
  <input type="password" name="new" placeholder="New password" minlength="8" required>
  <input type="password" name="confirm" placeholder="Repeat new password" minlength="8" required>
  <button>Change password</button>
</form>
</body></html>
