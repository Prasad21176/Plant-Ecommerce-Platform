<?php
require_once __DIR__ . '/../includes/conn.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$userId = (int)$_SESSION['user_id'];

$cartSql = 'SELECT `cart`.`product_id`, `cart`.`qty`, `products`.`price`, `products`.`qty` AS `stock_qty`
            FROM `cart`
            INNER JOIN `products` ON `cart`.`product_id` = `products`.`id`
            WHERE `cart`.`user_id` = ?';

$stmt = mysqli_prepare($con, $cartSql);
$items = [];
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && $row = mysqli_fetch_assoc($res)) {
        $items[] = $row;
    }
    mysqli_stmt_close($stmt);
}

if (empty($items)) {
    header('Location: ../cart.php');
    exit();
}

mysqli_begin_transaction($con);

try {
    $insOrder = mysqli_prepare(
        $con,
        "INSERT INTO `orders` (`product_id`, `user_id`, `product_qty`, `order_amount`, `order_date`, `status`) VALUES (?, ?, ?, ?, NOW(), 'Pending')"
    );
    $updStock = mysqli_prepare(
        $con,
        'UPDATE `products` SET `qty` = `qty` - ? WHERE `id` = ? AND `qty` >= ?'
    );

    foreach ($items as $item) {
        $pid = (int)$item['product_id'];
        $pQty = (int)$item['qty'];
        $amount = (float)$item['price'] * $pQty;

        mysqli_stmt_bind_param($updStock, 'iii', $pQty, $pid, $pQty);
        mysqli_stmt_execute($updStock);
        if (mysqli_stmt_affected_rows($updStock) === 0) {
            throw new Exception('Insufficient stock for product ID ' . $pid);
        }

        mysqli_stmt_bind_param($insOrder, 'iiid', $pid, $userId, $pQty, $amount);
        mysqli_stmt_execute($insOrder);
    }

    $delCart = mysqli_prepare($con, 'DELETE FROM `cart` WHERE `user_id` = ?');
    mysqli_stmt_bind_param($delCart, 'i', $userId);
    mysqli_stmt_execute($delCart);

    mysqli_stmt_close($insOrder);
    mysqli_stmt_close($updStock);
    mysqli_stmt_close($delCart);

    mysqli_commit($con);
    header('Location: ../allorders.php');
    exit();
} catch (Throwable $e) {
    mysqli_rollback($con);
    header('Location: ../cart.php?error=order_failed');
    exit();
}