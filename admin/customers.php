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

$userColumns = [];
$colRes = mysqli_query($db, "SHOW COLUMNS FROM `users`");
if ($colRes) {
    while ($colRow = mysqli_fetch_assoc($colRes)) {
        if (!empty($colRow['Field'])) {
            $userColumns[strtolower((string)$colRow['Field'])] = (string)$colRow['Field'];
        }
    }
    mysqli_free_result($colRes);
}

$idCol = $userColumns['id'] ?? $userColumns['user_id'] ?? null;
$emailCol = $userColumns['email'] ?? null;
$firstNameCol = $userColumns['first_name'] ?? $userColumns['firstname'] ?? null;
$lastNameCol = $userColumns['last_name'] ?? $userColumns['lastname'] ?? null;
$fullNameCol = $userColumns['name'] ?? $userColumns['full_name'] ?? $userColumns['username'] ?? null;
$phoneCol = $userColumns['phone'] ?? $userColumns['mobile'] ?? $userColumns['contact'] ?? $userColumns['contact_no'] ?? $userColumns['phone_no'] ?? null;
$createdAtCol = $userColumns['created_at'] ?? $userColumns['registration_date'] ?? $userColumns['reg_date'] ?? $userColumns['date'] ?? null;

$selectCols = [];
foreach ([$idCol, $firstNameCol, $lastNameCol, $fullNameCol, $emailCol, $phoneCol, $createdAtCol] as $colName) {
    if ($colName !== null && !in_array($colName, $selectCols, true)) {
        $selectCols[] = "`" . str_replace("`", "", $colName) . "`";
    }
}
if (empty($selectCols)) {
    $selectCols[] = "*";
}

$searchQuery = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$totalCustomers = 0;
$customers = [];
$queryError = '';

