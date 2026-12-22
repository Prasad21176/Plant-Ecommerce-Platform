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

$razorpayClientPath = __DIR__ . '/includes/razorpay_client.php';
if (is_file($razorpayClientPath)) {
    require_once $razorpayClientPath;
}

function aranoz_pay_has_column(mysqli $con, string $table, string $column): bool
{
    $sql = "SELECT 1 FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = ? AND `COLUMN_NAME` = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, "ss", $table, $column);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $ok = ($res && mysqli_num_rows($res) > 0);
    mysqli_stmt_close($stmt);
    return $ok;
}

function aranoz_pay_detect_image_column(mysqli $con): ?string
{
    foreach (['image', 'product_image', 'img', 'photo', 'thumbnail', 'prod_img'] as $col) {
        if (aranoz_pay_has_column($con, 'products', $col)) {
            return $col;
        }
    }
    return null;
}

function aranoz_pay_resolve_product_image(?string $rawPath): ?string
{
    $rawPath = trim((string)$rawPath);
    if ($rawPath === '') {
        return null;
    }

    if (preg_match('#^https?://#i', $rawPath)) {
        return $rawPath;
    }

    $clean = ltrim(str_replace('\\', '/', $rawPath), '/');
    $base = basename($clean);

    $candidates = [
        'img/product/' . $base,
        'img/product/' . $clean,
        $clean,
        'img/products/' . $base,
        'img/' . $base,
        'images/product/' . $base,
        'images/products/' . $base,
    ];

    foreach ($candidates as $rel) {
        if (is_file(__DIR__ . '/' . $rel)) {
            return $rel;
        }
    }

    return null;
}

$prodImgCol = aranoz_pay_detect_image_column($con);
$hasProdImg = ($prodImgCol !== null);

// Compute actual payable amount server-side from database cart / checkout session
$subtotal = 0.0;
$shippingTotal = 0.0;
$discountTotal = 0.0;
$itemCount = 0;
$cartItems = [];

$pendingCheckout = (
    isset($_SESSION['aranoz_pending_checkout'])
    && is_array($_SESSION['aranoz_pending_checkout'])
    && (int)($_SESSION['aranoz_pending_checkout']['user_id'] ?? 0) === $user_id
) ? $_SESSION['aranoz_pending_checkout'] : null;

$imgColSql = $hasProdImg ? ", `products`.`" . $prodImgCol . "` AS `raw_image`" : "";
$cartStmt = mysqli_prepare(
    $con,
    "SELECT `products`.`id`, `products`.`title`, `products`.`price`, `cart`.`qty`" . $imgColSql . "
     FROM `cart`
     INNER JOIN `products` ON `products`.`id` = `cart`.`product_id`
     WHERE `cart`.`user_id` = ?"
);
if ($cartStmt) {
    mysqli_stmt_bind_param($cartStmt, "i", $user_id);
    mysqli_stmt_execute($cartStmt);
    $cartRes = mysqli_stmt_get_result($cartStmt);
    if ($cartRes) {
        while ($row = mysqli_fetch_assoc($cartRes)) {
            $q = (int)$row['qty'];
            $p = (float)$row['price'];
            if ($q > 0 && $p >= 0) {
                $row['resolved_image'] = aranoz_pay_resolve_product_image($row['raw_image'] ?? '');
                $cartItems[] = $row;
                $subtotal += ($p * $q);
                $shippingTotal += (49.0 * $q);
                $itemCount += $q;
            }
        }
    }
    mysqli_stmt_close($cartStmt);
}

$computedTotal = max(0.0, round($subtotal + $shippingTotal - $discountTotal, 2));
if ($pendingCheckout !== null && isset($pendingCheckout['total_amount']) && (float)$pendingCheckout['total_amount'] > 0) {
    $grandTotal = round((float)$pendingCheckout['total_amount'], 2);
    if (isset($pendingCheckout['subtotal'])) {
        $subtotal = round((float)$pendingCheckout['subtotal'], 2);
    }
    if (isset($pendingCheckout['shipping'])) {
        $shippingTotal = round((float)$pendingCheckout['shipping'], 2);
    }
    if (isset($pendingCheckout['discount'])) {
        $discountTotal = round((float)$pendingCheckout['discount'], 2);
    }
} else {
    $grandTotal = $computedTotal;
}

