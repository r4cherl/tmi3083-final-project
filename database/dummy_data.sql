-- 1. Select the database

USE fusion_db;


-- 2. Add dummy members

INSERT INTO users
(
    full_name,
    email,
    password_hash,
    role,
    loyalty_points,
    status
)

VALUES

    -- Star Wars

    ('Anakin Skywalker', 'anakin@example.com', '!disabled!', 'member', 150, 'active'),

    ('Obi Wan Kenobi', 'obiwan@example.com', '!disabled!', 'member', 250, 'active'),

    ('Luke Skywalker', 'luke@example.com', '!disabled!', 'member', 100, 'active'),

    ('Darth Vader', 'vader@example.com', '!disabled!', 'member', 450, 'active'),

    ('Leia Organa', 'leia@example.com', '!disabled!', 'member', 200, 'active'),


    -- Marvel

    ('Tony Stark', 'tony@example.com', '!disabled!', 'member', 500, 'active'),

    ('Peter Parker', 'peter@example.com', '!disabled!', 'member', 120, 'active'),

    ('Steve Rogers', 'steve@example.com', '!disabled!', 'member', 350, 'active'),

    ('Thor Odinson', 'thor@example.com', '!disabled!', 'member', 400, 'active'),

    ('Wanda Maximoff', 'wanda@example.com', '!disabled!', 'member', 300, 'active');


-- 3. Display registered members

SELECT
    user_id,
    full_name,
    email,
    role,
    loyalty_points,
    status

FROM users

WHERE role = 'member'

ORDER BY user_id ASC;


-- 4. Add sample customer orders

INSERT INTO orders
(
    user_id,
    order_type,
    order_status,
    subtotal,
    total,
    special_notes,
    created_at
)

VALUES

    -- Today's orders (20 December 2026)

    (2, 'takeaway', 'completed', 19.90, 19.90,
     'DEMO-001', '2026-12-20 10:15:00'),

    (7, 'dine_in', 'completed', 43.80, 43.80,
     'DEMO-002', '2026-12-20 11:30:00'),

    (8, 'takeaway', 'completed', 12.00, 12.00,
     'DEMO-003', '2026-12-20 12:45:00'),

    (10, 'dine_in', 'preparing', 39.80, 39.80,
     'DEMO-004', '2026-12-20 15:20:00'),

    (11, 'takeaway', 'received', 13.90, 13.90,
     'DEMO-005', '2026-12-20 18:10:00'),


    -- Earlier this week

    (3, 'dine_in', 'completed', 21.90, 21.90,
     'DEMO-006', '2026-12-19 12:30:00'),

    (4, 'takeaway', 'completed', 18.00, 18.00,
     'DEMO-007', '2026-12-18 14:15:00'),

    (5, 'dine_in', 'completed', 59.70, 59.70,
     'DEMO-008', '2026-12-17 19:30:00'),

    (6, 'takeaway', 'completed', 27.80, 27.80,
     'DEMO-009', '2026-12-16 16:45:00'),

    (9, 'dine_in', 'completed', 19.90, 19.90,
     'DEMO-010', '2026-12-14 11:20:00'),


    -- Earlier this month

    (7, 'takeaway', 'completed', 65.70, 65.70,
     'DEMO-011', '2026-12-12 13:10:00'),

    (2, 'dine_in', 'completed', 39.80, 39.80,
     'DEMO-012', '2026-12-10 15:30:00'),

    (8, 'takeaway', 'completed', 6.00, 6.00,
     'DEMO-013', '2026-12-08 17:45:00'),

    (3, 'dine_in', 'completed', 41.70, 41.70,
     'DEMO-014', '2026-12-05 12:00:00'),

    (10, 'takeaway', 'completed', 43.80, 43.80,
     'DEMO-015', '2026-12-02 18:30:00');


-- 5. Display orders together with customer names

SELECT

    orders.order_id,
    users.full_name,
    orders.order_type,
    orders.order_status,
    orders.total,
    orders.special_notes,
    orders.created_at

FROM orders

