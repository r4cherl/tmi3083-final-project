<?php

// Open this file through dashboard.php or reports.php after the login check.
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

// A weekly report starts on Monday. A monthly report starts on the first.
$start = $selected;

if ($period === 'week') {
    $start = $selected->modify('monday this week');
} elseif ($period === 'month') {
    $start = $selected->modify('first day of this month');
}

// Stop just before the next period so midnight is never counted twice.
$end = $start->modify("+1 $period");
$dates = [$start->format('Y-m-d'), $end->format('Y-m-d')];

$heading = $start->format('j M Y');

if ($period !== 'day') {
    $heading .= ' – ' . $end->modify('-1 day')->format('j M Y');
}

// Use the same sales rules for the totals and the chart.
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

$cards = [
    'Revenue'          => money($stats['revenue']),
    'Paid orders'      => $stats['sales'],
    'Completed · paid' => $stats['completed'] ?? 0,
    'Customers'        => $stats['customers']
];

if (!$report) {
    // Count servings, since one order can include several of the same dish.
    $sql = "SELECT i.item_name, SUM(i.quantity) AS qty
            FROM order_items i
            JOIN payments p ON p.order_id = i.order_id
            JOIN orders o ON o.order_id = i.order_id
            $paidOrders
            GROUP BY i.item_name
            ORDER BY qty DESC
            LIMIT 5";

    $topDishes = runQuery($sql, $dates)->fetchAll();

    // These figures describe the restaurant right now, regardless of the date filter.
    $overview = [
        'Available dishes'   => "SELECT COUNT(*) FROM menu_items WHERE is_available = 1",
        'Registered members' => "SELECT COUNT(*) FROM users WHERE role = 'member'",
        'Orders in progress' => "SELECT COUNT(*) FROM orders
                                 WHERE order_status IN ('received', 'preparing', 'ready')",
        'Available tables'   => "SELECT COUNT(*) FROM restaurant_tables WHERE status = 'available'"
    ];

    foreach ($overview as $label => $query) {
        $overview[$label] = runQuery($query)->fetchColumn();
    }
}

// Include unpaid orders in the table. Use their order date until payment arrives.
$sql = "SELECT o.order_id, u.full_name, o.order_status, p.receipt_no,
               p.method, p.status, p.amount,
               COALESCE(p.paid_at, o.created_at) AS activity_time
        FROM orders o
        JOIN users u ON u.user_id = o.user_id
        LEFT JOIN payments p ON p.order_id = o.order_id
        WHERE COALESCE(p.paid_at, o.created_at) >= ?
          AND COALESCE(p.paid_at, o.created_at) < ?
        ORDER BY activity_time DESC, o.order_id DESC";

if (!$report) {
    $sql .= ' LIMIT 6';
}

$orders = runQuery($sql, $dates)->fetchAll();

showHeader($report ? 'Reports' : 'Dashboard', $name);
?>

<form class="tools">
    <select name="period" aria-label="Period">
        <?php foreach ($periods as $key => $label): ?>
            <option value="<?= $key ?>" <?= $period === $key ? 'selected' : '' ?>>
                <?= $label ?>
            </option>
        <?php endforeach; ?>
    </select>

    <input aria-label="Reporting date" name="date" type="date" required
           value="<?= $selected->format('Y-m-d') ?>">
    <button>Apply</button>

    <?php if ($report): ?>
        <button type="button" onclick="window.print()">Print / Save PDF</button>
    <?php endif; ?>
</form>

<div id="results">
    <h2><?= escape($heading) ?></h2>

    <div class="cards">
        <?php foreach ($cards as $label => $value): ?>
            <div class="panel">
                <small><?= $label ?></small>
                <b><?= escape($value) ?></b>
            </div>
        <?php endforeach; ?>
    </div>

    <p>
        Successful payments by payment date, excluding cancelled orders.
        Average order <?= money($stats['average_sale']) ?>.
    </p>

    <?php if (!$report): ?>
        <div class="split">
            <section class="panel">
                <h2>Most popular dishes</h2>

                <?php if ($topDishes): ?>
                    <div class="chart">
                        <canvas id="popular" data-items="<?= escape(json_encode($topDishes)) ?>"></canvas>
                    </div>
                <?php else: ?>
                    <p>No sales yet for this period. Paid orders will appear here.</p>
                <?php endif; ?>
            </section>

            <section class="panel">
                <h2>Live overview</h2>

                <?php foreach ($overview as $label => $count): ?>
                    <div class="line">
                        <?= $label ?>
                        <strong><?= $count ?></strong>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>
    <?php endif; ?>

    <section class="panel">
        <h2><?= $report ? 'Transaction report' : 'Recent activity' ?></h2>
        <p>Unpaid orders use their order date. All times are Malaysian local time.</p>

        <div class="scroll">
            <table>
                <thead>
                    <tr>
                        <th>Order / Receipt</th>
                        <th>Customer</th>
                        <th>Date &amp; time</th>
                        <th>Order status</th>
                        <th>Method</th>
                        <th>Payment</th>
                        <th>Amount</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= $order['order_id'] ?> <?= escape($order['receipt_no']) ?></td>
                            <td><?= escape($order['full_name']) ?></td>
                            <td><?= escape($order['activity_time']) ?></td>
                            <td><?= escape($order['order_status']) ?></td>
                            <td><?= escape($order['method'] ?? '—') ?></td>
                            <td><?= escape($order['status'] ?? 'Unpaid') ?></td>
                            <td>
                                <?= $order['amount'] === null ? '—' : money($order['amount']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$orders): ?>
                        <tr>
                            <td colspan="7">No orders for this period.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php if (!$report): ?>
    <script src="vendor/chart.umd.min.js"></script>
<?php endif; ?>

<script src="filters.js"></script>

<?php showFooter(); ?>
