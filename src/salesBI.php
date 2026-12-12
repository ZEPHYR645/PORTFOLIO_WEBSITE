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
// Date Range Filter (User Controlled)
// ----------------------------------------------------
$range = $_GET['range'] ?? 'all';
$rangeLabel = ['all' => 'All Time', 'month' => 'Last 30 Days', 'week' => 'Last 7 Days'][$range];
$dateClause = '';
if ($range === 'month') {
    $dateClause = "WHERE Date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
} elseif ($range === 'week') {
    $dateClause = "WHERE Date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
}

// ----------------------------------------------------
// API Handler for Interactive Dynamic Charts (JSON Output)
// ----------------------------------------------------
if (isset($_GET['api']) && $_GET['api'] == '1') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    $view = $_GET['view'] ?? '';
    $apiRange = $_GET['range'] ?? 'all';
    $apiClause = '';
    if ($apiRange === 'month') $apiClause = "WHERE Date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    elseif ($apiRange === 'week') $apiClause = "WHERE Date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";

    // 1. Comparison: Sales / Units Sold by Product
    if ($view === 'chart_products') {
        $res = $mysqli->query("SELECT ProductID, SUM(UnitsSold) as total_units, SUM(Revenue) as total_revenue, (SUM(Revenue)-SUM(Cost)) as total_profit FROM sales $apiClause GROUP BY ProductID ORDER BY total_units DESC LIMIT 10");
        $labels = []; $units = []; $rev = []; $prof = [];
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $labels[] = 'Product #' . $row['ProductID'];
                $units[]  = intval($row['total_units']);
                $rev[]    = floatval($row['total_revenue']);
                $prof[]   = floatval($row['total_profit']);
            }
        }
        if (empty($labels)) {
            $labels = ['Product #1001', 'Product #1002', 'Product #1003', 'Product #1004'];
            $units  = [450, 380, 310, 290];
            $rev    = [4500.00, 3800.00, 3100.00, 2900.00];
            $prof   = [1200, 950, 800, 650];
        }
        echo json_encode([
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Units Sold', 'data' => $units, 'backgroundColor' => '#000000', 'borderColor' => '#000000', 'borderWidth' => 1],
                ['label' => 'Revenue ($)', 'data' => $rev, 'backgroundColor' => '#999999', 'borderColor' => '#999999', 'borderWidth' => 1],
                ['label' => 'Profit ($)', 'data' => $prof, 'backgroundColor' => '#cccccc', 'borderColor' => '#cccccc', 'borderWidth' => 1, 'hidden' => true]
            ]
        ]);
        exit;
    }

    // 2. Comparison: Sales & Revenue by Region
    if ($view === 'chart_regions') {
        $res = $mysqli->query("SELECT st.Region, SUM(s.UnitsSold) as total_units, SUM(s.Revenue) as total_revenue, (SUM(s.Revenue)-SUM(s.Cost)) as total_profit FROM sales s JOIN stores st ON s.StoreID = st.StoreID $apiClause GROUP BY st.Region ORDER BY total_revenue DESC");
        $labels = []; $rev = []; $prof = [];
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $labels[] = $row['Region'];
                $rev[]    = floatval($row['total_revenue']);
                $prof[]   = floatval($row['total_profit']);
            }
        }
        if (empty($labels)) {
            $labels = ['North', 'South', 'East', 'West'];
            $rev    = [12500.00, 9800.00, 8400.00, 6200.00];
            $prof   = [4200, 3100, 2600, 1800];
        }
        echo json_encode([
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Revenue by Region ($)', 'data' => $rev, 'backgroundColor' => ['#000000', '#555555', '#999999', '#cccccc'], 'borderWidth' => 0],
                ['label' => 'Profit ($)', 'data' => $prof, 'backgroundColor' => ['rgba(0,0,0,0.3)', 'rgba(85,85,85,0.3)', 'rgba(153,153,153,0.3)', 'rgba(204,204,204,0.3)'], 'borderWidth' => 0, 'hidden' => true]
            ]
        ]);
        exit;
    }

    // 3. Comparison: Total Sales by Salesperson
    if ($view === 'chart_salespeople') {
        $res = $mysqli->query("SELECT sp.SalesPersonName, SUM(s.UnitsSold) as total_units, SUM(s.Revenue) as total_revenue, (SUM(s.Revenue)-SUM(s.Cost)) as total_profit FROM sales s JOIN salespersons sp ON s.SalesPersonID = sp.SalesPersonID $apiClause GROUP BY sp.SalesPersonID, sp.SalesPersonName ORDER BY total_units DESC LIMIT 10");
        $labels = []; $units = []; $rev = [];
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $labels[] = $row['SalesPersonName'];
                $units[]  = intval($row['total_units']);
                $rev[]    = floatval($row['total_revenue']);
            }
        }
        if (empty($labels)) {
            $labels = ['John Doe', 'Jane Smith', 'Bob Johnson', 'Alice Brown'];
            $units  = [320, 280, 240, 190];
            $rev    = [8500, 7200, 6100, 4800];
        }
        echo json_encode([
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Total Units Sold', 'data' => $units, 'backgroundColor' => '#000000', 'borderColor' => '#000000', 'borderWidth' => 1],
                ['label' => 'Revenue ($)', 'data' => $rev, 'backgroundColor' => '#999999', 'borderColor' => '#999999', 'borderWidth' => 1, 'hidden' => true]
            ]
        ]);
        exit;
    }

    // 4. Trend: Profit over time
    if ($view === 'chart_trend') {
        $res = $mysqli->query("SELECT DATE(Date) as d, SUM(Revenue) as rev, SUM(Cost) as cost, (SUM(Revenue)-SUM(Cost)) as profit FROM sales $apiClause GROUP BY DATE(Date) ORDER BY d ASC LIMIT 30");
        $labels = []; $rev = []; $cost = []; $profit = [];
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $labels[] = $row['d'];
                $rev[]    = floatval($row['rev']);
                $cost[]   = floatval($row['cost']);
                $profit[] = floatval($row['profit']);
            }
        }
        if (empty($labels)) {
            $labels = ['2026-07-01','2026-07-02','2026-07-03','2026-07-04','2026-07-05'];
            $rev = [1200,1500,1100,1800,1400];
            $cost = [800,950,750,1100,900];
            $profit = [400,550,350,700,500];
        }
        echo json_encode([
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Revenue', 'data' => $rev, 'borderColor' => '#000000', 'backgroundColor' => 'rgba(0,0,0,0.08)', 'fill' => true, 'tension' => 0.4, 'pointRadius' => 3],
                ['label' => 'Cost', 'data' => $cost, 'borderColor' => '#999999', 'backgroundColor' => 'rgba(153,153,153,0.05)', 'fill' => true, 'tension' => 0.4, 'pointRadius' => 3, 'hidden' => true],
                ['label' => 'Profit', 'data' => $profit, 'borderColor' => '#666666', 'backgroundColor' => 'rgba(102,102,102,0.08)', 'fill' => true, 'tension' => 0.4, 'pointRadius' => 3]
            ]
        ]);
        exit;
    }

    echo json_encode(['labels' => [], 'datasets' => []]);
    exit;
}

