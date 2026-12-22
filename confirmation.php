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
$userEmail = (string)$_SESSION['email'];

function arz_conf_has_column(mysqli $con, string $table, string $column): bool
{
    $sql = "SELECT 1 FROM `information_schema`.`COLUMNS`
            WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = ? AND `COLUMN_NAME` = ? LIMIT 1";
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, "ss", $table, $column);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $exists = ($res && mysqli_num_rows($res) > 0);
    mysqli_stmt_close($stmt);
    return $exists;
}

function arz_conf_resolve_image(?string $rawPath): ?string
{
    $rawPath = trim((string)$rawPath);
    if ($rawPath === '') {
        return null;
    }

    if (preg_match('#^https?://#i', $rawPath)) {
        return $rawPath;
    }

    $clean = ltrim(str_replace('\\', '/', $rawPath), '/');
    $candidates = [
        $clean,
        'img/' . $clean,
        'img/products/' . basename($clean),
        'images/' . $clean,
        'images/products/' . basename($clean),
        'admin/uploads/' . basename($clean),
    ];

    foreach ($candidates as $rel) {
        if (is_file(__DIR__ . '/' . $rel)) {
            return $rel;
        }
    }

    return null;
}

// Optional COD confirmation when posted from payment.php with a valid payment_token
$codNotice = '';
$codError = '';
$pendingCheckout = (
    isset($_SESSION['aranoz_pending_checkout'])
    && is_array($_SESSION['aranoz_pending_checkout'])
    && (int)($_SESSION['aranoz_pending_checkout']['user_id'] ?? 0) === $user_id
) ? $_SESSION['aranoz_pending_checkout'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_token'])) {
    $postedToken = (string)$_POST['payment_token'];
    $sessionToken = (string)($pendingCheckout['payment_token'] ?? '');

    if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
        $codError = 'Invalid or expired checkout session token. No duplicate order was created.';
    } else {
        $cartStmt = mysqli_prepare(
            $con,
            "SELECT `products`.`id`, `products`.`title`, `products`.`price`, `products`.`qty` AS `stock_qty`, `cart`.`qty` AS `cart_qty`
             FROM `cart`
             INNER JOIN `products` ON `products`.`id` = `cart`.`product_id`
             WHERE `cart`.`user_id` = ?"
        );
        $rowsToInsert = [];
        if ($cartStmt) {
            mysqli_stmt_bind_param($cartStmt, "i", $user_id);
            mysqli_stmt_execute($cartStmt);
            $cRes = mysqli_stmt_get_result($cartStmt);
            if ($cRes) {
                while ($r = mysqli_fetch_assoc($cRes)) {
                    $rowsToInsert[] = $r;
                }
            }
            mysqli_stmt_close($cartStmt);
        }

        if (empty($rowsToInsert)) {
            $codNotice = 'Your Cash on Delivery order is already recorded.';
            unset($_SESSION['aranoz_pending_checkout']);
        } else {
            mysqli_begin_transaction($con);
            $txOk = true;
            $method = 'COD';
            $payStatus = 'Pending';
            $orderStatus = 'Confirmed';

            $insOrder = mysqli_prepare(
                $con,
                "INSERT INTO `orders` (`product_id`, `user_id`, `product_qty`, `order_amount`, `payment_method`, `payment_status`, `status`)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$insOrder) {
                $txOk = false;
            } else {
                foreach ($rowsToInsert as $item) {
                    $pid = (int)$item['id'];
                    $qty = (int)$item['cart_qty'];
                    $unitPrice = (float)$item['price'];
                    if ($qty <= 0 || $qty > (int)$item['stock_qty']) {
                        $txOk = false;
                        $codError = 'Insufficient stock available for ' . (string)$item['title'] . '.';
                        break;
                    }
                    $lineTotal = round(($unitPrice * $qty) + (49.0 * $qty), 2);
                    mysqli_stmt_bind_param($insOrder, "iiidsss", $pid, $user_id, $qty, $lineTotal, $method, $payStatus, $orderStatus);
                    if (!mysqli_stmt_execute($insOrder)) {
                        $txOk = false;
                        $codError = 'Could not save Cash on Delivery order.';
                        break;
                    }
                }
                mysqli_stmt_close($insOrder);
            }

            if ($txOk) {
                $delCart = mysqli_prepare($con, "DELETE FROM `cart` WHERE `user_id` = ?");
                if ($delCart) {
                    mysqli_stmt_bind_param($delCart, "i", $user_id);
                    if (!mysqli_stmt_execute($delCart)) {
                        $txOk = false;
                    }
                    mysqli_stmt_close($delCart);
                }
            }

            if ($txOk) {
                mysqli_commit($con);
                unset($_SESSION['aranoz_pending_checkout']);
                $codNotice = 'Cash on Delivery order confirmed. Pay when your order arrives.';
            } else {
                mysqli_rollback($con);
                if ($codError === '') {
                    $codError = 'Unable to confirm Cash on Delivery order. Please try again.';
                }
            }
        }
    }
}

