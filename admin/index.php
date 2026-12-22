<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

require 'includes/conn.php';

if (!isset($_SESSION['admin_email']) || trim((string)$_SESSION['admin_email']) === '') {
    header('Location: login.php');
    exit();
}

$mail = (string)$_SESSION['admin_email'];
$name = '';

$stmt = mysqli_prepare($conn, 'SELECT `name` FROM `admin` WHERE `email` = ? LIMIT 1');
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $mail);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result && ($row = mysqli_fetch_assoc($result))) {
        $name = (string)($row['name'] ?? '');
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Aranoz Plant E-Commerce</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <?php
    if (file_exists("includes/header.php")) {
        require_once "includes/header.php";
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

        .dashboard-content {
            padding: 24px 28px 36px;
            max-width: 1440px;
            width: 100%;
            margin: 0 auto;
        }

        .welcome-card {
            background: linear-gradient(120deg, var(--aranoz-white) 0%, var(--aranoz-sage) 100%);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            padding: 24px 28px;
            margin-bottom: 24px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .welcome-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: var(--aranoz-white);
            color: var(--aranoz-primary);
            border: 1px solid var(--aranoz-border);
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .welcome-title {
            font-size: 1.55rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0 0 6px;
        }

        .welcome-greeting {
            font-size: 1rem;
            font-weight: 500;
            color: var(--aranoz-text);
            margin: 0;
        }

        .welcome-greeting span {
            color: var(--aranoz-primary);
            font-weight: 700;
        }

        .welcome-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-aranoz-primary {
            background-color: var(--aranoz-primary);
            color: var(--aranoz-white);
            border: 1px solid var(--aranoz-primary);
            border-radius: 10px;
            padding: 10px 18px;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-aranoz-primary:hover {
            background-color: var(--aranoz-forest);
            border-color: var(--aranoz-forest);
            color: var(--aranoz-white);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(24, 61, 43, 0.16);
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
            flex-wrap: wrap;
            background-color: var(--aranoz-white);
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

        .data-card-subtitle {
            font-size: 0.82rem;
            color: var(--aranoz-muted);
            margin: 2px 0 0;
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
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 14px 20px;
            border-bottom: 1px solid var(--aranoz-border);
            white-space: nowrap;
        }

        .aranoz-table tbody td,
        .aranoz-table tbody th {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid var(--aranoz-border);
            font-size: 0.9rem;
            font-weight: 400;
        }

        .aranoz-table tbody tr:last-child td,
        .aranoz-table tbody tr:last-child th {
            border-bottom: none;
        }

        .aranoz-table tbody tr {
            transition: background-color 0.18s ease;
        }

        .aranoz-table tbody tr:hover {
            background-color: rgba(230, 238, 226, 0.35);
        }

        .admin-id-badge {
            display: inline-block;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            font-weight: 600;
            font-size: 0.82rem;
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid var(--aranoz-border);
        }

        .admin-name-cell {
            font-weight: 600;
            color: var(--aranoz-text);
        }

        .btn-aranoz-delete {
            background-color: var(--aranoz-accent);
            border: 1px solid var(--aranoz-accent);
            color: var(--aranoz-white);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 7px 14px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
            white-space: nowrap;
        }

        .btn-aranoz-delete:hover {
            background-color: #d67634;
            border-color: #d67634;
            color: var(--aranoz-white);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(233, 138, 72, 0.25);
        }

        .empty-state-box {
            padding: 36px 20px;
            text-align: center;
            color: var(--aranoz-muted);
        }

        @media (max-width: 1024px) {
            .admin-topbar {
                padding: 14px 20px;
            }

            .dashboard-content {
                padding: 20px 20px 32px;
            }
        }

        @media (max-width: 991.98px) {
            .allContainer {
                margin-left: 0;
                width: 100%;
            }

            .mobile-menu-btn {
                display: inline-flex;
            }
        }

        @media (max-width: 768px) {
            .welcome-card {
                padding: 20px;
            }

            .welcome-title {
                font-size: 1.3rem;
            }

            .data-card-header {
                padding: 16px 18px;
            }

            .aranoz-table thead th,
            .aranoz-table tbody td,
            .aranoz-table tbody th {
                padding: 12px 14px;
                font-size: 0.85rem;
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

            .welcome-card {
                padding: 16px;
                border-radius: 12px;
            }

            .welcome-title {
                font-size: 1.15rem;
            }

            .btn-aranoz-primary {
                width: 100%;
                justify-content: center;
            }

            .data-card {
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

                <nav class="sidebar-nav">
                    <ul class="sidebar-menu">
                        <li>
                            <a href="index.php" class="sidebar-link active">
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

        <div class="allContainer">
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" onclick="toggleAdminSidebar(true)" aria-label="Open navigation">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="page-title-wrap">
                        <h1 class="page-title">Admin Dashboard</h1>
                        <ol class="aranoz-breadcrumb">
                            <li><a href="index.php"><i class="fa-solid fa-house me-1"></i>Aranoz Admin</a></li>
                            <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                            <li aria-current="page">Dashboard</li>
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

            <main class="dashboard-content">
                <section class="welcome-card">
                    <div>
                        <div class="welcome-badge">
                            <i class="fa-solid fa-spa"></i>
                            <span>Aranoz Plant Store Management</span>
                        </div>
                        <h2 class="welcome-title">Welcome to Admin Panel</h2>
                        <p class="welcome-greeting">Hi, <span><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></span></p>
                    </div>
                    <div class="welcome-actions">
                        <a href="addproduct.php" class="btn-aranoz-primary">
                            <i class="fa-solid fa-plus"></i>
                            <span>Add New Plant</span>
                        </a>
                    </div>
                </section>

                <section class="data-card">
                    <div class="data-card-header">
                        <div>
                            <h3 class="data-card-title">
                                <i class="fa-solid fa-user-shield"></i>
                                <span>Registered Administrators</span>
                            </h3>
                            <p class="data-card-subtitle">Manage administrator accounts from the database</p>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table aranoz-table">
                            <thead>
                                <tr>
                                    <th scope="col">Admin Id</th>
                                    <th scope="col">Name</th>
                                    <th scope="col">Contact Number</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php require "includes/conn.php" ?>
                                <?php
                                $query = 'SELECT * FROM `admin`';

                                $result = mysqli_query($conn, $query);

                                if ($result && mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_array($result)) {
                                        $adminId = htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8');
                                        $adminName = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
                                        $adminMobile = htmlspecialchars($row['mobile'], ENT_QUOTES, 'UTF-8');
                                        $adminEmail = htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8');

                                        echo "<tr><th><span class='admin-id-badge'>#{$adminId}</span></th>";
                                        echo "<th class='admin-name-cell'>{$adminName}</th>";
                                        echo "<td>{$adminMobile}</td>";
                                        echo "<td>{$adminEmail}</td>";
                                        echo "<td>
                                                <a href='scripts/delete_script.php?id={$adminId}'><button type='button' class='btn btn-danger btn-aranoz-delete'><i class='fa-solid fa-trash-can'></i>Delete</button></a>
                                            </td></tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='5'><div class='empty-state-box'><i class='fa-solid fa-circle-info mb-2 fs-4'></i><p class='mb-0'>No administrator records found.</p></div></td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>