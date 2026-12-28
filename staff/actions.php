<?php
if (!defined('STAFF_API')) exit;

function kitchenWrite($action,$f) {
    $id = wholeNumber($f['id']);
    if ($action === 'adjust') {
        $row = dbq('SELECT * FROM ingredients WHERE ingredient_id=? FOR UPDATE',[$id])->fetch();
        checkValue($row && $row['stock_qty'] == $f['expected'], 'Stock changed. Close and reopen the form.');
        $qty = numberField($f['qty']);
        $delta = round($qty - $row['stock_qty'],3);
        checkValue(in_array($f['reason'], ['Physical count','Wastage','Spoilage'],true));
        checkValue($delta != 0 && ($delta < 0 || $f['reason']==='Physical count'), 'Check the remaining quantity.');
        moveStock($id,$delta,$f['reason']);
        return;
    }

    checkValue($action==='advance');
    $o = dbq("SELECT o.* FROM orders o JOIN payments p USING(order_id)
              WHERE o.order_id=? AND p.status='success' FOR UPDATE",[$id])->fetch();
    checkValue($o && $o['order_status']===$f['expected'], 'Order changed. Check the current queue.');
    if ($o['order_status']==='received') {
        if ($o['reservation_id']) {
            checkValue(dbq("SELECT 1 FROM reservations WHERE reservation_id=? AND status IN ('approved','arrived')
                AND TIMESTAMP(reserve_date,reserve_time)<=DATE_ADD(NOW(),INTERVAL 20 MINUTE)",[$o['reservation_id']])->fetchColumn(),
                'Check the reservation and preparation time.');
        }
        dbq("UPDATE orders SET order_status='preparing' WHERE order_id=?",[$id]);
        return;
    }
    checkValue($o['order_status']==='preparing');
    // Ready finishes kitchen work. It does not confirm pickup or create a second payment.
    $points = (int)floor($o['total']);
    dbq("UPDATE orders SET order_status='ready', ready_at=NOW() WHERE order_id=?",[$id]);
    if ($points && !$o['points_earned'] && !dbq("SELECT 1 FROM loyalty_transactions WHERE order_id=? AND type='earn'",[$id])->fetchColumn()) {
        dbq('UPDATE orders SET points_earned=? WHERE order_id=?',[$points,$id]);
        dbq('UPDATE users SET loyalty_points=loyalty_points+? WHERE user_id=?',[$points,$o['user_id']]);
        dbq("INSERT INTO loyalty_transactions(user_id,order_id,points,type) VALUES(?,?,?,'earn')",[$o['user_id'],$id,$points]);
    }
}

function purchaseWrite($action,$f) {
    global $pdo;
    $id = (int)$f['id'];
    if ($id) {
        $old = dbq('SELECT * FROM stock_purchases WHERE purchase_id=? AND deleted=0 FOR UPDATE',[$id])->fetch();
        checkValue($old && $old['revision']==$f['revision'],'Purchase already changed.');
        if ($action==='deletePurchase') {
            moveStock($old['ingredient_id'],-$old['quantity'],'Reverse purchase',null,$id);
            dbq('UPDATE stock_purchases SET deleted=1 WHERE purchase_id=?',[$id]);
            return;
        }
    }
    checkValue($action==='purchase');
    $ingredient=wholeNumber($f['ingredient']);
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$f['date']);
    checkValue($date && $date->format('Y-m-d')===$f['date'] && $date<=new DateTimeImmutable()
        && $f['date']>='2000-01-01','Choose a valid purchase date.');
    $qty=numberField($f['qty'],3,0.001);
    checkValue(in_array($f['category'],['Meat & fish','Produce','Dry goods','Dairy','Beverages','Other'],true));
    $args=[$ingredient,$f['date'],$qty,cleanText($f['supplier'],80),$f['category'],numberField($f['amount'],2,0.01)];
    if (!$id) {
        dbq('INSERT INTO stock_purchases(ingredient_id,purchase_day,quantity,supplier,category,amount)
            VALUES(?,?,?,?,?,?)',$args);
        $id=(int)$pdo->lastInsertId();
    } else {
        dbq('UPDATE stock_purchases SET ingredient_id=?,purchase_day=?,quantity=?,supplier=?,category=?,amount=?,revision=revision+1
            WHERE purchase_id=?',array_merge($args,[$id]));
        if ($ingredient == $old['ingredient_id']) $qty -= $old['quantity'];
        else moveStock($old['ingredient_id'],-$old['quantity'],'Purchase correction',null,$id);
    }
    moveStock($ingredient,$qty,'Delivery',null,$id);
}

function menuWrite($f) {
    global $pdo;
    $id=(int)$f['id'];
    $name=cleanText($f['name'],120);
    checkValue(!dbq('SELECT 1 FROM menu_items WHERE name=? AND item_id<>? AND removed=0',[$name,$id])->fetchColumn(),'Name already used.');
    checkValue(in_array($f['status'],['Available','Sold out','Disabled'],true));
    $args=[$name,wholeNumber($f['category']),numberField($f['price'],2,0.01),cleanText($f['description'],500,false),
        (int)($f['status']==='Available'),(int)($f['status']==='Disabled')];
    if ($id) {
        dbq('UPDATE menu_items SET name=?,category_id=?,price=?,description=?,is_available=?,hidden=? WHERE item_id=? AND removed=0',array_merge($args,[$id]));
    } else {
        dbq('INSERT INTO menu_items(name,category_id,price,description,is_available,hidden) VALUES(?,?,?,?,?,?)',$args);
        $id=(int)$pdo->lastInsertId();
    }
    dbq('DELETE FROM menu_item_ingredients WHERE item_id=?',[$id]);
    $count=0;
    foreach (dbq('SELECT * FROM ingredients WHERE archived=0') as $r) {
        $k=$r['ingredient_id'];
        $q=numberField($f['q'.$k]??'0');
        if (!$q) continue;
        checkValue($r['unit']!=='pcs' || floor($q)==$q,'Use whole pieces for '.$r['name']);
        dbq('INSERT INTO menu_item_ingredients VALUES(?,?,?)',[$id,$k,$q]);
        $count++;
    }
    checkValue($count>0,'Add at least one ingredient per serving.');
    if (isset($_FILES['photo']) && $_FILES['photo']['error']!==UPLOAD_ERR_NO_FILE) {
        $img=$_FILES['photo'];
        checkValue(!$img['error'] && $img['size']<=2097152,'Photo must be under 2 MB.');
        $type=@getimagesize($img['tmp_name'])[2]??0;
        $ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'][$type]??null;
        checkValue($ext,'Use a JPEG, PNG or WebP image.');
        $path='images/'.bin2hex(random_bytes(14)).'.'.$ext;
        checkValue(move_uploaded_file($img['tmp_name'],__DIR__.'/../wazzaabifusion/'.$path),'Cannot save photo.');
        dbq('UPDATE menu_items SET image_path=? WHERE item_id=?',[$path,$id]);
    }
}

// Also used when the restaurant declines a booking with a prepaid meal.
function cancelUnstartedOrder($id) {
    $row=dbq('SELECT order_status FROM orders WHERE order_id=? FOR UPDATE',[$id])->fetchColumn();
    checkValue($row==='received','Only unstarted orders can be cancelled.');
    foreach(dbq("SELECT * FROM stock_movements WHERE order_id=? AND reason='Sale'",[$id]) as $m)
        moveStock($m['ingredient_id'],-$m['change_qty'],'Cancellation',$id);
    dbq("UPDATE orders SET order_status='cancelled' WHERE order_id=?",[$id]);
    dbq("UPDATE payments SET status=IF(status='success','refunded','failed') WHERE order_id=?",[$id]);
}

function adminWrite($action,$f) {
    switch($action) {
        case 'menu': menuWrite($f); return;
        case 'deleteDish':
            dbq('UPDATE menu_items SET removed=1, is_available=0 WHERE item_id=?',[wholeNumber($f['id'])]);
            return;
        case 'ingredient':
            checkValue(in_array($f['unit'],['g','kg','L','ml','pcs'],true));
            $name=cleanText($f['name'],80);
            checkValue(!dbq('SELECT 1 FROM ingredients WHERE name=?',[$name])->fetchColumn(),'This ingredient already exists.');
            dbq('INSERT INTO ingredients(name,unit,min_qty) VALUES(?,?,?)',[$name,$f['unit'],numberField($f['min'])]);
            return;
        case 'purchase': case 'deletePurchase': purchaseWrite($action,$f); return;
        case 'reward':
            $args=[cleanText($f['name'],100),wholeNumber($f['pts']), (int)($f['state']==='Active')];
            if ($f['id']) dbq('UPDATE loyalty_rewards SET name=?,points_required=?,is_active=? WHERE reward_id=?',array_merge($args,[wholeNumber($f['id'])]));
            else dbq('INSERT INTO loyalty_rewards(name,points_required,is_active) VALUES(?,?,?)',$args);
            return;
        case 'cancel':
            $id=wholeNumber($f['id']);
            cancelUnstartedOrder($id);
            return;
        case 'status': case 'settings': case 'booking':
            saveReservation($action,$f); return;
    }
    checkValue(false,'Unknown action.');
}
