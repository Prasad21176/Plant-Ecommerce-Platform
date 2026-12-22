<?php

require '../includes/conn.php';

session_start();

if (!isset($_SESSION['admin_email'])) {
    header('Location: /ecommerce/admin/login.php');
    exit();
}

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId > 0) {
    // Optional: remove customer's orders first if needed
    $delOrdersStmt = mysqli_prepare($conn, 'DELETE FROM `orders` WHERE `user_id` = ?');
    if ($delOrdersStmt) {
        mysqli_stmt_bind_param($delOrdersStmt, 'i', $userId);
        mysqli_stmt_execute($delOrdersStmt);
        mysqli_stmt_close($delOrdersStmt);
    }

    $stmt = mysqli_prepare($conn, 'DELETE FROM `users` WHERE `id` = ?');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

header('Location: ../users.php');
exit();