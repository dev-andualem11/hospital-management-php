
<?php
require_once __DIR__ . '/../includes/app.php';
auth(['admin']);
date_default_timezone_set('Africa/Addis_Ababa');

$today = date('Y-m-d');

// Approve or cancel a pending appointment.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $new = $_POST['decision'] ?? '';
    $message = 'Nothing was changed.';

    if ($id && in_array($new, ['APPROVED', 'CANCELLED'], true)) {
        $q = $pdo->prepare(
            "UPDATE appointments SET status = ?
             WHERE id = ? AND status = 'PENDING'"
        );
        $q->execute([$new, $id]);

        if ($q->rowCount()) {
            $message = "Appointment #$id " . strtolower($new) . '.';
        }
    }

    done('dashboard.php', $message);
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$start = date('Y-m-d', strtotime('-29 days'));

function dashboardCount($sql, $values = []) {
    return (int) array_values(rows($sql, $values)[0])[0];
}

function hasColumn($table, $column) {
    return (bool) rows(
        "SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME = ? AND COLUMN_NAME = ?",
        [$table, $column]
    );
}

function statusCounts($sql, $keys, $values = []) {
    $out = array_fill_keys($keys, 0);

    foreach (rows($sql, $values) as $r) {
        $out[$r['status']] = (int) $r['total'];
    }

    return $out;
}

function daily($sql, $values, $start) {
    $found = array_column(rows($sql, $values), 'total', 'day');
    $out = [];

    for ($i = 0; $i < 30; $i++) {
        $day = date('Y-m-d', strtotime("$start +$i days"));
        $out[$day] = (int) ($found[$day] ?? 0);
    }

    return $out;
}

$appt = statusCounts(
    "SELECT status, COUNT(*) total
     FROM appointments GROUP BY status",
    ['PENDING', 'APPROVED', 'COMPLETED', 'CANCELLED']
);

$queue = statusCounts(
    "SELECT status, COUNT(*) total
     FROM queue_entries
     WHERE queue_date = ?
     GROUP BY status",
    ['WAITING', 'SERVING', 'COMPLETED', 'SKIPPED'],
    [$today]
);

$todayCount = dashboardCount(
    "SELECT COUNT(*) FROM appointments WHERE visit_date = ?",
    [$today]
);

// Dashboard statistics.
$stats = [
    'Patients' => [
        dashboardCount("SELECT COUNT(*) FROM patients"),
        'contact',
        'blue'
    ],
    'Doctors' => [
        dashboardCount("SELECT COUNT(*) FROM doctors"),
        'stethoscope',
        'green'
    ],
    'Departments' => [
        dashboardCount("SELECT COUNT(*) FROM departments"),
        'building-2',
        'blue'
    ],
    'User accounts' => [
        dashboardCount("SELECT COUNT(*) FROM users"),
        'users',
        'blue'
    ],
    'All appointments' => [
        array_sum($appt),
        'calendar-days',
        'blue'
    ],
    "Today's appointments" => [
        $todayCount,
        'calendar-check',
        'blue'
    ],
    'Pending' => [
        $appt['PENDING'],
        'clock',
        'amber'
    ],
    'Approved' => [
        $appt['APPROVED'],
        'user-check',
        'green'
    ],
    'Completed' => [
        $appt['COMPLETED'],
        'circle-check-big',
        'green'
    ],
    'Waiting in queue today' => [
        $queue['WAITING'],
        'hourglass',
        'amber'
    ],
];

$trend = daily(
    "SELECT visit_date day, COUNT(*) total
     FROM appointments
     WHERE visit_date BETWEEN ? AND ?
     GROUP BY visit_date",
    [$start, $today],
    $start
);

$registrations = hasColumn('patients', 'created_at')
    ? daily(
        "SELECT DATE(created_at) day, COUNT(*) total
         FROM patients
         WHERE created_at >= ?
         GROUP BY DATE(created_at)",
        [$start],
        $start
    )
    : null;

$departments = rows(
    "SELECT dp.name, COUNT(d.id) total
     FROM departments dp
     LEFT JOIN doctors d ON d.department_id = dp.id
     GROUP BY dp.id, dp.name
     ORDER BY total DESC"
);

