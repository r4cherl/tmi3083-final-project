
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
            background: #f5f3ef;
            color: #333;
        }

        .container {
            max-width: 480px;
            margin: 30px auto;
            padding: 30px;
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
            margin: 15px 0 6px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        button {
            width: 100%;
            margin-top: 24px;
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

        .errors {
            padding: 12px 15px;
            background: #ffe8e8;
            color: #a00000;
            border-radius: 6px;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        a {
            color: #8a593b;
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
