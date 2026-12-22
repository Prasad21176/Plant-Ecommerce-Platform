<?php

require 'includes/conn.php';

session_start();

if (!isset($_SESSION['admin_email'])) {
    echo "<script> location.href='/ecommerce/admin/login.php'; </script>";
    exit();
}

$mail = '';
if (isset($_SESSION['admin_email'])) {
    $mail = $_SESSION["admin_email"];
}
$name = '';

$adminQuery = 'SELECT * FROM `admin`';
$adminResult = mysqli_query($conn, $adminQuery);
if ($adminResult) {
    while ($adminRow = mysqli_fetch_array($adminResult)) {
        if ($adminRow['email'] == $mail) {
            $name = $adminRow['name'];
        }
    }
}

// Check if `orders` table exists to support real order counts & spending per customer
$hasOrdersTable = false;
$orderStatsByUser = [];
$totalCustomerSpending = 0.0;
$customersWithOrdersCount = 0;

$checkOrders = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
if ($checkOrders && mysqli_num_rows($checkOrders) > 0) {
    $hasOrdersTable = true;
    $orderAggSql = 'SELECT `user_id`, COUNT(*) AS `order_count`, COALESCE(SUM(CAST(`order_amount` AS DECIMAL(12,2))), 0) AS `total_spent` FROM `orders` GROUP BY `user_id`';
    $orderAggRes = mysqli_query($conn, $orderAggSql);
    if ($orderAggRes) {
        while ($oRow = mysqli_fetch_assoc($orderAggRes)) {
            $uid = (string)$oRow['user_id'];
            $cnt = (int)$oRow['order_count'];
            $spent = (float)$oRow['total_spent'];
            $orderStatsByUser[$uid] = [
                'order_count' => $cnt,
                'total_spent' => $spent,
            ];
            if ($cnt > 0) {
                $customersWithOrdersCount++;
            }
            $totalCustomerSpending += $spent;
        }
    }
}

// Compute real total customers count from `users`
$totalCustomers = 0;
$countUsersRes = mysqli_query($conn, 'SELECT COUNT(*) AS `cnt` FROM `users`');
if ($countUsersRes) {
    $cRow = mysqli_fetch_assoc($countUsersRes);
    $totalCustomers = isset($cRow['cnt']) ? (int)$cRow['cnt'] : 0;
}

// Search & filter GET parameters
$filterId = isset($_GET['user_id']) ? trim($_GET['user_id']) : '';
$filterName = isset($_GET['name']) ? trim($_GET['name']) : '';
$filterEmail = isset($_GET['email']) ? trim($_GET['email']) : '';
$filterMobile = isset($_GET['mobile']) ? trim($_GET['mobile']) : '';

$whereClauses = [];
$bindTypes = '';
$bindValues = [];

if ($filterId !== '') {
    $whereClauses[] = 'CAST(`id` AS CHAR) LIKE ?';
    $bindTypes .= 's';
    $bindValues[] = '%' . $filterId . '%';
}

if ($filterName !== '') {
    $whereClauses[] = "CONCAT(`first_name`, ' ', `last_name`) LIKE ?";
    $bindTypes .= 's';
    $bindValues[] = '%' . $filterName . '%';
}

if ($filterEmail !== '') {
    $whereClauses[] = '`email` LIKE ?';
    $bindTypes .= 's';
    $bindValues[] = '%' . $filterEmail . '%';
}

if ($filterMobile !== '') {
    $whereClauses[] = '`mobile` LIKE ?';
    $bindTypes .= 's';
    $bindValues[] = '%' . $filterMobile . '%';
}

