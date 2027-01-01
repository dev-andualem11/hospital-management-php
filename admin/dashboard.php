<?php
require_once __DIR__ . '/../includes/app.php';
auth(['admin']); // Administrators only
date_default_timezone_set('Africa/Addis_Ababa');
$today = date('Y-m-d');
 
// Profile photo: one file per user, outside Git
$userId = (int) ($_SESSION['user_id'] ?? 0);
$photoDir = __DIR__ . '/../uploads/avatars';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];
    $message = 'Choose a JPG, PNG or WEBP image under 2 MB.';
    if ($userId && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024) {
        $info = getimagesize($file['tmp_name']); // reads the real content, not the name
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
        if ($ext) {
            if (!is_dir($photoDir)) mkdir($photoDir, 0755, true);
            foreach (glob("$photoDir/$userId.*") as $old) unlink($old);
            $message = move_uploaded_file($file['tmp_name'], "$photoDir/$userId.$ext")
                ? 'Profile photo updated.' : 'The photo could not be saved.';
        }
    }
    done('dashboard.php', $message);
}
$found = glob("$photoDir/$userId.*");
$avatar = $found
    ? '../uploads/avatars/' . basename($found[0]) . '?v=' . filemtime($found[0])
    : 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#d8dce3"/><circle cx="32" cy="24" r="12" fill="#fff"/><path d="M8 64c2-17 12-24 24-24s22 7 24 24z" fill="#fff"/></svg>');
 
// Approve or cancel a pending appointment (app.php already checks the CSRF token)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $new = $_POST['decision'] ?? '';
    $message = 'Nothing was changed.';
    if ($id && in_array($new, ['APPROVED', 'CANCELLED'], true)) {
        $q = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ? AND status = 'PENDING'");
        $q->execute([$new, $id]);
        if ($q->rowCount()) $message = "Appointment #$id " . strtolower($new) . '.';
    }
    done('dashboard.php', $message);
}
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$start = date('Y-m-d', strtotime('-29 days'));
 
function dashboardCount($sql, $values = []) {
    return (int) array_values(rows($sql, $values)[0])[0];
}
// True once the optional migration has added a column
function hasColumn($table, $column) {
    return (bool) rows("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = ? AND COLUMN_NAME = ?", [$table, $column]);
}
// Count per status, keeping zero values
function statusCounts($sql, $keys, $values = []) {
    $out = array_fill_keys($keys, 0);
    foreach (rows($sql, $values) as $r) $out[$r['status']] = (int) $r['total'];
    return $out;
}
// Fill missing days with zero for the last 30 days
function daily($sql, $values, $start) {
    $found = array_column(rows($sql, $values), 'total', 'day');
    $out = [];
    for ($i = 0; $i < 30; $i++) {
        $day = date('Y-m-d', strtotime("$start +$i days"));
        $out[$day] = (int) ($found[$day] ?? 0);
    }
    return $out;
}
 
$appt = statusCounts("SELECT status, COUNT(*) total FROM appointments GROUP BY status",
    ['PENDING', 'APPROVED', 'COMPLETED', 'CANCELLED']);
$queue = statusCounts("SELECT status, COUNT(*) total FROM queue_entries WHERE queue_date = ? GROUP BY status",
    ['SERVING', 'WAITING', 'COMPLETED', 'SKIPPED'], [$today]);
$todayCount = dashboardCount("SELECT COUNT(*) FROM appointments WHERE visit_date = ?", [$today]);
 
// label => [value, icon, colour]
$stats = [
    'Patients' => [dashboardCount("SELECT COUNT(*) FROM patients"), 'contact', 'blue'],
    'Doctors' => [dashboardCount("SELECT COUNT(*) FROM doctors"), 'stethoscope', 'green'],
    'Departments' => [dashboardCount("SELECT COUNT(*) FROM departments"), 'building-2', 'blue'],
    'User accounts' => [dashboardCount("SELECT COUNT(*) FROM users"), 'users', 'blue'],
    'All appointments' => [array_sum($appt), 'calendar-days', 'blue'],
    "Today's appointments" => [$todayCount, 'calendar-check', 'blue'],
    'Pending' => [$appt['PENDING'], 'clock', 'amber'],
    'Approved' => [$appt['APPROVED'], 'user-check', 'green'],
    'Completed' => [$appt['COMPLETED'], 'circle-check-big', 'green'],
    'Waiting in queue today' => [$queue['WAITING'], 'hourglass', 'amber'],
];
 