// Detect optional image column on products table
$imgColumn = null;
foreach (['image', 'product_image', 'img', 'photo', 'thumbnail'] as $col) {
    if (arz_conf_has_column($con, 'products', $col)) {
        $imgColumn = $col;
        break;
    }
}

$hasOrderAmount = arz_conf_has_column($con, 'orders', 'order_amount');
$hasPaymentMethod = arz_conf_has_column($con, 'orders', 'payment_method');
$hasPaymentStatus = arz_conf_has_column($con, 'orders', 'payment_status');
$hasStatus = arz_conf_has_column($con, 'orders', 'status');
$hasCreatedAt = arz_conf_has_column($con, 'orders', 'created_at');

$selectCols = [
    "`o`.`id` AS `order_id`",
    "`o`.`product_id`",
    "`o`.`product_qty`",
    $hasOrderAmount ? "`o`.`order_amount`" : "0.00 AS `order_amount`",
    $hasPaymentMethod ? "`o`.`payment_method`" : "'COD' AS `payment_method`",
    $hasPaymentStatus ? "`o`.`payment_status`" : "'Pending' AS `payment_status`",
    $hasStatus ? "`o`.`status`" : "'Confirmed' AS `status`",
    $hasCreatedAt ? "`o`.`created_at`" : "'' AS `created_at`",
    "`p`.`title`",
    "`p`.`price`",
    $imgColumn ? "`p`.`" . $imgColumn . "` AS `raw_image`" : "'' AS `raw_image`",
];

$ordersList = [];
$totalPayable = 0.0;
$latestMethod = 'Cash on Delivery';
$latestPayStatus = 'Pending';

$ordSql = "SELECT " . implode(", ", $selectCols) . "
           FROM `orders` `o`
           INNER JOIN `products` `p` ON `p`.`id` = `o`.`product_id`
           WHERE `o`.`user_id` = ?
           ORDER BY `o`.`id` DESC";

$ordStmt = mysqli_prepare($con, $ordSql);
if ($ordStmt) {
    mysqli_stmt_bind_param($ordStmt, "i", $user_id);
    mysqli_stmt_execute($ordStmt);
    $ordRes = mysqli_stmt_get_result($ordStmt);
    if ($ordRes) {
        while ($row = mysqli_fetch_assoc($ordRes)) {
            $qty = max(1, (int)$row['product_qty']);
            $unitPrice = (float)$row['price'];
            $amt = (float)$row['order_amount'];
            if ($amt <= 0) {
                $amt = round(($unitPrice * $qty) + (49.0 * $qty), 2);
            }
            $row['computed_amount'] = $amt;
            $row['resolved_img'] = arz_conf_resolve_image($row['raw_image'] ?? '');
            $ordersList[] = $row;
            $totalPayable += $amt;
        }
    }
    mysqli_stmt_close($ordStmt);
}

if (!empty($ordersList)) {
    $rawM = strtoupper(trim((string)$ordersList[0]['payment_method']));
    if ($rawM === 'UPI_QR' || strpos($rawM, 'QR') !== false || strpos($rawM, 'PHONEPE') !== false) {
        $latestMethod = 'PhonePe / UPI QR';
    } elseif ($rawM === 'RAZORPAY') {
        $latestMethod = 'Razorpay Online';
    } else {
        $latestMethod = 'Cash on Delivery';
    }
    $latestPayStatus = (string)$ordersList[0]['payment_status'];
}

$totalPayable = round($totalPayable, 2);

