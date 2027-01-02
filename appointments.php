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

// Admin sees the same sidebar as the dashboard; receptionist keeps the shared menu
$isAdmin = $_SESSION['role'] === 'admin';
if (!$isAdmin) {
    top('Appointments', 'appointments');
} else {
    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    $photo = glob(__DIR__ . '/uploads/avatars/' . (int)($_SESSION['user_id'] ?? 0) . '.*');
    $links = [
        'admin/dashboard.php' => ['Dashboard', 'layout-dashboard'],
        'patients.php' => ['Patients', 'contact'],
        'doctors.php' => ['Doctors', 'stethoscope'],
        'departments.php' => ['Departments', 'building-2'],
        'appointments.php' => ['Appointments', 'calendar-days'],
        'doctor_account.php' => ['Doctor accounts', 'user-check'],
        'patient_account.php' => ['Patient accounts', 'users'],
        'medical_records.php' => ['Medical records', 'file-text'],
        'admin/dashboard.php#activity' => ['Activity logs', 'activity'],
        'admin/dashboard.php#notifications' => ['Notifications', 'bell'],
        'change_password.php' => ['Change password', 'key-round'],
    ];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Appointments | Medicare</title>
<link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
<style>  
main .card { margin-bottom: 14px; }
main h1 { margin-bottom: 14px; }
.line { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
.acts { white-space: nowrap; }
.acts form { display: inline; }
.danger { color: #b91c1c; }
.status { padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; color: #222; }
.PENDING { background: #fff1cc; } .APPROVED { background: #dcebff; }
.COMPLETED { background: #dcf3e3; } .CANCELLED { background: #fde3e1; }
.COMPLETED { background: #dcf3e3; } .CANCELLED { background: #fde3e1; }
.stats strong { display: block; font-size: 28px; }
.line button { background: #0f766e; color: #fff; border-color: #0f766e; font-weight: 600; }

</style>
</style>
<script>try { document.documentElement.dataset.theme = localStorage.getItem('theme') || 'light'; } catch (e) {}</script>
</head>
<body>
<aside class="sidebar">
  <div class="brand"><b>H+</b> Medicare</div>
  <nav>
    <?php foreach ($links as $href => [$label, $icon]): ?>
      <a href="<?= $href ?>" <?= $href === 'appointments.php' ? 'class="active"' : '' ?>><i data-lucide="<?= $icon ?>"></i><?= $label ?></a>
    <?php endforeach ?>
  </nav>
  <div class="profile">
    <?php if ($photo): ?><img class="avatar side" src="uploads/avatars/<?= e(basename($photo[0])) ?>" alt=""><?php endif ?>
    <strong><?= e($_SESSION['username']) ?></strong><span>Administrator</span>
  </div>
  <a class="logout" href="logout.php"><i data-lucide="log-out"></i>Sign out</a>
</aside>
<main>
<h1>Appointments</h1>
<?php if ($flash): ?><p class="card flash"><?= e($flash) ?></p><?php endif ?>
<?php
}
?>
<section class="panel card stats">
<?php foreach (['PENDING', 'APPROVED', 'COMPLETED', 'CANCELLED'] as $s): ?>
  <div><strong><?= count(array_keys(array_column($list, 'status'), $s)) ?></strong><?= ucfirst(strtolower($s)) ?></div>
<?php endforeach ?>
</section>

<section class="panel card">
<h2><?= $edit ? 'Edit appointment #' . (int)$edit['id'] : 'Add appointment' ?></h2>
<form method="post" action="appointments.php" class="line"><?= token() ?>
  <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <select name="patient_id" required><option value="">Patient</option>
    <?php foreach ($patients as $p): ?>
      <option value="<?= (int)$p['id'] ?>" <?= $p['id'] == ($edit['patient_id'] ?? $_GET['patient'] ?? 0) ? 'selected' : '' ?>><?= e($p['full_name'] . ' (' . $p['phone'] . ')') ?></option>
    <?php endforeach ?>
  </select>
  <select name="doctor_id" required><option value="">Doctor</option>
    <?php foreach ($doctors as $d): ?>
      <option value="<?= (int)$d['id'] ?>" <?= $d['id'] == ($edit['doctor_id'] ?? 0) ? 'selected' : '' ?>><?= e($d['full_name']) ?></option>
    <?php endforeach ?>
  </select>
  <input type="date" name="visit_date" value="<?= e($edit['visit_date'] ?? '') ?>" required>
  <input type="time" name="visit_time" value="<?= e(substr($edit['visit_time'] ?? '', 0, 5)) ?>" required>
  <input type="text" name="reason" maxlength="200" placeholder="Reason" value="<?= e($edit['reason'] ?? '') ?>" required>
  <button><?= $edit ? 'Save changes' : 'Add appointment' ?></button>
  <?php if ($edit): ?><a class="back" href="appointments.php">Stop editing</a><?php endif ?>
</form>
</section>

<div class="panel card scroll">
<table>
  <tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th>Actions</th></tr>
  <?php if (!$list): ?><tr><td colspan="7">No appointments yet. Add one above.</td></tr><?php endif ?>
  <?php foreach ($list as $a): ?>
  <tr>
    <?php foreach (['patient', 'doctor', 'visit_date', 'visit_time', 'reason'] as $f): ?><td><?= e($a[$f]) ?></td><?php endforeach ?>
    <td><span class="status <?= e($a['status']) ?>"><?= ucfirst(strtolower(e($a['status']))) ?></span></td>
    <td class="acts">
      <?php if (isset($next[$a['status']])): ?>
        <a href="appointments.php?edit=<?= (int)$a['id'] ?>">Edit</a>
        <?php foreach ($next[$a['status']] as $s): ?>
          <form method="post" action="appointments.php"
            <?= $s === 'CANCELLED' ? 'onsubmit="return confirm(\'Cancel this appointment?\')"' : '' ?>>
            <?= token() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button class="<?= $s === 'CANCELLED' ? 'danger' : '' ?>" name="status" value="<?= $s ?>"><?= ['APPROVED' => 'Approve', 'COMPLETED' => 'Complete', 'CANCELLED' => 'Cancel'][$s] ?></button>
          </form>
        <?php endforeach ?>
      <?php endif ?>
    </td>
  </tr>
  <?php endforeach ?>
</table>
</div>
<?php if ($isAdmin): ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<script>if (window.lucide) lucide.createIcons();</script>
</body></html>
<?php else: bottom(); endif;