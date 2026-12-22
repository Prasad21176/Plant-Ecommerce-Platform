<?php
function check_if_added_to_cart($item_id) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
        return 0;
    }

    global $con;
    if (!isset($con) || !$con) {
        require __DIR__ . '/conn.php';
    }

    $user_id = (int)$_SESSION['user_id'];
    $pid = (int)$item_id;

    $stmt = mysqli_prepare($con, "SELECT `id` FROM `cart` WHERE `product_id` = ? AND `user_id` = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ii", $pid, $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $found = ($res && mysqli_num_rows($res) >= 1) ? 1 : 0;
        mysqli_stmt_close($stmt);
        return $found;
    }

    return 0;
}