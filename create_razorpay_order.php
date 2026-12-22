<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/conn.php';
require_once __DIR__ . '/includes/razorpay_client.php';

if (!isset($_SESSION['email']) || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Session expired. Please log in again.']);
    exit();
}

$dbLink = $con ?? $conn ?? null;
if (!$dbLink) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database connection unavailable.']);
    exit();
}

if (!aranoz_rzp_has_credentials()) {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'message' => 'Razorpay API keys are not configured yet. Configure RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in C:\\xampp\\razorpay_config.php.'
    ]);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$pending = $_SESSION['aranoz_pending_checkout'] ?? null;
if (!is_array($pending) || (int)($pending['user_id'] ?? 0) !== $user_id || empty($pending['payment_token'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Missing checkout session. Please return to Checkout.']);
    exit();
}

$stmt = mysqli_prepare(
    $dbLink,
    "SELECT `products`.`id`, `products`.`title`, `products`.`price`, `products`.`qty` AS `stock_qty`, `cart`.`qty` AS `cart_qty`
     FROM `cart`
     INNER JOIN `products` ON `products`.`id` = `cart`.`product_id`
     WHERE `cart`.`user_id` = ?"
);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Failed to read cart items.']);
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$subtotal = 0.0;
$totalQty = 0;
while ($row = mysqli_fetch_assoc($res)) {
    $q = (int)$row['cart_qty'];
    $stock = (int)$row['stock_qty'];
    $price = (float)$row['price'];
    if ($q <= 0 || $q > $stock || $price < 0) {
        mysqli_stmt_close($stmt);
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Insufficient stock or invalid price for ' . (string)$row['title'] . '.']);
        exit();
    }
    $subtotal += ($price * $q);
    $totalQty += $q;
}
mysqli_stmt_close($stmt);

$shipping = 49 * $totalQty;
$payableRupees = $subtotal + $shipping;
$amountPaise = (int)round($payableRupees * 100);

if ($amountPaise <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Payable amount must be greater than zero.']);
    exit();
}

$internalRef = 'ARZ-' . $user_id . '-' . substr((string)$pending['payment_token'], 0, 10);
$apiResp = aranoz_rzp_api_request('POST', 'orders', [
    'amount'          => $amountPaise,
    'currency'        => 'INR',
    'receipt'         => $internalRef,
    'payment_capture' => 1,
    'notes'           => [
        'internal_ref' => $internalRef,
        'user_id'      => (string)$user_id,
    ],
]);

if (!$apiResp['ok'] || empty($apiResp['data']['id'])) {
    http_response_code(502);
    echo json_encode([
        'ok' => false,
        'message' => $apiResp['error'] ?? 'Could not initialize Razorpay order.',
        'status_state' => 'Failed',
    ]);
    exit();
}

$rzpOrderId = (string)$apiResp['data']['id'];
$cfg = aranoz_rzp_config();

$_SESSION['aranoz_rzp_attempt'] = [
    'user_id'           => $user_id,
    'payment_token'     => (string)$pending['payment_token'],
    'internal_ref'      => $internalRef,
    'razorpay_order_id' => $rzpOrderId,
    'amount_paise'      => $amountPaise,
    'payable_rupees'    => $payableRupees,
    'payment_status'    => 'Created',
];

$fields = is_array($pending['fields'] ?? null) ? $pending['fields'] : [];
$fullName = trim((string)($fields['first_name'] ?? '') . ' ' . (string)($fields['last_name'] ?? ''));

echo json_encode([
    'ok'                => true,
    'key_id'            => (string)$cfg['key_id'],
    'razorpay_order_id' => $rzpOrderId,
    'amount_paise'      => $amountPaise,
    'amount_display'    => number_format($payableRupees, 2, '.', ''),
    'currency'          => 'INR',
    'internal_ref'      => $internalRef,
    'customer'          => [
        'name'    => $fullName,
        'email'   => (string)($fields['compemailany'] ?? $_SESSION['email']),
        'contact' => (string)($fields['number'] ?? ''),
    ],
]);