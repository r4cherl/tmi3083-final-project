<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
}

$isMember = !empty($_SESSION['user_id']);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON request body.']);
    exit;
}

$rawItems = $input['items'] ?? [];
if (!is_array($rawItems) || count($rawItems) === 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Your tray is empty.']);
    exit;
}

// Normalize order_type to match ENUM('dine_in','takeaway','pre_order')
$rawType = strtolower(trim((string)($input['order_type'] ?? 'dine_in')));
$typeMap = [
    'dine_in'   => 'dine_in',
    'dine in'   => 'dine_in',
    'takeaway'  => 'takeaway',
    'pre_order' => 'pre_order',
    'pre-order' => 'pre_order',
    'preorder'  => 'pre_order',
];
$orderType = $typeMap[$rawType] ?? 'dine_in';

// Normalize table_label to fit VARCHAR(10), e.g. "Table No. 01" -> "T-01"
$tableLabel = null;
if ($orderType === 'dine_in' && !empty($input['table_label'])) {
    $rawTable = trim((string)$input['table_label']);
    if (preg_match('/(\d+)/', $rawTable, $m)) {
        $tableLabel = 'T-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
    } else {
        $tableLabel = substr($rawTable, 0, 10);
    }
}

// Normalize payment method to match ENUM('tng_ewallet','grabpay','applepay','card','fpx','pay_at_counter')
$rawMethod = strtolower(trim((string)($input['method'] ?? 'fpx')));
$methodMap = [
    'fpx'                 => 'fpx',
    'maybank'             => 'fpx',
    'maybank (fpx)'       => 'fpx',
    'cimb'                => 'fpx',
    'cimb clicks'         => 'fpx',
    'tng'                 => 'tng_ewallet',
    'tng_ewallet'         => 'tng_ewallet',
    "touch 'n go ewallet" => 'tng_ewallet',
    'grabpay'             => 'grabpay',
    'applepay'            => 'applepay',
    'card'                => 'card',
    'credit / debit card' => 'card',
    'pay_at_counter'      => 'pay_at_counter',
];
$paymentMethod = $methodMap[$rawMethod] ?? 'fpx';

$pickupTime   = !empty($input['pickup_time']) ? trim((string)$input['pickup_time']) : null;
$specialNotes = !empty($input['special_notes']) ? substr(trim((string)$input['special_notes']), 0, 255) : null;
$reservationId = isset($input['reservation_id']) && is_numeric($input['reservation_id'])
    ? (int)$input['reservation_id']
    : null;
$discount = isset($input['discount']) && is_numeric($input['discount']) && (float)$input['discount'] >= 0
    ? round((float)$input['discount'], 2)
    : 0.00;

$rawReceiptEmail = trim((string)($input['receipt_email'] ?? ''));
if ($rawReceiptEmail !== '' && !filter_var($rawReceiptEmail, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'error' => 'Please enter a valid email address for your receipt.'], 400);
}

$userId = $isMember ? (int)$_SESSION['user_id'] : null;

