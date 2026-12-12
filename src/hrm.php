<?php
// Enable full error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ====================================================
// 1. DATABASE CONNECTION
// ====================================================
include 'db.php';

$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($mysqli->connect_error) {
    die("<div style='color:red; font-family:sans-serif; padding:20px;'><strong>Database Connection Failed:</strong> " . htmlspecialchars($mysqli->connect_error) . "</div>");
}

// Helper function for safe query execution
function safe_query($mysqli, $sql) {
    $result = $mysqli->query($sql);
    if (!$result) {
        echo "<div style='background:#f8d7da; color:#721c24; padding:10px; margin:10px 0; border-radius:4px;'>";
        echo "<strong>SQL Query Error:</strong> " . htmlspecialchars($mysqli->error) . "<br><code>" . htmlspecialchars($sql) . "</code>";
        echo "</div>";
        return false;
    }
    return $result;
}

// ACTION HANDLER: Add New Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_employee') {
    $fullName = trim($_POST['full_name']);
    $role = trim($_POST['role']);
    $deptId = intval($_POST['department_id']);
    $salary = floatval($_POST['salary']);
    $empCode = 'EMP-' . rand(1004, 9999);

    $stmt = $mysqli->prepare("INSERT INTO hrms_employees (emp_code, full_name, role, department_id, salary, status) VALUES (?, ?, ?, ?, ?, 'Active')");
    if ($stmt) {
        $stmt->bind_param("sssid", $empCode, $fullName, $role, $deptId, $salary);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: hrm.php?tab=directory");
    exit();
}

// ACTION HANDLER: Update Employee Details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_employee') {
    $empId = intval($_POST['emp_id']);
    $fullName = trim($_POST['full_name']);
    $role = trim($_POST['role']);
    $deptId = intval($_POST['department_id']);
    $salary = floatval($_POST['salary']);
    $status = trim($_POST['status']);

    $stmt = $mysqli->prepare("UPDATE hrms_employees SET full_name = ?, role = ?, department_id = ?, salary = ?, status = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("ssidsi", $fullName, $role, $deptId, $salary, $status, $empId);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: hrm.php?tab=directory");
    exit();
}

// ACTION HANDLER: Apply for Leave
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_leave') {
    $empId = intval($_POST['employee_id']);
    $leaveType = trim($_POST['leave_type']);
    $startDate = $_POST['start_date'];
    $endDate = $_POST['end_date'];

    $stmt = $mysqli->prepare("INSERT INTO hrms_leaves (employee_id, leave_type, start_date, end_date, status) VALUES (?, ?, ?, ?, 'Pending')");
    if ($stmt) {
        $stmt->bind_param("isss", $empId, $leaveType, $startDate, $endDate);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: hrm.php?tab=leaves");
    exit();
}

// ACTION HANDLER: Update Leave Request Status
if (isset($_GET['action']) && $_GET['action'] === 'update_leave') {
    $leaveId = intval($_GET['id']);
    $newStatus = ($_GET['status'] === 'Approved') ? 'Approved' : 'Rejected';

    $stmt = $mysqli->prepare("UPDATE hrms_leaves SET status = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("si", $newStatus, $leaveId);
        $stmt->execute();
        $stmt->close();

        // Update employee status to 'On Leave' if approved
        if ($newStatus === 'Approved') {
            $empStmt = $mysqli->prepare("UPDATE hrms_employees SET status = 'On Leave' WHERE id = (SELECT employee_id FROM hrms_leaves WHERE id = ?)");
            if ($empStmt) {
                $empStmt->bind_param("i", $leaveId);
                $empStmt->execute();
                $empStmt->close();
            }
        }
    }
    header("Location: hrm.php?tab=leaves");
    exit();
}

// ====================================================
// 2. FETCH DASHBOARD METRICS
// ====================================================
$totalEmployeesRes = safe_query($mysqli, "SELECT COUNT(*) as cnt FROM hrms_employees");
$totalEmployees = $totalEmployeesRes ? ($totalEmployeesRes->fetch_assoc()['cnt'] ?? 0) : 0;

$activeDeptsRes = safe_query($mysqli, "SELECT COUNT(*) as cnt FROM hrms_departments");
$activeDepartments = $activeDeptsRes ? ($activeDeptsRes->fetch_assoc()['cnt'] ?? 0) : 0;

