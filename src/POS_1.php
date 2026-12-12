<?php
// Enable temporary error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database connection settings (InfinityFree)
include 'db.php';  // Include the database configuration file

$mysqli = new mysqli($host, $user, $password, $database);
if ($mysqli->connect_error) {
    die('Database connection failed: ' . $mysqli->connect_error);
}

function escape($val) {
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}

$message = '';
$status  = '';

// ----------------------------------------------------
// Handle Checkout Action (Reduces Stock & Logs Transaction)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $cartData = json_decode($_POST['cart_json'] ?? '[]', true);
    $payMethod = $_POST['payment_method'] ?? 'Cash';

    if (!empty($cartData)) {
        $totalAmount = 0;
        $receiptNo = 'REC-' . date('Ymd') . '-' . rand(1000, 9999);
        $validItems = [];

        $mysqli->begin_transaction();
        try {
            foreach ($cartData as $item) {
                $pId = intval($item['id']);
                $qty = intval($item['qty']);

                // Fetch current stock & price directly from DB to prevent client tampering
                $res = $mysqli->query("SELECT price, stock_qty, name FROM inventory WHERE id = {$pId}");
                if ($res && $row = $res->fetch_assoc()) {
                    if ($row['stock_qty'] >= $qty) {
                        $itemTotal = floatval($row['price']) * $qty;
                        $totalAmount += $itemTotal;

                        // Deduct Stock
                        $mysqli->query("UPDATE inventory SET stock_qty = stock_qty - {$qty} WHERE id = {$pId}");

                        $validItems[] = [
                            'id' => $pId,
                            'name' => $row['name'],
                            'price' => floatval($row['price']),
                            'qty' => $qty
                        ];
                    } else {
                        throw new Exception("Insufficient stock for item: " . $row['name']);
                    }
                }
            }

            // Record transaction
            $itemsJsonStr = json_encode($validItems);
            $stmt = $mysqli->prepare("INSERT INTO sales_transactions (receipt_no, items_json, total_amount, payment_method) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssds', $receiptNo, $itemsJsonStr, $totalAmount, $payMethod);
            $stmt->execute();
            $stmt->close();

            $mysqli->commit();

            // Set checkout receipt payload for printer modal
            $lastReceipt = [
                'receipt_no' => $receiptNo,
                'items' => $validItems,
                'total' => $totalAmount,
                'method' => $payMethod,
                'date' => date('Y-m-d H:i:s')
            ];
            $message = "Transaction successful! Receipt: {$receiptNo}";
            $status  = 'success';
        } catch (Exception $e) {
            $mysqli->rollback();
            $message = "Checkout Failed: " . $e->getMessage();
            $status  = 'error';
        }
    }
}

// ----------------------------------------------------
// Handle Add/Update Inventory Item
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_item') {
    $barcode  = trim($_POST['barcode']);
    $name     = trim($_POST['name']);
    $category = trim($_POST['category']);
    $price    = floatval($_POST['price']);
    $stock    = intval($_POST['stock_qty']);

    $stmt = $mysqli->prepare("INSERT INTO inventory (barcode, name, category, price, stock_qty) 
        VALUES (?, ?, ?, ?, ?) 
        ON DUPLICATE KEY UPDATE name=VALUES(name), category=VALUES(category), price=VALUES(price), stock_qty=stock_qty + VALUES(stock_qty)");
    $stmt->bind_param('sssdi', $barcode, $name, $category, $price, $stock);
    if ($stmt->execute()) {
        $message = "Inventory item '{$name}' saved/updated successfully!";
        $status  = 'success';
    } else {
        $message = "Error saving item: " . $mysqli->error;
        $status  = 'error';
    }
    $stmt->close();
}

