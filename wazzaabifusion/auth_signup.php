<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$db   = 'fusion_db';
$user = 'root';
$pass = ''; // Default

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$fullName = trim($input['full_name'] ?? '');
$email    = strtolower(trim($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');
$phone    = trim($input['phone'] ?? '');
$gender   = strtolower(trim($input['gender'] ?? ''));
$birthday = trim($input['birthday'] ?? '');

if ($fullName === '' || $email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Name, email, and password are required.']);
    exit;
}

if (!in_array($gender, ['male', 'female'], true)) {
    $gender = null;
}
if ($birthday === '') {
    $birthday = null;
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $check = $pdo->prepare("SELECT user_id FROM users WHERE LOWER(email) = :email LIMIT 1");
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'An account with this email already exists.']);
        exit;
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

    $_SESSION['user_id']        = $userId;
    $_SESSION['full_name']      = $fullName;
    $_SESSION['email']          = $email;
    $_SESSION['role']           = 'member';
    $_SESSION['loyalty_points'] = 0;

    echo json_encode([
        'ok'   => true,
        'user' => [
            'user_id'        => $userId,
            'full_name'      => $fullName,
            'email'          => $email,
            'role'           => 'member',
            'loyalty_points' => 0,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}