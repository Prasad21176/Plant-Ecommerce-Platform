<?php
// Log all PHP errors privately; never expose warnings/notices on the public storefront
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require './includes/conn.php';
require './includes/is_added_to_cart.php';
require './includes/head.php';

$cat_names = [
    1001 => 'Flowering',
    1002 => 'Colourful Foliage',
    1003 => 'Low-Light',
    1004 => 'Air-Purifying',
    1005 => 'Trailing',
    1006 => 'Small Indoor',
    1007 => 'Large Indoor',
    1008 => 'Succulents',
    1009 => 'Moisture-Loving',
    1010 => 'Air Plants',
];

$totalProductsCount = 0;
$featuredProducts = [];
$bestSellerProducts = [];

if (isset($con) && $con instanceof mysqli) {
    $catQuery = @mysqli_query($con, "SELECT `id`, `title` FROM `categories`");
    if ($catQuery instanceof mysqli_result) {
        while ($cRow = mysqli_fetch_assoc($catQuery)) {
            if (is_array($cRow) && isset($cRow['id'])) {
                $cid = (int)$cRow['id'];
                $cTitle = trim((string)($cRow['title'] ?? ''));
                if (!isset($cat_names[$cid]) && $cTitle !== '') {
                    $cat_names[$cid] = $cTitle;
                }
            }
        }
        mysqli_free_result($catQuery);
    }

    $countRes = @mysqli_query($con, "SELECT COUNT(*) AS `total_cnt` FROM `products`");
    if ($countRes instanceof mysqli_result) {
        $countRow = mysqli_fetch_assoc($countRes);
        if (is_array($countRow) && isset($countRow['total_cnt'])) {
            $totalProductsCount = (int)$countRow['total_cnt'];
        }
        mysqli_free_result($countRes);
    }

    $featured_r = @mysqli_query($con, "SELECT * FROM `products` ORDER BY `id` ASC LIMIT 8");
    if ($featured_r instanceof mysqli_result) {
        while ($row = mysqli_fetch_assoc($featured_r)) {
            if (is_array($row) && isset($row['id'])) {
                $featuredProducts[] = $row;
            }
        }
        mysqli_free_result($featured_r);
    }

    $best_r = @mysqli_query($con, "SELECT * FROM `products` ORDER BY `id` ASC LIMIT 8 OFFSET 8");
    if ($best_r instanceof mysqli_result) {
        while ($row = mysqli_fetch_assoc($best_r)) {
            if (is_array($row) && isset($row['id'])) {
                $bestSellerProducts[] = $row;
            }
        }
        mysqli_free_result($best_r);
    }
}
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/aranoz-home-premium.css">

