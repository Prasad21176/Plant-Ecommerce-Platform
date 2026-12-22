<?php
require_once __DIR__ . '/includes/head.php';

$dbLink = $con ?? $conn ?? null;
if (!$dbLink) {
    die('Database connection not available.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = 0;
if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0) {
    $userId = (int)$_SESSION['user_id'];
} elseif (!empty($_SESSION['email'])) {
    $email = (string)$_SESSION['email'];
    $uStmt = mysqli_prepare($dbLink, 'SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1');
    if ($uStmt) {
        mysqli_stmt_bind_param($uStmt, 's', $email);
        mysqli_stmt_execute($uStmt);
        $uRes = mysqli_stmt_get_result($uStmt);
        if ($uRes && $uRow = mysqli_fetch_assoc($uRes)) {
            $userId = (int)$uRow['id'];
            $_SESSION['user_id'] = $userId;
        }
        mysqli_stmt_close($uStmt);
    }
}

if ($userId <= 0) {
    header('Location: login.php');
    exit();
}

$flashMessages = [];

// Handle quantity update or item removal directly on cart.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_qty'])) {
        $cartRowId = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;
        $newQty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;

        if ($cartRowId > 0) {
            $itemStmt = mysqli_prepare(
                $dbLink,
                'SELECT `cart`.`id`, `cart`.`product_id`, `products`.`qty` AS `stock_qty`
                 FROM `cart`
                 INNER JOIN `products` ON `cart`.`product_id` = `products`.`id`
                 WHERE `cart`.`id` = ? AND `cart`.`user_id` = ?
                 LIMIT 1'
            );
            if ($itemStmt) {
                mysqli_stmt_bind_param($itemStmt, 'ii', $cartRowId, $userId);
                mysqli_stmt_execute($itemStmt);
                $itemRes = mysqli_stmt_get_result($itemStmt);
                $itemRow = $itemRes ? mysqli_fetch_assoc($itemRes) : null;
                mysqli_stmt_close($itemStmt);

                if ($itemRow) {
                    $stockQty = (int)$itemRow['stock_qty'];
                    if ($newQty <= 0) {
                        $delStmt = mysqli_prepare($dbLink, 'DELETE FROM `cart` WHERE `id` = ? AND `user_id` = ?');
                        if ($delStmt) {
                            mysqli_stmt_bind_param($delStmt, 'ii', $cartRowId, $userId);
                            mysqli_stmt_execute($delStmt);
                            mysqli_stmt_close($delStmt);
                        }
                        header('Location: cart.php?removed=1');
                        exit();
                    } elseif ($stockQty <= 0) {
                        $delStmt = mysqli_prepare($dbLink, 'DELETE FROM `cart` WHERE `id` = ? AND `user_id` = ?');
                        if ($delStmt) {
                            mysqli_stmt_bind_param($delStmt, 'ii', $cartRowId, $userId);
                            mysqli_stmt_execute($delStmt);
                            mysqli_stmt_close($delStmt);
                        }
                        header('Location: cart.php?error=out_of_stock');
                        exit();
                    } else {
                        $finalQty = min($stockQty, $newQty);
                        $updStmt = mysqli_prepare($dbLink, 'UPDATE `cart` SET `qty` = ? WHERE `id` = ? AND `user_id` = ?');
                        if ($updStmt) {
                            mysqli_stmt_bind_param($updStmt, 'iii', $finalQty, $cartRowId, $userId);
                            mysqli_stmt_execute($updStmt);
                            mysqli_stmt_close($updStmt);
                        }
                        if ($newQty > $stockQty) {
                            header('Location: cart.php?warning=stock_capped');
                            exit();
                        }
                        header('Location: cart.php?updated=1');
                        exit();
                    }
                }
            }
        }
    } elseif (isset($_POST['remove_item'])) {
        $cartRowId = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;
        if ($cartRowId > 0) {
            $delStmt = mysqli_prepare($dbLink, 'DELETE FROM `cart` WHERE `id` = ? AND `user_id` = ?');
            if ($delStmt) {
                mysqli_stmt_bind_param($delStmt, 'ii', $cartRowId, $userId);
                mysqli_stmt_execute($delStmt);
                mysqli_stmt_close($delStmt);
            }
        }
        header('Location: cart.php?removed=1');
        exit();
    }
}

