<?php
// A patient sees and books only their own appointments
require 'includes/app.php';
auth(['patient']);
date_default_timezone_set('Africa/Addis_Ababa');

// The patient ID comes from the logged-in account, never from the form
$me = rows('SELECT id, full_name FROM patients WHERE user_id=?', [(int)($_SESSION['user_id'] ?? 0)]);
if (!$me) exit('Your account is not linked to a patient record. <a href="logout.php">Log out</a>');
$patient = (int)$me[0]['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor = (int)($_POST['doctor_id'] ?? 0);
    $date = $_POST['visit_date'] ?? '';
    $time = $_POST['visit_time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $when = DateTime::createFromFormat('Y-m-d H:i', "$date $time");
    if (!rows("SELECT id FROM doctors WHERE id=? AND status='Active'", [$doctor]) || !$when || $when <= new DateTime() || $reason === '')
        done('my_appointments.php', 'Choose a doctor, a future date and time, and give a reason.');
    if (rows("SELECT id FROM appointments WHERE doctor_id=? AND visit_date=? AND visit_time=? AND status<>'CANCELLED'", [$doctor, $date, $time]))
        done('my_appointments.php', 'That time is already booked.');
    rows('INSERT INTO appointments (patient_id, doctor_id, visit_date, visit_time, reason) VALUES (?,?,?,?,?)', [$patient, $doctor, $date, $time, $reason]);
    done('my_appointments.php', 'Appointment requested.');
}

$doctors = rows("SELECT id, full_name FROM doctors WHERE status='Active' ORDER BY full_name");
$list = rows('SELECT a.visit_date, a.visit_time, a.reason, a.status, d.full_name AS doctor FROM appointments a
    JOIN doctors d ON d.id=a.doctor_id WHERE a.patient_id=? ORDER BY a.visit_date DESC, a.visit_time', [$patient]);
top('My Appointments', 'style');
?>
<p>Patient: <?= e($me[0]['full_name']) ?></p>
<form method="post" class="panel"><?= token() ?>
  <select name="doctor_id" required><option value="">Doctor</option>
    <?php foreach ($doctors as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['full_name']) ?></option><?php endforeach ?>
  </select>
  <input type="date" name="visit_date" min="<?= date('Y-m-d') ?>" required>
  <input type="time" name="visit_time" required>
  <input name="reason" maxlength="200" placeholder="Reason" required>
  <button>Book</button>
</form>
<table><tr><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th></tr>
<?php foreach ($list as $a): ?>
  <tr><?php foreach (['doctor', 'visit_date', 'visit_time', 'reason', 'status'] as $f): ?><td><?= e($a[$f]) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
</table>
</body></html>
