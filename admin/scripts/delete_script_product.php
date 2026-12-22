<?php
require "../includes/conn.php";
session_start();

if (!isset($_SESSION['admin_email']) || !isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $item_id = (int)$_GET["id"];

    // Preserves historical `orders` rows while removing the product from `products` and active `cart`
    $cartStmt = mysqli_prepare($conn, "DELETE FROM `cart` WHERE `product_id` = ?");
    if ($cartStmt) {
        mysqli_stmt_bind_param($cartStmt, "i", $item_id);
        mysqli_stmt_execute($cartStmt);
        mysqli_stmt_close($cartStmt);
    }

    $stmt = mysqli_prepare($conn, "DELETE FROM `products` WHERE `id` = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $item_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

header("Location: ../products.php");
exit();