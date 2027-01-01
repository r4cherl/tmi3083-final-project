<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
}

$isMember = !empty($_SESSION['user_id']);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$reserveDate = trim((string)($input['reserve_date'] ?? $input['date'] ?? ''));
$reserveTime = trim((string)($input['reserve_time'] ?? $input['time'] ?? ''));
$pax         = (int)($input['pax'] ?? 0);
$notes       = isset($input['notes']) ? substr(trim((string)$input['notes']), 0, 255) : null;
$rawTable    = trim((string)($input['table_id'] ?? $input['table_label'] ?? ''));
$userId      = $isMember ? (int)$_SESSION['user_id'] : null;

// Validate date (YYYY-MM-DD)
$dateObj = DateTime::createFromFormat('Y-m-d', $reserveDate);
if (!$dateObj || $dateObj->format('Y-m-d') !== $reserveDate) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please select a valid reservation date (YYYY-MM-DD).']);
    exit;
}

// Validate time (HH:MM or HH:MM:SS)
if (preg_match('/^\d{2}:\d{2}$/', $reserveTime)) {
    $reserveTime .= ':00';
}
if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $reserveTime)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please select a valid reservation time.']);
    exit;
}

if ($pax <= 0 || $pax > 20) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Number of guests must be between 1 and 20.']);
    exit;
}

try {
    $pdo = get_pdo();

    $pdo->beginTransaction();

    $selectedTableId = null;
    $selectedTableLabel = null;

    if ($rawTable !== '' && ctype_digit($rawTable)) {
        // Specific table_id requested
        $tStmt = $pdo->prepare("SELECT table_id, label, capacity FROM restaurant_tables WHERE table_id = :tid LIMIT 1");
        $tStmt->execute([':tid' => (int)$rawTable]);
        $tbl = $tStmt->fetch(PDO::FETCH_ASSOC);
        if (!$tbl) {
            throw new InvalidArgumentException('Selected table was not found.');
        }
        if ((int)$tbl['capacity'] < $pax) {
            throw new InvalidArgumentException($tbl['label'] . ' only seats up to ' . $tbl['capacity'] . ' guests.');
        }

        // Check if already booked within 2 hours on that date
        $conflictStmt = $pdo->prepare("
            SELECT reservation_id
            FROM reservations
            WHERE table_id = :tid
              AND reserve_date = :rdate
              AND status IN ('pending', 'approved', 'arrived')
              AND ABS(TIMESTAMPDIFF(MINUTE, reserve_time, :rtime)) < 120
            LIMIT 1
        ");
        $conflictStmt->execute([
            ':tid'   => (int)$tbl['table_id'],
            ':rdate' => $reserveDate,
            ':rtime' => $reserveTime,
        ]);
        if ($conflictStmt->fetch()) {
            throw new RuntimeException($tbl['label'] . ' is already reserved near that time. Please pick another time or table.');
        }

        $selectedTableId = (int)$tbl['table_id'];
        $selectedTableLabel = $tbl['label'];
    } elseif ($rawTable !== '') {
        // Match by label (e.g. "T-01" or "Table No. 01")
        $label = $rawTable;
        if (preg_match('/(\d+)/', $rawTable, $m)) {
            $label = 'T-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }
        $tStmt = $pdo->prepare("SELECT table_id, label, capacity FROM restaurant_tables WHERE label = :lbl LIMIT 1");
        $tStmt->execute([':lbl' => $label]);
        $tbl = $tStmt->fetch(PDO::FETCH_ASSOC);
        if ($tbl) {
            $conflictStmt = $pdo->prepare("
                SELECT reservation_id
                FROM reservations
                WHERE table_id = :tid
                  AND reserve_date = :rdate
                  AND status IN ('pending', 'approved', 'arrived')
                  AND ABS(TIMESTAMPDIFF(MINUTE, reserve_time, :rtime)) < 120
                LIMIT 1
            ");
            $conflictStmt->execute([
                ':tid'   => (int)$tbl['table_id'],
                ':rdate' => $reserveDate,
                ':rtime' => $reserveTime,
            ]);
            if ($conflictStmt->fetch()) {
                throw new RuntimeException($tbl['label'] . ' is already reserved near that time. Please pick another time.');
            }
            $selectedTableId = (int)$tbl['table_id'];
            $selectedTableLabel = $tbl['label'];
        }
    } else {
        // Auto-assign the smallest available table that fits the party
        $autoStmt = $pdo->prepare("
            SELECT rt.table_id, rt.label
            FROM restaurant_tables rt
            WHERE rt.capacity >= :pax
              AND NOT EXISTS (
                  SELECT 1 FROM reservations r
                  WHERE r.table_id = rt.table_id
                    AND r.reserve_date = :rdate
                    AND r.status IN ('pending', 'approved', 'arrived')
                    AND ABS(TIMESTAMPDIFF(MINUTE, r.reserve_time, :rtime)) < 120
              )
            ORDER BY rt.capacity ASC, rt.table_id ASC
            LIMIT 1
        ");
        $autoStmt->execute([
            ':pax'   => $pax,
            ':rdate' => $reserveDate,
            ':rtime' => $reserveTime,
        ]);
        $autoTbl = $autoStmt->fetch(PDO::FETCH_ASSOC);
        if ($autoTbl) {
            $selectedTableId = (int)$autoTbl['table_id'];
            $selectedTableLabel = $autoTbl['label'];
        }
    }

    $insStmt = $pdo->prepare("
        INSERT INTO reservations (user_id, table_id, reserve_date, reserve_time, pax, notes, status)
        VALUES (:user_id, :table_id, :reserve_date, :reserve_time, :pax, :notes, 'pending')
    ");
    $insStmt->execute([
        ':user_id'      => $userId,
        ':table_id'     => $selectedTableId,
        ':reserve_date' => $reserveDate,
        ':reserve_time' => $reserveTime,
        ':pax'          => $pax,
        ':notes'        => $notes !== '' ? $notes : null,
    ]);

    $reservationId = (int)$pdo->lastInsertId();
    $pdo->commit();

    echo json_encode([
        'ok'             => true,
        'reservation_id' => $reservationId,
        'is_guest'       => !$isMember,
        'table_id'       => $selectedTableId,
        'table_label'    => $selectedTableLabel,
        'reserve_date'   => $reserveDate,
        'reserve_time'   => substr($reserveTime, 0, 5),
        'pax'            => $pax,
        'status'         => 'pending',
    ], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (RuntimeException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(409);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error while saving reservation.']);
}