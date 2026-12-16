-- import database: mysql -u root -p fusion_db < database\schema.sql

-- ** means requirerd in rubric, none is our team propose solution


-- 1. USERS** (members, admin, etc) 
CREATE TABLE users (
  user_id        INT AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  phone          VARCHAR(20),
  gender         ENUM('male','female'),
  birthday       DATE,
  role           ENUM('member','admin') NOT NULL DEFAULT 'member',
  loyalty_points INT NOT NULL DEFAULT 0,
  status         ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2.MENU**(Chef's Special, Western, Pasta, All Day Brunch, Side, Nasi Ulam, Iced Drinks, Soda Drinks)
CREATE TABLE categories (
  category_id   INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(60) NOT NULL UNIQUE,
  sort_order    INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE menu_items (
  item_id       INT AUTO_INCREMENT PRIMARY KEY,
  category_id   INT NOT NULL,
  name          VARCHAR(120) NOT NULL,
  description   TEXT,
  price         DECIMAL(10,2) NOT NULL CHECK (price >= 0),
  image_path    VARCHAR(255) NULL,
  is_halal      TINYINT(1) NOT NULL DEFAULT 1,
  is_available  TINYINT(1) NOT NULL DEFAULT 1,    -- admin/kitchen can mark Sold Out
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(category_id),
  INDEX idx_item_name (name)
) ENGINE=InnoDB;

-- 4. TABLES & RESERVATIONS 
CREATE TABLE restaurant_tables (
  table_id   INT AUTO_INCREMENT PRIMARY KEY,
  label      VARCHAR(10) NOT NULL UNIQUE,         -- T-01
  capacity   INT NOT NULL,
  status     ENUM('available','occupied','reserved') NOT NULL DEFAULT 'available'
) ENGINE=InnoDB;

CREATE TABLE reservations (
  reservation_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  table_id       INT NULL,
  reserve_date   DATE NOT NULL,
  reserve_time   TIME NOT NULL,
  pax            INT NOT NULL CHECK (pax > 0),
  notes          VARCHAR(255) NULL,
  status         ENUM('pending','approved','rejected','cancelled','arrived') NOT NULL DEFAULT 'pending',
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)  REFERENCES users(user_id),
  FOREIGN KEY (table_id) REFERENCES restaurant_tables(table_id)
) ENGINE=InnoDB;

-- 3. ORDERS & PAYMENTS** 
CREATE TABLE orders (
  order_id        INT AUTO_INCREMENT PRIMARY KEY,
  user_id         INT NOT NULL,                   -- only members can check out
  reservation_id  INT NULL,                       -- set when it is a pre-order
  order_type      ENUM('dine_in','takeaway','pre_order') NOT NULL DEFAULT 'takeaway',
  table_label     VARCHAR(10) NULL,
  pickup_time     DATETIME NULL,
  order_status    ENUM('received','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'received',
  subtotal        DECIMAL(10,2) NOT NULL,
  tax             DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount        DECIMAL(10,2) NOT NULL DEFAULT 0,
  total           DECIMAL(10,2) NOT NULL,
  points_earned   INT NOT NULL DEFAULT 0,
  points_redeemed INT NOT NULL DEFAULT 0,
  special_notes   VARCHAR(255) NULL,
  created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,  -- date + time for transaction view
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id),
  INDEX idx_order_date (created_at),
  INDEX idx_order_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  order_item_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id      INT NOT NULL,
  item_id       INT NOT NULL,
  item_name     VARCHAR(120) NOT NULL,            -- snapshot
  unit_price    DECIMAL(10,2) NOT NULL,           -- snapshot at time of purchase
  quantity      INT NOT NULL CHECK (quantity > 0),
  line_total    DECIMAL(10,2) NOT NULL,
  customization VARCHAR(255) NULL,                -- spice level, sauce, etc.
  FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id)  REFERENCES menu_items(item_id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  payment_id     INT AUTO_INCREMENT PRIMARY KEY,
  order_id       INT NOT NULL UNIQUE,
  receipt_no     VARCHAR(30) NOT NULL UNIQUE,     -- e.g. FUS-20261208-0001
  method         ENUM('tng_ewallet','grabpay','applepay','card','fpx','pay_at_counter') NOT NULL,
  amount         DECIMAL(10,2) NOT NULL,
  status         ENUM('pending','success','failed','refunded') NOT NULL DEFAULT 'pending',
  reference      VARCHAR(60) NULL,                -- dummy transaction ref
  paid_at        DATETIME NULL,
  FOREIGN KEY (order_id) REFERENCES orders(order_id),
  INDEX idx_pay_date (paid_at)
) ENGINE=InnoDB;

-- 4. INVENTORY 
CREATE TABLE ingredients (
  ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL UNIQUE,
  unit          VARCHAR(20) NOT NULL,             -- kg, pcs, L
  stock_qty     DECIMAL(10,2) NOT NULL DEFAULT 0,
  min_qty       DECIMAL(10,2) NOT NULL DEFAULT 0, -- low-stock threshold
  updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE menu_item_ingredients (
  item_id        INT NOT NULL,
  ingredient_id  INT NOT NULL,
  qty_required   DECIMAL(10,3) NOT NULL,
  PRIMARY KEY (item_id, ingredient_id),
  FOREIGN KEY (item_id) REFERENCES menu_items(item_id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(ingredient_id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- 6. LOYALTY 
CREATE TABLE loyalty_rewards (
  reward_id       INT AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(100) NOT NULL,
  points_required INT NOT NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE loyalty_transactions (
  loyalty_id  INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  order_id    INT NULL,
  reward_id   INT NULL,
  points      INT NOT NULL,                       -- +earn / -redeem
  type        ENUM('earn','redeem') NOT NULL,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)   REFERENCES users(user_id),
  FOREIGN KEY (order_id)  REFERENCES orders(order_id),
  FOREIGN KEY (reward_id) REFERENCES loyalty_rewards(reward_id)
) ENGINE=InnoDB;

-- 7. SECURITY SUPPORT 
CREATE TABLE login_attempts (                     -- rate limiting / brute-force (SEC-06)
  attempt_id   INT AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(150) NOT NULL,
  ip_address   VARCHAR(45) NOT NULL,
  success      TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt (email, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (                         -- SEC-10
  log_id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NULL,
  action      VARCHAR(100) NOT NULL,              -- e.g. 'PRICE_UPDATE', 'MENU_DELETE'
  details     VARCHAR(255) NULL,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE email_notifications (                -- proof emails were sent (rubric: system notification)
  email_id   INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NULL,
  order_id   INT NULL,
  subject    VARCHAR(150) NOT NULL,
  sent_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  status     ENUM('sent','failed') NOT NULL DEFAULT 'sent',
  FOREIGN KEY (user_id)  REFERENCES users(user_id) ON DELETE SET NULL,
  FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- SEED DATA (from the REAL MENU ON FUSION UMAI WEBSITE)
-- =====================================================
-- Menu data: import fusion_menu_seed.sql after this file.

INSERT INTO restaurant_tables (label, capacity) VALUES
 ('T-01',4),('T-02',4),('T-03',4),('T-04',6),('T-05',6);

INSERT INTO loyalty_rewards (name, points_required) VALUES
 ('Free Teh Tarik',300),('RM5 Discount',500),('Free Side Dish',800);

-- ADMIN ACCOUNT: do NOT insert a hand-typed password.
-- In PHP run:  echo password_hash('YourAdminPass!', PASSWORD_DEFAULT);
-- then paste the output below:
-- INSERT INTO users (full_name,email,password_hash,role)
-- VALUES ('Owner Admin','admin@fusion.local','<PASTE_HASH_HERE>','admin');
