<?php
require './includes/conn.php';
require './includes/is_added_to_cart.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Category mapping aligned with `products.category` (1001-1010) + `categories` table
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

// Get product ID from URL
$pid = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($pid <= 0) {
    header('Location: category.php');
    exit();
}

// Fetch product from DB using prepared statement
$product = null;
$pStmt = mysqli_prepare($con, "SELECT * FROM `products` WHERE `id` = ? LIMIT 1");
if ($pStmt) {
    mysqli_stmt_bind_param($pStmt, "i", $pid);
    mysqli_stmt_execute($pStmt);
    $pRes = mysqli_stmt_get_result($pStmt);
    if ($pRes) {
        $product = mysqli_fetch_assoc($pRes);
    }
    mysqli_stmt_close($pStmt);
}

if (!$product) {
    header('Location: category.php?error=notfound');
    exit();
}

$title     = htmlspecialchars((string)$product['title'], ENT_QUOTES, 'UTF-8');
$price     = number_format((float)$product['price']);
$desc      = htmlspecialchars((string)$product['desc'], ENT_QUOTES, 'UTF-8');
$img       = htmlspecialchars((string)$product['image'], ENT_QUOTES, 'UTF-8');
$qty_stock = (int)$product['qty'];
$cat_id    = (int)$product['category'];
$cat_label = htmlspecialchars($cat_names[$cat_id] ?? 'Plant', ENT_QUOTES, 'UTF-8');
$in_cart   = check_if_added_to_cart($pid);

// Fetch related products (same category, different id)
$related_list = [];
$relStmt = mysqli_prepare($con, "SELECT * FROM `products` WHERE `category` = ? AND `id` != ? LIMIT 4");
if ($relStmt) {
    mysqli_stmt_bind_param($relStmt, "ii", $cat_id, $pid);
    mysqli_stmt_execute($relStmt);
    $relRes = mysqli_stmt_get_result($relStmt);
    if ($relRes) {
        while ($relRow = mysqli_fetch_assoc($relRes)) {
            $related_list[] = $relRow;
        }
    }
    mysqli_stmt_close($relStmt);
}

require './includes/head.php';
?>

<!-- PAGE BANNER -->
<section class="page-banner">
    <div class="container">
        <div class="page-banner-content">
            <h1><?php echo $title; ?></h1>
            <nav class="breadcrumb-nav" aria-label="breadcrumb">
                <a href="index.php">Home</a>
                <span>›</span>
                <a href="category.php">Products</a>
                <span>›</span>
                <a href="category.php?cat=<?php echo $cat_id; ?>"><?php echo $cat_label; ?></a>
                <span>›</span>
                <span><?php echo $title; ?></span>
            </nav>
        </div>
    </div>
</section>