if (empty($_SESSION['aranoz_pending_checkout']) || !is_array($_SESSION['aranoz_pending_checkout'])) {
    $_SESSION['aranoz_pending_checkout'] = [
        'user_id'       => $user_id,
        'total_amount'  => $grandTotal,
        'subtotal'      => $subtotal,
        'shipping'      => $shippingTotal,
        'discount'      => $discountTotal,
        'payment_token' => bin2hex(random_bytes(24)),
    ];
} elseif (empty($_SESSION['aranoz_pending_checkout']['payment_token'])) {
    $_SESSION['aranoz_pending_checkout']['payment_token'] = bin2hex(random_bytes(24));
}

$codPaymentToken = (string)$_SESSION['aranoz_pending_checkout']['payment_token'];
$orderRef = 'ARZ-' . $user_id . '-' . date('Ymd');

if (empty($_SESSION['aranoz_qr_csrf'])) {
    $_SESSION['aranoz_qr_csrf'] = bin2hex(random_bytes(32));
}

$qrErr = $_SESSION['aranoz_qr_error'] ?? '';
$qrPendingMsg = $_SESSION['aranoz_qr_pending_msg'] ?? '';
unset($_SESSION['aranoz_qr_error'], $_SESSION['aranoz_qr_pending_msg']);

// Check if a verified paid QR transaction exists for this user to display the on-page receipt
$verifiedReceipt = null;
$recCheck = mysqli_prepare(
    $con,
    "SELECT `t`.`id` AS `tx_id`, `t`.`order_id`, `t`.`transaction_reference`, `t`.`amount`, `t`.`payment_method`, `t`.`payment_provider`, `t`.`verified_at`, `t`.`created_at`,
            `o`.`status` AS `order_status`, `o`.`product_qty`, `p`.`title` AS `product_title`, `p`.`price` AS `unit_price`
     FROM `phonepe_qr_transactions` `t`
     INNER JOIN `orders` `o` ON `t`.`order_id` = `o`.`id`
     INNER JOIN `products` `p` ON `o`.`product_id` = `p`.`id`
     WHERE `t`.`user_id` = ?
       AND `t`.`verification_status` = 'approved'
       AND `t`.`payment_status` = 'paid'
     ORDER BY `t`.`id` DESC
     LIMIT 1"
);
if ($recCheck) {
    mysqli_stmt_bind_param($recCheck, "i", $user_id);
    mysqli_stmt_execute($recCheck);
    $recRes = mysqli_stmt_get_result($recCheck);
    if ($recRes) {
        $verifiedReceipt = mysqli_fetch_assoc($recRes) ?: null;
    }
    mysqli_stmt_close($recCheck);
}

$hasRazorpayKeys = function_exists('aranoz_rzp_has_credentials') ? aranoz_rzp_has_credentials() : false;
$rzpKeyId = function_exists('aranoz_rzp_config') ? (string)(aranoz_rzp_config()['key_id'] ?? '') : '';

$merchantVpa = defined('ARANOZ_MERCHANT_UPI_VPA') ? trim((string)ARANOZ_MERCHANT_UPI_VPA) : '';
$merchantName = 'Master PRASAD RAMDAS KARAVANJE';
$upiUri = '';
if ($merchantVpa !== '' && $grandTotal > 0) {
    $upiUri = 'upi://pay?pa=' . rawurlencode($merchantVpa)
        . '&pn=' . rawurlencode($merchantName)
        . '&am=' . number_format($grandTotal, 2, '.', '')
        . '&cu=INR'
        . '&tn=' . rawurlencode('ARANOZ Order Payment')
        . '&tr=' . rawurlencode($orderRef);
}

$customerEmail = (string)($_SESSION['email'] ?? '');
$customerName = (string)($_SESSION['name'] ?? $_SESSION['user_name'] ?? '');
$customerPhone = (string)($_SESSION['phone'] ?? '');

require_once __DIR__ . '/includes/head.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
:root {
    --arz-forest: #164B38;
    --arz-emerald: #103C2D;
    --arz-ivory: #F8F7F1;
    --arz-beige: #E9E5DA;
    --arz-white: #FFFFFF;
    --arz-ink: #252B27;
    --arz-muted: #747B75;
    --arz-border: #E9E5DA;
    --arz-mint: #EFF6F2;
}

.arz-fin-page {
    background-color: var(--arz-ivory);
    color: var(--arz-ink);
    font-family: 'Inter', 'DM Sans', sans-serif;
    padding-bottom: 84px;
    overflow-x: hidden;
}