$trend = daily("SELECT visit_date day, COUNT(*) total FROM appointments
    WHERE visit_date BETWEEN ? AND ? GROUP BY visit_date", [$start, $today], $start);
$registrations = hasColumn('patients', 'created_at')
    ? daily("SELECT DATE(created_at) day, COUNT(*) total FROM patients
        WHERE created_at >= ? GROUP BY DATE(created_at)", [$start], $start)
    : null;
$departments = rows("SELECT dp.name, COUNT(d.id) total FROM departments dp
    LEFT JOIN doctors d ON d.department_id = dp.id GROUP BY dp.id, dp.name ORDER BY total DESC");
$recent = rows("SELECT a.id, p.full_name patient, d.full_name doctor, dp.name department,
    a.visit_date, a.visit_time, a.status FROM appointments a
    JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id
    JOIN departments dp ON dp.id = d.department_id ORDER BY a.id DESC LIMIT 8");
$activities = hasColumn('activity_logs', 'action')
    ? rows("SELECT action, created_at FROM activity_logs ORDER BY id DESC LIMIT 6") : null;
$newUsers = rows("SELECT username, role FROM users ORDER BY id DESC LIMIT 3");
 
$notes = [
    $appt['PENDING'] . ' appointment(s) waiting for approval',
    "$todayCount appointment(s) scheduled today",
    $queue['WAITING'] . ' patient(s) waiting in the queue',
];
foreach ($newUsers as $u) $notes[] = "Recent account: {$u['username']} ({$u['role']})";
$noteCount = count(array_filter([$appt['PENDING'], $todayCount, $queue['WAITING']]));
 
$adminName = $_SESSION['username'] ?? 'Administrator';
 
$visit = "SELECT a.id, p.full_name patient, d.full_name doctor, a.visit_date, a.visit_time, a.status
    FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id ";
$pending = rows($visit . "WHERE a.status = 'PENDING' AND a.visit_date >= ?
    ORDER BY a.visit_date, a.visit_time LIMIT 5", [$today]);
$schedule = rows($visit . "WHERE a.visit_date = ? AND a.status <> 'CANCELLED' ORDER BY a.visit_time LIMIT 6", [$today]);
$workload = rows("SELECT d.full_name, COUNT(a.id) total FROM doctors d
    JOIN appointments a ON a.doctor_id = d.id AND a.status <> 'CANCELLED'
    GROUP BY d.id, d.full_name ORDER BY total DESC LIMIT 5");
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
 
$me = rows("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id'] ?? 0])[0] ?? [];
$genders = array_column(rows("SELECT gender, COUNT(*) total FROM patients GROUP BY gender"), 'total', 'gender');
$byDepartment = array_column(rows("SELECT dp.name, COUNT(a.id) total FROM departments dp
    LEFT JOIN doctors d ON d.department_id = dp.id
    LEFT JOIN appointments a ON a.doctor_id = d.id GROUP BY dp.id, dp.name"), 'total', 'name');
$closed = array_sum($appt) - $appt['CANCELLED'];
$rate = $closed ? (int) round($appt['COMPLETED'] / $closed * 100) : 0;
 
// Link only to pages that exist; others are marked "Soon"
function navLink($file, $label, $icon) {
    $inner = '<i data-lucide="' . $icon . '"></i>' . e($label);
    if ($file === 'appointments') {
        echo '<a href="appointments.php">' . $inner . '</a>';
        return;
    }
    echo file_exists(__DIR__ . "/../$file.php")
        ? '<a href="../' . $file . '.php">' . $inner . '</a>'
        : ''; // hide pages that are not ready
}
// Prefer a local copy so the demo works offline
function asset($local, $cdn) {
    return e(file_exists(__DIR__ . "/../js/$local") ? "../js/$local" : $cdn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Control Center | Medicare</title>
    <link rel="stylesheet" href="../css/admin.css?v=<?= filemtime(__DIR__ . '/../css/admin.css') ?>">
</head>
<body>
<aside class="sidebar" id="sidebar">
    <div class="brand"><b>H+</b> Medicare</div>
    <nav>
        <a class="active" href="dashboard.php"><i data-lucide="layout-dashboard"></i>Dashboard</a>
        <?php
        navLink('patients', 'Patients', 'contact');
        navLink('doctors', 'Doctors', 'stethoscope');
        navLink('departments', 'Departments', 'building-2');
        navLink('appointments', 'Appointments', 'calendar-days');
        navLink('queue', 'Queue management', 'list-ordered');
        navLink('users', 'User management', 'user-cog');
        navLink('doctor_account', 'Doctor accounts', 'user-check');
        navLink('patient_account', 'Patient accounts', 'users');
        navLink('medical_records', 'Medical records', 'file-text');
        navLink('reports', 'Reports and analytics', 'bar-chart-3');
        ?>
        <a href="#activity"><i data-lucide="activity"></i>Activity logs</a>
        <a href="#notifications"><i data-lucide="bell"></i>Notifications</a>
        <?php
        navLink('settings', 'System settings', 'settings');
        navLink('change_password', 'Change password', 'key-round');
        ?>
    </nav>
    <div class="profile"><img class="avatar side" src="<?= e($avatar) ?>" alt=""><strong><?= e($adminName) ?></strong><span>Administrator</span></div>
    <a class="logout" href="../logout.php"><i data-lucide="log-out"></i>Sign out</a>
</aside>
 
<main>
    <header>
        <button id="menu" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><i data-lucide="menu"></i></button>
        <div class="title">
            <p>Administration / Dashboard</p>
            <h1>Admin Control Center</h1>
            <p><?= $greeting ?>, <?= e($adminName) ?>. <?= $todayCount ?> <?= $todayCount === 1 ? 'appointment' : 'appointments' ?> today, <?= $queue['WAITING'] ?> waiting in the queue.</p>
            <div class="actions">
                <?php foreach (['patients' => 'Patients', 'appointments' => 'Appointments', 'queue' => 'Queue', 'doctor_account' => 'Doctor accounts'] as $file => $label):
                    if ($file === 'appointments' || file_exists(__DIR__ . "/../$file.php")): ?>
                    <a href="<?= $file === 'appointments' ? '' : '../' ?><?= $file ?>.php"><?= $label ?></a>
                <?php endif; endforeach; ?>
            </div>
        </div>
        <span class="chip"><?= e(date('D, d M Y')) ?> · <time id="clock"></time></span>
        <span class="chip online">Database connected</span>
        <a class="chip" href="#notifications" aria-label="<?= $noteCount ?> alerts"><i data-lucide="bell"></i><em><?= $noteCount ?></em></a>
        <button id="print" class="chip" type="button"><i data-lucide="printer"></i>Print</button>
        <button id="theme" class="chip" type="button"><i data-lucide="moon"></i>Theme</button>
        <details class="account">
            <summary aria-label="Open profile menu"><img class="avatar" src="<?= e($avatar) ?>" alt=""></summary>
            <div class="card">
                <img class="avatar big" src="<?= e($avatar) ?>" alt="Your profile photo">
                <form method="post" enctype="multipart/form-data">
                    <?= token() ?>
                    <label class="upload">Change photo
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()" hidden>
                    </label>
                </form>
                <strong><?= e($adminName) ?></strong>
                <p>Role: Administrator</p>
                <p>Member since: <?= e(!empty($me['created_at']) ? date('d M Y', strtotime($me['created_at'])) : 'Not recorded') ?></p>
                <a href="../change_password.php">Change password</a>
                <a href="../logout.php">Sign out</a>
            </div>
        </details>
    </header>
 
    <?php if ($flash): ?><p class="card flash" role="status"><?= e($flash) ?></p><?php endif; ?>
 
    <section class="stats">
        <?php foreach ($stats as $label => [$value, $icon, $color]): ?>
        <article class="card stat">
            <i data-lucide="<?= $icon ?>" class="<?= $color ?>"></i>
            <strong><?= number_format($value) ?></strong>
            <span><?= e($label) ?></span>
        </article>
        <?php endforeach; ?>
    </section>
 
    <section class="grid">
        <article class="card"><h2>Completion rate</h2>
            <div class="ring" style="--p:<?= $rate ?>"><strong><?= $rate ?>%</strong></div>
            <p class="empty">Completed out of appointments not cancelled</p></article>
        <article class="card"><h2>Patients by gender</h2><div class="chart"><canvas id="genders"></canvas></div></article>
        <article class="card"><h2>Appointments by department</h2><div class="chart"><canvas id="byDepartment"></canvas></div></article>
    </section>
 
    <div class="range">Trend period
        <button data-days="7">7 days</button>
        <button data-days="30" class="on">30 days</button>
    </div>
    <section class="grid">
        <article class="card wide"><h2>Appointments by visit date</h2><div class="chart"><canvas id="trend"></canvas></div></article>
        <article class="card"><h2>Appointment status</h2><div class="chart"><canvas id="status"></canvas></div></article>
        <article class="card wide"><h2>New patient registrations</h2>
            <?php if ($registrations !== null): ?><div class="chart"><canvas id="registrations"></canvas></div>
            <?php else: ?><p class="empty">Run dashboard_migration.sql to start recording registration dates.</p><?php endif; ?>
        </article>
        <article class="card"><h2>Today's queue</h2><div class="chart"><canvas id="queue"></canvas></div></article>
        <article class="card full"><h2>Doctors per department</h2><div class="chart"><canvas id="departments"></canvas></div></article>
    </section>
 
    <section class="grid">
        <article class="card"><h2>Waiting for approval</h2>
            <ul>
            <?php foreach ($pending as $a): ?>
                <li><?= e($a['patient']) ?><small><?= e($a['doctor']) ?>, <?= e($a['visit_date']) ?> <?= e(substr($a['visit_time'], 0, 5)) ?></small>
                    <form method="post" class="actions">
                        <?= token() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button name="decision" value="APPROVED" class="approved">Approve</button>
                        <button name="decision" value="CANCELLED" class="cancelled" onclick="return confirm('Cancel this appointment?')">Cancel</button>
                    </form>
                </li>
            <?php endforeach; ?>
            </ul>
            <?php if (!$pending): ?><p class="empty">No upcoming requests to approve.</p><?php endif; ?>
        </article>
        <article class="card"><h2>Today's schedule</h2>
            <ul>
            <?php foreach ($schedule as $a): ?>
                <li><?= e(substr($a['visit_time'], 0, 5)) ?> · <?= e($a['patient']) ?><small><?= e($a['doctor']) ?></small></li>
            <?php endforeach; ?>
            </ul>
            <?php if (!$schedule): ?><p class="empty">No visits scheduled today.</p><?php endif; ?>
        </article>
        <article class="card"><h2>Busiest doctors</h2>
            <ul>
            <?php foreach ($workload as $w): ?>
                <li><?= e($w['full_name']) ?><small><?= (int) $w['total'] ?> appointments</small>
                    <progress max="<?= (int) $workload[0]['total'] ?>" value="<?= (int) $w['total'] ?>"></progress></li>
            <?php endforeach; ?>
            </ul>
            <?php if (!$workload): ?><p class="empty">No appointments yet.</p><?php endif; ?>
        </article>
    </section>
 
    <section class="card">
        <div class="head"><h2>Recent appointments</h2>
            <input id="filter" type="search" placeholder="Filter these appointments" aria-label="Filter recent appointments">
            <select id="state" aria-label="Filter by status"><option value="">All statuses</option><option>Pending</option><option>Approved</option><option>Completed</option><option>Cancelled</option></select>
            <button id="export" type="button">Export CSV</button>
        </div>
        <div class="scroll"><table>
            <thead><tr><th>ID</th><th>Patient</th><th>Doctor</th><th>Department</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $a): ?>
                <tr>
                    <td>#<?= (int) $a['id'] ?></td><td><?= e($a['patient']) ?></td><td><?= e($a['doctor']) ?></td>
                    <td><?= e($a['department']) ?></td><td><?= e($a['visit_date']) ?></td><td><?= e(substr($a['visit_time'], 0, 5)) ?></td>
                    <td><span class="badge <?= e(strtolower($a['status'])) ?>"><?= e(ucfirst(strtolower($a['status']))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="7" class="empty">No appointments yet.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
 
    <section class="grid two">
        <article class="card" id="activity"><h2>Recent activity</h2>
            <ul>
            <?php foreach ($activities ?? [] as $log): ?>
                <li><?= e($log['action']) ?><small><?= e($log['created_at']) ?></small></li>
            <?php endforeach; ?>
            </ul>
            <?php if (!$activities): ?><p class="empty"><?= $activities === null ? 'Run dashboard_migration.sql to enable the activity log.' : 'No activity recorded yet.' ?></p><?php endif; ?>
        </article>
        <article class="card" id="notifications"><h2>Notifications</h2>
            <ul><?php foreach ($notes as $note): ?><li><?= e($note) ?></li><?php endforeach; ?></ul>
        </article>
    </section>
</main>
 
<script type="application/json" id="chart-data"><?= json_encode([
    'trend' => $trend,
    'registrations' => $registrations,
    'status' => $appt,
    'queue' => $queue,
    'departments' => array_column($departments, 'total', 'name'),
    'genders' => $genders,
    'byDepartment' => $byDepartment,
], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset('chart.umd.js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js') ?>"></script>
<script src="<?= asset('lucide.min.js', 'https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js') ?>"></script>
<script src="../js/admin.js?v=<?= filemtime(__DIR__ . '/../js/admin.js') ?>"></script>
</body>
</html>
 