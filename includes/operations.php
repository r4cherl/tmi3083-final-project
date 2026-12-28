<?php
// Shared by checkout, kitchen and admin. All quantities use the ingredient's own unit.
date_default_timezone_set('Asia/Kuala_Lumpur');

function dbq($sql, $params = []) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function checkValue($ok, $message = 'Check the entered values.') {
    if (!$ok) throw new InvalidArgumentException($message);
}

function cleanText($v, $limit, $required = true) {
    checkValue(is_string($v));
    $v = trim($v);
    checkValue((!$required || $v !== '') && mb_strlen($v) <= $limit && !preg_match('/[<>]/u', $v));
    return $v;
}

function wholeNumber($v, $max = 999999999) {
    checkValue(filter_var($v, FILTER_VALIDATE_INT) !== false && $v >= 1 && $v <= $max);
    return (int)$v;
}

function numberField($v, $places = 3, $minimum = 0) {
    checkValue(is_numeric($v) && preg_match('/^\d{1,8}(\.\d{1,'.$places.'})?$/D', (string)$v)
        && $v >= $minimum, 'Check the quantity or price.');
    return (float)$v;
}

// A single lock for short inventory writes prevents two orders taking the same portion.
// Take it first, inside the transaction. Never hold this lock during mail or browser IO.
function lockOperations() {
    checkValue(dbq('SELECT id FROM admin_booking_settings WHERE id=1 FOR UPDATE')->fetchColumn(),
        'Import the reservation settings first.');
}

function moveStock($id, $delta, $reason, $order = null, $purchase = null) {
    $delta = round($delta, 3);
    if ($delta == 0) return;
    $row = dbq('SELECT * FROM ingredients WHERE ingredient_id=? FOR UPDATE', [$id])->fetch();
    checkValue($row && !$row['archived'], 'Ingredient unavailable.');
    $remaining = round($row['stock_qty'] + $delta, 3);
    checkValue($remaining >= 0, 'Not enough '.$row['name'].'. Reduce the quantity or check stock.');
    checkValue($row['unit'] !== 'pcs' || $delta == floor($delta), 'Pieces must be whole numbers.');
    dbq('UPDATE ingredients SET stock_qty=? WHERE ingredient_id=?', [$remaining,$id]);
    dbq('INSERT INTO stock_movements (ingredient_id,change_qty,reason,order_id,purchase_id)
         VALUES (?,?,?,?,?)', [$id,$delta,$reason,$order,$purchase]);
}

// Combine shared ingredients from every line of the cart before deducting anything.
function consumeOrder($id) {
    $rows = dbq('SELECT r.ingredient_id, SUM(r.qty_required*l.quantity) amount
        FROM order_items l JOIN menu_item_ingredients r ON l.item_id=r.item_id
        WHERE l.order_id=? GROUP BY r.ingredient_id ORDER BY r.ingredient_id', [$id]);
    foreach ($rows as $row) moveStock($row['ingredient_id'], -$row['amount'], 'Sale', $id);
}