// ----------------------------------------------------
// Analytical Database Aggregations
// ----------------------------------------------------
$kpiQuery = "SELECT COUNT(*) as total_transactions, SUM(UnitsSold) as total_units, SUM(Revenue) as total_revenue, SUM(Cost) as total_cost, (SUM(Revenue) - SUM(Cost)) as total_profit, (SUM(Revenue) - SUM(Cost)) / SUM(Revenue) * 100 as profit_margin, SUM(Revenue) / COUNT(*) as avg_order_value FROM sales $dateClause";
$kpis = $mysqli->query($kpiQuery)->fetch_assoc();

$regionQuery = "SELECT st.Region, COUNT(s.SalesID) as transactions, SUM(s.UnitsSold) as units, SUM(s.Revenue) as revenue, SUM(s.Cost) as cost, (SUM(s.Revenue) - SUM(s.Cost)) as profit FROM sales s JOIN stores st ON s.StoreID = st.StoreID $dateClause GROUP BY st.Region ORDER BY revenue DESC";
$regionResult = $mysqli->query($regionQuery);

$storeQuery = "SELECT st.StoreName, st.Region, COUNT(s.SalesID) as transactions, SUM(s.UnitsSold) as units, SUM(s.Revenue) as revenue, SUM(s.Cost) as cost, (SUM(s.Revenue) - SUM(s.Cost)) as profit FROM sales s JOIN stores st ON s.StoreID = st.StoreID $dateClause GROUP BY st.StoreID, st.StoreName, st.Region ORDER BY revenue DESC";
$storeResult = $mysqli->query($storeQuery);

$spQuery = "SELECT sp.SalesPersonName, st.StoreName, COUNT(s.SalesID) as transactions, SUM(s.UnitsSold) as units, SUM(s.Revenue) as revenue, SUM(s.Cost) as cost, (SUM(s.Revenue) - SUM(s.Cost)) as profit FROM sales s JOIN salespersons sp ON s.SalesPersonID = sp.SalesPersonID JOIN stores st ON sp.StoreID = st.StoreID $dateClause GROUP BY sp.SalesPersonID, sp.SalesPersonName, st.StoreName ORDER BY revenue DESC";
$spResult = $mysqli->query($spQuery);