.arz-fin-top {
    background-color: var(--arz-white);
    border-bottom: 1px solid var(--arz-border);
    padding: 28px 0 32px;
    margin-bottom: 34px;
}

.arz-brand-mark {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.35rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    color: var(--arz-forest);
    text-decoration: none;
}

.arz-secure-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background-color: var(--arz-mint);
    color: var(--arz-forest);
    border: 1px solid rgba(22, 75, 56, 0.22);
    border-radius: 999px;
    padding: 5px 12px;
    font-size: 0.76rem;
    font-weight: 600;
}

.arz-page-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(1.9rem, 3.5vw, 2.65rem);
    font-weight: 700;
    color: var(--arz-ink);
    margin: 14px 0 6px;
    line-height: 1.18;
}

.arz-page-sub {
    font-family: 'DM Sans', 'Inter', sans-serif;
    color: var(--arz-muted);
    font-size: 0.96rem;
    margin: 0 0 22px;
}

.arz-stepper {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    padding-top: 16px;
    border-top: 1px solid var(--arz-border);
    font-size: 0.84rem;
}

.arz-step-item {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--arz-muted);
    font-weight: 500;
}

.arz-step-item.is-done {
    color: var(--arz-ink);
}

.arz-step-item.is-active {
    color: var(--arz-forest);
    font-weight: 700;
}

.arz-step-badge {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.74rem;
    font-weight: 700;
    background-color: var(--arz-beige);
    color: var(--arz-muted);
}

.arz-step-item.is-done .arz-step-badge {
    background-color: var(--arz-mint);
    color: var(--arz-forest);
}

.arz-step-item.is-active .arz-step-badge {
    background-color: var(--arz-forest);
    color: var(--arz-white);
}

.arz-surface {
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 20px;
    padding: 24px;
    box-shadow: 0 10px 28px rgba(16, 60, 45, 0.05);
    margin-bottom: 20px;
}

.arz-method-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    width: 100%;
    text-align: left;
    background-color: var(--arz-white);
    border: 1.5px solid var(--arz-border);
    border-radius: 16px;
    padding: 16px 18px;
    margin-bottom: 12px;
    cursor: pointer;
    transition: border-color 0.18s ease, background-color 0.18s ease, transform 0.18s ease;
}

.arz-method-card:hover {
    border-color: rgba(22, 75, 56, 0.45);
    transform: translateY(-1px);
}

.arz-method-card.is-selected {
    border-color: var(--arz-forest);
    background-color: var(--arz-mint);
}

.arz-method-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.arz-method-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background-color: var(--arz-ivory);
    border: 1px solid var(--arz-border);
    color: var(--arz-forest);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 0.78rem;
    font-weight: 700;
}

.arz-method-title {
    font-weight: 600;
    font-size: 0.96rem;
    color: var(--arz-ink);
}

.arz-method-desc {
    font-size: 0.82rem;
    color: var(--arz-muted);
    margin-top: 2px;
}

.arz-radio-dot {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    border: 2px solid var(--arz-muted);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.arz-method-card.is-selected .arz-radio-dot {
    border-color: var(--arz-forest);
}

.arz-method-card.is-selected .arz-radio-dot::after {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: var(--arz-forest);
}

.arz-qr-stage {
    background-color: var(--arz-ivory);
    border: 1px solid var(--arz-border);
    border-radius: 20px;
    padding: 28px 20px;
    text-align: center;
}

.arz-qr-frame {
    width: 264px;
    max-width: 100%;
    aspect-ratio: 1 / 1;
    margin: 0 auto;
    padding: 14px;
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 18px;
    box-shadow: 0 14px 34px rgba(16, 60, 45, 0.08);
    display: flex;
    align-items: center;
    justify-content: center;
}

.arz-qr-frame img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}

.arz-qr-amount-callout {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.45rem;
    font-weight: 700;
    color: var(--arz-forest);
    font-variant-numeric: tabular-nums;
}

.arz-app-badge-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
    margin-top: 14px;
}

.arz-app-badge {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--arz-ink);
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 999px;
    padding: 5px 12px;
}

.arz-steps-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin: 22px 0;
}

.arz-step-card {
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 8px 24px rgba(16, 60, 45, 0.05);
    height: 100%;
    transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}

@media (hover: hover) {
    .arz-step-card:hover {
        transform: translateY(-2px);
        border-color: rgba(22, 75, 56, 0.35);
        box-shadow: 0 12px 28px rgba(16, 60, 45, 0.08);
    }
}

