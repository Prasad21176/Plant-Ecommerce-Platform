<?php
require("../includes/conn.php");
session_start();

if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
    header('location: ../login.php');
    exit();
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $item_id = (int)$_GET['id'];
    $user_id = (int)$_SESSION['user_id'];

    $stmt = mysqli_prepare($con, "DELETE FROM `cart` WHERE `product_id` = ? AND `user_id` = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ii", $item_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

header('location: ../cart.php#cart');
exit();