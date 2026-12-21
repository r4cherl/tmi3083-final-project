
<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart = &$_SESSION['cart'];
$csrfToken = csrf_token();

/*
 * AJAX cart actions
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_action'])) {
    header('Content-Type: application/json');

    // Validate the submitted CSRF token.
    if (!isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, (string) $_POST['csrf_token'])) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid security token. Please refresh the page.'
        ]);
        exit;
    }

    $action = (string) $_POST['cart_action'];

    if ($action === 'clear') {
        $_SESSION['cart'] = [];

        echo json_encode([
            'success' => true,
            'message' => 'Cart cleared.'
        ]);
        exit;
    }

    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);

    if (!$itemId || $itemId < 1) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid menu item.'
        ]);
        exit;
    }

    if ($action === 'remove') {
        unset($_SESSION['cart'][$itemId]);

        echo json_encode([
            'success' => true,
            'message' => 'Item removed.'
        ]);
        exit;
    }

    if ($action === 'update') {
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if ($quantity === false || $quantity === null || $quantity < 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid quantity.'
            ]);
            exit;
        }

        if ($quantity === 0) {
            unset($_SESSION['cart'][$itemId]);
        } else {
            // Keep a reasonable maximum quantity.
            $_SESSION['cart'][$itemId] = min($quantity, 99);
        }

        echo json_encode([
            'success' => true,
            'message' => 'Cart updated.'
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Unknown cart action.'
    ]);
    exit;
}

/*
 * Retrieve current cart items from the database.
 */
$cartItems = [];
$subtotal = 0;
$totalQuantity = 0;
$hasUnavailableItems = false;

