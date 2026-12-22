<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/conn.php';
require_once __DIR__ . '/includes/razorpay_client.php';

$dbLink = $con ?? $conn ?? null;
if (!$dbLink) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database unavailable']);
    exit();
}

$rawBody = (string)file_get_contents('php://input');
$sigHeader = (string)($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');

if (!aranoz_rzp_verify_webhook_signature($rawBody, $sigHeader)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid webhook signature']);
    exit();
}

$event = json_decode($rawBody, true);
if (!is_array($event)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
    exit();
}

$eventType = (string)($event['event'] ?? '');
$paymentEntity = $event['payload']['payment']['entity'] ?? [];
$orderEntity = $event['payload']['order']['entity'] ?? [];

$rzpPaymentId = (string)($paymentEntity['id'] ?? '');
$rzpOrderId = (string)($paymentEntity['order_id'] ?? ($orderEntity['id'] ?? ''));

if ($eventType === 'payment.captured' || $eventType === 'order.paid') {
    if ($rzpOrderId !== '' && $rzpPaymentId !== '') {
        $stmt = mysqli_prepare(
            $dbLink,
            "UPDATE `orders`
             SET `payment_status` = 'Paid',
                 `razorpay_payment_id` = COALESCE(`razorpay_payment_id`, ?),
                 `transaction_ref` = COALESCE(`transaction_ref`, ?),
                 `paid_at` = COALESCE(`paid_at`, NOW())
             WHERE `razorpay_order_id` = ? AND `payment_status` <> 'Paid'"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sss", $rzpPaymentId, $rzpPaymentId, $rzpOrderId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
} elseif ($eventType === 'payment.failed') {
    if ($rzpOrderId !== '') {
        $stmt = mysqli_prepare(
            $dbLink,
            "UPDATE `orders`
             SET `payment_status` = 'Failed'
             WHERE `razorpay_order_id` = ? AND `payment_status` <> 'Paid'"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $rzpOrderId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

http_response_code(200);
echo json_encode(['ok' => true, 'event' => $eventType]);