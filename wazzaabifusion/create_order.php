<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
}

$isMember = !empty($_SESSION['user_id']);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON request body.']);
    exit;
}

$rawItems = $input['items'] ?? [];
if (!is_array($rawItems) || count($rawItems) === 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Your tray is empty.']);
    exit;
}

// Normalize order_type to match ENUM('dine_in','takeaway','pre_order')
$rawType = strtolower(trim((string)($input['order_type'] ?? 'dine_in')));
$typeMap = [
    'dine_in'   => 'dine_in',
    'dine in'   => 'dine_in',
    'takeaway'  => 'takeaway',
    'pre_order' => 'pre_order',
    'pre-order' => 'pre_order',
    'preorder'  => 'pre_order',
];
$orderType = $typeMap[$rawType] ?? 'dine_in';

// Normalize table_label to fit VARCHAR(10), e.g. "Table No. 01" -> "T-01"
$tableLabel = null;
if ($orderType === 'dine_in' && !empty($input['table_label'])) {
    $rawTable = trim((string)$input['table_label']);
    if (preg_match('/(\d+)/', $rawTable, $m)) {
        $tableLabel = 'T-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
    } else {
        $tableLabel = substr($rawTable, 0, 10);
    }
}

// Normalize payment method to match ENUM('tng_ewallet','grabpay','applepay','card','fpx','pay_at_counter')
$rawMethod = strtolower(trim((string)($input['method'] ?? 'fpx')));
$methodMap = [
    'fpx'                 => 'fpx',
    'maybank'             => 'fpx',
    'maybank (fpx)'       => 'fpx',
    'cimb'                => 'fpx',
    'cimb clicks'         => 'fpx',
    'tng'                 => 'tng_ewallet',
    'tng_ewallet'         => 'tng_ewallet',
    "touch 'n go ewallet" => 'tng_ewallet',
    'grabpay'             => 'grabpay',
    'applepay'            => 'applepay',
    'card'                => 'card',
    'credit / debit card' => 'card',
    'pay_at_counter'      => 'pay_at_counter',
];
$paymentMethod = $methodMap[$rawMethod] ?? 'fpx';

$pickupTime   = !empty($input['pickup_time']) ? trim((string)$input['pickup_time']) : null;
$specialNotes = !empty($input['special_notes']) ? substr(trim((string)$input['special_notes']), 0, 255) : null;
$reservationId = isset($input['reservation_id']) && is_numeric($input['reservation_id'])
    ? (int)$input['reservation_id']
    : null;
$discount = isset($input['discount']) && is_numeric($input['discount']) && (float)$input['discount'] >= 0
    ? round((float)$input['discount'], 2)
    : 0.00;

$userId = $isMember ? (int)$_SESSION['user_id'] : null;