require_once __DIR__ . '/includes/head.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
:root {
    --arz-forest: #164B38;
    --arz-emerald: #103D2F;
    --arz-ivory: #F8F7F1;
    --arz-beige: #EAE9DF;
    --arz-white: #FFFFFF;
    --arz-ink: #202923;
    --arz-muted: #5C6861;
    --arz-border: #DFE3D9;
    --arz-mint: #EFF6F2;
}

.arz-conf-wrap {
    background-color: var(--arz-ivory);
    color: var(--arz-ink);
    font-family: 'Inter', sans-serif;
    padding: 40px 0 84px;
    min-height: 75vh;
}

.arz-conf-banner {
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 22px;
    padding: 26px 30px;
    box-shadow: 0 12px 32px rgba(16, 61, 47, 0.05);
    margin-bottom: 26px;
}

.arz-conf-eyebrow {
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--arz-forest);
    margin-bottom: 6px;
}

.arz-conf-heading {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(1.85rem, 3.4vw, 2.5rem);
    font-weight: 700;
    color: var(--arz-ink);
    margin: 0 0 6px;
    line-height: 1.2;
}

.arz-conf-sub {
    color: var(--arz-muted);
    font-size: 0.94rem;
    margin: 0;
}

.arz-panel-card {
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 22px;
    padding: 26px;
    box-shadow: 0 12px 32px rgba(16, 61, 47, 0.05);
    margin-bottom: 22px;
}

.arz-panel-card:last-child {
    margin-bottom: 0;
}

.arz-panel-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.45rem;
    font-weight: 700;
    color: var(--arz-ink);
    margin: 0 0 4px;
}

.arz-panel-desc {
    font-size: 0.88rem;
    color: var(--arz-muted);
    margin: 0 0 20px;
}

.arz-order-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 18px 0;
    border-bottom: 1px solid var(--arz-border);
}

.arz-order-row:last-child {
    border-bottom: 0;
    padding-bottom: 4px;
}

.arz-order-row:first-child {
    padding-top: 4px;
}

.arz-order-left {
    display: flex;
    align-items: center;
    gap: 16px;
    min-width: 0;
    flex: 1 1 auto;
}

.arz-thumb-box {
    width: 68px;
    height: 68px;
    border-radius: 14px;
    background-color: var(--arz-beige);
    border: 1px solid var(--arz-border);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.arz-thumb-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.arz-thumb-monogram {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--arz-forest);
}

.arz-item-title {
    font-weight: 600;
    font-size: 1rem;
    color: var(--arz-ink);
    margin-bottom: 3px;
}

.arz-item-meta {
    font-size: 0.84rem;
    color: var(--arz-muted);
    line-height: 1.45;
}

.arz-item-status {
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--arz-forest);
    margin-top: 3px;
}

.arz-item-price {
    font-weight: 700;
    font-size: 1rem;
    color: var(--arz-forest);
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.arz-meta-block {
    padding: 12px 0;
    border-bottom: 1px solid var(--arz-border);
}

.arz-meta-block:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.arz-meta-label {
    font-size: 0.78rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--arz-muted);
    margin-bottom: 4px;
}

.arz-meta-value {
    font-size: 0.98rem;
    font-weight: 600;
    color: var(--arz-ink);
    word-break: break-word;
}

.arz-meta-total {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--arz-forest);
    font-variant-numeric: tabular-nums;
}

.arz-btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 22px;
    border-radius: 12px;
    background-color: var(--arz-forest);
    border: 1px solid var(--arz-emerald);
    color: var(--arz-white);
    font-size: 0.86rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.18s ease, transform 0.18s ease;
}

.arz-btn-primary:hover {
    background-color: var(--arz-emerald);
    color: var(--arz-white);
    transform: translateY(-1px);
}

.arz-btn-outline {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: 12px;
    background-color: var(--arz-white);
    border: 1px solid var(--arz-forest);
    color: var(--arz-forest);
    font-size: 0.86rem;
    font-weight: 600;
    text-decoration: none;
}

.arz-btn-outline:hover {
    background-color: var(--arz-mint);
    color: var(--arz-emerald);
}

@media (max-width: 767.98px) {
    .arz-conf-wrap { padding: 24px 0 64px; }
    .arz-conf-banner, .arz-panel-card { padding: 20px 16px; border-radius: 18px; }
    .arz-order-row { flex-direction: column; align-items: flex-start; gap: 10px; }
    .arz-item-price { align-self: flex-end; }
    .arz-btn-primary, .arz-btn-outline { width: 100%; }
}
</style>

