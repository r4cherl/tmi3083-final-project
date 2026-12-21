
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function sendOrderConfirmationEmail(
    string $recipientEmail,
    string $recipientName,
    string $receiptNo,
    float $total,
    string $orderType
): bool {

    $config = require __DIR__ . '/../config/email_config.php';

    $mail = new PHPMailer(true);
    $mail->CharSet = 'UTF-8';

    try {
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

        $mail->addAddress($recipientEmail, $recipientName);

        $mail->isHTML(true);
        $mail->Subject = 'Your Fusion Order Confirmation - ' . $receiptNo;

        $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeReceipt = htmlspecialchars($receiptNo, ENT_QUOTES, 'UTF-8');
        $safeOrderType = htmlspecialchars($orderType, ENT_QUOTES, 'UTF-8');

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;'>
                <h2 style='color:#30251f;'>Fusion by Wazzaabi</h2>

                <h3>Thank you for your order!</h3>

                <p>Hello {$safeName},</p>

                <p>Your payment was successful. Here are your order details:</p>

                <div style='background:#f5f5f5;padding:20px;border-radius:8px;'>
                    <p><strong>Receipt Number:</strong> {$safeReceipt}</p>
                    <p><strong>Order Type:</strong> {$safeOrderType}</p>
                    <p><strong>Total Paid:</strong> RM " . number_format($total, 2) . "</p>
                    <p><strong>Payment Status:</strong> Successful</p>
                </div>

                <p>Thank you for choosing Fusion!</p>
                <p>Fusion by Wazzaabi</p>
            </div>
        ";

        $mail->AltBody =
            "Hello {$recipientName}, your Fusion payment was successful. " .
            "Receipt: {$receiptNo}. Order type: {$orderType}. " .
            "Total paid: RM " . number_format($total, 2);

        $mail->send();

        return true;

    } catch (Exception $e) {
        error_log('Fusion email error: ' . $mail->ErrorInfo);
        return false;
    }
}