// Fetch Inventory & Categories
$inventoryResult = $mysqli->query("SELECT * FROM inventory ORDER BY category, name ASC");
$items = [];
if ($inventoryResult) {
    while ($row = $inventoryResult->fetch_assoc()) {
        $items[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GH Cashier Terminal — Live inventory POS with real-time stock control and thermal receipt printing.">
    <meta name="theme-color" content="#ffffff">
    <title>Cashier POS Terminal & Inventory</title>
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
        body {
            margin: 0;
            background: var(--canvas);
            color: var(--ink);
            font-family: var(--font-body);
            display: block; /* reset land_css flex centering */
            padding: 20px;
        }

        ::selection { background: var(--ink); color: var(--canvas); }
        :focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }

        /* Preloader */
        #loader {
            position: fixed; inset: 0; z-index: 9999;
            background: var(--canvas);
            display: grid; place-items: center;
            transition: opacity 0.4s ease, visibility 0.4s ease;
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
            opacity: 0; transform: translateY(20px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* Header — flat white, ink rule, no shadows */
        .pos-header-wrap {
            position: sticky; top: 0; z-index: 100;
            background: var(--canvas);
            border-bottom: 1px solid var(--ink);
            padding: 14px 24px; margin-bottom: 28px;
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
        nav a.cta {
            background: var(--ink); color: var(--canvas);
            border-radius: 3px;
            font-family: var(--font-chrome); font-size: 16px; font-weight: 500; line-height: 1;
            padding: 14px 32px; height: 46px;
            display: inline-flex; align-items: center;
            text-decoration: none;
            box-shadow: none; /* reset land_css tinted shadow */
        }
        nav a.cta:hover { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); padding: 13px 31px; text-decoration: none; }



        /* Alerts — monochrome: outlined for success, inverted for error */
        .alert-message {
            padding: 14px 18px; border-radius: 0; margin-bottom: 20px;
            font-size: 14px; font-weight: 600;
            display: flex; align-items: center; gap: 10px; animation: slideDown 0.4s ease;
        }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .alert-message.success { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); }
        .alert-message.error { background: var(--ink); color: var(--canvas); border: 1px solid var(--ink); }

        /* POS Grid */
        .pos-grid { display: grid; grid-template-columns: 1.8fr 1.2fr; gap: 24px; margin-bottom: 32px; }
        @media (max-width: 990px) { .pos-grid { grid-template-columns: 1fr; } }

        /* Panel headings — uppercase display */
        .panel-title {
            font-family: var(--font-display); font-weight: 400;
            font-size: 24px; line-height: 1.2; letter-spacing: 0.04em;
            text-transform: uppercase; color: var(--ink);
            margin: 0 0 16px 0;
        }

        /* Product panel */
        .product-panel {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0;
            padding: 24px;
        }
        .search-bar {
            width: 100%; padding: 12px 16px 12px 44px; border-radius: 3px;
            border: 1px solid var(--hairline); background: var(--canvas);
            color: var(--ink); font-family: var(--font-chrome); font-size: 15px; line-height: 1;
            margin-bottom: 18px; transition: border-color 0.2s ease;
        }
        .search-bar:focus { outline: none; border-color: var(--ink); box-shadow: none; }
        .search-wrap { position: relative; }
        .search-wrap::before {
            content: ''; position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            width: 16px; height: 16px; opacity: 0.5; pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23000000' d='M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zM10.5 14A4.5 4.5 0 1 1 15 9.5 4.505 4.505 0 0 1 10.5 14z'/%3E%3C/svg%3E");
            background-size: 16px 16px; background-repeat: no-repeat;
        }

        .item-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px;
            max-height: 520px; overflow-y: auto; padding-right: 4px;
        }
        .item-grid::-webkit-scrollbar { width: 6px; }
        .item-grid::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.2); border-radius: 3px; }

        .product-card {
            background: var(--canvas); color: var(--ink);
            border: 1px solid var(--ink); border-radius: 0;
            padding: 16px 12px; cursor: pointer;
            transition: background 0.2s ease, color 0.2s ease;
            text-align: center;
        }
        .product-card:hover { background: var(--ink); color: var(--canvas); transform: none; box-shadow: none; }
        .product-card.out-of-stock { opacity: 0.4; pointer-events: none; }

        .product-title { font-weight: 700; font-size: 13px; margin-bottom: 8px; line-height: 1.3; color: var(--ink); }
        .product-price {
            font-family: var(--font-display); font-weight: 400;
            font-size: 17px; color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink); /* reset gradient text */
        }
        .product-stock { font-size: 11px; color: var(--ink-muted); margin-top: 6px; font-weight: 500; }
        .product-stock.low { color: var(--ink); font-weight: 700; }
        .product-card:hover .product-title,
        .product-card:hover .product-price,
        .product-card:hover .product-stock { color: var(--canvas); -webkit-text-fill-color: var(--canvas); }

        /* Cart panel */
        .cart-panel {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0;
            padding: 22px; display: flex; flex-direction: column; justify-content: space-between;
        }
        .cart-table { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 14px; }
        .cart-table th, .cart-table td { padding: 10px 6px; text-align: left; border-bottom: 1px solid var(--hairline); }
        .cart-table th { color: var(--ink-muted); font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; }

        .qty-btn {
            width: 26px; height: 26px; border-radius: 3px; border: 1px solid var(--ink);
            background: var(--canvas); color: var(--ink); cursor: pointer; font-size: 14px;
            font-family: var(--font-chrome);
            display: inline-flex; align-items: center; justify-content: center;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .qty-btn:hover { background: var(--ink); color: var(--canvas); }
        .remove-btn { color: var(--ink); background: none; border: none; cursor: pointer; font-size: 14px; padding: 2px 6px; transition: transform 0.15s; }
        .remove-btn:hover { transform: scale(1.2); }

        .cart-total-box {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0;
            padding: 18px; margin-top: 14px; text-align: right;
        }
        .cart-total-val {
            font-family: var(--font-display); font-weight: 400;
            font-size: 28px; color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink);
        }

        .pay-select {
            width: 100%; padding: 12px 14px; border-radius: 3px;
            background: var(--canvas); border: 1px solid var(--hairline);
            color: var(--ink); font-family: var(--font-chrome); font-size: 15px; line-height: 1;
            margin-top: 6px; cursor: pointer;
        }
        .pay-select:focus { outline: none; border-color: var(--ink); box-shadow: none; }
        .pay-select option { background: var(--canvas); color: var(--ink); }

        .checkout-btn {
            width: 100%; margin-top: 14px; padding: 14px 32px; height: 46px; border-radius: 3px;
            border: 1px solid var(--ink);
            background: var(--ink); color: var(--canvas);
            font-family: var(--font-chrome); font-weight: 500; font-size: 16px; line-height: 1;
            cursor: pointer; transition: background 0.15s ease, color 0.15s ease;
            box-shadow: none;
        }
        .checkout-btn:hover { background: var(--canvas); color: var(--ink); transform: none; box-shadow: none; }
        .checkout-btn:disabled { opacity: 0.4; cursor: not-allowed; }

        /* Panel + inventory section */
        .panel {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0; padding: 28px;
        }
        .inventory-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px;
            align-items: end;
        }
        .inv-input {
            width: 100%; padding: 12px 14px; border-radius: 3px;
            border: 1px solid var(--hairline); background: var(--canvas);
            color: var(--ink); font-family: var(--font-chrome); font-size: 15px; line-height: 1;
            transition: border-color 0.2s ease;
        }
        .inv-input:focus { outline: none; border-color: var(--ink); box-shadow: none; }
        .inv-label { display: block; font-size: 12px; color: var(--ink-muted); margin-bottom: 6px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.08em; }

        /* Buttons — flat black, 3px radius, Arial label, no shadow */
        .btn-glow {
            padding: 14px 32px; height: 46px; border-radius: 3px;
            border: 1px solid var(--ink);
            cursor: pointer;
            font-family: var(--font-chrome); font-size: 16px; font-weight: 500; line-height: 1;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
            transition: background 0.15s ease, color 0.15s ease;
            box-shadow: none;
        }
        .btn-glow.primary { background: var(--ink); color: var(--canvas); }
        .btn-glow.primary:hover { background: var(--canvas); color: var(--ink); transform: none; box-shadow: none; }
        .btn-glow.secondary { background: var(--canvas); color: var(--ink); }
        .btn-glow.secondary:hover { background: var(--ink); color: var(--canvas); }

        /* Receipt Modal — thermal paper is already ink-on-white */
        .receipt-modal {
            position: fixed; inset: 0; background: rgba(0,0,0,0.7);
            display: flex; align-items: center; justify-content: center; z-index: 9999;
        }
        .receipt-paper {
            background: #fff; color: #000; font-family: 'Courier New', Courier, monospace;
            width: 320px; padding: 24px; border-radius: 3px; margin: 0 auto;
        }
        .receipt-paper h3 { margin: 0 0 4px; font-size: 18px; letter-spacing: 2px; text-align: center; }
        .receipt-paper hr { border: none; border-top: 1px dashed #000; margin: 10px 0; }
        .receipt-paper table { width: 100%; font-size: 12px; color: #000; }
        .receipt-paper td { padding: 3px 0; }
        .receipt-total { font-weight: bold; font-size: 14px; text-align: right; margin-top: 8px; }

        .modal-actions {
            display: flex; gap: 10px; justify-content: center; margin-top: 18px;
        }

        @media print {
            body * { visibility: hidden; }
            .receipt-modal, .receipt-modal * { visibility: visible; }
            .receipt-modal { position: absolute; left: 0; top: 0; width: 100%; background: #fff; }
            .modal-actions { display: none !important; }
        }

        /* Floating cart — flat black square */
        #floatingCartBtn {
            position: fixed; bottom: 24px; right: 24px; z-index: 90;
            width: 56px; height: 56px; border-radius: 3px;
            background: var(--ink); color: var(--canvas);
            border: 1px solid var(--ink); cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: background 0.15s ease, color 0.15s ease;
        }
        #floatingCartBtn:hover { background: var(--canvas); color: var(--ink); transform: none; box-shadow: none; }
        #floatingCartBadge {
            position: absolute; top: -6px; right: -6px;
            min-width: 24px; height: 24px; padding: 0 6px;
            border-radius: 3px; background: #fff; color: #000;
            border: 2px solid var(--ink);
            font-size: 12px; font-weight: 700; display: flex;
            align-items: center; justify-content: center;
        }
        #floatingCartBtn svg { width: 28px; height: 28px; }

        /* Scroll top — flat black square */
        #scrollTop {
            position: fixed; bottom: 88px; right: 24px; z-index: 90;
            width: 44px; height: 44px; border-radius: 3px;
            background: var(--ink); color: var(--canvas);
            border: 1px solid var(--ink); cursor: pointer; font-size: 18px;
            display: grid; place-items: center;
            opacity: 0; transform: translateY(20px);
            transition: opacity 0.3s ease, transform 0.3s ease, background 0.15s ease, color 0.15s ease;
        }
        #scrollTop.visible { opacity: 1; transform: translateY(0); }
        #scrollTop:hover { background: var(--canvas); color: var(--ink); }

        /* Footer */
        footer { margin-top: 32px; padding-top: 20px; border-top: 1px solid var(--ink); color: var(--ink-muted); font-size: 13px; text-align: center; }
        footer a { color: var(--ink); text-decoration: underline; text-underline-offset: 3px; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body>

    <div id="loader"><div class="loader-ring"></div></div>

    <div class="container" role="main">

        <!-- Header -->
        <div class="pos-header-wrap reveal">
            <header style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
                <a class="brand" href="landing_page.php" style="text-decoration:none;color:inherit;display:flex;gap:12px;align-items:center;">
                    <span class="logo">GH</span>
                    <span>
                        <span class="brand-title">Cashier Terminal</span><br />
                        <span class="brand-sub">Live Inventory &amp; Billing</span>
                    </span>
                </a>
                <button class="menu-toggle" aria-label="Toggle menu" onclick="document.querySelector('.pos-nav').classList.toggle('open')">☰</button>
                <button id="cartBtn" class="menu-toggle" aria-label="Open cart panel" title="Open cart">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M7 4h-2l-1 2v2h2l3.6 7.59-1.35 2.45A1 1 0 0010 20h8v-2H10.42a.25.25 0 01-.23-.15L11.1 17h6.45a1 1 0 00.92-.62l1.58-4.25A1 1 0 0019.2 10H7.21" stroke="#000" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span id="cartCount" style="display:inline-block;min-width:18px;padding:2px 6px;border-radius:3px;background:#000;color:#fff;font-size:12px;margin-left:6px;">0</span>
                </button>
                <nav class="pos-nav" style="display:flex;align-items:center;">
                    <a href="landing_page.php" class="nav-link">Portfolio</a>
                    <a href="ecommerce.php" class="nav-link">Store</a>
                    <a href="salesBI.php" class="nav-link">Analytics</a>
                    <a href="inventory_manager.php" class="cta" style="margin-left:18px;">Inventory</a>
                </nav>
            </header>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-message <?php echo $status; ?> reveal visible">
                <?php echo escape($message); ?>
            </div>
        <?php endif; ?>

        <!-- POS Grid -->
        <div class="pos-grid reveal">
            <!-- Left: Product Catalog -->
            <div class="product-panel">
                <h2 class="panel-title"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" style="vertical-align:middle;margin-right:8px;"><path d="M21 16V8l-9-5-9 5v8l9 5 9-5z" stroke="#000" stroke-width="1" stroke-linejoin="round" stroke-linecap="round"/></svg> Store Products</h2>
                <div class="search-wrap">
                    <input type="text" id="searchInput" class="search-bar" placeholder="Search product name, barcode, or category..." onkeyup="filterProducts()" autocomplete="off">
                </div>

                <div class="item-grid" id="productGrid">
                    <?php foreach ($items as $itm): 
                        $isOutOfStock = intval($itm['stock_qty']) <= 0;
                    ?>
                        <div class="product-card <?php echo $isOutOfStock ? 'out-of-stock' : ''; ?>" 
                             data-id="<?php echo $itm['id']; ?>" 
                             data-name="<?php echo escape($itm['name']); ?>" 
                             data-price="<?php echo $itm['price']; ?>" 
                             data-stock="<?php echo $itm['stock_qty']; ?>"
                             data-search="<?php echo strtolower(escape($itm['name'] . ' ' . $itm['barcode'] . ' ' . $itm['category'])); ?>"
                             onclick="<?php echo $isOutOfStock ? '' : 'addToCart(this)'; ?>"
                             role="button" tabindex="0"
                             onkeypress="<?php echo $isOutOfStock ? '' : 'if(event.key===\'Enter\')addToCart(this)'; ?>">
                            <div class="product-title"><?php echo escape($itm['name']); ?></div>
                            <div class="product-price">K<?php echo number_format($itm['price'], 2); ?></div>
                            <div class="product-stock <?php echo $itm['stock_qty'] < 10 ? 'low' : ''; ?>">
                                <?php echo $isOutOfStock ? 'Out of Stock' : 'Stock: ' . $itm['stock_qty'] . ' | ' . escape($itm['category']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right: Cart Register -->
            <div class="cart-panel" id="checkoutSection">
                <div>
                    <h2 class="panel-title"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" style="vertical-align:middle;margin-right:8px;"><path d="M9 2h6v4H9zM3 7h18v13a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7z" stroke="#000" stroke-width="1" stroke-linejoin="round" stroke-linecap="round"/></svg> Current Order</h2>
                    <table class="cart-table">
                        <thead>
                            <tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th><th></th></tr>
                        </thead>
                        <tbody id="cartItems">
                            <tr><td colspan="5" style="color:#9aa4b2;text-align:center;padding:28px 0;">Cart is empty. Click items to add.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div>
                    <div class="cart-total-box">
                        <div style="font-size:12px;color:#999999;text-transform:uppercase;letter-spacing:0.08em;font-weight:700;">Grand Total</div>
                        <div class="cart-total-val" id="cartGrandTotal">K0.00</div>
                    </div>

                    <form action="" method="post" onsubmit="return validateCheckout(event)">
                        <input type="hidden" name="action" value="checkout">
                        <input type="hidden" name="cart_json" id="cartJsonInput">
                        
                        <div style="margin:14px 0 4px;">
                            <label style="font-size:12px;color:#999999;text-transform:uppercase;font-weight:700;letter-spacing:0.05em;">Payment Method</label>
                            <select name="payment_method" class="pay-select">
                                <option value="Cash">Cash</option>
                                <option value="Card">Credit/Debit Card</option>
                                <option value="Mobile Money">Mobile Money</option>
                            </select>
                        </div>

                        <button type="submit" class="checkout-btn" id="checkoutBtn">Complete Checkout</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Inventory Add/Update Section -->
        <section class="reveal" style="margin-top: 8px;">
            <div class="panel">
                <h3 class="panel-title"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" style="vertical-align:middle;margin-right:8px;"><path d="M12 5v14M5 12h14" stroke="#000" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"/></svg> Add / Restock Inventory Item</h3>
                <form action="" method="post" class="inventory-grid">
                    <input type="hidden" name="action" value="save_item">
                    <div>
                        <span class="inv-label">Barcode</span>
                        <input type="text" name="barcode" placeholder="BC1021" required class="inv-input">
                    </div>
                    <div>
                        <span class="inv-label">Product Name</span>
                        <input type="text" name="name" placeholder="Item Name" required class="inv-input">
                    </div>
                    <div>
                        <span class="inv-label">Category</span>
                        <input type="text" name="category" placeholder="Biscuits / Beverages" required class="inv-input">
                    </div>
                    <div>
                        <span class="inv-label">Price (K)</span>
                        <input type="number" step="0.01" name="price" placeholder="25.00" required class="inv-input">
                    </div>
                    <div>
                        <span class="inv-label">Stock Qty</span>
                        <input type="number" name="stock_qty" placeholder="50" required class="inv-input">
                    </div>
                    <div>
                        <span class="inv-label">&nbsp;</span>
                        <button type="submit" class="btn-glow primary" style="width:100%;justify-content:center;">Save Stock</button>
                    </div>
                </form>

                <div style="margin-top:18px;">
                    <a href="inventory_manager.php" class="btn-glow secondary" style="width:100%;justify-content:center;">Open Full Inventory Manager →</a>
                </div>
            </div>
        </section>

        <!-- About -->
        <section id="about" class="reveal" style="margin-top:32px;">
            <div class="panel">
                <h2 class="panel-title">About</h2>
                <p style="margin:0 0 14px;color:#999999;line-height:1.7;">I worked retail for a very long time. In that time I noticed a few problems with the POS systems that were used — they weren't bespoke and didn't work across shops, making inventory management impossible.</p>
                <p style="margin:0;color:#999999;line-height:1.7;">This Point of Sale is designed for customers who need that much more control. In combination with all the other tools displayed, it could make for a fully bespoke system.</p>
            </div>
        </section>

        <!-- Contact -->
        <section id="contact" class="reveal" style="margin-top:20px;">
            <div class="panel" style="display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;padding:24px;">
                <div style="flex:1;min-width:260px;">
                    <strong class="panel-title" style="margin:0;">Let's build something great</strong>
                    <p style="margin:6px 0 0;color:#999999;">Available for freelance, contract or full-time work.</p>
                </div>
                <div>
                    <a href="mailto:garysangwani@gmail.com" class="btn-glow primary" style="text-decoration:none;">Email me</a>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer>
            © <span id="year"></span> Gareth Harriott Freelance Developer<br>
            <a href="terms.php">Terms of Service</a>
        </footer>

    </div>

    <!-- Thermal Receipt Generator Modal -->
    <?php if (isset($lastReceipt)): ?>
    <div class="receipt-modal" id="receiptModal">
        <div style="text-align:center;">
            <div class="receipt-paper">
                <h3>GH STORE</h3>
                <div style="font-size:11px;text-align:center;color:#666666;">Point of Sale Receipt</div>
                <hr>
                <div style="font-size:11px;text-align:left;line-height:1.6;color:#000;">
                    <div><strong>No:</strong> <?php echo $lastReceipt['receipt_no']; ?></div>
                    <div><strong>Date:</strong> <?php echo $lastReceipt['date']; ?></div>
                    <div><strong>Pay:</strong> <?php echo $lastReceipt['method']; ?></div>
                </div>
                <hr>
                <table>
                    <?php foreach ($lastReceipt['items'] as $rItem): ?>
                        <tr>
                            <td><?php echo escape($rItem['name']); ?> x<?php echo $rItem['qty']; ?></td>
                            <td style="text-align:right;">K<?php echo number_format($rItem['price'] * $rItem['qty'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <hr>
                <div class="receipt-total">TOTAL: K<?php echo number_format($lastReceipt['total'], 2); ?></div>
                <hr>
                <div style="font-size:10px;text-align:center;color:#666666;">Thank you for shopping with us!</div>
            </div>
            
                <div class="modal-actions no-print">
                <button class="btn-glow primary" onclick="window.print()"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" style="vertical-align:middle;margin-right:8px;"><path d="M6 9V2h12v7M6 14H4a2 2 0 0 0-2 2v3h20v-3a2 2 0 0 0-2-2h-2" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"/></svg> Print Receipt</button>
                <button class="btn-glow secondary" onclick="document.getElementById('receiptModal').style.display='none'">Close</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <button id="floatingCartBtn" onclick="document.getElementById('checkoutSection').scrollIntoView({behavior:'smooth'})" aria-label="View cart and checkout" title="View cart">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M7 4h-2l-1 2v2h2l3.6 7.59-1.35 2.45A1 1 0 0010 20h8v-2H10.42a.25.25 0 01-.23-.15L11.1 17h6.45a1 1 0 00.92-.62l1.58-4.25A1 1 0 0019.2 10H7.21" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
        </svg>
        <span id="floatingCartBadge" style="display:none;">0</span>
    </button>

    <button id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Scroll to top">↑</button>

    <script>
        document.getElementById('year').textContent = new Date().getFullYear();

        // Preloader
        window.addEventListener('load', () => {
            setTimeout(() => document.getElementById('loader').classList.add('hidden'), 250);
        });

        // Scroll reveal
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('visible'); });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

        // Scroll-to-top
        const scrollBtn = document.getElementById('scrollTop');
        window.addEventListener('scroll', () => scrollBtn.classList.toggle('visible', window.scrollY > 500));

        // Mobile nav
        document.querySelectorAll('.pos-nav a').forEach(link => {
            link.addEventListener('click', () => document.querySelector('.pos-nav').classList.remove('open'));
        });

        // ============================================
        // ORIGINAL CART ENGINE — PRESERVED EXACTLY
        // ============================================
        let cart = [];

        function filterProducts() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.product-card');
            cards.forEach(card => {
                const searchData = card.getAttribute('data-search');
                card.style.display = searchData.includes(query) ? 'block' : 'none';
            });
        }

        function addToCart(card) {
            const id = parseInt(card.getAttribute('data-id'));
            const name = card.getAttribute('data-name');
            const price = parseFloat(card.getAttribute('data-price'));
            const maxStock = parseInt(card.getAttribute('data-stock'));

            const existing = cart.find(item => item.id === id);
            if (existing) {
                if (existing.qty < maxStock) {
                    existing.qty++;
                } else {
                    alert('Cannot add more. Stock limit reached!');
                }
            } else {
                if (maxStock > 0) {
                    cart.push({ id, name, price, qty: 1, maxStock });
                } else {
                    alert('Item is out of stock!');
                }
            }
            updateCartUI();
        }

        function updateQty(id, delta) {
            const item = cart.find(i => i.id === id);
            if (item) {
                item.qty += delta;
                if (item.qty <= 0) {
                    cart = cart.filter(i => i.id !== id);
                } else if (item.qty > item.maxStock) {
                    item.qty = item.maxStock;
                    alert('Max stock reached!');
                }
            }
            updateCartUI();
        }

        function removeItem(id) {
            cart = cart.filter(i => i.id !== id);
            updateCartUI();
        }

        function updateCartUI() {
            const tbody = document.getElementById('cartItems');
            const grandTotalEl = document.getElementById('cartGrandTotal');
            const cartJsonInput = document.getElementById('cartJsonInput');
            const checkoutBtn = document.getElementById('checkoutBtn');
            const cartCountEl = document.getElementById('cartCount');
            const floatingBadge = document.getElementById('floatingCartBadge');

            // Calculate total items in cart
            const totalItems = cart.reduce((sum, item) => sum + item.qty, 0);
            cartCountEl.textContent = totalItems;
            
            // Update floating cart button badge
            if (totalItems > 0) {
                floatingBadge.textContent = totalItems;
                floatingBadge.style.display = 'flex';
            } else {
                floatingBadge.style.display = 'none';
            }

            if (cart.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="color:#999999;text-align:center;padding:28px 0;">Cart is empty. Click items to add.</td></tr>';
                grandTotalEl.textContent = 'K0.00';
                cartJsonInput.value = '[]';
                checkoutBtn.disabled = true;
                checkoutBtn.style.opacity = '0.5';
                return;
            }

            let html = '';
            let total = 0;

            cart.forEach(item => {
                const itemTotal = item.price * item.qty;
                total += itemTotal;
                html += `
                    <tr>
                        <td><strong>${item.name}</strong></td>
                        <td>
                            <button class="qty-btn" onclick="updateQty(${item.id}, -1)" aria-label="Decrease quantity">−</button>
                            <span style="margin:0 6px;font-weight:600;">${item.qty}</span>
                            <button class="qty-btn" onclick="updateQty(${item.id}, 1)" aria-label="Increase quantity">+</button>
                        </td>
                        <td>K${item.price.toFixed(2)}</td>
                        <td style="font-weight:700;">K${itemTotal.toFixed(2)}</td>
                        <td><button class="remove-btn" onclick="removeItem(${item.id})" aria-label="Remove item">✕</button></td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;
            grandTotalEl.textContent = 'K' + total.toFixed(2);
            cartJsonInput.value = JSON.stringify(cart);
            checkoutBtn.disabled = false;
            checkoutBtn.style.opacity = '1';
        }

        function validateCheckout(e) {
            if (cart.length === 0) {
                e.preventDefault();
                alert('Cart is empty! Select at least one product.');
                return false;
            }
            return true;
        }

        // Init checkout button state
        updateCartUI();
    </script>
</body>
</html>
<?php $mysqli->close(); ?>
