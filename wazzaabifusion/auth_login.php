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

$email    = strtolower(trim($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please enter both email and password.']);
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->prepare("
        SELECT user_id, full_name, email, password_hash, role, loyalty_points, status
        FROM users
        WHERE LOWER(email) = :email
        LIMIT 1
    ");
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || $row['password_hash'] === '!disabled!' || !password_verify($password, $row['password_hash'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Invalid email or password.']);
        exit;
    }

    if ($row['status'] !== 'active') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'This account is suspended.']);
        exit;
    }

    $_SESSION['user_id']        = (int)$row['user_id'];
    $_SESSION['full_name']      = $row['full_name'];
    $_SESSION['email']          = $row['email'];
    $_SESSION['role']           = $row['role'];
    $_SESSION['loyalty_points'] = (int)$row['loyalty_points'];

    echo json_encode([
        'ok'   => true,
        'user' => [
            'user_id'        => (int)$row['user_id'],
            'full_name'      => $row['full_name'],
            'email'          => $row['email'],
            'role'           => $row['role'],
            'loyalty_points' => (int)$row['loyalty_points'],
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}