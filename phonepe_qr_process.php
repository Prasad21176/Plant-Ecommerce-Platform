<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ob_start();

require_once __DIR__ . '/includes/conn.php';

if (!isset($_SESSION['email']) || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_utr') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['aranoz_qr_csrf']) || !hash_equals((string)$_SESSION['aranoz_qr_csrf'], $csrf)) {
        $_SESSION['aranoz_qr_error'] = 'Invalid security token. Please reload and try again.';
        header('Location: payment.php');
        exit();
    }

    $utr = strtoupper(trim((string)($_POST['transaction_reference'] ?? '')));
    if (!preg_match('/^[A-Z0-9_-]{8,36}$/', $utr)) {
        $_SESSION['aranoz_qr_error'] = 'Enter a valid UPI Transaction ID / UTR (8-36 alphanumeric characters).';
        header('Location: payment.php');
        exit();
    }

    $dupStmt = mysqli_prepare($con, "SELECT `id` FROM `phonepe_qr_transactions` WHERE `transaction_reference` = ? LIMIT 1");
    if ($dupStmt) {
        mysqli_stmt_bind_param($dupStmt, "s", $utr);
        mysqli_stmt_execute($dupStmt);
        $dupRes = mysqli_stmt_get_result($dupStmt);
        $exists = ($dupRes && mysqli_num_rows($dupRes) > 0);
        mysqli_stmt_close($dupStmt);
        if ($exists) {
            $_SESSION['aranoz_qr_error'] = 'This UPI Transaction ID / UTR has already been submitted.';
            header('Location: payment.php');
            exit();
        }
    }

    // Compute actual payable amount server-side
    $subtotal = 0.0;
    $shipping = 0.0;
    $cartRows = [];
    $cStmt = mysqli_prepare(
        $con,
        "SELECT `products`.`id`, `products`.`title`, `products`.`price`, `products`.`qty` AS `stock_qty`, `cart`.`qty` AS `cart_qty`
         FROM `cart`
         INNER JOIN `products` ON `products`.`id` = `cart`.`product_id`
         WHERE `cart`.`user_id` = ?"
    );
    if ($cStmt) {
        mysqli_stmt_bind_param($cStmt, "i", $user_id);
        mysqli_stmt_execute($cStmt);
        $cRes = mysqli_stmt_get_result($cStmt);
        if ($cRes) {
            while ($r = mysqli_fetch_assoc($cRes)) {
                $cartRows[] = $r;
            }
        }
        mysqli_stmt_close($cStmt);
    }

    if (empty($cartRows)) {
        $_SESSION['aranoz_qr_error'] = 'Your cart is empty.';
        header('Location: payment.php');
        exit();
    }

    mysqli_begin_transaction($con);
    $ok = true;
    $orderId = 0;
    $runningAmt = 0.0;
    $method = 'UPI_QR';
    $provider = 'PhonePe';
    $currency = 'INR';
    $payStatus = 'verification_pending';
    $orderStatus = 'Pending Verification';
    $verStatus = 'pending';

    $insOrder = mysqli_prepare(
        $con,
        "INSERT INTO `orders` (`product_id`, `user_id`, `product_qty`, `order_amount`, `payment_method`, `payment_status`, `status`)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $insTx = mysqli_prepare(
        $con,
        "INSERT INTO `phonepe_qr_transactions`
         (`order_id`, `user_id`, `payment_method`, `payment_provider`, `transaction_reference`, `amount`, `currency`, `payment_status`, `verification_status`)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    if (!$insOrder || !$insTx) {
        $ok = false;
    } else {
        foreach ($cartRows as $row) {
            $pid = (int)$row['id'];
            $qty = (int)$row['cart_qty'];
            $price = (float)$row['price'];
            if ($qty <= 0 || $qty > (int)$row['stock_qty']) {
                $ok = false;
                $_SESSION['aranoz_qr_error'] = 'Insufficient stock for ' . (string)$row['title'] . '.';
                break;
            }
            $itemAmt = round(($price * $qty) + (49.0 * $qty), 2);
            $runningAmt += $itemAmt;

            mysqli_stmt_bind_param($insOrder, "iiidsss", $pid, $user_id, $qty, $itemAmt, $method, $payStatus, $orderStatus);
            if (!mysqli_stmt_execute($insOrder)) {
                $ok = false;
                $_SESSION['aranoz_qr_error'] = 'Could not record pending order.';
                break;
            }
            if ($orderId === 0) {
                $orderId = (int)mysqli_insert_id($con);
            }
        }

        if ($ok && $orderId > 0) {
            $totalAmt = round($runningAmt, 2);
            mysqli_stmt_bind_param($insTx, "iisssdsss", $orderId, $user_id, $method, $provider, $utr, $totalAmt, $currency, $payStatus, $verStatus);
            if (!mysqli_stmt_execute($insTx)) {
                $ok = false;
                $_SESSION['aranoz_qr_error'] = 'Could not record transaction reference.';
            }
        }
    }

    if ($insOrder) { mysqli_stmt_close($insOrder); }
    if ($insTx) { mysqli_stmt_close($insTx); }

    if ($ok) {
        $delCart = mysqli_prepare($con, "DELETE FROM `cart` WHERE `user_id` = ?");
        if ($delCart) {
            mysqli_stmt_bind_param($delCart, "i", $user_id);
            if (!mysqli_stmt_execute($delCart)) {
                $ok = false;
            }
            mysqli_stmt_close($delCart);
        }
    }

    if ($ok) {
        mysqli_commit($con);
        unset($_SESSION['aranoz_pending_checkout']);
        $_SESSION['aranoz_qr_pending_msg'] = 'Your payment details have been submitted successfully (UTR: ' . $utr . '). We are verifying your transaction.';
    } else {
        mysqli_rollback($con);
        if (empty($_SESSION['aranoz_qr_error'])) {
            $_SESSION['aranoz_qr_error'] = 'Payment verification submission failed. Please retry.';
        }
    }

    header('Location: payment.php');
    exit();
}

