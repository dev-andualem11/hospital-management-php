<?php
// Admin creates a login for an existing doctor
require 'includes/app.php';
auth(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor = (int)($_POST['doctor_id'] ?? 0);
    $name = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || strlen($password) < 8 || rows('SELECT id FROM users WHERE username=?', [$name])
        || !rows('SELECT id FROM doctors WHERE id=? AND user_id IS NULL', [$doctor]))
        done('doctor_account.php', 'Not created. Use a new username and at least 8 characters.');
    $pdo->beginTransaction();
    rows("INSERT INTO users (username, password_hash, role) VALUES (?,?,'doctor')", [$name, password_hash($password, PASSWORD_DEFAULT)]);
    rows('UPDATE doctors SET user_id=? WHERE id=?', [(int)$pdo->lastInsertId(), $doctor]);
    $pdo->commit();
    done('doctor_account.php', 'Doctor account created.');
}
$doctors = rows('SELECT id, full_name FROM doctors WHERE user_id IS NULL ORDER BY full_name');
top('Create Doctor Account', 'style');
?>
<form method="post" class="panel"><?= token() ?>
  <select name="doctor_id" required><option value="">Doctor</option>
    <?php foreach ($doctors as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['full_name']) ?></option><?php endforeach ?>
  </select>
  <input name="username" maxlength="50" placeholder="Username" required>
  <input type="password" name="password" minlength="8" placeholder="Password" required>
  <button>Create account</button>
</form>
</body></html>
