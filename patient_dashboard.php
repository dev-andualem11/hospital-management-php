<?php
require 'includes/app.php';

auth(['patient']);

date_default_timezone_set('Africa/Addis_Ababa');

// Get the patient linked to the logged-in account.
$me = rows(
    'SELECT id, full_name FROM patients WHERE user_id = ?',
    [(int)($_SESSION['user_id'] ?? 0)]
);

if (!$me) {
    exit('Your account is not linked to a patient record. Please contact the hospital administrator.');
}

$patientId = (int)$me[0]['id'];
$patientName = $me[0]['full_name'];
$firstName = explode(' ', trim($patientName))[0];

// Appointment statistics.
$stats = rows(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'PENDING') AS pending,
        SUM(status = 'APPROVED') AS approved,
        SUM(status = 'COMPLETED') AS completed
     FROM appointments
     WHERE patient_id = ?",
    [$patientId]
)[0];

// Next upcoming appointment.
$upcoming = rows(
    "SELECT
        a.visit_date,
        a.visit_time,
        a.reason,
        a.status,
        d.full_name AS doctor,
        dep.name AS department
     FROM appointments a
     JOIN doctors d ON d.id = a.doctor_id
     JOIN departments dep ON dep.id = d.department_id
     WHERE a.patient_id = ?
       AND a.visit_date >= CURDATE()
       AND a.status IN ('PENDING', 'APPROVED')
     ORDER BY a.visit_date ASC, a.visit_time ASC
     LIMIT 1",
    [$patientId]
);

// Today's queue information.
$queue = rows(
    "SELECT
        q.number,
        q.status,
        dep.name AS department,
        (
            SELECT MAX(q2.number)
            FROM queue_entries q2
            WHERE q2.department_id = q.department_id
              AND q2.queue_date = q.queue_date
              AND q2.status = 'SERVING'
        ) AS serving_number
     FROM queue_entries q
     JOIN departments dep ON dep.id = q.department_id
     WHERE q.patient_id = ?
       AND q.queue_date = CURDATE()
     ORDER BY q.id DESC
     LIMIT 1",
    [$patientId]
);

// Five most recent appointments.
$recentAppointments = rows(
    "SELECT
        a.visit_date,
        a.visit_time,
        a.status,
        a.reason,
        d.full_name AS doctor,
        dep.name AS department
     FROM appointments a
     JOIN doctors d ON d.id = a.doctor_id
     JOIN departments dep ON dep.id = d.department_id
     WHERE a.patient_id = ?
     ORDER BY a.visit_date DESC, a.visit_time DESC
     LIMIT 5",
    [$patientId]
);

// Number of medical records.
$recordCount = rows(
    'SELECT COUNT(*) AS total
     FROM medical_records
     WHERE patient_id = ?',
    [$patientId]
)[0]['total'];

$stats['total'] = (int)($stats['total'] ?? 0);
$stats['pending'] = (int)($stats['pending'] ?? 0);
$stats['approved'] = (int)($stats['approved'] ?? 0);
$stats['completed'] = (int)($stats['completed'] ?? 0);

top('Patient Dashboard', 'patient');
?>

