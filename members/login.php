
<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/db.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {

        try {
            $stmt = $pdo->prepare(
                "SELECT user_id, full_name, email, password_hash,
                        role, status
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !check_password(
                $password,
                $user['password_hash']
            )) {
                $error = 'Invalid email or password.';

            } elseif ($user['status'] !== 'active') {
                $error = 'Your account is suspended. Please contact the administrator.';

            } else {

                // Prevent session fixation
                session_regenerate_id(true);

                // Store authenticated user information
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['last_activity'] = time();

                // Generate a fresh CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Redirect based on user role
                if ($user['role'] === 'admin') {
                    header('Location: admin/');
                } else {
                    header('Location: dashboard.php');
                }

                exit;
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Unable to process login. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Member Login | Fusion by Wazzaabi</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f5f3ef;
            color: #333;
        }

        .container {
            max-width: 420px;
            margin: 70px auto;
            padding: 35px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        }

        h1 {
            text-align: center;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 18px 0 7px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: none;
            border-radius: 6px;
            background: #30251f;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #594336;
        }

        .error {
            background: #ffe8e8;
            color: #a00000;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .success {
            background: #e8f7ec;
            color: #176b35;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .register-link {
            text-align: center;
            margin-top: 22px;
        }

        a {
            color: #8a593b;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Welcome Back</h1>
    <p class="subtitle">Login to your Fusion member account</p>

    <?php if (isset($_GET['registered'])): ?>
        <div class="success">
            Registration successful! You can now log in.
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">

        <input type="hidden" name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <label>Email Address</label>
        <input
            type="email"
            name="email"
            maxlength="150"
            value="<?= e($email) ?>"
            placeholder="Enter your email"
            required
        >

        <label>Password</label>
        <input
            type="password"
            name="password"
            placeholder="Enter your password"
            required
        >

        <button type="submit">Login</button>

    </form>

    <div class="register-link">
        Don't have an account?
        <a href="register.php">Register here</a>
    </div>

</div>

</body>
</html>
