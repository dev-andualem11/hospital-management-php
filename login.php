<?php
require 'includes/app.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Find the account
    $user = rows(
        'SELECT id, username, password_hash, role
         FROM users
         WHERE username = ?',
        [$username]
    );

    // Verify login credentials
    if ($user && password_verify($password, $user[0]['password_hash'])) {

        // Regenerate session ID for security
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int)$user[0]['id'];
        $_SESSION['username'] = $user[0]['username'];
        $_SESSION['role'] = $user[0]['role'];

        // Redirect according to account role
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
                session_unset();
                session_destroy();
                $error = 'Invalid user role.';
        }

    } else {
        $error = 'Incorrect username or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MEDICARE | Login</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <main class="login-container">

        <h1>MEDICARE</h1>
        <h2>Hospital Management System</h2>

        <p>Sign in to access your account.</p>

        <?php if ($error): ?>
            <p class="login-error">
                <?= e($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <?= token() ?>

            <div>
                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter your username"
                    maxlength="50"
                    autocomplete="username"
                    required
                >
            </div>

            <div>
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit">Sign In</button>

        </form>

    </main>

</body>
</html>