$customerRows = [];
if (!empty($whereClauses)) {
    $filteredSql = 'SELECT * FROM `users` WHERE ' . implode(' AND ', $whereClauses) . ' ORDER BY `id` ASC';
    $stmt = mysqli_prepare($conn, $filteredSql);
    if ($stmt) {
        if ($bindTypes !== '') {
            mysqli_stmt_bind_param($stmt, $bindTypes, ...$bindValues);
        }
        mysqli_stmt_execute($stmt);
        $stmtRes = mysqli_stmt_get_result($stmt);
        if ($stmtRes) {
            while ($r = mysqli_fetch_assoc($stmtRes)) {
                $customerRows[] = $r;
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $query = 'SELECT * FROM `users` ORDER BY `id` ASC';
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $customerRows[] = $row;
        }
    }
}

$hasActiveFilters = ($filterId !== '' || $filterName !== '' || $filterEmail !== '' || $filterMobile !== '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Customers - Aranoz Plant E-Commerce</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php
    if (file_exists("includes/header.php")) {
        require_once "includes/header.php";
    }
    ?>
    <style>
        :root {
            --aranoz-forest: #183D2B;
            --aranoz-primary: #285C3A;
            --aranoz-sage: #E6EEE2;
            --aranoz-bg: #F8FAF6;
            --aranoz-white: #FFFFFF;
            --aranoz-text: #222222;
            --aranoz-muted: #777777;
            --aranoz-accent: #E98A48;
            --aranoz-border: #E5EAE3;
            --sidebar-width: 264px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', 'Poppins', sans-serif;
            background-color: var(--aranoz-bg);
            color: var(--aranoz-text);
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6, .brand-title {
            font-family: 'Poppins', 'Inter', sans-serif;
            color: var(--aranoz-text);
        }

        .mainContainer {
            display: flex;
            min-height: 100vh;
            width: 100%;
            position: relative;
        }

        /* Sidebar Styling (Finalized Admin System) */
        .aranoz-sidebar {
            width: var(--sidebar-width);
            min-width: var(--sidebar-width);
            background-color: var(--aranoz-forest);
            color: rgba(255, 255, 255, 0.88);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1040;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
            box-shadow: 6px 0 24px rgba(16, 42, 29, 0.08);
        }

        .sidebar-brand {
            padding: 22px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .brand-logo-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--aranoz-white);
            min-width: 0;
        }

        .brand-icon-badge {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background-color: var(--aranoz-primary);
            color: var(--aranoz-sage);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .brand-title {
            font-size: 0.98rem;
            font-weight: 700;
            letter-spacing: 0.6px;
            color: var(--aranoz-white);
            margin: 0;
            line-height: 1.2;
        }

        .brand-subtitle {
            font-size: 0.73rem;
            color: rgba(230, 238, 226, 0.72);
            display: block;
            margin-top: 2px;
            line-height: 1.2;
        }

        .sidebar-close-btn {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.75);
            padding: 6px;
            border-radius: 8px;
            line-height: 1;
            cursor: pointer;
        }

        .sidebar-close-btn:hover {
            color: var(--aranoz-white);
            background-color: rgba(255, 255, 255, 0.08);
        }

        .sidebar-nav {
            padding: 8px 14px 16px;
            flex: 1;
            overflow-y: auto;
        }

        .sidebar-menu {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .sidebar-link {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.78);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: background-color 0.2s ease, color 0.2s ease, padding-left 0.2s ease;
        }

        .sidebar-link i {
            width: 18px;
            text-align: center;
            font-size: 0.92rem;
            color: rgba(230, 238, 226, 0.72);
            flex-shrink: 0;
            transition: color 0.2s ease;
        }

        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.06);
            color: var(--aranoz-white);
            padding-left: 16px;
        }

        .sidebar-link:hover i {
            color: var(--aranoz-white);
        }

        .sidebar-link.active {
            background-color: var(--aranoz-primary);
            color: var(--aranoz-white);
            font-weight: 600;
        }

        .sidebar-link.active::before {
            content: "";
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background-color: var(--aranoz-sage);
        }

        .sidebar-link.active i {
            color: var(--aranoz-white);
        }

        .sidebar-bottom {
            padding: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .sidebar-admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 10px;
            background-color: rgba(255, 255, 255, 0.04);
        }

        .sidebar-admin-avatar {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background-color: var(--aranoz-primary);
            color: var(--aranoz-sage);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .sidebar-admin-info {
            min-width: 0;
            flex: 1;
        }

        .sidebar-admin-name {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--aranoz-white);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
        }

        .sidebar-admin-role {
            font-size: 0.72rem;
            color: rgba(230, 238, 226, 0.68);
            line-height: 1.2;
        }

        .sidebar-logout-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 500;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .sidebar-logout-link i {
            width: 18px;
            text-align: center;
            font-size: 0.9rem;
            color: rgba(230, 238, 226, 0.72);
            transition: color 0.2s ease;
        }

        .sidebar-logout-link:hover {
            background-color: rgba(255, 255, 255, 0.07);
            color: var(--aranoz-white);
        }

        .sidebar-logout-link:hover i {
            color: var(--aranoz-accent);
        }

        /* Mobile Drawer Backdrop */
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background-color: rgba(24, 61, 43, 0.45);
            z-index: 1035;
        }

        .sidebar-backdrop.show {
            display: block;
        }

        /* Main Workspace Area */
        .allContainer {
            flex: 1;
            margin-left: var(--sidebar-width);
            min-width: 0;
            width: calc(100% - var(--sidebar-width));
            display: flex;
            flex-direction: column;
        }

        /* Top Navigation Bar */
        .admin-topbar {
            background-color: var(--aranoz-white);
            border-bottom: 1px solid var(--aranoz-border);
            padding: 16px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .mobile-menu-btn {
            display: none;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--aranoz-border);
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            cursor: pointer;
            flex-shrink: 0;
        }

        .page-title-wrap {
            min-width: 0;
        }

        .page-title {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0;
            color: var(--aranoz-forest);
            line-height: 1.25;
        }

        .aranoz-breadcrumb {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            margin: 4px 0 0;
            padding: 0;
            list-style: none;
            font-size: 0.8rem;
            color: var(--aranoz-muted);
        }

        .aranoz-breadcrumb a {
            color: var(--aranoz-primary);
            text-decoration: none;
            font-weight: 500;
        }

        .aranoz-breadcrumb a:hover {
            text-decoration: underline;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .admin-user-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid var(--aranoz-border);
        }

        .admin-user-pill i {
            color: var(--aranoz-primary);
        }

        /* Content Body */
        .dashboard-content {
            padding: 24px 28px 40px;
            max-width: 1440px;
            width: 100%;
            margin: 0 auto;
        }

        /* Page Header Banner */
        .customers-header-card {
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            padding: 22px 26px;
            margin-bottom: 22px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .customers-header-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0 0 4px;
        }

        .customers-header-subtitle {
            font-size: 0.9rem;
            color: var(--aranoz-muted);
            margin: 0;
        }

        /* Statistics Cards */
        .stat-card {
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(24, 61, 43, 0.07);
        }

        .stat-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--aranoz-muted);
            margin: 0 0 6px;
        }

        .stat-value {
            font-family: 'Poppins', 'Inter', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0;
            line-height: 1.15;
        }

        .stat-icon-box {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .stat-icon-sage {
            background-color: var(--aranoz-sage);
            color: var(--aranoz-primary);
        }

        .stat-icon-green {
            background-color: #e3f4ea;
            color: #1e7e46;
        }

        .stat-icon-orange {
            background-color: rgba(233, 138, 72, 0.16);
            color: #c86923;
        }

        /* Filter Card */
        .filter-card {
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            padding: 18px 22px;
            margin-top: 22px;
            margin-bottom: 22px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.04);
        }

        .aranoz-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--aranoz-forest);
            margin-bottom: 6px;
            display: block;
        }

        .aranoz-input {
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 0.86rem;
            color: var(--aranoz-text);
            background-color: var(--aranoz-bg);
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .aranoz-input:focus {
            background-color: var(--aranoz-white);
            border-color: var(--aranoz-primary);
            box-shadow: 0 0 0 3px rgba(40, 92, 58, 0.12);
            outline: none;
        }

        .btn-aranoz-filter {
            background-color: var(--aranoz-primary);
            color: var(--aranoz-white);
            border: 1px solid var(--aranoz-primary);
            border-radius: 10px;
            padding: 9px 15px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .btn-aranoz-filter:hover {
            background-color: var(--aranoz-forest);
            border-color: var(--aranoz-forest);
        }

        .btn-aranoz-clear {
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background-color 0.2s ease;
        }

        .btn-aranoz-clear:hover {
            background-color: #d7e4d0;
            color: var(--aranoz-forest);
        }

        /* Customer Table Card */
        .data-card {
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.05);
            overflow: hidden;
        }

        .data-card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--aranoz-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .data-card-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .data-card-title i {
            color: var(--aranoz-primary);
        }

        .data-card-count {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--aranoz-forest);
            background-color: var(--aranoz-sage);
            padding: 5px 12px;
            border-radius: 999px;
        }

        .aranoz-table {
            width: 100%;
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
            color: var(--aranoz-text);
        }

        .aranoz-table thead th {
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            font-family: 'Poppins', 'Inter', sans-serif;
            font-size: 0.76rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            padding: 14px 18px;
            border-bottom: 1px solid var(--aranoz-border);
            white-space: nowrap;
        }

        .aranoz-table tbody td,
        .aranoz-table tbody th {
            padding: 14px 18px;
            vertical-align: middle;
            border-bottom: 1px solid var(--aranoz-border);
            background-color: var(--aranoz-white);
            font-size: 0.88rem;
            font-weight: 400;
        }

        .aranoz-table tbody tr:last-child td,
        .aranoz-table tbody tr:last-child th {
            border-bottom: none;
        }

        .aranoz-table tbody tr:hover td,
        .aranoz-table tbody tr:hover th {
            background-color: rgba(230, 238, 226, 0.32);
        }

        .customer-id-badge {
            display: inline-block;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            font-weight: 700;
            font-size: 0.8rem;
            padding: 4px 10px;
            border-radius: 8px;
            white-space: nowrap;
        }

        .customer-profile-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .customer-avatar-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background-color: var(--aranoz-primary);
            color: var(--aranoz-white);
            font-family: 'Poppins', 'Inter', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .customer-full-name {
            font-weight: 600;
            color: var(--aranoz-text);
            white-space: nowrap;
        }

        .customer-email-text {
            color: var(--aranoz-text);
            word-break: break-word;
        }

        .customer-mobile-text {
            color: var(--aranoz-text);
            white-space: nowrap;
        }

        .order-count-pill {
            display: inline-block;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            font-weight: 600;
            font-size: 0.8rem;
            padding: 4px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .spending-text {
            font-weight: 700;
            color: var(--aranoz-forest);
            white-space: nowrap;
        }

        .btn-action-delete {
            background-color: #fff5f5;
            color: #b42318;
            border: 1px solid #f5c2c7;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
        }

        .btn-action-delete:hover {
            background-color: #dc3545;
            border-color: #dc3545;
            color: var(--aranoz-white);
        }

        /* Empty State */
        .empty-state-wrap {
            padding: 48px 24px;
            text-align: center;
        }

        .empty-state-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin-bottom: 14px;
        }

        .empty-state-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0 0 6px;
        }

        .empty-state-desc {
            font-size: 0.88rem;
            color: var(--aranoz-muted);
            max-width: 440px;
            margin: 0 auto 18px;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1024px) {
            .admin-topbar {
                padding: 14px 20px;
            }

            .dashboard-content {
                padding: 20px 20px 32px;
            }
        }

        @media (max-width: 991.98px) {
            .aranoz-sidebar {
                transform: translateX(-100%);
            }

            .aranoz-sidebar.show {
                transform: translateX(0);
            }

            .allContainer {
                margin-left: 0;
                width: 100%;
            }

            .mobile-menu-btn {
                display: inline-flex;
            }
        }

        @media (max-width: 768px) {
            .customers-header-card,
            .filter-card,
            .data-card-header {
                padding: 16px 18px;
            }

            .aranoz-table thead th,
            .aranoz-table tbody td,
            .aranoz-table tbody th {
                padding: 12px 14px;
                font-size: 0.84rem;
            }
        }

        @media (max-width: 425px) {
            .admin-topbar {
                padding: 12px 14px;
            }

            .page-title {
                font-size: 1.1rem;
            }

            .admin-user-pill span {
                display: none;
            }

            .admin-user-pill {
                padding: 8px 10px;
            }

            .dashboard-content {
                padding: 14px 12px 28px;
            }

            .customers-header-card,
            .filter-card,
            .data-card,
            .stat-card {
                border-radius: 12px;
            }
        }

        @media (max-width: 375px) {
            .page-title {
                font-size: 1rem;
            }

            .aranoz-breadcrumb {
                font-size: 0.74rem;
            }

            .stat-value {
                font-size: 1.3rem;
            }
        }

        @media (max-width: 320px) {
            .admin-topbar {
                padding: 10px;
                gap: 8px;
            }

            .mobile-menu-btn {
                width: 36px;
                height: 36px;
            }

            .dashboard-content {
                padding: 12px 10px 24px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar(false)"></div>

    <div class="mainContainer">
        <!-- Finalized Forest Green Sidebar Navigation -->
        <aside class="aranoz-sidebar" id="aranozSidebar" aria-label="Admin Sidebar Navigation">
            <div>
                <div class="sidebar-brand">
                    <a href="index.php" class="brand-logo-wrap">
                        <span class="brand-icon-badge">
                            <i class="fa-solid fa-seedling"></i>
                        </span>
                        <div>
                            <h2 class="brand-title">ARANOZ ADMIN</h2>
                            <span class="brand-subtitle">Plant Store Management</span>
                        </div>
                    </a>
                    <button type="button" class="sidebar-close-btn d-lg-none" onclick="toggleAdminSidebar(false)" aria-label="Close navigation">
                        <i class="fa-solid fa-xmark fs-5"></i>
                    </button>
                </div>

                <nav class="sidebar-nav">
                    <ul class="sidebar-menu">
                        <li>
                            <a href="index.php" class="sidebar-link">
                                <i class="fa-solid fa-gauge-high"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="add_product.php" class="sidebar-link">
                                <i class="fa-solid fa-plus-circle"></i>
                                <span>Add Product</span>
                            </a>
                        </li>
                        <li>
                            <a href="products.php" class="sidebar-link">
                                <i class="fa-solid fa-boxes-stacked"></i>
                                <span>All Products</span>
                            </a>
                        </li>
                        <li>
                            <a href="orders.php" class="sidebar-link">
                                <i class="fa-solid fa-bag-shopping"></i>
                                <span>Customer Orders</span>
                            </a>
                        </li>
                        <li>
                            <a href="customers.php" class="sidebar-link active">
                                <i class="fa-solid fa-users"></i>
                                <span>All Customers</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="sidebar-bottom">
                <div class="sidebar-admin-profile">
                    <span class="sidebar-admin-avatar">
                        <i class="fa-solid fa-user-shield"></i>
                    </span>
                    <div class="sidebar-admin-info">
                        <div class="sidebar-admin-name"><?php echo htmlspecialchars($name !== '' ? $name : $mail, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="sidebar-admin-role">Administrator</div>
                    </div>
                </div>
                <a href="logout.php" class="sidebar-logout-link">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Workspace Area -->
        <div class="allContainer">
            <!-- Top Navigation -->
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" onclick="toggleAdminSidebar(true)" aria-label="Open navigation">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="page-title-wrap">
                        <h1 class="page-title">All Customers</h1>
                        <ol class="aranoz-breadcrumb">
                            <li><a href="index.php"><i class="fa-solid fa-house me-1"></i>Admin</a></li>
                            <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                            <li><a href="customers.php">Customers</a></li>
                            <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                            <li aria-current="page">All Customers</li>
                        </ol>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="admin-user-pill">
                        <i class="fa-solid fa-leaf"></i>
                        <span><?php echo htmlspecialchars($name !== '' ? $name : $mail, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Body -->
            <main class="dashboard-content">
                <!-- Page Header -->
                <section class="customers-header-card">
                    <div>
                        <h2 class="customers-header-title">All Customers</h2>
                        <p class="customers-header-subtitle">Manage registered customers and view customer information.</p>
                    </div>
                </section>

                <!-- Customer Statistics Cards (Database-Backed) -->
                <section class="row g-3 g-md-4">
                    <div class="col-12 col-sm-6 <?php echo $hasOrdersTable ? 'col-lg-4' : 'col-lg-6'; ?>">
                        <div class="stat-card">
                            <div>
                                <p class="stat-label">Total Customers</p>
                                <p class="stat-value"><?php echo (int)$totalCustomers; ?></p>
                            </div>
                            <span class="stat-icon-box stat-icon-sage">
                                <i class="fa-solid fa-users"></i>
                            </span>
                        </div>
                    </div>

                    <?php if ($hasOrdersTable): ?>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <div class="stat-card">
                                <div>
                                    <p class="stat-label">Customers with Orders</p>
                                    <p class="stat-value"><?php echo (int)$customersWithOrdersCount; ?></p>
                                </div>
                                <span class="stat-icon-box stat-icon-green">
                                    <i class="fa-solid fa-user-check"></i>
                                </span>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-lg-4">
                            <div class="stat-card">
                                <div>
                                    <p class="stat-label">Total Customer Spending</p>
                                    <p class="stat-value">Rs. <?php echo htmlspecialchars(number_format($totalCustomerSpending, 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <span class="stat-icon-box stat-icon-orange">
                                    <i class="fa-solid fa-indian-rupee-sign"></i>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Customer Search & Filters -->
                <section class="filter-card">
                    <form method="GET" action="" class="row g-3 align-items-end">
                        <div class="col-12 col-sm-6 col-lg-2">
                            <label for="filterUserId" class="aranoz-label">
                                <i class="fa-solid fa-hashtag me-1"></i>Customer ID
                            </label>
                            <input
                                type="text"
                                id="filterUserId"
                                name="user_id"
                                class="form-control aranoz-input"
                                placeholder="e.g. 1"
                                value="<?php echo htmlspecialchars($filterId, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <div class="col-12 col-sm-6 col-lg-3">
                            <label for="filterName" class="aranoz-label">
                                <i class="fa-solid fa-user me-1"></i>Customer Name
                            </label>
                            <input
                                type="text"
                                id="filterName"
                                name="name"
                                class="form-control aranoz-input"
                                placeholder="Search name..."
                                value="<?php echo htmlspecialchars($filterName, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <div class="col-12 col-sm-6 col-lg-3">
                            <label for="filterEmail" class="aranoz-label">
                                <i class="fa-solid fa-envelope me-1"></i>Email
                            </label>
                            <input
                                type="text"
                                id="filterEmail"
                                name="email"
                                class="form-control aranoz-input"
                                placeholder="Search email..."
                                value="<?php echo htmlspecialchars($filterEmail, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <div class="col-12 col-sm-6 col-lg-2">
                            <label for="filterMobile" class="aranoz-label">
                                <i class="fa-solid fa-phone me-1"></i>Contact Number
                            </label>
                            <input
                                type="text"
                                id="filterMobile"
                                name="mobile"
                                class="form-control aranoz-input"
                                placeholder="Search phone..."
                                value="<?php echo htmlspecialchars($filterMobile, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <div class="col-12 col-lg-2 d-flex gap-2">
                            <button type="submit" class="btn-aranoz-filter flex-grow-1">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <span>Search</span>
                            </button>
                            <?php if ($hasActiveFilters): ?>
                                <a href="?" class="btn-aranoz-clear" title="Clear Filters">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <!-- Customer Management Table Card -->
                <section class="data-card">
                    <div class="data-card-header">
                        <h3 class="data-card-title">
                            <i class="fa-solid fa-address-book"></i>
                            <span>Registered Customers</span>
                        </h3>
                        <span class="data-card-count">
                            <?php echo count($customerRows); ?> <?php echo (count($customerRows) === 1) ? 'customer' : 'customers'; ?>
                        </span>
                    </div>

                    <?php if (!empty($customerRows)): ?>
                        <div class="table-responsive">
                            <table class="table aranoz-table">
                                <thead>
                                    <tr>
                                        <th scope="col">User Id</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Contact Number</th>
                                        <th scope="col">Email</th>
                                        <?php if ($hasOrdersTable): ?>
                                            <th scope="col">Total Orders</th>
                                            <th scope="col">Total Spending</th>
                                        <?php endif; ?>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($customerRows as $row) {
                                        $userIdRaw = (string)$row['id'];
                                        $userId = htmlspecialchars((string)$row['id'], ENT_QUOTES, 'UTF-8');
                                        $firstName = isset($row['first_name']) ? (string)$row['first_name'] : '';
                                        $lastName = isset($row['last_name']) ? (string)$row['last_name'] : '';
                                        $fullName = trim($firstName . ' ' . $lastName);
                                        $fullNameEsc = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
                                        $mobileEsc = htmlspecialchars((string)$row['mobile'], ENT_QUOTES, 'UTF-8');
                                        $emailEsc = htmlspecialchars((string)$row['email'], ENT_QUOTES, 'UTF-8');

                                        $initials = '';
                                        if ($firstName !== '') {
                                            $initials .= strtoupper(substr($firstName, 0, 1));
                                        }
                                        if ($lastName !== '') {
                                            $initials .= strtoupper(substr($lastName, 0, 1));
                                        }
                                        if ($initials === '') {
                                            $initials = 'U';
                                        }
                                        $initialsEsc = htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');

                                        echo "<tr>";
                                        echo "<th><span class='customer-id-badge'>#{$userId}</span></th>";
                                        echo "<td>
                                                <div class='customer-profile-cell'>
                                                    <span class='customer-avatar-circle'>{$initialsEsc}</span>
                                                    <span class='customer-full-name'>{$fullNameEsc}</span>
                                                </div>
                                              </td>";
                                        echo "<td class='customer-mobile-text'>{$mobileEsc}</td>";
                                        echo "<td class='customer-email-text'>{$emailEsc}</td>";

                                        if ($hasOrdersTable) {
                                            $uOrders = isset($orderStatsByUser[$userIdRaw]) ? (int)$orderStatsByUser[$userIdRaw]['order_count'] : 0;
                                            $uSpent = isset($orderStatsByUser[$userIdRaw]) ? (float)$orderStatsByUser[$userIdRaw]['total_spent'] : 0.0;
                                            $uSpentEsc = htmlspecialchars(number_format($uSpent, 2, '.', ''), ENT_QUOTES, 'UTF-8');
                                            echo "<td><span class='order-count-pill'>{$uOrders}</span></td>";
                                            echo "<td class='spending-text'>Rs. {$uSpentEsc}</td>";
                                        }

                                        echo "<td>
                                                <a href='scripts/delete_script_user.php?id={$userId}' class='btn-action-delete' onclick=\"return confirm('Are you sure you want to delete this customer?');\">
                                                    <i class='fa-solid fa-trash-can'></i><span>Delete</span>
                                                </a>
                                              </td>";
                                        echo "</tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state-wrap">
                            <div class="empty-state-icon">
                                <i class="fa-solid fa-users-slash"></i>
                            </div>
                            <h3 class="empty-state-title">No customers found</h3>
                            <p class="empty-state-desc">
                                <?php if ($hasActiveFilters): ?>
                                    No customer records matched your current search criteria. Clear filters to view all registered customers.
                                <?php else: ?>
                                    There are no registered customers in the database yet.
                                <?php endif; ?>
                            </p>
                            <?php if ($hasActiveFilters): ?>
                                <a href="?" class="btn-aranoz-filter">
                                    <i class="fa-solid fa-rotate-left"></i>
                                    <span>Clear Filters</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <script>
        function toggleAdminSidebar(open) {
            const sidebar = document.getElementById('aranozSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (!sidebar || !backdrop) return;

            if (open) {
                sidebar.classList.add('show');
                backdrop.classList.add('show');
            } else {
                sidebar.classList.remove('show');
                backdrop.classList.remove('show');
            }
        }

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) {
                toggleAdminSidebar(false);
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>