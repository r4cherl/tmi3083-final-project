<?php

if (!defined('ADMIN_PAGE')) {
    exit;
}

// 1. Load dishes in the same order as their menu categories.
function adminData()
{
    $sql = "
        SELECT name
        FROM categories
        ORDER BY sort_order
    ";

    $categories = runQuery($sql)->fetchAll(PDO::FETCH_COLUMN);

    $sql = "
        SELECT
            m.item_id AS id,
            m.name,
            m.description,
            c.name AS category,
            m.price,
            m.is_available
        FROM menu_items m
        JOIN categories c ON c.category_id = m.category_id
        ORDER BY c.sort_order, m.name
    ";

    $dishes = runQuery($sql)->fetchAll();

    foreach ($dishes as &$dish) {
        $dish['price'] = (float) $dish['price'];
        $dish['off'] = !$dish['is_available'];
    }

    unset($dish);

    // 2. Keep archived ingredients out of the current stock list.
    $stock = [];
    $archived = [];

    $sql = "
        SELECT *
        FROM ingredients
        ORDER BY name
    ";

    $items = runQuery($sql);

    foreach ($items as $item) {
        $row = [
            $item['name'],
            (float) $item['stock_qty'],
            (float) $item['min_qty'],
            $item['unit'],
            (int) $item['ingredient_id']
        ];

        if ($item['archived']) {
            $archived[] = $row;
        } else {
            $stock[] = $row;
        }
    }

    // 3. Return only the member details needed by the admin pages.
    $sql = "
        SELECT
            user_id,
            full_name,
            email,
            loyalty_points,
            status,
            created_at
        FROM users
        WHERE role = 'member'
        ORDER BY user_id DESC
    ";

    $members = runQuery($sql)->fetchAll();

    // 4. Group the dishes by order number.
    $lines = [];

    $sql = "
        SELECT
            i.order_id,
            i.item_name,
            i.quantity,
            i.line_total,
            c.name AS category
        FROM order_items i
        LEFT JOIN menu_items m ON m.item_id = i.item_id
        LEFT JOIN categories c ON c.category_id = m.category_id
    ";

    foreach (runQuery($sql) as $row) {
        $lines[$row['order_id']][] = [
            'name' => $row['item_name'],
            'qty' => (int) $row['quantity'],
            'amount' => (float) $row['line_total'],
            'category' => $row['category']
        ];
    }

    // 5. Count each order once, even when it has more than one dish.
    $sql = "
        SELECT
            o.order_id,
            o.user_id,
            u.full_name,
            o.order_status,
            o.total,
            o.created_at,
            p.status,
            p.method,
            p.receipt_no,
            p.amount,
            COALESCE(p.paid_at, o.created_at) AS event_time
        FROM orders o
        JOIN users u ON u.user_id = o.user_id
        LEFT JOIN payments p ON p.order_id = o.order_id
        ORDER BY event_time DESC, o.order_id DESC
    ";

    $orders = [];

    foreach (runQuery($sql) as $row) {
        $id = (int) $row['order_id'];

        $orders[] = [
            'id' => $id,
            'user' => (int) $row['user_id'],
            'customer' => $row['full_name'],
            'date' => substr($row['event_time'], 0, 10),
            'time' => substr($row['event_time'], 11, 5),
            'placed' => strtotime($row['created_at']),
            'amount' => (float) ($row['amount'] ?? $row['total']),
            'paid' => $row['status'] === 'success' && $row['order_status'] !== 'cancelled',
            'payment' => $row['status'] ?? 'unpaid',
            'status' => $row['order_status'],
            'receipt' => $row['receipt_no'] ?? 'No receipt',
            'method' => ucwords(str_replace('_', ' ', $row['method'] ?? 'Unpaid')),
            'items' => $lines[$id] ?? []
        ];
    }

    // 6. Keep member bookings and phone bookings in the same list.
    $sql = "
        SELECT
            r.*,
            COALESCE(r.guest_name, u.full_name) AS customer,
            COALESCE(r.guest_phone, u.phone, '') AS contact
        FROM reservations r
        LEFT JOIN users u ON r.user_id = u.user_id
        ORDER BY reserve_date, reserve_time, reservation_id
    ";

    $bookings = [];

    foreach (runQuery($sql) as $r) {
        $bookings[] = [
            'id' => count($bookings),
            'key' => (int) $r['reservation_id'],
            'date' => $r['reserve_date'],
            'time' => substr($r['reserve_time'], 0, 5),
            'duration' => (int) $r['duration_minutes'],
            'guests' => (int) $r['pax'],
            'name' => $r['customer'] ?? 'Guest',
            'phone' => $r['contact'],
            'note' => $r['notes'] ?? '',
            'source' => $r['booking_source'],
            'state' => ucfirst(str_replace('_', '-', $r['status']))
        ];
    }

    // 7. Get the opening hours and booking limits.
    $sql = "
        SELECT *
        FROM admin_booking_settings
        WHERE id = 1
    ";

    $r = runQuery($sql)->fetch();

    if (!$r) {
        throw new RuntimeException('Settings missing');
    }

    $hours = [
        'open' => substr($r['opens'], 0, 5),
        'close' => substr($r['closes'], 0, 5),
        'step' => (int) $r['step_minutes'],
        'duration' => (int) $r['duration_minutes'],
        'capacity' => (int) $r['capacity'],
        'closed' => $r['closed_days'] === ''
            ? []
            : array_map('intval', explode(',', $r['closed_days']))
    ];

    // 8. Show the latest 500 actions, starting with the newest.
    $historyRows = [];

    $sql = "
        SELECT
            a.created_at,
            a.action,
            a.details,
            u.full_name
        FROM audit_logs a
        LEFT JOIN users u ON u.user_id = a.user_id
        ORDER BY a.log_id DESC
        LIMIT 500
    ";

    foreach (runQuery($sql) as $log) {
        [$item, $note] = array_pad(explode(' | ', $log['details'] ?? '', 2), 2, '');

        $historyRows[] = [
            $log['created_at'],
            $log['action'],
            $item,
            $note,
            $log['full_name'] ?? 'System'
        ];
    }

    return compact(
        'categories',
        'dishes',
        'stock',
        'archived',
        'members',
        'orders',
        'bookings',
        'hours',
        'historyRows'
    );
}