if (isset($_GET['added'])) {
    $flashMessages[] = ['type' => 'success', 'text' => 'Plant added to your cart.'];
}
if (isset($_GET['updated'])) {
    $flashMessages[] = ['type' => 'success', 'text' => 'Cart quantity updated.'];
}
if (isset($_GET['removed'])) {
    $flashMessages[] = ['type' => 'info', 'text' => 'Item removed from your cart.'];
}
if (isset($_GET['warning']) && $_GET['warning'] === 'stock_capped') {
    $flashMessages[] = ['type' => 'warning', 'text' => 'Quantity was adjusted to match available stock.'];
}
if (isset($_GET['info']) && $_GET['info'] === 'max_stock_reached') {
    $flashMessages[] = ['type' => 'info', 'text' => 'You already have the maximum available stock for this plant in your cart.'];
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'out_of_stock') {
        $flashMessages[] = ['type' => 'danger', 'text' => 'Sorry, this plant is currently out of stock.'];
    } elseif ($_GET['error'] === 'product_not_found' || $_GET['error'] === 'invalid_product') {
        $flashMessages[] = ['type' => 'danger', 'text' => 'The selected plant could not be found.'];
    } else {
        $flashMessages[] = ['type' => 'danger', 'text' => 'Unable to process your cart request right now.'];
    }
}

$cartItems = [];
$subtotal = 0.0;
$totalUnits = 0;

$fetchSql = 'SELECT
                `cart`.`id` AS `cart_id`,
                `cart`.`product_id`,
                `cart`.`qty` AS `cart_qty`,
                `products`.`title`,
                `products`.`price`,
                `products`.`qty` AS `stock_qty`,
                `products`.`image`
             FROM `cart`
             INNER JOIN `products` ON `cart`.`product_id` = `products`.`id`
             WHERE `cart`.`user_id` = ?
             ORDER BY `cart`.`id` ASC';

$fetchStmt = mysqli_prepare($dbLink, $fetchSql);
if ($fetchStmt) {
    mysqli_stmt_bind_param($fetchStmt, 'i', $userId);
    mysqli_stmt_execute($fetchStmt);
    $fetchRes = mysqli_stmt_get_result($fetchStmt);
    while ($fetchRes && $row = mysqli_fetch_assoc($fetchRes)) {
        $stockQty = (int)$row['stock_qty'];
        $cartQty = (int)$row['cart_qty'];

        // Keep cart quantity safely bounded by live product stock
        if ($stockQty <= 0) {
            $cartQty = 0;
        } elseif ($cartQty > $stockQty) {
            $cartQty = $stockQty;
            $fixStmt = mysqli_prepare($dbLink, 'UPDATE `cart` SET `qty` = ? WHERE `id` = ? AND `user_id` = ?');
            if ($fixStmt) {
                $cid = (int)$row['cart_id'];
                mysqli_stmt_bind_param($fixStmt, 'iii', $cartQty, $cid, $userId);
                mysqli_stmt_execute($fixStmt);
                mysqli_stmt_close($fixStmt);
            }
        }

        $row['effective_qty'] = $cartQty;
        $lineTotal = (float)$row['price'] * $cartQty;
        $row['line_total'] = $lineTotal;
        $subtotal += $lineTotal;
        $totalUnits += $cartQty;
        $cartItems[] = $row;
    }
    mysqli_stmt_close($fetchStmt);
}

$itemCount = count($cartItems);
$deliveryFee = ($subtotal <= 0 || $subtotal >= 499) ? 0.0 : 49.0;
$grandTotal = $subtotal + $deliveryFee;
$freeShippingThreshold = 499.0;
$amountToFreeShipping = max(0.0, $freeShippingThreshold - $subtotal);
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --cart-forest: #123D2B;
    --cart-botanical: #285B3D;
    --cart-sage: #E6EEE2;
    --cart-sage-accent: #A5B89A;
    --cart-ivory: #F8F7F1;
    --cart-white: #FFFFFF;
    --cart-gold: #C6A66B;
    --cart-ink: #14261D;
    --cart-muted: #5C6E63;
    --cart-border: #E2E8DF;
    --cart-danger: #B42318;
    --cart-danger-soft: #FEF3F2;
}

