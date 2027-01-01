<?php
require_once __DIR__ . '/db.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$email    = strtolower(trim((string)($input['email'] ?? '')));
$password = (string)($input['password'] ?? '');

if ($email === '' || $password === '') {
    json_response(['ok' => false, 'error' => 'Please enter both email and password.'], 400);
}

$ip = $_SERVER['REMOTE_ADDR'] ?? null;

try {
    $pdo = get_pdo();

    $logAttempt = static function (PDO $pdo, string $email, ?string $ip, int $success): void {
        try {
            $log = $pdo->prepare("
                INSERT INTO login_attempts (email, ip_address, success)
                VALUES (:email, :ip, :success)
            ");
            $log->execute([
                ':email'   => $email,
                ':ip'      => $ip,
                ':success' => $success,
            ]);
        } catch (PDOException $ignore) {
            // Do not block login if logging fails
        }
    };

    $stmt = $pdo->prepare("
        SELECT user_id, full_name, email, password_hash, role, loyalty_points, status
        FROM users
        WHERE LOWER(email) = :email
        LIMIT 1
    ");
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();

    if (!$row || $row['password_hash'] === '!disabled!' || !password_verify($password, $row['password_hash'])) {
        $logAttempt($pdo, $email, $ip, 0);
        json_response(['ok' => false, 'error' => 'Invalid email or password.'], 401);
    }

    if ($row['status'] !== 'active') {
        $logAttempt($pdo, $email, $ip, 0);
        json_response(['ok' => false, 'error' => 'This account is suspended.'], 403);
    }

    $logAttempt($pdo, $email, $ip, 1);

    session_regenerate_id(true);
    $_SESSION['user_id']        = (int)$row['user_id'];
    $_SESSION['full_name']      = $row['full_name'];
    $_SESSION['email']          = $row['email'];
    $_SESSION['role']           = $row['role'];
    $_SESSION['loyalty_points'] = (int)$row['loyalty_points'];

    // Send login alert email notification (non-blocking)
    $loginTime = date('d M Y, h:i A');
    $ipDisplay = $ip ?: 'Unknown IP';
    $subject   = 'Login Alert — Fusion. by Wazzaabi';
    $body      = "Hi {$row['full_name']},\n\n"
               . "We noticed a new login to your Fusion. by Wazzaabi account.\n"
               . "Date & Time: {$loginTime}\n"
               . "IP Address: {$ipDisplay}\n\n"
               . "If this was you, no action is needed. If you didn't log in, please update your password from Edit Profile immediately.\n\n"
               . "Warm regards,\nFusion. by Wazzaabi Team";
    $emailSent = send_notification_email($row['email'], $subject, $body);

    json_response([
        'ok'                 => true,
        'email_notification' => $emailSent,
        'user'               => [
            'user_id'        => (int)$row['user_id'],
            'full_name'      => $row['full_name'],
            'email'          => $row['email'],
            'role'           => $row['role'],
            'loyalty_points' => (int)$row['loyalty_points'],
        ],
    ]);
} catch (PDOException $e) {
    json_response(['ok' => false, 'error' => 'Server error. Please try again.'], 500);
}