<main class="aranoz-home-page">
    <!-- ============================================================
         HERO SECTION
         ============================================================ -->
    <section class="hero-section">
        <div class="hero-bg-shape" aria-hidden="true"></div>
        <div class="hero-bg-glow" aria-hidden="true"></div>
        <div class="container position-relative">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6 col-md-10">
                    <div class="hero-content fade-in-up">
                        <span class="hero-tag">
                            <i class="fas fa-seedling"></i> Premium Botanical Store
                        </span>
                        <h1 class="hero-title">
                            Bring <em>Nature</em><br>Into Your Home
                        </h1>
                        <p class="hero-subtitle">
                            Discover vibrant indoor plants, air-purifying greens, and thoughtfully nurtured botanicals curated to elevate modern living spaces.
                        </p>
                        <div class="hero-actions">
                            <a href="category.php" class="btn-primary-aranoz hero-btn-light">
                                <i class="fas fa-shopping-bag"></i> Shop Plants
                            </a>
                            <a href="category.php" class="btn-outline-aranoz hero-btn-ghost">
                                <i class="fas fa-compass"></i> Explore Collection
                            </a>
                        </div>
                        <div class="hero-stats">
                            <div class="hero-stat-item">
                                <div class="hero-stat-num"><?php echo $totalProductsCount > 0 ? $totalProductsCount . '+' : '32+'; ?></div>
                                <div class="hero-stat-label">Plant Varieties</div>
                            </div>
                            <div class="hero-stat-divider" aria-hidden="true"></div>
                            <div class="hero-stat-item">
                                <div class="hero-stat-num">500+</div>
                                <div class="hero-stat-label">Happy Customers</div>
                            </div>
                            <div class="hero-stat-divider" aria-hidden="true"></div>
                            <div class="hero-stat-item">
                                <div class="hero-stat-num">100%</div>
                                <div class="hero-stat-label">Fresh &amp; Healthy</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image-wrap">
                        <div class="hero-img-card fade-in-up fade-in-up-delay-2">
                            <div class="hero-img-frame">
                                <img src="img/banner2.png" alt="Beautiful indoor plants – Aranoz" loading="eager" />
                            </div>
                            <div class="hero-floating-badge">
                                <span class="badge-icon">
                                    <i class="fas fa-truck-fast"></i>
                                </span>
                                <div>
                                    <div class="badge-kicker">Free Delivery</div>
                                    <div class="badge-value">Orders above &#8377;499</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         SHOP BY CATEGORIES
         ============================================================ -->
    <section class="section-padding">
        <div class="container">
            <div class="section-header center fade-in-up">
                <span class="section-tag">Curated Collections</span>
                <h2 class="section-title">Shop by <span>Category</span></h2>
                <p class="section-subtitle">
                    Find the ideal botanicals for every corner of your home—from resilient low-light foliage to sculptural succulents.
                </p>
            </div>
            <div class="category-grid">
                <!-- Large featured card -->
                <div class="category-card featured fade-in-up">
                    <img class="category-card-img" src="img/product/product_8.png"
                         alt="Air-Purifying Plants" loading="lazy" />
                    <div class="category-card-overlay">
                        <span class="category-pill">Most Popular</span>
                        <h3 class="category-card-title">Air-Purifying Plants</h3>
                        <p class="category-card-count">Snake Plant, Spider Plant, Aloe Vera &amp; more</p>
                        <a href="category.php?cat=1004" class="category-card-btn">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <!-- Secondary category cards -->
                <div class="category-card fade-in-up fade-in-up-delay-1">
                    <img class="category-card-img" src="img/product/product_1.png"
                         alt="Flowering Plants" loading="lazy" />
                    <div class="category-card-overlay">
                        <h3 class="category-card-title">Flowering Plants</h3>
                        <p class="category-card-count">Begonia, Jasmine, Bromeliads</p>
                        <a href="category.php?cat=1001" class="category-card-btn">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="category-card fade-in-up fade-in-up-delay-2">
                    <img class="category-card-img" src="img/product/product_25.png"
                         alt="Succulents & Cacti" loading="lazy" />
                    <div class="category-card-overlay">
                        <h3 class="category-card-title">Succulents &amp; Cacti</h3>
                        <p class="category-card-count">Echeverias, Lithops, Haworthia</p>
                        <a href="category.php?cat=1008" class="category-card-btn">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="category-card fade-in-up fade-in-up-delay-1">
                    <img class="category-card-img" src="img/product/product_13.png"
                         alt="Small Indoor Plants" loading="lazy" />
                    <div class="category-card-overlay">
                        <h3 class="category-card-title">Small Indoor Plants</h3>
                        <p class="category-card-count">Calathea, Pothos, Lucky Bamboo &amp; more</p>
                        <a href="category.php?cat=1006" class="category-card-btn">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="category-card fade-in-up fade-in-up-delay-2">
                    <img class="category-card-img" src="img/product/product_30.png"
                         alt="Air Plants" loading="lazy" />
                    <div class="category-card-overlay">
                        <h3 class="category-card-title">Air Plants</h3>
                        <p class="category-card-count">Giant Air Plant, Sky Plant, Bulbosa</p>
                        <a href="category.php?cat=1010" class="category-card-btn">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         FEATURED PRODUCTS (from DB)
         ============================================================ -->
    <section class="section-padding section-bg">
        <div class="container">
            <div class="section-header center fade-in-up">
                <span class="section-tag">Our Collection</span>
                <h2 class="section-title">Featured <span>Plants</span></h2>
                <p class="section-subtitle">
                    Handpicked botanicals nurtured for lush foliage, clean air, and effortless indoor care.
                </p>
            </div>

            <?php if (!empty($featuredProducts)): ?>
                <div class="product-grid" id="featuredProducts">
                    <?php foreach ($featuredProducts as $row): ?>
                        <?php
                        $pid = (int)($row['id'] ?? 0);
                        $catId = (int)($row['category'] ?? 0);
                        $cat_label = $cat_names[$catId] ?? 'Plant';
                        $in_cart = function_exists('check_if_added_to_cart') ? (bool)check_if_added_to_cart($pid) : false;
                        $img = htmlspecialchars((string)($row['image'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $title = htmlspecialchars((string)($row['title'] ?? 'Indoor Plant'), ENT_QUOTES, 'UTF-8');
                        $price = number_format((float)($row['price'] ?? 0));
                        $hasQty = array_key_exists('qty', $row) && $row['qty'] !== null && $row['qty'] !== '';
                        $inStock = !$hasQty || ((int)$row['qty'] > 0);
                        ?>
                        <article class="product-card fade-in-up">
                            <div class="product-card-image-wrap">
                                <a href="single-product.php?id=<?php echo $pid; ?>" class="product-img-link">
                                    <img src="img/product/<?php echo $img; ?>"
                                         alt="<?php echo $title; ?> – Buy Online at Aranoz"
                                         loading="lazy" />
                                </a>
                                <?php if ($inStock): ?>
                                    <span class="product-badge new-badge">Fresh</span>
                                <?php else: ?>
                                    <span class="product-badge out-badge">Out of Stock</span>
                                <?php endif; ?>
                                <div class="product-actions-hover">
                                    <a href="single-product.php?id=<?php echo $pid; ?>"
                                       class="product-action-icon" title="Quick View" aria-label="View <?php echo $title; ?>">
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
                                    <span class="product-price">&#8377;<?php echo $price; ?></span>
                                    <span class="product-delivery-note">Free ship &gt; &#8377;499</span>
                                </div>
                                <div class="product-card-actions">
                                    <?php if (!$inStock): ?>
                                        <span class="btn-add-cart disabled" aria-disabled="true">
                                            <i class="fas fa-ban"></i> Out of Stock
                                        </span>
                                    <?php elseif (!$in_cart): ?>
                                        <a href="scripts/cart_add.php?id=<?php echo $pid; ?>&qty=1"
                                           class="btn-add-cart" title="Add to Cart">
                                            <i class="fas fa-shopping-cart"></i> Add to Cart
                                        </a>
                                    <?php else: ?>
                                        <a href="cart.php" class="btn-add-cart in-cart">
                                            <i class="fas fa-check"></i> In Cart
                                        </a>
                                    <?php endif; ?>
                                    <a href="single-product.php?id=<?php echo $pid; ?>"
                                       class="btn-view-detail" title="View Details" aria-label="View Details for <?php echo $title; ?>">
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-catalog-box">
                    <i class="fas fa-seedling"></i>
                    <h3>Fresh Plants Arriving Soon</h3>
                    <p>Our botanical collection is currently being updated. Explore all categories to see available plants.</p>
                </div>
            <?php endif; ?>

            <div class="text-center mt-5">
                <a href="category.php" class="btn-outline-aranoz">
                    <i class="fas fa-th-large"></i> View All <?php echo $totalProductsCount > 0 ? $totalProductsCount : 32; ?> Plants
                </a>
            </div>
        </div>
    </section>

    <!-- ============================================================
         WHY CHOOSE US
         ============================================================ -->
    <section class="section-padding features-section">
        <div class="container">
            <div class="section-header center fade-in-up">
                <span class="section-tag">The Aranoz Standard</span>
                <h2 class="section-title">Why <span>Choose Us</span></h2>
                <p class="section-subtitle">
                    From nursery cultivation to doorstep unboxing, every step is designed around plant health and customer peace of mind.
                </p>
            </div>
            <div class="row g-4">
                <div class="col-lg-3 col-sm-6 fade-in-up fade-in-up-delay-1">
                    <div class="feature-card">
                        <div class="feature-icon-wrap">
                            <i class="fas fa-seedling"></i>
                        </div>
                        <h3 class="feature-title">Healthy &amp; Fresh Plants</h3>
                        <p class="feature-desc">
                            Every plant is carefully nurtured and quality-checked before dispatch, ensuring they arrive vibrant and healthy.
                        </p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 fade-in-up fade-in-up-delay-2">
                    <div class="feature-card">
                        <div class="feature-icon-wrap">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3 class="feature-title">Secure Shopping</h3>
                        <p class="feature-desc">
                            Shop with confidence. Your personal information and payments are always protected with industry-grade security.
                        </p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 fade-in-up fade-in-up-delay-3">
                    <div class="feature-card">
                        <div class="feature-icon-wrap">
                            <i class="fas fa-truck"></i>
                        </div>
                        <h3 class="feature-title">Reliable Delivery</h3>
                        <p class="feature-desc">
                            Plants are carefully packaged and shipped to minimise transit stress. Free delivery on orders above &#8377;499.
                        </p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 fade-in-up fade-in-up-delay-3">
                    <div class="feature-card">
                        <div class="feature-icon-wrap">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h3 class="feature-title">Easy Online Ordering</h3>
                        <p class="feature-desc">
                            Browse our collection, add to cart, and place your order in minutes from any device, anywhere.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         BEST SELLERS / MORE PRODUCTS (from DB)
         ============================================================ -->
    <?php if (!empty($bestSellerProducts)): ?>
    <section class="section-padding section-bg">
        <div class="container">
            <div class="section-header center fade-in-up">
                <span class="section-tag">Popular Picks</span>
                <h2 class="section-title">Best <span>Sellers</span></h2>
                <p class="section-subtitle">Our most-loved plants that customers keep coming back for.</p>
            </div>
            <div class="product-grid">
                <?php foreach ($bestSellerProducts as $row): ?>
                    <?php
                    $pid = (int)($row['id'] ?? 0);
                    $catId = (int)($row['category'] ?? 0);
                    $cat_label = $cat_names[$catId] ?? 'Plant';
                    $in_cart = function_exists('check_if_added_to_cart') ? (bool)check_if_added_to_cart($pid) : false;
                    $img = htmlspecialchars((string)($row['image'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $title = htmlspecialchars((string)($row['title'] ?? 'Indoor Plant'), ENT_QUOTES, 'UTF-8');
                    $price = number_format((float)($row['price'] ?? 0));
                    $hasQty = array_key_exists('qty', $row) && $row['qty'] !== null && $row['qty'] !== '';
                    $inStock = !$hasQty || ((int)$row['qty'] > 0);
                    ?>
                    <article class="product-card fade-in-up">
                        <div class="product-card-image-wrap">
                            <a href="single-product.php?id=<?php echo $pid; ?>" class="product-img-link">
                                <img src="img/product/<?php echo $img; ?>"
                                     alt="<?php echo $title; ?>" loading="lazy" />
                            </a>
                            <span class="product-badge bestseller-badge">Bestseller</span>
                            <div class="product-actions-hover">
                                <a href="single-product.php?id=<?php echo $pid; ?>"
                                   class="product-action-icon" title="Quick View" aria-label="View <?php echo $title; ?>">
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
                                <span class="product-price">&#8377;<?php echo $price; ?></span>
                                <span class="product-delivery-note">Free ship &gt; &#8377;499</span>
                            </div>
                            <div class="product-card-actions">
                                <?php if (!$inStock): ?>
                                    <span class="btn-add-cart disabled" aria-disabled="true">
                                        <i class="fas fa-ban"></i> Out of Stock
                                    </span>
                                <?php elseif (!$in_cart): ?>
                                    <a href="scripts/cart_add.php?id=<?php echo $pid; ?>&qty=1"
                                       class="btn-add-cart">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </a>
                                <?php else: ?>
                                    <a href="cart.php" class="btn-add-cart in-cart">
                                        <i class="fas fa-check"></i> In Cart
                                    </a>
                                <?php endif; ?>
                                <a href="single-product.php?id=<?php echo $pid; ?>"
                                   class="btn-view-detail" title="View Details" aria-label="View Details for <?php echo $title; ?>">
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============================================================
         PROMOTIONAL BANNER
         ============================================================ -->
    <section class="section-padding-sm">
        <div class="container">
            <div class="promo-banner fade-in-up">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="promo-banner-tag"><i class="fas fa-leaf"></i> Special Botanical Offer</span>
                        <h2 class="promo-banner-title">Make Your Home Greener</h2>
                        <p class="promo-banner-subtitle">
                            Find the perfect plants to create a peaceful, refreshing, and beautiful living space.
                            Enjoy complimentary doorstep delivery on all orders above &#8377;499!
                        </p>
                        <a href="category.php" class="btn-accent-aranoz">
                            <i class="fas fa-shopping-bag"></i> Shop Now
                        </a>
                    </div>
                    <div class="col-lg-4 d-none d-lg-flex justify-content-end">
                        <div class="promo-highlight-box">
                            <div class="promo-highlight-num">FREE</div>
                            <div class="promo-highlight-label">Delivery Above &#8377;499</div>
                            <div class="promo-highlight-sub">Eco-safe breathable plant packaging</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         NEWSLETTER
         ============================================================ -->
    <section class="section-padding-sm pb-5">
        <div class="container">
            <div class="newsletter-section fade-in-up">
                <span class="section-tag">Newsletter</span>
                <h2 class="newsletter-title">Join Our Plant Community</h2>
                <p class="newsletter-subtitle">
                    Get seasonal plant care tips, new nursery arrivals, and exclusive offers delivered straight to your inbox.
                </p>
                <form class="newsletter-form" id="newsletterForm" method="post">
                    <input type="email" name="email" class="newsletter-input"
                           placeholder="Enter your email address..." required
                           aria-label="Newsletter subscription email" />
                    <button type="submit" class="btn-primary-aranoz">
                        <i class="fas fa-paper-plane"></i> Subscribe
                    </button>
                </form>
            </div>
        </div>
    </section>
</main>

<?php require './includes/footer.php'; ?>

<!-- Scripts -->
<?php require './includes/scripts.php'; ?>

<script>
// Smooth intersection observer for fade-in animations
if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                entry.target.style.animationPlayState = 'running';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08 });

    document.querySelectorAll('.fade-in-up').forEach(function(el) {
        observer.observe(el);
    });
} else {
    document.querySelectorAll('.fade-in-up').forEach(function(el) {
        el.classList.add('is-visible');
    });
}

// Newsletter form feedback
var newsletterForm = document.getElementById('newsletterForm');
if (newsletterForm) {
    newsletterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = this.querySelector('button[type="submit"]');
        var input = this.querySelector('input[type="email"]');
        if (!btn) return;
        btn.innerHTML = '<i class="fas fa-check"></i> Subscribed!';
        btn.classList.add('is-subscribed');
        if (input) input.value = '';
        setTimeout(function() {
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Subscribe';
            btn.classList.remove('is-subscribed');
        }, 3000);
    });
}
</script>
</body>
</html>