.aranoz-cart-page {
    background-color: var(--cart-ivory);
    min-height: 70vh;
    padding: 36px 0 72px;
    font-family: 'Inter', 'Poppins', sans-serif;
    color: var(--cart-ink);
}

.aranoz-cart-header {
    background: linear-gradient(130deg, #FFFFFF 0%, #EEF4EA 100%);
    border: 1px solid var(--cart-border);
    border-radius: 22px;
    padding: 26px 30px;
    margin-bottom: 24px;
    box-shadow: 0 12px 32px rgba(18, 61, 43, 0.05);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
}

.aranoz-cart-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.9px;
    text-transform: uppercase;
    color: var(--cart-botanical);
    background-color: rgba(165, 184, 154, 0.25);
    padding: 4px 12px;
    border-radius: 999px;
    margin-bottom: 8px;
}

.aranoz-cart-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(1.65rem, 2.8vw, 2.25rem);
    font-weight: 700;
    color: var(--cart-forest);
    margin: 0;
    display: inline-flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.aranoz-cart-count-pill {
    font-family: 'Poppins', sans-serif;
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--cart-forest);
    background-color: var(--cart-sage);
    border: 1px solid rgba(40, 91, 61, 0.22);
    padding: 5px 13px;
    border-radius: 999px;
    vertical-align: middle;
}

.aranoz-cart-subtitle {
    margin: 6px 0 0;
    font-size: 0.9rem;
    color: var(--cart-muted);
}

.aranoz-continue-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 18px;
    border-radius: 12px;
    border: 1.5px solid var(--cart-botanical);
    background-color: var(--cart-white);
    color: var(--cart-forest);
    font-family: 'Poppins', sans-serif;
    font-size: 0.86rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.aranoz-continue-btn:hover {
    background-color: var(--cart-forest);
    border-color: var(--cart-forest);
    color: var(--cart-white);
    transform: translateY(-1px);
}

.aranoz-cart-alert {
    border-radius: 14px;
    border: 1px solid transparent;
    padding: 13px 18px;
    font-size: 0.9rem;
    font-weight: 500;
    margin-bottom: 18px;
    box-shadow: 0 6px 18px rgba(18, 61, 43, 0.04);
}

.aranoz-shipping-banner {
    background-color: var(--cart-white);
    border: 1px solid var(--cart-border);
    border-left: 4px solid var(--cart-gold);
    border-radius: 14px;
    padding: 13px 18px;
    margin-bottom: 22px;
    font-size: 0.88rem;
    color: var(--cart-ink);
    display: flex;
    align-items: center;
    gap: 10px;
}

.aranoz-cart-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.aranoz-cart-item-card {
    background-color: var(--cart-white);
    border: 1px solid var(--cart-border);
    border-radius: 20px;
    padding: 20px;
    box-shadow: 0 10px 28px rgba(18, 61, 43, 0.05);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    animation: cartCardFade 0.35s ease both;
}

@keyframes cartCardFade {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.aranoz-cart-item-card:hover {
    transform: translateY(-2px);
    border-color: rgba(40, 91, 61, 0.32);
    box-shadow: 0 16px 34px rgba(18, 61, 43, 0.08);
}

.aranoz-cart-item-grid {
    display: grid;
    grid-template-columns: 96px minmax(0, 1.8fr) auto auto auto;
    align-items: center;
    gap: 18px;
}

.aranoz-cart-thumb-link {
    display: block;
    width: 96px;
    height: 96px;
    border-radius: 14px;
    overflow: hidden;
    background-color: var(--cart-sage);
    border: 1px solid var(--cart-border);
    flex-shrink: 0;
}

.aranoz-cart-thumb-link img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.3s ease;
}

.aranoz-cart-item-card:hover .aranoz-cart-thumb-link img {
    transform: scale(1.04);
}

.aranoz-item-title {
    font-family: 'Poppins', sans-serif;
    font-size: 1.02rem;
    font-weight: 600;
    color: var(--cart-forest);
    margin: 0 0 5px;
    line-height: 1.35;
}

