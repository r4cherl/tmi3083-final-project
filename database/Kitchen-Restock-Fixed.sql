-- FusionConnect. One-time local sample restock for the upgraded XAMPP database.
-- Select fusion_db first. Back up before import. Sample prices are fictional.
-- Requires admin_v10.sql and 01_connect.sql. Existing recipes and menu flags stay unchanged.
SET time_zone='+08:00';
CREATE TABLE IF NOT EXISTS fc_restock_batches (
 batch_name VARCHAR(40) PRIMARY KEY, applied_at DATETIME NOT NULL
) ENGINE=InnoDB;

DROP TEMPORARY TABLE IF EXISTS fc_supply_plan;
CREATE TEMPORARY TABLE fc_supply_plan (
 ingredient VARCHAR(100) PRIMARY KEY, unit_name VARCHAR(20), added DECIMAL(13,3),
 supplier_name VARCHAR(80), days_ago INT, category_name VARCHAR(40), cost_rm DECIMAL(10,2)
) ENGINE=InnoDB;
-- NULL supplier represents an opening count, not a purchase expense.
INSERT INTO fc_supply_plan VALUES
('Chicken','kg',40,'CCK',0,'Meat & fish',480.00),
('Rice','kg',50,'E-Mart',0,'Dry goods',180.00),
('Cooking oil','L',18,'E-Mart',1,'Dry goods',122.40),
('Tea','kg',3,NULL,NULL,NULL,NULL),
('Coffee','kg',5,'Everrise',4,'Beverages',245.00),
('Milk','L',24,'Everrise',0,'Dairy',172.80),
('Lemon','pcs',120,NULL,NULL,NULL,NULL),
('Lychee','kg',8,NULL,NULL,NULL,NULL),
('Syrup','L',12,NULL,NULL,NULL,NULL),
('Soda','L',24,NULL,NULL,NULL,NULL),
('Milo','kg',6,NULL,NULL,NULL,NULL),
('Potatoes','kg',25,'E-Mart',3,'Produce',100.00),
('Cheese','kg',8,'Everrise',1,'Dairy',256.00),
('Lamb','kg',14,NULL,NULL,NULL,NULL),
('Fish','kg',20,NULL,NULL,NULL,NULL),
('Prawns','kg',16,'CCK',2,'Meat & fish',576.00),
('Squid','kg',12,'CCK',7,'Meat & fish',324.00),
('Beef','kg',20,'CCK',5,'Meat & fish',700.00),
('Pasta','kg',18,'Everrise',6,'Dry goods',180.00),
('Cream','L',10,'Everrise',8,'Dairy',180.00),
('Bread','pcs',80,NULL,NULL,NULL,NULL),
('Eggs','pcs',240,'CCK',3,'Dry goods',132.00),
('Kangkung','kg',12,NULL,NULL,NULL,NULL),
('Mantou','pcs',100,NULL,NULL,NULL,NULL),
('Kaya','kg',4,NULL,NULL,NULL,NULL),
('Clams','kg',12,NULL,NULL,NULL,NULL),
('Apples','kg',15,NULL,NULL,NULL,NULL),
('Watermelon','kg',40,NULL,NULL,NULL,NULL),
('Cincau','kg',8,NULL,NULL,NULL,NULL),
('Bottled water','pcs',120,NULL,NULL,NULL,NULL),
('Vegetables','kg',20,NULL,NULL,NULL,NULL),
('Butter','kg',8,'Everrise',2,'Dairy',232.00),
('Garlic','kg',4,NULL,NULL,NULL,NULL),
('Red onions','kg',12,'E-Mart',4,'Produce',54.00),
('Shallots','kg',6,NULL,NULL,NULL,NULL),
('Ginger','kg',3,NULL,NULL,NULL,NULL),
('Fresh turmeric','kg',2,NULL,NULL,NULL,NULL),
('Lemongrass','kg',3,NULL,NULL,NULL,NULL),
('Red chillies','kg',5,NULL,NULL,NULL,NULL),
('Bird eye chillies','kg',2,NULL,NULL,NULL,NULL),
('Dried chillies','kg',3,NULL,NULL,NULL,NULL),
('Cabbage','kg',10,'E-Mart',6,'Produce',40.00),
('Carrots','kg',8,NULL,NULL,NULL,NULL),
('Cucumbers','kg',12,NULL,NULL,NULL,NULL),
('Tomatoes','kg',9,NULL,NULL,NULL,NULL),
('Lettuce','kg',6,NULL,NULL,NULL,NULL),
('Spring onions','kg',2,NULL,NULL,NULL,NULL),
('Coriander','kg',1,NULL,NULL,NULL,NULL),
('Mushrooms','kg',5,NULL,NULL,NULL,NULL),
('Green beans','kg',6,NULL,NULL,NULL,NULL),
('Bean sprouts','kg',4,NULL,NULL,NULL,NULL),
('Chicken wings','kg',18,'CCK',9,'Meat & fish',252.00),
('Chicken breast','kg',15,NULL,NULL,NULL,NULL),
('Beef bones','kg',12,NULL,NULL,NULL,NULL),
('Anchovies','kg',4,NULL,NULL,NULL,NULL),
('Peanuts','kg',5,NULL,NULL,NULL,NULL),
('Tom yum paste','kg',3,NULL,NULL,NULL,NULL),
('Belacan','kg',2,NULL,NULL,NULL,NULL),
('Plain flour','kg',20,NULL,NULL,NULL,NULL),
('Corn starch','kg',6,NULL,NULL,NULL,NULL),
('Breadcrumbs','kg',8,NULL,NULL,NULL,NULL),
('Sugar','kg',18,'E-Mart',8,'Dry goods',55.80),
('Salt','kg',5,NULL,NULL,NULL,NULL),
('Black pepper','kg',1,NULL,NULL,NULL,NULL),
('Curry powder','kg',3,NULL,NULL,NULL,NULL),
('Condensed milk','kg',10,NULL,NULL,NULL,NULL),
('Soy sauce','L',6,NULL,NULL,NULL,NULL),
('Oyster sauce','L',5,NULL,NULL,NULL,NULL),
('Chilli sauce','L',8,NULL,NULL,NULL,NULL),
('Mayonnaise','L',5,NULL,NULL,NULL,NULL),
('Coconut milk','L',12,NULL,NULL,NULL,NULL),
('Evaporated milk','L',10,NULL,NULL,NULL,NULL),
('Orange concentrate','L',6,NULL,NULL,NULL,NULL),
('Peach syrup','L',5,NULL,NULL,NULL,NULL),
('Limes','pcs',90,NULL,NULL,NULL,NULL),
('Calamansi','pcs',150,NULL,NULL,NULL,NULL),
('Burger buns','pcs',60,NULL,NULL,NULL,NULL),
('Cheese slices','pcs',100,NULL,NULL,NULL,NULL);
DELIMITER //
BEGIN NOT ATOMIC
 DECLARE done INT DEFAULT 0;
 DECLARE item_key, purchase_key, lock_key, age_days INT;
 DECLARE qty DECIMAL(13,3);
 DECLARE vendor_name, group_name VARCHAR(80);
 DECLARE paid_rm DECIMAL(10,2);
 DECLARE supplies CURSOR FOR
   SELECT i.ingredient_id,s.added,s.supplier_name,s.days_ago,s.category_name,s.cost_rm
   FROM fc_supply_plan s JOIN ingredients i ON i.name=s.ingredient
   WHERE i.archived=0 AND i.unit=s.unit_name ORDER BY s.supplier_name IS NOT NULL, s.days_ago DESC,i.ingredient_id;
 DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT id INTO lock_key FROM admin_booking_settings WHERE id=1 FOR UPDATE;
 IF lock_key IS NULL THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Missing admin settings. Check the selected database.';
 ELSEIF EXISTS (SELECT 1 FROM fc_restock_batches WHERE batch_name='FC_KITCHEN_01') THEN
   ROLLBACK;
   -- Already applied. No changes needed.
 ELSE
   IF EXISTS (SELECT 1 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()
       AND EVENT_OBJECT_TABLE IN ('ingredients','stock_purchases','stock_movements')) THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Custom inventory triggers detected. No restock applied.';
   END IF;
   -- Skip archived items and mismatched units instead of changing existing definitions.
   INSERT INTO ingredients(name,unit,stock_qty,min_qty)
   SELECT s.ingredient,s.unit_name,0,IF(s.unit_name='pcs',10,GREATEST(0.1,ROUND(s.added/8,2)))
   FROM fc_supply_plan s LEFT JOIN ingredients i ON i.name=s.ingredient WHERE i.ingredient_id IS NULL;
   OPEN supplies;
   supply_loop: LOOP
     FETCH supplies INTO item_key,qty,vendor_name,age_days,group_name,paid_rm;
     IF done THEN LEAVE supply_loop; END IF;
     SET purchase_key=NULL;
     IF vendor_name IS NOT NULL THEN
       INSERT INTO stock_purchases(ingredient_id,purchase_day,quantity,supplier,category,amount)
       VALUES(item_key,CURDATE()-INTERVAL age_days DAY,qty,vendor_name,group_name,paid_rm);
       SET purchase_key=LAST_INSERT_ID();
     END IF;
     UPDATE ingredients SET stock_qty=stock_qty+qty WHERE ingredient_id=item_key;
     INSERT INTO stock_movements(ingredient_id,change_qty,reason,purchase_id,created_at)
     VALUES(item_key,qty,IF(purchase_key IS NULL,'Sample opening stock','Delivery'),purchase_key,
       NOW()-INTERVAL COALESCE(age_days,0) DAY);
   END LOOP;
   CLOSE supplies;
   INSERT INTO fc_restock_batches VALUES('FC_KITCHEN_01',NOW());
   COMMIT;
 END IF;
END//
DELIMITER ;
DROP TEMPORARY TABLE fc_supply_plan;
