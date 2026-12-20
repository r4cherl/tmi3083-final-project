<?php

// 1. Check that an admin is signed in.
require __DIR__ . '/core.php';
$name = requireAdmin();

define('ADMIN_PAGE', true);
require __DIR__ . '/read.php';

// 2. Load the records for the dashboard.
try {
    $records = adminData();
    $records['today'] = date('Y-m-d');
    $records['clock'] = date('H:i');
    $records['csrf'] = $_SESSION['csrf'];
    $records['admin'] = $name;
} catch (Throwable $error) {
    error_log($error->getMessage());

    http_response_code(500);
    exit('Check your database connection and the V10 update in START-HERE.txt.');
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>FusionConnect | Emerald V10</title>
    <link rel="stylesheet" href="style.css?v=10">
</head>

<body>
    <aside>
        <div class="brand">
            <svg viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="12" fill="#65e7af" />
                <path
                    d="M9 25h22M11 21a9 9 0 0 1 18 0H11Zm9-9V9m-2 0h4M14 29h12"
                    stroke="#053f2d"
                    stroke-width="2.3"
                    stroke-linecap="round"
                />
            </svg>

            FusionConnect
        </div>

        <nav id="nav"></nav>

        <div class="foot person">
            <div class="avatar"><?= initials($name) ?></div>
            <div>
                <?= escape($name) ?>
                <br>
                <span>Administrator</span>
            </div>
        </div>

        <form class="signout" method="post" action="logout.php">
            <?= formToken() ?>
            <button>Log out</button>
        </form>
    </aside>

    <main>
        <header id="top"></header>
        <div id="view"></div>
    </main>

    <dialog id="modal"></dialog>
    <div id="tip" hidden></div>

    <!-- 3. Give the page its data before loading the scripts. -->
    <script type="application/json" id="records">
        <?= json_encode(
            $records,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?>
    </script>

    <script src="js/icons.js?v=10"></script>
    <script src="js/records.js?v=10"></script>
    <script src="js/inventory.js?v=10"></script>
    <script src="js/shared.js?v=10"></script>
    <script src="js/orders.js?v=10"></script>
    <script src="js/stock.js?v=10"></script>
    <script src="js/reports.js?v=10"></script>
    <script src="js/reservations.js?v=10"></script>
    <script src="js/booking-form.js?v=10"></script>
    <script src="js/bulk.js?v=10"></script>
    <script src="js/dashboard.js?v=10"></script>
    <script src="js/menu.js?v=10"></script>
    <script src="js/start.js?v=10"></script>
</body>
</html>
