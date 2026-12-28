<?php
// Run locally from a terminal when setting up an existing team database.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/db.php';

function ask($prompt) {
    echo $prompt . ' ';
    return trim((string) fgets(STDIN));
}

echo 'Target database is ' . $pdo->query('SELECT DATABASE()')->fetchColumn() . PHP_EOL;
$role = ask('Enter admin or kitchen');
$name = ask('Full name');
$email = ask('Email');
if (!in_array($role, ['admin', 'kitchen'], true) || !$name || mb_strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    exit("Check the role, name and email. No account was added.\n");
}
$password = ask('Enter a new password of at least 12 characters (visible in this terminal)');
if (strlen($password) < 12 || strlen($password) > 72) {
    exit("Use 12 to 72 bytes. No account was added.\n");
}
try {
    $stmt = $pdo->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,?)');
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    echo "Staff account created.\n";
} catch (PDOException $e) {
    exit("Account was not created. Check that the email is unused and the database upgrade is complete.\n");
}
