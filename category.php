<?php
require 'includes/conn.php';
require 'includes/is_added_to_cart.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require './includes/head.php';

// Category ID to name mapping aligned with `products.category` (1001-1010) + `categories` table
$cat_names = [
    1001 => 'Flowering Indoor Plants',
    1002 => 'Colourful Foliage Plants',
    1003 => 'Low-Light Indoor Plants',
    1004 => 'Air-Purifying Plants',
    1005 => 'Trailing Indoor Plants',
    1006 => 'Small Indoor Plants',
    1007 => 'Large Indoor Plants',
    1008 => 'Succulents & Cacti',
    1009 => 'Moisture-Loving Plants',
    1010 => 'Air Plants',
];

$cat_db_q = mysqli_query($con, "SELECT `id`, `title` FROM `categories` ORDER BY `id` ASC");
if ($cat_db_q) {
    while ($cRow = mysqli_fetch_assoc($cat_db_q)) {
        $cid = (int)$cRow['id'];
        if ($cid > 0 && trim((string)$cRow['title']) !== '') {
            $cat_names[$cid] = trim((string)$cRow['title']);
        }
    }
}

// Filters
$filter_cat    = isset($_GET['cat'])    ? (int)$_GET['cat']    : 0;
$filter_search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$sort_by       = isset($_GET['sort'])   ? (string)$_GET['sort']        : 'default';

$allowed_sorts = [
    'default'    => 'ORDER BY `id` ASC',
    'price_asc'  => 'ORDER BY `price` ASC, `id` ASC',
    'price_desc' => 'ORDER BY `price` DESC, `id` ASC',
    'name_asc'   => 'ORDER BY `title` ASC, `id` ASC',
];
$order_sql = $allowed_sorts[$sort_by] ?? $allowed_sorts['default'];
if (!isset($allowed_sorts[$sort_by])) {
    $sort_by = 'default';
}

// Build query using prepared statement when filters are active
$where_parts = [];
$bind_types  = '';
$bind_params = [];

if ($filter_cat > 0) {
    $where_parts[] = "`category` = ?";
    $bind_types   .= 'i';
    $bind_params[] = $filter_cat;
}
if ($filter_search !== '') {
    $where_parts[] = "(`title` LIKE ? OR `desc` LIKE ?)";
    $bind_types   .= 'ss';
    $like_term     = '%' . $filter_search . '%';
    $bind_params[] = $like_term;
    $bind_params[] = $like_term;
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';
$query     = "SELECT * FROM `products` $where_sql $order_sql";

$products_list = [];
if (!empty($bind_params)) {
    $stmt = mysqli_prepare($con, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $bind_types, ...$bind_params);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $products_list[] = $r;
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $result = mysqli_query($con, $query);
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $products_list[] = $r;
        }
    }
}
$total = count($products_list);

// Count per category for sidebar
$cat_counts = [];
$cc_q = mysqli_query($con, "SELECT `category`, COUNT(*) AS `cnt` FROM `products` GROUP BY `category`");
if ($cc_q) {
    while ($cc_r = mysqli_fetch_assoc($cc_q)) {
        $cat_counts[(int)$cc_r['category']] = (int)$cc_r['cnt'];
    }
}

$min_price = 0;
$max_price = 0;
$prange_q = mysqli_query($con, "SELECT MIN(`price`) AS `min_p`, MAX(`price`) AS `max_p` FROM `products`");
if ($prange_q && ($prange = mysqli_fetch_assoc($prange_q))) {
    $min_price = (float)($prange['min_p'] ?? 0);
    $max_price = (float)($prange['max_p'] ?? 0);
}
?>

<!-- PAGE BANNER -->
<section class="page-banner">
    <div class="container">
        <div class="page-banner-content">
            <h1><?php echo ($filter_cat > 0 && isset($cat_names[$filter_cat])) ? htmlspecialchars($cat_names[$filter_cat], ENT_QUOTES, 'UTF-8') : 'All Plants'; ?></h1>
            <nav class="breadcrumb-nav" aria-label="breadcrumb">
                <a href="index.php">Home</a>
                <span>›</span>
                <?php if ($filter_cat > 0): ?>
                    <a href="category.php">Products</a>
                    <span>›</span>
                    <span><?php echo htmlspecialchars($cat_names[$filter_cat] ?? 'Category', ENT_QUOTES, 'UTF-8'); ?></span>
                <?php else: ?>
                    <span>All Products</span>
                <?php endif; ?>
            </nav>
        </div>
    </div>
</section>

