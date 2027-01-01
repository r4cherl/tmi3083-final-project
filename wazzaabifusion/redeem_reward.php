<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
}

if (empty($_SESSION['user_id'])) {
    json_response(['ok' => false, 'error' => 'Please log in to redeem rewards.'], 401);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$rewardId = isset($input['reward_id']) && is_numeric($input['reward_id']) ? (int)$input['reward_id'] : 0;
if ($rewardId <= 0) {
    json_response(['ok' => false, 'error' => 'Invalid reward selected.'], 400);
}

$userId = (int)$_SESSION['user_id'];

try {
    $pdo = get_pdo();
    $pdo->beginTransaction();

    $rStmt = $pdo->prepare("
        SELECT reward_id, name, points_required
        FROM loyalty_rewards
        WHERE reward_id = :rid AND is_active = 1
        LIMIT 1
    ");
    $rStmt->execute([':rid' => $rewardId]);
    $reward = $rStmt->fetch();

    if (!$reward) {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'Reward not found or no longer active.'], 404);
    }

    $cost = (int)$reward['points_required'];

    $uStmt = $pdo->prepare("SELECT loyalty_points FROM users WHERE user_id = :uid FOR UPDATE");
    $uStmt->execute([':uid' => $userId]);
    $currentPoints = $uStmt->fetchColumn();

    if ($currentPoints === false) {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'User account not found.'], 404);
    }

    $currentPoints = (int)$currentPoints;
    if ($currentPoints < $cost) {
        $pdo->rollBack();
        json_response([
            'ok'             => false,
            'error'          => 'Not enough points to redeem ' . $reward['name'] . '.',
            'loyalty_points' => $currentPoints,
        ], 400);
    }

    $newBalance = $currentPoints - $cost;

    $updStmt = $pdo->prepare("UPDATE users SET loyalty_points = :pts WHERE user_id = :uid");
    $updStmt->execute([':pts' => $newBalance, ':uid' => $userId]);

    $txStmt = $pdo->prepare("
        INSERT INTO loyalty_transactions (user_id, order_id, reward_id, points, type)
        VALUES (:uid, NULL, :rid, :pts, 'redeem')
    ");
    $txStmt->execute([
        ':uid' => $userId,
        ':rid' => $rewardId,
        ':pts' => $cost,
    ]);
    $txId = (int)$pdo->lastInsertId();

    $pdo->commit();
    $_SESSION['loyalty_points'] = $newBalance;

    json_response([
        'ok'             => true,
        'transaction_id' => $txId,
        'reward_id'      => $rewardId,
        'reward_name'    => $reward['name'],
        'points_spent'   => $cost,
        'loyalty_points' => $newBalance,
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['ok' => false, 'error' => 'Database error while redeeming reward.'], 500);
}