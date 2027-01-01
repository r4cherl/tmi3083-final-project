<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$email = strtolower(trim((string)($input['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'error' => 'Please enter a valid email address.'], 400);
}

try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare("
        SELECT user_id, full_name, email, status
        FROM users
        WHERE email = :email
        LIMIT 1
    ");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        json_response(['ok' => false, 'error' => 'No account was found with that email address.'], 404);
    }

    if ($user['status'] !== 'active') {
        json_response(['ok' => false, 'error' => 'This account is currently suspended.'], 403);
    }

    // Generate an 8-character temporary password matching the rubric rule
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower = 'abcdefghijkmnopqrstuvwxyz';
    $digits = '23456789';
    $special = '@#$%!&*';
    $all = $upper . $lower . $digits . $special;

    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
        $special[random_int(0, strlen($special) - 1)],
    ];
    for ($i = 0; $i < 4; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    shuffle($chars);
    $tempPassword = implode('', $chars);

    $newHash = password_hash($tempPassword, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE user_id = :uid");
    $upd->execute([':hash' => $newHash, ':uid' => (int)$user['user_id']]);

    $subject = 'Fusion. by Wazzaabi - Password Reset';
    $body = "Hi {$user['full_name']},\n\n"
          . "We received a request to reset your password.\n"
          . "Your temporary password is: {$tempPassword}\n\n"
          . "Please log in and change your password immediately under Edit Profile.\n\n"
          . "If you did not request this, please contact support.";
    $sent = send_notification_email($user['email'], $subject, $body);

    json_response([
        'ok'         => true,
        'email_sent' => $sent,
        'message'    => $sent
            ? 'A temporary password has been emailed to ' . $user['email'] . '.'
            : 'Password reset recorded and logged to email_notifications.log (configure SMTP in XAMPP for live email delivery).',
    ]);
} catch (PDOException $e) {
    json_response(['ok' => false, 'error' => 'Database error while resetting password.'], 500);
}