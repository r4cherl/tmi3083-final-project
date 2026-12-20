<?php

require __DIR__ . '/core.php';

$error = '';
$email = '';

// 1. Only check the password after the user clicks Log in.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'];

    // 2. Count recent mistakes from this email and device address.
    $sql = "
        SELECT COUNT(*)
        FROM login_attempts
        WHERE ip_address = ?
          AND email = ?
          AND success = 0
          AND attempted_at > NOW() - INTERVAL 10 MINUTE
    ";

    $failedAttempts = runQuery($sql, [$ip, $email])->fetchColumn();

    if ($failedAttempts >= 5) {
        $error = 'Too many attempts. Try again in 10 minutes.';
    } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } else {
        // 3. Members and suspended accounts cannot open the admin pages.
        $sql = "
            SELECT user_id, password_hash
            FROM users
            WHERE email = ?
              AND role = 'admin'
              AND status = 'active'
        ";

        $admin = runQuery($sql, [$email])->fetch();

        $success = $admin && password_verify($password, $admin['password_hash']);

        // 4. Record the result without saving the password.
        $sql = "
            INSERT INTO login_attempts (
                email,
                ip_address,
                success
            )
            VALUES (?, ?, ?)
        ";

        runQuery($sql, [$email, $ip, (int) $success]);

        if ($success) {
            session_regenerate_id(true);

            $_SESSION = [
                'id'   => $admin['user_id'],
                'seen' => time(),
                'csrf' => bin2hex(random_bytes(32))
            ];

            logActivity('Login', 'Administrator', 'Signed in');
            redirectTo('dashboard.php');
        }

        $error = 'Check your email and password or contact the administrator.';
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login · FusionConnect</title>
    <link rel="stylesheet" href="login.css">
</head>

<body class="login">
    <form method="post" class="panel">
        <div class="brand">
            <img src="logo.svg" alt="">
            FusionConnect
        </div>

        <small>Wazzaabi · Bintulu</small>

        <h1>Admin login</h1>
        <?= formToken() ?>

        <label>
            Email
            <input
                type="email"
                name="email"
                value="<?= escape($email) ?>"
                autocomplete="username"
                maxlength="150"
                required
            >
        </label>

        <label>
            Password
            <input
                type="password"
                name="password"
                autocomplete="current-password"
                required
            >
        </label>

        <?php if ($error): ?>
            <p role="alert"><?= escape($error) ?></p>
        <?php endif; ?>

        <button class="primary">Log in</button>
    </form>
</body>
</html>
