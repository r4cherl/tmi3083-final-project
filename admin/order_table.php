<?php

// 1. Join each order to its customer, even if there is no payment yet.
function getOrders($dates = [], $recent = false)
{
    $sql = "SELECT o.order_id, o.order_status, o.total, u.full_name,
                   p.method, p.status, p.receipt_no, p.amount, p.paid_at,
                   COALESCE(p.paid_at, o.created_at) AS activity_time
            FROM orders o
            JOIN users u ON u.user_id = o.user_id
            LEFT JOIN payments p ON p.order_id = o.order_id";

    if ($dates) {
        $sql .= " WHERE COALESCE(p.paid_at, o.created_at) >= ?
                    AND COALESCE(p.paid_at, o.created_at) < ?";
    }

    $sql .= " ORDER BY activity_time DESC, o.order_id DESC";

    if ($recent) {
        $sql .= " LIMIT 5";
    }

    return runQuery($sql, $dates)->fetchAll();
}

// 2. Show readable names instead of database codes.
function paymentName($method)
{
    $names = [
        'tng_ewallet'    => 'TNG eWallet',
        'card'           => 'Card',
        'pay_at_counter' => 'Pay at counter',
        'grabpay'        => 'GrabPay',
        'applepay'       => 'Apple Pay',
        'fpx'            => 'FPX'
    ];

    return $names[$method] ?? '—';
}

// 3. Use this table on Dashboard, Orders and Reports.
function orderTable($orders, $report = false)
{
    ?>
    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Date &amp; time</th>
                    <th>Method</th>
                    <th>Payment</th>
                    <th>Amount</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $id = (int) $order['order_id'];
                    $paid = $order['status'] === 'success';
                    $status = $paid ? 'Paid' : ucfirst($order['status'] ?? 'unpaid');
                    ?>
                    <tr tabindex="0" data-id="order=<?= $id ?>" data-filter="<?= $status ?>">
                        <td>
                            #<?= sprintf('%03d', $id) ?>
                            <?php if ($report): ?>
                                <div class="faded"><?= escape($order['receipt_no']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="person">
                                <span class="avatar"><?= initials($order['full_name']) ?></span>
                                <?= escape($order['full_name']) ?>
                            </div>
                        </td>
                        <td><?= date('j M Y, H:i', strtotime($order['activity_time'])) ?></td>
                        <td><?= paymentName($order['method']) ?></td>
                        <td>
                            <span class="badge <?= $paid ? '' : 'pending' ?>"><?= $status ?></span>
                            <?php if ($report): ?>
                                <div class="faded"><?= ucfirst($order['order_status']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><b><?= money($order['amount'] ?? $order['total']) ?></b></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$orders): ?>
                    <tr><td colspan="6">No orders found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
