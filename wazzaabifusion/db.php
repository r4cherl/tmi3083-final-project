<?php
date_default_timezone_set('Asia/Kuching'); // UTC+8 (Malaysia)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

/**
 * ---------------------------------------------------------------------------
 * 1) FREE TRANSACTIONAL EMAIL API — Brevo (recommended for live hosting)
 * ---------------------------------------------------------------------------
 * Why Brevo: 300 free emails/day forever, no credit card required, works over
 * HTTPS port 443 via cURL (bypasses blocked SMTP ports on free hosts like
 * thsite.org / InfinityFree).
 *
 * Recommended setup (keeps your API key out of db.php & your submission zip):
 *  1. Sign up free at https://www.brevo.com/
 *  2. Verify your sender email under Senders & IP.
 *  3. Generate an API key under SMTP & API -> API Keys.
 *  4. Copy email_config.example.php to email_config.php and fill in:
 *       'brevo_api_key' => 'xkeysib-...'
 *       'from_email'    => 'yourverifiedgmail@gmail.com'
 *       'from_name'     => 'Fusion by Wazzaabi'
 *
 * Alternatively, you can paste the values directly into the fallback constants
 * below instead of creating email_config.php.
 */
$__emailCfg = [];
if (is_file(__DIR__ . '/email_config.php')) {
    $loaded = require __DIR__ . '/email_config.php';
    if (is_array($loaded)) {
        $__emailCfg = $loaded;
    }
}

define('BREVO_API_KEY', trim((string)($__emailCfg['brevo_api_key'] ?? '')));
define('BREVO_SENDER_EMAIL', trim((string)($__emailCfg['from_email'] ?? '')));
define('MAIL_FROM_NAME', trim((string)($__emailCfg['from_name'] ?? 'Fusion by Wazzaabi')));

/**
 * ---------------------------------------------------------------------------
 * 2) OPTIONAL FALLBACK — Gmail SMTP (port 465 SSL, no Composer needed)
 * ---------------------------------------------------------------------------
 * Leave empty if you are using Brevo API above.
 */
define('SMTP_HOST', trim((string)($__emailCfg['smtp_host'] ?? 'smtp.gmail.com')));
define('SMTP_PORT', (int)($__emailCfg['smtp_port'] ?? 465));
define('SMTP_USER', trim((string)($__emailCfg['smtp_username'] ?? '')));
define('SMTP_PASS', trim((string)($__emailCfg['smtp_password'] ?? '')));

function get_pdo(): PDO {
    $host = 'localhost';
    $db   = 'fusion_db';
    $user = 'root';
    $pass = ''; // Replace with your thsite.org MySQL password on live hosting

    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $pdo->exec("SET time_zone = '+08:00'");
    return $pdo;
}

function json_response(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Sends email using Brevo Transactional Email REST API (HTTPS / port 443).
 */
function brevo_send_email(string $toEmail, string $subject, string $body, bool $isHtml = false, string $altBody = ''): bool {
    $apiKey = trim((string)BREVO_API_KEY);
    $sender = trim((string)BREVO_SENDER_EMAIL);
    if ($apiKey === '' || $sender === '' || !function_exists('curl_init')) {
        return false;
    }

    $payload = [
        'sender' => [
            'name'  => MAIL_FROM_NAME,
            'email' => $sender,
        ],
        'to' => [
            ['email' => $toEmail],
        ],
        'subject' => $subject,
    ];
    if ($isHtml) {
        $payload['htmlContent'] = $body;
        if ($altBody !== '') {
            $payload['textContent'] = $altBody;
        }
    } else {
        $payload['textContent'] = $body;
    }

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);

    curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    return ($curlErr === '' && $httpCode >= 200 && $httpCode < 300);
}

/**
 * Optional pure-PHP Gmail SMTP sender over implicit SSL (port 465).
 */
