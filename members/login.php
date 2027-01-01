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
            background: #FAF7F2;
            color: #1B1E1C;
        }

        .container {
            max-width: 420px;
            margin: 70px auto;
            padding: 35px;
            background: #FFFFFF;
            border: 1px solid #E2E8DF;
            border-radius: 18px;
            box-shadow: 0 8px 25px rgba(0, 63, 58, 0.08);
        }

        h1 {
            text-align: center;
            margin-bottom: 8px;
            color: #003E39;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 30px;
        }

        .subtitle {
            text-align: center;
            color: #707A73;
            margin-bottom: 25px;
            line-height: 1.5;
            font-size: 14px;
        }

        label {
            display: block;
            margin: 18px 0 7px;
            font-weight: bold;
            color: #003E39;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #DCE5D9;
            border-radius: 9px;
            font-size: 14px;
            background: #FFFFFF;
            color: #1B1E1C;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        input:focus {
            border-color: #7FA842;
            box-shadow: 0 0 0 3px rgba(127, 168, 66, 0.15);
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: none;
            border-radius: 999px;
            background: #003E39;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }

        button:hover {
            background: #002F2B;
            transform: translateY(-1px);
        }

        .error {
            background: #FFF2ED;
            color: #A43E34;
            padding: 12px;
            border: 1px solid #F0D5CE;
            border-radius: 9px;
            margin-bottom: 15px;
            font-size: 13px;
            line-height: 1.5;
        }

        .success {
            background: #E8F1DF;
            color: #285B35;
            padding: 12px;
            border: 1px solid #D6E5C9;
            border-radius: 9px;
            margin-bottom: 15px;
            font-size: 13px;
            line-height: 1.5;
        }

        .register-link {
            text-align: center;
            margin-top: 22px;
            color: #707A73;
            font-size: 14px;
        }

        a {
            color: #356B4B;
            font-weight: bold;
            text-decoration: none;
        }

        a:hover {
            color: #7FA842;
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            body {
                padding: 15px 12px;
            }

            .container {
                margin: 35px auto;
                padding: 25px 20px;
            }

            h1 {
                font-size: 26px;
            }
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