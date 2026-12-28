-- MariaDB (XAMPP). Apply after schema.sql, fusion_menu_seed.sql and admin_v10.sql.
ALTER TABLE users MODIFY role ENUM('member','admin','kitchen') NOT NULL DEFAULT 'member';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS ready_at DATETIME NULL;
ALTER TABLE menu_items ADD COLUMN IF NOT EXISTS hidden TINYINT NOT NULL DEFAULT 0,
 ADD COLUMN IF NOT EXISTS removed TINYINT NOT NULL DEFAULT 0;
ALTER TABLE ingredients MODIFY stock_qty DECIMAL(13,3) NOT NULL DEFAULT 0,
 MODIFY min_qty DECIMAL(13,3) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS stock_purchases (
 purchase_id INT PRIMARY KEY AUTO_INCREMENT,
 ingredient_id INT NOT NULL,
 purchase_day DATE NOT NULL,
 quantity DECIMAL(13,3) NOT NULL,
 supplier VARCHAR(80) NOT NULL,
 category VARCHAR(40) NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 revision INT NOT NULL DEFAULT 1,
 deleted TINYINT NOT NULL DEFAULT 0,
 FOREIGN KEY(ingredient_id) REFERENCES ingredients(ingredient_id),
 INDEX (purchase_day)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS stock_movements (
 movement_id INT PRIMARY KEY AUTO_INCREMENT,
 ingredient_id INT NOT NULL,
 change_qty DECIMAL(13,3) NOT NULL,
 reason VARCHAR(100) NOT NULL,
 order_id INT NULL,
 purchase_id INT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(ingredient_id) REFERENCES ingredients(ingredient_id),
 FOREIGN KEY(order_id) REFERENCES orders(order_id),
 FOREIGN KEY(purchase_id) REFERENCES stock_purchases(purchase_id),
 UNIQUE KEY once_per_order (order_id,ingredient_id,reason)
) ENGINE=InnoDB;

-- Keep a manual sold-out flag separate from recipe availability.
CREATE OR REPLACE VIEW fc_menu AS
SELECT m.item_id,m.category_id,m.name,m.description,m.price,m.image_path,m.is_halal,
 (m.is_available=1 AND EXISTS (SELECT 1 FROM menu_item_ingredients r WHERE r.item_id=m.item_id) AND NOT EXISTS (
    SELECT 1 FROM menu_item_ingredients r JOIN ingredients i USING(ingredient_id)
    WHERE r.item_id=m.item_id AND (i.archived=1 OR i.stock_qty<r.qty_required)
 )) AS is_available
FROM menu_items m WHERE m.removed=0 AND m.hidden=0;
