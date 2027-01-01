<?php
require_once __DIR__ . '/db.php';

$userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

try {
    $pdo = get_pdo();

    // 1. Always return active rewards
    $rewardStmt = $pdo->query("
        SELECT reward_id, name, points_required
        FROM loyalty_rewards
        WHERE is_active = 1
        ORDER BY points_required ASC
    ");
    $rewards = array_map(static function (array $r): array {
        return [
            'reward_id'       => (int)$r['reward_id'],
            'name'            => $r['name'],
            'points_required' => (int)$r['points_required'],
        ];
    }, $rewardStmt->fetchAll(PDO::FETCH_ASSOC));

    // If not logged in, return rewards only (401 not required for catalog preview)
    if ($userId === null) {
        echo json_encode([
            'ok'             => true,
            'logged_in'      => false,
            'loyalty_points' => 0,
            'rewards'        => $rewards,
            'history'        => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. Fetch live points balance from users
    $balStmt = $pdo->prepare("SELECT loyalty_points FROM users WHERE user_id = :user_id LIMIT 1");
    $balStmt->execute([':user_id' => $userId]);
    $balance = $balStmt->fetchColumn();
    if ($balance === false) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'User account not found.']);
        exit;
    }
    $loyaltyPoints = (int)$balance;
    $_SESSION['loyalty_points'] = $loyaltyPoints;

    // 3. Fetch loyalty transaction history joined with reward names
    $histStmt = $pdo->prepare("
        SELECT lt.loyalty_id, lt.order_id, lt.reward_id, lt.points, lt.type, lt.created_at,
               lr.name AS reward_name
        FROM loyalty_transactions lt
        LEFT JOIN loyalty_rewards lr ON lr.reward_id = lt.reward_id
        WHERE lt.user_id = :user_id
        ORDER BY lt.created_at DESC, lt.loyalty_id DESC
        LIMIT 50
    ");
    $histStmt->execute([':user_id' => $userId]);

    $history = array_map(static function (array $row): array {
        $isEarn = $row['type'] === 'earn';
        $label = $isEarn
            ? ($row['order_id'] ? 'Points added (Order #' . str_pad((string)$row['order_id'], 4, '0', STR_PAD_LEFT) . ')' : 'Points added')
            : (!empty($row['reward_name']) ? 'Redeemed: ' . $row['reward_name'] : 'Points redeemed');

        return [
            'loyalty_id' => (int)$row['loyalty_id'],
            'order_id'   => $row['order_id'] !== null ? (int)$row['order_id'] : null,
            'reward_id'  => $row['reward_id'] !== null ? (int)$row['reward_id'] : null,
            'label'      => $label,
            'points'     => (int)$row['points'],
            'delta'      => ($isEarn ? '+' : '-') . abs((int)$row['points']),
            'type'       => $isEarn ? 'pos' : 'neg',
            'tx_type'    => $row['type'],
            'created_at' => $row['created_at'],
        ];
    }, $histStmt->fetchAll(PDO::FETCH_ASSOC));

    echo json_encode([
        'ok'             => true,
        'logged_in'      => true,
        'loyalty_points' => $loyaltyPoints,
        'rewards'        => $rewards,
        'history'        => $history,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error while loading loyalty points.']);
}