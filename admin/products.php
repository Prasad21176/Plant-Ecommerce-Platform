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

$statusNotice = '';
$statusError = '';
$statusCode = $_GET['status'] ?? $_GET['msg'] ?? '';
$errorCode = $_GET['error'] ?? '';

if ($statusCode === 'added' || $statusCode === 'product_added') {
    $statusNotice = 'New product added to the catalog successfully.';
} elseif ($statusCode === 'updated' || $statusCode === 'product_updated') {
    $statusNotice = 'Product details updated successfully.';
} elseif ($statusCode === 'deleted' || $statusCode === 'product_deleted') {
    $statusNotice = 'Product removed from the catalog.';
}

if ($errorCode === 'delete_failed') {
    $statusError = 'Could not delete the selected product. Please try again.';
} elseif ($errorCode === 'invalid_id') {
    $statusError = 'Invalid product ID provided.';
}

$productColumns = [];
$prodColRes = mysqli_query($db, "SHOW COLUMNS FROM `products`");
if ($prodColRes) {
    while ($colRow = mysqli_fetch_assoc($prodColRes)) {
        if (!empty($colRow['Field'])) {
            $productColumns[strtolower((string)$colRow['Field'])] = (string)$colRow['Field'];
        }
    }
    mysqli_free_result($prodColRes);
}

$hasStockCol = isset($productColumns['qty']) || isset($productColumns['quantity']) || isset($productColumns['stock']);
$stockColName = $productColumns['qty'] ?? $productColumns['quantity'] ?? $productColumns['stock'] ?? null;
$hasCategoryCol = isset($productColumns['category_id']) || isset($productColumns['cat_id']) || isset($productColumns['category']);
$categoryColName = $productColumns['category_id'] ?? $productColumns['cat_id'] ?? $productColumns['category'] ?? null;

$categories = [];
$catMap = [];
$catRes = mysqli_query($db, "SELECT `id`, `title` FROM `categories` ORDER BY `id` ASC");
if ($catRes) {
    while ($cRow = mysqli_fetch_assoc($catRes)) {
        $categories[] = $cRow;
        $catMap[(int)$cRow['id']] = (string)$cRow['title'];
    }
    mysqli_free_result($catRes);
}

$searchTerm = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$selectedCategory = isset($_GET['category']) ? trim((string)$_GET['category']) : '';

$totalProducts = 0;
$totalRes = mysqli_query($db, "SELECT COUNT(*) AS cnt FROM `products`");
if ($totalRes && ($tRow = mysqli_fetch_assoc($totalRes))) {
    $totalProducts = (int)$tRow['cnt'];
    mysqli_free_result($totalRes);
}

$products = [];
$queryError = '';

if (!empty($productColumns)) {
    $whereClauses = [];
    $types = '';
    $params = [];

    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $searchParts = ["`title` LIKE ?", "CAST(`id` AS CHAR) LIKE ?"];
        $types .= 'ss';
        $params[] = $like;
        $params[] = $like;

        if ($categoryColName) {
            $searchParts[] = "CAST(`" . str_replace('`', '', $categoryColName) . "` AS CHAR) LIKE ?";
            $types .= 's';
            $params[] = $like;
        }
        $whereClauses[] = '(' . implode(' OR ', $searchParts) . ')';
    }

    if ($selectedCategory !== '' && $categoryColName) {
        $whereClauses[] = "`" . str_replace('`', '', $categoryColName) . "` = ?";
        $types .= 's';
        $params[] = $selectedCategory;
    }

    $sql = "SELECT * FROM `products`";
    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(" AND ", $whereClauses);
    }
    $sql .= " ORDER BY `id` DESC";

    if (!empty($params)) {
        $stmt = mysqli_prepare($db, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            if (mysqli_stmt_execute($stmt)) {
                $res = mysqli_stmt_get_result($stmt);
                if ($res) {
                    while ($row = mysqli_fetch_assoc($res)) {
                        $products[] = $row;
                    }
                    mysqli_free_result($res);
                }
            } else {
                $queryError = 'Unable to filter products right now.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $queryError = 'Unable to prepare product query.';
        }
    } else {
        $res = mysqli_query($db, $sql);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $products[] = $row;
            }
            mysqli_free_result($res);
        } else {
            $queryError = 'Unable to load products from the database.';
        }
    }
} else {
    $queryError = 'The products table could not be found in the connected database.';
}

