<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please log in to view your orders.']);
    exit;
}

$host = 'localhost';
$db   = 'fusion_db';
$user = 'root';
$pass = ''; // Default

$userId = (int)$_SESSION['user_id'];

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Fetch all orders for the logged-in member with payment details
    $orderStmt = $pdo->prepare("
        SELECT o.order_id, o.order_type, o.table_label, o.pickup_time, o.order_status,
               o.subtotal, o.tax, o.discount, o.total, o.points_earned, o.points_redeemed,
               o.special_notes, o.created_at,
               p.receipt_no, p.method AS payment_method, p.status AS payment_status, p.paid_at
        FROM orders o
        LEFT JOIN payments p ON p.order_id = o.order_id
        WHERE o.user_id = :user_id
        ORDER BY o.created_at DESC, o.order_id DESC
    ");
    $orderStmt->execute([':user_id' => $userId]);
    $orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$orders) {
        echo json_encode([
            'ok'           => true,
            'active_order' => null,
            'orders'       => [],
            'recent_ids'   => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Batch-fetch all order_items for these orders
    $orderIds = array_column($orders, 'order_id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemStmt = $pdo->prepare("
        SELECT order_id, item_id, item_name, unit_price, quantity, line_total, customization
        FROM order_items
        WHERE order_id IN ($placeholders)
        ORDER BY order_item_id ASC
    ");
    $itemStmt->execute($orderIds);
    $itemRows = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

    $itemsByOrder = [];
    $recentIds = [];
    foreach ($itemRows as $row) {
        $oid = (int)$row['order_id'];
        $iid = (int)$row['item_id'];
        $itemsByOrder[$oid][] = [
            'item_id'       => $iid,
            'item_name'     => $row['item_name'],
            'unit_price'    => (float)$row['unit_price'],
            'quantity'      => (int)$row['quantity'],
            'line_total'    => (float)$row['line_total'],
            'customization' => $row['customization'],
        ];
        if (!in_array($iid, $recentIds, true)) {
            $recentIds[] = $iid;
        }
    }

    $activeStatuses = ['received', 'preparing', 'ready'];
    $activeOrder = null;
    $formattedOrders = [];

    foreach ($orders as $o) {
        $oid = (int)$o['order_id'];
        $formatted = [
            'order_id'        => $oid,
            'order_no'        => str_pad((string)$oid, 4, '0', STR_PAD_LEFT),
            'order_type'      => $o['order_type'],
            'table_label'     => $o['table_label'],
            'pickup_time'     => $o['pickup_time'],
            'order_status'    => $o['order_status'],
            'subtotal'        => (float)$o['subtotal'],
            'tax'             => (float)$o['tax'],
            'discount'        => (float)$o['discount'],
            'total'           => (float)$o['total'],
            'points_earned'   => (int)$o['points_earned'],
            'points_redeemed' => (int)$o['points_redeemed'],
            'special_notes'   => $o['special_notes'],
            'created_at'      => $o['created_at'],
            'receipt_no'      => $o['receipt_no'],
            'payment_method'  => $o['payment_method'],
            'payment_status'  => $o['payment_status'],
            'paid_at'         => $o['paid_at'],
            'items'           => $itemsByOrder[$oid] ?? [],
        ];

        if ($activeOrder === null && in_array($o['order_status'], $activeStatuses, true)) {
            $activeOrder = $formatted;
        }
        $formattedOrders[] = $formatted;
    }

    echo json_encode([
        'ok'           => true,
        'active_order' => $activeOrder,
        'orders'       => $formattedOrders,
        'recent_ids'   => array_slice($recentIds, 0, 12),
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error while loading orders.']);
}