<main class="arz-conf-wrap">
  <div class="container">
    <div class="arz-conf-banner d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div>
        <div class="arz-conf-eyebrow">ARANOZ &bull; Order Confirmation</div>
        <h1 class="arz-conf-heading">Order Summary &amp; Details</h1>
        <p class="arz-conf-sub">Items recorded on your ARANOZ account.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="products.php" class="arz-btn-primary">Continue Shopping</a>
        <a href="payment.php" class="arz-btn-outline">Back to Payment</a>
      </div>
    </div>

    <?php if ($codNotice !== ''): ?>
      <div class="alert alert-success rounded-4 border-0 shadow-sm mb-4" role="status">
        <?php echo htmlspecialchars($codNotice, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <?php if ($codError !== ''): ?>
      <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4" role="alert">
        <?php echo htmlspecialchars($codError, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
      <!-- Left Column: Order Summary -->
      <div class="col-lg-7">
        <section class="arz-panel-card" aria-label="Order Summary">
          <h2 class="arz-panel-title">Order Summary</h2>
          <p class="arz-panel-desc">Items recorded on your ARANOZ account.</p>

          <?php if (empty($ordersList)): ?>
            <p class="text-muted mb-0">No orders found for your account yet.</p>
          <?php else: ?>
            <?php foreach ($ordersList as $ord):
                $title = (string)$ord['title'];
                $qty = (int)$ord['product_qty'];
                $unitPrice = (float)$ord['price'];
                $lineAmt = (float)$ord['computed_amount'];
                $pm = (string)$ord['payment_method'];
                $ps = (string)$ord['payment_status'];
                $st = (string)$ord['status'];
                $imgSrc = $ord['resolved_img'];
                $initial = strtoupper(substr($title !== '' ? $title : 'A', 0, 1));
            ?>
              <div class="arz-order-row">
                <div class="arz-order-left">
                  <div class="arz-thumb-box">
                    <?php if ($imgSrc !== null): ?>
                      <img
                        src="<?php echo htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"
                      >
                      <span class="arz-thumb-monogram" style="display:none;" aria-hidden="true"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php else: ?>
                      <span class="arz-thumb-monogram" aria-hidden="true"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                  </div>

                  <div>
                    <div class="arz-item-title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="arz-item-meta">
                      Qty: <?php echo $qty; ?> &times; Rs. <?php echo htmlspecialchars(number_format($unitPrice, 2), ENT_QUOTES, 'UTF-8'); ?> &bull;
                      <?php echo htmlspecialchars($pm, ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($ps, ENT_QUOTES, 'UTF-8'); ?>)
                    </div>
                    <div class="arz-item-status">Status: <?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></div>
                  </div>
                </div>

                <div class="arz-item-price">
                  Rs. <?php echo htmlspecialchars(number_format($lineAmt, 2), ENT_QUOTES, 'UTF-8'); ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </section>
      </div>

      <!-- Right Column: Payment Details & Delivering To -->
      <div class="col-lg-5">
        <aside class="arz-panel-card" aria-label="Payment Details">
          <h2 class="arz-panel-title mb-3">Payment Details</h2>

          <div class="arz-meta-block">
            <div class="arz-meta-label">Payment Method</div>
            <div class="arz-meta-value"><?php echo htmlspecialchars($latestMethod, ENT_QUOTES, 'UTF-8'); ?></div>
          </div>

          <div class="arz-meta-block">
            <div class="arz-meta-label">Payment Status</div>
            <div class="arz-meta-value"><?php echo htmlspecialchars($latestPayStatus, ENT_QUOTES, 'UTF-8'); ?></div>
          </div>

          <div class="arz-meta-block">
            <div class="arz-meta-label">Total Order Amount</div>
            <div class="arz-meta-total">Rs. <?php echo htmlspecialchars(number_format($totalPayable, 2), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="small text-muted mt-1">You can review your payment and delivery status here anytime.</div>
          </div>
        </aside>

        <aside class="arz-panel-card" aria-label="Delivering To">
          <h2 class="arz-panel-title mb-3">Delivering To</h2>
          <div class="arz-meta-block">
            <div class="arz-meta-label">Email</div>
            <div class="arz-meta-value"><?php echo htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8'); ?></div>
          </div>
        </aside>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>