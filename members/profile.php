
<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/db.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'member') {
    http_response_code(403);
    exit('Access denied.');
}

$stmt = $pdo->prepare(
    "SELECT user_id, full_name, email, phone, gender, birthday
     FROM users
     WHERE user_id = ? AND role = 'member' AND status = 'active'
     LIMIT 1"
);

$stmt->execute([$_SESSION['user_id']]);
$member = $stmt->fetch();

if (!$member) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

$fullName = $member['full_name'];
$email = $member['email'];
$phone = $member['phone'] ?? '';
$gender = $member['gender'] ?? '';
$birthday = $member['birthday'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $fullName = clean_text($_POST['full_name'] ?? '');
    $email = strtolower(clean_text($_POST['email'] ?? ''));
    $phone = clean_text($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $birthday = $_POST['birthday'] ?? '';

    // Validate name
    $nameError = validate_full_name($fullName);
    if ($nameError) {
        $errors[] = $nameError;
    }

    // Validate email
    $emailError = validate_email_address($email);
    if ($emailError) {
        $errors[] = $emailError;
    }

    // Validate phone
    if ($phone !== '' &&
        (!preg_match('/^[0-9+\-\s()]+$/', $phone) ||
         strlen($phone) > 20)) {
        $errors[] = 'Please enter a valid phone number.';
    }

    // Validate gender
    if ($gender !== '' &&
        !in_array($gender, ['male', 'female'], true)) {
        $errors[] = 'Invalid gender selection.';
    }

    // Validate birthday
    if ($birthday !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $birthday);

        if (!$date ||
            $date->format('Y-m-d') !== $birthday ||
            $date > new DateTime('today')) {
            $errors[] = 'Please enter a valid birthday.';
        }
    }

    if (empty($errors)) {
        try {
            // Check whether another account uses this email
            $stmt = $pdo->prepare(
                "SELECT user_id FROM users
                 WHERE email = ? AND user_id != ?
                 LIMIT 1"
            );

            $stmt->execute([$email, $_SESSION['user_id']]);

            if ($stmt->fetch()) {
                $errors[] = 'This email is already registered to another account.';
            } else {

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET full_name = ?,
                         email = ?,
                         phone = ?,
                         gender = ?,
                         birthday = ?
                     WHERE user_id = ? AND role = 'member'"
                );

                $stmt->execute([
                    $fullName,
                    $email,
                    $phone !== '' ? $phone : null,
                    $gender !== '' ? $gender : null,
                    $birthday !== '' ? $birthday : null,
                    $_SESSION['user_id']
                ]);

                $_SESSION['full_name'] = $fullName;
                $_SESSION['email'] = $email;

                $success = 'Your profile has been updated successfully.';
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to update your profile. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Profile | Fusion by Wazzaabi</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f7f4ee;
    color: #30251f;
    font-family: Arial, sans-serif;
}

header {
    background: #30251f;
    color: white;
    padding: 20px;
}

.header-inner {
    max-width: 600px;
    margin: auto;
}

.brand {
    font-size: 21px;
    font-weight: bold;
    letter-spacing: 1px;
}

.brand small {
    display: block;
    color: #d6c5b5;
    font-size: 10px;
    margin-top: 4px;
    letter-spacing: 2px;
}

.container {
    max-width: 600px;
    margin: 30px auto;
    padding: 0 18px 40px;
}

.back-link {
    display: inline-block;
    margin-bottom: 20px;
    color: #80634e;
    text-decoration: none;
    font-size: 14px;
}

h1 {
    font-size: 25px;
    margin-bottom: 8px;
}

.subtitle {
    color: #81766e;
    font-size: 14px;
    margin-bottom: 25px;
}

.form-card {
    background: white;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 3px 12px rgba(48,37,31,0.04);
}

label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin: 18px 0 8px;
}

input, select {
    width: 100%;
    padding: 13px;
    border: 1px solid #e0d9d0;
    border-radius: 8px;
    background: #fff;
    color: #30251f;
    font-size: 15px;
}

input:focus, select:focus {
    outline: none;
    border-color: #80634e;
    box-shadow: 0 0 0 2px rgba(128,99,78,0.12);
}

button {
    width: 100%;
    padding: 15px;
    margin-top: 25px;
    border: none;
    border-radius: 9px;
    background: #30251f;
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #594336;
}

.message {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 14px;
}

.error {
    background: #ffe8e8;
    color: #a00000;
}

.success {
    background: #e5f4e8;
    color: #246b38;
}

@media(max-width: 480px) {
    .container {
        margin-top: 22px;
    }

    .form-card {
        padding: 19px;
    }
}
</style>
</head>

<body>

<header>
    <div class="header-inner">
        <div class="brand">
            FUSION
            <small>BY WAZZAABI</small>
        </div>
    </div>
</header>

<main class="container">

    <a href="dashboard.php" class="back-link">
        ← Back to My Account
    </a>

    <h1>Edit My Profile</h1>
    <p class="subtitle">
        Keep your personal information up to date.
    </p>

    <?php if ($success): ?>
        <div class="message success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="message error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="form-card">

        <form method="POST" action="profile.php">

            <input type="hidden" name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <label>Full Name</label>
            <input
                type="text"
                name="full_name"
                maxlength="100"
                value="<?= e($fullName) ?>"
                required
            >

            <label>Email Address</label>
            <input
                type="email"
                name="email"
                maxlength="150"
                value="<?= e($email) ?>"
                required
            >

            <label>Phone Number</label>
            <input
                type="tel"
                name="phone"
                maxlength="20"
                value="<?= e($phone) ?>"
                placeholder="Enter phone number"
            >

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
            <input
                type="date"
                name="birthday"
                max="<?= date('Y-m-d') ?>"
                value="<?= e($birthday) ?>"
            >

            <button type="submit">Save Changes</button>

        </form>

    </div>

</main>

</body>
</html>