$recent = rows(
    "SELECT a.id, p.full_name patient,
            d.full_name doctor, dp.name department,
            a.visit_date, a.visit_time, a.status
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN doctors d ON d.id = a.doctor_id
     JOIN departments dp ON dp.id = d.department_id
     ORDER BY a.id DESC LIMIT 8"
);

$activities = hasColumn('activity_logs', 'action')
    ? rows(
        "SELECT action, created_at
         FROM activity_logs
         ORDER BY id DESC LIMIT 6"
    )
    : null;

$newUsers = rows(
    "SELECT username, role FROM users
     ORDER BY id DESC LIMIT 3"
);

$notes = [
    "{$appt['PENDING']} appointments waiting for approval",
    "$todayCount appointments scheduled today",
    "{$queue['WAITING']} patients waiting in the queue",
];

foreach ($newUsers as $u) {
    $notes[] = "Recent account: {$u['username']} ({$u['role']})";
}

$noteCount = count(
    array_filter([
        $appt['PENDING'],
        $todayCount,
        $queue['WAITING']
    ])
);

$adminName = $_SESSION['username'] ?? 'Administrator';

$visit = "
    SELECT a.id,
           p.full_name patient,
           d.full_name doctor,
           a.visit_date,
           a.visit_time,
           a.status
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors d ON d.id = a.doctor_id
";

$pending = rows(
    $visit . "
    WHERE a.status = 'PENDING'
    AND a.visit_date >= ?
    ORDER BY a.visit_date, a.visit_time
    LIMIT 5",
    [$today]
);

$schedule = rows(
    $visit . "
    WHERE a.visit_date = ?
    AND a.status <> 'CANCELLED'
    ORDER BY a.visit_time
    LIMIT 6",
    [$today]
);

$workload = rows(
    "SELECT d.full_name, COUNT(a.id) total
     FROM doctors d
     JOIN appointments a
        ON a.doctor_id = d.id
        AND a.status <> 'CANCELLED'
     GROUP BY d.id, d.full_name
     ORDER BY total DESC
     LIMIT 5"
);

$hour = (int) date('G');

$greeting = $hour < 12
    ? 'Good morning'
    : ($hour < 17 ? 'Good afternoon' : 'Good evening');

// Navigation links.
function navLink($file, $label, $icon) {
    $inner = '<i data-lucide="' . e($icon) . '"></i>' . e($label);

    // Appointments management is inside the admin folder.
    if ($file === 'appointments') {
        echo '<a href="appointments.php">' . $inner . '</a>';
        return;
    }

    // Other pages remain in the project root.
    if (file_exists(__DIR__ . "/../$file.php")) {
        echo '<a href="../' . e($file) . '.php">' . $inner . '</a>';
    } else {
        echo '<span class="soon">' . $inner . '<small>Soon</small></span>';
    }
}

