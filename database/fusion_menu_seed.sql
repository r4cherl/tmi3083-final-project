-- import menu database: mysql -u root -p fusion_db < database\fusion_menu_seed.sql 
-- prices come from the official Fusion menu PDF.

SET NAMES utf8mb4;

INSERT INTO categories (category_id, name, sort_order) VALUES
(1, 'Chef''s Special', 1),
(2, 'Western',         2),
(3, 'Pasta',           3),
(4, 'All Day Brunch',  4),
(5, 'Sides',           5),
(6, 'Nasi Ulam',       6),
(7, 'Iced Drinks',     7),
(8, 'Soda Drinks',     8);

-- 1 = Chef's Special
INSERT INTO menu_items (category_id, name, price) VALUES
(1, 'Gepuk Fusion',                  19.90),
(1, 'Gepuk Crispy',                  18.90),
(1, 'Gepuk Crispy Pedas',            18.90),
(1, 'Gepuk Paha Pedas',              19.90),
(1, 'Buttermilk Chicken Fried Rice', 19.90),
(1, 'Buttermilk Prawn Fried Rice',   21.90),
(1, 'Chicken Chop Fried Rice',       21.90),
(1, 'Chicken Rice',                  21.90),
(1, 'Nasi Kukus Ayam Berempah',      21.90),
(1, 'Nasi Kukus Sotong Goreng',      23.90),
(1, 'Seafood Tom Yum',               22.90),
(1, 'Sup Tulang Ala Thai',           18.90);

-- 2 = Western
INSERT INTO menu_items (category_id, name, price) VALUES
(2, 'Crispy Chicken Chop',   21.90),
(2, 'Fish and Chips',        21.90),
(2, 'Grilled Chicken Chop',  23.90),
(2, 'Grilled Chicken Salad', 18.90),
(2, 'Lamb Shoulder Chop',    42.90),
(2, 'Mixed Grill',           38.90);

-- 3 = Pasta
INSERT INTO menu_items (category_id, name, price) VALUES
(3, 'Chicken Carbonara Pasta',         19.90),
(3, 'Crispy Chicken Buttermilk Pasta', 19.90),
(3, 'Spicy Chicken Aglio Pasta',       19.90),
(3, 'Spicy Tom Yum Twirl Pasta',       21.90);

-- 4 = All Day Brunch
INSERT INTO menu_items (category_id, name, price) VALUES
(4, 'Buttermilk Clam With Mantou',   19.90),
(4, 'Garlic Bread With Cream Sauce', 14.90),
(4, 'Mantou Buns Condense Milk',      9.90),
(4, 'Mantou Buns Kaya',               9.90),
(4, 'Mantou Buns Curry',              9.90);

-- 5 = Sides
INSERT INTO menu_items (category_id, name, price) VALUES
(5, 'Cheesy Fries',             9.90),
(5, 'Deep Fried Wings',        14.90),
(5, 'French Fries',             8.90),
(5, 'Kangkung Belacan Bintulu',11.90),
(5, 'Omelette',                 5.90),
(5, 'Steamed Fragrance Rice',   2.50);

-- 6 = Nasi Ulam
INSERT INTO menu_items (category_id, name, price) VALUES
(6, 'Nasi Ulam Bawal Bakar Sambal', 41.90),
(6, 'Nasi Ulam Kambing Bakar',      24.90),
(6, 'Nasi Ulam Paha Kuah Percik',   21.90),
(6, 'Nasi Ulam Siakap Goreng',      23.90),
(6, 'Nasi Ulam Sotong Sambal',      23.90),
(6, 'Nasi Ulam Tilapia Goreng',     24.90),
(6, 'Nasi Ulam Udang Bakar Sambal', 21.90);

-- 7 = Iced Drinks
INSERT INTO menu_items (category_id, name, price) VALUES
(7, 'Moma Drinking Water 300ml',        3.90),
(7, 'Coca-cola',                        5.90),
(7, 'Sprite',                           5.90),
(7, 'Sunquick Mango',                   5.90),
(7, 'Sunquick Ribena',                  5.90),
(7, 'Bandung',                          5.90),
(7, 'Bandung Cincau',                   6.90),
(7, 'Bandung Laici',                    7.90),
(7, 'Milo',                             5.00),
(7, 'Milo Dinasour',                    7.00),
(7, 'Kopi O',                           5.90),
(7, 'Kopi Tarik',                       6.90),
(7, 'Teh Tarik',                        5.90),
(7, 'Teh Tarik Cincau',                 6.90),
(7, 'Apple Fresh Tea',                  4.90),
(7, 'Jasmine Green Tea',                4.90),
(7, 'Peach & Passionfruit Tea',         4.90),
(7, 'Peppermint & Lemon Tea',           4.90),
(7, 'Green Tea',                        5.90),
(7, 'Green Tea Lemon',                  5.90),
(7, 'Green Tea Susu',                   6.90),
(7, 'Green Tea Susu Cincau',            7.90),
(7, 'Honey Lemon',                      5.90),
(7, 'Honey Lemon Asamboi',              6.90),
(7, 'Honey Lemon Lychee',               7.90),
(7, 'Iced Tea Lychee',                  6.90),
(7, 'Lemon Water',                      5.00),
(7, 'Lemon Asamboi',                    6.00),
(7, 'Lemon Lychee',                     7.00),
(7, 'Lemon Tea',                        6.00),
(7, 'Lemon Tea Honey',                  6.00),
(7, 'Lemon Tea Lychee',                 6.90),
(7, 'Fresh Apple Juice Asamboi',       12.90),
(7, 'Fresh Green Apple Juice',         11.90),
(7, 'Fresh Watermelon Juice',          11.90),
(7, 'Fresh Watermelon Lychee Juice',   13.90);

-- 8 = Soda Drinks
INSERT INTO menu_items (category_id, name, price) VALUES
(8, 'Calamansi Citrus Soda',    13.90),
(8, 'Honey Lemon Lychee Soda',  13.90),
(8, 'Honey Lemon Soda',         12.90),
(8, 'Rose Lychee Soda',         13.90);