try {
    $pdo = get_pdo();

    $pdo->beginTransaction();

    // 1. Validate every item against menu_items (never trust client-sent prices)
    $itemStmt = $pdo->prepare("
        SELECT item_id, name, price, is_available
        FROM menu_items
        WHERE item_id = :item_id
        LIMIT 1
    ");

    $verifiedItems = [];
    $grossTotal = 0.00;

    foreach ($rawItems as $entry) {
        $itemId = (int)($entry['item_id'] ?? $entry['id'] ?? 0);
        $qty    = (int)($entry['quantity'] ?? $entry['qty'] ?? 0);
        $note   = isset($entry['customization']) ? trim((string)$entry['customization']) : trim((string)($entry['note'] ?? ''));

        if ($itemId <= 0 || $qty <= 0) {
            throw new InvalidArgumentException('Invalid item or quantity in tray.');
        }

        $itemStmt->execute([':item_id' => $itemId]);
        $dbItem = $itemStmt->fetch(PDO::FETCH_ASSOC);

        if (!$dbItem) {
            throw new InvalidArgumentException("Menu item ID $itemId was not found.");
        }
        if ((int)$dbItem['is_available'] === 0) {
            throw new InvalidArgumentException($dbItem['name'] . ' is currently sold out.');
        }

        $unitPrice = (float)$dbItem['price'];
        $lineTotal = round($unitPrice * $qty, 2);
        $grossTotal += $lineTotal;

        $verifiedItems[] = [
            'item_id'       => (int)$dbItem['item_id'],
            'item_name'     => $dbItem['name'],
            'unit_price'    => $unitPrice,
            'quantity'      => $qty,
            'line_total'    => $lineTotal,
            'customization' => $note !== '' ? substr($note, 0, 255) : null,
        ];
    }

    // 2. Compute SST (6% included), matching tray.html & payment.html
    $discount = min($discount, $grossTotal);
    $total    = round($grossTotal - $discount, 2);
    $subtotal = round($total / 1.06, 2);
    $tax      = round($total - $subtotal, 2);
    $pointsEarned = $isMember ? (int)round($total * 10) : 0;

    // 3. Insert into orders
    $orderStmt = $pdo->prepare("
        INSERT INTO orders
            (user_id, reservation_id, order_type, table_label, pickup_time, order_status,
             subtotal, tax, discount, total, points_earned, points_redeemed, special_notes)
        VALUES
            (:user_id, :reservation_id, :order_type, :table_label, :pickup_time, 'received',
             :subtotal, :tax, :discount, :total, :points_earned, 0, :special_notes)
    ");
    $orderStmt->execute([
        ':user_id'        => $userId,
        ':reservation_id' => $reservationId,
        ':order_type'     => $orderType,
        ':table_label'    => $tableLabel,
        ':pickup_time'    => $pickupTime,
        ':subtotal'       => $subtotal,
        ':tax'            => $tax,
        ':discount'       => $discount,
        ':total'          => $total,
        ':points_earned'  => $pointsEarned,
        ':special_notes'  => $specialNotes,
    ]);
    $orderId = (int)$pdo->lastInsertId();

    // 4. Insert into order_items
    $oiStmt = $pdo->prepare("
        INSERT INTO order_items
            (order_id, item_id, item_name, unit_price, quantity, line_total, customization)
        VALUES
            (:order_id, :item_id, :item_name, :unit_price, :quantity, :line_total, :customization)
    ");
    foreach ($verifiedItems as $vi) {
        $oiStmt->execute([
            ':order_id'      => $orderId,
            ':item_id'       => $vi['item_id'],
            ':item_name'     => $vi['item_name'],
            ':unit_price'    => $vi['unit_price'],
            ':quantity'      => $vi['quantity'],
            ':line_total'    => $vi['line_total'],
            ':customization' => $vi['customization'],
        ]);
    }

    // 5. Insert payment record
    $receiptNo = 'WZ-' . date('Ymd') . '-' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
    $reference = !empty($input['reference'])
        ? substr(trim((string)$input['reference']), 0, 60)
        : 'REF-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    $payStatus = ($paymentMethod === 'pay_at_counter') ? 'pending' : 'success';
    $paidAt    = ($payStatus === 'success') ? date('Y-m-d H:i:s') : null;

    $payStmt = $pdo->prepare("
        INSERT INTO payments
            (order_id, receipt_no, method, amount, status, reference, paid_at)
        VALUES
            (:order_id, :receipt_no, :method, :amount, :status, :reference, :paid_at)
    ");
    $payStmt->execute([
        ':order_id'   => $orderId,
        ':receipt_no' => $receiptNo,
        ':method'     => $paymentMethod,
        ':amount'     => $total,
        ':status'     => $payStatus,
        ':reference'  => $reference,
        ':paid_at'    => $paidAt,
    ]);

    // 6. Award loyalty points & log transaction (registered members only)
    $newBalance = null;
    if ($isMember && $userId !== null) {
        if ($pointsEarned > 0) {
            $ltStmt = $pdo->prepare("
                INSERT INTO loyalty_transactions (user_id, order_id, reward_id, points, type)
                VALUES (:user_id, :order_id, NULL, :points, 'earn')
            ");
            $ltStmt->execute([
                ':user_id'  => $userId,
                ':order_id' => $orderId,
                ':points'   => $pointsEarned,
            ]);

            $updUser = $pdo->prepare("
                UPDATE users
                SET loyalty_points = loyalty_points + :pts
                WHERE user_id = :user_id
            ");
            $updUser->execute([
                ':pts'     => $pointsEarned,
                ':user_id' => $userId,
            ]);
        }

        // Fetch updated loyalty balance
        $balStmt = $pdo->prepare("SELECT loyalty_points FROM users WHERE user_id = :user_id LIMIT 1");
        $balStmt->execute([':user_id' => $userId]);
        $newBalance = (int)$balStmt->fetchColumn();
        $_SESSION['loyalty_points'] = $newBalance;
    }

    $pdo->commit();

    echo json_encode([
        'ok'             => true,
        'order_id'       => $orderId,
        'is_guest'       => !$isMember,
        'order_no'       => str_pad((string)$orderId, 4, '0', STR_PAD_LEFT),
        'receipt_no'     => $receiptNo,
        'order_type'     => $orderType,
        'table_label'    => $tableLabel,
        'payment_method' => $paymentMethod,
        'payment_status' => $payStatus,
        'subtotal'       => $subtotal,
        'tax'            => $tax,
        'discount'       => $discount,
        'total'          => $total,
        'points_earned'  => $pointsEarned,
        'loyalty_points' => $newBalance,
    ], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error while creating order.']);
}