.arz-step-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
}

.arz-step-num {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--arz-forest);
    letter-spacing: 0.04em;
}

.arz-step-icon {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background-color: var(--arz-ivory);
    border: 1px solid var(--arz-border);
    color: var(--arz-emerald);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.76rem;
    font-weight: 700;
}

.arz-step-heading {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--arz-ink);
    margin: 0 0 6px;
}

.arz-step-text {
    font-size: 0.86rem;
    line-height: 1.5;
    color: var(--arz-muted);
    margin: 0;
}

.arz-btn-forest {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 46px;
    padding: 12px 22px;
    border-radius: 12px;
    border: 1px solid var(--arz-emerald);
    background-color: var(--arz-forest);
    color: var(--arz-white);
    font-size: 0.86rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: background-color 0.18s ease, transform 0.18s ease;
}

.arz-btn-forest:hover {
    background-color: var(--arz-emerald);
    color: var(--arz-white);
    transform: translateY(-1px);
}

.arz-btn-secondary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 10px 18px;
    border-radius: 12px;
    border: 1px solid var(--arz-forest);
    background-color: var(--arz-white);
    color: var(--arz-forest);
    font-size: 0.84rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

.arz-btn-secondary:hover {
    background-color: var(--arz-mint);
    color: var(--arz-emerald);
}

.arz-thumb-sm {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    object-fit: cover;
    background-color: var(--arz-beige);
    border: 1px solid var(--arz-border);
    flex-shrink: 0;
}

.arz-thumb-fallback {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    background-color: var(--arz-mint);
    border: 1px solid var(--arz-border);
    color: var(--arz-forest);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
    font-weight: 700;
    flex-shrink: 0;
}

.arz-sum-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 7px 0;
    font-size: 0.88rem;
    color: var(--arz-muted);
}

.arz-sum-grand {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 12px;
    margin-top: 8px;
    border-top: 1px solid var(--arz-border);
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.32rem;
    font-weight: 700;
    color: var(--arz-forest);
}

@media (prefers-reduced-motion: reduce) {
    * { transition: none !important; animation: none !important; }
}

@media (max-width: 767.98px) {
    .arz-steps-grid { grid-template-columns: 1fr; }
    .arz-surface { padding: 18px 16px; border-radius: 16px; }
    .arz-btn-forest, .arz-btn-secondary { width: 100%; }
}