if (!empty($userColumns)) {
    $countRes = mysqli_query($db, "SELECT COUNT(*) AS total_count FROM `users`");
    if ($countRes && ($countRow = mysqli_fetch_assoc($countRes))) {
        $totalCustomers = (int)$countRow['total_count'];
        mysqli_free_result($countRes);
    }

    $selectList = implode(", ", $selectCols);
    $orderBySql = $idCol ? " ORDER BY `" . str_replace("`", "", $idCol) . "` DESC" : "";

    if ($searchQuery !== '') {
        $searchLike = "%" . $searchQuery . "%";
        $searchFields = [];
        if ($idCol) {
            $searchFields[] = "CAST(`" . str_replace("`", "", $idCol) . "` AS CHAR) LIKE ?";
        }
        if ($firstNameCol && $lastNameCol) {
            $searchFields[] = "CONCAT_WS(' ', `" . str_replace("`", "", $firstNameCol) . "`, `" . str_replace("`", "", $lastNameCol) . "`) LIKE ?";
        } elseif ($firstNameCol) {
            $searchFields[] = "`" . str_replace("`", "", $firstNameCol) . "` LIKE ?";
        }
        if ($fullNameCol) {
            $searchFields[] = "`" . str_replace("`", "", $fullNameCol) . "` LIKE ?";
        }
        if ($emailCol) {
            $searchFields[] = "`" . str_replace("`", "", $emailCol) . "` LIKE ?";
        }
        if ($phoneCol) {
            $searchFields[] = "`" . str_replace("`", "", $phoneCol) . "` LIKE ?";
        }

        if (!empty($searchFields)) {
            $sql = "SELECT {$selectList} FROM `users` WHERE (" . implode(" OR ", $searchFields) . ")" . $orderBySql;
            $stmt = mysqli_prepare($db, $sql);
            if ($stmt) {
                $types = str_repeat("s", count($searchFields));
                $params = array_fill(0, count($searchFields), $searchLike);
                mysqli_stmt_bind_param($stmt, $types, ...$params);
                if (mysqli_stmt_execute($stmt)) {
                    $res = mysqli_stmt_get_result($stmt);
                    if ($res) {
                        while ($row = mysqli_fetch_assoc($res)) {
                            $customers[] = $row;
                        }
                        mysqli_free_result($res);
                    }
                } else {
                    $queryError = "Unable to search customer records right now.";
                }
                mysqli_stmt_close($stmt);
            } else {
                $queryError = "Unable to prepare customer search query.";
            }
        }
    } else {
        $sql = "SELECT {$selectList} FROM `users`" . $orderBySql;
        $res = mysqli_query($db, $sql);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $customers[] = $row;
            }
            mysqli_free_result($res);
        } else {
            $queryError = "Unable to load customer records from the database.";
        }
    }
} else {
    $queryError = "The users table could not be found in the connected database.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Customers - Aranoz Admin</title>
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
            max-width: 1320px;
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

        .customer-summary-pill {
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
            padding: 22px 24px;
        }

        .data-card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            background-color: var(--aranoz-sage);
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 16px;
        }

        .data-card-header i {
            color: var(--aranoz-primary);
            font-size: 0.95rem;
        }

        .data-card-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0;
        }

        .data-card-meta {
            margin-left: auto;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--aranoz-forest);
        }

        .customer-search-bar {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }

        .customer-search-input {
            flex: 1 1 260px;
            min-height: 42px;
            border-radius: 10px;
            border: 1px solid var(--aranoz-border);
            padding: 9px 12px;
            font-size: 0.88rem;
            color: var(--aranoz-text);
            background-color: var(--aranoz-bg);
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .customer-search-input:focus {
            outline: none;
            background-color: var(--aranoz-white);
            border-color: var(--aranoz-primary);
            box-shadow: 0 0 0 3px rgba(40, 92, 58, 0.12);
        }

        .aranoz-table {
            width: 100%;
            min-width: 680px;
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
            border-top: 1px solid var(--aranoz-border);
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

        .aranoz-table tbody tr:hover td {
            background-color: rgba(230, 238, 226, 0.32);
        }

        .customer-id-badge {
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

        .empty-customers-box {
            text-align: center;
            padding: 40px 20px;
            border: 1px dashed var(--aranoz-border);
            border-radius: 12px;
            background-color: var(--aranoz-bg);
        }

        .empty-customers-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 10px;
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
                    <div class="sidebar-admin-name"><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="sidebar-admin-role">Administrator</div>
                </div>
            </div>
            <a href="logout.php" class="sidebar-logout-link">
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

            <div class="admin-user-pill">
                <i class="fa-solid fa-leaf"></i>
                <span><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </header>

        <main class="dashboard-content">
            <div class="inventory-header-card">
                <div>
                    <h2 class="inventory-header-title">All Customers</h2>
                    <p class="inventory-header-subtitle">View registered customer accounts from your store database.</p>
                </div>
                <div class="customer-summary-pill">
                    <i class="fa-solid fa-users"></i>
                    <span>Total Registered Customers: <?php echo (int)$totalCustomers; ?></span>
                </div>
            </div>

            <?php if ($queryError !== ''): ?>
                <div class="alert alert-danger fw-semibold rounded-3 mb-3" role="alert">
                    <?php echo htmlspecialchars($queryError, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="data-card">
                <div class="data-card-header">
                    <i class="fa-solid fa-address-book"></i>
                    <h3 class="data-card-title">Registered Customers</h3>
                    <span class="data-card-meta">Showing <?php echo count($customers); ?> of <?php echo (int)$totalCustomers; ?></span>
                </div>

                <form method="GET" action="customers.php" class="customer-search-bar">
                    <input
                        type="text"
                        name="search"
                        class="customer-search-input"
                        placeholder="Search by customer ID, name, email, or contact..."
                        value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>"
                    >
                    <button type="submit" class="btn-aranoz-primary">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Search</span>
                    </button>
                    <?php if ($searchQuery !== ''): ?>
                        <a href="customers.php" class="btn-aranoz-secondary">
                            <i class="fa-solid fa-rotate-left"></i>
                            <span>Reset</span>
                        </a>
                    <?php endif; ?>
                </form>

                <?php if (!empty($customers)): ?>
                    <div class="table-responsive">
                        <table class="table aranoz-table">
                            <thead>
                                <tr>
                                    <?php if ($idCol): ?>
                                        <th scope="col">Customer ID</th>
                                    <?php endif; ?>
                                    <?php if ($firstNameCol || $lastNameCol || $fullNameCol): ?>
                                        <th scope="col">Customer Name</th>
                                    <?php endif; ?>
                                    <?php if ($emailCol): ?>
                                        <th scope="col">Email</th>
                                    <?php endif; ?>
                                    <?php if ($phoneCol): ?>
                                        <th scope="col">Contact Number</th>
                                    <?php endif; ?>
                                    <?php if ($createdAtCol): ?>
                                        <th scope="col">Registration Date</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $customer): ?>
                                    <?php
                                    $displayName = '';
                                    if ($firstNameCol || $lastNameCol) {
                                        $fn = $firstNameCol ? trim((string)($customer[$firstNameCol] ?? '')) : '';
                                        $ln = $lastNameCol ? trim((string)($customer[$lastNameCol] ?? '')) : '';
                                        $displayName = trim($fn . ' ' . $ln);
                                    }
                                    if ($displayName === '' && $fullNameCol) {
                                        $displayName = trim((string)($customer[$fullNameCol] ?? ''));
                                    }
                                    ?>
                                    <tr>
                                        <?php if ($idCol): ?>
                                            <td><span class="customer-id-badge">#<?php echo htmlspecialchars((string)($customer[$idCol] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td>
                                        <?php endif; ?>
                                        <?php if ($firstNameCol || $lastNameCol || $fullNameCol): ?>
                                            <td><?php echo htmlspecialchars($displayName !== '' ? $displayName : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php endif; ?>
                                        <?php if ($emailCol): ?>
                                            <td><?php echo htmlspecialchars((string)($customer[$emailCol] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php endif; ?>
                                        <?php if ($phoneCol): ?>
                                            <td><?php echo htmlspecialchars((string)($customer[$phoneCol] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php endif; ?>
                                        <?php if ($createdAtCol): ?>
                                            <td><?php echo htmlspecialchars((string)($customer[$createdAtCol] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-customers-box">
                        <div class="empty-customers-icon"><i class="fa-solid fa-user-slash"></i></div>
                        <h4 class="fw-bold mb-1">No Customers Found</h4>
                        <p class="text-muted mb-3">
                            <?php if ($searchQuery !== ''): ?>
                                No registered customers matched "<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>".
                            <?php else: ?>
                                There are no registered customer records in the database yet.
                            <?php endif; ?>
                        </p>
                        <?php if ($searchQuery !== ''): ?>
                            <a href="customers.php" class="btn-aranoz-secondary">Clear Search</a>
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