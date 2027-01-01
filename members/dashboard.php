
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

// Retrieve checkout notification before displaying the dashboard.
$orderMessage = $_SESSION['order_message'] ?? '';
unset($_SESSION['order_message']);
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
    background: #FAF7F2;
    color: #1B1E1C;
}

header {
    background: #003E39;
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
    color: #DCE8D4;
    font-size: 10px;
    margin-top: 4px;
    letter-spacing: 2px;
}

.container {
    max-width: 600px;
    margin: auto;
    padding: 25px 18px 110px;
}

/* Order email notification */

.order-notification {
    background: #E8F1DF;
    color: #285B35;
    border: 1px solid #DCE5D9;
    padding: 15px 18px;
    border-radius: 10px;
    margin-bottom: 22px;
    font-weight: 600;
    font-size: 14px;
    line-height: 1.5;
}

/* Welcome section */

.welcome {
    margin-bottom: 25px;
}

.welcome h1 {
    font-size: 27px;
    margin: 0 0 8px;
    color: #003E39;
}

.welcome p {
    color: #707A73;
    margin: 0;
    font-size: 14px;
}

/* Membership card */

.member-card {
    background: #003E39;
    color: white;
    padding: 23px;
    border-radius: 16px;
    margin-bottom: 18px;
}

.card-label {
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1.5px;
    color: #7FA842;
}

.member-id {
    font-size: 27px;
    font-weight: bold;
    margin: 12px 0;
    letter-spacing: 1px;
}

.member-status {
    display: inline-block;
    background: #E8F1DF;
    color: #285B35;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

/* Loyalty points and account */

.points-card,
.account-card {
    background: white;
    border: 1px solid #E2E8DF;
    border-radius: 16px;
    padding: 22px;
    margin-bottom: 18px;
    box-shadow: 0 3px 12px rgba(0, 62, 57, 0.04);
}

.points-number {
    font-size: 36px;
    font-weight: bold;
    margin: 10px 0 4px;
    color: #003E39;
}

.muted {
    color: #707A73;
    font-size: 13px;
}

.section-title {
    font-size: 17px;
    margin: 25px 0 13px;
    color: #003E39;
}

.account-row {
    padding: 13px 0;
    border-bottom: 1px solid #E2E8DF;
}

.account-row:last-child {
    border-bottom: none;
}

.account-label {
    color: #707A73;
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
    background: #EEF2E9;
    color: #003E39;
    padding: 15px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    margin-top: 12px;
}

.edit-link:hover {
    background: #DCE8D4;
}

.menu-button {
    display: block;
    background: #003E39;
    color: white;
    text-align: center;
    padding: 16px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    margin-top: 18px;
}

.menu-button:hover {
    background: #002F2B;
}

/* Bottom navigation */

.bottom-nav {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: white;
    display: flex;
    justify-content: space-around;
    padding: 13px 5px;
    box-shadow: 0 -3px 15px rgba(0, 50, 43, 0.07);
    border-top: 1px solid #E2E8DF;
    z-index: 100;
}

.bottom-nav a {
    text-decoration: none;
    color: #707A73;
    font-size: 12px;
    text-align: center;
    padding: 5px;
}

.bottom-nav a.active {
    color: #003E39;
    font-weight: bold;
}

@media (min-width: 700px) {
    .container {
        padding-top: 40px;
    }

    .bottom-nav {
        display: none;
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

    <?php if ($orderMessage !== ''): ?>
        <div class="order-notification">
            <?= e($orderMessage) ?>
        </div>
    <?php endif; ?>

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