// Receipt view/download ONLY for verified paid transactions owned by this user
$txId = isset($_GET['tx_id']) ? (int)$_GET['tx_id'] : 0;
$stmt = mysqli_prepare(
    $con,
    "SELECT `t`.*, `o`.`product_qty`, `p`.`title` AS `product_title`, `p`.`price` AS `unit_price`
     FROM `phonepe_qr_transactions` `t`
     INNER JOIN `orders` `o` ON `t`.`order_id` = `o`.`id`
     INNER JOIN `products` `p` ON `o`.`product_id` = `p`.`id`
     WHERE `t`.`id` = ? AND `t`.`user_id` = ? AND `t`.`verification_status` = 'approved' AND `t`.`payment_status` = 'paid'
     LIMIT 1"
);
$rec = null;
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $txId, $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rec = $res ? (mysqli_fetch_assoc($res) ?: null) : null;
    mysqli_stmt_close($stmt);
}

if (!$rec) {
    http_response_code(403);
    exit('Receipt is available only after payment verification is approved.');
}

$receiptNo = 'ARZ-RCP-' . (int)$rec['id'] . '-' . (int)$rec['order_id'];
$orderRef = 'ORD-' . (int)$rec['order_id'];
$amt = (float)$rec['amount'];
$qty = (int)$rec['product_qty'];
$unit = (float)$rec['unit_price'];
$sub = round($unit * $qty, 2);
$ship = max(0.0, round($amt - $sub, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ARANOZ Payment Receipt — <?php echo htmlspecialchars($receiptNo, ENT_QUOTES, 'UTF-8'); ?></title>
<style>
  body { font-family: Arial, sans-serif; background: #F8F7F1; color: #13241D; padding: 32px; }
  .box { max-width: 720px; margin: 0 auto; background: #FFFFFF; border: 1px solid #DFE7E2; border-radius: 16px; padding: 28px; }
  h1 { color: #164B38; margin: 0 0 6px; font-size: 22px; }
  .row { margin: 6px 0; font-size: 14px; }
  .total { font-size: 18px; font-weight: 700; color: #164B38; margin-top: 14px; }
  .btn { display: inline-block; margin-top: 20px; padding: 10px 18px; background: #164B38; color: #FFFFFF; text-decoration: none; border-radius: 10px; border: 0; cursor: pointer; }
  @media print { .btn { display: none; } }
</style>
</head>
<body>
  <div class="box">
    <div>ARANOZ</div>
    <h1>PAYMENT RECEIPT — PAID</h1>
    <div class="row"><strong>Receipt Number:</strong> <?php echo htmlspecialchars($receiptNo, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="row"><strong>Order Reference:</strong> <?php echo htmlspecialchars($orderRef, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="row"><strong>Customer Email:</strong> <?php echo htmlspecialchars((string)$_SESSION['email'], ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="row"><strong>Product:</strong> <?php echo htmlspecialchars((string)$rec['product_title'], ENT_QUOTES, 'UTF-8'); ?> &times; <?php echo $qty; ?></div>
    <div class="row"><strong>Subtotal:</strong> &#8377;<?php echo htmlspecialchars(number_format($sub, 2), ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="row"><strong>Shipping Charges:</strong> &#8377;<?php echo htmlspecialchars(number_format($ship, 2), ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="row"><strong>Payment Method:</strong> PhonePe / UPI</div>
    <div class="row"><strong>UPI Transaction ID:</strong> <?php echo htmlspecialchars((string)$rec['transaction_reference'], ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="row"><strong>Payment Date:</strong> <?php echo htmlspecialchars((string)($rec['verified_at'] ?? $rec['created_at']), ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="row"><strong>Payment Status:</strong> PAID</div>
    <div class="row"><strong>Payee:</strong> Master PRASAD RAMDAS KARAVANJE</div>
    <div class="total">Total Paid Amount: &#8377;<?php echo htmlspecialchars(number_format($amt, 2), ENT_QUOTES, 'UTF-8'); ?></div>
    <button type="button" class="btn" onclick="window.print();">DOWNLOAD / SAVE PDF RECEIPT</button>
    <a href="confirmation.php" class="btn">VIEW MY ORDER</a>
    <a href="products.php" class="btn">CONTINUE SHOPPING</a>
  </div>
</body>
</html>