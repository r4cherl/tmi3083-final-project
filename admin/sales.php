<?php

// 1. Open this file through dashboard.php or reports.php after the login check.
if (!isset($report)) {
    exit;
}

$periods = ['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'];
$period = $_GET['period'] ?? 'day';

if (!is_string($period) || !isset($periods[$period])) {
    $period = 'day';
}

$date = (string) ($_GET['date'] ?? date('Y-m-d'));
$selected = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

if (!$selected || $selected->format('Y-m-d') !== $date) {
    $selected = new DateTimeImmutable('today');
}

// 2. A weekly report starts on Monday. A monthly report starts on the first.
$start = $selected;

if ($period === 'week') {
    $start = $selected->modify('monday this week');
} elseif ($period === 'month') {
    $start = $selected->modify('first day of this month');
}

// 3. Stop just before the next period so midnight is never counted twice.
$end = $start->modify("+1 $period");
$dates = [$start->format('Y-m-d'), $end->format('Y-m-d')];

$heading = $start->format('j M Y');

if ($period !== 'day') {
    $heading .= ' – ' . $end->modify('-1 day')->format('j M Y');
}

// 4. Use the same sales rules for the totals and the chart.
$paidOrders = "WHERE p.status = 'success'
                 AND o.order_status <> 'cancelled'
                 AND p.paid_at >= ?
                 AND p.paid_at < ?";

$sql = "SELECT SUM(p.amount) AS revenue,
               COUNT(*) AS sales,
               AVG(p.amount) AS average_sale,
               COUNT(DISTINCT o.user_id) AS customers,
               SUM(o.order_status = 'completed') AS completed
        FROM payments p
        JOIN orders o ON o.order_id = p.order_id
        $paidOrders";

$stats = runQuery($sql, $dates)->fetch();

require __DIR__ . '/order_table.php';

// 5. Count all orders in the selected period, including unpaid orders.
$orders = getOrders($dates);
$pending = 0;

foreach ($orders as $order) {
    if ($order['status'] === 'pending') {
        $pending++;
    }
}

$cards = [
    ['Revenue', money($stats['revenue']), 'Successful payments', 'wallet'],
    ['Paid orders', $stats['sales'], "$pending pending payments", 'shopping-bag'],
    ['Paying customers', $stats['customers'], 'Unique customers', 'users'],
    ['Average order', money($stats['average_sale']), 'Per paid order', 'receipt']
];

if (!$report) {
    // 6. Count the servings sold for each dish.
    $sql = "SELECT i.item_name, SUM(i.quantity) AS qty
            FROM order_items i
            JOIN payments p ON p.order_id = i.order_id
            JOIN orders o ON o.order_id = i.order_id
            $paidOrders
            GROUP BY i.item_name
            ORDER BY qty DESC, i.item_name
            LIMIT 5";

    $dishes = runQuery($sql, $dates)->fetchAll();

    // 7. Add up payments by hour for a day or by date for longer periods.
    $daily = $period === 'day';
    $step = $daily ? '+1 hour' : '+1 day';
    $format = $daily ? 'H:00' : 'j M';
    $buckets = [];
    $now = new DateTimeImmutable();

    for ($time = $start; $time < $end && $time <= $now; $time = $time->modify($step)) {
        $buckets[$time->format($format)] = 0;
    }

    foreach ($orders as $order) {
        if ($order['status'] !== 'success' || $order['order_status'] === 'cancelled' || !$order['paid_at']) {
            continue;
        }

        $key = date($format, strtotime($order['paid_at']));

        if (isset($buckets[$key])) {
            $buckets[$key] += $order['amount'];
        }
    }

    $runningTotal = 0;
    $trend = [];

    foreach ($buckets as $label => $amount) {
        $runningTotal += $amount;
        $trend[] = ['label' => $label, 'total' => round($runningTotal, 2)];
    }
}

// 8. Keep the chosen period when opening Reports.
$query = http_build_query(['period' => $period, 'date' => $selected->format('Y-m-d')]);

