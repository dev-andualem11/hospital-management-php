<?php
// Admin creates a login for an existing patient
require 'includes/app.php';
auth(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient = (int)($_POST['patient_id'] ?? 0);
    $name = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || strlen($password) < 8 || rows('SELECT id FROM users WHERE username=?', [$name])
        || !rows('SELECT id FROM patients WHERE id=? AND user_id IS NULL', [$patient]))
        done('patient_account.php', 'Not created. Use a new username and at least 8 characters.');
    $pdo->beginTransaction();
    rows("INSERT INTO users (username, password_hash, role) VALUES (?,?,'patient')", [$name, password_hash($password, PASSWORD_DEFAULT)]);
    rows('UPDATE patients SET user_id=? WHERE id=?', [(int)$pdo->lastInsertId(), $patient]);
    $pdo->commit();
    done('patient_account.php', 'Patient account created.');
}
$patients = rows('SELECT id, full_name FROM patients WHERE user_id IS NULL ORDER BY full_name');
top('Create Patient Account', 'style');
?>
<form method="post" class="panel"><?= token() ?>
  <select name="patient_id" required><option value="">Patient</option>
    <?php foreach ($patients as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['full_name']) ?></option><?php endforeach ?>
  </select>
  <input name="username" maxlength="50" placeholder="Username" required>
  <input type="password" name="password" minlength="8" placeholder="Password" required>
  <button>Create account</button>
</form>
</body></html>