<div class="patient-dashboard">

    <!-- Welcome section -->
    <section class="welcome-banner">
        <div class="welcome-content">
            <span class="welcome-label">PATIENT PORTAL</span>
            <h2>Welcome back, <?= e($firstName) ?>!</h2>
            <p>
                Manage your appointments, follow your queue,
                and stay updated with your healthcare.
            </p>

            <a href="my_appointments.php" class="welcome-button">
                Book an Appointment <span>→</span>
            </a>
        </div>

        <div class="welcome-decoration" aria-hidden="true">
            <div class="welcome-circle">
                <span>+</span>
            </div>
        </div>
    </section>

    <!-- Statistics -->
    <section class="dashboard-section">
        <div class="section-heading">
            <div>
                <h2>Overview</h2>
                <p>Your appointment activity at a glance.</p>
            </div>
            <span class="today-date"><?= date('D, d M Y') ?></span>
        </div>

        <div class="stats-grid">

            <article class="stat-card stat-blue">
                <div class="stat-top">
                    <span class="stat-icon">▤</span>
                    <span class="stat-caption">All time</span>
                </div>
                <p class="stat-number"><?= $stats['total'] ?></p>
                <h3>Total Appointments</h3>
            </article>

            <article class="stat-card stat-orange">
                <div class="stat-top">
                    <span class="stat-icon">◷</span>
                    <span class="stat-caption">Awaiting review</span>
                </div>
                <p class="stat-number"><?= $stats['pending'] ?></p>
                <h3>Pending</h3>
            </article>

            <article class="stat-card stat-green">
                <div class="stat-top">
                    <span class="stat-icon">✓</span>
                    <span class="stat-caption">Confirmed</span>
                </div>
                <p class="stat-number"><?= $stats['approved'] ?></p>
                <h3>Approved</h3>
            </article>

            <article class="stat-card stat-purple">
                <div class="stat-top">
                    <span class="stat-icon">▣</span>
                    <span class="stat-caption">Finished visits</span>
                </div>
                <p class="stat-number"><?= (int)$recordCount ?></p>
                <h3>Medical Records</h3>
            </article>

        </div>
    </section>

    <!-- Main dashboard cards -->
    <section class="dashboard-main-grid">

        <!-- Upcoming appointment -->
        <article class="dashboard-card upcoming-card">
            <div class="card-heading">
                <div>
                    <h2>Upcoming Appointment</h2>
                    <p>Your next scheduled hospital visit.</p>
                </div>
                <span class="heading-icon">▤</span>
            </div>

            <?php if ($upcoming): ?>
                <?php $appointment = $upcoming[0]; ?>

                <div class="appointment-doctor">
                    <div class="doctor-avatar">
                        <?= e(strtoupper(substr($appointment['doctor'], 0, 1))) ?>
                    </div>
                    <div>
                        <h3>Dr. <?= e($appointment['doctor']) ?></h3>
                        <p><?= e($appointment['department']) ?></p>
                    </div>
                </div>

                <div class="appointment-details">
                    <div>
                        <span>Date</span>
                        <strong><?= e(date('d M Y', strtotime($appointment['visit_date']))) ?></strong>
                    </div>

                    <div>
                        <span>Time</span>
                        <strong><?= e(date('h:i A', strtotime($appointment['visit_time']))) ?></strong>
                    </div>
                </div>

                <div class="appointment-reason">
                    <span>Reason for visit</span>
                    <p><?= e($appointment['reason']) ?></p>
                </div>

                <div class="appointment-footer">
                    <span class="status-badge status-<?= strtolower(e($appointment['status'])) ?>">
                        <?= e($appointment['status']) ?>
                    </span>
                    <a href="my_appointments.php">View details →</a>
                </div>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">▤</div>
                    <h3>No upcoming appointments</h3>
                    <p>You don't have a scheduled appointment yet.</p>
                    <a href="my_appointments.php" class="primary-button">
                        Book an Appointment
                    </a>
                </div>
            <?php endif; ?>
        </article>

        <!-- Today's queue -->
        <article class="dashboard-card queue-card">
            <div class="card-heading">
                <div>
                    <h2>Today's Queue</h2>
                    <p>Your hospital queue information.</p>
                </div>
                <span class="heading-icon">☷</span>
            </div>

            <?php if ($queue): ?>
                <?php $todayQueue = $queue[0]; ?>

                <div class="queue-number-box">
                    <span>Your queue number</span>
                    <strong>#<?= e($todayQueue['number']) ?></strong>
                    <small><?= e($todayQueue['department']) ?></small>
                </div>

                <div class="queue-information">
                    <div>
                        <span>Current serving number</span>
                        <strong>
                            <?= $todayQueue['serving_number'] !== null
                                ? '#' . e($todayQueue['serving_number'])
                                : 'Not serving yet' ?>
                        </strong>
                    </div>

                    <div>
                        <span>Your status</span>
                        <strong class="status-text">
                            <?= e($todayQueue['status']) ?>
                        </strong>
                    </div>
                </div>

                <a href="my_queue.php" class="queue-link">
                    View Queue Details →
                </a>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">☷</div>
                    <h3>No queue entry today</h3>
                    <p>You don't currently have a queue number for today.</p>
                </div>
            <?php endif; ?>
        </article>

    </section>

    <!-- Recent appointments -->
    <section class="dashboard-card recent-card">
        <div class="card-heading">
            <div>
                <h2>Recent Appointments</h2>
                <p>Your latest appointment activity.</p>
            </div>
            <a href="my_appointments.php" class="view-all-link">
                View all →
            </a>
        </div>

        <?php if ($recentAppointments): ?>
            <div class="table-responsive">
                <table class="patient-table">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($recentAppointments as $appointment): ?>
                            <tr>
                                <td class="doctor-table-cell">
                                    <div class="small-doctor-avatar">
                                        <?= e(strtoupper(substr($appointment['doctor'], 0, 1))) ?>
                                    </div>
                                    Dr. <?= e($appointment['doctor']) ?>
                                </td>

                                <td><?= e($appointment['department']) ?></td>

                                <td>
                                    <?= e(date('d M Y', strtotime($appointment['visit_date']))) ?>
                                </td>

                                <td>
                                    <?= e(date('h:i A', strtotime($appointment['visit_time']))) ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?= strtolower(e($appointment['status'])) ?>">
                                        <?= e($appointment['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state compact-empty">
                <h3>No appointment history</h3>
                <p>Your appointments will appear here.</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Quick actions -->
    <section class="dashboard-section">
        <div class="section-heading">
            <div>
                <h2>Quick Actions</h2>
                <p>Access your important patient services.</p>
            </div>
        </div>

        <div class="quick-actions-grid">
            <a href="my_appointments.php" class="quick-action">
                <span class="quick-action-icon blue-icon">＋</span>
                <span>
                    <strong>Book Appointment</strong>
                    <small>Schedule a doctor visit</small>
                </span>
                <span class="action-arrow">→</span>
            </a>

            <a href="my_queue.php" class="quick-action">
                <span class="quick-action-icon orange-icon">☷</span>
                <span>
                    <strong>Check My Queue</strong>
                    <small>View your queue status</small>
                </span>
                <span class="action-arrow">→</span>
            </a>

            <a href="patient_records.php" class="quick-action">
                <span class="quick-action-icon purple-icon">▤</span>
                <span>
                    <strong>Medical Records</strong>
                    <small>View your medical history</small>
                </span>
                <span class="action-arrow">→</span>
            </a>

            <a href="patient_profile.php" class="quick-action">
                <span class="quick-action-icon green-icon">♙</span>
                <span>
                    <strong>My Profile</strong>
                    <small>View your personal details</small>
                </span>
                <span class="action-arrow">→</span>
            </a>
        </div>
    </section>

</div>

<?php bottom('patient'); ?>
