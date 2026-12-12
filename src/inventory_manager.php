<?php

// Enable temporary error reporting for debugging on InfinityFree
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database configuration (InfinityFree)
include 'db.php';

$mysqli = new mysqli($host, $user, $password, $database);
if ($mysqli->connect_error) {
    die('Database connection failed: ' . $mysqli->connect_error);
}

function escape($val) {
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}

// ----------------------------------------------------
// API Handler for Sales Over Time Chart (JSON)
// ----------------------------------------------------
if (isset($_GET['api']) && $_GET['api'] == '1') {
    header('Content-Type: application/json; charset=utf-8');
    $res = $mysqli->query("SELECT DATE(created_at) as sale_date, SUM(total_amount) as daily_total FROM sales_transactions GROUP BY DATE(created_at) ORDER BY sale_date ASC LIMIT 30");
    $labels = []; $data = [];
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $labels[] = $row['sale_date'];
            $data[]   = floatval($row['daily_total']);
        }
    }
    echo json_encode([
        'labels' => $labels,
        'datasets' => [[
            'label' => 'Daily Revenue (K)',
            'data' => $data,
            'borderColor' => '#000000',
            'backgroundColor' => 'rgba(0, 0, 0, 0.08)',
            'fill' => true,
            'tension' => 0.3
        ]]
    ]);
    exit;
}

$message = '';
$status  = '';

