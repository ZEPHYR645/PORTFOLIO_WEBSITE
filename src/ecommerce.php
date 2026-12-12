<?php

// Database connection settings for the ecommerce store.
include 'db.php';

// Connect to MySQL using mysqli and stop execution on failure.
$mysqli = new mysqli($host, $user, $password, $database);
if ($mysqli->connect_error) {
    die('Database connection failed: ' . $mysqli->connect_error);
}

// Start the session to track the user's wishlist across page requests.
session_start();
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}
// Keep a reference to the wishlist array for easier updates.
$wishlist = &$_SESSION['wishlist'];

// Track checkout result state for feedback on the product detail page.
$checkoutSuccess = false;
$checkoutMessage = '';
$checkoutProductId = 0;
$checkoutContext = '';
$checkoutTotal = 0;

// Handle adding a product to the wishlist via query string.
if (isset($_GET['wishlist_add'])) {
    $addId = intval($_GET['wishlist_add']);
    if ($addId > 0 && !in_array($addId, $wishlist, true)) {
        $wishlist[] = $addId;
    }
    $redirectUrl = $_SERVER['PHP_SELF'] . (isset($_GET['product_id']) ? '?product_id=' . intval($_GET['product_id']) : '');
    header('Location: ' . $redirectUrl);
    exit;
}

// Handle removing a product from the wishlist.
if (isset($_GET['wishlist_remove'])) {
    $removeId = intval($_GET['wishlist_remove']);
    $wishlist = array_values(array_diff($wishlist, [$removeId]));
    $_SESSION['wishlist'] = $wishlist;
    $redirectUrl = $_SERVER['PHP_SELF'] . (isset($_GET['product_id']) ? '?product_id=' . intval($_GET['product_id']) : '');
    header('Location: ' . $redirectUrl);
    exit;
}

// Process checkout form submissions from the individual product page.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_product_id'])) {
    $checkoutProductId = intval($_POST['checkout_product_id']);
    $checkoutAmount = floatval($_POST['amount'] ?? 0);

    $cardNumber = preg_replace('/\D+/', '', $_POST['card_number'] ?? '');
    $expiry = trim($_POST['expiry'] ?? '');
    $cvv = preg_replace('/\D+/', '', $_POST['cvv'] ?? '');
    $expiryValid = preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry);

    if ($checkoutProductId > 0 && $checkoutAmount > 0 && strlen($cardNumber) >= 12 && strlen($cvv) >= 3 && $expiryValid) {
        $checkoutSuccess = true;
        $checkoutMessage = 'Payment of K' . number_format($checkoutAmount, 2) . ' successfully processed for product ID: ' . $checkoutProductId . '.';
    } else {
        $checkoutMessage = 'Please provide valid payment details to complete the transaction.';
    }
}

