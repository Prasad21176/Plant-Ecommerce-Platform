<?php
require_once __DIR__ . '/conn.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $cartStmt = mysqli_prepare($con, 'SELECT COALESCE(SUM(qty), 0) AS total FROM `cart` WHERE `user_id` = ?');
    if ($cartStmt) {
        mysqli_stmt_bind_param($cartStmt, 'i', $uid);
        mysqli_stmt_execute($cartStmt);
        $cartRes = mysqli_stmt_get_result($cartStmt);
        if ($cartRes && $cartRow = mysqli_fetch_assoc($cartRes)) {
            $cart_count = (int)$cartRow['total'];
        }
        mysqli_stmt_close($cartStmt);
    }
}

$logged_in_name = '';
$logged_in = isset($_SESSION['email']);
if ($logged_in) {
    $mail = (string)$_SESSION['email'];
    $userStmt = mysqli_prepare($con, 'SELECT `first_name`, `last_name` FROM `users` WHERE `email` = ? LIMIT 1');
    if ($userStmt) {
        mysqli_stmt_bind_param($userStmt, 's', $mail);
        mysqli_stmt_execute($userStmt);
        $userRes = mysqli_stmt_get_result($userStmt);
        if ($userRes && $userRow = mysqli_fetch_assoc($userRes)) {
            $logged_in_name = htmlspecialchars(trim($userRow['first_name'] . ' ' . $userRow['last_name']), ENT_QUOTES, 'UTF-8');
        }
        mysqli_stmt_close($userStmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Aranoz – Premium Online Plant Store. Shop beautiful indoor plants, succulents, and air-purifying plants delivered to your doorstep." />
    <title>Aranoz – Premium Plant Store</title>
    <link rel="icon" href="img/favicon.png" />

    <link rel="stylesheet" href="css/bootstrap.min.css" />
    <link rel="stylesheet" href="css/owl.carousel.min.css" />
    <link rel="stylesheet" href="css/lightslider.min.css" />
    <link rel="stylesheet" href="css/all.css" />
    <link rel="stylesheet" href="css/price_rangs.css" />
    <link rel="stylesheet" href="css/aranoz-premium.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">
</head>

<body>

<div class="announcement-bar">
    🌱 <strong>Free Delivery</strong> on Orders Above <strong>₹499</strong>
    <span class="d-none d-md-inline"> &nbsp;|&nbsp; Healthy & Fresh Plants, Delivered to Your Door</span>
    <span class="d-none d-sm-inline"> &nbsp;|&nbsp; 🌿 100% Natural</span>
</div>

<header class="aranoz-navbar" id="mainNavbar">
    <div class="container">
        <div class="navbar-inner">
            <a href="index.php" class="navbar-brand-aranoz" aria-label="Aranoz Home">
                <span class="brand-leaf">🌿</span>
                <span class="brand-text">Aranoz</span>
            </a>

            <ul class="navbar-links" role="menubar">
                <li class="nav-item">
                    <a class="nav-link" href="index.php" role="menuitem">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="category.php" role="menuitem">Products</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link" href="category.php" role="menuitem">
                        Categories <i class="fas fa-chevron-down" style="font-size:10px;margin-left:3px;"></i>
                    </a>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item" href="category.php?cat=1001" role="menuitem"><i class="fas fa-seedling"></i> Flowering Plants</a>
                        <a class="dropdown-item" href="category.php?cat=1004" role="menuitem"><i class="fas fa-wind"></i> Air-Purifying Plants</a>
                        <a class="dropdown-item" href="category.php?cat=1006" role="menuitem"><i class="fas fa-leaf"></i> Small Indoor Plants</a>
                        <a class="dropdown-item" href="category.php?cat=1007" role="menuitem"><i class="fas fa-tree"></i> Large Indoor Plants</a>
                        <a class="dropdown-item" href="category.php?cat=1008" role="menuitem"><i class="fas fa-cactus"></i> Succulents & Cacti</a>
                        <a class="dropdown-item" href="category.php?cat=1010" role="menuitem"><i class="fas fa-cloud"></i> Air Plants</a>
                    </div>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="contact.php" role="menuitem">Contact</a>
                </li>
            </ul>

            <div class="navbar-actions">
                <button class="nav-action-btn" id="searchToggle" aria-label="Search" title="Search">
                    <i class="fas fa-search"></i>
                </button>

                <a href="cart.php" class="nav-action-btn" aria-label="Shopping Cart" title="Cart" style="text-decoration:none;">
                    <i class="fas fa-shopping-bag"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-badge" id="cartBadge"><?php echo $cart_count; ?></span>
                    <?php else: ?>
                        <span class="cart-badge" id="cartBadge" style="display:none;">0</span>
                    <?php endif; ?>
                </a>

                <?php if ($logged_in): ?>
                    <div class="nav-item dropdown" style="list-style:none;">
                        <button class="user-dropdown-toggle" id="userDropdownToggle" aria-expanded="false">
                            <i class="fas fa-user-circle"></i>
                            <?php echo $logged_in_name; ?>
                            <i class="fas fa-chevron-down" style="font-size:10px;"></i>
                        </button>
                        <div class="dropdown-menu" id="userDropdownMenu" style="right:0;left:auto;" aria-labelledby="userDropdownToggle">
                            <a class="dropdown-item" href="allorders.php"><i class="fas fa-box"></i> My Orders</a>
                            <a class="dropdown-item" href="tracking.php"><i class="fas fa-truck"></i> Track Order</a>
                            <div style="border-top:1px solid #edf4ea;margin:6px 8px;"></div>
                            <a class="dropdown-item" href="scripts/logout_script.php" style="color:#e53935;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn-nav-login d-none d-md-inline-flex">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="register.php" class="btn-nav-signup d-none d-md-inline-flex">
                        Sign Up
                    </a>
                <?php endif; ?>

                <button class="navbar-toggler-aranoz" id="mobileMenuToggle" aria-label="Open Menu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </div>
</header>

<div class="navbar-search-bar" id="searchBar" role="search">
    <div class="search-bar-inner">
        <input type="text" id="globalSearch" placeholder="Search for plants, succulents, air plants..." autocomplete="off" aria-label="Search products" />
        <button class="search-bar-close" id="searchClose" aria-label="Close search"><i class="fas fa-times"></i></button>
    </div>
    <div id="searchResults" style="max-width:700px;margin:8px auto 0;"></div>
</div>

<div class="mobile-menu-overlay" id="mobileOverlay"></div>
<nav class="mobile-menu" id="mobileMenu" aria-label="Mobile Navigation">
    <div class="mobile-menu-header">
        <div class="navbar-brand-aranoz">
            <span class="brand-leaf">🌿</span>
            <span class="brand-text">Aranoz</span>
        </div>
        <button class="mobile-menu-close" id="mobileMenuClose" aria-label="Close menu">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <ul class="mobile-nav-links" role="menu">
        <li><a href="index.php" role="menuitem"><i class="fas fa-home"></i> Home</a></li>
        <li><a href="category.php" role="menuitem"><i class="fas fa-store"></i> All Products</a></li>
        <li><a href="category.php?cat=1001" role="menuitem"><i class="fas fa-seedling"></i> Flowering Plants</a></li>
        <li><a href="category.php?cat=1004" role="menuitem"><i class="fas fa-wind"></i> Air-Purifying Plants</a></li>
        <li><a href="category.php?cat=1008" role="menuitem"><i class="fas fa-cactus"></i> Succulents</a></li>
        <li><a href="category.php?cat=1010" role="menuitem"><i class="fas fa-cloud"></i> Air Plants</a></li>
        <li><a href="contact.php" role="menuitem"><i class="fas fa-envelope"></i> Contact</a></li>
    </ul>
    <div class="mobile-menu-footer">
        <?php if ($logged_in): ?>
            <a href="allorders.php" class="btn-primary-aranoz" style="justify-content:center;"><i class="fas fa-box"></i> My Orders</a>
            <a href="scripts/logout_script.php" class="btn-outline-aranoz" style="justify-content:center;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn-outline-aranoz" style="justify-content:center;"><i class="fas fa-sign-in-alt"></i> Login</a>
            <a href="register.php" class="btn-primary-aranoz" style="justify-content:center;"><i class="fas fa-user-plus"></i> Sign Up</a>
        <?php endif; ?>
    </div>
</nav>

<script>
window.addEventListener('scroll', function() {
    var navbar = document.getElementById('mainNavbar');
    if (navbar) {
        if (window.scrollY > 10) navbar.classList.add('scrolled');
        else navbar.classList.remove('scrolled');
    }
});

var mobileToggle = document.getElementById('mobileMenuToggle');
var mobileMenu   = document.getElementById('mobileMenu');
var mobileClose  = document.getElementById('mobileMenuClose');
var overlay      = document.getElementById('mobileOverlay');

function openMobileMenu() {
    mobileMenu.classList.add('open');
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeMobileMenu() {
    mobileMenu.classList.remove('open');
    overlay.classList.remove('open');
    document.body.style.overflow = '';
}
if (mobileToggle) mobileToggle.addEventListener('click', openMobileMenu);
if (mobileClose)  mobileClose.addEventListener('click', closeMobileMenu);
if (overlay)      overlay.addEventListener('click', closeMobileMenu);

var searchToggle = document.getElementById('searchToggle');
var searchBar    = document.getElementById('searchBar');
var searchClose  = document.getElementById('searchClose');
var searchInput  = document.getElementById('globalSearch');

if (searchToggle) searchToggle.addEventListener('click', function() {
    searchBar.classList.add('show');
    if (searchInput) searchInput.focus();
});
if (searchClose) searchClose.addEventListener('click', function() {
    searchBar.classList.remove('show');
});

if (searchInput) {
    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            var q = encodeURIComponent(searchInput.value.trim());
            if (q) window.location.href = 'category.php?search=' + q;
        }
    });
}

var userDropBtn  = document.getElementById('userDropdownToggle');
var userDropMenu = document.getElementById('userDropdownMenu');
if (userDropBtn && userDropMenu) {
    userDropBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        var isOpen = userDropMenu.style.opacity === '1';
        if (isOpen) {
            userDropMenu.style.opacity = '0';
            userDropMenu.style.visibility = 'hidden';
            userDropMenu.style.transform = 'translateY(-10px)';
        } else {
            userDropMenu.style.opacity = '1';
            userDropMenu.style.visibility = 'visible';
            userDropMenu.style.transform = 'translateY(0)';
        }
    });
    document.addEventListener('click', function() {
        userDropMenu.style.opacity = '0';
        userDropMenu.style.visibility = 'hidden';
        userDropMenu.style.transform = 'translateY(-10px)';
    });
}
</script>