INNER JOIN users
    ON orders.user_id = users.user_id

ORDER BY orders.order_id ASC;


-- 6. Add food items purchased by customers

INSERT INTO order_items
(
    order_id,
    item_id,
    item_name,
    unit_price,
    quantity,
    line_total
)

SELECT
    o.order_id,
    m.item_id,
    m.name,
    m.price,
    ROUND(o.subtotal / m.price),
    o.subtotal

FROM orders AS o

INNER JOIN menu_items AS m

    ON m.item_id = CASE

        -- Gepuk Fusion
        WHEN o.special_notes IN
        (
            'DEMO-001', 'DEMO-004', 'DEMO-008',
            'DEMO-010', 'DEMO-012'
        ) THEN 1

        -- Chicken Rice
        WHEN o.special_notes IN
        (
            'DEMO-002', 'DEMO-006',
            'DEMO-011', 'DEMO-015'
        ) THEN 8

        -- Lemon Tea
        WHEN o.special_notes IN
        (
            'DEMO-003', 'DEMO-007', 'DEMO-013'
        ) THEN 70

        -- Rose Lychee Soda
        WHEN o.special_notes IN
        (
            'DEMO-005', 'DEMO-009', 'DEMO-014'
        ) THEN 80

    END

WHERE NOT EXISTS
(
    SELECT 1
    FROM order_items AS oi
    WHERE oi.order_id = o.order_id
);


-- 7. Display purchased items with customer names

SELECT
    o.order_id,
    u.full_name,
    oi.item_name,
    oi.unit_price,
    oi.quantity,
    oi.line_total

FROM order_items AS oi

INNER JOIN orders AS o
    ON oi.order_id = o.order_id

INNER JOIN users AS u
    ON o.user_id = u.user_id

ORDER BY o.order_id ASC;


-- 8. Add customer payment transactions

INSERT INTO payments
(
    order_id,
    receipt_no,
    method,
    amount,
    status,
    paid_at
)

SELECT
    o.order_id,

    -- Generate a receipt number for each order

    CONCAT('FUS-', o.special_notes),

    -- Assign different payment methods

    CASE

        WHEN o.special_notes IN
        (
            'DEMO-001', 'DEMO-006', 'DEMO-011'
        ) THEN 'tng_ewallet'

        WHEN o.special_notes IN
        (
            'DEMO-002', 'DEMO-007', 'DEMO-012'
        ) THEN 'card'

        WHEN o.special_notes IN
        (
            'DEMO-003', 'DEMO-008', 'DEMO-013'
        ) THEN 'grabpay'

        WHEN o.special_notes IN
        (
            'DEMO-004', 'DEMO-005'
        ) THEN 'pay_at_counter'

        WHEN o.special_notes IN
        (
            'DEMO-009', 'DEMO-014'
        ) THEN 'applepay'

        ELSE 'fpx'

    END,

    -- Use the total amount from the order

    o.total,

    -- Completed orders are considered paid

    CASE
        WHEN o.order_status = 'completed'
        THEN 'success'

        ELSE 'pending'
    END,

    -- Record the payment date for successful payments

    CASE
        WHEN o.order_status = 'completed'
        THEN o.created_at

        ELSE NULL
    END

FROM orders AS o

WHERE o.special_notes BETWEEN 'DEMO-001' AND 'DEMO-015'

-- Prevent duplicate payment records

AND NOT EXISTS
(
    SELECT 1
    FROM payments AS p
    WHERE p.order_id = o.order_id
);


-- 9. Display payment transaction details

SELECT
    p.payment_id,
    p.receipt_no,
    u.full_name,
    p.method,
    p.amount,
    p.status,
    p.paid_at

FROM payments AS p

INNER JOIN orders AS o
    ON p.order_id = o.order_id

INNER JOIN users AS u
    ON o.user_id = u.user_id

ORDER BY p.payment_id ASC;


-- 10. Calculate total successful sales

SELECT
    COUNT(*) AS successful_payments,
    SUM(amount) AS total_revenue

FROM payments

WHERE status = 'success';