@media print {
    .no-print { display: none !important; }
    .arz-fin-page { background-color: #ffffff !important; }
}
</style>

<main class="arz-fin-page">
  <header class="arz-fin-top">
    <div class="container">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="index.php" class="arz-brand-mark">ARANOZ</a>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="arz-secure-tag">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            <span>Secure Payment</span>
          </span>
          <span class="small text-muted">Ref: <strong><?php echo htmlspecialchars($orderRef, ENT_QUOTES, 'UTF-8'); ?></strong></span>
        </div>
      </div>

      <h1 class="arz-page-title">Complete Your Payment</h1>
      <p class="arz-page-sub">Experience a seamless, secure, and effortless payment journey with ARANOZ.</p>

      <nav class="arz-stepper" aria-label="Checkout progress">
        <span class="arz-step-item is-done"><span class="arz-step-badge">&#10003;</span><span>1. Shopping Cart</span></span>
        <span class="arz-step-item is-done"><span class="arz-step-badge">&#10003;</span><span>2. Delivery Details</span></span>
        <span class="arz-step-item is-active" aria-current="step"><span class="arz-step-badge">3</span><span>3. Payment</span></span>
        <span class="arz-step-item"><span class="arz-step-badge">4</span><span>4. Order Confirmation</span></span>
      </nav>
    </div>
  </header>

  <div class="container">
    <?php if ($verifiedReceipt !== null):
        $rcptNo = 'ARZ-RCP-' . (int)$verifiedReceipt['tx_id'] . '-' . (int)$verifiedReceipt['order_id'];
        $rcptOrderRef = 'ORD-' . (int)$verifiedReceipt['order_id'];
        $rcptAmt = (float)$verifiedReceipt['amount'];
        $rcptQty = (int)$verifiedReceipt['product_qty'];
        $rcptUnit = (float)$verifiedReceipt['unit_price'];
        $rcptSub = round($rcptUnit * $rcptQty, 2);
        $rcptShip = max(0.0, round($rcptAmt - $rcptSub, 2));
        $rcptDate = (string)($verifiedReceipt['verified_at'] ?? $verifiedReceipt['created_at']);
    ?>
      <section id="arzVerifiedReceipt" class="arz-surface mb-4" aria-label="Payment Receipt">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3" style="border-bottom:1px solid var(--arz-border);">
          <div>
            <div class="small fw-semibold" style="color:var(--arz-forest);">ARANOZ &bull; VERIFIED PAYMENT</div>
            <h2 class="h4 fw-bold mb-1" style="font-family:'Playfair Display',Georgia,serif;color:var(--arz-forest);">Payment Received Successfully!</h2>
            <p class="small text-muted mb-0">Receipt generated from verified payment record.</p>
          </div>
          <span class="badge bg-success px-3 py-2 rounded-pill">PAID</span>
        </div>

        <div class="row g-2 small mb-3">
          <div class="col-sm-6 col-md-4"><strong>Receipt Number:</strong> <?php echo htmlspecialchars($rcptNo, ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="col-sm-6 col-md-4"><strong>Order Reference:</strong> <?php echo htmlspecialchars($rcptOrderRef, ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="col-sm-6 col-md-4"><strong>Transaction ID:</strong> <?php echo htmlspecialchars((string)$verifiedReceipt['transaction_reference'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="col-sm-6 col-md-4"><strong>Payment Method:</strong> PhonePe / UPI</div>
          <div class="col-sm-6 col-md-4"><strong>Payment Date:</strong> <?php echo htmlspecialchars($rcptDate, ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="col-sm-6 col-md-4"><strong>Payment Status:</strong> PAID</div>
          <?php if ($customerName !== ''): ?>
            <div class="col-sm-6 col-md-4"><strong>Customer Name:</strong> <?php echo htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8'); ?></div>
          <?php endif; ?>
          <div class="col-sm-6 col-md-4"><strong>Customer Email:</strong> <?php echo htmlspecialchars($customerEmail, ENT_QUOTES, 'UTF-8'); ?></div>
          <?php if ($customerPhone !== ''): ?>
            <div class="col-sm-6 col-md-4"><strong>Customer Phone:</strong> <?php echo htmlspecialchars($customerPhone, ENT_QUOTES, 'UTF-8'); ?></div>
          <?php endif; ?>
        </div>

        <div class="p-3 rounded-3 mb-3" style="background-color:var(--arz-ivory);border:1px solid var(--arz-border);">
          <div class="d-flex justify-content-between small mb-1">
            <span><?php echo htmlspecialchars((string)$verifiedReceipt['product_title'], ENT_QUOTES, 'UTF-8'); ?> &times; <?php echo $rcptQty; ?> (&#8377;<?php echo htmlspecialchars(number_format($rcptUnit, 2), ENT_QUOTES, 'UTF-8'); ?>)</span>
            <span>&#8377;<?php echo htmlspecialchars(number_format($rcptSub, 2), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <div class="d-flex justify-content-between small text-muted">
            <span>Subtotal</span>
            <span>&#8377;<?php echo htmlspecialchars(number_format($rcptSub, 2), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <div class="d-flex justify-content-between small text-muted">
            <span>Shipping Charges</span>
            <span>&#8377;<?php echo htmlspecialchars(number_format($rcptShip, 2), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <div class="arz-sum-grand">
            <span>Total Paid Amount</span>
            <span>&#8377;<?php echo htmlspecialchars(number_format($rcptAmt, 2), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2 no-print">
          <a href="phonepe_qr_process.php?download=pdf&tx_id=<?php echo (int)$verifiedReceipt['tx_id']; ?>" class="arz-btn-forest">Download Receipt</a>
          <button type="button" class="arz-btn-secondary" onclick="window.print();">Print Receipt</button>
          <a href="confirmation.php" class="arz-btn-secondary">View My Orders</a>
          <a href="products.php" class="arz-btn-secondary">Continue Shopping</a>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($qrPendingMsg !== ''): ?>
      <div class="arz-surface mb-4" role="status" aria-live="polite" style="border-left:4px solid var(--arz-forest);">
        <div class="fw-bold" style="color:var(--arz-forest);">Waiting for Payment Confirmation</div>
        <div class="small text-muted mt-1"><?php echo htmlspecialchars($qrPendingMsg, ENT_QUOTES, 'UTF-8'); ?> Your payment is being verified. Please wait while we confirm your transaction.</div>
      </div>
    <?php endif; ?>

    <?php if ($qrErr !== ''): ?>
      <div class="arz-surface mb-4" role="alert" style="border-left:4px solid #B42318;">
        <div class="fw-bold text-danger">Payment Failed</div>
        <div class="small text-muted mt-1"><?php echo htmlspecialchars($qrErr, ENT_QUOTES, 'UTF-8'); ?> Please review your details or retry payment.</div>
      </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
      <div class="col-lg-8">
        <div class="arz-surface">
          <h2 class="h5 fw-bold mb-3" style="font-family:'Playfair Display',Georgia,serif;color:var(--arz-forest);">Select Payment Method</h2>

          <button type="button" class="arz-method-card is-selected" data-target="panel-qr" aria-pressed="true">
            <span class="arz-method-left">
              <span class="arz-method-icon" aria-hidden="true">QR</span>
              <span>
                <span class="arz-method-title d-block">PhonePe / UPI QR Payment</span>
                <span class="arz-method-desc">Scan QR code with PhonePe, Google Pay, Paytm, or BHIM UPI</span>
              </span>
            </span>
            <span class="arz-radio-dot" aria-hidden="true"></span>
          </button>

          <button type="button" class="arz-method-card" data-target="panel-razorpay" aria-pressed="false">
            <span class="arz-method-left">
              <span class="arz-method-icon" aria-hidden="true">RZP</span>
              <span>
                <span class="arz-method-title d-block">Razorpay</span>
                <span class="arz-method-desc">UPI, Cards, Net Banking, and Wallets via Razorpay</span>
              </span>
            </span>
            <span class="arz-radio-dot" aria-hidden="true"></span>
          </button>

          <button type="button" class="arz-method-card mb-0" data-target="panel-cod" aria-pressed="false">
            <span class="arz-method-left">
              <span class="arz-method-icon" aria-hidden="true">COD</span>
              <span>
                <span class="arz-method-title d-block">Cash on Delivery <span class="badge bg-light text-dark border ms-1">COD Available</span></span>
                <span class="arz-method-desc">Pay in cash upon delivery of your order</span>
              </span>
            </span>
            <span class="arz-radio-dot" aria-hidden="true"></span>
          </button>
        </div>

        <section id="panel-qr" class="arz-surface arz-pay-panel" aria-label="PhonePe UPI QR Payment">
          <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 pb-3 mb-4" style="border-bottom:1px solid var(--arz-border);">
            <div>
              <div class="small fw-semibold text-uppercase" style="letter-spacing:0.1em;color:var(--arz-forest);">PHONEPE &bull; UPI PAYMENT</div>
              <h3 class="h4 fw-bold mb-0" style="font-family:'Playfair Display',Georgia,serif;color:var(--arz-ink);">
                Scan &amp; Pay &#8377;<?php echo htmlspecialchars(number_format($grandTotal, 2), ENT_QUOTES, 'UTF-8'); ?>
              </h3>
            </div>
            <div class="small" style="color:var(--arz-muted);">
              Order Reference: <strong style="color:var(--arz-ink);"><?php echo htmlspecialchars($orderRef, ENT_QUOTES, 'UTF-8'); ?></strong>
            </div>
          </div>

          <div class="arz-qr-stage mb-4">
            <div class="arz-qr-frame">
              <img
                src="img/phonepe-qr.jpeg"
                alt="ARANOZ PhonePe UPI QR Code for Order <?php echo htmlspecialchars($orderRef, ENT_QUOTES, 'UTF-8'); ?>"
                onerror="this.style.display='none'; document.getElementById('arzQrLoadErr').style.display='block';"
              >
            </div>
            <div id="arzQrLoadErr" class="alert alert-warning small mt-3 mb-0" style="display:none;">
              Unable to display QR image from <code>img/phonepe-qr.jpeg</code>.
            </div>

            <div class="arz-app-badge-row" aria-label="Supported UPI Applications">
              <span class="arz-app-badge">PhonePe</span>
              <span class="arz-app-badge">Google Pay</span>
              <span class="arz-app-badge">Paytm</span>
              <span class="arz-app-badge">BHIM UPI</span>
            </div>

            <div class="mt-4 pt-3 small" style="border-top:1px solid var(--arz-border);color:var(--arz-ink);">
              <div class="arz-qr-amount-callout mb-1">
                Payable Amount: &#8377;<?php echo htmlspecialchars(number_format($grandTotal, 2), ENT_QUOTES, 'UTF-8'); ?> (INR)
              </div>
              <div>Merchant Name: <strong><?php echo htmlspecialchars($merchantName, ENT_QUOTES, 'UTF-8'); ?></strong></div>
              <?php if ($merchantVpa !== ''): ?>
                <div class="text-muted">UPI ID: <strong><?php echo htmlspecialchars($merchantVpa, ENT_QUOTES, 'UTF-8'); ?></strong></div>
              <?php endif; ?>
              <div>Order Reference: <strong><?php echo htmlspecialchars($orderRef, ENT_QUOTES, 'UTF-8'); ?></strong> &bull; Note: <strong>ARANOZ Order Payment</strong></div>
              <p class="small text-muted mt-2 mb-0">Your payment is securely verified before your order is confirmed.</p>
            </div>
          </div>

          <div class="arz-steps-grid" role="list" aria-label="UPI Payment Steps">
            <article class="arz-step-card" role="listitem">
              <div class="arz-step-top">
                <span class="arz-step-num">01</span>
                <span class="arz-step-icon" aria-hidden="true">APP</span>
              </div>
              <h4 class="arz-step-heading">Open Your UPI App</h4>
              <p class="arz-step-text">Open PhonePe, Google Pay, Paytm, or another supported UPI application on your mobile.</p>
            </article>

            <article class="arz-step-card" role="listitem">
              <div class="arz-step-top">
                <span class="arz-step-num">02</span>
                <span class="arz-step-icon" aria-hidden="true">QR</span>
              </div>
              <h4 class="arz-step-heading">Scan QR Code</h4>
              <p class="arz-step-text">Scan the ARANOZ dynamic UPI QR code displayed on this page.</p>
            </article>

            <article class="arz-step-card" role="listitem">
              <div class="arz-step-top">
                <span class="arz-step-num">03</span>
                <span class="arz-step-icon" aria-hidden="true">INR</span>
              </div>
              <h4 class="arz-step-heading">Verify Payment Details</h4>
              <p class="arz-step-text">Confirm the merchant name and automatically displayed exact payable amount before proceeding.</p>
            </article>

            <article class="arz-step-card" role="listitem">
              <div class="arz-step-top">
                <span class="arz-step-num">04</span>
                <span class="arz-step-icon" aria-hidden="true">PIN</span>
              </div>
              <h4 class="arz-step-heading">Authorize Payment</h4>
              <p class="arz-step-text">Enter your UPI PIN in your payment application to authorize the transaction.</p>
            </article>
          </div>

          <form action="phonepe_qr_process.php" method="post" id="arzQrSubmitForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['aranoz_qr_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="submit_utr">
            <div class="mb-3">
              <label for="arz_utr_ref" class="form-label small fw-semibold" style="color:var(--arz-forest);">UPI Transaction ID / UTR *</label>
              <input type="text" id="arz_utr_ref" name="transaction_reference" class="form-control" required pattern="[A-Za-z0-9_-]{8,36}" placeholder="Enter UPI Transaction ID / UTR">
            </div>
            <button type="submit" class="arz-btn-forest">
              <span>Submit Transaction</span>
              <span aria-hidden="true">&rarr;</span>
            </button>
          </form>
        </section>

        <section id="panel-razorpay" class="arz-surface arz-pay-panel" style="display:none;" aria-label="Razorpay Payment">
          <h3 class="h5 fw-bold mb-2" style="font-family:'Playfair Display',Georgia,serif;color:var(--arz-forest);">Razorpay Online Payment</h3>
          <p class="small text-muted mb-3">Pay &#8377;<?php echo htmlspecialchars(number_format($grandTotal, 2), ENT_QUOTES, 'UTF-8'); ?> securely via Razorpay.</p>
          <button type="button" id="arzRazorpayBtn" class="arz-btn-forest" data-key-id="<?php echo htmlspecialchars($rzpKeyId, ENT_QUOTES, 'UTF-8'); ?>">
            <span>Pay with Razorpay</span>
            <span aria-hidden="true">&rarr;</span>
          </button>
          <div id="arzRzpMsg" class="small text-muted mt-2" role="status" aria-live="polite"></div>
        </section>

        <section id="panel-cod" class="arz-surface arz-pay-panel" style="display:none;" aria-label="Cash on Delivery">
          <h3 class="h5 fw-bold mb-2" style="font-family:'Playfair Display',Georgia,serif;color:var(--arz-forest);">Cash on Delivery</h3>
          <p class="small text-muted mb-3">Confirm your order now and pay &#8377;<?php echo htmlspecialchars(number_format($grandTotal, 2), ENT_QUOTES, 'UTF-8'); ?> when delivered.</p>
          <form action="confirmation.php" method="post" id="arzCodForm">
            <input type="hidden" name="payment_token" value="<?php echo htmlspecialchars($codPaymentToken, ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="arz-btn-forest">
              <span>Confirm Cash on Delivery</span>
              <span aria-hidden="true">&rarr;</span>
            </button>
          </form>
        </section>
      </div>

      <aside class="col-lg-4" aria-label="Order Summary">
        <div class="arz-surface">
          <h2 class="h5 fw-bold mb-3" style="font-family:'Playfair Display',Georgia,serif;color:var(--arz-forest);">Order Summary</h2>

          <?php foreach ($cartItems as $item):
              $q = (int)$item['qty'];
              $uPrice = (float)$item['price'];
              $lineSub = $uPrice * $q;
              $imgPath = (string)($item['resolved_image'] ?? '');
              $itemTitle = (string)$item['title'];
              $itemInitial = strtoupper(substr($itemTitle !== '' ? $itemTitle : 'P', 0, 1));
          ?>
            <div class="d-flex align-items-center justify-content-between gap-2 py-2" style="border-bottom:1px solid var(--arz-border);">
              <div class="d-flex align-items-center gap-2">
                <?php if ($imgPath !== ''): ?>
                  <img
                    src="<?php echo htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?php echo htmlspecialchars($itemTitle, ENT_QUOTES, 'UTF-8'); ?>"
                    class="arz-thumb-sm"
                    onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.style.display='inline-flex'; }"
                  >
                  <span class="arz-thumb-fallback" style="display:none;" aria-hidden="true"><?php echo htmlspecialchars($itemInitial, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php else: ?>
                  <span class="arz-thumb-fallback" aria-hidden="true"><?php echo htmlspecialchars($itemInitial, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
                <div class="small">
                  <div class="fw-semibold"><?php echo htmlspecialchars($itemTitle, ENT_QUOTES, 'UTF-8'); ?></div>
                  <div class="text-muted">Qty: <?php echo $q; ?> &times; &#8377;<?php echo htmlspecialchars(number_format($uPrice, 2), ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
              </div>
              <div class="small fw-semibold">&#8377;<?php echo htmlspecialchars(number_format($lineSub, 2), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          <?php endforeach; ?>

          <div class="arz-sum-line mt-2">
            <span>Subtotal</span>
            <span>&#8377;<?php echo htmlspecialchars(number_format($subtotal, 2), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <div class="arz-sum-line">
            <span>Shipping Charges</span>
            <span>&#8377;<?php echo htmlspecialchars(number_format($shippingTotal, 2), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <?php if ($discountTotal > 0): ?>
            <div class="arz-sum-line">
              <span>Discount</span>
              <span>-&#8377;<?php echo htmlspecialchars(number_format($discountTotal, 2), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          <?php endif; ?>
          <div class="arz-sum-grand">
            <span>Total Payable</span>
            <span>&#8377;<?php echo htmlspecialchars(number_format($grandTotal, 2), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
        </div>
      </aside>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
(function () {
  "use strict";

  var cards = document.querySelectorAll(".arz-method-card");
  var panels = document.querySelectorAll(".arz-pay-panel");

  cards.forEach(function (card) {
    card.addEventListener("click", function () {
      var targetId = card.getAttribute("data-target");
      cards.forEach(function (c) {
        var active = c === card;
        c.classList.toggle("is-selected", active);
        c.setAttribute("aria-pressed", active ? "true" : "false");
      });
      panels.forEach(function (p) {
        p.style.display = (p.id === targetId) ? "block" : "none";
      });
    });
  });

  var rzpBtn = document.getElementById("arzRazorpayBtn");
  var rzpMsg = document.getElementById("arzRzpMsg");
  if (rzpBtn && rzpMsg) {
    rzpBtn.addEventListener("click", function () {
      var keyId = rzpBtn.getAttribute("data-key-id") || "";
      if (!keyId) {
        rzpMsg.textContent = "Razorpay API keys are not configured yet. Configure RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in C:\\xampp\\razorpay_config.php.";
        return;
      }
      rzpMsg.textContent = "Initializing Razorpay checkout...";
    });
  }
})();
</script>
</body>
</html>