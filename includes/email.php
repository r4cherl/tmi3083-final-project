
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dompdf\Dompdf;
use Dompdf\Options;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Send the complete order receipt to the member's registered email.
 *
 * @param PDO $pdo Database connection
 * @param int $orderId Order ID
 * @return bool True when email is sent successfully
 */
function sendOrderReceiptEmail(PDO $pdo, int $orderId): bool
{
    try {
        $config = require __DIR__ . '/../config/email_config.php';

        // Retrieve order, member and payment information.
        $stmt = $pdo->prepare("
            SELECT
                o.order_id,
                o.user_id,
                o.order_type,
                o.order_status,
                o.subtotal,
                o.tax,
                o.discount,
                o.total,
                o.special_notes,
                o.created_at,
                u.full_name,
                u.email,
                p.receipt_no,
                p.method,
                p.amount,
                p.status AS payment_status,
                p.reference,
                p.paid_at
            FROM orders o
            INNER JOIN users u ON o.user_id = u.user_id
            INNER JOIN payments p ON o.order_id = p.order_id
            WHERE o.order_id = ?
            LIMIT 1
        ");

        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order || empty($order['email'])) {
            error_log('Fusion email error: Order or recipient email not found.');
            return false;
        }

        // Retrieve purchased items.
        $itemStmt = $pdo->prepare("
            SELECT
                item_name,
                unit_price,
                quantity,
                line_total,
                customization
            FROM order_items
            WHERE order_id = ?
        ");

        $itemStmt->execute([$orderId]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($items)) {
            error_log('Fusion email error: No order items found.');
            return false;
        }

        $paymentMethods = [
            'tng_ewallet' => "Touch 'n Go eWallet",
            'grabpay' => 'GrabPay',
            'applepay' => 'Apple Pay',
            'card' => 'Credit / Debit Card'
        ];

        $paymentMethod = $paymentMethods[$order['method']]
            ?? $order['method'];

        // Escape dynamic content before inserting it into HTML.
        $safeName = htmlspecialchars(
            $order['full_name'],
            ENT_QUOTES,
            'UTF-8'
        );

        $safeEmail = htmlspecialchars(
            $order['email'],
            ENT_QUOTES,
            'UTF-8'
        );

        $safeReceipt = htmlspecialchars(
            $order['receipt_no'],
            ENT_QUOTES,
            'UTF-8'
        );

        $safeOrderType = htmlspecialchars(
            ucfirst(str_replace('_', ' ', $order['order_type'])),
            ENT_QUOTES,
            'UTF-8'
        );

        $safeOrderStatus = htmlspecialchars(
            ucfirst($order['order_status']),
            ENT_QUOTES,
            'UTF-8'
        );

        $safePaymentMethod = htmlspecialchars(
            $paymentMethod,
            ENT_QUOTES,
            'UTF-8'
        );

        $safePaymentStatus = htmlspecialchars(
            ucfirst($order['payment_status']),
            ENT_QUOTES,
            'UTF-8'
        );

        $safeReference = htmlspecialchars(
            $order['reference'] ?? '',
            ENT_QUOTES,
            'UTF-8'
        );

        $dateTime = date(
            'd M Y, h:i A',
            strtotime($order['created_at'])
        );

        $safeDateTime = htmlspecialchars(
            $dateTime,
            ENT_QUOTES,
            'UTF-8'
        );

        // Build the purchased-items section.
        $itemsHtml = '';

        foreach ($items as $item) {
            $itemName = htmlspecialchars(
                $item['item_name'],
                ENT_QUOTES,
                'UTF-8'
            );

            $unitPrice = number_format(
                (float) $item['unit_price'],
                2
            );

            $quantity = (int) $item['quantity'];

            $lineTotal = number_format(
                (float) $item['line_total'],
                2
            );

            $itemsHtml .= "
                <tr>
                    <td style='padding:12px;border-bottom:1px solid #e2e8df;'>
                        <strong>{$itemName}</strong>
                        <br>
                        <small>RM {$unitPrice} × {$quantity}</small>
                    </td>
                    <td style='padding:12px;text-align:right;border-bottom:1px solid #e2e8df;'>
                        RM {$lineTotal}
                    </td>
                </tr>
            ";

            if (!empty($item['customization'])) {
                $customization = htmlspecialchars(
                    $item['customization'],
                    ENT_QUOTES,
                    'UTF-8'
                );

                $itemsHtml .= "
                    <tr>
                        <td colspan='2' style='padding:0 12px 12px;color:#707a73;'>
                            Note: {$customization}
                        </td>
                    </tr>
                ";
            }
        }

        $subtotal = number_format((float) $order['subtotal'], 2);
        $tax = number_format((float) $order['tax'], 2);
        $discount = number_format((float) $order['discount'], 2);
        $total = number_format((float) $order['amount'], 2);

        $specialNotesHtml = '';

        if (!empty($order['special_notes'])) {
            $safeNotes = nl2br(
                htmlspecialchars(
                    $order['special_notes'],
                    ENT_QUOTES,
                    'UTF-8'
                )
            );

            $specialNotesHtml = "
                <h3 style='color:#003e39;'>Special Instructions</h3>
                <p style='background:#f5f7f2;padding:15px;border-radius:6px;'>
                    {$safeNotes}
                </p>
            ";
        }

        // Prepare email.
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';

        $mail->isSMTP();
        $mail->Host = $config['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp_username'];
        $mail->Password = $config['smtp_password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $config['smtp_port'];

        $mail->setFrom(
            $config['from_email'],
            $config['from_name']
        );

        $mail->addAddress(
            $order['email'],
            $order['full_name']
        );

        $mail->isHTML(true);
        $mail->Subject = 'Your Fusion Payment Receipt - ' . $order['receipt_no'];

        // Full HTML receipt.
        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:650px;margin:auto;color:#1b1e1c;line-height:1.6;'>

                <div style='background:#003e39;color:white;padding:25px;text-align:center;border-radius:8px 8px 0 0;'>
                    <h1 style='margin:0;letter-spacing:3px;'>FUSION</h1>
                    <p style='margin:0;color:#dce5d9;'>by Wazzaabi</p>
                </div>

                <div style='padding:25px;border:1px solid #e2e8df;border-top:0;'>

                    <h2 style='color:#285b35;text-align:center;'>
                        Payment Successful
                    </h2>

                    <p>Hello {$safeName},</p>

                    <p>
                        Thank you for ordering from Fusion.
                        Your payment was successful. Please find your
                        complete receipt below.
                    </p>

                    <h3 style='color:#003e39;'>Receipt Information</h3>

                    <table style='width:100%;border-collapse:collapse;'>
                        <tr>
                            <td style='padding:7px;'>Receipt No.</td>
                            <td style='padding:7px;text-align:right;'><strong>{$safeReceipt}</strong></td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Order ID</td>
                            <td style='padding:7px;text-align:right;'>#{$order['order_id']}</td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Date &amp; Time</td>
                            <td style='padding:7px;text-align:right;'>{$safeDateTime}</td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Order Type</td>
                            <td style='padding:7px;text-align:right;'>{$safeOrderType}</td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Order Status</td>
                            <td style='padding:7px;text-align:right;'>{$safeOrderStatus}</td>
                        </tr>
                    </table>

                    <hr style='border:0;border-top:1px solid #e2e8df;margin:20px 0;'>

                    <h3 style='color:#003e39;'>Member Information</h3>

                    <p>
                        <strong>Name:</strong> {$safeName}<br>
                        <strong>Email:</strong> {$safeEmail}
                    </p>

                    <hr style='border:0;border-top:1px solid #e2e8df;margin:20px 0;'>

                    <h3 style='color:#003e39;'>Order Details</h3>

                    <table style='width:100%;border-collapse:collapse;'>
                        <thead>
                            <tr style='background:#eef2e9;'>
                                <th style='padding:12px;text-align:left;'>Item</th>
                                <th style='padding:12px;text-align:right;'>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            {$itemsHtml}
                        </tbody>
                    </table>

                    <hr style='border:0;border-top:1px solid #e2e8df;margin:20px 0;'>

                    <h3 style='color:#003e39;'>Payment Summary</h3>

                    <table style='width:100%;border-collapse:collapse;'>
                        <tr>
                            <td style='padding:7px;'>Subtotal</td>
                            <td style='padding:7px;text-align:right;'>RM {$subtotal}</td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Tax</td>
                            <td style='padding:7px;text-align:right;'>RM {$tax}</td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Discount</td>
                            <td style='padding:7px;text-align:right;'>RM {$discount}</td>
                        </tr>
                        <tr style='background:#eef2e9;font-size:18px;'>
                            <td style='padding:12px;'><strong>Total Paid</strong></td>
                            <td style='padding:12px;text-align:right;'><strong>RM {$total}</strong></td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Payment Method</td>
                            <td style='padding:7px;text-align:right;'>{$safePaymentMethod}</td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Payment Status</td>
                            <td style='padding:7px;text-align:right;'>{$safePaymentStatus}</td>
                        </tr>
                        <tr>
                            <td style='padding:7px;'>Payment Reference</td>
                            <td style='padding:7px;text-align:right;'>{$safeReference}</td>
                        </tr>
                    </table>

                    {$specialNotesHtml}

                    <hr style='border:0;border-top:1px solid #e2e8df;margin:20px 0;'>

                    <div style='text-align:center;'>
                        <h3 style='color:#003e39;'>Thank You!</h3>
                        <p>We appreciate your support.</p>
                        <p style='color:#707a73;'>Fusion by Wazzaabi</p>
                    </div>

                </div>
            </div>
        ";

        // Plain-text version for email clients that do not display HTML.
        $mail->AltBody =
            "FUSION BY WAZZAABI - PAYMENT RECEIPT\n\n" .
            "Hello {$order['full_name']},\n\n" .
            "Receipt No: {$order['receipt_no']}\n" .
            "Order ID: {$order['order_id']}\n" .
            "Order Type: {$order['order_type']}\n" .
            "Order Status: {$order['order_status']}\n" .
            "Subtotal: RM {$subtotal}\n" .
            "Tax: RM {$tax}\n" .
            "Discount: RM {$discount}\n" .
            "Total Paid: RM {$total}\n" .
            "Payment Method: {$paymentMethod}\n" .
            "Payment Status: {$order['payment_status']}\n" .
            "Payment Reference: {$order['reference']}\n\n" .
            "ORDER ITEMS:\n" .
            implode("\n", array_map(
                static function ($item) {
                    return $item['item_name'] .
                        ' x ' . (int) $item['quantity'] .
                        ' - RM ' . number_format((float) $item['line_total'], 2);
                },
                $items
            )) .
            "\n\nThank you for choosing Fusion!";

        // Generate an A4 PDF receipt using the same HTML content as the email.
        $pdfOptions = new Options();
        $pdfOptions->set('isRemoteEnabled', false);
        $pdfOptions->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($pdfOptions);
        $dompdf->loadHtml($mail->Body, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $pdfContent = $dompdf->output();
        $safeReceiptFileName = preg_replace(
            '/[^A-Za-z0-9_-]/',
            '_',
            (string) $order['receipt_no']
        );

        $mail->addStringAttachment(
            $pdfContent,
            'Fusion_Receipt_' . $safeReceiptFileName . '.pdf',
            'base64',
            'application/pdf'
        );

        $mail->send();

        return true;

    } catch (Throwable $e) {
        error_log('Fusion receipt email error: ' . $e->getMessage());
        return false;
    }
}
