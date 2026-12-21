
<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'member') {
    http_response_code(403);
    exit('Access denied.');
}

$stmt = $pdo->prepare(
    "SELECT user_id, full_name, email, phone, loyalty_points
     FROM users
     WHERE user_id = ? AND role = 'member' AND status = 'active'
     LIMIT 1"
);

$stmt->execute([$_SESSION['user_id']]);
$member = $stmt->fetch();

if (!$member) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$memberCode = 'MEM-' . str_pad($member['user_id'], 6, '0', STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Account | Fusion by Wazzaabi</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f7f4ee;
    color: #30251f;
}

header {
    background: #30251f;
    color: white;
    padding: 20px;
}

.header-inner {
    max-width: 600px;
    margin: auto;
}

.brand {
    font-size: 21px;
    font-weight: bold;
    letter-spacing: 1px;
}

.brand small {
    display: block;
    color: #d6c5b5;
    font-size: 10px;
    margin-top: 4px;
    letter-spacing: 2px;
}

.container {
    max-width: 600px;
    margin: auto;
    padding: 25px 18px 110px;
}

.welcome {
    margin-bottom: 25px;
}

.welcome h1 {
    font-size: 27px;
    margin: 0 0 8px;
}

.welcome p {
    color: #81766e;
    margin: 0;
    font-size: 14px;
}

.member-card {
    background: #e8ddce;
    padding: 23px;
    border-radius: 16px;
    margin-bottom: 18px;
}

.card-label {
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1.5px;
    color: #80634e;
}

.member-id {
    font-size: 27px;
    font-weight: bold;
    margin: 12px 0;
    letter-spacing: 1px;
}

.member-status {
    display: inline-block;
    background: #d3e9d5;
    color: #28643a;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
}

.points-card, .account-card {
    background: white;
    border-radius: 16px;
    padding: 22px;
    margin-bottom: 18px;
    box-shadow: 0 3px 12px rgba(48,37,31,0.04);
}

.points-number {
    font-size: 36px;
    font-weight: bold;
    margin: 10px 0 4px;
}

.muted {
    color: #8b8179;
    font-size: 13px;
}

.section-title {
    font-size: 17px;
    margin: 25px 0 13px;
}

.account-row {
    padding: 13px 0;
    border-bottom: 1px solid #eee9e3;
}

.account-row:last-child {
    border-bottom: none;
}

.account-label {
    color: #8b8179;
    font-size: 11px;
    margin-bottom: 7px;
}

.account-value {
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.edit-link {
    display: block;
    text-align: center;
    background: #e8ddce;
    color: #30251f;
    padding: 15px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    margin-top: 12px;
}

.menu-button {
    display: block;
    background: #30251f;
    color: white;
    text-align: center;
    padding: 16px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    margin-top: 18px;
}

.bottom-nav {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: white;
    display: flex;
    justify-content: space-around;
    padding: 13px 5px;
    box-shadow: 0 -3px 15px rgba(0,0,0,0.07);
}

.bottom-nav a {
    text-decoration: none;
    color: #81766e;
    font-size: 12px;
    text-align: center;
    padding: 5px;
}

.bottom-nav a.active {
    color: #30251f;
    font-weight: bold;
}

@media (min-width: 700px) {
    .container {
        padding-top: 40px;
    }
}
</style>
</head>

<body>

<header>
    <div class="header-inner">
        <div class="brand">
            FUSION
            <small>BY WAZZAABI</small>
        </div>
    </div>
</header>

<main class="container">

    <section class="welcome">
        <h1>Hello, <?= e($member['full_name']) ?>!</h1>
        <p>Welcome back to your membership.</p>
    </section>

    <section class="member-card">
        <div class="card-label">YOUR MEMBERSHIP</div>
        <div class="member-id"><?= e($memberCode) ?></div>
        <span class="member-status">ACTIVE MEMBER</span>
    </section>

    <section class="points-card">
        <div class="card-label">LOYALTY POINTS</div>
        <div class="points-number">
            <?= e($member['loyalty_points']) ?>
        </div>
        <div class="muted">Your current reward points</div>
    </section>

    <h2 class="section-title">My Account</h2>

    <section class="account-card">

        <div class="account-row">
            <div class="account-label">FULL NAME</div>
            <div class="account-value"><?= e($member['full_name']) ?></div>
        </div>

        <div class="account-row">
            <div class="account-label">EMAIL ADDRESS</div>
            <div class="account-value"><?= e($member['email']) ?></div>
        </div>

        <div class="account-row">
            <div class="account-label">PHONE NUMBER</div>
            <div class="account-value">
                <?= e($member['phone'] ?: 'Not provided') ?>
            </div>
        </div>

    </section>

    <a href="profile.php" class="edit-link">Edit My Profile</a>

    <a href="../ordering/menu.php" class="menu-button">
        BROWSE OUR MENU
    </a>

</main>

<nav class="bottom-nav">
    <a href="dashboard.php" class="active">Home</a>
    <a href="../ordering/menu.php">Menu</a>
    <a href="../orders/history.php">My Orders</a>
    <a href="profile.php">Account</a>
</nav>

</body>
</html>