showHeader($report ? 'Reports' : 'Dashboard', $name);
?>

<div class="pair title">
    <div>
        <h1><?= $report ? 'Reports' : 'Dashboard' ?></h1>
        <p><?= escape($heading) ?></p>
    </div>

    <div class="row controls">
        <form class="row controls" id="dateForm">
            <input type="date" name="date" aria-label="Reporting date"
                   value="<?= $selected->format('Y-m-d') ?>" required>

            <div class="switch row">
                <?php foreach ($periods as $key => $label): ?>
                    <button name="period" value="<?= $key ?>"
                            class="<?= $period === $key ? 'selected' : '' ?>">
                        <?= $label ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </form>

        <?php if ($report): ?>
            <button class="primary" onclick="window.print()"><?= icon('printer') ?> Print report</button>
        <?php else: ?>
            <a class="primary" href="reports.php?<?= escape($query) ?>"><?= icon('file-text') ?> View report</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid">
    <?php foreach ($cards as [$label, $value, $note, $symbol]): ?>
        <div class="panel">
            <div class="pair muted"><?= $label ?><i><?= icon($symbol) ?></i></div>
            <div class="value"><?= escape($value) ?></div>
            <p><?= $note ?></p>
        </div>
    <?php endforeach; ?>
</div>

<?php if (!$report): ?>
    <div class="charts">
        <section class="panel">
            <div class="pair">
                <h2>Revenue trend</h2>
                <span class="badge">Paid only</span>
            </div>
            <p>Running total in RM · Malaysia time</p>

            <?php if ($trend): ?>
                <div class="plot">
                    <canvas id="revenue" data-sales="<?= escape(json_encode($trend)) ?>"></canvas>
                </div>
            <?php else: ?>
                <p>This period has not started yet.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <h2>Most popular dishes</h2>
            <p>Servings sold</p>

            <?php if (!$dishes): ?>
                <p>No paid orders for this period.</p>
            <?php endif; ?>

            <?php foreach ($dishes as $dish): ?>
                <?php $width = 100 * $dish['qty'] / max(1, $dishes[0]['qty']); ?>
                <div class="dish">
                    <div class="pair">
                        <?= escape($dish['item_name']) ?>
                        <b><?= $dish['qty'] ?></b>
                    </div>
                    <div class="track"><div style="width: <?= $width ?>%"></div></div>
                </div>
            <?php endforeach; ?>
        </section>
    </div>

    <script src="vendor/chart.umd.min.js"></script>
<?php endif; ?>

<section class="panel table">
    <div class="pair pad">
        <?php if ($report): ?>
            <h2>Transaction report</h2>
            <span><?= count($orders) ?> orders</span>
        <?php else: ?>
            <h2>Recent orders</h2>
            <a class="text" href="orders.php"><?= icon('arrow-up-right') ?> View all orders</a>
        <?php endif; ?>
    </div>

    <?php orderTable($report ? $orders : array_slice($orders, 0, 5), $report); ?>
</section>

<?php if ($report): ?>
    <p>Revenue includes successful payments only, excluding cancelled orders. Unpaid orders use the order date.</p>
<?php else: ?>
    <div class="row filters muted">
        <?php
        $live = [
            'Available dishes'   => "SELECT COUNT(*) FROM menu_items WHERE is_available = 1",
            'Registered members' => "SELECT COUNT(*) FROM users WHERE role = 'member'",
            'Orders in progress' => "SELECT COUNT(*) FROM orders WHERE order_status IN ('received','preparing','ready')",
            'Available tables'   => "SELECT COUNT(*) FROM restaurant_tables WHERE status = 'available'"
        ];
        ?>
        <?php foreach ($live as $label => $sql): ?>
            <span><?= $label ?> <b><?= runQuery($sql)->fetchColumn() ?></b></span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script src="filters.js"></script>
<?php showFooter(); ?>