// Prefer local JavaScript files so the dashboard works offline.
function asset($local, $cdn) {
    return e(
        file_exists(__DIR__ . "/../js/$local")
            ? "../js/$local"
            : $cdn
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin Control Center | Medicare</title>

    <link rel="stylesheet" href="../css/admin.css">
</head>

<body>

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <b>H+</b> Medicare
    </div>

    <nav>
        <a class="active" href="dashboard.php">
            <i data-lucide="layout-dashboard"></i>
            Dashboard
        </a>

        <?php
        navLink('index', 'Main dashboard', 'house');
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

        <a href="#activity">
            <i data-lucide="activity"></i>
            Activity logs
        </a>

        <a href="#notifications">
            <i data-lucide="bell"></i>
            Notifications
        </a>

        <?php
        navLink('settings', 'System settings', 'settings');
        navLink('change_password', 'Change password', 'key-round');
        ?>
    </nav>

    <div class="profile">
        <strong><?= e($adminName) ?></strong>
        <span>Administrator</span>
    </div>

    <a class="logout" href="../logout.php">
        <i data-lucide="log-out"></i>
        Sign out
    </a>

</aside>

<main>

    <header>

        <button id="menu"
                aria-label="Open menu"
                aria-controls="sidebar"
                aria-expanded="false">
            <i data-lucide="menu"></i>
        </button>

        <div class="title">
            <p>Administration / Dashboard</p>
            <h1>Admin Control Center</h1>
        </div>

        <span class="chip">
            <?= e(date('D, d M Y')) ?>
        </span>

        <span class="chip online">
            Database connected
        </span>

        <a class="chip"
           href="#notifications"
           aria-label="<?= $noteCount ?> alerts">
            <i data-lucide="bell"></i>
            <em><?= $noteCount ?></em>
        </a>

        <span class="chip">
            <?= e($adminName) ?>
        </span>

        <button id="theme" class="chip" type="button">
            <i data-lucide="moon"></i>
            Theme
        </button>

    </header>

    <?php if ($flash): ?>
        <p class="card flash" role="status">
            <?= e($flash) ?>
        </p>
    <?php endif; ?>

    <section class="hero">

        <div>

            <h2>
                <?= $greeting ?>, <?= e($adminName) ?>
            </h2>

            <p>
                <?= $todayCount ?> appointments today,
                <?= $queue['WAITING'] ?> waiting in the queue.
            </p>

            <div class="actions">

                <?php
                $quickLinks = [
                    'patients' => 'Patients',
                    'appointments' => 'Appointments',
                    'queue' => 'Queue',
                    'doctor_account' => 'Doctor accounts'
                ];

                foreach ($quickLinks as $file => $label):

                    if ($file === 'appointments'):
                ?>
                        <a href="appointments.php">
                            <?= e($label) ?>
                        </a>

                <?php
                    elseif (file_exists(__DIR__ . "/../$file.php")):
                ?>
                        <a href="../<?= e($file) ?>.php">
                            <?= e($label) ?>
                        </a>

                <?php
                    endif;
                endforeach;
                ?>

            </div>

        </div>

        <time id="clock"></time>

    </section>

    <section class="stats">

        <?php foreach ($stats as $label => [$value, $icon, $color]): ?>

            <article class="card stat">

                <i data-lucide="<?= e($icon) ?>"
                   class="<?= e($color) ?>"></i>

                <strong>
                    <?= number_format($value) ?>
                </strong>

                <span>
                    <?= e($label) ?>
                </span>

            </article>

        <?php endforeach; ?>

    </section>

    <div class="range">

        Trend period

        <button data-days="7">
            7 days
        </button>

        <button data-days="30" class="on">
            30 days
        </button>

    </div>

    <section class="grid">

        <article class="card wide">
            <h2>Appointments by visit date</h2>
            <div class="chart">
                <canvas id="trend"></canvas>
            </div>
        </article>

        <article class="card">
            <h2>Appointment status</h2>
            <div class="chart">
                <canvas id="status"></canvas>
            </div>
        </article>

        <article class="card wide">

            <h2>New patient registrations</h2>

            <?php if ($registrations !== null): ?>

                <div class="chart">
                    <canvas id="registrations"></canvas>
                </div>

            <?php else: ?>

                <p class="empty">
                    Run dashboard_migration.sql to start recording registration dates.
                </p>

            <?php endif; ?>

        </article>

        <article class="card">

            <h2>Today's queue</h2>

            <div class="chart">
                <canvas id="queue"></canvas>
            </div>

        </article>

        <article class="card full">

            <h2>Doctors per department</h2>

            <div class="chart">
                <canvas id="departments"></canvas>
            </div>

        </article>

    </section>

    <section class="grid">

        <article class="card">

            <h2>Waiting for approval</h2>

            <ul>

                <?php foreach ($pending as $a): ?>

                    <li>

                        <?= e($a['patient']) ?>

                        <small>
                            <?= e($a['doctor']) ?>,
                            <?= e($a['visit_date']) ?>
                            <?= e(substr($a['visit_time'], 0, 5)) ?>
                        </small>

                        <form method="post" class="actions">

                            <?= token() ?>

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int) $a['id'] ?>">

                            <button name="decision"
                                    value="APPROVED"
                                    class="approved">
                                Approve
                            </button>

                            <button name="decision"
                                    value="CANCELLED"
                                    class="cancelled"
                                    onclick="return confirm('Cancel this appointment?')">
                                Cancel
                            </button>

                        </form>

                    </li>

                <?php endforeach; ?>

            </ul>

            <?php if (!$pending): ?>

                <p class="empty">
                    No upcoming requests to approve.
                </p>

            <?php endif; ?>

        </article>

        <article class="card">

            <h2>Today's schedule</h2>

            <ul>

                <?php foreach ($schedule as $a): ?>

                    <li>

                        <?= e(substr($a['visit_time'], 0, 5)) ?>
                        · <?= e($a['patient']) ?>

                        <small>
                            <?= e($a['doctor']) ?>
                        </small>

                    </li>

                <?php endforeach; ?>

            </ul>

            <?php if (!$schedule): ?>

                <p class="empty">
                    No visits scheduled today.
                </p>

            <?php endif; ?>

        </article>

        <article class="card">

            <h2>Busiest doctors</h2>

            <ul>

                <?php foreach ($workload as $w): ?>

                    <li>

                        <?= e($w['full_name']) ?>

                        <small>
                            <?= (int) $w['total'] ?> appointments
                        </small>

                        <progress
                            max="<?= (int) $workload[0]['total'] ?>"
                            value="<?= (int) $w['total'] ?>">
                        </progress>

                    </li>

                <?php endforeach; ?>

            </ul>

            <?php if (!$workload): ?>

                <p class="empty">
                    No appointments yet.
                </p>

            <?php endif; ?>

        </article>

    </section>

    <section class="card">

        <div class="head">

            <h2>Recent appointments</h2>

            <input id="filter"
                   type="search"
                   placeholder="Filter these appointments"
                   aria-label="Filter recent appointments">

            <select id="state" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option>Pending</option>
                <option>Approved</option>
                <option>Completed</option>
                <option>Cancelled</option>
            </select>

            <button id="export" type="button">
                Export CSV
            </button>

        </div>

        <div class="scroll">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Department</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($recent as $a): ?>

                        <tr>

                            <td>
                                #<?= (int) $a['id'] ?>
                            </td>

                            <td>
                                <?= e($a['patient']) ?>
                            </td>

                            <td>
                                <?= e($a['doctor']) ?>
                            </td>

                            <td>
                                <?= e($a['department']) ?>
                            </td>

                            <td>
                                <?= e($a['visit_date']) ?>
                            </td>

                            <td>
                                <?= e(substr($a['visit_time'], 0, 5)) ?>
                            </td>

                            <td>
                                <span class="badge <?= e(strtolower($a['status'])) ?>">
                                    <?= e(ucfirst(strtolower($a['status']))) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$recent): ?>

                        <tr>
                            <td colspan="7" class="empty">
                                No appointments yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <section class="grid two">

        <article class="card" id="activity">

            <h2>Recent activity</h2>

            <ul>

                <?php foreach ($activities ?? [] as $log): ?>

                    <li>

                        <?= e($log['action']) ?>

                        <small>
                            <?= e($log['created_at']) ?>
                        </small>

                    </li>

                <?php endforeach; ?>

            </ul>

            <?php if (!$activities): ?>

                <p class="empty">

                    <?= $activities === null
                        ? 'Run dashboard_migration.sql to enable the activity log.'
                        : 'No activity recorded yet.' ?>

                </p>

            <?php endif; ?>

        </article>

        <article class="card" id="notifications">

            <h2>Notifications</h2>

            <ul>

                <?php foreach ($notes as $note): ?>

                    <li>
                        <?= e($note) ?>
                    </li>

                <?php endforeach; ?>

            </ul>

        </article>

    </section>

</main>

<script type="application/json" id="chart-data">
<?= json_encode([
    'trend' => $trend,
    'registrations' => $registrations,
    'status' => $appt,
    'queue' => $queue,
    'departments' => array_column($departments, 'total', 'name'),
], JSON_HEX_TAG | JSON_HEX_AMP) ?>
</script>

<script src="<?= asset(
    'chart.umd.js',
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js'
) ?>"></script>

<script src="<?= asset(
    'lucide.min.js',
    'https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js'
) ?>"></script>

<script src="../js/admin.js"></script>

</body>
</html>
