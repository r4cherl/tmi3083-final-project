<?php

require __DIR__ . '/core.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

define('ADMIN_PAGE', true);
require __DIR__ . '/bookings.php';
require __DIR__ . '/products.php';

// 1. Check values again here because the browser can send changed data.
function checkValue($condition, $message = 'Check the values and try again.')
{
    if (!$condition) {
        throw new InvalidArgumentException($message);
    }
}

function cleanText($value, $limit, $required = true)
{
    checkValue(is_string($value));

    $value = trim($value);

    checkValue((!$required || $value !== '') && mb_strlen($value) <= $limit);

    return $value;
}

function wholeNumber($value, $max = 999999)
{
    checkValue(is_int($value) && $value > 0 && $value <= $max);

    return $value;
}

function decimalNumber($value)
{
    checkValue(is_numeric($value) && $value >= 0 && $value <= 99999999.99);

    checkValue(
        round((float) $value, 2) === (float) $value,
        'Use at most two decimal places.'
    );

    return (float) $value;
}

// 2. Save the change and its activity log together.
try {
    $request = json_decode($_POST['data'] ?? '', true, 16, JSON_THROW_ON_ERROR);
    $action = $request['action'] ?? '';
    $data = $request['values'] ?? [];

    checkValue(is_array($data));

    $pdo->beginTransaction();

    // 3. Send the change to the matching section.
    switch ($action) {
        case 'dish':
        case 'delete':
        case 'availability':
            saveMenu($action, $data);
            break;

        case 'ingredient':
        case 'adjust':
        case 'archive':
            saveStock($action, $data);
            break;

        case 'settings':
        case 'reservation':
        case 'status':
            saveReservation($action, $data);
            break;

        default:
            checkValue(false, 'Unknown action.');
    }

    $pdo->commit();
    echo json_encode(['saved' => true]);
} catch (Throwable $error) {

    // 4. Undo unfinished changes if saving fails.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $message = 'Could not save. Refresh the page and try again.';

    if ($error instanceof InvalidArgumentException) {
        $message = $error->getMessage();
    } elseif ($error instanceof PDOException && $error->getCode() === '23000') {
        $message = 'Check for a duplicate name or an item used in another record.';
    } else {
        error_log($error->getMessage());
    }

    http_response_code(422);
    echo json_encode(['error' => $message]);
}
