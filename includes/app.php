<?php
// Shared helpers used by every module (committed by the team leader)
session_start();
require __DIR__ . '/../config/database.php';
$_SESSION['token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['token'], $_POST['token'] ?? '')) exit('Invalid request.');

function auth(array $roles) {
    if (empty($_SESSION['role'])) { header('Location: login.php'); exit; }
    if (!in_array($_SESSION['role'], $roles, true)) { http_response_code(403); exit('Access denied.'); }
}
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function token() { return '<input type="hidden" name="token" value="' . e($_SESSION['token']) . '">'; }
function done($page, $message) { $_SESSION['flash'] = $message; header("Location: $page"); exit; }
function rows($sql, $values = []) {
    global $pdo;
    $q = $pdo->prepare($sql);
    $q->execute($values);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}
function top($title, $css) {
    $flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . '</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/' . $css . '.css"></head><body><nav>';

    // Show only the links this role may open
    $role = $_SESSION['role'] ?? '';
    $menus = [
        'admin' => ['index' => 'Dashboard', 'patients' => 'Patients', 'patient_edit' => 'Edit patients', 'patient_account' => 'Patient accounts', 'doctor_account' => 'Doctor accounts',
            'doctors' => 'Doctors', 'departments' => 'Departments', 'appointments' => 'Appointments', 'queue' => 'Queue',
            'users' => 'Users', 'reports' => 'Reports', 'medical_records' => 'Records'],
        'receptionist' => ['index' => 'Dashboard', 'patients' => 'Patients', 'patient_edit' => 'Edit patients', 'appointments' => 'Appointments', 'queue' => 'Queue'],
        'doctor' => ['index' => 'Dashboard', 'medical_records' => 'Records'],
        'patient' => ['my_appointments' => 'My appointments'],
    ];
    $common = ['change_password' => 'Change password', 'logout' => 'Log out'];
    foreach (($menus[$role] ?? []) + $common as $file => $label) {
        if (file_exists(__DIR__ . "/../$file.php")) echo "<a href=\"$file.php\">$label</a> ";
    }

    echo '</nav><h1>' . e($title) . '</h1>';
    if ($flash) echo '<p class="flash">' . e($flash) . '</p>';
}
function bottom($js) { echo '<script src="js/' . $js . '.js"></script></body></html>'; }