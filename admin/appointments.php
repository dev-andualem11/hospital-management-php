<?php
require_once __DIR__ . '/../includes/app.php';
 
// Only administrators can access this page.
auth(['admin']);
 
$allowedStatuses = ['PENDING', 'APPROVED', 'COMPLETED', 'CANCELLED'];
$search = trim((string)($_GET['search'] ?? ''));
$status = strtoupper(trim((string)($_GET['status'] ?? '')));
 
// Handle appointment actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 
    $appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
 
    // action => [new status, statuses it may change from]
    $changes = [
        'approve'  => ['APPROVED', ['PENDING']],
        'cancel'   => ['CANCELLED', ['PENDING', 'APPROVED']],
        'complete' => ['COMPLETED', ['APPROVED']]
    ];
 
    $message = 'Nothing was changed. The appointment may already have been updated.';
 
    if ($appointmentId && isset($changes[$action])) {
        [$new, $from] = $changes[$action];
        $marks = implode(',', array_fill(0, count($from), '?'));
 
        try {
            $query = $pdo->prepare(
                "UPDATE appointments SET status = ? WHERE id = ? AND status IN ($marks)"
            );
            $query->execute([$new, $appointmentId, ...$from]);
 
            if ($query->rowCount()) {
                $message = "Appointment #$appointmentId " . strtolower($new) . '.';
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $message = 'Unable to update the appointment. Please try again.';
        }
    }
 
    // Redirect so a refresh does not resend the form, keeping the filters.
    done('appointments.php?' . http_build_query(['search' => $search, 'status' => $status]), $message);
}
 
$where = [];
$params = [];
 
if ($search !== '') {
    $where[] = '(p.full_name LIKE ? OR d.full_name LIKE ? OR a.reason LIKE ?)';
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term);
}
 
if (in_array($status, $allowedStatuses, true)) {
    $where[] = 'a.status = ?';
    $params[] = $status;
}
 
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
 
// Appointment statistics.
$stats = rows("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'PENDING') AS pending,
        SUM(status = 'APPROVED') AS approved,
        SUM(status = 'COMPLETED') AS completed,
        SUM(status = 'CANCELLED') AS cancelled
    FROM appointments
")[0];
 
// Fetch appointments.
$appointments = rows("
    SELECT a.id, a.visit_date, a.visit_time, a.reason, a.status,
           p.full_name AS patient_name, d.full_name AS doctor_name
    FROM appointments a
    INNER JOIN patients p ON a.patient_id = p.id
    INNER JOIN doctors d ON a.doctor_id = d.id
    $whereSQL
    ORDER BY a.visit_date DESC, a.visit_time DESC
", $params);
 
// Buttons shown for each status: action => label
$buttons = [
    'PENDING'  => ['approve' => 'Approve', 'cancel' => 'Cancel'],
    'APPROVED' => ['complete' => 'Complete', 'cancel' => 'Cancel']
];
 
top('Appointment Management', 'appointments');
?>
 
<p><a class="back" href="dashboard.php">Back to dashboard</a></p>
 
<div class="stats">
    <?php foreach ($stats as $label => $value): ?>
        <div class="panel">
            <span><?= e(ucfirst($label)) ?></span>
            <strong><?= (int)$value ?></strong>
        </div>
    <?php endforeach; ?>
</div>
 
<form method="get" class="panel line">
    <input type="text" name="search" placeholder="Search patient, doctor or reason" aria-label="Search appointments" value="<?= e($search) ?>">
    <select name="status" aria-label="Filter by status">
        <option value="">All statuses</option>
        <?php foreach ($allowedStatuses as $item): ?>
            <option value="<?= e($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= e(ucfirst(strtolower($item))) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Search</button>
    <a class="back" href="appointments.php">Reset</a>
</form>
 
<div class="panel scroll">
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Patient</th><th>Doctor</th><th>Date</th>
                <th>Time</th><th>Reason</th><th>Status</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$appointments): ?>
            <tr><td colspan="8">No appointments found.</td></tr>
        <?php endif; ?>
 
        <?php foreach ($appointments as $a): ?>
            <tr>
                <td>#<?= (int)$a['id'] ?></td>
                <td><?= e($a['patient_name']) ?></td>
                <td><?= e($a['doctor_name']) ?></td>
                <td><?= e(date('d M Y', strtotime($a['visit_date']))) ?></td>
                <td><?= e(date('h:i A', strtotime($a['visit_time']))) ?></td>
                <td><?= e($a['reason'] ?: 'Not provided') ?></td>
                <td><span class="status <?= e($a['status']) ?>"><?= e(ucfirst(strtolower($a['status']))) ?></span></td>
                <td class="acts">
                    <?php foreach ($buttons[$a['status']] ?? [] as $action => $label): ?>
                        <form method="post" <?= $action !== 'approve' ? 'data-confirm="' . e($label) . ' this appointment?"' : '' ?>>
                            <?= token() ?>
                            <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
                            <button name="action" value="<?= e($action) ?>" class="<?= $action === 'cancel' ? 'danger' : '' ?>"><?= e($label) ?></button>
                        </form>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
 
<?php bottom('departments'); ?>
 