<?php
require 'includes/app.php';
auth(['admin', 'doctor']);

// A doctor only works with their own profile and their own patients
$me = 0;
if ($_SESSION['role'] === 'doctor') {
    $found = rows('SELECT d.id FROM doctors d JOIN users u ON u.id=d.user_id WHERE u.username=?', [$_SESSION['username']]);
    if (!$found) exit('Your account is not linked to a doctor profile.');
    $me = (int)$found[0]['id'];
}
$mine = $me
    ? rows('SELECT DISTINCT p.id, p.full_name FROM patients p JOIN appointments a ON a.patient_id=p.id WHERE a.doctor_id=? ORDER BY p.full_name', [$me])
    : [];

// Only doctors write records, and only for their own patients
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient = (int)($_POST['patient_id'] ?? 0);
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $treatment = trim($_POST['treatment'] ?? '');
    if (!$me || !in_array($patient, array_map('intval', array_column($mine, 'id')), true) || $diagnosis === '' || $treatment === '')
        done('medical_records.php', 'Not saved. Choose your patient and fill all fields.');
    rows('INSERT INTO medical_records (patient_id, doctor_id, diagnosis, treatment) VALUES (?,?,?,?)', [$patient, $me, $diagnosis, $treatment]);
    done('medical_records.php', 'Record saved.');
}

$sql = 'SELECT r.*, p.full_name AS patient, d.full_name AS doctor FROM medical_records r
    JOIN patients p ON p.id=r.patient_id JOIN doctors d ON d.id=r.doctor_id';
$list = $me ? rows("$sql WHERE r.doctor_id=? ORDER BY r.created_at DESC", [$me]) : rows("$sql ORDER BY r.created_at DESC");
top('Medical Records and Consultation History', 'records');
?>
<?php if ($me): ?>
<form method="post" class="panel"><?= token() ?>
  <select name="patient_id" required><option value="">Patient</option>
    <?php foreach ($mine as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['full_name']) ?></option><?php endforeach ?>
  </select>
  <input name="diagnosis" maxlength="200" placeholder="Diagnosis" required>
  <input name="treatment" maxlength="200" placeholder="Treatment" required>
  <button>Save record</button>
</form>
<?php endif ?>
<input id="search" placeholder="Search by patient to see history">
<table><tr><th>Date</th><th>Patient</th><th>Doctor</th><th>Diagnosis</th><th>Treatment</th></tr>
<?php foreach ($list as $r): ?>
  <tr class="row"><?php foreach (['created_at', 'patient', 'doctor', 'diagnosis', 'treatment'] as $f): ?><td><?= e($r[$f]) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
</table>
<?php bottom('records');