.aranoz-item-title a {
    color: inherit;
    text-decoration: none;
}

.aranoz-item-title a:hover {
    color: var(--cart-botanical);
    text-decoration: underline;
}

.aranoz-item-meta {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    font-size: 0.85rem;
    color: var(--cart-muted);
}

.aranoz-stock-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.76rem;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 999px;
}

.aranoz-stock-badge.in-stock {
    background-color: #E7F4EC;
    color: var(--cart-botanical);
}

.aranoz-stock-badge.low-stock {
    background-color: #FEF6E7;
    color: #9A5B13;
}

.aranoz-stock-badge.no-stock {
    background-color: var(--cart-danger-soft);
    color: var(--cart-danger);
}

.aranoz-qty-form {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}

.aranoz-stepper {
    display: inline-flex;
    align-items: center;
    background-color: var(--cart-ivory);
    border: 1.5px solid var(--cart-border);
    border-radius: 11px;
    padding: 2px;
}

.aranoz-stepper-btn {
    width: 32px;
    height: 32px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: var(--cart-forest);
    font-size: 0.95rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.18s ease, color 0.18s ease, transform 0.15s ease;
}

.aranoz-stepper-btn:hover:not(:disabled) {
    background-color: var(--cart-sage);
    color: var(--cart-forest);
}

.aranoz-stepper-btn:active:not(:disabled) {
    transform: scale(0.94);
}

.aranoz-stepper-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.aranoz-qty-input.form-control {
    width: 44px;
    height: 32px;
    border: none;
    background: transparent;
    text-align: center;
    font-family: 'Poppins', sans-serif;
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--cart-ink);
    padding: 0;
    box-shadow: none;
    -moz-appearance: textfield;
}

.aranoz-qty-input.form-control::-webkit-outer-spin-button,
.aranoz-qty-input.form-control::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.aranoz-update-btn {
    padding: 6px 12px;
    border-radius: 9px;
    border: 1px solid rgba(40, 91, 61, 0.28);
    background-color: var(--cart-white);
    color: var(--cart-botanical);
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.18s ease, color 0.18s ease;
}

.aranoz-update-btn:hover {
    background-color: var(--cart-botanical);
    color: var(--cart-white);
}

.aranoz-line-total-box {
    text-align: right;
    min-width: 96px;
}

.aranoz-line-label {
    display: block;
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--cart-muted);
    margin-bottom: 2px;
}

.aranoz-line-price {
    font-family: 'Poppins', sans-serif;
    font-size: 1.04rem;
    font-weight: 700;
    color: var(--cart-forest);
}

.aranoz-remove-form {
    margin: 0;
}

.aranoz-remove-btn {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    border: 1px solid var(--cart-border);
    background-color: var(--cart-white);
    color: var(--cart-muted);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease, transform 0.18s ease;
}

.aranoz-remove-btn:hover {
    background-color: var(--cart-danger-soft);
    border-color: rgba(180, 35, 24, 0.35);
    color: var(--cart-danger);
    transform: translateY(-1px);
}

/* Order Summary Card */
.aranoz-summary-card {
    position: sticky;
    top: 24px;
    background-color: var(--cart-white);
    border: 1px solid var(--cart-border);
    border-radius: 22px;
    padding: 28px 26px;
    box-shadow: 0 16px 40px rgba(18, 61, 43, 0.08);
}

.aranoz-summary-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.45rem;
    font-weight: 700;
    color: var(--cart-forest);
    margin: 0 0 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--cart-border);
}

.aranoz-summary-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 0.92rem;
    color: var(--cart-muted);
    margin-bottom: 12px;
}

.aranoz-summary-row strong {
    color: var(--cart-ink);
    font-weight: 600;
}

.aranoz-summary-free {
    color: var(--cart-botanical);
    font-weight: 700;
}

.aranoz-summary-divider {
    border: 0;
    border-top: 1px dashed #CBD6C7;
    margin: 16px 0;
}

.aranoz-summary-total {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 22px;
}

