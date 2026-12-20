<?php if (!isset($links)) exit; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> · FusionConnect</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
    <aside>
        <div class="brand">
            <img src="logo.svg" alt=""> FusionConnect
        </div>

        <nav>
            <small>Workspace</small>

            <?php foreach ($links as $label => $symbol): ?>
                <?php if ($label === 'Reports'): ?>
                    <small>Analytics</small>
                <?php endif; ?>

                <a href="<?= strtolower($label) ?>.php" class="<?= $title === $label ? 'on' : '' ?>">
                    <?= icon($symbol) ?>
                    <?= $label ?>

                    <?php if ($label === 'Orders' && $openOrders): ?>
                        <b title="Orders in progress"><?= $openOrders ?></b>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="foot person">
            <div class="avatar"><?= initials($name) ?></div>
            <div><?= escape($name) ?><br><span>Administrator</span></div>
        </div>

        <form action="logout.php" method="post">
            <?= formToken() ?>
            <button class="logout"><?= icon('log-out') ?> Log out</button>
        </form>
    </aside>

    <main>
        <header>
            <div class="row"><?= icon('store') ?><b>Wazzaabi</b> / Bintulu</div>
            <div class="row muted"><?= icon('calendar-days') ?> <?= date('j F Y') ?></div>
        </header>

        <div id="view">
