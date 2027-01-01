
<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';

if (!is_logged_in()) {
    header('Location: ../members/login.php?redirect=../ordering/checkout.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$csrfToken = csrf_token();

if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$error = '';
$cartItems = [];
$subtotal = 0;
$tax = 0;
$discount = 0;
$total = 0;
$hasUnavailableItems = false;

/*
 * Retrieve cart items and current prices from database.
 */
$itemIds = [];

foreach ($_SESSION['cart'] as $id => $quantity) {
    $id = (int) $id;
    $quantity = (int) $quantity;

    if ($id > 0 && $quantity > 0) {
        $itemIds[] = $id;
    }
}

$itemIds = array_unique($itemIds);

if (empty($itemIds)) {
    header('Location: cart.php');
    exit;
}

$placeholders = implode(',', array_fill(0, count($itemIds), '?'));

$stmt = $pdo->prepare("
    SELECT item_id, name, price, is_available
    FROM menu_items
    WHERE item_id IN ($placeholders)
");

$stmt->execute(array_values($itemIds));
$databaseItems = $stmt->fetchAll();

foreach ($databaseItems as $item) {
    $id = (int) $item['item_id'];
    $quantity = (int) ($_SESSION['cart'][$id] ?? 0);

    if ($quantity < 1) {
        continue;
    }

    $available = (bool) $item['is_available'];
    $price = (float) $item['price'];
    $lineTotal = $price * $quantity;

    if (!$available) {
        $hasUnavailableItems = true;
    } else {
        $subtotal += $lineTotal;
    }

    $cartItems[] = [
        'id' => $id,
        'name' => $item['name'],
        'price' => $price,
        'quantity' => $quantity,
        'line_total' => $lineTotal,
        'available' => $available
    ];
}

if (count($cartItems) !== count($itemIds)) {
    $hasUnavailableItems = true;
}

$total = $subtotal + $tax - $discount;

/*
 * Process order and dummy payment.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, (string) $_POST['csrf_token'])
    ) {
        $error = 'Invalid security token. Please refresh the page.';
    } elseif ($hasUnavailableItems) {
        $error = 'Please remove unavailable items from your cart.';
    } else {

        $orderType = $_POST['order_type'] ?? '';
        $paymentMethod = $_POST['payment_method'] ?? '';
        $specialNotes = trim($_POST['special_notes'] ?? '');

        $allowedOrderTypes = ['dine_in', 'takeaway'];
        $allowedPaymentMethods = [
            'tng_ewallet',
            'grabpay',
            'applepay',
            'card'
        ];

        if (!in_array($orderType, $allowedOrderTypes, true)) {
            $error = 'Please select a valid order type.';
        } elseif (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
            $error = 'Please select a valid payment method.';
        } elseif (strlen($specialNotes) > 255) {
            $error = 'Special notes cannot exceed 255 characters.';
        } else {

            try {
                $pdo->beginTransaction();

                // Recheck prices and availability before saving.
                $checkStmt = $pdo->prepare("
                    SELECT item_id, name, price, is_available
                    FROM menu_items
                    WHERE item_id IN ($placeholders)
                    FOR UPDATE
                ");

                $checkStmt->execute(array_values($itemIds));
                $freshItems = $checkStmt->fetchAll();

                if (count($freshItems) !== count($itemIds)) {
                    throw new Exception('Some menu items are no longer available.');
                }

                $freshCartItems = [];
                $freshSubtotal = 0;

                foreach ($freshItems as $item) {
                    $id = (int) $item['item_id'];
                    $quantity = (int) ($_SESSION['cart'][$id] ?? 0);

                    if ($quantity < 1 || !$item['is_available']) {
                        throw new Exception('An item in your cart is unavailable.');
                    }

                    $price = (float) $item['price'];
                    $lineTotal = $price * $quantity;
                    $freshSubtotal += $lineTotal;

                    $freshCartItems[] = [
                        'id' => $id,
                        'name' => $item['name'],
                        'price' => $price,
                        'quantity' => $quantity,
                        'line_total' => $lineTotal
                    ];
                }

                $freshTax = 0;
                $freshDiscount = 0;
                $freshTotal = $freshSubtotal + $freshTax - $freshDiscount;

                // Create order.
                $orderStmt = $pdo->prepare("
                    INSERT INTO orders (
                        user_id,
                        order_type,
                        order_status,
                        subtotal,
                        tax,
                        discount,
                        total,
                        points_earned,
                        points_redeemed,
                        special_notes
                    ) VALUES (
                        ?, ?, 'received', ?, ?, ?, ?, 0, 0, ?
                    )
                ");

                $orderStmt->execute([
                    $userId,
                    $orderType,
                    $freshSubtotal,
                    $freshTax,
                    $freshDiscount,
                    $freshTotal,
                    $specialNotes !== '' ? $specialNotes : null
                ]);

                $orderId = (int) $pdo->lastInsertId();

                // Save each order item.
                $itemStmt = $pdo->prepare("
                    INSERT INTO order_items (
                        order_id,
                        item_id,
                        item_name,
                        unit_price,
                        quantity,
                        line_total,
                        customization
                    ) VALUES (?, ?, ?, ?, ?, ?, NULL)
                ");

                foreach ($freshCartItems as $item) {
                    $itemStmt->execute([
                        $orderId,
                        $item['id'],
                        $item['name'],
                        $item['price'],
                        $item['quantity'],
                        $item['line_total']
                    ]);
                }

                // Generate a unique receipt number.
                $receiptNo = 'FUS-' . date('Ymd') . '-' .
                    str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);

                // Save simulated successful payment.
                $paymentStmt = $pdo->prepare("
                    INSERT INTO payments (
                        order_id,
                        receipt_no,
                        method,
                        amount,
                        status,
                        reference,
                        paid_at
                    ) VALUES (?, ?, ?, ?, 'success', ?, NOW())
                ");

                $paymentStmt->execute([
                    $orderId,
                    $receiptNo,
                    $paymentMethod,
                    $freshTotal,
                    'DUMMY-' . $orderId
                ]);

                // Commit order and payment before attempting email.
                $pdo->commit();

                /*
                 * Send the complete receipt by email.
                 * Email failure must not undo a successfully saved order.
                 */
                $emailSubject = 'Your Fusion Payment Receipt - ' . $receiptNo;
                $emailSent = false;

                $autoloadPath = __DIR__ . '/../vendor/autoload.php';
                $emailConfigPath = __DIR__ . '/../config/email_config.php';
                $emailFunctionPath = __DIR__ . '/../includes/email.php';

                if (
                    is_file($autoloadPath) &&
                    is_file($emailConfigPath) &&
                    is_file($emailFunctionPath)
                ) {
                    try {
                        require_once $emailFunctionPath;

                        if (function_exists('sendOrderReceiptEmail')) {
                            $emailSent = sendOrderReceiptEmail(
                                $pdo,
                                $orderId
                            );
                        } else {
                            error_log(
                                'Fusion receipt email error: sendOrderReceiptEmail() was not found.'
                            );
                        }
                    } catch (Throwable $emailError) {
                        error_log(
                            'Fusion receipt email error: ' . $emailError->getMessage()
                        );
                    }
                } else {
                    error_log(
                        'Fusion receipt email unavailable: PHPMailer or email configuration is missing.'
                    );
                }

                // Record the email result when the notification table exists.
                try {
                    $tableCheck = $pdo->query(
                        "SHOW TABLES LIKE 'email_notifications'"
                    );

                    if ($tableCheck->fetchColumn()) {
                        $notificationStmt = $pdo->prepare("
                            INSERT INTO email_notifications (
                                user_id,
                                order_id,
                                subject,
                                status
                            ) VALUES (?, ?, ?, ?)
                        ");

                        $notificationStmt->execute([
                            $userId,
                            $orderId,
                            $emailSubject,
                            $emailSent ? 'sent' : 'failed'
                        ]);
                    }
                } catch (Throwable $notificationError) {
                    error_log(
                        'Fusion email notification logging error: ' .
                        $notificationError->getMessage()
                    );
                }

                // Clear cart only after the order has been saved.
                unset($_SESSION['cart']);

                // Store the result message for the dashboard.
                $_SESSION['order_message'] = $emailSent
                    ? 'Your order was successful. The full receipt has been sent to your email.'
                    : 'Your order was successful, but the receipt email could not be sent. Please contact the restaurant.';

                // Redirect to dashboard instead of displaying receipt.php.
                header('Location: ../members/dashboard.php');
                exit;

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($e->getMessage());
                $error = 'Unable to complete your order. Please try again.';
            }
        }
    }
}

