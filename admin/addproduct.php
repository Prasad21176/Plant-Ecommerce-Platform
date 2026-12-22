<?php
require_once __DIR__ . "/includes/conn.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../login.php");
    exit();
}

$db = $conn ?? $con ?? null;
if (!$db) {
    die("Database connection failed.");
}

$categoryNameToId = [
    'flowering' => 1001,
    'colourful foliage' => 1002,
    'colorful foliage' => 1002,
    'low-light' => 1003,
    'low light' => 1003,
    'air-purifying' => 1004,
    'air purifying' => 1004,
    'trailing' => 1005,
    'small indoor' => 1006,
    'large indoor' => 1007,
    'succulents' => 1008,
    'moisture-loving' => 1009,
    'moisture loving' => 1009,
    'air plants' => 1010,
];

$categories = [];
$catRes = mysqli_query($db, "SELECT `id`, `title` FROM `categories` ORDER BY `id` ASC");
if ($catRes) {
    while ($row = mysqli_fetch_assoc($catRes)) {
        $categories[] = $row;
    }
    mysqli_free_result($catRes);
}

$adminEmail = (string)$_SESSION['admin_email'];
$adminDisplayName = 'Prasad Karvanje';

$errorKey = $_GET['error'] ?? '';
$errorMessage = '';
if ($errorKey === 'invalid_input') {
    $errorMessage = 'Please complete all required fields with valid price, stock quantity, category, and description.';
} elseif ($errorKey === 'invalid_image') {
    $errorMessage = 'Please upload a valid product image (JPG, JPEG, PNG, WEBP, or GIF) up to 5 MB.';
} elseif ($errorKey === 'upload_failed') {
    $errorMessage = 'Could not upload the image file to img/product/. Please check folder permissions and try again.';
} elseif ($errorKey === 'insert_failed') {
    $errorMessage = 'Failed to save the product to the database. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Aranoz Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <?php require_once __DIR__ . "/includes/header.php"; ?>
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
            background-color: var(--aranoz-sage);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            padding: 20px 24px;
            margin-bottom: 20px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.04);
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

        .btn-aranoz-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background-color: var(--aranoz-primary);
            color: var(--aranoz-white);
            border: 1px solid var(--aranoz-primary);
            border-radius: 10px;
            padding: 10px 18px;
            font-size: 0.88rem;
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
            gap: 8px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 0.88rem;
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
            margin-bottom: 18px;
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
            color: var(--aranoz-muted);
        }

        .add-product-block {
            padding-bottom: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--aranoz-border);
        }

        .add-product-block:last-of-type {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 4px;
        }

        .form-label {
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--aranoz-forest);
            margin-bottom: 6px;
        }

        .form-control,
        .form-select {
            min-height: 42px;
            border-radius: 10px;
            border: 1px solid var(--aranoz-border);
            padding: 9px 12px;
            font-size: 0.88rem;
            color: var(--aranoz-text);
            background-color: var(--aranoz-white);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--aranoz-primary);
            box-shadow: 0 0 0 3px rgba(40, 92, 58, 0.12);
        }

        textarea.form-control {
            min-height: 112px;
            resize: vertical;
        }

        .stock-status-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            padding: 4px 10px;
            border-radius: 999px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            font-size: 0.78rem;
            font-weight: 600;
        }

        .stock-status-tag.is-zero {
            background-color: #fde8e8;
            color: #b42318;
        }

        .image-drop-area {
            position: relative;
            border: 1.5px dashed var(--aranoz-primary);
            border-radius: 12px;
            background-color: var(--aranoz-sage);
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: background-color 0.2s ease, border-color 0.2s ease;
        }

        .image-drop-area:hover,
        .image-drop-area.dragover {
            background-color: #dce6d6;
            border-color: var(--aranoz-forest);
        }

        .image-drop-area input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .image-drop-icon {
            width: 46px;
            height: 46px;
            border-radius: 11px;
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            color: var(--aranoz-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            margin-bottom: 8px;
        }

        .image-drop-heading {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin-bottom: 3px;
        }

        .image-drop-helper {
            font-size: 0.78rem;
            color: var(--aranoz-muted);
            margin: 0;
        }

        .image-preview-box {
            border: 1px solid var(--aranoz-border);
            border-radius: 12px;
            background-color: var(--aranoz-white);
            padding: 14px;
            min-height: 168px;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .image-preview-img {
            max-height: 128px;
            max-width: 100%;
            object-fit: cover;
            border-radius: 9px;
            display: none;
        }

        .image-preview-empty {
            color: var(--aranoz-muted);
            font-size: 0.8rem;
        }

        .image-preview-empty i {
            display: block;
            font-size: 1.4rem;
            color: #93aba0;
            margin-bottom: 6px;
        }

        .add-product-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid var(--aranoz-border);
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

            .data-card-meta {
                display: none;
            }
        }

        @media (max-width: 575.98px) {
            .data-card {
                padding: 16px;
            }

            .add-product-actions {
                flex-direction: column-reverse;
                align-items: stretch;
            }

            .btn-aranoz-primary,
            .btn-aranoz-secondary {
                width: 100%;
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
                        <a href="addproduct.php" class="sidebar-link active">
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
                    <h1 class="page-title">Add Product</h1>
                    <ol class="aranoz-breadcrumb">
                        <li><a href="index.php"><i class="fa-solid fa-house me-1"></i>Admin</a></li>
                        <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                        <li><a href="products.php">Products</a></li>
                        <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                        <li aria-current="page">Add Product</li>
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
                    <h2 class="inventory-header-title">Add New Product</h2>
                    <p class="inventory-header-subtitle">Add a new plant listing to your store catalog and set stock availability.</p>
                </div>
                <a href="products.php" class="btn-aranoz-primary">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Back to All Products</span>
                </a>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 rounded-3 mb-3 fw-semibold" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <div class="data-card">
                <form id="addProductForm" action="manage/addproduct.php" method="POST" enctype="multipart/form-data" novalidate>
                    <div class="add-product-block">
                        <div class="data-card-header">
                            <i class="fa-solid fa-seedling"></i>
                            <h3 class="data-card-title">Product Information</h3>
                            <span class="data-card-meta">Plant title, category, and care details</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="title" class="form-label">Product Title <span class="text-danger">*</span></label>
                                <input type="text" id="title" name="title" class="form-control" placeholder="e.g., Monstera Deliciosa or Peace Lily" maxlength="255" required>
                            </div>

                            <div class="col-md-6">
                                <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                                <select id="category" name="category" class="form-select" required>
                                    <option value="">Select Category</option>
                                    <?php if (!empty($categories)): ?>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo (int)$cat['id']; ?>">
                                                <?php echo htmlspecialchars((string)$cat['title'], ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <?php foreach ($categoryNameToId as $label => $catId): ?>
                                            <option value="<?php echo (int)$catId; ?>">
                                                <?php echo htmlspecialchars(ucwords($label), ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="desc" class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea id="desc" name="desc" class="form-control" rows="4" placeholder="Enter sunlight needs, watering schedule, and plant description..." required></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="add-product-block">
                        <div class="data-card-header">
                            <i class="fa-solid fa-boxes-stacked"></i>
                            <h3 class="data-card-title">Pricing &amp; Inventory</h3>
                            <span class="data-card-meta">Price in INR and stock quantity</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="price" class="form-label">Price (₹) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-semibold"><i class="fa-solid fa-indian-rupee-sign text-muted"></i></span>
                                    <input type="number" id="price" name="price" class="form-control" placeholder="0" min="0" step="1" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="qty" class="form-label">Quantity / Stock <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-semibold"><i class="fa-solid fa-layer-group text-muted"></i></span>
                                    <input type="number" id="qty" name="qty" class="form-control" placeholder="0" min="0" step="1" value="10" required>
                                </div>
                                <span id="stockStatusTag" class="stock-status-tag">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span id="stockStatusText">In Stock — Available for customers</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="add-product-block">
                        <div class="data-card-header">
                            <i class="fa-solid fa-image"></i>
                            <h3 class="data-card-title">Product Image</h3>
                            <span class="data-card-meta">Uploaded to img/product/</span>
                        </div>

                        <div class="row g-3 align-items-stretch">
                            <div class="col-lg-8">
                                <div id="imageDropArea" class="image-drop-area h-100 d-flex flex-column align-items-center justify-content-center">
                                    <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,.gif" required>
                                    <div class="image-drop-icon">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                    </div>
                                    <div class="image-drop-heading">Upload Product Image</div>
                                    <p class="image-drop-helper">Drag and drop an image here or click to choose a file</p>
                                    <p class="image-drop-helper mt-1">JPG, JPEG, PNG, WEBP, GIF &bull; Max 5 MB</p>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="image-preview-box">
                                    <img id="imagePreview" src="" alt="Selected plant preview" class="image-preview-img">
                                    <div id="previewPlaceholder" class="image-preview-empty">
                                        <i class="fa-regular fa-image"></i>
                                        <span>No image selected</span>
                                    </div>
                                    <div id="selectedFileName" class="small fw-semibold text-success mt-2 text-break"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="add-product-actions">
                        <a href="products.php" class="btn-aranoz-secondary">
                            <i class="fa-solid fa-xmark"></i>
                            <span>Cancel</span>
                        </a>
                        <button type="submit" id="submitProductBtn" class="btn-aranoz-primary">
                            <i class="fa-solid fa-plus-circle"></i>
                            <span id="submitBtnLabel">Add Product</span>
                        </button>
                    </div>
                </form>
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

(function () {
    const qtyInput = document.getElementById('qty');
    const stockTag = document.getElementById('stockStatusTag');

    function updateStockTag() {
        if (!qtyInput || !stockTag) return;
        const val = parseInt(qtyInput.value, 10);
        if (isNaN(val) || val <= 0) {
            stockTag.classList.add('is-zero');
            stockTag.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i><span>Out of Stock — Disabled on storefront</span>';
        } else {
            stockTag.classList.remove('is-zero');
            stockTag.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>In Stock (' + val + ' units) — Available for customers</span>';
        }
    }

    if (qtyInput) {
        qtyInput.addEventListener('input', updateStockTag);
        updateStockTag();
    }

    const fileInput = document.getElementById('image');
    const dropArea = document.getElementById('imageDropArea');
    const previewImg = document.getElementById('imagePreview');
    const previewPlaceholder = document.getElementById('previewPlaceholder');
    const selectedFileName = document.getElementById('selectedFileName');

    function renderImagePreview(file) {
        if (!file || !file.type.startsWith('image/')) {
            if (previewImg) {
                previewImg.style.display = 'none';
                previewImg.src = '';
            }
            if (previewPlaceholder) previewPlaceholder.style.display = 'block';
            if (selectedFileName) selectedFileName.textContent = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            if (previewImg && e.target && e.target.result) {
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
            }
            if (previewPlaceholder) previewPlaceholder.style.display = 'none';
            if (selectedFileName) selectedFileName.textContent = file.name;
        };
        reader.readAsDataURL(file);
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            renderImagePreview(fileInput.files && fileInput.files[0] ? fileInput.files[0] : null);
        });
    }

    if (dropArea && fileInput) {
        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropArea.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropArea.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (eventName) {
            dropArea.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropArea.classList.remove('dragover');
            });
        });

        dropArea.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                renderImagePreview(fileInput.files[0]);
            }
        });
    }

    const form = document.getElementById('addProductForm');
    const submitBtn = document.getElementById('submitProductBtn');
    const submitBtnLabel = document.getElementById('submitBtnLabel');

    if (form && submitBtn && submitBtnLabel) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtnLabel.textContent = 'Saving Product...';
        });
    }
})();
</script>
</body>
</html>