// ----------------------------------------------------
// 1. Handle Single Product Save / Update
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_product') {
    $id       = intval($_POST['id'] ?? 0);
    $barcode  = trim($_POST['barcode']);
    $name     = trim($_POST['name']);
    $category = trim($_POST['category']);
    $price    = floatval($_POST['price']);
    $stock    = intval($_POST['stock_qty']);

    if ($id > 0) {
        $stmt = $mysqli->prepare("UPDATE inventory SET barcode = ?, name = ?, category = ?, price = ?, stock_qty = ? WHERE id = ?");
        $stmt->bind_param('sssdii', $barcode, $name, $category, $price, $stock, $id);
        if ($stmt->execute()) {
            $message = "Product '{$name}' updated successfully!";
            $status  = 'success';
        } else {
            $message = "Error updating product: " . $mysqli->error;
            $status  = 'error';
        }
        $stmt->close();
    } else {
        $stmt = $mysqli->prepare("INSERT INTO inventory (barcode, name, category, price, stock_qty) 
            VALUES (?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE name=VALUES(name), category=VALUES(category), price=VALUES(price), stock_qty=stock_qty + VALUES(stock_qty)");
        $stmt->bind_param('sssdi', $barcode, $name, $category, $price, $stock);
        if ($stmt->execute()) {
            $message = "Product '{$name}' added/restocked successfully!";
            $status  = 'success';
        } else {
            $message = "Error adding product: " . $mysqli->error;
            $status  = 'error';
        }
        $stmt->close();
    }
}

// ----------------------------------------------------
// 2. Handle Delete Product
// ----------------------------------------------------
if (isset($_GET['delete_id'])) {
    $deleteId = intval($_GET['delete_id']);
    if ($deleteId > 0) {
        $mysqli->query("DELETE FROM inventory WHERE id = {$deleteId}");
        $message = "Product removed from inventory.";
        $status  = 'success';
    }
}

// ----------------------------------------------------
// 3. Handle Bulk CSV Upload
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['inventory_csv'])) {
    $file = $_FILES['inventory_csv'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error uploading CSV file.';
        $status  = 'error';
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            $message = 'Invalid format. Please upload a .csv file.';
            $status  = 'error';
        } else {
            if (($handle = fopen($file['tmp_name'], 'r')) !== FALSE) {
                fgetcsv($handle, 2000, ','); // Skip header row
                $importedCount = 0;

                $stmt = $mysqli->prepare("INSERT INTO inventory (barcode, name, category, price, stock_qty) 
                    VALUES (?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE name=VALUES(name), category=VALUES(category), price=VALUES(price), stock_qty=VALUES(stock_qty)");

                while (($row = fgetcsv($handle, 2000, ',')) !== FALSE) {
                    if (count($row) < 4) continue;

                    $barcode  = trim($row[0]);
                    $name     = trim($row[1]);
                    $category = trim($row[2] ?? 'General');
                    $price    = floatval($row[3] ?? 0);
                    $stock    = intval($row[4] ?? 0);

                    if (!empty($barcode) && !empty($name)) {
                        $stmt->bind_param('sssdi', $barcode, $name, $category, $price, $stock);
                        if ($stmt->execute()) $importedCount++;
                    }
                }
                fclose($handle);
                $stmt->close();

                $message = "Bulk import complete! Successfully processed {$importedCount} inventory items.";
                $status  = 'success';
            }
        }
    }
}

// Fetch Inventory & Transactions Data
$inventoryResult = $mysqli->query("SELECT * FROM inventory ORDER BY category ASC, name ASC");
$inventoryCount  = $inventoryResult ? $inventoryResult->num_rows : 0;

$salesResult = $mysqli->query("SELECT * FROM sales_transactions ORDER BY created_at DESC LIMIT 50");
$salesSummary = $mysqli->query("SELECT COUNT(*) as total_orders, SUM(total_amount) as grand_revenue FROM sales_transactions")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GH Inventory & Sales Manager — Real-time stock control, CSV bulk import, and sales receipt tracking.">
    <meta name="theme-color" content="#ffffff">
    <title>Inventory & Sales Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="land_css.css">
    <!-- adidas design system — pure black-on-white monochrome, Anton/Inter type, Arial chrome, 3px radius. -->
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

        html { scroll-behavior: smooth; }

        body {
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
        .inv-header-wrap {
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
            box-sizing: border-box;
        }
        nav a.cta:hover { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); padding: 13px 31px; text-decoration: none; }

        @media (max-width: 720px) {
            .menu-toggle { display: block; }
            .inv-nav {
                position: absolute; top: 72px; right: 16px; z-index: 99;
                flex-direction: column; align-items: stretch;
                background: var(--canvas); border: 1px solid var(--ink); border-radius: 0;
                padding: 8px; min-width: 200px;
                transform: scale(0.96); opacity: 0; pointer-events: none;
                transition: all 0.25s ease;
            }
            .inv-nav.open { transform: scale(1); opacity: 1; pointer-events: all; }
            .inv-nav a { margin: 4px 0; }
            .inv-nav a.cta { margin: 8px 0 0 0; text-align: center; justify-content: center; }
        }

        /* KPI Cards — flat, ink-bordered, invert on hover */
        .grid-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 28px; }
        .kpi-card {
            background: var(--canvas); color: var(--ink);
            border: 1px solid var(--ink); border-radius: 0;
            padding: 22px;
            transition: background 0.2s ease, color 0.2s ease;
        }
        .kpi-card:hover { background: var(--ink); color: var(--canvas); }
        .kpi-title { font-size: 12px; color: var(--ink-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.08em; }
        .kpi-value {
            font-family: var(--font-display); font-weight: 400;
            font-size: 32px; line-height: 1; margin-top: 10px;
            color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink); /* reset gradient text */
        }
        .kpi-card:hover .kpi-title { color: rgba(255,255,255,0.7); }
        .kpi-card:hover .kpi-value { color: var(--canvas); -webkit-text-fill-color: var(--canvas); }

        /* Upload card — dashed hairline, ink on hover */
        .upload-card {
            background: var(--canvas);
            border: 2px dashed var(--hairline); border-radius: 0;
            padding: 32px; margin-bottom: 28px; text-align: center;
            transition: border-color 0.2s ease;
        }
        .upload-card:hover { border-color: var(--ink); }
        .file-custom-btn {
            background: var(--canvas); border: 1px solid var(--ink); border-radius: 3px;
            color: var(--ink);
            font-family: var(--font-chrome); font-size: 16px; font-weight: 500; line-height: 1;
            padding: 14px 32px; height: 46px; cursor: pointer;
            display: inline-flex; align-items: center; gap: 8px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .file-custom-btn:hover { background: var(--ink); color: var(--canvas); }

        /* Buttons — flat black, 3px radius, Arial label, no shadow */
        .btn-glow {
            padding: 14px 32px; height: 46px; border-radius: 3px;
            border: 1px solid var(--ink);
            cursor: pointer;
            font-family: var(--font-chrome); font-size: 16px; font-weight: 500; line-height: 1;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
            transition: background 0.15s ease, color 0.15s ease;
            box-shadow: none; /* reset land_css tinted shadow */
        }
        .btn-glow.primary { background: var(--ink); color: var(--canvas); }
        .btn-glow.primary:hover { background: var(--canvas); color: var(--ink); transform: none; box-shadow: none; }
        .btn-glow.secondary { background: var(--canvas); color: var(--ink); }
        .btn-glow.secondary:hover { background: var(--ink); color: var(--canvas); }

        /* Grid split */
        .grid-split { display: grid; grid-template-columns: 1fr 2fr; gap: 24px; margin-bottom: 32px; }
        @media (max-width: 900px) { .grid-split { grid-template-columns: 1fr; } }

        /* Form box */
        .form-box {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0; padding: 26px;
        }
        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block; font-size: 12px; color: var(--ink-muted); margin-bottom: 6px;
            text-transform: uppercase; font-weight: 700; letter-spacing: 0.08em;
        }
        .form-group input {
            width: 100%; padding: 12px 14px; border-radius: 3px;
            background: var(--canvas); border: 1px solid var(--hairline);
            color: var(--ink); font-family: var(--font-chrome); font-size: 15px; line-height: 1;
            transition: border-color 0.2s ease;
        }
        .form-group input:focus { outline: none; border-color: var(--ink); box-shadow: none; }
        .form-group input::placeholder { color: var(--ink-muted); }

        /* Search */
        .search-wrap { position: relative; }
        .search-bar {
            width: 100%; padding: 12px 16px 12px 44px; border-radius: 3px;
            border: 1px solid var(--hairline); background: var(--canvas);
            color: var(--ink); font-family: var(--font-chrome); font-size: 15px; line-height: 1;
            margin-bottom: 16px; transition: border-color 0.2s ease;
        }
        .search-bar:focus { outline: none; border-color: var(--ink); box-shadow: none; }
        .search-wrap::before { content: '🔍'; position: absolute; left: 14px; top: 50%; transform: translateY(-50%); opacity: 0.5; font-size: 14px; pointer-events: none; }

        /* Tables — print-style ruled rows */
        .data-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .data-table th, .data-table td { padding: 12px 10px; text-align: left; border-bottom: 1px solid var(--hairline); }
        .data-table thead th { border-bottom: 1px solid var(--ink); color: var(--ink-muted); font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; }
        .data-table tbody tr { transition: background 0.15s; }
        .data-table tbody tr:hover { background: rgba(0,0,0,0.04); }

        /* Chips & codes */
        .code-chip { background: rgba(0,0,0,0.05); padding: 3px 8px; border-radius: 3px; font-size: 12px; }        .chip {
            background: var(--canvas); border: 1px solid var(--ink); border-radius: 3px;
            padding: 5px 10px; font-size: 12px; font-weight: 600;
            font-family: var(--font-chrome); display: inline-block;
        }
        .low-stock {
            background: var(--ink); color: var(--canvas);
            font-weight: bold; padding: 3px 8px; display: inline-block;
        }

        /* Action buttons */
        .btn-sm {
            padding: 8px 14px; font-size: 13px; border-radius: 3px; cursor: pointer;
            text-decoration: none; display: inline-flex; align-items: center; gap: 4px;
            font-family: var(--font-chrome); font-weight: 500; line-height: 1;
            transition: all 0.15s ease; border: 1px solid var(--ink);
        }
        .btn-edit { background: var(--canvas); color: var(--ink); }
        .btn-edit:hover { background: var(--ink); color: var(--canvas); transform: none; }
        .btn-delete { background: var(--ink); color: var(--canvas); margin-left: 6px; }
        .btn-delete:hover { background: var(--canvas); color: var(--ink); transform: none; }

        /* Alerts — monochrome: outlined for success, inverted for error */
        .alert-message {
            padding: 14px 18px; border-radius: 0; margin-bottom: 20px;
            font-size: 14px; font-weight: 600;
            display: flex; align-items: center; gap: 10px; animation: slideDown 0.4s ease;
        }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .alert-message.success { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); }
        .alert-message.error { background: var(--ink); color: var(--canvas); border: 1px solid var(--ink); }

        /* Hero card — flat bordered panel */
        .hero-card {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0; padding: 24px;
        }

        /* Scroll top — flat black square, 3px radius */
        #scrollTop {
            position: fixed; bottom: 20px; right: 20px; z-index: 90;
            width: 46px; height: 46px; border-radius: 3px;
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
        <div class="inv-header-wrap reveal">
            <header style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
                <a class="brand" href="landing_page.php" style="text-decoration:none;color:inherit;display:flex;gap:12px;align-items:center;">
                    <span class="logo">GH</span>
                    <span>
                        <span class="brand-title">Stock &amp; Receipts Control</span><br />
                        <span class="brand-sub">Catalog, Sales &amp; Receipts Tracker</span>
                    </span>
                </a>
                <button class="menu-toggle" aria-label="Toggle menu" onclick="document.querySelector('.inv-nav').classList.toggle('open')">☰</button>
                <nav class="inv-nav" style="display:flex;align-items:center;">
                    <a href="landing_page.php" class="nav-link">Portfolio</a>
                    <a href="Contact.php" class="nav-link">Contact Us</a>
                    <a href="POS_1.php" class="cta" style="margin-left:16px;">Cashier POS</a>
                </nav>
            </header>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-message <?php echo $status; ?> reveal visible">
                <?php echo $status === 'success' ? '✓' : '✕'; ?> <?php echo escape($message); ?>
            </div>
        <?php endif; ?>

        <!-- Overall KPI Header -->
        <div class="grid-kpi reveal">
            <div class="kpi-card">
                <div class="kpi-title">Catalog Items</div>
                <div class="kpi-value"><?php echo number_format($inventoryCount); ?> SKUs</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Total Orders Processed</div>
                <div class="kpi-value"><?php echo number_format($salesSummary['total_orders'] ?? 0); ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Grand Total Sales Revenue</div>
                <div class="kpi-value">K<?php echo number_format($salesSummary['grand_revenue'] ?? 0, 2); ?></div>
            </div>
        </div>

        <!-- Bulk CSV Upload Box -->
        <section class="upload-card reveal">
            <h2 style="margin: 0 0 8px 0;">Bulk Upload Inventory (CSV)</h2>
            <p style="margin: 0 0 16px 0; color: #999999; font-size: 14px;">
                Upload a CSV with columns: <code style="background:rgba(0,0,0,0.05);padding:2px 8px;border-radius:3px;">Barcode, Product Name, Category, Price, Stock Quantity</code>
            </p>
            <form action="" method="post" enctype="multipart/form-data" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;justify-content:center;">
                <label class="file-custom-btn">
                    📁 <span id="file-label">Choose CSV File</span>
                    <input type="file" name="inventory_csv" accept=".csv" required style="display:none;" onchange="document.getElementById('file-label').textContent = this.files[0].name;">
                </label>
                <button type="submit" class="btn-glow primary">Process Bulk Upload</button>
            </form>
        </section>

        <div class="grid-split reveal">
            <!-- Left Panel: Single Product Entry Form -->
            <div class="form-box">
                <h3 id="formTitle" style="margin:0 0 18px 0;">Add Individual Product</h3>
                <form action="" method="post" id="productForm">
                    <input type="hidden" name="action" value="save_product">
                    <input type="hidden" name="id" id="prod_id" value="0">

                    <div class="form-group">
                        <label>Barcode / SKU</label>
                        <input type="text" name="barcode" id="prod_barcode" placeholder="BC1021" required>
                    </div>
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="name" id="prod_name" placeholder="Item Name" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" id="prod_category" placeholder="Biscuits / Beverages" required>
                    </div>
                    <div class="form-group">
                        <label>Price (K)</label>
                        <input type="number" step="0.01" name="price" id="prod_price" placeholder="25.00" required>
                    </div>
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock_qty" id="prod_stock" placeholder="100" required>
                    </div>

                    <div style="display:flex; gap:8px; margin-top:20px;">
                        <button type="submit" class="btn-glow primary" style="flex:1;justify-content:center;">Save Product</button>
                        <button type="button" class="btn-glow secondary" id="cancelEditBtn" style="display:none;" onclick="resetForm()">Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Right Panel: Inventory List & Search -->
            <div class="hero-card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;flex-wrap:wrap;gap:10px;">
                    <h2 style="margin:0;">Product Catalog</h2>
                    <span style="font-weight:800;"><?php echo $inventoryCount; ?> Items Total</span>
                </div>

                <div class="search-wrap">
                    <input type="text" id="searchInput" class="search-bar" placeholder="Search by barcode, product name, or category..." onkeyup="filterInventory()">
                </div>

                <div style="max-height: 480px; overflow-y: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Barcode</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="inventoryTable">
                            <?php if ($inventoryResult && $inventoryResult->num_rows > 0): ?>
                                <?php while ($row = $inventoryResult->fetch_assoc()): ?>
                                    <tr class="inv-row" data-search="<?php echo strtolower(escape($row['barcode'] . ' ' . $row['name'] . ' ' . $row['category'])); ?>">
                                        <td><code class="code-chip"><?php echo escape($row['barcode']); ?></code></td>
                                        <td><strong><?php echo escape($row['name']); ?></strong></td>
                                        <td><?php echo escape($row['category']); ?></td>
                                        <td style="font-weight:700;">K<?php echo number_format($row['price'], 2); ?></td>
                                        <td>
                                            <?php if ($row['stock_qty'] < 10): ?>
                                                <span class="low-stock"><?php echo $row['stock_qty']; ?></span>
                                            <?php else: ?>
                                                <?php echo $row['stock_qty']; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn-sm btn-edit" onclick="editProduct(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)">Edit</button>
                                            <a href="inventory_manager.php?delete_id=<?php echo $row['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this product?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="color:#999999; text-align:center; padding: 28px 0;">No products in database. Add one or upload a CSV above.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sales Receipts & History Lookup Section -->
        <section class="hero-card reveal" style="margin-top: 32px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;flex-wrap:wrap;gap:10px;">
                <h2 style="margin: 0;">🧾 Sales Receipts &amp; Transaction History</h2>
                <div class="search-wrap" style="margin-bottom:0;flex:1;max-width:380px;">
                    <input type="text" id="receiptSearch" class="search-bar" placeholder="Search by Receipt Number or Payment Method..." onkeyup="filterReceipts()" style="margin-bottom:0;">
                </div>
            </div>

            <div style="max-height: 400px; overflow-y: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Receipt No</th>
                            <th>Date &amp; Time</th>
                            <th>Payment Method</th>
                            <th>Items Purchased</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody id="receiptsTable">
                        <?php if ($salesResult && $salesResult->num_rows > 0): ?>
                            <?php while ($sRow = $salesResult->fetch_assoc()): 
                                $itemsList = json_decode($sRow['items_json'], true) ?? [];
                                $itemsSummary = [];
                                foreach ($itemsList as $i) {
                                    $itemsSummary[] = escape($i['name'] ?? 'Item') . ' (x' . ($i['qty'] ?? 1) . ')';
                                }
                            ?>
                                <tr class="receipt-row" data-search="<?php echo strtolower(escape($sRow['receipt_no'] . ' ' . $sRow['payment_method'])); ?>">
                                    <td><code class="code-chip"><strong><?php echo escape($sRow['receipt_no']); ?></strong></code></td>
                                    <td><?php echo escape($sRow['created_at']); ?></td>
                                    <td><span class="chip"><?php echo escape($sRow['payment_method']); ?></span></td>
                                    <td style="font-size: 12px; color: #999999;"><?php echo implode(', ', $itemsSummary); ?></td>
                                    <td style="font-weight:800;">K<?php echo number_format($sRow['total_amount'], 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="color:#999999; text-align:center; padding: 28px 0;">No sales receipts recorded yet. Process an order using the POS terminal.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="about" style="margin-top:32px" class="reveal">
            <div class="hero-card">
                <h2 style="margin:0 0 10px 0">About</h2>
                <p style="margin:0 0 14px 0;color:#999999;line-height:1.7">I worked retail for a very long time. In that time I noticed a few problems with the POS systems that were used — they weren't bespoke and didn't work across shops, making inventory management impossible.</p>
                <p style="margin:0;color:#999999;line-height:1.7">This Point of Sale is designed for customers who need that much more control. This in combination with all the other tools displayed could make for a bespoke system.</p>
            </div>
        </section>

        <section id="contact" style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;gap:18px" class="reveal">
            <div style="background:var(--canvas);border:1px solid var(--ink);border-radius:0;padding:16px;flex:1">
                <strong>Let's build something great</strong>
                <p style="margin:6px 0 0 0;color:#999999">Available for freelance, contract or full-time work.</p>
            </div>
            <div>
                <a href="mailto:garysangwani@gmail.com" class="btn-glow primary" style="text-decoration:none;display:inline-block;">Email me</a>
            </div>
        </section>

        <footer class="reveal">
            © <span id="year"></span> Gareth Harriott Freelance Developer <br>
            <a href="terms.php">Terms of Service</a>
        </footer>

    </div>

    <button id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Scroll to top">↑</button>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        // Mobile nav
        document.querySelectorAll('.inv-nav a').forEach(link => {
            link.addEventListener('click', () => document.querySelector('.inv-nav').classList.remove('open'));
        });

        // ============================================
        // ORIGINAL INVENTORY FUNCTIONS — PRESERVED
        // ============================================
        let chartInstance = null;

        // Load Sales Over Time Chart via Internal API
        async function loadSalesChart() {
            try {
                const res = await fetch('inventory_manager.php?api=1');
                const data = await res.json();
                const ctx = document.getElementById('salesChartCanvas').getContext('2d');

                if (chartInstance) chartInstance.destroy();

                chartInstance = new Chart(ctx, {
                    type: 'line',
                    data: data,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { color: '#000000' } }
                        },
                        scales: {
                            x: { ticks: { color: '#666666' } },
                            y: { ticks: { color: '#666666' } }
                        }
                    }
                });
            } catch (e) {
                console.error('Failed to load chart:', e);
            }
        }
        loadSalesChart();

        // Search Filter for Catalog Inventory
        function filterInventory() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('.inv-row');
            rows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                row.style.display = searchData.includes(query) ? '' : 'none';
            });
        }

        // Search Filter for Receipts
        function filterReceipts() {
            const query = document.getElementById('receiptSearch').value.toLowerCase();
            const rows = document.querySelectorAll('.receipt-row');
            rows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                row.style.display = searchData.includes(query) ? '' : 'none';
            });
        }

        // Edit Product Handler
        function editProduct(item) {
            document.getElementById('formTitle').textContent = 'Edit Product #' + item.id;
            document.getElementById('prod_id').value = item.id;
            document.getElementById('prod_barcode').value = item.barcode;
            document.getElementById('prod_name').value = item.name;
            document.getElementById('prod_category').value = item.category;
            document.getElementById('prod_price').value = item.price;
            document.getElementById('prod_stock').value = item.stock_qty;
            document.getElementById('cancelEditBtn').style.display = 'inline-flex';
            window.scrollTo({ top: 400, behavior: 'smooth' });
        }

        // Reset Form
        function resetForm() {
            document.getElementById('formTitle').textContent = 'Add Individual Product';
            document.getElementById('productForm').reset();
            document.getElementById('prod_id').value = '0';
            document.getElementById('cancelEditBtn').style.display = 'none';
        }
    </script>
</body>
</html>
<?php $mysqli->close(); ?>
