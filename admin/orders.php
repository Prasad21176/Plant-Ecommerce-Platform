<?php
require_once __DIR__ . "/includes/conn.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}

$db = $conn ?? $con ?? null;
if (!$db || !($db instanceof mysqli)) {
    die("Database connection failed.");
}

$adminEmail = (string)$_SESSION['admin_email'];
$adminDisplayName = 'Prasad Karvanje';

$adminStmt = mysqli_prepare($db, "SELECT `name` FROM `admin` WHERE `email` = ? LIMIT 1");
if ($adminStmt) {
    mysqli_stmt_bind_param($adminStmt, "s", $adminEmail);
    mysqli_stmt_execute($adminStmt);
    $adminRes = mysqli_stmt_get_result($adminStmt);
    if ($adminRes && ($adminRow = mysqli_fetch_assoc($adminRes))) {
        if (!empty($adminRow['name'])) {
            $adminDisplayName = (string)$adminRow['name'];
        }
    }
    mysqli_stmt_close($adminStmt);
}

$orders = [];
$queryError = '';
$tblCheck = mysqli_query($db, "SHOW TABLES LIKE 'orders'");
if ($tblCheck && mysqli_num_rows($tblCheck) > 0) {
    $res = mysqli_query($db, "SELECT * FROM `orders` ORDER BY 1 DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $orders[] = $row;
        }
        mysqli_free_result($res);
    } else {
        $queryError = 'Unable to load customer orders from the database.';
    }
    mysqli_free_result($tblCheck);
} else {
    $queryError = 'No orders table found in the database yet.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Orders - Aranoz Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <?php
    if (file_exists(__DIR__ . "/includes/header.php")) {
        require_once __DIR__ . "/includes/header.php";
    }
    ?>
    <link rel="stylesheet" href="assets/aranoz-sidebar.css">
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

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Poppins', 'Inter', sans-serif;
            color: var(--aranoz-text);
        }

        .mainContainer {
            display: flex;
            min-height: 100vh;
            width: 100%;
            position: relative;
        }

        .allContainer {
            flex: 1;
            margin-left: var(--sidebar-width);
            min-width: 0;
            width: calc(100% - var(--sidebar-width));
            display: flex;
            flex-direction: column;
        }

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
            white-space: nowrap;
        }

        .admin-user-pill i {
            color: var(--aranoz-primary);
        }

        .dashboard-content {
            padding: 24px 28px 36px;
            max-width: 1440px;
            width: 100%;
            margin: 0 auto;
        }

        .inventory-header-card {
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.04);
            padding: 20px 24px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
        }

        .inventory-header-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0 0 4px;
        }

        .inventory-header-subtitle {
            font-size: 0.88rem;
            color: var(--aranoz-muted);
            margin: 0;
        }

        .order-count-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 0.86rem;
            font-weight: 600;
        }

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
            background-color: var(--aranoz-white);
        }

        .data-card-title {
            font-size: 1.02rem;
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

        .aranoz-table {
            width: 100%;
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }

        .aranoz-table thead th {
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            font-family: 'Poppins', 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            padding: 13px 16px;
            border-bottom: 1px solid var(--aranoz-border);
            white-space: nowrap;
        }

        .aranoz-table tbody td {
            padding: 14px 16px;
            vertical-align: middle;
            border-bottom: 1px solid var(--aranoz-border);
            font-size: 0.88rem;
            color: var(--aranoz-text);
        }

        .aranoz-table tbody tr:last-child td {
            border-bottom: none;
        }

        .empty-state-box {
            padding: 40px 20px;
            text-align: center;
            color: var(--aranoz-muted);
        }

        @media (max-width: 991.98px) {
            .allContainer {
                margin-left: 0;
                width: 100%;
            }

            .mobile-menu-btn {
                display: inline-flex;
            }

            .admin-topbar,
            .dashboard-content {
                padding-left: 16px;
                padding-right: 16px;
            }
        }
    </style>
</head>
<body>
<div id="sidebarBackdrop" class="sidebar-backdrop" onclick="toggleAdminSidebar(false)"></div>

<div class="mainContainer">
    <aside class="aranoz-sidebar" id="aranozSidebar" aria-label="Admin Sidebar Navigation">
        <div>
            <div class="sidebar-brand">
                <a href="index.php" class="brand-logo-wrap">
                    <span class="brand-icon-badge">
                        <i class="fa-solid fa-seedling"></i>
                    </span>
                    <div>
                        <div class="brand-title">ARANOZ ADMIN</div>
                        <span class="brand-subtitle">Plant Store Management</span>
                    </div>
                </a>
                <button type="button" class="sidebar-close-btn d-lg-none" onclick="toggleAdminSidebar(false)" aria-label="Close navigation">
                    <i class="fa-solid fa-xmark fs-5"></i>
                </button>
            </div>

            <nav class="sidebar-nav" aria-label="Admin sidebar navigation">
                <ul class="sidebar-menu">
                    <li>
                        <a href="index.php" class="sidebar-link">
                            <i class="fa-solid fa-gauge-high"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="addproduct.php" class="sidebar-link">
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
                        <a href="orders.php" class="sidebar-link active">
                            <i class="fa-solid fa-bag-shopping"></i>
                            <span>Customer Orders</span>
                        </a>
                    </li>
                    <li>
                        <a href="customers.php" class="sidebar-link">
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
                    <div class="sidebar-admin-name"><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="sidebar-admin-role">Administrator</div>
                </div>
            </div>
            <a href="../logout.php" class="sidebar-logout-link">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <div class="allContainer">
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="mobile-menu-btn" onclick="toggleAdminSidebar(true)" aria-label="Open navigation">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h1 class="page-title">Customer Orders</h1>
                    <ol class="aranoz-breadcrumb">
                        <li><a href="index.php"><i class="fa-solid fa-house me-1"></i>Admin</a></li>
                        <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                        <li aria-current="page">Customer Orders</li>
                    </ol>
                </div>
            </div>

            <div class="admin-user-pill">
                <i class="fa-solid fa-leaf"></i>
                <span><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </header>

        <main class="dashboard-content">
            <div class="inventory-header-card">
                <div>
                    <h2 class="inventory-header-title">Customer Orders</h2>
                    <p class="inventory-header-subtitle">Track and review customer plant orders placed in your store.</p>
                </div>
                <div class="order-count-pill">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span>Total Orders: <?php echo count($orders); ?></span>
                </div>
            </div>

            <?php if ($queryError !== ''): ?>
                <div class="alert alert-warning fw-semibold rounded-3 mb-3" role="alert">
                    <?php echo htmlspecialchars($queryError, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="data-card">
                <div class="data-card-header">
                    <h3 class="data-card-title">
                        <i class="fa-solid fa-bag-shopping"></i>
                        <span>Orders List</span>
                    </h3>
                </div>

                <?php if (!empty($orders)): ?>
                    <?php $headers = array_keys($orders[0]); ?>
                    <div class="table-responsive">
                        <table class="table aranoz-table">
                            <thead>
                                <tr>
                                    <?php foreach ($headers as $col): ?>
                                        <th scope="col"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string)$col)), ENT_QUOTES, 'UTF-8'); ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $orderRow): ?>
                                    <tr>
                                        <?php foreach ($headers as $col): ?>
                                            <td><?php echo htmlspecialchars((string)($orderRow[$col] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state-box">
                        <i class="fa-solid fa-bag-shopping fs-3 mb-2 d-block text-success"></i>
                        <h4 class="fw-bold mb-1">No Orders Found</h4>
                        <p class="mb-0">There are currently no customer orders to display.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
function toggleAdminSidebar(forceOpen) {
    const sidebar = document.getElementById('aranozSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (!sidebar || !backdrop) return;

    const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !sidebar.classList.contains('show');
    sidebar.classList.toggle('show', shouldOpen);
    backdrop.classList.toggle('show', shouldOpen);
}

window.addEventListener('resize', function () {
    if (window.innerWidth >= 992) {
        toggleAdminSidebar(false);
    }
});
</script>
</body>
</html>