$payrollRes = safe_query($mysqli, "SELECT SUM(salary) as total FROM hrms_employees WHERE status != 'Terminated'");
$monthlyPayroll = $payrollRes ? ($payrollRes->fetch_assoc()['total'] ?? 0.00) : 0.00;

$pendingLeavesRes = safe_query($mysqli, "SELECT COUNT(*) as cnt FROM hrms_leaves WHERE status = 'Pending'");
$pendingLeaves = $pendingLeavesRes ? ($pendingLeavesRes->fetch_assoc()['cnt'] ?? 0) : 0;

// Fetch departments for dropdown
$departmentsRes = safe_query($mysqli, "SELECT * FROM hrms_departments ORDER BY name ASC");
$departments = [];
if ($departmentsRes) {
    while ($d = $departmentsRes->fetch_assoc()) {
        $departments[] = $d;
    }
}

// Fetch active employees for dropdown
$employeesRes = safe_query($mysqli, "SELECT id, full_name, emp_code FROM hrms_employees WHERE status != 'Terminated' ORDER BY full_name ASC");
$allEmployees = [];
if ($employeesRes) {
    while ($e = $employeesRes->fetch_assoc()) {
        $allEmployees[] = $e;
    }
}

$activeTab = $_GET['tab'] ?? 'directory';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Enterprise Human Resource Management — Employee directory, attendance, leave requests, and payroll.">
    <meta name="theme-color" content="#ffffff">
    <title>Human Resource Management</title>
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

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: var(--font-body); }
        body { background-color: var(--canvas); color: var(--ink); padding: 20px; display: block; }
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
        .hrm-header-wrap {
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
        nav a.btn, nav button.btn { margin-left: 8px; }

        .nav-link { position: relative; padding: 8px 16px; margin-left: 8px; font-weight: 500; font-size: 20px; line-height: 1.4; color: var(--ink); text-decoration: none; }
        .nav-link:hover { text-decoration: underline; text-underline-offset: 4px; }
        .nav-link::after { display: none; }

        @media (max-width: 720px) {
            .menu-toggle { display: block; }
            .hrm-nav { position: absolute; top: 72px; right: 16px; z-index: 99; flex-direction: column; align-items: stretch; background: var(--canvas); padding: 8px; border-radius: 0; border: 1px solid var(--ink); transform: scale(0.96); opacity: 0; pointer-events: none; transition: all 0.25s ease; min-width: 200px; }
            .hrm-nav.open { transform: scale(1); opacity: 1; pointer-events: all; }
            .hrm-nav a, .hrm-nav button { margin: 4px 0 !important; width: 100%; text-align: center; justify-content: center; }
        }

        .header { display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 1.8rem; color: var(--ink); }

        /* Buttons — flat black, 3px radius, Arial label, no shadow */
        .btn {
            background: var(--ink); color: var(--canvas); border: 1px solid var(--ink); padding: 8px 16px;
            border-radius: 3px; font-family: var(--font-chrome); font-weight: 500; font-size: 16px; line-height: 1;
            cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
            transition: background 0.15s ease, color 0.15s ease; box-shadow: none;
        }
        .btn:hover { transform: none; box-shadow: none; background: var(--canvas); color: var(--ink); }
        .btn-secondary {
            background: var(--canvas); color: var(--ink); border: 1px solid var(--ink);
            box-shadow: none; font-weight: 500;
        }
        .btn-secondary:hover { background: var(--ink); color: var(--canvas); border-color: var(--ink); box-shadow: none; }
        .btn-sm { padding: 8px 14px; font-size: 13px; height: 36px; }

        .search-bar {
            width: 100%; padding: 12px 16px 12px 44px; margin-bottom: 16px;
            background: var(--canvas); border: 1px solid var(--hairline);
            color: var(--ink); font-family: var(--font-chrome); font-size: 15px; line-height: 1;
            border-radius: 3px; transition: border-color 0.2s ease;
        }
        .search-bar:focus { outline: none; border-color: var(--ink); box-shadow: none; }
        .search-wrap { position: relative; }
        .search-wrap::before { content: ''; position: absolute; left: 16px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; opacity: 0.5; pointer-events: none; background-size: contain; background-repeat: no-repeat; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23000000'%3E%3Cpath d='M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zM10.5 14A4.5 4.5 0 1 1 15 9.5 4.505 4.505 0 0 1 10.5 14z'/%3E%3C/svg%3E"); }

        /* Metrics — flat ink-bordered, invert on hover */
        .metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 28px; }
        .metric-card {
            background: var(--canvas); color: var(--ink);
            padding: 22px; border-radius: 0; border: 1px solid var(--ink);
            transition: background 0.2s ease, color 0.2s ease;
        }
        .metric-card:hover { background: var(--ink); color: var(--canvas); transform: none; box-shadow: none; }
        .metric-card p { color: var(--ink-muted); font-size: 12px; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700; }
        .metric-card h2 {
            font-family: var(--font-display); font-weight: 400;
            font-size: 1.7rem; line-height: 1; color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink); /* reset gradient text */
        }
        .metric-card:hover p { color: rgba(255,255,255,0.7); }
        .metric-card:hover h2 { color: var(--canvas); -webkit-text-fill-color: var(--canvas); }

        .nav-tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--ink); margin-bottom: 20px; padding-bottom: 0; flex-wrap: wrap; }
        .tab-btn {
            background: none; border: none; color: var(--ink-muted); padding: 10px 18px;
            font-family: var(--font-body); font-size: 0.95rem; font-weight: 500; cursor: pointer;
            border-bottom: 2px solid transparent; text-decoration: none;
            transition: all 0.2s ease;
        }
        .tab-btn:hover { color: var(--ink); background: rgba(0,0,0,0.04); }
        .tab-btn.active {
            color: var(--ink); border-bottom-color: var(--ink); font-weight: 700;
        }

        .tab-panel { display: none; background: var(--canvas); padding: 24px; border-radius: 0; border: 1px solid var(--ink); animation: fadeIn 0.35s ease; }
        .tab-panel.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; text-align: left; }
        th, td { padding: 12px 16px; border-bottom: 1px solid var(--hairline); font-size: 0.92rem; }
        thead th { color: var(--ink-muted); font-weight: 700; background: transparent; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.08em; border-bottom: 1px solid var(--ink); }
        tr { transition: background 0.15s; }
        tr:hover { background-color: rgba(0,0,0,0.04); }

        /* Badges — monochrome hierarchy: outlined, inverted, muted */
        .badge { padding: 4px 10px; border-radius: 3px; font-size: 0.72rem; font-weight: 700; display: inline-block; letter-spacing: 0.05em; border: 1px solid var(--ink); }
        .badge-success { background: var(--canvas); color: var(--ink); }
        .badge-warning { background: var(--ink); color: var(--canvas); }
        .badge-danger { background: var(--canvas); color: var(--ink-muted); border-color: var(--hairline); }

        .clickable-name { color: var(--ink); text-decoration: none; cursor: pointer; font-weight: 700; border-bottom: 1px solid transparent; transition: border-color 0.2s ease; }
        .clickable-name:hover { color: var(--ink); border-bottom-color: var(--ink); text-shadow: none; }

        /* Modals — flat white */
        .modal {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.7);
            justify-content: center; align-items: center; z-index: 1000;
            animation: modalFade 0.3s ease;
        }
        @keyframes modalFade { from { opacity: 0; } to { opacity: 1; } }
        .modal-content {
            background: var(--canvas); color: var(--ink);
            padding: 32px; border-radius: 3px; width: 100%; max-width: 500px;
            border: 1px solid var(--ink);
            animation: modalSlide 0.35s cubic-bezier(0.16,1,0.3,1);
        }
        @keyframes modalSlide { from { opacity: 0; transform: translateY(20px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .modal-content h3 {
            font-family: var(--font-display); font-weight: 400;
            font-size: 1.25rem; letter-spacing: 0.04em; text-transform: uppercase;
            margin-bottom: 20px; color: var(--ink);
        }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; color: var(--ink-muted); font-size: 0.8rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.08em; }
        .form-group input, .form-group select {
            width: 100%; padding: 12px 14px; background: var(--canvas);
            border: 1px solid var(--hairline); color: var(--ink); font-family: var(--font-chrome);
            border-radius: 3px; font-size: 15px; line-height: 1; transition: border-color 0.2s ease;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none; border-color: var(--ink); box-shadow: none;
        }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px; }

        .payslip-card { background: #fff; color: #000; padding: 28px; border: 1px solid var(--ink); border-radius: 0; margin-bottom: 16px; }
        .payslip-header { border-bottom: 2px solid #000; padding-bottom: 12px; margin-bottom: 16px; display: flex; justify-content: space-between; }
        .payslip-header h2 { font-size: 1.4rem; color: #000; }
        .payslip-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px; font-size: 0.9rem; }
        .payslip-table { width: 100%; border-collapse: collapse; margin: 16px 0; color: #000; }
        .payslip-table th, .payslip-table td { padding: 8px; border-bottom: 1px solid #ccc; font-size: 0.85rem; }
        .payslip-table th { background: rgba(0,0,0,0.05); color: #000; }
        .payslip-total { font-size: 1.1rem; font-weight: bold; text-align: right; margin-top: 12px; color: #000; }

        @media print {
            body * { visibility: hidden; }
            #payslipModal, #payslipModal * { visibility: visible; }
            #payslipModal { position: absolute; left: 0; top: 0; width: 100%; background: #fff; }
            .modal-actions { display: none; }
        }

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

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body>
    <div id="loader"><div class="loader-ring"></div></div>

    <div class="container">
        <div class="hrm-header-wrap reveal">
            <header class="header">
                <a class="brand" href="#" style="text-decoration:none; display:flex; gap:12px; align-items:center;">
                    <span class="logo">GH</span>
                    <span>
                        <span class="brand-title">Human Resource Management</span><br />
                        <span class="brand-sub">Efficiently manage your team's resources</span>
                    </span>
                </a>
                <button class="menu-toggle" aria-label="Toggle navigation" onclick="document.querySelector('.hrm-nav').classList.toggle('open')">☰</button>
                <nav class="hrm-nav" style="display:flex; gap:12px; align-items:center;">
                    <a href="landing_page.php" class="btn btn-secondary">Portfolio</a>
                    <a href="Contact.php" class="btn btn-secondary">Contact Us</a>
                    <button class="btn btn-secondary" onclick="openLeaveModal()">Apply Leave</button>
                    <button class="btn" onclick="openModal()">Add Employee</button>
                </nav>
            </header>
        </div>

        <div class="metrics-grid reveal">
            <div class="metric-card"><p>Total Staff</p><h2><?php echo $totalEmployees; ?></h2></div>
            <div class="metric-card"><p>Departments</p><h2><?php echo $activeDepartments; ?></h2></div>
            <div class="metric-card"><p>Monthly Payroll</p><h2>$<?php echo number_format($monthlyPayroll, 2); ?></h2></div>
            <div class="metric-card"><p>Pending Leaves</p><h2><?php echo $pendingLeaves; ?></h2></div>
        </div>

        <div class="nav-tabs reveal">
            <button class="tab-btn <?php echo $activeTab === 'directory' ? 'active' : ''; ?>" onclick="switchTab('directory', event)">Employee Directory</button>
            <button class="tab-btn <?php echo $activeTab === 'attendance' ? 'active' : ''; ?>" onclick="switchTab('attendance', event)">Attendance</button>
            <button class="tab-btn <?php echo $activeTab === 'leaves' ? 'active' : ''; ?>" onclick="switchTab('leaves', event)">Leave Requests</button>
            <button class="tab-btn <?php echo $activeTab === 'payroll' ? 'active' : ''; ?>" onclick="switchTab('payroll', event)">Payroll Summary</button>
        </div>

        <!-- Tab 1: Employee Directory -->
        <div id="tab-directory" class="tab-panel <?php echo $activeTab === 'directory' ? 'active' : ''; ?>">
            <div class="search-wrap">
                <input type="text" id="dirSearch" class="search-bar" placeholder="Search employees by name or role..." onkeyup="filterTable('dirSearch', 'directoryTable')">
            </div>
            <table id="directoryTable">
                <thead>
                    <tr>
                        <th>Emp ID</th><th>Name</th><th>Role</th><th>Department</th><th>Salary</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $empQuery = "SELECT e.*, d.name as dept_name FROM hrms_employees e LEFT JOIN hrms_departments d ON e.department_id = d.id ORDER BY e.id DESC";
                    $empRes = safe_query($mysqli, $empQuery);
                    if ($empRes && $empRes->num_rows > 0):
                        while ($emp = $empRes->fetch_assoc()):
                            $badgeClass = $emp['status'] === 'Active' ? 'badge-success' : ($emp['status'] === 'On Leave' ? 'badge-warning' : 'badge-danger');
                            
                            $eId = intval($emp['id']);
                            $eName = htmlspecialchars($emp['full_name'], ENT_QUOTES);
                            $eRole = htmlspecialchars($emp['role'], ENT_QUOTES);
                            $eDeptId = intval($emp['department_id']);
                            $eSalary = floatval($emp['salary']);
                            $eStatus = htmlspecialchars($emp['status'], ENT_QUOTES);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($emp['emp_code']); ?></td>
                        <td><strong><?php echo htmlspecialchars($emp['full_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($emp['role']); ?></td>
                        <td><?php echo htmlspecialchars($emp['dept_name'] ?? 'Unassigned'); ?></td>
                        <td>$<?php echo number_format($emp['salary'], 2); ?></td>
                        <td><span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($emp['status']); ?></span></td>
                        <td>
                            <button class="btn btn-secondary" style="padding:5px 12px; font-size:0.78rem;" onclick="openEditModal(<?php echo $eId; ?>, '<?php echo $eName; ?>', '<?php echo $eRole; ?>', <?php echo $eDeptId; ?>, <?php echo $eSalary; ?>, '<?php echo $eStatus; ?>')">
                                Edit
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="7" style="text-align:center; color:var(--ink-muted); padding: 28px 0;">No employees found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Tab 2: Attendance -->
        <div id="tab-attendance" class="tab-panel <?php echo $activeTab === 'attendance' ? 'active' : ''; ?>">
            <table>
                <thead>
                    <tr><th>Date</th><th>Employee</th><th>Check In</th><th>Check Out</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php
                    $attQuery = "SELECT a.*, e.full_name FROM hrms_attendance a JOIN hrms_employees e ON a.employee_id = e.id ORDER BY a.work_date DESC";
                    $attRes = safe_query($mysqli, $attQuery);
                    if ($attRes && $attRes->num_rows > 0):
                        while ($att = $attRes->fetch_assoc()):
                            $badgeClass = $att['status'] === 'On Time' ? 'badge-success' : 'badge-warning';
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($att['work_date']); ?></td>
                        <td><?php echo htmlspecialchars($att['full_name']); ?></td>
                        <td><?php echo $att['check_in'] ? date('h:i A', strtotime($att['check_in'])) : '--'; ?></td>
                        <td><?php echo $att['check_out'] ? date('h:i A', strtotime($att['check_out'])) : '--'; ?></td>
                        <td><span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($att['status']); ?></span></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5" style="text-align:center; color:var(--ink-muted); padding: 28px 0;">No attendance records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Tab 3: Leave Requests -->
        <div id="tab-leaves" class="tab-panel <?php echo $activeTab === 'leaves' ? 'active' : ''; ?>">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
                <p style="color:var(--ink-muted); font-size:0.9rem;">Manage employee leave requests or create a new request below.</p>
                <button class="btn" style="padding:7px 16px; font-size:0.85rem;" onclick="openLeaveModal()">+ New Leave Application</button>
            </div>
            <table>
                <thead>
                    <tr><th>Employee</th><th>Leave Type</th><th>Start Date</th><th>End Date</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php
                    $leaveQuery = "SELECT l.*, e.full_name FROM hrms_leaves l JOIN hrms_employees e ON l.employee_id = e.id ORDER BY l.id DESC";
                    $leaveRes = safe_query($mysqli, $leaveQuery);
                    if ($leaveRes && $leaveRes->num_rows > 0):
                        while ($l = $leaveRes->fetch_assoc()):
                            $badgeClass = $l['status'] === 'Approved' ? 'badge-success' : ($l['status'] === 'Pending' ? 'badge-warning' : 'badge-danger');
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($l['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($l['leave_type']); ?></td>
                        <td><?php echo htmlspecialchars($l['start_date']); ?></td>
                        <td><?php echo htmlspecialchars($l['end_date']); ?></td>
                        <td><span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($l['status']); ?></span></td>
                        <td>
                            <?php if ($l['status'] === 'Pending'): ?>
                                <a href="hrm.php?action=update_leave&id=<?php echo $l['id']; ?>&status=Approved" class="btn btn-sm" style="margin-right:6px;">Approve</a>
                                <a href="hrm.php?action=update_leave&id=<?php echo $l['id']; ?>&status=Rejected" class="btn btn-secondary btn-sm">Reject</a>
                            <?php else: ?>
                                <small style="color:var(--ink-muted)">Processed</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--ink-muted); padding: 28px 0;">No leave requests found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Tab 4: Payroll Summary -->
        <div id="tab-payroll" class="tab-panel <?php echo $activeTab === 'payroll' ? 'active' : ''; ?>">
            <p style="color:var(--ink-muted); margin-bottom:14px; font-size:0.9rem;"><em>Click an employee's name or button to generate their detailed monthly payslip.</em></p>
            <table>
                <thead>
                    <tr><th>Emp ID</th><th>Employee Name</th><th>Role</th><th>Department</th><th>Base Salary</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php
                    $payQuery = "SELECT e.*, d.name as dept_name FROM hrms_employees e LEFT JOIN hrms_departments d ON e.department_id = d.id WHERE e.status != 'Terminated' ORDER BY e.full_name ASC";
                    $payRes = safe_query($mysqli, $payQuery);
                    if ($payRes && $payRes->num_rows > 0):
                        while ($p = $payRes->fetch_assoc()):
                            $eCode = htmlspecialchars($p['emp_code'], ENT_QUOTES);
                            $eName = htmlspecialchars($p['full_name'], ENT_QUOTES);
                            $eRole = htmlspecialchars($p['role'], ENT_QUOTES);
                            $eDept = htmlspecialchars($p['dept_name'] ?? 'General', ENT_QUOTES);
                            $eSalary = floatval($p['salary']);
                    ?>
                    <tr>
                        <td><?php echo $eCode; ?></td>
                        <td>
                            <span class="clickable-name" onclick="generatePayslip('<?php echo $eCode; ?>', '<?php echo $eName; ?>', '<?php echo $eRole; ?>', '<?php echo $eDept; ?>', <?php echo $eSalary; ?>)">
                                <?php echo htmlspecialchars($p['full_name']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($p['role']); ?></td>
                        <td><?php echo htmlspecialchars($p['dept_name'] ?? 'Unassigned'); ?></td>
                        <td>$<?php echo number_format($p['salary'], 2); ?></td>
                        <td>
                            <button class="btn" style="padding:5px 12px; font-size:0.78rem; box-shadow:none;" onclick="generatePayslip('<?php echo $eCode; ?>', '<?php echo $eName; ?>', '<?php echo $eRole; ?>', '<?php echo $eDept; ?>', <?php echo $eSalary; ?>)">
                                View Payslip
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--ink-muted); padding: 28px 0;">No active payroll data available.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Modal Form: Add Employee -->
        <div id="empModal" class="modal">
            <div class="modal-content">
                <h3>Add New Employee</h3>
                <form action="hrm.php" method="POST">
                    <input type="hidden" name="action" value="add_employee">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" required placeholder="e.g. Jane Doe">
                    </div>
                    <div class="form-group">
                        <label>Role / Position</label>
                        <input type="text" name="role" required placeholder="e.g. Systems Administrator">
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select name="department_id" required>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Base Monthly Salary ($)</label>
                        <input type="number" step="0.01" name="salary" required placeholder="5000.00">
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                        <button type="submit" class="btn">Save Employee</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form: Edit Employee -->
        <div id="editEmpModal" class="modal">
            <div class="modal-content">
                <h3>Edit Employee Details</h3>
                <form action="hrm.php" method="POST">
                    <input type="hidden" name="action" value="edit_employee">
                    <input type="hidden" name="emp_id" id="edit_emp_id">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" id="edit_full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Role / Position</label>
                        <input type="text" name="role" id="edit_role" required>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select name="department_id" id="edit_department_id" required>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Base Monthly Salary ($)</label>
                        <input type="number" step="0.01" name="salary" id="edit_salary" required>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="edit_status" required>
                            <option value="Active">Active</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Terminated">Terminated</option>
                        </select>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                        <button type="submit" class="btn">Update Employee</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form: Apply for Leave -->
        <div id="leaveModal" class="modal">
            <div class="modal-content">
                <h3>Apply for Leave</h3>
                <form action="hrm.php" method="POST">
                    <input type="hidden" name="action" value="apply_leave">
                    <div class="form-group">
                        <label>Select Employee</label>
                        <select name="employee_id" required>
                            <option value="">-- Choose Employee --</option>
                            <?php foreach ($allEmployees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>">
                                    <?php echo htmlspecialchars($emp['full_name']); ?> (<?php echo htmlspecialchars($emp['emp_code']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Leave Type</label>
                        <select name="leave_type" required>
                            <option value="Annual Leave">Annual Leave</option>
                            <option value="Sick Leave">Sick Leave</option>
                            <option value="Maternity / Paternity">Maternity / Paternity</option>
                            <option value="Unpaid Leave">Unpaid Leave</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" required>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeLeaveModal()">Cancel</button>
                        <button type="submit" class="btn">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form: Payslip Output -->
        <div id="payslipModal" class="modal">
            <div class="modal-content" style="max-width: 600px;">
                <div class="payslip-card" id="payslipPrintArea">
                    <div class="payslip-header">
                        <div>
                            <h2>PAYSLIP</h2>
                            <small style="color:#666;">Pay Period: Current Month</small>
                        </div>
                        <div style="text-align:right;">
                            <strong style="font-size:1.1rem; color:#000;">Enterprise HRMS</strong><br>
                            <small style="color:#666;">Confidential Statement</small>
                        </div>
                    </div>

                    <div class="payslip-grid">
                        <div><strong>Employee Name:</strong> <span id="psName"></span></div>
                        <div><strong>Employee Code:</strong> <span id="psCode"></span></div>
                        <div><strong>Department:</strong> <span id="psDept"></span></div>
                        <div><strong>Designation:</strong> <span id="psRole"></span></div>
                    </div>

                    <table class="payslip-table">
                        <thead>
                            <tr><th>Earnings</th><th>Amount ($)</th><th>Deductions</th><th>Amount ($)</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Basic Salary</td>
                                <td id="psBasic">$0.00</td>
                                <td>Tax / PAYE (12%)</td>
                                <td id="psTax">$0.00</td>
                            </tr>
                            <tr>
                                <td>Housing Allowance</td>
                                <td id="psHousing">$0.00</td>
                                <td>Health Insurance</td>
                                <td id="psHealth">$0.00</td>
                            </tr>
                            <tr>
                                <td>Transport Allowance</td>
                                <td id="psTransport">$0.00</td>
                                <td>Pension Scheme (5%)</td>
                                <td id="psPension">$0.00</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="payslip-total">
                        Net Payable Amount: <span id="psNet">$0.00</span>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closePayslipModal()">Close</button>
                    <button type="button" class="btn" onclick="window.print()">Print Payslip</button>
                </div>
            </div>
        </div>

        <section id="about" style="margin-top:28px" class="reveal">
            <div class="tab-panel active" style="animation:none;border:none;padding:0;">
                <h2 style="margin:0 0 10px 0;font-family:var(--font-display);font-weight:400;font-size:24px;letter-spacing:0.04em;text-transform:uppercase;">About</h2>
                <p style="margin:0 0 18px 0;color:var(--ink-muted);line-height:1.7">Once at a company i worked for, I noticed the limitations of existing HRM systems and the need for a more flexible solution.</p>
                <p style="margin:0 0 18px 0;color:var(--ink-muted);line-height:1.7">This HRM system is designed for customers who need a more adaptable approach to human resources management, Of Course its not complete as the needs for every organisation is different but it provides a solid foundation.</p>
            </div>
        </section>

        <section id="contact" style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;gap:18px" class="reveal">
            <div style="background:var(--canvas);border:1px solid var(--ink);border-radius:0;padding:16px;flex:1">
                <strong>Let's build something great</strong>
                <p style="margin:6px 0 0 0;color:var(--ink-muted)">Available for freelance, contract or full-time work.</p>
            </div>
            <div>
                <a href="mailto:garysangwani@gmail.com" class="btn" style="display:inline-block">Email me</a>
            </div>
        </section>

        <footer style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--ink); color: var(--ink-muted); font-size: 0.85rem; text-align:center;" class="reveal">© <span id="year"></span> Gareth Harriott Freelance Developer <br> <a href="terms.php" style="color:var(--ink); text-decoration:underline; text-underline-offset:3px;">Terms of Service</a></footer>

    </div>

    <button id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Scroll to top">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="width:18px;height:18px;">
            <path d="M12 5v14M5 12l7-7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
        </svg>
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

        // Mobile nav
        document.querySelectorAll('.hrm-nav a, .hrm-nav button').forEach(link => {
            link.addEventListener('click', () => document.querySelector('.hrm-nav').classList.remove('open'));
        });

        // ============================================
        // ORIGINAL HRM FUNCTIONS — PRESERVED EXACTLY
        // ============================================
        function openModal() { document.getElementById('empModal').style.display = 'flex'; }
        function closeModal() { document.getElementById('empModal').style.display = 'none'; }
        
        function openLeaveModal() { document.getElementById('leaveModal').style.display = 'flex'; }
        function closeLeaveModal() { document.getElementById('leaveModal').style.display = 'none'; }
        
        function closePayslipModal() { document.getElementById('payslipModal').style.display = 'none'; }

        function openEditModal(id, name, role, deptId, salary, status) {
            document.getElementById('edit_emp_id').value = id;
            document.getElementById('edit_full_name').value = name;
            document.getElementById('edit_role').value = role;
            document.getElementById('edit_department_id').value = deptId;
            document.getElementById('edit_salary').value = salary;
            document.getElementById('edit_status').value = status;

            document.getElementById('editEmpModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editEmpModal').style.display = 'none';
        }

        function switchTab(tabName, event) {
            document.querySelectorAll('.tab-panel').forEach(panel => panel.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));

            const targetPanel = document.getElementById('tab-' + tabName);
            if (targetPanel) targetPanel.classList.add('active');

            if (event && event.currentTarget) {
                event.currentTarget.classList.add('active');
            }
            window.history.pushState(null, '', 'hrm.php?tab=' + tabName);
        }

        function generatePayslip(code, name, role, dept, salary) {
            const basic = parseFloat(salary) || 0;
            const housing = basic * 0.10;    // 10% Housing allowance
            const transport = basic * 0.05;  // 5% Transport allowance
            
            const tax = basic * 0.12;        // 12% Income Tax
            const health = 150.00;           // Fixed Health Insurance
            const pension = basic * 0.05;    // 5% Pension

            const totalEarnings = basic + housing + transport;
            const totalDeductions = tax + health + pension;
            const netPay = totalEarnings - totalDeductions;

            document.getElementById('psCode').textContent = code;
            document.getElementById('psName').textContent = name;
            document.getElementById('psRole').textContent = role;
            document.getElementById('psDept').textContent = dept;

            document.getElementById('psBasic').textContent = '$' + basic.toFixed(2);
            document.getElementById('psHousing').textContent = '$' + housing.toFixed(2);
            document.getElementById('psTransport').textContent = '$' + transport.toFixed(2);

            document.getElementById('psTax').textContent = '$' + tax.toFixed(2);
            document.getElementById('psHealth').textContent = '$' + health.toFixed(2);
            document.getElementById('psPension').textContent = '$' + pension.toFixed(2);

            document.getElementById('psNet').textContent = '$' + netPay.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

            document.getElementById('payslipModal').style.display = 'flex';
        }

        function filterTable(inputId, tableId) {
            const input = document.getElementById(inputId);
            const filter = input.value.toLowerCase();
            const table = document.getElementById(tableId);
            const trs = table.getElementsByTagName('tr');

            for (let i = 1; i < trs.length; i++) {
                const tdName = trs[i].getElementsByTagName('td')[1];
                const tdRole = trs[i].getElementsByTagName('td')[2];
                if (tdName || tdRole) {
                    const nameTxt = tdName.textContent || tdName.innerText;
                    const roleTxt = tdRole.textContent || tdRole.innerText;
                    if (nameTxt.toLowerCase().indexOf(filter) > -1 || roleTxt.toLowerCase().indexOf(filter) > -1) {
                        trs[i].style.display = "";
                    } else {
                        trs[i].style.display = "none";
                    }
                }
            }
        }
    </script>
</body>
</html>