.aranoz-summary-total-label {
    font-family: 'Poppins', sans-serif;
    font-size: 1rem;
    font-weight: 700;
    color: var(--cart-forest);
}

.aranoz-summary-total-val {
    font-family: 'Poppins', sans-serif;
    font-size: 1.55rem;
    font-weight: 700;
    color: var(--cart-forest);
}

.aranoz-checkout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 14px 20px;
    border-radius: 13px;
    background: linear-gradient(135deg, var(--cart-forest) 0%, var(--cart-botanical) 100%);
    border: 1px solid rgba(198, 166, 107, 0.45);
    color: var(--cart-white);
    font-family: 'Poppins', sans-serif;
    font-size: 0.96rem;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 12px 24px rgba(18, 61, 43, 0.22);
    transition: transform 0.22s ease, box-shadow 0.22s ease, filter 0.22s ease;
}

.aranoz-checkout-btn:hover {
    color: var(--cart-white);
    transform: translateY(-2px);
    box-shadow: 0 16px 30px rgba(18, 61, 43, 0.3);
    filter: brightness(1.04);
}

.aranoz-summary-note {
    margin-top: 14px;
    font-size: 0.78rem;
    color: var(--cart-muted);
    text-align: center;
    line-height: 1.5;
}

/* Empty Cart State */
.aranoz-empty-cart {
    background-color: var(--cart-white);
    border: 1px solid var(--cart-border);
    border-radius: 24px;
    padding: 56px 28px;
    text-align: center;
    box-shadow: 0 14px 36px rgba(18, 61, 43, 0.06);
}

.aranoz-empty-icon {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    margin: 0 auto 18px;
    background-color: var(--cart-sage);
    color: var(--cart-forest);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.75rem;
}

.aranoz-empty-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.65rem;
    font-weight: 700;
    color: var(--cart-forest);
    margin: 0 0 8px;
}

.aranoz-empty-desc {
    max-width: 440px;
    margin: 0 auto 24px;
    color: var(--cart-muted);
    font-size: 0.94rem;
    line-height: 1.6;
}

@media (max-width: 991.98px) {
    .aranoz-summary-card {
        position: static;
    }
}

@media (max-width: 767.98px) {
    .aranoz-cart-page {
        padding: 22px 0 54px;
    }

    .aranoz-cart-header {
        padding: 20px 18px;
        border-radius: 18px;
    }

    .aranoz-cart-item-card {
        padding: 16px;
        border-radius: 16px;
    }

    .aranoz-cart-item-grid {
        grid-template-columns: 78px minmax(0, 1fr);
        gap: 14px;
    }

    .aranoz-cart-thumb-link {
        width: 78px;
        height: 78px;
    }

    .aranoz-qty-form {
        grid-column: 1 / -1;
        justify-content: flex-start;
    }

    .aranoz-line-total-box {
        grid-column: 1 / 2;
        text-align: left;
        min-width: 0;
    }

    .aranoz-remove-form {
        grid-column: 2 / 3;
        justify-self: end;
    }
}
</style>