function smtp_send_ssl(string $toEmail, string $subject, string $body, bool $isHtml = false): bool {
    $user = trim((string)SMTP_USER);
    $pass = str_replace(' ', '', trim((string)SMTP_PASS));
    if ($user === '' || $pass === '') {
        return false;
    }

    $ctx = stream_context_create([
        'ssl' => [
            'verify_peer'      => true,
            'verify_peer_name' => true,
        ],
    ]);

    $fp = @stream_socket_client(
        'ssl://' . SMTP_HOST . ':' . (int)SMTP_PORT,
        $errno,
        $errstr,
        10,
        STREAM_CLIENT_CONNECT,
        $ctx
    );
    if (!$fp) {
        return false;
    }
    stream_set_timeout($fp, 10);

    $read = static function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $expect = static function (string $resp, array $codes): bool {
        $code = (int)substr($resp, 0, 3);
        return in_array($code, $codes, true);
    };

    $send = static function (string $cmd) use ($fp, $read): string {
        fwrite($fp, $cmd . "\r\n");
        return $read();
    };

    try {
        if (!$expect($read(), [220])) { fclose($fp); return false; }
        $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
        if (!$expect($send("EHLO $host"), [250])) { fclose($fp); return false; }
        if (!$expect($send("AUTH LOGIN"), [334])) { fclose($fp); return false; }
        if (!$expect($send(base64_encode($user)), [334])) { fclose($fp); return false; }
        if (!$expect($send(base64_encode($pass)), [235])) { fclose($fp); return false; }
        if (!$expect($send("MAIL FROM:<$user>"), [250])) { fclose($fp); return false; }
        if (!$expect($send("RCPT TO:<$toEmail>"), [250, 251])) { fclose($fp); return false; }
        if (!$expect($send("DATA"), [354])) { fclose($fp); return false; }

        $contentType = $isHtml ? 'text/html; charset=UTF-8' : 'text/plain; charset=UTF-8';
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $fromHeader = MAIL_FROM_NAME . " <$user>";
        $headers = implode("\r\n", [
            "From: $fromHeader",
            "To: <$toEmail>",
            "Subject: $encodedSubject",
            "Date: " . date(DATE_RFC2822),
            "MIME-Version: 1.0",
            "Content-Type: $contentType",
            "Content-Transfer-Encoding: base64",
        ]);

        $safeBody = chunk_split(base64_encode($body));
        fwrite($fp, $headers . "\r\n\r\n" . $safeBody . "\r\n.\r\n");
        $ok = $expect($read(), [250]);
        $send("QUIT");
        fclose($fp);
        return $ok;
    } catch (Throwable $ignore) {
        if (is_resource($fp)) {
            fclose($fp);
        }
        return false;
    }
}

/**
 * Sends a plain-text or HTML notification email.
 * Priority:
 *  1. Brevo HTTP API (best for free hosting like thsite.org)
 *  2. Gmail SMTP (port 465 SSL)
 *  3. PHP mail() fallback + safe delivery log (never logs API keys/passwords)
 */
function send_notification_email(string $toEmail, string $subject, string $body, bool $isHtml = false, string $altBody = ''): bool {
    $toEmail = trim($toEmail);
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $sent = false;
    $channel = 'none';

    if (trim((string)BREVO_API_KEY) !== '' && trim((string)BREVO_SENDER_EMAIL) !== '') {
        $channel = 'brevo_api';
        $sent = brevo_send_email($toEmail, $subject, $body, $isHtml, $altBody);
    }

    if (!$sent && trim((string)SMTP_USER) !== '' && trim((string)SMTP_PASS) !== '') {
        $channel = 'gmail_smtp';
        $sent = smtp_send_ssl($toEmail, $subject, $body, $isHtml);
    }

    if (!$sent) {
        $contentType = $isHtml ? 'text/html; charset=UTF-8' : 'text/plain; charset=UTF-8';
        $fromAddr = trim((string)BREVO_SENDER_EMAIL) !== ''
            ? trim((string)BREVO_SENDER_EMAIL)
            : (trim((string)SMTP_USER) !== '' ? trim((string)SMTP_USER) : 'no-reply@fusionbywazzaabi.thsite.org');
        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            "Content-Type: $contentType",
            'From: ' . MAIL_FROM_NAME . " <$fromAddr>",
            'X-Mailer: PHP/' . phpversion(),
        ]);
        try {
            $sent = @mail($toEmail, $subject, $body, $headers);
            $channel = 'php_mail';
        } catch (Throwable $ignore) {
            $sent = false;
        }
    }

    $status = $sent ? "sent:$channel" : 'logged_only';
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