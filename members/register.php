<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/db.php';

$errors = [];
$fullName = '';
$email = '';
$phone = '';
$gender = '';
$birthday = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    // Get and clean form inputs
    $fullName = clean_text($_POST['full_name'] ?? '');
    $email = strtolower(clean_text($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $phone = clean_text($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $birthday = $_POST['birthday'] ?? '';

    // Validate full name
    $nameError = validate_full_name($fullName);
    if ($nameError) {
        $errors[] = $nameError;
    }

    // Validate email
    $emailError = validate_email_address($email);
    if ($emailError) {
        $errors[] = $emailError;
    }

    // Validate password
    $passwordError = validate_password($password);
    if ($passwordError) {
        $errors[] = $passwordError;
    }

    // Confirm password
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // Validate phone
    if ($phone !== '' &&
        (!preg_match('/^[0-9+\-\s()]+$/', $phone) ||
         strlen($phone) > 20)) {
        $errors[] = 'Please enter a valid phone number.';
    }

    // Validate gender
    if ($gender !== '' && !in_array($gender, ['male', 'female'], true)) {
        $errors[] = 'Invalid gender selection.';
    }

    // Validate birthday
    if ($birthday !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $birthday);

        if (!$date || $date->format('Y-m-d') !== $birthday ||
            $date > new DateTime('today')) {
            $errors[] = 'Please enter a valid birthday.';
        }
    }

    // Check duplicate email and register customer
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "SELECT user_id FROM users WHERE email = ?"
            );
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $errors[] = 'This email is already registered.';
            } else {

                $passwordHash = hash_password($password);

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (full_name, email, password_hash, phone,
                     gender, birthday)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $fullName,
                    $email,
                    $passwordHash,
                    $phone !== '' ? $phone : null,
                    $gender !== '' ? $gender : null,
                    $birthday !== '' ? $birthday : null
                ]);

                header('Location: login.php?registered=1');
                exit;
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());

            if ($e->getCode() === '23000') {
                $errors[] = 'This email is already registered.';
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Registration | Fusion by Wazzaabi</title>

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
            min-height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 480px;
            margin: 30px auto;
            padding: 32px;
            background: #FFFFFF;
            border: 1px solid #E2E8DF;
            border-radius: 18px;
            box-shadow: 0 8px 25px rgba(0, 63, 58, 0.08);
        }

        h1 {
            text-align: center;
            margin: 0 0 8px;
            color: #003E39;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 30px;
        }

        .subtitle {
            text-align: center;
            color: #707A73;
            margin: 0 0 25px;
            line-height: 1.5;
            font-size: 14px;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            font-weight: bold;
            color: #003E39;
            font-size: 14px;
        }

        input, select {
            display: block;
            width: 100%;
            padding: 13px;
            border: 1px solid #DCE5D9;
            border-radius: 9px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            background: #FFFFFF;
            color: #1B1E1C;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        input::placeholder {
            color: #A0A8A1;
        }

        input:focus, select:focus {
            border-color: #7FA842;
            box-shadow: 0 0 0 3px rgba(127, 168, 66, 0.15);
        }

        button {
            display: block;
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: none;
            border-radius: 999px;
            background: #003E39;
            color: #FFFFFF;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }

        button:hover {
            background: #002F2B;
            transform: translateY(-1px);
        }

        button:active {
            transform: scale(0.98);
        }

        .errors {
            padding: 13px 15px;
            margin-bottom: 18px;
            background: #FFF2ED;
            color: #A43E34;
            border: 1px solid #F0D5CE;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.5;
        }

        .login-link {
            text-align: center;
            margin-top: 22px;
            color: #707A73;
            font-size: 14px;
            line-height: 1.5;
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
                padding: 25px 20px;
                margin: 20px auto;
                border-radius: 15px;
            }

            h1 {
                font-size: 26px;
            }

            input, select {
                font-size: 16px;
            }
        }
    </style>


</head>

<body>

<div class="container">

    <h1>Create Account</h1>
    <p class="subtitle">Join Fusion by Wazzaabi</p>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php">

        <input type="hidden" name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <label>Full Name</label>
        <input type="text" name="full_name"
               maxlength="100" required
               value="<?= e($fullName) ?>"
               placeholder="Enter your full name">

        <label>Email Address</label>
        <input type="email" name="email"
               maxlength="150" required
               value="<?= e($email) ?>"
               placeholder="Enter your email">

        <label>Password</label>
        <input type="password" name="password"
               required placeholder="Create a password">

        <label>Confirm Password</label>
        <input type="password" name="confirm_password"
               required placeholder="Confirm your password">

        <label>Phone Number</label>
        <input type="tel" name="phone"
               maxlength="20"
               value="<?= e($phone) ?>"
               placeholder="Enter your phone number">

        <label>Gender</label>
        <select name="gender">
            <option value="">Prefer not to specify</option>
            <option value="male" <?= $gender === 'male' ? 'selected' : '' ?>>
                Male
            </option>
            <option value="female" <?= $gender === 'female' ? 'selected' : '' ?>>
                Female
            </option>
        </select>

        <label>Birthday</label>
        <input type="date" name="birthday"
               max="<?= date('Y-m-d') ?>"
               value="<?= e($birthday) ?>">

        <button type="submit">Create Account</button>

    </form>

    <div class="login-link">
        Already have an account?
        <a href="login.php">Login here</a>
    </div>

</div>

</body>
</html>