<main class="aranoz-cart-page">
    <div class="container">
        <div class="aranoz-cart-header">
            <div>
                <span class="aranoz-cart-eyebrow">
                    <i class="fas fa-leaf" aria-hidden="true"></i> Aranoz Botanical Bag
                </span>
                <h1 class="aranoz-cart-title">
                    <span>Your Shopping Cart</span>
                    <span class="aranoz-cart-count-pill">
                        <?php echo $itemCount; ?> <?php echo ($itemCount === 1) ? 'Item' : 'Items'; ?>
                    </span>
                </h1>
                <p class="aranoz-cart-subtitle">
                    Review your selected plants, adjust quantities, and proceed to checkout.
                </p>
            </div>
            <a href="category.php" class="aranoz-continue-btn">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                <span>Continue Shopping</span>
            </a>
        </div>

        <?php foreach ($flashMessages as $msg): ?>
            <div class="alert alert-<?php echo htmlspecialchars($msg['type'], ENT_QUOTES, 'UTF-8'); ?> aranoz-cart-alert" role="alert">
                <?php echo htmlspecialchars($msg['text'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endforeach; ?>

        <?php if (empty($cartItems)): ?>
            <div class="aranoz-empty-cart">
                <div class="aranoz-empty-icon" aria-hidden="true">
                    <i class="fas fa-seedling"></i>
                </div>
                <h2 class="aranoz-empty-title">Your cart is currently empty</h2>
                <p class="aranoz-empty-desc">
                    Explore indoor plants, succulents, and air-purifying plants to start an order.
                </p>
                <a href="category.php" class="aranoz-continue-btn">
                    <i class="fas fa-store" aria-hidden="true"></i>
                    <span>Browse Plants</span>
                </a>
            </div>
        <?php else: ?>
            <?php if ($subtotal > 0): ?>
                <div class="aranoz-shipping-banner">
                    <i class="fas fa-truck" style="color: var(--cart-botanical);" aria-hidden="true"></i>
                    <?php if ($deliveryFee === 0.0): ?>
                        <span>You have unlocked <strong>Free Delivery</strong> on this order (&#8377;499+ threshold met).</span>
                    <?php else: ?>
                        <span>Add <strong>&#8377;<?php echo htmlspecialchars(number_format($amountToFreeShipping, 2), ENT_QUOTES, 'UTF-8'); ?></strong> more to unlock <strong>Free Delivery</strong> (current delivery fee: &#8377;49.00).</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="row g-4 align-items-start">
                <div class="col-lg-8">
                    <div class="aranoz-cart-list">
                        <?php foreach ($cartItems as $item): ?>
                            <?php
                            $stockQty = (int)$item['stock_qty'];
                            $effQty = (int)$item['effective_qty'];
                            $inputQty = max(1, $effQty);
                            $imgFile = htmlspecialchars((string)$item['image'], ENT_QUOTES, 'UTF-8');
                            $titleEsc = htmlspecialchars((string)$item['title'], ENT_QUOTES, 'UTF-8');
                            $productId = (int)$item['product_id'];
                            ?>
                            <article class="aranoz-cart-item-card">
                                <div class="aranoz-cart-item-grid">
                                    <a href="single-product.php?id=<?php echo $productId; ?>" class="aranoz-cart-thumb-link">
                                        <img src="img/product/<?php echo $imgFile; ?>" alt="<?php echo $titleEsc; ?>">
                                    </a>

                                    <div>
                                        <h2 class="aranoz-item-title">
                                            <a href="single-product.php?id=<?php echo $productId; ?>"><?php echo $titleEsc; ?></a>
                                        </h2>
                                        <div class="aranoz-item-meta">
                                            <span>Unit Price: <strong>&#8377;<?php echo htmlspecialchars(number_format((float)$item['price'], 2), ENT_QUOTES, 'UTF-8'); ?></strong></span>
                                            <?php if ($stockQty <= 0): ?>
                                                <span class="aranoz-stock-badge no-stock">Out of stock</span>
                                            <?php elseif ($stockQty <= 3): ?>
                                                <span class="aranoz-stock-badge low-stock">Only <?php echo $stockQty; ?> left in stock</span>
                                            <?php else: ?>
                                                <span class="aranoz-stock-badge in-stock"><?php echo $stockQty; ?> in stock</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if ($stockQty > 0): ?>
                                        <form method="POST" action="cart.php" class="aranoz-qty-form">
                                            <input type="hidden" name="cart_id" value="<?php echo (int)$item['cart_id']; ?>">
                                            <div class="aranoz-stepper">
                                                <button type="button"
                                                        class="aranoz-stepper-btn js-qty-dec"
                                                        aria-label="Decrease quantity for <?php echo $titleEsc; ?>"
                                                        <?php echo ($inputQty <= 1) ? 'disabled' : ''; ?>>
                                                    &minus;
                                                </button>
                                                <input type="number"
                                                       name="qty"
                                                       min="1"
                                                       max="<?php echo $stockQty; ?>"
                                                       value="<?php echo $inputQty; ?>"
                                                       class="form-control aranoz-qty-input js-qty-val"
                                                       aria-label="Quantity for <?php echo $titleEsc; ?>">
                                                <button type="button"
                                                        class="aranoz-stepper-btn js-qty-inc"
                                                        aria-label="Increase quantity for <?php echo $titleEsc; ?>"
                                                        <?php echo ($inputQty >= $stockQty) ? 'disabled' : ''; ?>>
                                                    +
                                                </button>
                                            </div>
                                            <button type="submit" name="update_qty" class="aranoz-update-btn">Update</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-danger small fw-semibold">Unavailable</span>
                                    <?php endif; ?>

                                    <div class="aranoz-line-total-box">
                                        <span class="aranoz-line-label">Item Total</span>
                                        <span class="aranoz-line-price">&#8377;<?php echo htmlspecialchars(number_format((float)$item['line_total'], 2), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>

                                    <form method="POST" action="cart.php" class="aranoz-remove-form">
                                        <input type="hidden" name="cart_id" value="<?php echo (int)$item['cart_id']; ?>">
                                        <button type="submit"
                                                name="remove_item"
                                                class="aranoz-remove-btn"
                                                aria-label="Remove <?php echo $titleEsc; ?> from cart"
                                                title="Remove item">
                                            <i class="fas fa-trash-can" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="col-lg-4">
                    <aside class="aranoz-summary-card" aria-label="Order Summary">
                        <h2 class="aranoz-summary-title">Order Summary</h2>

                        <div class="aranoz-summary-row">
                            <span>Subtotal (<?php echo $totalUnits; ?> <?php echo ($totalUnits === 1) ? 'plant' : 'plants'; ?>)</span>
                            <strong>&#8377;<?php echo htmlspecialchars(number_format($subtotal, 2), ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>

                        <div class="aranoz-summary-row">
                            <span>Delivery</span>
                            <?php if ($deliveryFee === 0.0): ?>
                                <span class="aranoz-summary-free">Free</span>
                            <?php else: ?>
                                <strong>&#8377;<?php echo htmlspecialchars(number_format($deliveryFee, 2), ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php endif; ?>
                        </div>

                        <hr class="aranoz-summary-divider">

                        <div class="aranoz-summary-total">
                            <span class="aranoz-summary-total-label">Total</span>
                            <span class="aranoz-summary-total-val">&#8377;<?php echo htmlspecialchars(number_format($grandTotal, 2), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>

                        <?php if ($subtotal > 0): ?>
                            <a href="checkout.php" class="aranoz-checkout-btn">
                                <span>Proceed to Checkout</span>
                                <i class="fas fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>

                        <p class="aranoz-summary-note">
                            <i class="fas fa-shield-halved" aria-hidden="true"></i>
                            Live stock checked before checkout &bull; Existing cart &amp; pricing rules preserved.
                        </p>
                    </aside>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
(function () {
    "use strict";

    var forms = document.querySelectorAll(".aranoz-qty-form");
    forms.forEach(function (form) {
        var decBtn = form.querySelector(".js-qty-dec");
        var incBtn = form.querySelector(".js-qty-inc");
        var input = form.querySelector(".js-qty-val");
        if (!input) {
            return;
        }

        var minVal = parseInt(input.getAttribute("min"), 10) || 1;
        var maxVal = parseInt(input.getAttribute("max"), 10) || 99;

        function syncButtons() {
            var current = parseInt(input.value, 10);
            if (isNaN(current)) {
                current = minVal;
            }
            if (decBtn) {
                decBtn.disabled = current <= minVal;
            }
            if (incBtn) {
                incBtn.disabled = current >= maxVal;
            }
        }

        if (decBtn) {
            decBtn.addEventListener("click", function () {
                var current = parseInt(input.value, 10) || minVal;
                if (current > minVal) {
                    input.value = current - 1;
                    syncButtons();
                }
            });
        }

        if (incBtn) {
            incBtn.addEventListener("click", function () {
                var current = parseInt(input.value, 10) || minVal;
                if (current < maxVal) {
                    input.value = current + 1;
                    syncButtons();
                }
            });
        }

        input.addEventListener("change", function () {
            var current = parseInt(input.value, 10);
            if (isNaN(current) || current < minVal) {
                current = minVal;
            } else if (current > maxVal) {
                current = maxVal;
            }
            input.value = current;
            syncButtons();
        });

        syncButtons();
    });
})();
</script>