<!-- PRODUCT DETAIL -->
<section class="product-detail-wrap">
    <div class="container">
        <div class="row">
            <!-- Product Image -->
            <div class="col-lg-6">
                <div class="product-gallery-main">
                    <img src="img/product/<?php echo $img; ?>"
                         alt="<?php echo $title; ?> – Buy at Aranoz"
                         id="mainProductImg"
                         loading="eager" />
                </div>
                <!-- Thumbnail strip (single image shown as repeat for visual) -->
                <div style="display:flex;gap:10px;margin-top:12px;">
                    <?php for ($t = 0; $t < 3; $t++): ?>
                    <div style="width:80px;height:80px;background:var(--bg);border-radius:var(--radius-sm);
                                border:2px solid <?php echo $t===0 ? 'var(--primary)' : 'var(--border-light)'; ?>;
                                overflow:hidden;cursor:pointer;padding:4px;">
                        <img src="img/product/<?php echo $img; ?>" alt="<?php echo $title; ?>"
                             style="width:100%;height:100%;object-fit:contain;" />
                    </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Product Info -->
            <div class="col-lg-6">
                <div class="product-info">
                    <div class="product-info-category">
                        <i class="fas fa-leaf"></i> <?php echo $cat_label; ?>
                    </div>
                    <h1 class="product-info-title"><?php echo $title; ?></h1>
                    <div class="product-info-price">₹<?php echo $price; ?></div>

                    <p class="product-info-desc"><?php echo $desc; ?></p>

                    <!-- Product Meta -->
                    <div class="product-meta">
                        <div class="product-meta-row">
                            <span class="product-meta-label">Category:</span>
                            <span class="product-meta-value">
                                <a href="category.php?cat=<?php echo $cat_id; ?>"
                                   style="color:var(--primary);"><?php echo $cat_label; ?></a>
                            </span>
                        </div>
                        <div class="product-meta-row">
                            <span class="product-meta-label">Availability:</span>
                            <span class="product-meta-value">
                                <?php if ($qty_stock > 0): ?>
                                    <span class="stock-badge">
                                        <i class="fas fa-check-circle"></i>
                                        In Stock (<?php echo $qty_stock; ?> available)
                                    </span>
                                <?php else: ?>
                                    <span class="stock-badge out">
                                        <i class="fas fa-times-circle"></i> Out of Stock
                                    </span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="product-meta-row">
                            <span class="product-meta-label">Delivery:</span>
                            <span class="product-meta-value">
                                Free above ₹499 &nbsp;|&nbsp; ₹49/item below
                            </span>
                        </div>
                    </div>

                    <!-- Quantity + Cart Actions -->
                    <?php if ($qty_stock > 0): ?>
                    <div class="product-add-actions">
                        <?php if (!$in_cart): ?>
                            <div class="qty-selector">
                                <button type="button" class="qty-btn" id="qtyMinus" aria-label="Decrease quantity">−</button>
                                <input class="qty-input" type="number" id="qtyVal" value="1" min="1" max="<?php echo $qty_stock; ?>" readonly />
                                <button type="button" class="qty-btn" id="qtyPlus" aria-label="Increase quantity">+</button>
                            </div>
                            <a href="scripts/cart_add.php?id=<?php echo $pid; ?>&qty=1"
                               class="btn-primary-aranoz" id="addToCartBtn">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </a>
                        <?php else: ?>
                            <a href="cart.php" class="btn-primary-aranoz" style="background:var(--sage);color:var(--primary);border-color:var(--sage);">
                                <i class="fas fa-check"></i> In Cart – View Cart
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                        <div class="stock-badge out" style="font-size:15px;padding:10px 20px;">
                            <i class="fas fa-times-circle"></i> Out of Stock
                        </div>
                    <?php endif; ?>

                    <!-- Trust Badges -->
                    <div style="display:flex;gap:16px;margin-top:28px;padding-top:24px;border-top:1px solid var(--border-light);flex-wrap:wrap;">
                        <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);">
                            <i class="fas fa-leaf" style="color:var(--primary);font-size:16px;"></i>
                            100% Fresh
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);">
                            <i class="fas fa-box" style="color:var(--primary);font-size:16px;"></i>
                            Safe Packaging
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);">
                            <i class="fas fa-undo" style="color:var(--primary);font-size:16px;"></i>
                            Easy Returns
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);">
                            <i class="fas fa-shield-alt" style="color:var(--primary);font-size:16px;"></i>
                            Secure Payment
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PRODUCT TABS (Description) -->
<section class="product-tabs-section">
    <div class="container">
        <ul class="nav product-tabs mb-0" id="productTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="desc-tab" data-toggle="tab"
                        data-target="#descTab" type="button" role="tab">
                    Description
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="care-tab" data-toggle="tab"
                        data-target="#careTab" type="button" role="tab">
                    Care Tips
                </button>
            </li>
        </ul>
        <div class="tab-content">
            <div class="product-tab-content tab-pane fade show active" id="descTab" role="tabpanel">
                <p><?php echo $desc; ?></p>
            </div>
            <div class="product-tab-content tab-pane fade" id="careTab" role="tabpanel">
                <div class="row">
                    <div class="col-md-6">
                        <h5 style="color:var(--primary);margin-bottom:16px;">
                            <i class="fas fa-sun"></i> Light Requirements
                        </h5>
                        <p>Most indoor plants prefer bright, indirect sunlight. Avoid placing them in direct harsh afternoon sun which can scorch the leaves.</p>
                    </div>
                    <div class="col-md-6">
                        <h5 style="color:var(--primary);margin-bottom:16px;">
                            <i class="fas fa-tint"></i> Watering
                        </h5>
                        <p>Water when the top inch of soil feels dry. Overwatering is the most common cause of indoor plant problems. Ensure good drainage.</p>
                    </div>
                    <div class="col-md-6 mt-3">
                        <h5 style="color:var(--primary);margin-bottom:16px;">
                            <i class="fas fa-thermometer-half"></i> Temperature
                        </h5>
                        <p>Keep plants in temperatures between 15°C and 28°C. Avoid placing near air conditioners or cold draughts.</p>
                    </div>
                    <div class="col-md-6 mt-3">
                        <h5 style="color:var(--primary);margin-bottom:16px;">
                            <i class="fas fa-seedling"></i> Fertilising
                        </h5>
                        <p>Feed with a balanced liquid fertiliser once a month during the growing season (spring and summer). Reduce in winter.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- RELATED PRODUCTS -->
