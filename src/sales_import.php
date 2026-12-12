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

$uploadMessage = '';
$uploadStatus  = '';

// ----------------------------------------------------
// File Upload & Dynamic CSV Processing Handler
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['sales_csv'])) {
    $file = $_FILES['sales_csv'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadMessage = 'Error uploading file. Please try again.';
        $uploadStatus  = 'error';
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($ext !== 'csv') {
            $uploadMessage = 'Invalid file format. Please upload a .csv file.';
            $uploadStatus  = 'error';
        } else {
            if (($handle = fopen($file['tmp_name'], 'r')) !== FALSE) {
                $rawHeader = fgetcsv($handle, 2000, ',');
                $header = array_map('trim', $rawHeader);
                
                $importedCount = 0;

                // 1. Check if uploading StoresData (Headers: StoreID, StoreName, Region)
                if (in_array('StoreID', $header) && in_array('StoreName', $header) && in_array('Region', $header)) {
                    $stmt = $mysqli->prepare("INSERT INTO stores (StoreID, StoreName, Region) 
                        VALUES (?, ?, ?) 
                        ON DUPLICATE KEY UPDATE StoreName = VALUES(StoreName), Region = VALUES(Region)");

                    while (($row = fgetcsv($handle, 2000, ',')) !== FALSE) {
                        if (count($row) < 3) continue;
                        $storeId   = intval($row[0]);
                        $storeName = trim($row[1]);
                        $region    = trim($row[2]);

                        $stmt->bind_param('iss', $storeId, $storeName, $region);
                        if ($stmt->execute()) $importedCount++;
                    }
                    $stmt->close();
                    $uploadMessage = "Successfully processed {$importedCount} records into the 'stores' table!";
                    $uploadStatus  = 'success';

                // 2. Check if uploading SalespersonsData (Headers: SalesPersonID, SalesPersonName, StoreID)
                } elseif (in_array('SalesPersonID', $header) && in_array('SalesPersonName', $header) && !in_array('UnitsSold', $header)) {
                    $stmt = $mysqli->prepare("INSERT INTO salespersons (SalesPersonID, SalesPersonName, StoreID) 
                        VALUES (?, ?, ?) 
                        ON DUPLICATE KEY UPDATE SalesPersonName = VALUES(SalesPersonName), StoreID = VALUES(StoreID)");

                    while (($row = fgetcsv($handle, 2000, ',')) !== FALSE) {
                        if (count($row) < 3) continue;
                        $personId   = intval($row[0]);
                        $personName = trim($row[1]);
                        $storeId    = intval($row[2]);

                        $stmt->bind_param('isi', $personId, $personName, $storeId);
                        if ($stmt->execute()) $importedCount++;
                    }
                    $stmt->close();
                    $uploadMessage = "Successfully processed {$importedCount} records into the 'salespersons' table!";
                    $uploadStatus  = 'success';

                // 3. Check if uploading SalesData (Headers: SalesID, Date, StoreID, ProductID, SalesPersonID, UnitsSold, Revenue, Cost)
                } elseif (in_array('SalesID', $header) && in_array('UnitsSold', $header)) {
                    $stmt = $mysqli->prepare("INSERT INTO sales (SalesID, Date, StoreID, ProductID, SalesPersonID, UnitsSold, Revenue, Cost) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?) 
                        ON DUPLICATE KEY UPDATE Date = VALUES(Date), UnitsSold = VALUES(UnitsSold), Revenue = VALUES(Revenue), Cost = VALUES(Cost)");

                    while (($row = fgetcsv($handle, 2000, ',')) !== FALSE) {
                        if (count($row) < 8) continue;
                        $salesId   = intval($row[0]);
                        
                        // Standardize date format to YYYY-MM-DD
                        $rawDate   = trim($row[1]);
                        $dateObj   = strtotime($rawDate);
                        $formattedDate = $dateObj ? date('Y-m-d', $dateObj) : date('Y-m-d');

                        $storeId   = intval($row[2]);
                        $productId = intval($row[3]);
                        $personId  = intval($row[4]);
                        $units     = intval($row[5]);
                        $revenue   = floatval($row[6]);
                        $cost      = floatval($row[7]);

                        $stmt->bind_param('isiiiidd', $salesId, $formattedDate, $storeId, $productId, $personId, $units, $revenue, $cost);
                        if ($stmt->execute()) $importedCount++;
                    }
                    $stmt->close();
                    $uploadMessage = "Successfully processed {$importedCount} records into the 'sales' table!";
                    $uploadStatus  = 'success';

                } else {
                    $uploadMessage = "Unrecognized CSV header layout. Please upload StoresData.csv, SalespersonsData.csv, or SalesData.csv.";
                    $uploadStatus  = 'error';
                }

                fclose($handle);
            }
        }
    }
}

// Fetch record counts
$countStores = $mysqli->query("SELECT COUNT(*) as cnt FROM stores")->fetch_assoc()['cnt'] ?? 0;
$countPeople = $mysqli->query("SELECT COUNT(*) as cnt FROM salespersons")->fetch_assoc()['cnt'] ?? 0;
$countSales  = $mysqli->query("SELECT COUNT(*) as cnt FROM sales")->fetch_assoc()['cnt'] ?? 0;
?>

<?php
// CSV export handler: ?export=stores|salespersons|sales
if (isset($_GET['export'])) {
    $allowed = ['stores' => 'stores', 'salespersons' => 'salespersons', 'sales' => 'sales'];
    $which = $_GET['export'];
    if (!array_key_exists($which, $allowed)) {
        http_response_code(400);
        echo 'Invalid export target.';
        exit;
    }

    $table = $allowed[$which];
    $filename = $table . '_export_' . date('Ymd') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');

    if ($table === 'stores') {
        fputcsv($out, ['StoreID', 'StoreName', 'Region']);
        $res = $mysqli->query("SELECT StoreID, StoreName, Region FROM stores ORDER BY StoreID");
        while ($row = $res->fetch_assoc()) {
            fputcsv($out, [$row['StoreID'], $row['StoreName'], $row['Region']]);
        }
    } elseif ($table === 'salespersons') {
        fputcsv($out, ['SalesPersonID', 'SalesPersonName', 'StoreID']);
        $res = $mysqli->query("SELECT SalesPersonID, SalesPersonName, StoreID FROM salespersons ORDER BY SalesPersonID");
        while ($row = $res->fetch_assoc()) {
            fputcsv($out, [$row['SalesPersonID'], $row['SalesPersonName'], $row['StoreID']]);
        }
    } else {
        // sales
        fputcsv($out, ['SalesID', 'Date', 'StoreID', 'ProductID', 'SalesPersonID', 'UnitsSold', 'Revenue', 'Cost']);
        $res = $mysqli->query("SELECT SalesID, Date, StoreID, ProductID, SalesPersonID, UnitsSold, Revenue, Cost FROM sales ORDER BY SalesID");
        while ($row = $res->fetch_assoc()) {
            fputcsv($out, [$row['SalesID'], $row['Date'], $row['StoreID'], $row['ProductID'], $row['SalesPersonID'], $row['UnitsSold'], $row['Revenue'], $row['Cost']]);
        }
    }

    fclose($out);
    $mysqli->close();
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <title>Sales Data CSV Importer</title>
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

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--canvas);
            color: var(--ink);
            font-family: var(--font-body);
            display: block; /* reset land_css flex centering */
            padding: 20px;
        }

        ::selection { background: var(--ink); color: var(--canvas); }
        :focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }

        .container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 32px 20px 60px;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--ink);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            color: var(--ink);
        }
        .logo {
            font-family: var(--font-display);
            font-size: 26px; line-height: 1; letter-spacing: 0.02em;
            font-weight: 400; color: var(--ink);
            width: auto; height: auto; background: none; border-radius: 0; box-shadow: none;
        }
        .brand-title { font-family: var(--font-display); font-size: 16px; line-height: 1.1; letter-spacing: 0.06em; text-transform: uppercase; color: var(--ink); }
        .brand-sub { font-size: 12px; color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.08em; margin-top: 3px; }
        nav {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        nav a {
            color: var(--ink);
            text-decoration: none;
            font-weight: 500;
            font-size: 20px;
            line-height: 1.4;
            padding: 8px 16px;
        }
        nav a:hover { text-decoration: underline; text-underline-offset: 4px; }
        nav a.cta {
            background: var(--ink);
            color: var(--canvas);
            padding: 14px 32px;
            height: 46px;
            border-radius: 3px;
            font-family: var(--font-chrome);
            font-size: 16px;
            font-weight: 500;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            box-shadow: none; /* reset land_css tinted shadow */
        }
        nav a.cta:hover { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); padding: 13px 31px; text-decoration: none; }

        .panel-title {
            font-family: var(--font-display); font-weight: 400;
            font-size: 24px; line-height: 1.2; letter-spacing: 0.04em;
            text-transform: uppercase; color: var(--ink);
            margin: 0 0 12px 0;
        }

        .upload-card {
            background: var(--canvas);
            border: 2px dashed var(--hairline);
            border-radius: 0;
            padding: 32px;
            margin-bottom: 32px;
            text-align: center;
            transition: border-color 0.2s ease;
        }
        .upload-card:hover { border-color: var(--ink); }
        .upload-form { display: flex; flex-direction: column; align-items: center; gap: 16px; margin-top: 16px; }
        .file-custom-btn {
            background: var(--canvas);
            border: 1px solid var(--ink);
            color: var(--ink);
            padding: 14px 32px;
            height: 46px;
            border-radius: 3px;
            cursor: pointer;
            font-family: var(--font-chrome);
            font-size: 16px;
            font-weight: 500;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .file-custom-btn:hover { background: var(--ink); color: var(--canvas); }

        .btn {
            background: var(--ink);
            color: var(--canvas);
            border: 1px solid var(--ink);
            padding: 14px 32px;
            height: 46px;
            border-radius: 3px;
            cursor: pointer;
            font-family: var(--font-chrome);
            font-weight: 500;
            font-size: 16px;
            line-height: 1;
            transition: background 0.15s ease, color 0.15s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            box-shadow: none;
        }
        .btn:hover { transform: none; background: var(--canvas); color: var(--ink); }

        .grid-kpi {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }
        .kpi-card {
            background: var(--canvas);
            padding: 20px;
            border-radius: 0;
            border: 1px solid var(--ink);
            transition: background 0.2s ease, color 0.2s ease;
        }
        .kpi-card:hover { background: var(--ink); color: var(--canvas); }
        .kpi-title { font-size: 12px; color: var(--ink-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.08em; }
        .kpi-value {
            font-family: var(--font-display); font-weight: 400;
            font-size: 28px; line-height: 1; margin-top: 8px;
            color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink);
        }
        .kpi-card:hover .kpi-title { color: rgba(255,255,255,0.7); }
        .kpi-card:hover .kpi-value { color: var(--canvas); -webkit-text-fill-color: var(--canvas); }

        .alert-message { padding: 14px 18px; border-radius: 0; margin-top: 16px; font-size: 14px; font-weight: 600; }
        .alert-message.success { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); }
        .alert-message.error { background: var(--ink); color: var(--canvas); border: 1px solid var(--ink); }
        code { color: var(--ink); background: rgba(0,0,0,0.05); padding: 2px 6px; border-radius: 3px; }

        .howto { text-align: left; max-width: 900px; margin: 0 auto; font-size: 14px; }
        .howto strong { font-weight: 700; }
        .howto .step { margin: 6px 0 12px 12px; color: var(--ink-muted); }
        .howto .notes { margin-top: 8px; color: var(--ink-muted); }

        footer {
            margin-top: 40px; padding-top: 24px;
            border-top: 1px solid var(--ink);
            font-size: 13px; color: var(--ink-muted); text-align: center;
        }
        footer a { color: var(--ink); text-decoration: underline; text-underline-offset: 3px; }
    </style>
