<?php
require_once __DIR__ . '/db.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$fullName = trim((string)($input['full_name'] ?? ''));
$email    = strtolower(trim((string)($input['email'] ?? '')));
$password = (string)($input['password'] ?? '');
$phone    = trim((string)($input['phone'] ?? ''));
$gender   = strtolower(trim((string)($input['gender'] ?? '')));
$birthday = trim((string)($input['birthday'] ?? ''));

if ($fullName === '' || $email === '' || $password === '') {
    json_response(['ok' => false, 'error' => 'Name, email, and password are required.'], 400);
}

if (!preg_match('/^[A-Za-z\s]+$/', $fullName)) {
    json_response(['ok' => false, 'error' => 'Full name must contain letters and spaces only.'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'error' => 'Please enter a valid email address.'], 400);
}

if (!preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{6,8}$/', $password)) {
    json_response(['ok' => false, 'error' => 'Password must be 6-8 chars with 1 uppercase, 1 number, 1 special character, and no spaces.'], 400);
}

if (!in_array($gender, ['male', 'female'], true)) {
    $gender = null;
}

if ($birthday === '') {
    $birthday = null;
} else {
    $dateObj = DateTime::createFromFormat('Y-m-d', $birthday);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $birthday) {
        json_response(['ok' => false, 'error' => 'Please enter a valid birthday (YYYY-MM-DD).'], 400);
    }
}

try {
    $pdo = get_pdo();

    $check = $pdo->prepare("SELECT user_id FROM users WHERE LOWER(email) = :email LIMIT 1");
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        json_response(['ok' => false, 'error' => 'An account with this email already exists.'], 409);
    }

    $stmt = $pdo->prepare("
        INSERT INTO users
            (full_name, email, password_hash, phone, gender, birthday, role, loyalty_points, status)
        VALUES
            (:full_name, :email, :password_hash, :phone, :gender, :birthday, 'member', 0, 'active')
    ");
    $stmt->execute([
        ':full_name'     => $fullName,
        ':email'         => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':phone'         => $phone !== '' ? $phone : null,
        ':gender'        => $gender,
        ':birthday'      => $birthday,
    ]);

    $userId = (int)$pdo->lastInsertId();

    session_regenerate_id(true);
    $_SESSION['user_id']        = $userId;
    $_SESSION['full_name']      = $fullName;
    $_SESSION['email']          = $email;
    $_SESSION['role']           = 'member';
    $_SESSION['loyalty_points'] = 0;

    // Send welcome email notification (non-blocking)
    $signupTime = date('d M Y, h:i A');
    $subject    = 'Welcome to Fusion. by Wazzaabi!';
    $body       = "Hi {$fullName},\n\n"
                . "Thank you for signing up with Fusion. by Wazzaabi!\n"
                . "Your member account is now active ({$signupTime}).\n\n"
                . "With your account you can pre-order dishes, reserve tables, view past orders, and earn loyalty points on every order.\n\n"
                . "Warm regards,\nFusion. by Wazzaabi Team";
    $emailSent  = send_notification_email($email, $subject, $body);

    json_response([
        'ok'                 => true,
        'email_notification' => $emailSent,
        'user'               => [
            'user_id'        => $userId,
            'full_name'      => $fullName,
            'email'          => $email,
            'role'           => 'member',
            'loyalty_points' => 0,
        ],
    ]);
} catch (PDOException $e) {
    json_response(['ok' => false, 'error' => 'Server error. Please try again.'], 500);
}