$hasActiveFilter = ($searchTerm !== '' || $selectedCategory !== '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Products - Aranoz Admin</title>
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

        .header-actions-wrap {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .product-count-pill {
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

        .btn-aranoz-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background-color: var(--aranoz-primary);
            color: var(--aranoz-white);
            border: 1px solid var(--aranoz-primary);
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }

        .btn-aranoz-primary:hover {
            background-color: var(--aranoz-forest);
            border-color: var(--aranoz-forest);
            color: var(--aranoz-white);
            transform: translateY(-1px);
        }

        .btn-aranoz-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .btn-aranoz-secondary:hover {
            background-color: #d7e4d0;
            color: var(--aranoz-forest);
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
            flex-wrap: wrap;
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

        .data-card-meta {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--aranoz-forest);
            background-color: var(--aranoz-sage);
            padding: 5px 12px;
            border-radius: 999px;
        }

        .filter-toolbar {
            padding: 16px 24px;
            border-bottom: 1px solid var(--aranoz-border);
            background-color: var(--aranoz-bg);
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .aranoz-input,
        .aranoz-select {
            min-height: 40px;
            border-radius: 10px;
            border: 1px solid var(--aranoz-border);
            padding: 8px 12px;
            font-size: 0.86rem;
            color: var(--aranoz-text);
            background-color: var(--aranoz-white);
        }

        .aranoz-input {
            flex: 1 1 240px;
        }

        .aranoz-select {
            min-width: 190px;
        }

        .aranoz-input:focus,
        .aranoz-select:focus {
            outline: none;
            border-color: var(--aranoz-primary);
            box-shadow: 0 0 0 3px rgba(40, 92, 58, 0.12);
        }

        .aranoz-table {
            width: 100%;
            min-width: 820px;
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }

        .aranoz-table thead th {
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            font-family: 'Poppins', 'Inter', sans-serif;
            font-size: 0.76rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            padding: 13px 16px;
            border-bottom: 1px solid var(--aranoz-border);
            white-space: nowrap;
        }

        .aranoz-table tbody td {
            padding: 13px 16px;
            vertical-align: middle;
            border-bottom: 1px solid var(--aranoz-border);
            font-size: 0.88rem;
            color: var(--aranoz-text);
        }

        .aranoz-table tbody tr:last-child td {
            border-bottom: none;
        }

        .aranoz-table tbody tr:hover td {
            background-color: rgba(230, 238, 226, 0.32);
        }

        .product-id-badge {
            display: inline-block;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            border: 1px solid var(--aranoz-border);
            border-radius: 8px;
            padding: 4px 10px;
            font-size: 0.8rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .product-thumb {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid var(--aranoz-border);
            background-color: var(--aranoz-bg);
            display: block;
        }

        .product-title-text {
            font-weight: 600;
            color: var(--aranoz-text);
        }

        .product-price-text {
            font-weight: 700;
            color: var(--aranoz-forest);
            white-space: nowrap;
        }

        .stock-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .stock-in {
            background-color: #e3f4ea;
            color: #1b6e3d;
        }

        .stock-out {
            background-color: #fde8e8;
            color: #b42318;
        }

        .btn-aranoz-delete {
            background-color: var(--aranoz-accent);
            border: 1px solid var(--aranoz-accent);
            color: var(--aranoz-white);
            font-size: 0.8rem;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }

        .btn-aranoz-delete:hover {
            background-color: #d67634;
            border-color: #d67634;
            color: var(--aranoz-white);
            transform: translateY(-1px);
        }

        .empty-state-box {
            padding: 44px 20px;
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
                        <a href="products.php" class="sidebar-link active">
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
                    <h1 class="page-title">All Products</h1>
                    <ol class="aranoz-breadcrumb">
                        <li><a href="index.php"><i class="fa-solid fa-house me-1"></i>Admin</a></li>
                        <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                        <li><a href="products.php">Products</a></li>
                        <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                        <li aria-current="page">All Products</li>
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
                    <h2 class="inventory-header-title">All Products</h2>
                    <p class="inventory-header-subtitle">Manage your plant catalog, pricing, and stock availability.</p>
                </div>
                <div class="header-actions-wrap">
                    <span class="product-count-pill">
                        <i class="fa-solid fa-boxes-stacked"></i>
                        <span>Total Products: <?php echo (int)$totalProducts; ?></span>
                    </span>
                    <a href="addproduct.php" class="btn-aranoz-primary">
                        <i class="fa-solid fa-plus"></i>
                        <span>Add New Plant</span>
                    </a>
                </div>
            </div>

            <?php if ($statusNotice !== ''): ?>
                <div class="alert alert-success rounded-3 mb-3 fw-semibold" role="alert">
                    <?php echo htmlspecialchars($statusNotice, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($statusError !== ''): ?>
                <div class="alert alert-danger rounded-3 mb-3 fw-semibold" role="alert">
                    <?php echo htmlspecialchars($statusError, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($queryError !== ''): ?>
                <div class="alert alert-danger rounded-3 mb-3 fw-semibold" role="alert">
                    <?php echo htmlspecialchars($queryError, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="data-card">
                <div class="data-card-header">
                    <h3 class="data-card-title">
                        <i class="fa-solid fa-seedling"></i>
                        <span>Product Catalog</span>
                    </h3>
                    <span class="data-card-meta">Showing <?php echo count($products); ?> of <?php echo (int)$totalProducts; ?></span>
                </div>

                <form method="GET" action="products.php" class="filter-toolbar">
                    <input
                        type="text"
                        name="search"
                        class="aranoz-input"
                        placeholder="Search by product ID or plant title..."
                        value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>"
                    >
                    <?php if ($hasCategoryCol && !empty($categories)): ?>
                        <select name="category" class="aranoz-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <?php $catIdStr = (string)$cat['id']; ?>
                                <option value="<?php echo htmlspecialchars($catIdStr, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($selectedCategory === $catIdStr) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string)$cat['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <button type="submit" class="btn-aranoz-primary">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Filter</span>
                    </button>
                    <?php if ($hasActiveFilter): ?>
                        <a href="products.php" class="btn-aranoz-secondary">
                            <i class="fa-solid fa-rotate-left"></i>
                            <span>Reset</span>
                        </a>
                    <?php endif; ?>
                </form>

                <?php if (!empty($products)): ?>
                    <div class="table-responsive">
                        <table class="table aranoz-table">
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Image</th>
                                    <th scope="col">Product Title</th>
                                    <?php if ($hasCategoryCol): ?>
                                        <th scope="col">Category</th>
                                    <?php endif; ?>
                                    <th scope="col">Price</th>
                                    <?php if ($hasStockCol && $stockColName): ?>
                                        <th scope="col">Stock</th>
                                    <?php endif; ?>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $prod): ?>
                                    <?php
                                    $pid = (int)($prod['id'] ?? 0);
                                    $ptitle = (string)($prod['title'] ?? '');
                                    $pimg = (string)($prod['image'] ?? '');
                                    $pprice = (string)($prod['price'] ?? '0');
                                    $stockVal = ($hasStockCol && $stockColName) ? (int)($prod[$stockColName] ?? 0) : null;
                                    $catVal = ($hasCategoryCol && $categoryColName) ? ($prod[$categoryColName] ?? '') : '';
                                    $catLabel = isset($catMap[(int)$catVal]) ? $catMap[(int)$catVal] : (string)$catVal;
                                    ?>
                                    <tr>
                                        <td><span class="product-id-badge">#<?php echo $pid; ?></span></td>
                                        <td>
                                            <img
                                                src="../img/product/<?php echo htmlspecialchars($pimg, ENT_QUOTES, 'UTF-8'); ?>"
                                                alt="<?php echo htmlspecialchars($ptitle, ENT_QUOTES, 'UTF-8'); ?>"
                                                class="product-thumb"
                                            >
                                        </td>
                                        <td class="product-title-text"><?php echo htmlspecialchars($ptitle, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php if ($hasCategoryCol): ?>
                                            <td><?php echo htmlspecialchars($catLabel !== '' ? $catLabel : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php endif; ?>
                                        <td class="product-price-text">&#8377;<?php echo htmlspecialchars($pprice, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php if ($hasStockCol && $stockColName): ?>
                                            <td>
                                                <?php if ($stockVal > 0): ?>
                                                    <span class="stock-badge stock-in">
                                                        <i class="fa-solid fa-circle-check"></i>
                                                        <span><?php echo $stockVal; ?> in stock</span>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="stock-badge stock-out">
                                                        <i class="fa-solid fa-circle-xmark"></i>
                                                        <span>Out of stock</span>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                        <td>
                                            <a
                                                href="manage/deleteproduct.php?id=<?php echo $pid; ?>"
                                                class="btn-aranoz-delete"
                                                onclick="return confirm('Delete this product from the catalog?');"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                                <span>Delete</span>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state-box">
                        <i class="fa-solid fa-seedling fs-3 mb-2 d-block text-success"></i>
                        <h4 class="fw-bold mb-1">No Products Found</h4>
                        <p class="mb-3">
                            <?php if ($hasActiveFilter): ?>
                                No products matched your current search or category filter.
                            <?php else: ?>
                                No products are currently listed in your catalog.
                            <?php endif; ?>
                        </p>
                        <?php if ($hasActiveFilter): ?>
                            <a href="products.php" class="btn-aranoz-secondary">Clear Filters</a>
                        <?php else: ?>
                            <a href="addproduct.php" class="btn-aranoz-primary">
                                <i class="fa-solid fa-plus"></i>
                                <span>Add New Plant</span>
                            </a>
                        <?php endif; ?>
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