<!-- PRODUCTS SECTION -->
<section class="section-padding">
    <div class="container">
        <div class="products-layout">

            <!-- ======== SIDEBAR ======== -->
            <aside class="sidebar">
                <!-- All Categories -->
                <div class="sidebar-card">
                    <div class="sidebar-card-header">
                        <span class="sidebar-card-title"><i class="fas fa-leaf" style="margin-right:6px;"></i>Categories</span>
                    </div>
                    <div class="sidebar-card-body">
                        <ul class="sidebar-category-list">
                            <li>
                                <a href="category.php" class="<?php echo !$filter_cat ? 'active' : ''; ?>">
                                    All Plants
                                    <span class="count"><?php echo array_sum($cat_counts); ?></span>
                                </a>
                            </li>
                            <?php foreach ($cat_names as $cid => $cname): ?>
                            <li>
                                <a href="category.php?cat=<?php echo (int)$cid; ?><?php echo $sort_by !== 'default' ? '&sort=' . urlencode($sort_by) : ''; ?>"
                                   class="<?php echo $filter_cat === (int)$cid ? 'active' : ''; ?>">
                                    <?php echo htmlspecialchars($cname, ENT_QUOTES, 'UTF-8'); ?>
                                    <span class="count"><?php echo (int)($cat_counts[(int)$cid] ?? 0); ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- Price Range Info -->
                <div class="sidebar-card">
                    <div class="sidebar-card-header">
                        <span class="sidebar-card-title"><i class="fas fa-tag" style="margin-right:6px;"></i>Price Range</span>
                    </div>
                    <div class="sidebar-card-body">
                        <p style="font-size:13.5px;color:var(--text-secondary);margin-bottom:12px;">
                            Prices range from <strong>₹<?php echo number_format($min_price); ?></strong>
                            to <strong>₹<?php echo number_format($max_price); ?></strong>
                        </p>
                        <a href="category.php?<?php echo $filter_cat ? 'cat=' . $filter_cat . '&' : ''; ?>sort=price_asc"
                           class="<?php echo $sort_by === 'price_asc' ? 'btn-primary-aranoz btn-sm' : 'btn-outline-aranoz btn-sm'; ?>"
                           style="width:100%;justify-content:center;margin-bottom:8px;">
                            ↑ Price: Low to High
                        </a>
                        <a href="category.php?<?php echo $filter_cat ? 'cat=' . $filter_cat . '&' : ''; ?>sort=price_desc"
                           class="<?php echo $sort_by === 'price_desc' ? 'btn-primary-aranoz btn-sm' : 'btn-outline-aranoz btn-sm'; ?>"
                           style="width:100%;justify-content:center;">
                            ↓ Price: High to Low
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="sidebar-card">
                    <div class="sidebar-card-header">
                        <span class="sidebar-card-title"><i class="fas fa-bolt" style="margin-right:6px;"></i>Quick Links</span>
                    </div>
                    <div class="sidebar-card-body">
                        <ul class="sidebar-category-list">
                            <li><a href="cart.php"><i class="fas fa-shopping-cart" style="margin-right:6px;color:var(--primary);font-size:12px;"></i> My Cart</a></li>
                            <li><a href="allorders.php"><i class="fas fa-box" style="margin-right:6px;color:var(--primary);font-size:12px;"></i> My Orders</a></li>
                            <li><a href="contact.php"><i class="fas fa-envelope" style="margin-right:6px;color:var(--primary);font-size:12px;"></i> Contact Us</a></li>
                        </ul>
                    </div>
                </div>
            </aside>

            <!-- ======== MAIN CONTENT ======== -->
            <main>
                <!-- Toolbar -->
                <div class="product-toolbar">
                    <div class="product-count-label">
                        Showing <strong><?php echo $total; ?></strong> plant<?php echo $total !== 1 ? 's' : ''; ?>
                        <?php if ($filter_cat > 0 && isset($cat_names[$filter_cat])): ?>
                            in <strong><?php echo htmlspecialchars($cat_names[$filter_cat], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <?php endif; ?>
                        <?php if ($filter_search !== ''): ?>
                            for "<strong><?php echo htmlspecialchars($filter_search, ENT_QUOTES, 'UTF-8'); ?></strong>"
                        <?php endif; ?>
                    </div>
                    <div class="toolbar-right">
                        <!-- Search -->
                        <form method="get" action="category.php">
                            <?php if ($filter_cat > 0): ?>
                                <input type="hidden" name="cat" value="<?php echo $filter_cat; ?>" />
                            <?php endif; ?>
                            <?php if ($sort_by !== 'default'): ?>
                                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_by, ENT_QUOTES, 'UTF-8'); ?>" />
                            <?php endif; ?>
                            <div class="toolbar-search">
                                <input type="text" name="search"
                                       value="<?php echo htmlspecialchars($filter_search, ENT_QUOTES, 'UTF-8'); ?>"
                                       placeholder="Search plants..."
                                       aria-label="Search plants" />
                                <button type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
                            </div>
                        </form>
                        <!-- Sort -->
                        <form method="get" action="category.php" id="sortForm">
                            <?php if ($filter_cat > 0): ?>
                                <input type="hidden" name="cat" value="<?php echo $filter_cat; ?>" />
                            <?php endif; ?>
                            <?php if ($filter_search !== ''): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($filter_search, ENT_QUOTES, 'UTF-8'); ?>" />
                            <?php endif; ?>
                            <select name="sort" class="toolbar-select" onchange="document.getElementById('sortForm').submit()" aria-label="Sort products">
                                <option value="default" <?php echo $sort_by === 'default' ? 'selected' : ''; ?>>Sort: Default</option>
                                <option value="name_asc"   <?php echo $sort_by === 'name_asc'   ? 'selected' : ''; ?>>Name: A–Z</option>
                                <option value="price_asc"  <?php echo $sort_by === 'price_asc'  ? 'selected' : ''; ?>>Price: Low–High</option>
                                <option value="price_desc" <?php echo $sort_by === 'price_desc' ? 'selected' : ''; ?>>Price: High–Low</option>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- Product Grid or Empty State -->
                <?php if ($total === 0): ?>
                    <div class="empty-cart" style="border:1px solid var(--border-light);border-radius:var(--radius-md);background:var(--white);">
                        <div class="empty-icon">🔍</div>
                        <h3>No Plants Found</h3>
                        <p>We couldn't find any plants matching your search. Try different keywords or browse all plants.</p>
                        <a href="category.php" class="btn-primary-aranoz">Browse All Plants</a>
                    </div>
                <?php else: ?>
                    <div class="product-grid" id="productGrid">
                        <?php foreach ($products_list as $row):
                            $cat_label = $cat_names[(int)$row['category']] ?? 'Plant';
                            $in_cart   = check_if_added_to_cart($row['id']);
                            $img       = htmlspecialchars((string)$row['image'], ENT_QUOTES, 'UTF-8');
                            $title     = htmlspecialchars((string)$row['title'], ENT_QUOTES, 'UTF-8');
                            $price     = number_format((float)$row['price']);
                            $pid       = (int)$row['id'];
                            $stock_qty = (int)$row['qty'];
                        ?>
                        <div class="product-card">
                            <div class="product-card-image-wrap">
                                <img src="img/product/<?php echo $img; ?>"
                                     alt="<?php echo $title; ?> – Buy at Aranoz"
                                     loading="lazy" />
                                <div class="product-actions-hover">
                                    <a href="single-product.php?id=<?php echo $pid; ?>"
                                       class="product-action-icon" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="product-card-body">
                                <div class="product-category-label"><?php echo htmlspecialchars($cat_label, ENT_QUOTES, 'UTF-8'); ?></div>
                                <h3 class="product-card-title">
                                    <a href="single-product.php?id=<?php echo $pid; ?>"><?php echo $title; ?></a>
                                </h3>
                                <div class="product-price-row">
                                    <span class="product-price">₹<?php echo $price; ?></span>
                                    <?php if ($stock_qty <= 5 && $stock_qty > 0): ?>
                                        <span style="font-size:11px;color:#e53935;font-weight:600;margin-left:auto;">
                                            Only <?php echo $stock_qty; ?> left!
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="product-card-actions">
                                    <?php if ($stock_qty > 0): ?>
                                        <?php if (!$in_cart): ?>
                                            <a href="scripts/cart_add.php?id=<?php echo $pid; ?>&qty=1"
                                               class="btn-add-cart">
                                                <i class="fas fa-shopping-cart"></i> Add to Cart
                                            </a>
                                        <?php else: ?>
                                            <a href="cart.php" class="btn-add-cart in-cart">
                                                <i class="fas fa-check"></i> In Cart
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="btn-add-cart" style="background:#f5f5f5;color:#999;cursor:not-allowed;">
                                            Out of Stock
                                        </span>
                                    <?php endif; ?>
                                    <a href="single-product.php?id=<?php echo $pid; ?>"
                                       class="btn-view-detail" title="View Details">
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>

        </div>
    </div>
</section>

<?php require './includes/footer.php'; ?>
<?php require './includes/scripts.php'; ?>
<script src="js/price_rangs.js"></script>
</body>
</html>
<?php if ((int)$row['qty'] > 0): ?>
    <form action="scripts/cart_add.php" method="POST" class="d-inline">
        <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
        <input type="hidden" name="qty" value="1">
        <button type="submit" class="btn btn-success btn-sm">Add to Cart</button>
    </form>
<?php else: ?>
    <button type="button" class="btn btn-secondary btn-sm" disabled>Out of Stock</button>
<?php endif; ?>