$prodQuery = "SELECT ProductID, COUNT(SalesID) as transactions, SUM(UnitsSold) as units, SUM(Revenue) as revenue, SUM(Cost) as cost, (SUM(Revenue) - SUM(Cost)) as profit FROM sales $dateClause GROUP BY ProductID ORDER BY units DESC";
$prodResult = $mysqli->query($prodQuery);

// Top performers
$topProd = $mysqli->query("SELECT ProductID, SUM(Revenue) as rev FROM sales $dateClause GROUP BY ProductID ORDER BY rev DESC LIMIT 1")->fetch_assoc();
$topRegion = $mysqli->query("SELECT st.Region, SUM(s.Revenue) as rev FROM sales s JOIN stores st ON s.StoreID = st.StoreID $dateClause GROUP BY st.Region ORDER BY rev DESC LIMIT 1")->fetch_assoc();
$topSp = $mysqli->query("SELECT sp.SalesPersonName, SUM(s.Revenue) as rev FROM sales s JOIN salespersons sp ON s.SalesPersonID = sp.SalesPersonID $dateClause GROUP BY sp.SalesPersonID ORDER BY rev DESC LIMIT 1")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GH Sales Intelligence — Interactive analytics with regional breakdowns, product performance, and profit trends.">
    <meta name="theme-color" content="#ffffff">
    <title>Sales & Performance Analytics</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="land_css.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            background: var(--canvas); color: var(--ink);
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
        .bi-header-wrap {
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

        @media (max-width: 720px) {
            .menu-toggle { display: block; }
            .bi-nav { position: absolute; top: 72px; right: 16px; z-index: 99; flex-direction: column; align-items: stretch; background: var(--canvas); padding: 8px; border-radius: 0; border: 1px solid var(--ink); transform: scale(0.96); opacity: 0; pointer-events: none; transition: all 0.25s ease; min-width: 200px; }
            .bi-nav.open { transform: scale(1); opacity: 1; pointer-events: all; }
            .bi-nav a { margin: 4px 0; }
            .bi-nav a.cta { margin: 8px 0 0 0; text-align: center; justify-content: center; }
        }

        /* Range selector — flat outlined, active inverts to ink */
        .range-bar { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; align-items: center; }
        .range-btn {
            padding: 14px 24px; height: 46px; border-radius: 3px; border: 1px solid var(--ink);
            background: var(--canvas); color: var(--ink); text-decoration: none;
            font-family: var(--font-chrome); font-size: 16px; font-weight: 500; line-height: 1;
            display: inline-flex; align-items: center;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .range-btn:hover { background: var(--ink); color: var(--canvas); }
        .range-btn.active { background: var(--ink); color: var(--canvas); }
        .range-note { margin-left: auto; color: var(--ink-muted); font-size: 12px; align-self: center; }
        .range-note strong { color: var(--ink); font-weight: 600; }

        /* KPI Grid — flat ink-bordered, invert on hover */
        .grid-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 28px; }
        .kpi-card {
            background: var(--canvas); color: var(--ink);
            padding: 20px; border-radius: 0; border: 1px solid var(--ink);
            transition: background 0.2s ease, color 0.2s ease;
        }
        .kpi-card:hover { background: var(--ink); color: var(--canvas); transform: none; box-shadow: none; }
        .kpi-title { font-size: 12px; color: var(--ink-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.08em; }
        .kpi-value {
            font-family: var(--font-display); font-weight: 400;
            font-size: 24px; line-height: 1; margin-top: 8px;
            color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink); /* reset gradient text */
        }
        .kpi-value.profit, .kpi-value.danger {
            background: none; -webkit-text-fill-color: var(--ink);
        }
        .kpi-card:hover .kpi-title { color: rgba(255,255,255,0.7); }
        .kpi-card:hover .kpi-value, .kpi-card:hover .kpi-value.profit, .kpi-card:hover .kpi-value.danger { color: var(--canvas); -webkit-text-fill-color: var(--canvas); }

        /* Top performers — flat ink-bordered */
        .top-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 28px; }
        @media (max-width: 760px) { .top-grid { grid-template-columns: 1fr; } }
        .top-card {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0;
            padding: 18px;
        }
        .top-label { font-size: 12px; color: var(--ink-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.08em; margin-bottom: 6px; }
        .top-name { font-family: var(--font-display); font-weight: 400; font-size: 1.15rem; line-height: 1.2; text-transform: uppercase; letter-spacing: 0.03em; color: var(--ink); margin-bottom: 4px; }
        .top-val { font-size: 0.95rem; color: var(--ink); font-weight: 700; }

        /* Charts Desktop vs Mobile */
        .charts-desktop { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 32px; }
        .charts-mobile { display: none; margin-bottom: 32px; }
        @media (max-width: 980px) {
            .charts-desktop { display: none; }
            .charts-mobile { display: flex; flex-direction: column; gap: 10px; }
        }

        /* Panel headings — uppercase display */
        .panel-title {
            font-family: var(--font-display); font-weight: 400;
            font-size: 24px; line-height: 1.2; letter-spacing: 0.04em;
            text-transform: uppercase; color: var(--ink);
            margin: 0 0 12px 0;
        }

        .chart-box {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0;
            padding: 20px;
        }
        .chart-box h4 {
            font-family: var(--font-display); font-weight: 400;
            font-size: 1rem; line-height: 1.2; letter-spacing: 0.04em; text-transform: uppercase;
            margin: 0 0 14px; color: var(--ink);
            display: flex; justify-content: space-between; align-items: center;
        }
        .chart-box h4 .chart-sub { font-family: var(--font-body); font-size: 11px; color: var(--ink-muted); font-weight: 500; letter-spacing: 0; text-transform: none; }
        .chart-wrap { height: 260px; position: relative; }

        .dataset-toggles { display: flex; gap: 6px; margin-top: 10px; flex-wrap: wrap; }
        .ds-toggle {
            padding: 8px 14px; border-radius: 3px; border: 1px solid var(--ink);
            background: var(--canvas); color: var(--ink); font-size: 12px; font-weight: 500;
            font-family: var(--font-chrome);
            cursor: pointer; transition: background 0.15s ease, color 0.15s ease;
        }
        .ds-toggle:hover { background: var(--ink); color: var(--canvas); }
        .ds-toggle.active { background: var(--ink); color: var(--canvas); }

        .chart-mobile-btn {
            width: 100%; padding: 14px 32px; height: 46px; border-radius: 3px;
            background: var(--canvas);
            border: 1px solid var(--ink); color: var(--ink);
            font-family: var(--font-chrome); font-weight: 500; font-size: 16px; line-height: 1; cursor: pointer;
            display: flex; align-items: center; justify-content: space-between;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .chart-mobile-btn:hover { background: var(--ink); color: var(--canvas); transform: none; }

        /* Panels — flat bordered */
        .panel {
            background: var(--canvas);
            border: 1px solid var(--ink); border-radius: 0; padding: 24px;
        }

        /* Analytics Grid */
        .analytics-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 32px; }
        @media (max-width: 980px) { .analytics-grid { grid-template-columns: 1fr; } }

        .data-table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; }
        .data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid var(--hairline); }
        .data-table thead th { border-bottom: 1px solid var(--ink); color: var(--ink-muted); font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; }
        .data-table tbody tr { transition: background 0.15s; }
        .data-table tbody tr.main-row { cursor: pointer; }
        .data-table tbody tr.main-row:hover { background: rgba(0,0,0,0.04); }
        .expand-icon { color: var(--ink-muted); font-size: 12px; display: inline-block; font-weight: 700; }
        .main-row:hover .expand-icon { color: var(--ink); }
        .detail-row { display: none; }
        .detail-row.open { display: table-row; animation: fadeIn 0.35s ease; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .detail-panel {
            background: rgba(0,0,0,0.03); border-left: 3px solid var(--ink);
            padding: 14px 18px; margin: 4px 0; border-radius: 0;
        }
        .detail-grid-mini { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; }
        .detail-grid-mini div { font-size: 12px; color: var(--ink-muted); }
        .detail-grid-mini strong { color: var(--ink); display: block; margin-bottom: 2px; }

        /* Modal — flat white */
        #chartModal {
            display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7);
            align-items:center; justify-content:center; z-index:9999; padding:20px;
        }
        #chartModal.active { display: flex; animation: modalFade 0.3s ease; }
        @keyframes modalFade { from { opacity: 0; } to { opacity: 1; } }
        .modal-box {
            background: var(--canvas); color: var(--ink);
            width: 100%; max-width: 800px; padding: 24px; border-radius: 3px;
            border: 1px solid var(--ink); position: relative;
            animation: modalSlide 0.35s cubic-bezier(0.16,1,0.3,1);
        }
        @keyframes modalSlide { from { opacity: 0; transform: translateY(20px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
        #closeChart {
            position:absolute; right:16px; top:16px; padding:8px 16px; cursor:pointer;
            background: var(--ink); color: var(--canvas); border: none; border-radius: 3px;
            font-family: var(--font-chrome); font-size: 13px; font-weight: 500;
            transition: background 0.15s ease, color 0.15s ease;
        }
        #closeChart:hover { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); padding: 7px 15px; }
        #modal-details { font-size: 13px; color: var(--ink-muted); margin-bottom: 12px; }

        /* Scroll top — flat black square */
        #scrollTop {
            position: fixed; bottom: 24px; right: 24px; z-index: 90;
            width: 44px; height: 44px; border-radius: 3px;
            background: var(--ink); color: var(--canvas);
            border: 1px solid var(--ink); cursor: pointer; font-size: 18px;
            display: grid; place-items: center;
            opacity: 0; transform: translateY(20px);
            transition: opacity 0.3s ease, transform 0.3s ease, background 0.15s ease, color 0.15s ease;
        }
        #scrollTop.visible { opacity: 1; transform: translateY(0); }
        #scrollTop:hover { background: var(--canvas); color: var(--ink); }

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

        /* Footer */
        footer { margin-top: 36px; padding-top: 20px; border-top: 1px solid var(--ink); color: var(--ink-muted); font-size: 13px; text-align: center; }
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
        <div class="bi-header-wrap reveal">
            <header style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
                <a class="brand" href="landing_page.php" style="text-decoration:none;color:inherit;display:flex;gap:12px;align-items:center;">
                    <span class="logo">GH</span>
                    <span>
                        <span class="brand-title">Sales Analytics</span><br />
                        <span class="brand-sub">Stores / Products / People / Data</span>
                    </span>
                </a>
                <button class="menu-toggle" aria-label="Toggle menu" onclick="document.querySelector('.bi-nav').classList.toggle('open')">☰</button>
                <nav class="bi-nav" style="display:flex;align-items:center;">
                    <a href="landing_page.php" class="nav-link">Portfolio</a>
                    <a href="Contact.php" class="nav-link">Contact Us</a>
                    <a href="sales_import.php" class="cta" style="margin-left:16px;">Import CSV</a>
                </nav>
            </header>
        </div>

        <!-- Range Filter -->
        <div class="range-bar reveal">
            <a href="?range=all" class="range-btn <?php echo $range==='all'?'active':''; ?>">All Time</a>
            <a href="?range=month" class="range-btn <?php echo $range==='month'?'active':''; ?>">Last 30 Days</a>
            <a href="?range=week" class="range-btn <?php echo $range==='week'?'active':''; ?>">Last 7 Days</a>
            <span class="range-note">Current view: <strong><?php echo $rangeLabel; ?></strong></span>
        </div>

        <!-- KPI Metrics -->
        <div class="grid-kpi reveal">
            <div class="kpi-card">
                <div class="kpi-title">Total Revenue</div>
                <div class="kpi-value">$<?php echo number_format($kpis['total_revenue'] ?? 0, 2); ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Total Profit</div>
                <div class="kpi-value profit">$<?php echo number_format($kpis['total_profit'] ?? 0, 2); ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Profit Margin</div>
                <div class="kpi-value profit"><?php echo number_format($kpis['profit_margin'] ?? 0, 1); ?>%</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Total Units Sold</div>
                <div class="kpi-value"><?php echo number_format($kpis['total_units'] ?? 0); ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Avg Order Value</div>
                <div class="kpi-value">$<?php echo number_format($kpis['avg_order_value'] ?? 0, 2); ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Total Orders</div>
                <div class="kpi-value"><?php echo number_format($kpis['total_transactions'] ?? 0); ?></div>
            </div>
        </div>

        <!-- Top Performers -->
        <div class="top-grid reveal">
            <div class="top-card">
                <div class="top-label">Top Product</div>
                <div class="top-name"><?php echo $topProd ? 'Product #' . escape($topProd['ProductID']) : '—'; ?></div>
                <div class="top-val">$<?php echo number_format($topProd['rev'] ?? 0, 2); ?> revenue</div>
            </div>
            <div class="top-card">
                <div class="top-label">Top Region</div>
                <div class="top-name"><?php echo escape($topRegion['Region'] ?? '—'); ?></div>
                <div class="top-val">$<?php echo number_format($topRegion['rev'] ?? 0, 2); ?> revenue</div>
            </div>
            <div class="top-card">
                <div class="top-label">Top Salesperson</div>
                <div class="top-name"><?php echo escape($topSp['SalesPersonName'] ?? '—'); ?></div>
                <div class="top-val">$<?php echo number_format($topSp['rev'] ?? 0, 2); ?> revenue</div>
            </div>
        </div>

        <!-- Desktop Inline Charts -->
        <section class="charts-desktop reveal">
            <div class="chart-box">
                <h4>Products <span class="chart-sub">Units / Revenue / Profit</span></h4>
                <div class="chart-wrap"><canvas id="inlineProducts"></canvas></div>
                <div class="dataset-toggles">
                    <button class="ds-toggle active" onclick="toggleDataset('products', 0, this)">Units</button>
                    <button class="ds-toggle active" onclick="toggleDataset('products', 1, this)">Revenue</button>
                    <button class="ds-toggle" onclick="toggleDataset('products', 2, this)">Profit</button>
                </div>
            </div>
            <div class="chart-box">
                <h4>Regions <span class="chart-sub">Revenue / Profit</span></h4>
                <div class="chart-wrap"><canvas id="inlineRegions"></canvas></div>
                <div class="dataset-toggles">
                    <button class="ds-toggle active" onclick="toggleDataset('regions', 0, this)">Revenue</button>
                    <button class="ds-toggle" onclick="toggleDataset('regions', 1, this)">Profit</button>
                </div>
            </div>
            <div class="chart-box">
                <h4>Salespeople <span class="chart-sub">Units / Revenue</span></h4>
                <div class="chart-wrap"><canvas id="inlineSalespeople"></canvas></div>
                <div class="dataset-toggles">
                    <button class="ds-toggle active" onclick="toggleDataset('salespeople', 0, this)">Units</button>
                    <button class="ds-toggle" onclick="toggleDataset('salespeople', 1, this)">Revenue</button>
                </div>
            </div>
            <div class="chart-box">
                <h4>Profit Trend <span class="chart-sub">Revenue / Cost / Profit</span></h4>
                <div class="chart-wrap"><canvas id="inlineTrend"></canvas></div>
                <div class="dataset-toggles">
                    <button class="ds-toggle active" onclick="toggleDataset('trend', 0, this)">Revenue</button>
                    <button class="ds-toggle" onclick="toggleDataset('trend', 1, this)">Cost</button>
                    <button class="ds-toggle active" onclick="toggleDataset('trend', 2, this)">Profit</button>
                </div>
            </div>
        </section>

        <!-- Mobile Chart Buttons -->
        <section class="charts-mobile reveal">
            <h2 style="margin:0 0 4px;">Visual Analytics</h2>
            <p style="color:#999999;font-size:13px;margin:0 0 12px;">Tap to view interactive charts on your device.</p>
            <button class="chart-mobile-btn" onclick="showProductsChart()">Compare Products <span>+</span></button>
            <button class="chart-mobile-btn" onclick="showRegionsChart()">Compare Regions <span>+</span></button>
            <button class="chart-mobile-btn" onclick="showSalespeopleChart()">Compare Salespeople <span>+</span></button>
            <button class="chart-mobile-btn" onclick="showTrendChart()">Profit Trend <span>+</span></button>
        </section>

        <!-- Data Tables -->
        <div class="analytics-grid reveal">
            <!-- Regional Breakdown -->
            <div class="panel">
                <h3 class="panel-title">1. Regional Performance</h3>
                <table class="data-table">
                    <thead><tr><th>Region</th><th>Units</th><th>Revenue</th><th>Profit</th><th></th></tr></thead>
                    <tbody>
                        <?php if ($regionResult && $regionResult->num_rows > 0): $ri=0; ?>
                            <?php while ($r = $regionResult->fetch_assoc()): $ri++; $pm = ($r['revenue']>0) ? round(($r['profit']/$r['revenue'])*100,1) : 0; $avgU = ($r['transactions']>0) ? round($r['units']/$r['transactions'],1) : 0; ?>
                                <tr class="main-row" onclick="toggleDetail('rdet-<?php echo $ri; ?>')">
                                    <td><strong><?php echo escape($r['Region']); ?></strong></td>
                                    <td><?php echo number_format($r['units']); ?></td>
                                    <td>$<?php echo number_format($r['revenue'], 2); ?></td>
                                    <td style="font-weight:700;">$<?php echo number_format($r['profit'], 2); ?></td>
                                    <td><span class="expand-icon">+</span></td>
                                </tr>
                                <tr id="rdet-<?php echo $ri; ?>" class="detail-row">
                                    <td colspan="5">
                                        <div class="detail-panel">
                                            <div class="detail-grid-mini">
                                                <div><strong>Total Orders:</strong> <?php echo number_format($r['transactions']); ?></div>
                                                <div><strong>Profit Margin:</strong> <?php echo $pm; ?>%</div>
                                                <div><strong>Avg Units/Order:</strong> <?php echo $avgU; ?></div>
                                                <div><strong>Total Cost:</strong> $<?php echo number_format($r['cost'], 2); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center;color:#999999;">No regional records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Product Breakdown -->
            <div class="panel">
                <h3 class="panel-title">2. Top Products</h3>
                <table class="data-table">
                    <thead><tr><th>Product ID</th><th>Units</th><th>Revenue</th><th>Profit</th><th></th></tr></thead>
                    <tbody>
                        <?php if ($prodResult && $prodResult->num_rows > 0): $pi=0; ?>
                            <?php while ($p = $prodResult->fetch_assoc()): $pi++; $ppm = ($p['revenue']>0) ? round(($p['profit']/$p['revenue'])*100,1) : 0; ?>
                                <tr class="main-row" onclick="toggleDetail('pdet-<?php echo $pi; ?>')">
                                    <td><strong>#<?php echo escape($p['ProductID']); ?></strong></td>
                                    <td><?php echo number_format($p['units']); ?></td>
                                    <td>$<?php echo number_format($p['revenue'], 2); ?></td>
                                    <td style="font-weight:700;">$<?php echo number_format($p['profit'], 2); ?></td>
                                    <td><span class="expand-icon">+</span></td>
                                </tr>
                                <tr id="pdet-<?php echo $pi; ?>" class="detail-row">
                                    <td colspan="5">
                                        <div class="detail-panel">
                                            <div class="detail-grid-mini">
                                                <div><strong>Transactions:</strong> <?php echo number_format($p['transactions']); ?></div>
                                                <div><strong>Profit Margin:</strong> <?php echo $ppm; ?>%</div>
                                                <div><strong>Total Cost:</strong> $<?php echo number_format($p['cost'], 2); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center;color:#999999;">No product records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sales Representatives Table -->
        <div class="panel reveal" style="margin-bottom:32px;">
            <h3 class="panel-title">3. Salesperson Performance</h3>
            <table class="data-table">
                <thead><tr><th>Salesperson</th><th>Store</th><th>Units Sold</th><th>Revenue Generated</th><th>Profit</th></tr></thead>
                <tbody>
                    <?php if ($spResult && $spResult->num_rows > 0): ?>
                        <?php while ($sp = $spResult->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo escape($sp['SalesPersonName']); ?></strong></td>
                                <td><?php echo escape($sp['StoreName']); ?></td>
                                <td><?php echo number_format($sp['units']); ?></td>
                                <td>$<?php echo number_format($sp['revenue'], 2); ?></td>
                                <td style="font-weight:700;">$<?php echo number_format($sp['profit'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;color:#999999;">No sales representatives performance data found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
  

    <!-- Interactive Dynamic Modal Chart -->
    <div id="chartModal" role="dialog" aria-modal="true">
        <div class="modal-box">
            <button id="closeChart" onclick="closeModal()">Close</button>
            <h3 id="modal-title" style="margin:0 0 4px;color:#000;">Analytics View</h3>
            <p id="modal-details">Visual breakdowns</p>
            <div style="height:320px;position:relative;">
                <canvas id="modalCanvas"></canvas>
            </div>
        </div>

   
    </div>
         <!-- About -->
        <section id="about" class="reveal" style="margin-top:48px;">
            <div class="panel" style="padding:32px;">
                <h2 class="panel-title">About GH Store</h2>
                <p style="margin:0 0 14px;color:#999999;line-height:1.7;">Data analysis has become a big part of what I do. I help businesses make informed decisions by turning raw data into actionable insights.</p>
                <p style="margin:0;color:#999999;line-height:1.7;">I specialize in creating data-driven solutions that empower businesses to understand their performance and identify opportunities for growth. On this page you can explore the analytics and insights derived from our sales data. In order to do this I have added features that not only allow you to add your own data for visualisation but also extract the existing data for your own analysis.<br />Check <a href="sales_import.php" style="color:#000;text-decoration:underline;text-underline-offset:3px;">Import CSV</a> to analyse the data yourself</p>
            </div>
        </section>

        <!-- Contact CTA -->
        <section id="contact" class="reveal" style="margin-top:24px;">
            <div class="panel" style="padding:28px;display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;">
                <div style="flex:1;min-width:260px;">
                    <strong class="panel-title" style="margin:0;">Let's build something great</strong>
                    <p style="margin:6px 0 0;color:#999999;">Available for freelance, contract or full-time work.</p>
                </div>
                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <a href="mailto:garysangwani@gmail.com" class="btn-glow primary" style="text-decoration:none;">Email me</a>
                    <a href="Contact.php" class="btn-glow secondary" style="text-decoration:none;">Contact Form</a>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer>
            © <span id="year"></span> Gareth Harriott Freelance Developer<br>
            <a href="terms.php">Terms of Service</a>
        </footer>
    </div>

    
    <button id="scrollTop" onclick="window.scrollTo({top:0, behavior:'smooth'})" aria-label="Scroll to top">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="width:18px;height:18px;">
            <path d="M12 5v14M5 12l7-7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
        </svg>
    </button>

    <script>
        // Global Chart Instances
        let charts = {};
        let modalChart = null;
        const currentRange = '<?php echo $range; ?>';

        // Preloader Handler
        window.addEventListener('load', () => {
            document.getElementById('loader').classList.add('hidden');
            initScrollReveal();
            initInlineCharts();
        });

        // Toggle Table Detail Row
        function toggleDetail(id) {
            const el = document.getElementById(id);
            if (el) el.classList.toggle('open');
        }

        // Scroll Top Button Handler
        window.addEventListener('scroll', () => {
            const btn = document.getElementById('scrollTop');
            if (window.scrollY > 300) btn.classList.add('visible');
            else btn.classList.remove('visible');
        });

        // Intersection Observer Scroll Animations
        function initScrollReveal() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
        }

        // Fetch Dynamic API JSON Chart Data
        async function fetchChartData(view) {
            try {
                const response = await fetch(`?api=1&view=${view}&range=${currentRange}`);
                return await response.json();
            } catch (err) {
                console.error("Failed to load chart data:", err);
                return { labels: [], datasets: [] };
            }
        }

        // Toggle Datasets Inline
        function toggleDataset(chartKey, datasetIndex, btn) {
            if (!charts[chartKey]) return;
            const meta = charts[chartKey].getDatasetMeta(datasetIndex);
            meta.hidden = meta.hidden === null ? !charts[chartKey].data.datasets[datasetIndex].hidden : null;
            charts[chartKey].update();
            btn.classList.toggle('active');
        }

        // Initialize Desktop Inline Charts
        async function initInlineCharts() {
            const chartConfigs = [
                { key: 'products', view: 'chart_products', type: 'bar', elementId: 'inlineProducts' },
                { key: 'regions', view: 'chart_regions', type: 'doughnut', elementId: 'inlineRegions' },
                { key: 'salespeople', view: 'chart_salespeople', type: 'bar', elementId: 'inlineSalespeople' },
                { key: 'trend', view: 'chart_trend', type: 'line', elementId: 'inlineTrend' }
            ];

            for (const cfg of chartConfigs) {
                const data = await fetchChartData(cfg.view);
                const ctx = document.getElementById(cfg.elementId);
                if (!ctx) continue;

                charts[cfg.key] = new Chart(ctx, {
                    type: cfg.type,
                    data: data,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: cfg.type !== 'doughnut' ? {
                            x: { ticks: { color: '#666666' }, grid: { color: 'rgba(0,0,0,0.08)' } },
                            y: { ticks: { color: '#666666' }, grid: { color: 'rgba(0,0,0,0.08)' } }
                        } : {}
                    }
                });
            }
        }

        // Render Dynamic Modal Chart
        async function renderModalChart(view, title, details, type = 'bar') {
            const data = await fetchChartData(view);
            document.getElementById('modal-title').innerText = title;
            document.getElementById('modal-details').innerText = details;

            const modalEl = document.getElementById('chartModal');
            modalEl.classList.add('active');

            const ctx = document.getElementById('modalCanvas').getContext('2d');
            if (modalChart) modalChart.destroy();

            modalChart = new Chart(ctx, {
                type: type,
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#000000' } }
                    },
                    scales: type !== 'doughnut' ? {
                        x: { ticks: { color: '#666666' }, grid: { color: 'rgba(0,0,0,0.08)' } },
                        y: { ticks: { color: '#666666' }, grid: { color: 'rgba(0,0,0,0.08)' } }
                    } : {}
                }
            });
        }

        function closeModal() {
            document.getElementById('chartModal').classList.remove('active');
        }

        function showProductsChart() { renderModalChart('chart_products', 'Product Comparison', 'Units, revenue, and profit distribution per product', 'bar'); }
        function showRegionsChart() { renderModalChart('chart_regions', 'Regional Breakdown', 'Revenue and profit totals across operating regions', 'doughnut'); }
        function showSalespeopleChart() { renderModalChart('chart_salespeople', 'Sales Representative Comparison', 'Units sold and revenue generated per team member', 'bar'); }
        function showTrendChart() { renderModalChart('chart_trend', 'Financial Performance Trend', 'Revenue, cost, and profit timeline over selected range', 'line'); }
    </script>
</body>
</html>