// Helper to escape output for HTML rendering and prevent XSS.
function escape($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Get the requested product and view parameters from the query string.
$productId = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$view = isset($_GET['view']) ? $_GET['view'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$wishlistItems = [];
if (!empty($wishlist)) {
    $wishIds = implode(',', array_map('intval', $wishlist));
    $wishResult = $mysqli->query("SELECT id, name, price, imagePath FROM products WHERE id IN ($wishIds)");
    if ($wishResult) {
        while ($item = $wishResult->fetch_assoc()) {
            $wishlistItems[] = $item;
        }
        $wishResult->free();
    }
}
$wishlistTotal = array_sum(array_column($wishlistItems, 'price'));
$checkoutTotal = $wishlistTotal;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_wishlist'])) {
    $checkoutContext = 'wishlist';
    $checkoutAmount = $wishlistTotal;

    $cardNumber = preg_replace('/\D+/', '', $_POST['card_number'] ?? '');
    $expiry = trim($_POST['expiry'] ?? '');
    $cvv = preg_replace('/\D+/', '', $_POST['cvv'] ?? '');
    $expiryValid = preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry);

    if (!empty($wishlistItems) && $checkoutAmount > 0 && strlen($cardNumber) >= 12 && strlen($cvv) >= 3 && $expiryValid) {
        $checkoutSuccess = true;
        $checkoutMessage = 'Payment of K' . number_format($checkoutAmount, 2) . ' successfully processed for your wishlist.';
    } else {
        if (empty($wishlistItems)) {
            $checkoutMessage = 'Your wishlist is empty. Add items before paying for everything.';
        } else {
            $checkoutMessage = 'Please provide valid payment details to complete the wishlist checkout.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GH Store — Curated e-commerce experience with wishlist, secure checkout, and seamless shopping.">
    <meta name="theme-color" content="#ffffff">
    <title>GH Store — E-Commerce</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="land_css.css">
    <style>
        :root {
            --ink: #000000;
            --canvas: #ffffff;
            --ink-muted: #999999;
            --hairline: #cccccc;
            --font-display: "Anton", Inter, Arial, sans-serif;
            --font-body: Inter, Arial, sans-serif;
            --font-chrome: Arial, sans-serif;
            color-scheme: light;
        }

        html { scroll-behavior: smooth; color: var(--ink); background: var(--canvas); }
        body { margin: 0; min-height: 100vh; background: var(--canvas); color: var(--ink); font-family: var(--font-body); padding: 20px; }
        ::selection { background: var(--ink); color: var(--canvas); }
        :focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }

        /* Preloader */
        #loader {
            position: fixed; inset: 0; z-index: 9999;
            background: var(--canvas);
            display: grid; place-items: center;
            transition: opacity 0.5s ease, visibility 0.5s ease;
        }
        #loader.hidden { opacity: 0; visibility: hidden; pointer-events: none; }
        .loader-ring {
            width: 40px; height: 40px; border-radius: 50%;
            border: 3px solid var(--hairline);
            border-top-color: var(--ink);
            animation: spin 0.9s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Scroll reveal */
        .reveal {
            opacity: 0; transform: translateY(24px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* Header — flat white, ink rule, no shadows */
        .store-header-wrap {
            position: sticky; top: 0; z-index: 100;
            background: var(--canvas);
            border-bottom: 1px solid var(--ink);
            padding: 14px 24px; margin-bottom: 32px;
        }
        .logo {
            font-family: var(--font-display); font-size: 26px; line-height: 1;
            letter-spacing: 0.02em; font-weight: 400; color: var(--ink);
            width: auto; height: auto; background: none; border-radius: 0; box-shadow: none;
            display: inline;
        }
        .brand-title { font-family: var(--font-display); font-size: 16px; line-height: 1.1; letter-spacing: 0.06em; text-transform: uppercase; color: var(--ink); }
        .brand-sub { font-size: 12px; color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.08em; margin-top: 3px; }
        .menu-toggle { display: none; background: none; border: none; color: var(--ink); font-size: 24px; cursor: pointer; padding: 8px; }

        nav .nav-link {
            padding: 8px 16px; margin-left: 8px;
            font-weight: 500; font-size: 20px; line-height: 1.4;
            color: var(--ink); text-decoration: none;
        }
        nav .nav-link:hover { text-decoration: underline; text-underline-offset: 4px; }
        nav .nav-link::after { display: none; }

        @media (max-width: 720px) {
            .menu-toggle { display: block; }
            .store-nav { position: absolute; top: 72px; right: 16px; z-index: 99; flex-direction: column; align-items: stretch; background: var(--canvas); padding: 8px; border-radius: 0; border: 1px solid var(--ink); transform: scale(0.96); opacity: 0; pointer-events: none; transition: all 0.25s ease; min-width: 200px; }
            .store-nav.open { transform: scale(1); opacity: 1; pointer-events: all; }
            .store-nav a { margin: 4px 0; }
            .store-nav a.cta { margin: 8px 0 0 0; text-align: center; }
        }

        /* Search */
        .search-wrap {
            position: relative; margin-bottom: 28px;
        }
        .search-wrap input {
            width: 100%; padding: 14px 18px 14px 46px; border-radius: 3px;
            border: 1px solid var(--hairline); background: var(--canvas);
            color: var(--ink); font-family: var(--font-chrome); font-size: 15px; line-height: 1;
            transition: border-color 0.2s ease;
        }
        .search-wrap input:focus {
            outline: none; border-color: var(--ink); box-shadow: none;
        }
        .search-wrap::before {
            content: ''; position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            width: 16px; height: 16px; opacity: 0.5; pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23000000' d='M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zM10.5 14A4.5 4.5 0 1 1 15 9.5 4.505 4.505 0 0 1 10.5 14z'/%3E%3C/svg%3E");
            background-size: 16px 16px; background-repeat: no-repeat;
        }

        /* Product Grid — flat ink-bordered cards */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 24px; padding: 0;
        }
        .product-card {
            background: var(--canvas); color: var(--ink);
            border: 1px solid var(--ink); border-radius: 0;
            overflow: hidden; box-shadow: none;
            transition: box-shadow 0.2s ease;
            display: flex; flex-direction: column; position: relative;
        }
        .product-card:hover {
            transform: none;
            box-shadow: none;
        }
        .product-card::before { display: none; }

        .card-img-wrap {
            position: relative; overflow: hidden; height: 220px; flex-shrink: 0;
            background: rgba(0,0,0,0.04);
        }
        .product-card img {
            width: 100%; height: 100%; object-fit: cover;
            transition: transform 0.5s cubic-bezier(0.16,1,0.3,1);
        }
        .product-card:hover img { transform: scale(1.05); }

        .wishlist-btn {
            position: absolute; top: 12px; right: 12px; z-index: 3;
            width: 38px; height: 38px; border-radius: 3px;
            background: var(--canvas);
            border: 1px solid var(--ink); color: var(--ink);
            display: grid; place-items: center; cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
            text-decoration: none;
        }
        .wishlist-btn:hover { background: var(--ink); color: var(--canvas); transform: none; }
        .wishlist-btn.saved { background: var(--ink); color: var(--canvas); }

        .card-body { padding: 22px; display: flex; flex-direction: column; flex: 1; }
        .card-body h3 { font-family: var(--font-display); font-weight: 400; font-size: 1.15rem; line-height: 1.2; letter-spacing: 0.03em; text-transform: uppercase; margin: 0 0 8px; color: var(--ink); }
        .price-tag {
            font-family: var(--font-display); font-weight: 400;
            font-size: 1.15rem; color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink); /* reset gradient text */
            margin-bottom: 14px;
        }
        .card-actions { margin-top: auto; display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-glow {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 14px 24px; height: 44px; border-radius: 3px; border: 1px solid var(--ink); cursor: pointer;
            font-family: var(--font-chrome); font-weight: 500; font-size: 14px; line-height: 1;
            text-decoration: none; transition: background 0.15s ease, color 0.15s ease;
            box-shadow: none;
        }
        .btn-primary-glow {
            background: var(--ink); color: var(--canvas);
        }
        .btn-primary-glow:hover { transform: none; box-shadow: none; background: var(--canvas); color: var(--ink); }
        .btn-ghost {
            background: var(--canvas); color: var(--ink);
            border: 1px solid var(--ink);
        }
        .btn-ghost:hover { background: var(--ink); color: var(--canvas); }

        /* Product Detail */
        .detail-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 32px; align-items: start;
        }
        .detail-img-wrap {
            border-radius: 3px; overflow: hidden;
            background: rgba(0,0,0,0.04);
            border: 1px solid var(--ink);
        }
        .detail-img-wrap img { width: 100%; height: auto; display: block; }
        .detail-info h2 { margin: 0 0 10px; font-family: var(--font-display); font-weight: 400; letter-spacing: 0.02em; text-transform: uppercase; font-size: 1.8rem; }
        .detail-price {
            font-family: var(--font-display); font-weight: 400;
            font-size: 1.6rem; color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink);
            margin-bottom: 18px; display: inline-block;
        }
        .detail-desc { color: var(--ink-muted); line-height: 1.7; margin-bottom: 20px; }

        .payment-box {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 3px;
            padding: 26px; margin-top: 10px;
        }
        .payment-box h4 { margin: 0 0 18px; font-family: var(--font-display); font-weight: 400; letter-spacing: 0.03em; text-transform: uppercase; font-size: 1.05rem; color: var(--ink); }
        .payment-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .input-group { display: flex; flex-direction: column; gap: 6px; }
        .input-group label { font-size: 12px; color: var(--ink-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; }
        .input-group input {
            padding: 12px 14px; border-radius: 3px; border: 1px solid var(--hairline);
            background: var(--canvas); color: var(--ink); font-size: 14px; transition: border-color 0.2s;
        }
        .input-group input:focus { outline: none; border-color: var(--ink); box-shadow: none; }
        .pay-btn {
            width: 100%; margin-top: 8px; padding: 14px; border-radius: 3px; border: 1px solid var(--ink);
            background: var(--ink); color: var(--canvas);
            box-sizing: border-box;
            font-family: var(--font-chrome); font-weight: 500; font-size: 1rem; line-height: 1; cursor: pointer; transition: background 0.15s ease, color 0.15s ease;
            box-shadow: none;
        }
        .pay-btn:hover { background: var(--canvas); color: var(--ink); }

        .alert {
            padding: 14px 18px; border-radius: 3px; margin-bottom: 18px; font-weight: 600; font-size: 14px;
        }
        .alert-success { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); }
        .alert-error { background: var(--ink); color: var(--canvas); border: 1px solid var(--ink); }

        /* Wishlist sidebar — white panel, ink rule */
        .sidebar {
            position: fixed; top: 0; right: 0; height: 100vh; width: min(380px, 92%);
            padding: 24px; z-index: 200;
            background: var(--canvas); color: var(--ink); border-left: 1px solid var(--ink);
            box-shadow: none;
            transform: translateX(110%); transition: transform 0.35s cubic-bezier(0.16,1,0.3,1);
            overflow-y: auto;
        }
        .sidebar.open { transform: translateX(0); }
        .sidebar-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 199;
            opacity: 0; pointer-events: none; transition: opacity 0.3s ease;
        }
        .sidebar-overlay.open { opacity: 1; pointer-events: all; }

        .sidebar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .sidebar-header h2 { margin: 0; font-family: var(--font-display); font-weight: 400; letter-spacing: 0.03em; text-transform: uppercase; font-size: 1.25rem; }
        .close-sidebar {
            background: var(--canvas); border: 1px solid var(--ink);
            color: var(--ink); width: 36px; height: 36px; border-radius: 3px; cursor: pointer;
            display: grid; place-items: center; font-size: 18px; transition: all 0.2s;
        }
        .close-sidebar:hover { background: var(--ink); color: var(--canvas); }

        .wishlist-row {
            display: grid; grid-template-columns: 64px 1fr; gap: 14px;
            align-items: start; padding: 14px;
            border-bottom: 1px solid var(--hairline);
            margin-bottom: 12px; transition: all 0.2s;
        }
        .wishlist-row:hover { background: rgba(0,0,0,0.04); }
        .wishlist-row img { width: 64px; height: 64px; object-fit: cover; border-radius: 3px; border: 1px solid var(--hairline); }
        .wishlist-row h4 { margin: 0 0 4px; font-size: 0.95rem; }
        .wishlist-row .price-tag { font-size: 0.95rem; margin-bottom: 8px; }

        /* Empty states */
        .empty-state { text-align: center; padding: 60px 20px; color: var(--ink-muted); }
        .empty-state-icon {
            width: 60px; height: 60px; margin: 0 auto 12px;
            opacity: 0.5; display: grid; place-items: center;
        }
        .empty-state-icon svg { width: 100%; height: 100%; display: block; fill: var(--ink); }
        .icon { display: inline-flex; align-items: center; justify-content: center; width: 18px; height: 18px; margin-right: 8px; vertical-align: middle; }
        .icon svg { width: 100%; height: 100%; display: block; fill: currentColor; }

        /* Floating wishlist icon button — square, flat */
        .wishlist-count-icon {
            position: fixed; top: 20px; right: 24px; z-index: 150;
            width: 50px; height: 50px; border-radius: 3px;
            background: var(--ink);
            color: var(--canvas); border: 1px solid var(--ink); cursor: pointer;
            box-sizing: border-box;
            display: flex; align-items: center; justify-content: center;
            box-shadow: none;
            transition: background 0.15s ease, color 0.15s ease;
            font-weight: 700;
        }
        .wishlist-count-icon svg { width: 24px; height: 24px; fill: currentColor; }
        .wishlist-count-icon:hover { background: var(--canvas); color: var(--ink); }
        .wishlist-count-icon:active { transform: scale(0.95); }
        .wishlist-count-icon span {
            position: absolute; top: -6px; right: -6px;
            background: var(--canvas);
            color: var(--ink); border: 1px solid var(--ink); width: 22px; height: 22px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 800;
        }
        @media (max-width: 640px) {
            .wishlist-count-icon {
                width: 46px; height: 46px; top: 16px; right: 16px;
            }
            .wishlist-count-icon span { width: 20px; height: 20px; font-size: 10px; }
        }

        /* Scroll top — square, flat */
        #scrollTop {
            position: fixed; bottom: 24px; right: 24px; z-index: 90;
            width: 44px; height: 44px; border-radius: 3px;
            background: var(--ink);
            color: var(--canvas); border: 1px solid var(--ink); cursor: pointer;
            box-sizing: border-box;
            display: grid; place-items: center;
            opacity: 0; transform: translateY(20px); transition: background 0.15s ease, color 0.15s ease, opacity 0.3s ease;
        }
        #scrollTop.visible { opacity: 1; transform: translateY(0); }
        #scrollTop:hover { background: var(--canvas); color: var(--ink); }

        @media (max-width: 860px) {
            .detail-grid { grid-template-columns: 1fr; }
            .payment-grid { grid-template-columns: 1fr; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body>

    <div id="loader"><div class="loader-ring"></div></div>
    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <div class="store-container" style="width: min(1200px, calc(100% - 32px)); margin: 0 auto; padding: 24px 0 64px;">

        <!-- Header -->
        <div class="store-header-wrap reveal">
            <header style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
                <a class="brand" href="landing_page.php" style="text-decoration:none;color:inherit;display:flex;gap:12px;align-items:center;">
                    <div style="width:44px;height:44px;border-radius:3px;border:1px solid var(--ink);display:grid;place-items:center;font-family:var(--font-display);font-size:18px;line-height:1;">GH</div>
                    <div>
                        <div class="brand-title">GH Store</div>
                        <div class="brand-sub">Curated E-Commerce</div>
                    </div>
                </a>
                <button class="menu-toggle" aria-label="Toggle menu" onclick="document.querySelector('.store-nav').classList.toggle('open')">☰</button>
                <nav class="store-nav" aria-label="Store navigation" style="display:flex;align-items:center;">
                    <a href="landing_page.php" class="nav-link">Portfolio</a>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="nav-link">Store</a>
                    <a href="Contact.php" class="nav-link">Contact</a>
                </nav>
            </header>
        </div>

        <!-- Search -->
        <?php if ($productId === 0 && $view !== 'wishlist'): ?>
        <div class="reveal">
            <form method="get" class="search-wrap">
                <input type="text" name="search" placeholder="Search products by name or description..." value="<?php echo escape($search); ?>" autocomplete="off">
            </form>
        </div>
        <?php endif; ?>

        <!-- Main Content -->
        <main>

        <?php if ($productId > 0):
            $stmt = $mysqli->prepare('SELECT id, name, description, price, imagePath FROM products WHERE id = ?');
            $stmt->bind_param('i', $productId);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
            $stmt->close();
            if ($product): ?>
                <div class="reveal">
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-ghost btn-glow" style="margin-bottom:20px;display:inline-flex;">Back to products</a>
                </div>
                <section class="detail-grid reveal">
                    <div class="detail-img-wrap">
                        <?php if (!empty($product['imagePath'])): ?>
                            <img src="<?php echo escape($product['imagePath']); ?>" alt="<?php echo escape($product['name']); ?>">
                        <?php else: ?>
                            <div style="height:320px;display:grid;place-items:center;color:var(--ink-muted);">No Image</div>
                        <?php endif; ?>
                    </div>
                    <div class="detail-info">
                        <h2><?php echo escape($product['name']); ?></h2>
                        <div class="detail-price">K<?php echo number_format($product['price'], 2); ?></div>
                        <?php if ($checkoutSuccess && $checkoutProductId === $product['id']): ?>
                            <div class="alert alert-success"><?php echo escape($checkoutMessage); ?></div>
                        <?php elseif (!empty($checkoutMessage) && $checkoutProductId === $product['id']): ?>
                            <div class="alert alert-error"><?php echo escape($checkoutMessage); ?></div>
                        <?php endif; ?>
                        <div class="detail-desc"><?php echo nl2br(escape($product['description'])); ?></div>

                        <div style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap;">
                            <?php if (in_array($product['id'], $wishlist, true)): ?>
                                <a class="btn-ghost btn-glow" href="<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $product['id']; ?>&wishlist_remove=<?php echo $product['id']; ?>">Remove from Wishlist</a>
                            <?php else: ?>
                                <a class="btn-primary-glow btn-glow" href="<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $product['id']; ?>&wishlist_add=<?php echo $product['id']; ?>">Add to Wishlist</a>
                            <?php endif; ?>
                        </div>

                        <div class="payment-box">
                            <h4><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4H3V7zm18 6H3v5a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5zm-2-4H5v2h14V9z"/></svg></span>Secure Checkout</h4>
                            <form method="post" class="payment-form" style="display:grid;gap:14px;">
                                <input type="hidden" name="checkout_product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="amount" value="<?php echo number_format($product['price'], 2, '.', ''); ?>">
                                <div class="input-group">
                                    <label>Card Number</label>
                                    <input type="text" name="card_number" placeholder="1234 5678 9012 3456" autocomplete="off" maxlength="19">
                                </div>
                                <div class="payment-grid">
                                    <div class="input-group">
                                        <label>Expiry (MM/YY)</label>
                                        <input type="text" name="expiry" placeholder="MM/YY" maxlength="5">
                                    </div>
                                    <div class="input-group">
                                        <label>CVV</label>
                                        <input type="text" name="cvv" placeholder="123" maxlength="4">
                                    </div>
                                </div>
                                <button class="pay-btn" type="submit">Pay K<?php echo number_format($product['price'], 2); ?></button>
                            </form>
                        </div>
                    </div>
                </section>

            <?php else: ?>
                <div class="empty-state reveal">
                    <div class="empty-state-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M3 6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6zm2 0v.01L12 11l7-4.99V6H5zm14 2.24L12 13.09 5 8.24V18h14V8.24z"/></svg>
                    </div>
                    <h3>Product not found</h3>
                    <p>The item you're looking for doesn't exist or has been removed.</p>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-primary-glow btn-glow" style="margin-top:14px;">Browse all products</a>
                </div>
            <?php endif; ?>

        <?php elseif ($view === 'wishlist'): ?>
            <div class="reveal" style="margin-bottom:18px;">
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-ghost btn-glow" style="display:inline-flex;">Back to store</a>
            </div>
            <h2 class="reveal" style="margin:0 0 18px;">Your Wishlist</h2>
            <?php if (!empty($wishlistItems)): ?>
                <div class="product-grid reveal">
                    <?php foreach ($wishlistItems as $wish): ?>
                        <article class="product-card" style="cursor:pointer;" onclick="location.href='<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $wish['id']; ?>'" tabindex="0" onkeypress="if(event.key==='Enter')location.href='<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $wish['id']; ?>'">
                            <div class="card-img-wrap">
                                <?php if (!empty($wish['imagePath'])): ?>
                                    <img src="<?php echo escape($wish['imagePath']); ?>" alt="<?php echo escape($wish['name']); ?>">
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <h3><?php echo escape($wish['name']); ?></h3>
                                <div class="price-tag">K<?php echo number_format($wish['price'], 2); ?></div>
                                <div class="card-actions">
                                    <span class="btn-primary-glow btn-glow">View Product</span>
                                    <a class="btn-ghost btn-glow" href="<?php echo $_SERVER['PHP_SELF']; ?>?wishlist_remove=<?php echo $wish['id']; ?>" onclick="event.stopPropagation();">Remove</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state reveal">
                    <div class="empty-state-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3 9.24 3 10.91 3.81 12 5.09 13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    </div>
                    <h3>Your wishlist is empty</h3>
                    <p>Save items you love and review them anytime.</p>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-primary-glow btn-glow" style="margin-top:14px;">Start browsing</a>
                </div>
            <?php endif; ?>

        <?php elseif (!empty($search)): ?>
            <?php $searchTerm = '%' . $mysqli->real_escape_string($search) . '%'; ?>
            <?php $result = $mysqli->query("SELECT id, name, price, imagePath FROM products WHERE name LIKE '$searchTerm' OR description LIKE '$searchTerm'"); ?>
            <div class="reveal" style="margin-bottom:18px;">
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-ghost btn-glow" style="display:inline-flex;">Clear search</a>
            </div>
            <?php if ($result && $result->num_rows > 0): ?>
                <div style="margin-bottom:18px;" class="reveal">
                    <h2 style="margin:0;">Results for "<?php echo escape($search); ?>"</h2>
                    <p style="color:var(--ink-muted);margin:6px 0 0;">Found <?php echo $result->num_rows; ?> product(s)</p>
                </div>
                <div class="product-grid reveal">
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <article class="product-card" onclick="location.href='<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $row['id']; ?>'" tabindex="0" onkeypress="if(event.key==='Enter')location.href='<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $row['id']; ?>'" role="link">
                            <div class="card-img-wrap">
                                <?php if (!empty($row['imagePath'])): ?>
                                    <img src="<?php echo escape($row['imagePath']); ?>" alt="<?php echo escape($row['name']); ?>">
                                <?php endif; ?>
                                <?php if (in_array($row['id'], $wishlist, true)): ?>
                                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>?wishlist_remove=<?php echo $row['id']; ?>" class="wishlist-btn saved" onclick="event.stopPropagation();" title="Remove from wishlist"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg></a>
                                <?php else: ?>
                                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>?wishlist_add=<?php echo $row['id']; ?>" class="wishlist-btn" onclick="event.stopPropagation();" title="Add to wishlist"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg></a>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <h3><?php echo escape($row['name']); ?></h3>
                                <div class="price-tag">K<?php echo number_format($row['price'], 2); ?></div>
                                <div class="card-actions">
                                    <span class="btn-primary-glow btn-glow">View Details</span>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state reveal">
                    <div class="empty-state-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zM10.5 14A4.5 4.5 0 1 1 15 9.5 4.505 4.505 0 0 1 10.5 14z"/></svg>
                    </div>
                    <h3>No results found</h3>
                    <p>We couldn't find anything matching "<?php echo escape($search); ?>". Try different keywords.</p>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-primary-glow btn-glow" style="margin-top:14px;">View all products</a>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <?php $result = $mysqli->query('SELECT id, name, price, imagePath FROM products'); ?>
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="product-grid reveal">
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <article class="product-card" onclick="location.href='<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $row['id']; ?>'" tabindex="0" onkeypress="if(event.key==='Enter')location.href='<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $row['id']; ?>'" role="link">
                            <div class="card-img-wrap">
                                <?php if (!empty($row['imagePath'])): ?>
                                    <img src="<?php echo escape($row['imagePath']); ?>" alt="<?php echo escape($row['name']); ?>" loading="lazy">
                                <?php endif; ?>
                                <?php if (in_array($row['id'], $wishlist, true)): ?>
                                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>?wishlist_remove=<?php echo $row['id']; ?>" class="wishlist-btn saved" onclick="event.stopPropagation();" title="Remove from wishlist"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg></a>
                                <?php else: ?>
                                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>?wishlist_add=<?php echo $row['id']; ?>" class="wishlist-btn" onclick="event.stopPropagation();" title="Add to wishlist"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg></a>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <h3><?php echo escape($row['name']); ?></h3>
                                <div class="price-tag">K<?php echo number_format($row['price'], 2); ?></div>
                                <div class="card-actions">
                                    <span class="btn-primary-glow btn-glow">View Details</span>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state reveal">
                    <div class="empty-state-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M21 8V6a2 2 0 0 0-2-2h-4.5l-1-1h-5l-1 1H5a2 2 0 0 0-2 2v2h18zm0 2H3v8a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-8zm-11 2.5V18H8v-5.5l2-1 2 1z"/></svg>
                    </div>
                    <h3>No products available</h3>
                    <p>Check back soon for new arrivals.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        </main>

        <!-- Wishlist Sidebar -->
        <aside class="sidebar" id="wishlistSidebar" aria-label="Wishlist">
            <div class="sidebar-header">
                <h2>Your Wishlist</h2>
                <button class="close-sidebar" onclick="toggleSidebar()" aria-label="Close wishlist">✕</button>
            </div>
            <?php if ($checkoutContext === 'wishlist' && !empty($checkoutMessage)): ?>
                <div class="alert <?php echo $checkoutSuccess ? 'alert-success' : 'alert-error'; ?>"><?php echo escape($checkoutMessage); ?></div>
            <?php endif; ?>
            <?php if (!empty($wishlistItems)): ?>
                <?php foreach ($wishlistItems as $wishItem): ?>
                    <div class="wishlist-row">
                        <?php if (!empty($wishItem['imagePath'])): ?>
                            <img src="<?php echo escape($wishItem['imagePath']); ?>" alt="">
                        <?php else: ?>
                            <div style="width:64px;height:64px;border-radius:3px;border:1px solid var(--hairline);background:rgba(0,0,0,0.04);"></div>
                        <?php endif; ?>
                        <div>
                            <h4><?php echo escape($wishItem['name']); ?></h4>
                            <div class="price-tag">K<?php echo number_format($wishItem['price'], 2); ?></div>
                            <div style="display:flex;gap:8px;">
                                <a class="btn-ghost btn-glow" style="padding:6px 12px;font-size:12px;" href="<?php echo $_SERVER['PHP_SELF']; ?>?product_id=<?php echo $wishItem['id']; ?>">View</a>
                                <a class="btn-ghost btn-glow" style="padding:6px 12px;font-size:12px;" href="<?php echo $_SERVER['PHP_SELF']; ?>?wishlist_remove=<?php echo $wishItem['id']; ?>">Remove</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="payment-box">
                    <h4><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4H3V7zm18 6H3v5a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5zm-2-4H5v2h14V9z"/></svg></span>Pay for all wishlist items</h4>
                    <p style="color:var(--ink-muted);margin-bottom:18px;">Total for <?php echo count($wishlistItems); ?> item(s): <strong>K<?php echo number_format($wishlistTotal, 2); ?></strong></p>
                    <form method="post" class="payment-form" style="display:grid;gap:14px;">
                        <input type="hidden" name="checkout_wishlist" value="1">
                        <div class="input-group">
                            <label>Card Number</label>
                            <input type="text" name="card_number" placeholder="1234 5678 9012 3456" autocomplete="off" maxlength="19">
                        </div>
                        <div class="payment-grid">
                            <div class="input-group">
                                <label>Expiry (MM/YY)</label>
                                <input type="text" name="expiry" placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="input-group">
                                <label>CVV</label>
                                <input type="text" name="cvv" placeholder="123" maxlength="4">
                            </div>
                        </div>
                        <button type="submit" class="pay-btn">Pay K<?php echo number_format($wishlistTotal, 2); ?></button>
                    </form>
                </div>

            <?php else: ?>
                <div style="text-align:center;padding:40px 20px;color:var(--ink-muted);">
                    <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:10px;opacity:0.4;"><path d="M6 6h15l-1.5 9h-12z"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                    <p>Your wishlist is empty.</p>
                </div>
            <?php endif; ?>
        </aside>

        <button class="wishlist-count-icon" onclick="toggleSidebar()" aria-label="Open wishlist">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M7 4h-2l-1 2v2h2l3.6 7.59-1.35 2.45A1 1 0 0 0 10 20h8v-2H10.42a.25.25 0 0 1-.23-.15L11.1 17h6.45a1 1 0 0 0 .92-.62l1.58-4.25A1 1 0 0 0 19.2 10H7.21"/></svg>
            <span><?php echo count($wishlist); ?></span>
        </button>

        <!-- About -->
        <section id="about" class="reveal" style="margin-top:48px;">
            <div style="background:var(--canvas);border:1px solid var(--ink);border-radius:3px;padding:32px;">
                <h2 style="margin:0 0 10px;font-family:var(--font-display);font-weight:400;letter-spacing:0.03em;text-transform:uppercase;">About GH Store</h2>
                <p style="margin:0 0 14px;color:var(--ink-muted);line-height:1.7;">I worked retail for a very long time. In that time I noticed high demand for a bespoke online ordering system tailored to specific business needs.</p>
                <p style="margin:0;color:var(--ink-muted);line-height:1.7;">This e-commerce site is designed for such customers. Combined with all the other tools in this portfolio, it could form the foundation of a fully bespoke business system.</p>
            </div>
        </section>

        <!-- Contact CTA -->
        <section id="contact" class="reveal" style="margin-top:24px;">
            <div style="background:var(--canvas);border:1px solid var(--ink);border-radius:3px;padding:28px;display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;">
                <div style="flex:1;min-width:260px;">
                    <strong style="font-size:1.1rem;">Let's build something great</strong>
                    <p style="margin:6px 0 0;color:var(--ink-muted);">Available for freelance, contract or full-time work.</p>
                </div>
                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <a href="mailto:garysangwani@gmail.com" class="btn-primary-glow btn-glow" style="text-decoration:none;">Email me</a>
                    <a href="Contact.php" class="btn-ghost btn-glow" style="text-decoration:none;">Contact Form</a>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer style="margin-top: 36px; color: var(--ink-muted); font-size: 13px; text-align: center;">
            © <span id="year"></span> Gareth Harriott Freelance Developer<br>
            <a href="terms.php" style="color:var(--ink);text-decoration:underline;">Terms of Service</a>
        </footer>

    </div>

    <button id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Scroll to top">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>

    <script>
        document.getElementById('year').textContent = new Date().getFullYear();

        // Preloader
        window.addEventListener('load', () => {
            setTimeout(() => document.getElementById('loader').classList.add('hidden'), 300);
        });

        // Scroll reveal
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('visible'); });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

        // Scroll-to-top
        const scrollBtn = document.getElementById('scrollTop');
        window.addEventListener('scroll', () => scrollBtn.classList.toggle('visible', window.scrollY > 500));

        // Sidebar
        function toggleSidebar() {
            document.getElementById('wishlistSidebar').classList.toggle('open');
            document.querySelector('.sidebar-overlay').classList.toggle('open');
        }

        // Close mobile nav on link click
        document.querySelectorAll('.store-nav a').forEach(link => {
            link.addEventListener('click', () => document.querySelector('.store-nav').classList.remove('open'));
        });

        // Card number formatting
        document.querySelectorAll('input[name="card_number"]').forEach(input => {
            input.addEventListener('input', (e) => {
                let v = e.target.value.replace(/\D/g, '').slice(0,16);
                v = v.replace(/(.{4})/g, '$1 ').trim();
                e.target.value = v;
            });
        });

        // Expiry formatting
        document.querySelectorAll('input[name="expiry"]').forEach(input => {
            input.addEventListener('input', (e) => {
                let v = e.target.value.replace(/\D/g, '').slice(0,4);
                if (v.length >= 2) v = v.slice(0,2) + '/' + v.slice(2);
                e.target.value = v;
            });
        });
    </script>
</body>
</html>
<?php $mysqli->close(); ?>