
<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';

require_login();

$userId = (int) $_SESSION['user_id'];

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId < 1) {
    exit('Invalid receipt request.');
}

/*
 * Retrieve order, member and payment information.
 */
$stmt = $pdo->prepare("
    SELECT
        o.order_id,
        o.user_id,
        o.order_type,
        o.order_status,
        o.subtotal,
        o.tax,
        o.discount,
        o.total,
        o.special_notes,
        o.created_at,
        u.full_name,
        u.email,
        p.receipt_no,
        p.method,
        p.amount,
        p.status AS payment_status,
        p.reference,
        p.paid_at
    FROM orders o
    INNER JOIN users u ON o.user_id = u.user_id
    INNER JOIN payments p ON o.order_id = p.order_id
    WHERE o.order_id = ?
      AND o.user_id = ?
    LIMIT 1
");

$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Receipt not found.');
}

/*
 * Retrieve purchased items.
 */
$itemStmt = $pdo->prepare("
    SELECT
        item_name,
        unit_price,
        quantity,
        line_total,
        customization
    FROM order_items
    WHERE order_id = ?
");

$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll();

if (empty($items)) {
    exit('Receipt items not found.');
}

/*
 * Payment method display names.
 */
$paymentMethods = [
    'tng_ewallet' => "Touch 'n Go eWallet",
    'grabpay' => 'GrabPay',
    'applepay' => 'Apple Pay',
    'card' => 'Credit / Debit Card'
];

$paymentMethod = $paymentMethods[$order['method']]
    ?? $order['method'];

$isPaid = $order['payment_status'] === 'success';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Payment Receipt | Fusion</title>

    <link rel="stylesheet" href="receipt.css">
</head>

<body>

<div class="receipt-page">

    <div class="receipt-container">

        <div class="receipt-header">

            <h1>FUSION</h1>
            <p class="restaurant-name">by Wazzaabi</p>

            <?php if ($isPaid): ?>
                <div class="payment-success">
                    ✓ Payment Successful
                </div>
            <?php else: ?>
                <div class="payment-pending">
                    Payment <?= e(ucfirst($order['payment_status'])) ?>
                </div>
            <?php endif; ?>

            <h2>Payment Receipt</h2>
            <p>Thank you for your order!</p>

        </div>

        <div class="receipt-divider"></div>

        <section class="receipt-section">

            <h3>Receipt Information</h3>

            <div class="receipt-row">
                <span>Receipt No.</span>
                <strong><?= e($order['receipt_no']) ?></strong>
            </div>

            <div class="receipt-row">
                <span>Order ID</span>
                <strong>#<?= (int) $order['order_id'] ?></strong>
            </div>

            <div class="receipt-row">
                <span>Date & Time</span>
                <strong>
                    <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Order Type</span>
                <strong><?= e(ucfirst(str_replace('_', ' ', $order['order_type']))) ?></strong>
            </div>

            <div class="receipt-row">
                <span>Order Status</span>
                <strong><?= e(ucfirst($order['order_status'])) ?></strong>
            </div>

        </section>

        <div class="receipt-divider"></div>

        <section class="receipt-section">

            <h3>Member Information</h3>

            <div class="receipt-row">
                <span>Name</span>
                <strong><?= e($order['full_name']) ?></strong>
            </div>

            <div class="receipt-row">
                <span>Email</span>
                <strong><?= e($order['email']) ?></strong>
            </div>

        </section>

        <div class="receipt-divider"></div>

        <section class="receipt-section">

            <h3>Order Details</h3>

            <?php foreach ($items as $item): ?>

                <div class="receipt-item">

                    <div class="item-info">
                        <strong><?= e($item['item_name']) ?></strong>

                        <small>
                            RM <?= number_format((float) $item['unit_price'], 2) ?>
                            × <?= (int) $item['quantity'] ?>
                        </small>

                        <?php if (!empty($item['customization'])): ?>
                            <small>
                                Note: <?= e($item['customization']) ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <strong>
                        RM <?= number_format((float) $item['line_total'], 2) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

        </section>

        <div class="receipt-divider"></div>

        <section class="receipt-section">

            <h3>Payment Summary</h3>

            <div class="receipt-row">
                <span>Subtotal</span>
                <strong>
                    RM <?= number_format((float) $order['subtotal'], 2) ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Tax</span>
                <strong>
                    RM <?= number_format((float) $order['tax'], 2) ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Discount</span>
                <strong>
                    RM <?= number_format((float) $order['discount'], 2) ?>
                </strong>
            </div>

            <div class="receipt-row grand-total">
                <span>Total Paid</span>
                <strong>
                    RM <?= number_format((float) $order['amount'], 2) ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Payment Method</span>
                <strong><?= e($paymentMethod) ?></strong>
            </div>

            <div class="receipt-row">
                <span>Payment Status</span>
                <strong><?= e(ucfirst($order['payment_status'])) ?></strong>
            </div>

            <?php if (!empty($order['paid_at'])): ?>
                <div class="receipt-row">
                    <span>Paid At</span>
                    <strong>
                        <?= e(date('d M Y, h:i A', strtotime($order['paid_at']))) ?>
                    </strong>
                </div>
            <?php endif; ?>

        </section>

        <?php if (!empty($order['special_notes'])): ?>

            <div class="receipt-divider"></div>

            <section class="receipt-section">
                <h3>Special Instructions</h3>
                <p><?= e($order['special_notes']) ?></p>
            </section>

        <?php endif; ?>

        <div class="receipt-divider"></div>

        <div class="receipt-footer">
            <h3>Thank You!</h3>
            <p>We appreciate your support.</p>
            <p class="footer-small">Fusion by Wazzaabi</p>
        </div>

        <div class="receipt-actions">

            <button type="button" onclick="window.print()"
                    class="print-button">
                Print Receipt
            </button>

            <a href="../members/dashboard.php" class="home-button">
                Back to Dashboard
            </a>

        </div>

    </div>

</div>

</body>
</html>