</head>
<body>
    <div class="container" role="main">
        <header>
            <a class="brand" href="landing_page.php">
                <span class="logo">GH</span>
                <span>
                    <span class="brand-title">Sales Data Import</span><br />
                    <span class="brand-sub">Bulk Sales Data Ingestion</span>
                </span>
            </a>
            <nav>
                <a href="landing_page.php">Portfolio</a>
                <a href="Contact.php">Contact Us</a>
                <a href="salesBI.php" class="cta">Sales Analytics</a>
            </nav>
        </header>

        <!-- CSV Upload Card -->
        <section class="upload-card">
            <h2 class="panel-title">Import Sales Relational Data</h2>
            <p style="margin: 0; color: var(--ink-muted); font-size: 14px;">
                Upload <code>StoresData.csv</code>, <code>SalespersonsData.csv</code>, or <code>SalesData.csv</code> to insert rows automatically.
            </p>

            <form action="" method="post" enctype="multipart/form-data" class="upload-form">
                <div>
                    <label for="sales_csv" class="file-custom-btn">
                        <span id="file-label">Choose CSV File</span>
                    </label>
                    <input type="file" name="sales_csv" id="sales_csv" accept=".csv" required style="display:none;" onchange="document.getElementById('file-label').textContent = this.files[0].name;">
                </div>
                <button type="submit" class="btn">Upload &amp; Insert Data</button>
            </form>

            <?php if (!empty($uploadMessage)): ?>
                <div class="alert-message <?php echo $uploadStatus; ?>"><?php echo $uploadMessage; ?></div>
            <?php endif; ?>
        </section>

        <!-- Instructions Section -->
        <section class="upload-card" aria-labelledby="howto-title">
            <h3 id="howto-title" class="panel-title">How to prepare and upload CSV files</h3>
            <p style="margin:0 0 8px 0; color:var(--ink-muted); font-size:14px;">Each upload must be a single CSV matching one of the three supported layouts below. The first row must be the header. Be Sure To input data in the stated order:</p>
            <div class="howto">
                <strong>1) StoresData.csv</strong>
                <div class="step">Headers: <code>StoreID, StoreName, Region</code><br>Example row: <code>101, Downtown Store, North</code></div>

                <strong>2) SalespersonsData.csv</strong>
                <div class="step">Headers: <code>SalesPersonID, SalesPersonName, StoreID</code><br>Example row: <code>501, Jane Doe, 101</code></div>

                <strong>3) SalesData.csv</strong>
                <div class="step">Headers: <code>SalesID, Date, StoreID, ProductID, SalesPersonID, UnitsSold, Revenue, Cost</code><br>Example row: <code>9001, 2026-07-01, 101, 3002, 501, 5, 125.00, 80.00</code></div>

                <div class="notes">Notes: Dates will be normalized to <code>YYYY-MM-DD</code>. Existing rows with the same primary key will be updated.</div>
            </div>
        </section>

        <section class="upload-card" style="padding:24px;">
            <h3 class="panel-title">Download Current Table Data</h3>
            <p style="margin:0 0 12px 0; color:var(--ink-muted); font-size:14px;">Click any link below to download the corresponding table as a CSV file to analyze the data yourself.</p>
            <div style="display:flex; flex-wrap:wrap; gap:12px; justify-content:center;">
                <a href="?export=stores" class="btn" style="text-decoration:none;">Download Stores CSV</a>
                <a href="?export=salespersons" class="btn" style="text-decoration:none;">Download Salespersons CSV</a>
                <a href="?export=sales" class="btn" style="text-decoration:none;">Download Sales CSV</a>
            </div>
        </section>

        <!-- Current Table Record Metrics -->
        <div class="grid-kpi">
            <div class="kpi-card">
                <div class="kpi-title">Stores Table</div>
                <div class="kpi-value"><?php echo number_format($countStores); ?> Records</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Salespersons Table</div>
                <div class="kpi-value"><?php echo number_format($countPeople); ?> Records</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Sales Fact Table</div>
                <div class="kpi-value"><?php echo number_format($countSales); ?> Records</div>
            </div>
        </div>

        <section id="contact" style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;gap:18px">
            <div style="background:var(--canvas);border:1px solid var(--ink);border-radius:0;padding:16px;flex:1">
                <strong>Let's build something great</strong>
                <p style="margin:6px 0 0 0;color:var(--ink-muted)">Available for freelance, contract or full-time work.</p>
            </div>
            <div>
                <a href="mailto:garysangwani@gmail.com" class="btn" style="display:inline-block">Email me</a>
            </div>
        </section>

        <!-- footer -->
        <footer>&copy; <span id="year"></span> Gareth Harriott Freelance Developer <br> <a href="terms.php">Terms of Service</a></footer>

    </div>
    <script>
        document.getElementById('year').textContent = new Date().getFullYear();
    </script>
</body>
</html>
<?php $mysqli->close(); ?>
