<?php
require 'includes/app.php';
 
$error = '';
$username = '';
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $key = strtolower(substr($username, 0, 50));
 
    // Check whether the username is temporarily locked
    $locked = rows(
        'SELECT 1 FROM login_attempts
         WHERE username = ? AND locked_until > NOW()',
        [$key]
    );
 
    // Find the account
    $user = $locked ? [] : rows(
        'SELECT id, username, password_hash, role
         FROM users
         WHERE username = ?',
        [$username]
    );
 
    if ($locked) {
 
        $error = 'Too many failed attempts. Please wait 5 minutes and try again.';
 
    } elseif ($user && password_verify($password, $user[0]['password_hash'])) {
 
        // Clear failed attempts after successful login
        $pdo->prepare(
            'DELETE FROM login_attempts WHERE username = ?'
        )->execute([$key]);
 
        // Regenerate session ID for security
        session_regenerate_id(true);
 
        $_SESSION['user_id'] = (int) $user[0]['id'];
        $_SESSION['username'] = $user[0]['username'];
        $_SESSION['role'] = $user[0]['role'];
        $_SESSION['last_seen'] = time();
 
        // Redirect according to user role
        switch ($user[0]['role']) {
 
            case 'admin':
                header('Location: admin/dashboard.php');
                exit;
 
            case 'patient':
                header('Location: patient_dashboard.php');
                exit;
 
            case 'receptionist':
            case 'doctor':
                header('Location: index.php');
                exit;
 
            default:
                // Clear the session, but keep a valid CSRF token for the next try
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['token'] = bin2hex(random_bytes(32));
                $error = 'Invalid user role.';
        }
 
    } else {
 
        // Count failed attempts
        $pdo->prepare(
            'INSERT INTO login_attempts (username, attempts)
             VALUES (?, 1)
             ON DUPLICATE KEY UPDATE
                attempts = IF(locked_until <= NOW(), 1, attempts + 1),
                locked_until = IF(
                    attempts >= 5,
                    NOW() + INTERVAL 5 MINUTE,
                    NULL
                )'
        )->execute([$key]);
 
        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MEDICARE | Sign in</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="css/login.css">
    <script src="js/login.js" defer></script>
</head>
<body>
<main class="login-page">
 
    <section class="hero" aria-label="About MEDICARE">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true"></span>
            <span><strong>MEDICARE</strong><small>Hospital Management System</small></span>
        </div>
 
        <div class="hero-content">
            <h2>Better Care.<br>Smarter Healthcare.</h2>
            <svg class="pulse" viewBox="0 0 320 40" aria-hidden="true">
                <path pathLength="1" d="M0 22H96l10-9 10 9h18l9-19 13 35 10-16h20q12-16 24 0h110"/>
            </svg>
            <p>Connecting patients, doctors and hospital staff in Ethiopia through one clear, organised system.</p>
            <ul class="cards">
                <li><b>Appointments</b><span>Bookings and queues in one place</span></li>
                <li><b>Medical records</b><span>Access based on your role</span></li>
                <li><b>Patient care</b><span>Profiles and notifications</span></li>
            </ul>
        </div>
 
        <p class="hero-footer">Your health, our priority.</p>
    </section>
 
    <section class="panel">
        <div class="panel-inner">
 
            <p class="clock" id="clock" hidden></p>
 
            <div class="card">
            <header class="heading">
                <h1>Welcome back</h1>
                <p>Sign in to your MEDICARE account.</p>
            </header>
 
            <?php if ($error): ?>
                <div class="alert" id="loginError" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
 
            <form method="POST" action="login.php" id="loginForm" data-error="<?= $error ? '1' : '0' ?>">
                <?= token() ?>
 
                <div class="field">
                    <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 5-7 8-7s7 2 8 7"/></svg>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>"
                           placeholder=" " maxlength="50" autocomplete="username"
                           autocapitalize="none" spellcheck="false" required>
                    <label for="username">Username</label>
                </div>
 
                <div class="field has-toggle">
                    <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    <input type="password" id="password" name="password" placeholder=" "
                           autocomplete="current-password" aria-describedby="capsWarning" required>
                    <label for="password">Password</label>
                    <button type="button" class="toggle" id="togglePassword"
                            aria-label="Show password" aria-pressed="false" aria-controls="password" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M4 4l16 16"/></svg>
                    </button>
                </div>
 
                <p class="caps" id="capsWarning" role="status"></p>
 
                <button type="submit" class="submit" id="submitButton">
                    <span class="spinner" aria-hidden="true"></span>
                    <span id="submitText">Sign in</span>
                </button>
            </form>
 
            <p class="security">Accounts are temporarily locked after repeated failed sign-in attempts.</p>
 
            <div class="help">
                <strong>Need help signing in?</strong>
                <p>Contact your hospital administrator.</p>
            </div>
 
            </div>
 
            <footer>&copy; <?= date('Y') ?> MEDICARE Hospital Management System</footer>
        </div>
    </section>
 
</main>
</body>
</html>
 