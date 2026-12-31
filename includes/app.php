<?php

// Shared application functions

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Africa/Addis_Ababa');

// Generate CSRF token
$_SESSION['token'] ??= bin2hex(random_bytes(32));

// Validate POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['token'], $submittedToken)
    ) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page and try again.');
    }
}

// Get project root URL
function project_url() {

    $directory = str_replace(
        '\\',
        '/',
        dirname($_SERVER['SCRIPT_NAME'])
    );

    if (basename($directory) === 'admin') {
        $directory = dirname($directory);
    }

    return rtrim($directory, '/');
}

// Authentication and role authorization
function auth(array $roles) {

    if (empty($_SESSION['role'])) {

        header('Location: ' . project_url() . '/login.php');
        exit;
    }

    if (!in_array($_SESSION['role'], $roles, true)) {

        http_response_code(403);

        exit(
            '<h1>403 - Access Denied</h1>' .
            '<p>You do not have permission to access this page.</p>'
        );
    }
}

// Escape output
function e($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// CSRF hidden input
function token() {

    return '<input type="hidden" name="token" value="' .
        e($_SESSION['token']) .
        '">';
}

// Flash message and redirect
function done($page, $message) {

    $_SESSION['flash'] = $message;

    header('Location: ' . $page);
    exit;
}

// Database query helper
function rows($sql, $values = []) {

    global $pdo;

    $query = $pdo->prepare($sql);

    $query->execute($values);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}

// Shared page header and navigation
function top($title, $css = 'style') {

    $flash = $_SESSION['flash'] ?? '';

    unset($_SESSION['flash']);

    $base = project_url();

    $role = $_SESSION['role'] ?? '';

    // Navigation routes
    $menus = [

        'admin' => [
            'admin/dashboard.php' => 'Dashboard',
            'patients.php' => 'Patients',
            'patient_edit.php' => 'Edit Patients',
            'patient_account.php' => 'Patient Accounts',
            'doctor_account.php' => 'Doctor Accounts',
            'doctors.php' => 'Doctors',
            'departments.php' => 'Departments',
            'appointments.php' => 'Appointments',
            'queue.php' => 'Queue',
            'users.php' => 'Users',
            'reports.php' => 'Reports',
            'medical_records.php' => 'Medical Records'
        ],

        'receptionist' => [
            'index.php' => 'Dashboard',
            'patients.php' => 'Patients',
            'patient_edit.php' => 'Edit Patients',
            'appointments.php' => 'Appointments',
            'queue.php' => 'Queue'
        ],

        'doctor' => [
            'index.php' => 'Dashboard',
            'medical_records.php' => 'Medical Records'
        ],

        'patient' => [
            'patient_dashboard.php' => 'Dashboard',
            'my_appointments.php' => 'My Appointments',
            'my_queue.php' => 'My Queue',
            'patient_records.php' => 'Medical Records',
            'patient_profile.php' => 'My Profile',
            'patient_notifications.php' => 'Notifications'
        ]
    ];

    $common = [
        'change_password.php' => 'Change Password',
        'logout.php' => 'Log Out'
    ];

    echo '<!DOCTYPE html>';
    echo '<html lang="en">';

    echo '<head>';

    echo '<meta charset="UTF-8">';

    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';

    echo '<title>' . e($title) . ' | MEDICARE</title>';

    echo '<link rel="stylesheet" href="' .
        e($base) . '/css/style.css">';

    if ($css !== 'style') {

        echo '<link rel="stylesheet" href="' .
            e($base) . '/css/' . e($css) . '.css">';
    }

    echo '</head>';

    echo '<body>';

    // Navigation
    echo '<nav class="main-navigation">';

    echo '<div class="navigation-brand">MEDICARE</div>';

    echo '<div class="navigation-links">';

    foreach (($menus[$role] ?? []) + $common as $file => $label) {

        // Show only links whose destination exists
        $physicalPath = dirname(__DIR__) . DIRECTORY_SEPARATOR .
            str_replace('/', DIRECTORY_SEPARATOR, $file);

        if (is_file($physicalPath)) {

            echo '<a href="' . e($base . '/' . $file) . '">' .
                e($label) .
                '</a>';
        }
    }

    echo '</div>';

    echo '</nav>';

    echo '<main class="page-content">';

    echo '<h1>' . e($title) . '</h1>';

    if ($flash) {

        echo '<div class="flash">' .
            e($flash) .
            '</div>';
    }
}

// Shared page footer
function bottom($js = '') {

    if ($js !== '') {

        echo '<script src="' .
            e(project_url()) .
            '/js/' . e($js) . '.js"></script>';
    }

    echo '</main>';

    echo '</body>';

    echo '</html>';
}
