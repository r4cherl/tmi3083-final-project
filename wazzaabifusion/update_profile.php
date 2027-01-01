<?php
require_once __DIR__ . '/db.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    json_response(['ok' => false, 'error' => 'Please log in to view or edit your profile.'], 401);
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    $pdo = get_pdo();

    if ($method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT user_id, full_name, email, phone, gender, birthday, role, loyalty_points, status, created_at
            FROM users
            WHERE user_id = :user_id
            LIMIT 1
        ");
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            json_response(['ok' => false, 'error' => 'Account not found.'], 404);
        }

        json_response([
            'ok'   => true,
            'user' => [
                'user_id'        => (int)$row['user_id'],
                'full_name'      => $row['full_name'],
                'email'          => $row['email'],
                'phone'          => $row['phone'] ?? '',
                'gender'         => $row['gender'] ?? '',
                'birthday'       => $row['birthday'] ?? '',
                'role'           => $row['role'],
                'loyalty_points' => (int)$row['loyalty_points'],
                'created_at'     => $row['created_at'],
            ],
        ]);
    }

    if ($method !== 'POST') {
        json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $fullName        = trim((string)($input['full_name'] ?? ''));
    $email           = strtolower(trim((string)($input['email'] ?? '')));
    $phone           = trim((string)($input['phone'] ?? ''));
    $gender          = strtolower(trim((string)($input['gender'] ?? '')));
    $birthday        = trim((string)($input['birthday'] ?? ''));
    $currentPassword = (string)($input['current_password'] ?? '');
    $newPassword     = (string)($input['new_password'] ?? '');

    if ($fullName === '' || $email === '') {
        json_response(['ok' => false, 'error' => 'Full name and email are required.'], 400);
    }

    if (!preg_match('/^[A-Za-z\s]+$/', $fullName)) {
        json_response(['ok' => false, 'error' => 'Full name must contain letters and spaces only.'], 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['ok' => false, 'error' => 'Please enter a valid email address.'], 400);
    }

    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        json_response(['ok' => false, 'error' => 'Please enter a valid phone number.'], 400);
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
        if ($birthday > date('Y-m-d')) {
            json_response(['ok' => false, 'error' => 'Birthday cannot be in the future.'], 400);
        }
    }

    // Check email uniqueness excluding current user
    $check = $pdo->prepare("SELECT user_id FROM users WHERE LOWER(email) = :email AND user_id <> :uid LIMIT 1");
    $check->execute([':email' => $email, ':uid' => $userId]);
    if ($check->fetch()) {
        json_response(['ok' => false, 'error' => 'Another account is already using this email address.'], 409);
    }

    // Fetch current password hash if changing password
    $passwordUpdated = false;
    if ($newPassword !== '') {
        if ($currentPassword === '') {
            json_response(['ok' => false, 'error' => 'Please enter your current password to set a new password.'], 400);
        }
        if (!preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{6,8}$/', $newPassword)) {
            json_response(['ok' => false, 'error' => 'New password must be 6-8 chars with 1 uppercase, 1 number, 1 special character, and no spaces.'], 400);
        }

        $pwStmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = :uid LIMIT 1");
        $pwStmt->execute([':uid' => $userId]);
        $pwRow = $pwStmt->fetch();

        if (!$pwRow || !password_verify($currentPassword, $pwRow['password_hash'])) {
            json_response(['ok' => false, 'error' => 'Current password is incorrect.'], 401);
        }

        $update = $pdo->prepare("
            UPDATE users
            SET full_name = :full_name,
                email = :email,
                phone = :phone,
                gender = :gender,
                birthday = :birthday,
                password_hash = :password_hash
            WHERE user_id = :uid
        ");
        $update->execute([
            ':full_name'     => $fullName,
            ':email'         => $email,
            ':phone'         => $phone !== '' ? $phone : null,
            ':gender'        => $gender,
            ':birthday'      => $birthday,
            ':password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':uid'           => $userId,
        ]);
        $passwordUpdated = true;
    } else {
        $update = $pdo->prepare("
            UPDATE users
            SET full_name = :full_name,
                email = :email,
                phone = :phone,
                gender = :gender,
                birthday = :birthday
            WHERE user_id = :uid
        ");
        $update->execute([
            ':full_name' => $fullName,
            ':email'     => $email,
            ':phone'     => $phone !== '' ? $phone : null,
            ':gender'    => $gender,
            ':birthday'  => $birthday,
            ':uid'       => $userId,
        ]);
    }

    $_SESSION['full_name'] = $fullName;
    $_SESSION['email']     = $email;

    if ($passwordUpdated) {
        send_notification_email(
            $email,
            'Password Updated — Fusion. by Wazzaabi',
            "Hi {$fullName},\n\nYour account password was changed on " . date('d M Y, h:i A') . ".\n\nIf you did not make this change, please contact us right away.\n\nWarm regards,\nFusion. by Wazzaabi Team"
        );
    }

    $refresh = $pdo->prepare("
        SELECT user_id, full_name, email, phone, gender, birthday, role, loyalty_points, created_at
        FROM users
        WHERE user_id = :uid
        LIMIT 1
    ");
    $refresh->execute([':uid' => $userId]);
    $user = $refresh->fetch();

    json_response([
        'ok'               => true,
        'message'          => $passwordUpdated ? 'Profile and password updated successfully.' : 'Profile updated successfully.',
        'password_updated' => $passwordUpdated,
        'user'             => [
            'user_id'        => (int)$user['user_id'],
            'full_name'      => $user['full_name'],
            'email'          => $user['email'],
            'phone'          => $user['phone'] ?? '',
            'gender'         => $user['gender'] ?? '',
            'birthday'       => $user['birthday'] ?? '',
            'role'           => $user['role'],
            'loyalty_points' => (int)$user['loyalty_points'],
            'created_at'     => $user['created_at'],
        ],
    ]);
} catch (PDOException $e) {
    json_response(['ok' => false, 'error' => 'Server error. Please try again.'], 500);
}