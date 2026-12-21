<?php
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$db   = 'fusion_db';
$user = 'root';
$pass = ''; // Default

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // 1. Fetch categories
    $cats = $pdo->query(
        "SELECT category_id, name FROM categories ORDER BY sort_order ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $tabs = ['All'];
    foreach ($cats as $c) {
        $tabs[] = $c['name'];
    }

    // 2. Fetch menu items joined with category name (matches schema.sql)
    $rows = $pdo->query(
        "SELECT m.item_id, m.category_id, m.name, m.description, m.price,
                m.image_path, m.is_halal, m.is_available, c.name AS cat
         FROM menu_items m
         JOIN categories c ON m.category_id = c.category_id
         ORDER BY c.sort_order ASC, m.name ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $defaultImgs = [
        "Chef's Special" => 'images/ayam_gepuk_fusion.jpeg',
        'Western'        => 'images/lamb_shoulder_chop.jpeg',
        'Pasta'          => 'images/chicken_carbonara_pasta.jpeg',
        'All Day Brunch' => 'images/montou_buns_kaya.jpeg',
        'Sides'          => 'images/cheesy_fries.jpeg',
        'Nasi Ulam'      => 'images/nasi_ulam_tilapia_goreng.jpeg',
        'Iced Drinks'    => 'images/teh_tarik_cold.jpeg',
        'Soda Drinks'    => 'images/watermelon_lychee_juice.jpeg',
    ];

    $catalog = [];
    foreach ($rows as $r) {
        $catName = $r['cat'];
        $catalog[] = [
            'id'      => (int)$r['item_id'],
            'name'    => $r['name'],
            'price'   => (float)$r['price'],
            'rating'  => '4.8',
            'spicy'   => stripos($r['name'], 'pedas') !== false || stripos($r['name'], 'spicy') !== false,
            'badge'   => ((int)$r['is_available'] === 0) ? '! Sold Out' : '',
            'soldOut' => ((int)$r['is_available'] === 0),
            'halal'   => ((int)$r['is_halal'] === 1),
            'cat'     => $catName,
            'recent'  => false,
            'img'     => !empty($r['image_path']) ? $r['image_path'] : ($defaultImgs[$catName] ?? 'images/dragon-roll.jpg'),
            'desc'    => !empty($r['description']) ? $r['description'] : 'Freshly prepared Wazzaabi Fusion signature item.'
        ];
    }

    echo json_encode(['tabs' => $tabs, 'catalog' => $catalog], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}