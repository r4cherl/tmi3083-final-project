<?php

require __DIR__ . '/core.php';
require __DIR__ . '/order_table.php';

requireAdmin();

// 1. Display a label on the left and its value on the right.
function detail($label, $value)
{
    ?>
    <div class="pair detail">
        <span class="muted"><?= escape($label) ?></span>
        <b><?= escape($value) ?></b>
    </div>
    <?php
}

// 2. A member can have several paid orders.
if (isset($_GET['member'])) {
    $id = (int) $_GET['member'];

    $sql = "SELECT full_name, email, loyalty_points, status, created_at
            FROM users WHERE user_id = ? AND role = 'member'";

    $member = runQuery($sql, [$id])->fetch();

    if (!$member) {
        exit('Member not found.');
    }

    $sql = "SELECT o.order_id, p.amount, p.paid_at
            FROM orders o JOIN payments p ON p.order_id = o.order_id
            WHERE o.user_id = ? AND o.order_status <> 'cancelled' AND p.status = 'success'
            ORDER BY p.paid_at DESC";

    $history = runQuery($sql, [$id])->fetchAll();

    echo '<h2>' . escape($member['full_name']) . '</h2>';
    detail('Member ID', $id);
    detail('Email', $member['email']);
    detail('Joined', $member['created_at']);
    detail('Status', ucfirst($member['status']));
    detail('Loyalty points', $member['loyalty_points']);
    detail('Total spent', money(array_sum(array_column($history, 'amount'))));

    echo '<h2>Paid orders</h2>';

    if (!$history) {
        echo '<p>No paid orders yet.</p>';
    }

    foreach ($history as $sale) {
        detail('#' . $sale['order_id'] . ' · ' . $sale['paid_at'], money($sale['amount']));
    }
} else {
    // 3. Use the prices saved at checkout, even if the menu has changed.
    $id = (int) ($_GET['order'] ?? 0);

    $sql = "SELECT o.*, u.full_name, p.status, p.method, p.receipt_no, p.paid_at
            FROM orders o JOIN users u ON u.user_id = o.user_id
            LEFT JOIN payments p ON p.order_id = o.order_id
            WHERE o.order_id = ?";

    $order = runQuery($sql, [$id])->fetch();

    if (!$order) {
        exit('Order not found.');
    }

    echo '<h2>Order #' . $id . '</h2>';

    detail('Customer', $order['full_name']);
    detail('Ordered', $order['created_at']);
    detail('Type', ucfirst(str_replace('_', ' ', $order['order_type'])));
    detail('Order status', ucfirst($order['order_status']));

    $sql = "SELECT item_name, quantity, unit_price, line_total
            FROM order_items WHERE order_id = ?";

    foreach (runQuery($sql, [$id]) as $item) {
        $label = $item['quantity'] . ' × ' . $item['item_name'] . ' at ' . money($item['unit_price']);
        detail($label, money($item['line_total']));
    }

    detail('Tax', money($order['tax']));
    detail('Discount', money($order['discount']));
    detail('Total', money($order['total']));
    detail('Method', paymentName($order['method']));
    detail('Payment', ucfirst($order['status'] ?? 'unpaid'));
    detail('Receipt', $order['receipt_no'] ?? '—');
}