try {
    $pdo = get_pdo();

    $pdo->beginTransaction();

    // 1. Validate every item against menu_items (never trust client-sent prices)
    $itemStmt = $pdo->prepare("
        SELECT item_id, name, price, is_available
        FROM menu_items
        WHERE item_id = :item_id
        LIMIT 1
    ");

    $verifiedItems = [];
    $grossTotal = 0.00;

    foreach ($rawItems as $entry) {
        $itemId = (int)($entry['item_id'] ?? $entry['id'] ?? 0);
        $qty    = (int)($entry['quantity'] ?? $entry['qty'] ?? 0);
        $note   = isset($entry['customization']) ? trim((string)$entry['customization']) : trim((string)($entry['note'] ?? ''));

        if ($itemId <= 0 || $qty <= 0) {
            throw new InvalidArgumentException('Invalid item or quantity in tray.');
        }

        $itemStmt->execute([':item_id' => $itemId]);
        $dbItem = $itemStmt->fetch(PDO::FETCH_ASSOC);

        if (!$dbItem) {
            throw new InvalidArgumentException("Menu item ID $itemId was not found.");
        }
        if ((int)$dbItem['is_available'] === 0) {
            throw new InvalidArgumentException($dbItem['name'] . ' is currently sold out.');
        }

        $unitPrice = (float)$dbItem['price'];
        $lineTotal = round($unitPrice * $qty, 2);
        $grossTotal += $lineTotal;

        $verifiedItems[] = [
            'item_id'       => (int)$dbItem['item_id'],
            'item_name'     => $dbItem['name'],
            'unit_price'    => $unitPrice,
            'quantity'      => $qty,
            'line_total'    => $lineTotal,
            'customization' => $note !== '' ? substr($note, 0, 255) : null,
        ];
    }

    // 2. Compute SST (6% included), matching tray.html & payment.html
    $discount = min($discount, $grossTotal);
    $total    = round($grossTotal - $discount, 2);
    $subtotal = round($total / 1.06, 2);
    $tax      = round($total - $subtotal, 2);
    $pointsEarned = $isMember ? (int)round($total * 10) : 0;

    // 3. Insert into orders
    $orderStmt = $pdo->prepare("
        INSERT INTO orders
            (user_id, reservation_id, order_type, table_label, pickup_time, order_status,
             subtotal, tax, discount, total, points_earned, points_redeemed, special_notes)
        VALUES
            (:user_id, :reservation_id, :order_type, :table_label, :pickup_time, 'received',
             :subtotal, :tax, :discount, :total, :points_earned, 0, :special_notes)
    ");
    $orderStmt->execute([
        ':user_id'        => $userId,
        ':reservation_id' => $reservationId,
        ':order_type'     => $orderType,
        ':table_label'    => $tableLabel,
        ':pickup_time'    => $pickupTime,
        ':subtotal'       => $subtotal,
        ':tax'            => $tax,
        ':discount'       => $discount,
        ':total'          => $total,
        ':points_earned'  => $pointsEarned,
        ':special_notes'  => $specialNotes,
    ]);
    $orderId = (int)$pdo->lastInsertId();

    // 4. Insert into order_items
    $oiStmt = $pdo->prepare("
        INSERT INTO order_items
            (order_id, item_id, item_name, unit_price, quantity, line_total, customization)
        VALUES
            (:order_id, :item_id, :item_name, :unit_price, :quantity, :line_total, :customization)
    ");
    foreach ($verifiedItems as $vi) {
        $oiStmt->execute([
            ':order_id'      => $orderId,
            ':item_id'       => $vi['item_id'],
            ':item_name'     => $vi['item_name'],
            ':unit_price'    => $vi['unit_price'],
            ':quantity'      => $vi['quantity'],
            ':line_total'    => $vi['line_total'],
            ':customization' => $vi['customization'],
        ]);
    }

    // 5. Insert payment record
    $receiptNo = 'WZ-' . date('Ymd') . '-' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
    $reference = !empty($input['reference'])
        ? substr(trim((string)$input['reference']), 0, 60)
        : 'REF-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    $payStatus = ($paymentMethod === 'pay_at_counter') ? 'pending' : 'success';
    $paidAt    = ($payStatus === 'success') ? date('Y-m-d H:i:s') : null;

    $payStmt = $pdo->prepare("
        INSERT INTO payments
            (order_id, receipt_no, method, amount, status, reference, paid_at)
        VALUES
            (:order_id, :receipt_no, :method, :amount, :status, :reference, :paid_at)
    ");
    $payStmt->execute([
        ':order_id'   => $orderId,
        ':receipt_no' => $receiptNo,
        ':method'     => $paymentMethod,
        ':amount'     => $total,
        ':status'     => $payStatus,
        ':reference'  => $reference,
        ':paid_at'    => $paidAt,
    ]);

    // 6. Award loyalty points & log transaction (registered members only)
    $newBalance = null;
    if ($isMember && $userId !== null) {
        if ($pointsEarned > 0) {
            $ltStmt = $pdo->prepare("
                INSERT INTO loyalty_transactions (user_id, order_id, reward_id, points, type)
                VALUES (:user_id, :order_id, NULL, :points, 'earn')
            ");
            $ltStmt->execute([
                ':user_id'  => $userId,
                ':order_id' => $orderId,
                ':points'   => $pointsEarned,
            ]);

            $updUser = $pdo->prepare("
                UPDATE users
                SET loyalty_points = loyalty_points + :pts
                WHERE user_id = :user_id
            ");
            $updUser->execute([
                ':pts'     => $pointsEarned,
                ':user_id' => $userId,
            ]);
        }

        // Fetch updated loyalty balance
        $balStmt = $pdo->prepare("SELECT loyalty_points FROM users WHERE user_id = :user_id LIMIT 1");
        $balStmt->execute([':user_id' => $userId]);
        $newBalance = (int)$balStmt->fetchColumn();
        $_SESSION['loyalty_points'] = $newBalance;
    }

    // Fetch customer name & email for receipt (members default to account email)
    $customerName = 'Guest';
    $receiptEmail = $rawReceiptEmail;
    if ($isMember && $userId !== null) {
        $uStmt = $pdo->prepare("SELECT full_name, email FROM users WHERE user_id = :user_id LIMIT 1");
        $uStmt->execute([':user_id' => $userId]);
        $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
        if ($uRow) {
            $customerName = (string)$uRow['full_name'];
            if ($receiptEmail === '') {
                $receiptEmail = trim((string)$uRow['email']);
            }
        }
    }

    $pdo->commit();

    // 7. Send HTML + plain-text payment receipt email via Brevo API (never blocks or fails the confirmed order)
    $emailSent = false;
    $orderNo = str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
    if ($receiptEmail !== '' && filter_var($receiptEmail, FILTER_VALIDATE_EMAIL)) {
        $typeLabels = ['dine_in' => 'Dine In', 'takeaway' => 'Takeaway', 'pre_order' => 'Pre-order'];
        $methodLabels = [
            'fpx' => 'FPX Online Banking',
            'tng_ewallet' => "Touch 'n Go eWallet",
            'grabpay' => 'GrabPay',
            'applepay' => 'Apple Pay',
            'card' => 'Credit / Debit Card',
            'pay_at_counter' => 'Pay at Counter',
        ];
        $typeText = ($typeLabels[$orderType] ?? 'Dine In') . ($orderType === 'dine_in' && $tableLabel ? " ($tableLabel)" : '');
        $methodText = $methodLabels[$paymentMethod] ?? strtoupper($paymentMethod);
        $dateText = date('d M Y, h:i A');
        $orderStatusText = 'Received';
        $paymentStatusText = ($payStatus === 'success') ? 'Success' : 'Pending';
        $headlineText = ($payStatus === 'success') ? 'Payment Successful' : 'Order Received';
        $totalLabel = ($payStatus === 'success') ? 'Total Paid' : 'Total Due';

        $safeName = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
        $safeEmail = htmlspecialchars($receiptEmail, ENT_QUOTES, 'UTF-8');
        $safeReceipt = htmlspecialchars($receiptNo, ENT_QUOTES, 'UTF-8');
        $safeOrderType = htmlspecialchars($typeText, ENT_QUOTES, 'UTF-8');
        $safeOrderStatus = htmlspecialchars($orderStatusText, ENT_QUOTES, 'UTF-8');
        $safePaymentMethod = htmlspecialchars($methodText, ENT_QUOTES, 'UTF-8');
        $safePaymentStatus = htmlspecialchars($paymentStatusText, ENT_QUOTES, 'UTF-8');
        $safeReference = htmlspecialchars($reference, ENT_QUOTES, 'UTF-8');
        $safeDateTime = htmlspecialchars($dateText, ENT_QUOTES, 'UTF-8');
        $safeInfoHeading = $isMember ? 'Member Information' : 'Customer Information';

        $subtotalFmt = number_format($subtotal, 2);
        $taxFmt = number_format($tax, 2);
        $discountFmt = number_format($discount, 2);
        $totalFmt = number_format($total, 2);

        $rowsHtml = '';
        $textItemLines = [];
        foreach ($verifiedItems as $vi) {
            $itemName = htmlspecialchars($vi['item_name'], ENT_QUOTES, 'UTF-8');
            $unitPriceFmt = number_format((float)$vi['unit_price'], 2);
            $qtyInt = (int)$vi['quantity'];
            $lineTotalFmt = number_format((float)$vi['line_total'], 2);

            $rowsHtml .= "<tr>"
                . "<td style='padding:11px 12px;border-bottom:1px solid #e2e8df;vertical-align:top;'>"
                . "<strong>{$itemName}</strong><br>"
                . "<span style='font-size:12px;color:#5c645e;'>RM {$unitPriceFmt} &times; {$qtyInt}</span>"
                . "</td>"
                . "<td style='padding:11px 12px;text-align:right;border-bottom:1px solid #e2e8df;vertical-align:top;white-space:nowrap;'>"
                . "RM {$lineTotalFmt}"
                . "</td>"
                . "</tr>";

            $textLine = "- {$vi['item_name']} (RM {$unitPriceFmt} x {$qtyInt}) - RM {$lineTotalFmt}";
            if (!empty($vi['customization'])) {
                $custSafe = htmlspecialchars($vi['customization'], ENT_QUOTES, 'UTF-8');
                $rowsHtml .= "<tr>"
                    . "<td colspan='2' style='padding:0 12px 10px;font-size:12px;color:#707a73;border-bottom:1px solid #e2e8df;'>"
                    . "Note: {$custSafe}"
                    . "</td>"
                    . "</tr>";
                $textLine .= "\n  Note: {$vi['customization']}";
            }
            $textItemLines[] = $textLine;
        }

        $specialNotesHtml = '';
        $specialNotesText = '';
        if (!empty($specialNotes)) {
            $safeNotes = nl2br(htmlspecialchars($specialNotes, ENT_QUOTES, 'UTF-8'));
            $specialNotesHtml = "<h3 style='color:#013E39;margin:20px 0 8px;font-size:15px;'>Special Instructions</h3>"
                . "<p style='background:#f5f7f2;padding:12px 14px;border-radius:6px;margin:0;font-size:13px;color:#1b1e1c;'>{$safeNotes}</p>";
            $specialNotesText = "\nSpecial Instructions:\n{$specialNotes}\n";
        }

        $ptsBanner = $isMember
            ? 'Loyalty Points Earned: +' . $pointsEarned . ' pts'
            : 'Create a free Wazzaabi member account next time to earn loyalty points!';
        $safePtsBanner = htmlspecialchars($ptsBanner, ENT_QUOTES, 'UTF-8');

        $introMsg = ($payStatus === 'success')
            ? 'Thank you for ordering from Fusion by Wazzaabi. Your payment was successful. Please find your complete receipt below.'
            : 'Thank you for ordering from Fusion by Wazzaabi. Please complete payment at the counter using your order details below.';

        $subject = "Your Fusion Payment Receipt - {$receiptNo}";
        $htmlBody = "<!DOCTYPE html><html><body style='margin:0;padding:24px;background:#f4f6f2;font-family:Arial,Helvetica,sans-serif;color:#1b1e1c;line-height:1.55;'>"
            . "<div style='max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8df;border-radius:10px;overflow:hidden;'>"
            . "<div style='background:#013E39;color:#ffffff;padding:24px 20px;text-align:center;'>"
            . "<h1 style='margin:0;font-size:26px;letter-spacing:3px;'>FUSION</h1>"
            . "<p style='margin:2px 0 0;font-size:13px;color:#dce5d9;'>by Wazzaabi</p>"
            . "</div>"
            . "<div style='padding:24px;'>"
            . "<h2 style='color:#285b35;text-align:center;margin:0 0 14px;font-size:20px;'>{$headlineText}</h2>"
            . "<p style='margin:0 0 10px;font-size:14px;'>Hello {$safeName},</p>"
            . "<p style='margin:0 0 18px;font-size:14px;color:#333a35;'>{$introMsg}</p>"
            . "<h3 style='color:#013E39;margin:0 0 8px;font-size:15px;'>Receipt Information</h3>"
            . "<table style='width:100%;border-collapse:collapse;font-size:13px;'>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Receipt No.</td><td style='padding:6px 0;text-align:right;'><strong>{$safeReceipt}</strong></td></tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Order ID</td><td style='padding:6px 0;text-align:right;'><strong>#{$orderNo}</strong></td></tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Date &amp; Time</td><td style='padding:6px 0;text-align:right;'>{$safeDateTime}</td></tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Order Type</td><td style='padding:6px 0;text-align:right;'>{$safeOrderType}</td></tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Order Status</td><td style='padding:6px 0;text-align:right;'>{$safeOrderStatus}</td></tr>"
            . "</table>"
            . "<hr style='border:0;border-top:1px solid #e2e8df;margin:18px 0;'>"
            . "<h3 style='color:#013E39;margin:0 0 8px;font-size:15px;'>{$safeInfoHeading}</h3>"
            . "<p style='margin:0;font-size:13px;'><strong>Name:</strong> {$safeName}<br><strong>Email:</strong> {$safeEmail}</p>"
            . "<hr style='border:0;border-top:1px solid #e2e8df;margin:18px 0;'>"
            . "<h3 style='color:#013E39;margin:0 0 8px;font-size:15px;'>Order Details</h3>"
            . "<table style='width:100%;border-collapse:collapse;font-size:13px;'>"
            . "<thead><tr style='background:#eef2e9;'>"
            . "<th style='padding:10px 12px;text-align:left;'>Item</th>"
            . "<th style='padding:10px 12px;text-align:right;'>Amount</th>"
            . "</tr></thead>"
            . "<tbody>{$rowsHtml}</tbody>"
            . "</table>"
            . "<hr style='border:0;border-top:1px solid #e2e8df;margin:18px 0;'>"
            . "<h3 style='color:#013E39;margin:0 0 8px;font-size:15px;'>Payment Summary</h3>"
            . "<table style='width:100%;border-collapse:collapse;font-size:13px;'>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Subtotal</td><td style='padding:6px 0;text-align:right;'>RM {$subtotalFmt}</td></tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>SST (6% included)</td><td style='padding:6px 0;text-align:right;'>RM {$taxFmt}</td></tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Discount</td><td style='padding:6px 0;text-align:right;'>RM {$discountFmt}</td></tr>"
            . "<tr style='background:#eef2e9;font-size:16px;'>"
            . "<td style='padding:10px 12px;'><strong>{$totalLabel}</strong></td>"
            . "<td style='padding:10px 12px;text-align:right;'><strong>RM {$totalFmt}</strong></td>"
            . "</tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Payment Method</td><td style='padding:6px 0;text-align:right;'>{$safePaymentMethod}</td></tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Payment Status</td><td style='padding:6px 0;text-align:right;'>{$safePaymentStatus}</td></tr>"
            . "<tr><td style='padding:6px 0;color:#5c645e;'>Payment Reference</td><td style='padding:6px 0;text-align:right;'>{$safeReference}</td></tr>"
            . "</table>"
            . $specialNotesHtml
            . "<div style='margin-top:18px;background:#eef4e6;color:#013E39;padding:10px 12px;border-radius:6px;font-size:12.5px;font-weight:700;text-align:center;'>{$safePtsBanner}</div>"
            . "<hr style='border:0;border-top:1px solid #e2e8df;margin:20px 0;'>"
            . "<div style='text-align:center;font-size:13px;'>"
            . "<h3 style='color:#013E39;margin:0 0 4px;'>Thank You!</h3>"
            . "<p style='margin:0 0 4px;color:#333a35;'>We appreciate your support.</p>"
            . "<p style='margin:0;color:#707a73;font-size:12px;'>Fusion by Wazzaabi &middot; No. 33 Ibraco Town Square, Bintulu &middot; +6012 202 0284</p>"
            . "</div>"
            . "</div></div></body></html>";

        $textBody = "FUSION BY WAZZAABI - PAYMENT RECEIPT\n\n"
            . "Hello {$customerName},\n\n"
            . "Receipt No: {$receiptNo}\n"
            . "Order ID: #{$orderNo}\n"
            . "Date & Time: {$dateText}\n"
            . "Order Type: {$typeText}\n"
            . "Order Status: {$orderStatusText}\n\n"
            . "ORDER DETAILS:\n"
            . implode("\n", $textItemLines) . "\n\n"
            . "Subtotal: RM {$subtotalFmt}\n"
            . "SST (6% included): RM {$taxFmt}\n"
            . "Discount: RM {$discountFmt}\n"
            . "{$totalLabel}: RM {$totalFmt}\n"
            . "Payment Method: {$methodText}\n"
            . "Payment Status: {$paymentStatusText}\n"
            . "Payment Reference: {$reference}\n"
            . $specialNotesText
            . "\n{$ptsBanner}\n\n"
            . "Thank you for choosing Fusion by Wazzaabi!\n"
            . "No. 33 Ibraco Town Square, Bintulu | +6012 202 0284";

        $emailSent = send_notification_email($receiptEmail, $subject, $htmlBody, true, $textBody);

        // Log notification in MySQL email_notifications table if present
        try {
            $notifStmt = $pdo->prepare("
                INSERT INTO email_notifications (user_id, order_id, type, recipient_email, subject, status)
                VALUES (:user_id, :order_id, 'order_receipt', :recipient_email, :subject, :status)
            ");
            $notifStmt->execute([
                ':user_id'         => $userId,
                ':order_id'        => $orderId,
                ':recipient_email' => $receiptEmail,
                ':subject'         => $subject,
                ':status'          => $emailSent ? 'sent' : 'failed',
            ]);
        } catch (PDOException $ignore) {
            // Keep order response succeeding even if optional log column differs
        }
    }

    echo json_encode([
        'ok'             => true,
        'order_id'       => $orderId,
        'is_guest'       => !$isMember,
        'order_no'       => $orderNo,
        'receipt_no'     => $receiptNo,
        'receipt_email'  => $receiptEmail !== '' ? $receiptEmail : null,
        'email_sent'     => $emailSent,
        'order_type'     => $orderType,
        'table_label'    => $tableLabel,
        'payment_method' => $paymentMethod,
        'payment_status' => $payStatus,
        'subtotal'       => $subtotal,
        'tax'            => $tax,
        'discount'       => $discount,
        'total'          => $total,
        'points_earned'  => $pointsEarned,
        'loyalty_points' => $newBalance,
    ], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error while creating order.']);
}