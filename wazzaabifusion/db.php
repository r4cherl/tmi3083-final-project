<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

function get_pdo(): PDO {
    $host = 'localhost';
    $db   = 'fusion_db';
    $user = 'root';
    $pass = ''; // Default XAMPP password

    return new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}

function json_response(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Sends a plain-text notification email via PHP mail().
 * On local XAMPP without SMTP configured, mail() may return false;
 * we never block auth flows and write a safe delivery log (no passwords).
 */
function send_notification_email(string $toEmail, string $subject, string $body): bool {
    $toEmail = trim($toEmail);
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: Fusion by Wazzaabi <no-reply@wazzaabi.local>',
        'X-Mailer: PHP/' . phpversion(),
    ]);

    $sent = false;
    try {
        $sent = @mail($toEmail, $subject, $body, $headers);
    } catch (Throwable $ignore) {
        $sent = false;
    }

    $status = $sent ? 'sent' : 'logged_only';
    $logLine = sprintf(
        "[%s] [%s] TO: %s | SUBJECT: %s\n",
        date('Y-m-d H:i:s'),
        $status,
        $toEmail,
        $subject
    );
    @file_put_contents(__DIR__ . '/email_notifications.log', $logLine, FILE_APPEND | LOCK_EX);

    return $sent;
}