<?php

// Keep the admin login separate from the customer login.
date_default_timezone_set('Asia/Kuala_Lumpur');
session_name('FusionAdmin');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
]);

session_start();
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

require __DIR__ . '/../includes/db.php';

// Give each session a random code and check it when a form is submitted.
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

// Send the values separately so they cannot change the SQL instructions.
function runQuery($sql, $values = [])
{
    global $pdo;

    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    return $statement;
}

// Display text as written, even if it contains HTML symbols.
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

function requireAdmin()
{
    // Ask the admin to log in again after 30 minutes of inactivity.
    $idleSeconds = time() - ($_SESSION['seen'] ?? 0);

    if (empty($_SESSION['id']) || $idleSeconds > 1800) {
        redirectTo('login.php');
    }

    // Check again in case the account was suspended after login.
    $sql = "SELECT full_name
            FROM users
            WHERE user_id = ? AND role = 'admin' AND status = 'active'";

    $name = runQuery($sql, [$_SESSION['id']])->fetchColumn();

    if ($name === false) {
        redirectTo('login.php');
    }

    $_SESSION['seen'] = time();
    return $name;
}

// All admin pages share this sidebar and heading.
function showHeader($title, $name)
{
    $pages = [
        'Dashboard' => 'dashboard.php',
        'Menu'      => 'menu.php',
        'Members'   => 'members.php',
        'Reports'   => 'reports.php'
    ];
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= escape($title) ?> · FusionConnect</title>
        <link rel="stylesheet" href="style.css">
    </head>

    <body>
        <aside>
            <strong>Fusion<span>Connect</span></strong>
            <small>Wazzaabi · Bintulu</small>

            <nav>
                <?php foreach ($pages as $label => $link): ?>
                    <a class="<?= $title === $label ? 'active' : '' ?>" href="<?= $link ?>">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <form action="logout.php" method="post">
                <?= formToken() ?>
                <button>Log out</button>
            </form>
        </aside>

        <main>
            <header>
                <div>
                    <small>Restaurant management</small>
                    <h1><?= escape($title) ?></h1>
                </div>
                <div>
                    <?= escape($name) ?>
                    <small><?= date('D, j M Y') ?></small>
                </div>
            </header>
    <?php
}

function showFooter()
{
    ?>
        </main>
    </body>
    </html>
    <?php
}