if (!empty($cart)) {
    $itemIds = [];

    foreach ($cart as $id => $quantity) {
        $id = (int) $id;
        $quantity = (int) $quantity;

        if ($id > 0 && $quantity > 0) {
            $itemIds[] = $id;
        }
    }

    if (!empty($itemIds)) {
        $placeholders = implode(',', array_fill(0, count($itemIds), '?'));

        $stmt = $pdo->prepare("
            SELECT item_id, name, price, is_available
            FROM menu_items
            WHERE item_id IN ($placeholders)
        ");

        $stmt->execute($itemIds);
        $databaseItems = $stmt->fetchAll();

        foreach ($databaseItems as $item) {
            $id = (int) $item['item_id'];
            $quantity = (int) ($cart[$id] ?? 0);

            if ($quantity < 1) {
                continue;
            }

            $price = (float) $item['price'];
            $isAvailable = (bool) $item['is_available'];
            $lineTotal = $price * $quantity;

            if ($isAvailable) {
                $subtotal += $lineTotal;
                $totalQuantity += $quantity;
            } else {
                $hasUnavailableItems = true;
            }

            $cartItems[] = [
                'id' => $id,
                'name' => $item['name'],
                'price' => $price,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'available' => $isAvailable
            ];
        }
    }
}

$canCheckout = !empty($cartItems) && !$hasUnavailableItems && $subtotal > 0;

$cartCount = 0;
foreach ($cart as $quantity) {
    $cartCount += max(0, (int) $quantity);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | Fusion</title>
    <link rel="stylesheet" href="cart.css">
    <script src="cart.js" defer></script>
</head>

<body>

<div class="cart-page" id="cartPage"
     data-csrf="<?= e($csrfToken) ?>">

    <header class="cart-header">
        <a href="menu.php" class="back-link">← Back to Menu</a>
        <h1>My Cart</h1>
        <p>Review your selected items before checkout.</p>
    </header>

    <main class="cart-main">

        <?php if (empty($cartItems)): ?>

            <section class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h2>Your cart is empty</h2>
                <p>You haven't added anything to your cart yet.</p>
                <a href="menu.php" class="primary-button">
                    Browse Menu
                </a>
            </section>

        <?php else: ?>

            <div class="cart-top-row">
                <h2>Cart Items (<span id="cartCount"><?= $totalQuantity ?></span>)</h2>

                <button type="button" class="clear-button" id="clearCartButton">
                    Clear Cart
                </button>
            </div>

            <section class="cart-items" id="cartItems">

                <?php foreach ($cartItems as $item): ?>

                    <article class="cart-item"
                             data-item-id="<?= $item['id'] ?>"
                             data-price="<?= e(number_format($item['price'], 2, '.', '')) ?>"
                             data-item-name="<?= e($item['name']) ?>">

                        <div class="item-details">
                            <h3><?= e($item['name']) ?></h3>

                            <p class="item-price">
                                RM <?= number_format($item['price'], 2) ?>
                            </p>

                            <?php if (!$item['available']): ?>
                                <p class="unavailable-message">
                                    Currently unavailable
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="item-bottom-row">

                            <?php if ($item['available']): ?>

                                <div class="quantity-controls">
                                    <button type="button"
                                            class="quantity-button minus-button"
                                            aria-label="Decrease quantity">−</button>

                                    <span class="quantity-number">
                                        <?= $item['quantity'] ?>
                                    </span>

                                    <button type="button"
                                            class="quantity-button plus-button"
                                            aria-label="Increase quantity">+</button>
                                </div>

                                <button type="button" class="remove-button">
                                    Remove
                                </button>

                                <strong class="item-total">
                                    RM <?= number_format($item['line_total'], 2) ?>
                                </strong>

                            <?php else: ?>

                                <button type="button" class="remove-button">
                                    Remove
                                </button>

                                <strong class="item-total">—</strong>

                            <?php endif; ?>

                        </div>
                    </article>

                <?php endforeach; ?>

            </section>

            <section class="cart-summary">
                <h2>Order Summary</h2>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong id="subtotal">
                        RM <?= number_format($subtotal, 2) ?>
                    </strong>
                </div>

                <p class="summary-note">
                    Final charges, if applicable, will be shown at checkout.
                </p>

                <?php if ($hasUnavailableItems): ?>
                    <p class="checkout-warning" id="checkoutWarning">
                        Please remove unavailable items before checkout.
                    </p>
                <?php else: ?>
                    <p class="checkout-warning" id="checkoutWarning" hidden>
                        Please remove unavailable items before checkout.
                    </p>
                <?php endif; ?>

                <a href="<?= is_logged_in()
                    ? 'checkout.php'
                    : '../members/login.php?redirect=../ordering/checkout.php' ?>"
                   class="checkout-button <?= $canCheckout ? '' : 'disabled' ?>"
                   id="checkoutButton"
                   <?= $canCheckout ? '' : 'aria-disabled="true"' ?>>
                    Proceed to Checkout
                </a>

                <a href="menu.php" class="continue-shopping">
                    Continue Shopping
                </a>
            </section>

        <?php endif; ?>

    </main>

    <nav class="bottom-nav">
        <a href="../index.php">
            <span>⌂</span>
            Home
        </a>

        <a href="menu.php">
            <span>☰</span>
            Menu
        </a>

        <a href="cart.php" class="active">
            <span>🛒</span>
            Cart
            <?php if ($cartCount > 0): ?>
                <small class="nav-cart-count" id="navCartCount">
                    <?= $cartCount ?>
                </small>
            <?php endif; ?>
        </a>

        <a href="../members/dashboard.php">
            <span>♙</span>
            Account
        </a>
    </nav>

</div>

<!-- Confirmation popup -->
<div class="modal-overlay" id="confirmModal" hidden>
    <div class="confirm-modal" role="dialog"
         aria-modal="true" aria-labelledby="modalTitle">

        <h2 id="modalTitle">Remove Item?</h2>
        <p id="modalMessage">Are you sure you want to remove this item?</p>

        <div class="modal-buttons">
            <button type="button" class="cancel-button" id="cancelRemove">
                Cancel
            </button>

            <button type="button" class="confirm-button" id="confirmRemove">
                Remove
            </button>
        </div>
    </div>
</div>

</body>
</html>
