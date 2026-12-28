<?php
if (!defined('STAFF_API')) exit;

// The kitchen never receives customer details, prices or admin reports.
function staffData($kitchen) {
    $data=['today'=>date('Y-m-d')];
    $data['ingredients']=dbq('SELECT ingredient_id id,name,unit,stock_qty qty,min_qty minimum
        FROM ingredients WHERE archived=0 ORDER BY name')->fetchAll();

    $where=$kitchen ? "WHERE p.status='success' AND (
        (o.order_status='received' AND (o.reservation_id IS NULL OR
            (o.pickup_time<=DATE_ADD(NOW(),INTERVAL 20 MINUTE) AND EXISTS(
                SELECT 1 FROM reservations b WHERE b.reservation_id=o.reservation_id AND b.status IN ('approved','arrived')))))
        OR o.order_status='preparing'
        OR (o.order_status='ready' AND DATE(COALESCE(o.ready_at,o.created_at))=CURDATE()))" : '';
    $extra=$kitchen?'':',o.user_id uid,u.full_name customer,p.status payment,ROUND(o.total*100) amount,COALESCE(o.ready_at,p.paid_at,o.created_at) saleTime';
    $data['orders']=dbq("SELECT o.order_id id,o.order_status status,o.order_type kind,o.table_label label,
        o.created_at stamp,o.special_notes note,COALESCE(o.pickup_time,DATE_ADD(o.created_at,INTERVAL 20 MINUTE)) due
        $extra FROM orders o LEFT JOIN payments p USING(order_id) JOIN users u ON u.user_id=o.user_id
        $where ORDER BY o.order_id DESC")->fetchAll();

    $lines=[];
    foreach(dbq("SELECT l.order_id,l.item_name name,l.quantity qty,l.customization custom
        FROM order_items l JOIN orders o USING(order_id) LEFT JOIN payments p USING(order_id)
        $where ORDER BY l.order_item_id") as $line)
        $lines[$line['order_id']][]=$line;
    foreach($data['orders'] as &$o) $o['lines']=$lines[$o['id']]??[];

    if ($kitchen) {
        $data['activity']=dbq("SELECT CONCAT(m.created_at,' · ',i.name,' ',m.change_qty,' ',i.unit,' · ',m.reason)
            FROM stock_movements m JOIN ingredients i USING(ingredient_id)
            ORDER BY m.movement_id DESC LIMIT 50")->fetchAll(PDO::FETCH_COLUMN);
        $data['out']=dbq("SELECT m.name FROM fc_menu m JOIN menu_items x USING(item_id)
            WHERE m.is_available=0 AND x.is_available=1")->fetchAll(PDO::FETCH_COLUMN);
        return $data;
    }

    $data['people']=dbq("SELECT user_id id,full_name name,email,phone,loyalty_points pts FROM users
        WHERE role='member' ORDER BY user_id DESC")->fetchAll();
    $history=[];
    foreach(dbq('SELECT * FROM loyalty_transactions ORDER BY loyalty_id DESC') as $t) {
        if (count($history[$t['user_id']]??[])<12)
            $history[$t['user_id']][]=$t['created_at'].' · '.$t['type'].' · '.$t['points'].' pts';
    }
    foreach($data['people'] as &$m) $m['history']=$history[$m['id']]??[];

    $data['bookings']=dbq("SELECT r.reservation_id id,
        (SELECT MAX(o.order_id) FROM orders o WHERE o.reservation_id=r.reservation_id AND o.order_status<>'cancelled') meal,
        COALESCE(r.guest_name,u.full_name,'Guest') name,
        COALESCE(r.guest_phone,u.phone,'') phone,r.booking_source source,r.notes note,r.reserve_date date,
        LEFT(r.reserve_time,5) time,r.status,r.pax guests FROM reservations r LEFT JOIN users u USING(user_id)
        ORDER BY (r.reserve_date>=CURRENT_DATE) DESC, IF(r.reserve_date>=CURRENT_DATE,r.reserve_date,NULL),
        r.reserve_date DESC,r.reserve_time")->fetchAll();
    $data['hours']=dbq('SELECT * FROM admin_booking_settings WHERE id=1')->fetch();
    $data['logs']=dbq('SELECT CONCAT(created_at," · ",action," · ",details) FROM audit_logs ORDER BY log_id DESC LIMIT 60')->fetchAll(PDO::FETCH_COLUMN);
    $data['rewards']=dbq('SELECT name,points_required,is_active,reward_id FROM loyalty_rewards ORDER BY reward_id DESC')->fetchAll(PDO::FETCH_NUM);
    $data['groups']=dbq('SELECT category_id id,name FROM categories ORDER BY sort_order')->fetchAll();
    $data['menu']=dbq("SELECT m.item_id id,m.name,m.description,m.category_id category,ROUND(m.price*100) price,
        IF(c.name LIKE '%drink%','Drinks','Food') type,
        IF(m.hidden,'Disabled',IF(m.is_available,'Available','Sold out')) status,v.is_available effective
        FROM menu_items m JOIN categories c USING(category_id) LEFT JOIN fc_menu v USING(item_id)
        WHERE removed=0 ORDER BY m.item_id DESC")->fetchAll();
    $recipes=[];
    foreach (dbq('SELECT * FROM menu_item_ingredients') as $r)
        $recipes[$r['item_id']][$r['ingredient_id']]=(float)$r['qty_required'];
    foreach ($data['menu'] as &$item) $item['recipe']=$recipes[$item['id']]??[];
    $data['purchases']=dbq("SELECT p.purchase_id id,p.revision,p.purchase_day date,p.ingredient_id ingredient,
        i.name item,i.unit,p.quantity qty,p.supplier,p.category,ROUND(p.amount*100) amount
        FROM stock_purchases p JOIN ingredients i USING(ingredient_id) WHERE p.deleted=0
        ORDER BY p.purchase_day DESC,p.purchase_id DESC")->fetchAll();
    return $data;
}
