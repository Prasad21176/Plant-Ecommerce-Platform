<?php
require_once __DIR__ . '/../includes/conn.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbLink = $con ?? $conn ?? null;
if (!$dbLink) {
    die('Database connection not available.');
}

$userId = 0;
if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0) {
    $userId = (int)$_SESSION['user_id'];
} elseif (!empty($_SESSION['email'])) {
    $email = (string)$_SESSION['email'];
    $userStmt = mysqli_prepare($dbLink, 'SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1');
    if ($userStmt) {
        mysqli_stmt_bind_param($userStmt, 's', $email);
        mysqli_stmt_execute($userStmt);
        $userRes = mysqli_stmt_get_result($userStmt);
        if ($userRes && $userRow = mysqli_fetch_assoc($userRes)) {
            $userId = (int)$userRow['id'];
            $_SESSION['user_id'] = $userId;
        }
        mysqli_stmt_close($userStmt);
    }
}

if ($userId <= 0) {
    header('Location: ../login.php');
    exit();
}

$rawProductId = $_POST['product_id'] ?? $_POST['id'] ?? $_GET['product_id'] ?? $_GET['id'] ?? 0;
$rawQty = $_POST['qty'] ?? $_GET['qty'] ?? 1;

$productId = (int)$rawProductId;
$requestedQty = max(1, (int)$rawQty);

$allowedRedirects = ['cart.php', 'index.php', 'category.php', 'single-product.php'];
$redirectTarget = '../cart.php';
if (!empty($_POST['redirect']) && in_array(basename((string)$_POST['redirect']), $allowedRedirects, true)) {
    $redirectTarget = '../' . basename((string)$_POST['redirect']);
}

if ($productId <= 0) {
    header('Location: ' . $redirectTarget . '?error=invalid_product');
    exit();
}

// Check product availability and stock in `products`
$prodStmt = mysqli_prepare($dbLink, 'SELECT `id`, `qty` FROM `products` WHERE `id` = ? LIMIT 1');
if (!$prodStmt) {
    header('Location: ' . $redirectTarget . '?error=db_error');
    exit();
}

mysqli_stmt_bind_param($prodStmt, 'i', $productId);
mysqli_stmt_execute($prodStmt);
$prodRes = mysqli_stmt_get_result($prodStmt);
$productRow = $prodRes ? mysqli_fetch_assoc($prodRes) : null;
mysqli_stmt_close($prodStmt);

if (!$productRow) {
    header('Location: ' . $redirectTarget . '?error=product_not_found');
    exit();
}

$availableStock = (int)$productRow['qty'];
if ($availableStock <= 0) {
    header('Location: ' . $redirectTarget . '?error=out_of_stock');
    exit();
}

// Check if product is already in the logged-in user's cart
$cartStmt = mysqli_prepare($dbLink, 'SELECT `id`, `qty` FROM `cart` WHERE `user_id` = ? AND `product_id` = ? LIMIT 1');
if (!$cartStmt) {
    header('Location: ' . $redirectTarget . '?error=db_error');
    exit();
}

mysqli_stmt_bind_param($cartStmt, 'ii', $userId, $productId);
mysqli_stmt_execute($cartStmt);
$cartRes = mysqli_stmt_get_result($cartStmt);
$cartRow = $cartRes ? mysqli_fetch_assoc($cartRes) : null;
mysqli_stmt_close($cartStmt);

if ($cartRow) {
    $cartId = (int)$cartRow['id'];
    $currentQty = (int)$cartRow['qty'];
    $combinedQty = $currentQty + $requestedQty;
    $cappedQty = min($availableStock, $combinedQty);

    if ($cappedQty === $currentQty) {
        header('Location: ../cart.php?info=max_stock_reached');
        exit();
    }

    $updStmt = mysqli_prepare($dbLink, 'UPDATE `cart` SET `qty` = ? WHERE `id` = ? AND `user_id` = ?');
    if ($updStmt) {
        mysqli_stmt_bind_param($updStmt, 'iii', $cappedQty, $cartId, $userId);
        mysqli_stmt_execute($updStmt);
        mysqli_stmt_close($updStmt);
    }

    if ($combinedQty > $availableStock) {
        header('Location: ../cart.php?warning=stock_capped');
        exit();
    }
} else {
    $insertQty = min($availableStock, $requestedQty);

    $insStmt = mysqli_prepare($dbLink, 'INSERT INTO `cart` (`user_id`, `product_id`, `qty`) VALUES (?, ?, ?)');
    if ($insStmt) {
        mysqli_stmt_bind_param($insStmt, 'iii', $userId, $productId, $insertQty);
        mysqli_stmt_execute($insStmt);
        mysqli_stmt_close($insStmt);
    }

    if ($requestedQty > $availableStock) {
        header('Location: ../cart.php?warning=stock_capped');
        exit();
    }
}

header('Location: ../cart.php?added=1');
exit();