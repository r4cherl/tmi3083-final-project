<?php

// 1. Keep the admin login separate from the customer login.
date_default_timezone_set('Asia/Kuala_Lumpur');
session_name('FusionKitchen');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
]);

session_start();
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

require __DIR__ . '/../includes/db.php';

// 2. Give each session a random code and check it when a form is submitted.
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCode = (string) ($_POST['csrf'] ?? '');

    if (!hash_equals($_SESSION['csrf'], $submittedCode)) {
        http_response_code(403);
        exit('Session expired. Reload the page and try again.');
    }
}

function formToken()
{
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

// 3. Send the values separately so they cannot change the SQL instructions.
function runQuery($sql, $values = [])
{
    global $pdo;

    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    return $statement;
}

// 4. Display text as written, even if it contains HTML symbols.
function escape($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($amount)
{
    return 'RM ' . number_format((float) $amount, 2);
}

function redirectTo($url)
{
    header("Location: $url", true, 303);
    exit;
}

function requireKitchen()
{
    // 5. Ask the admin to log in again after 30 minutes of inactivity.
    $idleSeconds = time() - ($_SESSION['seen'] ?? 0);

    if (empty($_SESSION['id']) || $idleSeconds > 1800) {
        redirectTo('login.php');
    }

    // 6. Check again in case the account was suspended after login.
    $sql = "
        SELECT full_name
        FROM users
        WHERE user_id = ?
          AND role = 'kitchen'
          AND status = 'active'
    ";

    $name = runQuery($sql, [$_SESSION['id']])->fetchColumn();

    if ($name === false) {
        redirectTo('login.php');
    }

    if (!defined('STAFF_API') || $_SERVER['REQUEST_METHOD']==='POST') $_SESSION['seen'] = time();

    return $name;
}

// 7. Use the restaurant's local time for dates in MySQL too.
$pdo->exec("SET time_zone = '+08:00'");

// 8. Record who made the change and what they changed.
function logActivity($type, $item, $message)
{
    $details = mb_substr($item, 0, 120) . ' | ' . mb_substr($message, 0, 130);

    $sql = "
        INSERT INTO audit_logs (user_id, action, details)
        VALUES (?, ?, ?)
    ";

    runQuery($sql, [$_SESSION['id'], $type, $details]);
}

// 9. Show the first letters of the admin name.
function initials($name)
{
    $words = preg_split('/\s+/', trim($name));
    $letters = mb_substr($words[0], 0, 1) . mb_substr($words[1] ?? '', 0, 1);

    return escape(mb_strtoupper($letters));
}