$total = $subtotal + $tax - $discount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Fusion</title>
    <link rel="stylesheet" href="checkout.css">
</head>

<body>

<div class="checkout-page">

    <header class="checkout-header">
        <a href="cart.php" class="back-link">← Back to Cart</a>
        <h1>Checkout</h1>
        <p>Review your order and complete your payment.</p>
    </header>

    <main class="checkout-main">

        <?php if ($error !== ''): ?>
            <div class="error-message">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="checkout.php">

            <input type="hidden" name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <section class="checkout-section">
                <h2>Order Type</h2>

                <label class="option-card">
                    <input type="radio" name="order_type"
                           value="takeaway" checked>
                    <span>
                        <strong>Takeaway</strong>
                        <small>Collect your order from the restaurant.</small>
                    </span>
                </label>

                <label class="option-card">
                    <input type="radio" name="order_type"
                           value="dine_in">
                    <span>
                        <strong>Dine-in</strong>
                        <small>Enjoy your meal at the restaurant.</small>
                    </span>
                </label>
            </section>

            <section class="checkout-section">
                <h2>Order Summary</h2>

                <?php foreach ($cartItems as $item): ?>
                    <div class="order-item">
                        <div>
                            <strong><?= e($item['name']) ?></strong>
                            <small>
                                RM <?= number_format($item['price'], 2) ?>
                                × <?= $item['quantity'] ?>
                            </small>
                        </div>

                        <strong>
                            RM <?= number_format($item['line_total'], 2) ?>
                        </strong>

                        <?php if (!$item['available']): ?>
                            <p class="unavailable-message">
                                This item is unavailable.
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="price-row">
                    <span>Subtotal</span>
                    <strong>RM <?= number_format($subtotal, 2) ?></strong>
                </div>

                <div class="price-row">
                    <span>Tax</span>
                    <strong>RM <?= number_format($tax, 2) ?></strong>
                </div>

                <div class="price-row">
                    <span>Discount</span>
                    <strong>RM <?= number_format($discount, 2) ?></strong>
                </div>

                <div class="price-row grand-total">
                    <span>Total</span>
                    <strong>RM <?= number_format($total, 2) ?></strong>
                </div>
            </section>

            <section class="checkout-section">
                <h2>Payment Method</h2>

                <label class="option-card">
                    <input type="radio" name="payment_method"
                           value="tng_ewallet" required>
                    <span><strong>Touch 'n Go eWallet</strong></span>
                </label>

                <label class="option-card">
                    <input type="radio" name="payment_method"
                           value="grabpay">
                    <span><strong>GrabPay</strong></span>
                </label>

                <label class="option-card">
                    <input type="radio" name="payment_method"
                           value="applepay">
                    <span><strong>Apple Pay</strong></span>
                </label>

                <label class="option-card">
                    <input type="radio" name="payment_method"
                           value="card">
                    <span><strong>Credit / Debit Card</strong></span>
                </label>

                <p class="dummy-note">
                    This is a demonstration payment. No actual money will be charged.
                </p>
            </section>

            <section class="checkout-section">
                <h2>Special Instructions</h2>

                <textarea name="special_notes"
                          maxlength="255"
                          rows="3"
                          placeholder="Any special requests? (Optional)"></textarea>
            </section>

            <?php if ($hasUnavailableItems || $total <= 0): ?>

                <div class="error-message">
                    Please return to your cart and resolve unavailable items
                    before checkout.
                </div>

                <a href="cart.php" class="submit-button">
                    Return to Cart
                </a>

            <?php else: ?>

                <button type="submit" class="submit-button">
                    Confirm Order & Pay RM <?= number_format($total, 2) ?>
                </button>

            <?php endif; ?>

        </form>

    </main>

</div>

</body>
</html>
