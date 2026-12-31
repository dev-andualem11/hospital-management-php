<?php
// Appointments module: add, view, edit, cancel, assign, update status
require 'includes/app.php';
auth(['admin', 'receptionist']);
date_default_timezone_set('Africa/Addis_Ababa');

// Which status can change to which (COMPLETED and CANCELLED are final)
$next = ['PENDING' => ['APPROVED', 'CANCELLED'], 'APPROVED' => ['COMPLETED', 'CANCELLED']];
$page = 'appointments.php';

function findAppointment($id) {
    return rows('SELECT * FROM appointments WHERE id=?', [$id])[0] ?? null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $old = $id ? findAppointment($id) : null;
    if ($id && (!$old || !isset($next[$old['status']]))) done($page, 'This appointment can no longer be changed.');

    // Update status (including cancel)
    if (isset($_POST['status'])) {
        if (!$old || !in_array($_POST['status'], $next[$old['status']], true)) done($page, 'That status change is not allowed.');
        rows('UPDATE appointments SET status=? WHERE id=?', [$_POST['status'], $id]);
        done($page, 'Status changed to ' . $_POST['status'] . '.');
    }

    // Add or edit
    $patient = (int)($_POST['patient_id'] ?? 0);
    $doctor = (int)($_POST['doctor_id'] ?? 0);
    $date = $_POST['visit_date'] ?? '';
    $time = $_POST['visit_time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $back = $id ? "$page?edit=$id" : $page;
    $when = DateTime::createFromFormat('Y-m-d H:i', "$date $time");
    $moved = !$old || $old['visit_date'] !== $date || substr($old['visit_time'], 0, 5) !== $time;

    if (!rows('SELECT id FROM patients WHERE id=?', [$patient])
        || !rows("SELECT id FROM doctors WHERE id=? AND status='Active'", [$doctor])
        || !$when || ($moved && $when <= new DateTime()) || $reason === '')
        done($back, 'Choose a patient, an active doctor, a future date and time, and give a reason.');

    if (rows("SELECT id FROM appointments WHERE doctor_id=? AND visit_date=? AND visit_time=? AND status<>'CANCELLED' AND id<>?", [$doctor, $date, $time, $id]))
        done($back, 'That doctor is already booked at that time.');

    $values = [$patient, $doctor, $date, $time, $reason];
    if ($id) {
        rows('UPDATE appointments SET patient_id=?, doctor_id=?, visit_date=?, visit_time=?, reason=? WHERE id=?', [...$values, $id]);
        done($page, 'Appointment updated.');
    }
    rows('INSERT INTO appointments (patient_id, doctor_id, visit_date, visit_time, reason) VALUES (?,?,?,?,?)', $values);
    done($page, 'Appointment added.');
}

$edit = isset($_GET['edit']) ? findAppointment((int)$_GET['edit']) : null;
if ($edit && !isset($next[$edit['status']])) $edit = null;

$patients = rows('SELECT id, full_name, phone FROM patients ORDER BY full_name');
$doctors = rows("SELECT id, full_name FROM doctors WHERE status='Active' ORDER BY full_name");
$list = rows('SELECT a.*, p.full_name AS patient, d.full_name AS doctor FROM appointments a
    JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id
    ORDER BY a.visit_date DESC, a.visit_time');

top('Appointments', 'style');
?>
<h2><?= $edit ? 'Edit appointment #' . (int)$edit['id'] : 'Add appointment' ?></h2>
<form method="post" action="appointments.php"><?= token() ?>
  <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <select name="patient_id" required><option value="">Patient</option>
    <?php foreach ($patients as $p): ?>
      <option value="<?= (int)$p['id'] ?>" <?= $p['id'] == ($edit['patient_id'] ?? 0) ? 'selected' : '' ?>><?= e($p['full_name'] . ' (' . $p['phone'] . ')') ?></option>
    <?php endforeach ?>
  </select>
  <select name="doctor_id" required><option value="">Doctor</option>
    <?php foreach ($doctors as $d): ?>
      <option value="<?= (int)$d['id'] ?>" <?= $d['id'] == ($edit['doctor_id'] ?? 0) ? 'selected' : '' ?>><?= e($d['full_name']) ?></option>
    <?php endforeach ?>
  </select>
  <input type="date" name="visit_date" value="<?= e($edit['visit_date'] ?? '') ?>" required>
  <input type="time" name="visit_time" value="<?= e(substr($edit['visit_time'] ?? '', 0, 5)) ?>" required>
  <input name="reason" maxlength="200" placeholder="Reason" value="<?= e($edit['reason'] ?? '') ?>" required>
  <button><?= $edit ? 'Save changes' : 'Add appointment' ?></button>
  <?php if ($edit): ?><a href="appointments.php">Stop editing</a><?php endif ?>
</form>

<table>
  <tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th>Actions</th></tr>
  <?php if (!$list): ?><tr><td colspan="7">No appointments yet. Add one above.</td></tr><?php endif ?>
  <?php foreach ($list as $a): ?>
  <tr>
    <?php foreach (['patient', 'doctor', 'visit_date', 'visit_time', 'reason', 'status'] as $f): ?><td><?= e($a[$f]) ?></td><?php endforeach ?>
    <td>
      <?php if (isset($next[$a['status']])): ?>
        <a href="appointments.php?edit=<?= (int)$a['id'] ?>">Edit</a>
        <?php foreach ($next[$a['status']] as $s): ?>
          <form method="post" action="appointments.php" style="display:inline"
            <?= $s === 'CANCELLED' ? 'onsubmit="return confirm(\'Cancel this appointment?\')"' : '' ?>>
            <?= token() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button name="status" value="<?= $s ?>"><?= ['APPROVED' => 'Approve', 'COMPLETED' => 'Complete', 'CANCELLED' => 'Cancel'][$s] ?></button>
          </form>
        <?php endforeach ?>
      <?php endif ?>
    </td>
  </tr>
  <?php endforeach ?>
</table>
</body></html>
