<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/conn.php';
require_once __DIR__ . '/includes/razorpay_client.php';

if (!isset($_SESSION['email']) || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'status_state' => 'Failed', 'message' => 'Session expired.']);
    exit();
}

$dbLink = $con ?? $conn ?? null;
if (!$dbLink) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'status_state' => 'Failed', 'message' => 'Database unavailable.']);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$attempt = $_SESSION['aranoz_rzp_attempt'] ?? null;

$rzpOrderId = trim((string)($_POST['razorpay_order_id'] ?? ''));
$rzpPaymentId = trim((string)($_POST['razorpay_payment_id'] ?? ''));
$rzpSignature = trim((string)($_POST['razorpay_signature'] ?? ''));

if (
    !is_array($attempt) ||
    (int)($attempt['user_id'] ?? 0) !== $user_id ||
    $rzpOrderId === '' ||
    $rzpPaymentId === '' ||
    $rzpSignature === '' ||
    !hash_equals((string)($attempt['razorpay_order_id'] ?? ''), $rzpOrderId)
) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'status_state' => 'Failed', 'message' => 'Invalid payment verification parameters.']);
    exit();
}

if (!aranoz_rzp_verify_checkout_signature($rzpOrderId, $rzpPaymentId, $rzpSignature)) {
    $_SESSION['aranoz_rzp_attempt']['payment_status'] = 'Failed';
    http_response_code(400);
    echo json_encode(['ok' => false, 'status_state' => 'Failed', 'message' => 'Payment signature verification failed.']);
    exit();
}

$payCheck = aranoz_rzp_api_request('GET', 'payments/' . rawurlencode($rzpPaymentId));
if (!$payCheck['ok'] || !is_array($payCheck['data'])) {
    $_SESSION['aranoz_rzp_attempt']['payment_status'] = 'Pending';
    echo json_encode([
        'ok' => false,
        'status_state' => 'Pending',
        'message' => 'Payment verification is pending confirmation from the gateway. Please retry status check.',
    ]);
    exit();
}

$payData = $payCheck['data'];
$gatewayStatus = (string)($payData['status'] ?? '');
$gatewayOrderId = (string)($payData['order_id'] ?? '');
$gatewayAmount = (int)($payData['amount'] ?? 0);
$gatewayMethod = strtoupper((string)($payData['method'] ?? 'ONLINE'));

if ($gatewayOrderId !== $rzpOrderId || $gatewayAmount !== (int)$attempt['amount_paise']) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'status_state' => 'Failed', 'message' => 'Payment amount or order mismatch.']);
    exit();
}

if ($gatewayStatus === 'authorized' || $gatewayStatus === 'created') {
    $_SESSION['aranoz_rzp_attempt']['payment_status'] = 'Pending';
    echo json_encode([
        'ok' => false,
        'status_state' => 'Pending',
        'message' => 'Payment is currently pending capture/settlement.',
    ]);
    exit();
}

if ($gatewayStatus !== 'captured') {
    $_SESSION['aranoz_rzp_attempt']['payment_status'] = 'Failed';
    echo json_encode([
        'ok' => false,
        'status_state' => 'Failed',
        'message' => 'Payment was not captured (status: ' . $gatewayStatus . '). You can retry payment safely.',
    ]);
    exit();
}

mysqli_begin_transaction($dbLink);
$txOk = true;

$cartRows = [];
$cStmt = mysqli_prepare(
    $dbLink,
    "SELECT `products`.`id`, `products`.`title`, `products`.`price`, `products`.`qty` AS `stock_qty`, `cart`.`qty` AS `cart_qty`
     FROM `cart`
     INNER JOIN `products` ON `products`.`id` = `cart`.`product_id`
     WHERE `cart`.`user_id` = ?"
);
if (!$cStmt) {
    $txOk = false;
} else {
    mysqli_stmt_bind_param($cStmt, "i", $user_id);
    mysqli_stmt_execute($cStmt);
    $cRes = mysqli_stmt_get_result($cStmt);
    while ($cRes && ($r = mysqli_fetch_assoc($cRes))) {
        $cartRows[] = $r;
    }
    mysqli_stmt_close($cStmt);
}

if (empty($cartRows)) {
    $txOk = false;
}

$statusLabel = 'Confirmed';
$payStatusPaid = 'Paid';
$methodLabel = 'Razorpay (' . $gatewayMethod . ')';

$updStock = mysqli_prepare($dbLink, "UPDATE `products` SET `qty` = `qty` - ? WHERE `id` = ? AND `qty` >= ?");
$insOrder = mysqli_prepare(
    $dbLink,
    "INSERT INTO `orders`
     (`product_id`, `user_id`, `product_qty`, `order_amount`, `payment_method`, `payment_status`, `razorpay_order_id`, `razorpay_payment_id`, `transaction_ref`, `paid_at`, `status`)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)"
);

if (!$updStock || !$insOrder) {
    $txOk = false;
} else {
    foreach ($cartRows as $row) {
        $pid = (int)$row['id'];
        $q = (int)$row['cart_qty'];
        $p = (float)$row['price'];
        if ($q <= 0 || $q > (int)$row['stock_qty']) {
            $txOk = false;
            break;
        }
        $lineTotal = ($p * $q) + (49 * $q);
        mysqli_stmt_bind_param($updStock, "iii", $q, $pid, $q);
        if (!mysqli_stmt_execute($updStock) || mysqli_stmt_affected_rows($updStock) < 1) {
            $txOk = false;
            break;
        }
        mysqli_stmt_bind_param(
            $insOrder,
            "iiidssssss",
            $pid,
            $user_id,
            $q,
            $lineTotal,
            $methodLabel,
            $payStatusPaid,
            $rzpOrderId,
            $rzpPaymentId,
            $rzpPaymentId,
            $statusLabel
        );
        if (!mysqli_stmt_execute($insOrder)) {
            $txOk = false;
            break;
        }
    }
}

if ($updStock) {
    mysqli_stmt_close($updStock);
}
if ($insOrder) {
    mysqli_stmt_close($insOrder);
}

if ($txOk) {
    $delCart = mysqli_prepare($dbLink, "DELETE FROM `cart` WHERE `user_id` = ?");
    if ($delCart) {
        mysqli_stmt_bind_param($delCart, "i", $user_id);
        if (!mysqli_stmt_execute($delCart)) {
            $txOk = false;
        }
        mysqli_stmt_close($delCart);
    } else {
        $txOk = false;
    }
}

if ($txOk) {
    mysqli_commit($dbLink);
    unset($_SESSION['aranoz_pending_checkout'], $_SESSION['aranoz_rzp_attempt']);
    $_SESSION['aranoz_last_payment'] = [
        'payment_method'      => $methodLabel,
        'payment_status'      => 'Paid',
        'razorpay_order_id'   => $rzpOrderId,
        'razorpay_payment_id' => $rzpPaymentId,
        'transaction_ref'     => $rzpPaymentId,
    ];
    echo json_encode([
        'ok'                  => true,
        'status_state'        => 'Paid',
        'razorpay_order_id'   => $rzpOrderId,
        'razorpay_payment_id' => $rzpPaymentId,
        'redirect'            => 'confirmation.php',
    ]);
} else {
    mysqli_rollback($dbLink);
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'status_state' => 'Failed',
        'message' => 'Payment verified by Razorpay, but order recording encountered an error. Contact support with Payment ID: ' . $rzpPaymentId,
    ]);
}