<?php if (!empty($related_list)): ?>
<section class="section-padding">
    <div class="container">
        <div class="section-header center">
            <span class="section-tag">More Like This</span>
            <h2 class="section-title">Related <span>Plants</span></h2>
        </div>
        <div class="product-grid">
            <?php foreach ($related_list as $rel):
                $r_in_cart = check_if_added_to_cart($rel['id']);
                $r_cat     = htmlspecialchars($cat_names[(int)$rel['category']] ?? 'Plant', ENT_QUOTES, 'UTF-8');
                $r_title   = htmlspecialchars((string)$rel['title'], ENT_QUOTES, 'UTF-8');
                $r_img     = htmlspecialchars((string)$rel['image'], ENT_QUOTES, 'UTF-8');
                $r_id      = (int)$rel['id'];
            ?>
            <div class="product-card">
                <div class="product-card-image-wrap">
                    <img src="img/product/<?php echo $r_img; ?>"
                         alt="<?php echo $r_title; ?>"
                         loading="lazy" />
                    <div class="product-actions-hover">
                        <a href="single-product.php?id=<?php echo $r_id; ?>"
                           class="product-action-icon" title="View Details">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                </div>
                <div class="product-card-body">
                    <div class="product-category-label"><?php echo $r_cat; ?></div>
                    <h3 class="product-card-title">
                        <a href="single-product.php?id=<?php echo $r_id; ?>">
                            <?php echo $r_title; ?>
                        </a>
                    </h3>
                    <div class="product-price-row">
                        <span class="product-price">₹<?php echo number_format((float)$rel['price']); ?></span>
                    </div>
                    <div class="product-card-actions">
                        <?php if (!$r_in_cart): ?>
                            <a href="scripts/cart_add.php?id=<?php echo $r_id; ?>&qty=1"
                               class="btn-add-cart">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </a>
                        <?php else: ?>
                            <a href="cart.php" class="btn-add-cart in-cart">
                                <i class="fas fa-check"></i> In Cart
                            </a>
                        <?php endif; ?>
                        <a href="single-product.php?id=<?php echo $r_id; ?>"
                           class="btn-view-detail">
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require './includes/footer.php'; ?>
<?php require './includes/scripts.php'; ?>
<script src="js/lightslider.min.js"></script>
<script>
// Quantity selector
var maxQty   = <?php echo $qty_stock; ?>;
var qtyVal   = document.getElementById('qtyVal');
var qtyMinus = document.getElementById('qtyMinus');
var qtyPlus  = document.getElementById('qtyPlus');
var addBtn   = document.getElementById('addToCartBtn');

function syncCartLink() {
    if (!qtyVal || !addBtn) return;
    var qty = parseInt(qtyVal.value, 10) || 1;
    if (qty < 1) qty = 1;
    if (maxQty > 0 && qty > maxQty) qty = maxQty;
    qtyVal.value = qty;
    addBtn.href = 'scripts/cart_add.php?id=<?php echo $pid; ?>&qty=' + qty;
}

if (qtyMinus && qtyPlus && qtyVal) {
    qtyMinus.addEventListener('click', function() {
        var val = parseInt(qtyVal.value, 10) || 1;
        if (val > 1) qtyVal.value = val - 1;
        syncCartLink();
    });
    qtyPlus.addEventListener('click', function() {
        var val = parseInt(qtyVal.value, 10) || 1;
        if (val < maxQty) qtyVal.value = val + 1;
        syncCartLink();
    });
    qtyVal.addEventListener('change', syncCartLink);
}
</script>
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