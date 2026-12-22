<?php

require '../includes/conn.php';

session_start();

if (!isset($_SESSION['admin_email'])) {
    header('Location: /ecommerce/admin/login.php');
    exit();
}

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId > 0) {
    $stmt = mysqli_prepare($conn, "UPDATE `orders` SET `status` = 'Delivered' WHERE `id` = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $orderId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

header('Location: ../order.php');
exit();