-- Local MariaDB (XAMPP). Select your upgraded project database first.
-- All sales, purchases and accounts in this batch are fictional.
SET time_zone='+08:00';
CREATE TABLE IF NOT EXISTS fc_sample60 (
 kind VARCHAR(15) NOT NULL, row_id INT NOT NULL, PRIMARY KEY(kind,row_id)
) ENGINE=InnoDB;
DELIMITER //
CREATE PROCEDURE fc_add60_v1()
main: BEGIN
 DECLARE n,d,j,c,uid,oid,fid,did,nf,nd,q,lockid INT;
 DECLARE stamp DATETIME;
 DECLARE state VARCHAR(20);
 DECLARE sale_amt DECIMAL(10,2);
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT id INTO lockid FROM admin_booking_settings WHERE id=1 FOR UPDATE;
 IF lockid IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Missing admin settings'; END IF;
 IF EXISTS(SELECT 1 FROM fc_sample60) THEN
   ROLLBACK;
   SELECT 'Already loaded. No duplicate rows added.' AS result;
   LEAVE main;
 END IF;
 IF EXISTS(SELECT 1 FROM users WHERE email LIKE '%@fc60.invalid') OR
 EXISTS(SELECT 1 FROM payments WHERE receipt_no LIKE 'FC60-%') OR
 EXISTS(SELECT 1 FROM stock_purchases WHERE supplier LIKE 'FC60 %') OR
 EXISTS(SELECT 1 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN
 ('users','orders','order_items','payments','reservations','stock_purchases','loyalty_transactions')) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Existing sample tags or custom triggers found. No sample rows added.';
 END IF;
 SELECT COUNT(*) INTO nf FROM menu_items m JOIN categories c1 USING(category_id)
 WHERE removed=0 AND hidden=0 AND price>0 AND c1.name NOT LIKE '%drink%';
 SELECT COUNT(*) INTO nd FROM menu_items m JOIN categories c1 USING(category_id)
 WHERE removed=0 AND hidden=0 AND price>0 AND c1.name LIKE '%drink%';
 IF nf=0 OR nd=0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Food and drink categories required.'; END IF;
 SET n=0;
 WHILE n<100 DO
   INSERT INTO users(full_name,email,password_hash,role,created_at)
   VALUES(CONCAT(ELT(1+MOD(n,10),'Aina','Sarah','Amir','Grace','Daniel','Mira','Farid','Adam','Nur','Zara'),' ',
   ELT(1+FLOOR(n/10),'Tan','Wong','Hamid','Chan','Lee','Yusuf','Lim','Ali','Rahman','Sia')),
   CONCAT('sample',n,'@fc60.invalid'),'!disabled!','member',CURDATE()-INTERVAL (65+MOD(n,15)) DAY);
   INSERT INTO fc_sample60 VALUES('member',LAST_INSERT_ID());
   SET n=n+1;
 END WHILE;
 SET d=59,n=0;
 WHILE d>=0 DO
   SET j=0,c=IF(d=0,24,16+FLOOR(RAND()*9)+IF(WEEKDAY(CURDATE()-INTERVAL d DAY)>=5,8,0));
   WHILE j<c DO
     SET n=n+1;
     SET stamp=IF(d=0,NOW()-INTERVAL (c-j) MINUTE,TIMESTAMP(CURDATE()-INTERVAL d DAY,MAKETIME(ELT(1+FLOOR(RAND()*12),10,11,12,12,13,14,16,17,18,19,19,20),FLOOR(RAND()*60),0)));
     SET state=IF(d=0 AND j>=16,IF(j<20,'preparing','received'),IF(MOD(n,23)=0,'cancelled','completed'));
     SET uid=FLOOR(RAND()*100);
     SELECT user_id INTO uid FROM users WHERE email=CONCAT('sample',uid,'@fc60.invalid');
     SET fid=FLOOR(nf*POW(RAND(),1.6)),did=FLOOR(nd*RAND()),q=IF(RAND()<0.23,2,1);
     INSERT INTO orders(user_id,order_type,table_label,order_status,special_notes,created_at,ready_at,subtotal,total)
     VALUES(uid,IF(MOD(n,2),'takeaway','dine_in'),IF(MOD(n,2),NULL,1+MOD(n,9)),state,'FC60 sample',stamp,
     IF(state='completed',LEAST(NOW(),stamp+INTERVAL 8 MINUTE),NULL),0,0);
     SET oid=LAST_INSERT_ID();
     INSERT INTO fc_sample60 VALUES('order',oid);
     INSERT INTO order_items(order_id,item_id,item_name,unit_price,quantity,line_total)
     SELECT oid,m.item_id,m.name,m.price,q,m.price*q FROM menu_items m JOIN categories ct USING(category_id)
     WHERE removed=0 AND hidden=0 AND m.price>0 AND ct.name NOT LIKE '%drink%' ORDER BY m.item_id LIMIT fid,1;
     INSERT INTO order_items(order_id,item_id,item_name,unit_price,quantity,line_total)
     SELECT oid,m.item_id,m.name,m.price,1,m.price FROM menu_items m JOIN categories ct USING(category_id)
     WHERE removed=0 AND hidden=0 AND m.price>0 AND ct.name LIKE '%drink%' ORDER BY m.item_id LIMIT did,1;
     SELECT SUM(line_total) INTO sale_amt FROM order_items WHERE order_id=oid;
     UPDATE orders SET subtotal=sale_amt,orders.total=sale_amt,points_earned=IF(state='completed',FLOOR(sale_amt),0) WHERE order_id=oid;
     INSERT INTO payments(order_id,receipt_no,method,amount,status,paid_at)
     VALUES(oid,CONCAT('FC60-',oid),ELT(1+MOD(n,4),'card','fpx','tng_ewallet','grabpay'),sale_amt,
     IF(state='cancelled','failed','success'),IF(state='cancelled',NULL,stamp));
     IF j<3 THEN
       INSERT INTO reservations(user_id,reserve_date,reserve_time,pax,status,notes)
       VALUES(uid,IF(d=0,CURDATE()+INTERVAL 1 DAY,CURDATE()-INTERVAL d DAY),ELT(j+1,'12:00','15:00','18:00'),
       2+MOD(n,5),IF(d=0,'pending',ELT(1+MOD(n,6),'rejected','completed','completed','no_show','completed','cancelled')),'FC60 sample');
       INSERT INTO fc_sample60 VALUES('booking',LAST_INSERT_ID());
     END IF;
     SET j=j+1;
   END WHILE;
   SET d=d-1;
 END WHILE;
 INSERT INTO loyalty_transactions(user_id,order_id,points,type,created_at)
 SELECT o.user_id,o.order_id,o.points_earned,'earn',o.ready_at FROM orders o JOIN fc_sample60 s ON s.kind='order' AND s.row_id=o.order_id WHERE o.points_earned>0;
 UPDATE users u JOIN fc_sample60 s ON s.kind='member' AND s.row_id=u.user_id
 SET u.loyalty_points=(SELECT COALESCE(SUM(o.points_earned),0) FROM orders o WHERE o.user_id=u.user_id);
 -- Historical supplies were consumed before this demo. Leave actual inventory alone.
 INSERT INTO stock_purchases(ingredient_id,purchase_day,quantity,supplier,category,amount)
 SELECT i.ingredient_id,CURDATE()-INTERVAL (59-15*a.period_no) DAY,a.qty,
 CONCAT('FC60 ',ELT(1+MOD(i.ingredient_id,3),'Borneo Grocer','Fresh Supply','Bintulu Market')),
 CASE WHEN i.name IN ('Chicken','Beef','Prawns','Lamb','Fish','Squid','Clams') THEN 'Meat & fish'
 WHEN i.name IN ('Milk','Butter','Cheese','Cream') THEN 'Dairy'
 WHEN i.name IN ('Rice','Pasta','Cooking oil','Bread') THEN 'Dry goods'
 WHEN i.name IN ('Tea','Coffee','Soda','Syrup','Milo') THEN 'Beverages' ELSE 'Produce' END,
 GREATEST(0.01,ROUND(a.qty*CASE WHEN i.unit IN ('ml','g') THEN 0.015 WHEN i.unit='pcs' THEN 0.65
 WHEN i.name='Chicken' THEN 12 WHEN i.name='Rice' THEN 3.5 WHEN i.name IN ('Beef','Lamb','Prawns') THEN 35 ELSE 9 END,2))
 FROM (SELECT r.ingredient_id,FLOOR((59-DATEDIFF(CURDATE(),o.created_at))/15) period_no,SUM(r.qty_required*l.quantity) qty
 FROM orders o JOIN fc_sample60 s ON s.kind='order' AND s.row_id=o.order_id JOIN order_items l USING(order_id)
 JOIN menu_item_ingredients r USING(item_id) WHERE o.order_status='completed'
 GROUP BY r.ingredient_id,period_no) a JOIN ingredients i USING(ingredient_id) WHERE i.archived=0 AND a.qty>0;
 INSERT INTO fc_sample60 SELECT 'purchase',purchase_id FROM stock_purchases WHERE supplier LIKE 'FC60 %';
 IF ROW_COUNT()=0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No matching recipes. Check 02_recipes.sql.'; END IF;
 COMMIT;
 SELECT kind,COUNT(*) AS added FROM fc_sample60 GROUP BY kind;
END//
DELIMITER ;
CALL fc_add60_v1();
DROP PROCEDURE fc_add60_v1;
