<?php
session_start();

// SECURITY CHECK: If the user is not logged in, redirect them to the login page.
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

// Database Connection Details
$servername = "localhost";
$db_username = "root";
$db_password = "";
$dbname = "authent";

// Create connection
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}

// Initialize messages
$success_message = isset($_SESSION['customer_success']) ? $_SESSION['customer_success'] : '';
$error_message = isset($_SESSION['customer_error']) ? $_SESSION['customer_error'] : '';

// Clear session messages after retrieval
unset($_SESSION['customer_success']);
unset($_SESSION['customer_error']);

// Get current page from URL or default to dashboard
$current_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Get search query if exists
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Check if customers table exists
$table_check = $conn->query("SHOW TABLES LIKE 'customers'");
if ($table_check->num_rows == 0) {
    $error_message = "Customers table not found. Please run the <a href='setup_database.php'>setup script</a> first.";
    $total_customers = 0;
    $completed_registrations = 0;
    $pending_registrations = 0;
} else {
    // Get statistics
    $stats_sql = "SELECT COUNT(*) as total FROM customers";
    $stats_result = $conn->query($stats_sql);
    if ($stats_result) {
        $total_customers = $stats_result->fetch_assoc()['total'];
    }

    $completed_sql = "SELECT COUNT(*) as completed FROM customers WHERE status = 'completed'";
    $completed_result = $conn->query($completed_sql);
    if ($completed_result) {
        $completed_registrations = $completed_result->fetch_assoc()['completed'];
    }

    $pending_sql = "SELECT COUNT(*) as pending FROM customers WHERE status = 'pending'";
    $pending_result = $conn->query($pending_sql);
    if ($pending_result) {
        $pending_registrations = $pending_result->fetch_assoc()['pending'];
    }
}

// Function to display time in human-readable format
function time_elapsed_string($datetime, $full = false)
{
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );

    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NCBA-Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --ncba-primary: #1E88E5;
            --ncba-secondary: #1565C0;
            --ncba-accent: #42A5F5;
            --ncba-light: #E3F2FD;
            --ncba-gray: #F8F9FA;
            --ncba-text: #333333;
            --ncba-border: #E0E0E0;
            --ncba-success: #28A745;
            --ncba-warning: #FFC107;
            --ncba-danger: #DC3545;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            margin: 0;
            padding: 0;
            color: var(--ncba-text);
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Quick Actions Styles */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .action-card {
            background: white;
            padding: 25px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-color: var(--ncba-primary);
        }

        .action-card i {
            font-size: 2rem;
            color: var(--ncba-primary);
            margin-bottom: 12px;
        }

        .action-card h4 {
            margin: 0;
            color: var(--ncba-text);
            font-size: 1rem;
            font-weight: 600;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, var(--ncba-primary), var(--ncba-secondary));
            color: white;
            padding: 0;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h3 {
            margin: 0;
            font-size: 1.4rem;
            font-weight: 700;
            color: white;
        }

        .sidebar-header p {
            margin: 5px 0 0 0;
            opacity: 0.9;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }

        .nav-links li {
            margin: 5px 0;
        }

        .nav-links a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .nav-links a:hover {
            background: rgba(255, 255, 255, 0.15);
            border-left-color: var(--ncba-accent);
        }

        .nav-links a.active {
            background: rgba(66, 165, 245, 0.25);
            border-left-color: var(--ncba-accent);
            color: white;
            font-weight: 600;
        }

        .nav-links i {
            margin-right: 12px;
            width: 18px;
            text-align: center;
            font-size: 1rem;
        }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            padding: 25px;
            margin-left: 260px;
            background: #f5f7fb;
        }

        .header {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        .welcome-text h1 {
            margin: 0;
            color: var(--ncba-primary);
            font-size: 1.6rem;
            font-weight: 700;
        }

        .welcome-text p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 0.95rem;
        }

        .user-info .btn-logout {
            background: var(--ncba-primary);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .user-info .btn-logout:hover {
            background: var(--ncba-secondary);
        }

        /* Improved Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            text-align: center;
            border-left: 4px solid var(--ncba-primary);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .stat-card.total-members {
            border-left-color: var(--ncba-primary);
        }

        .stat-card.completed-registrations {
            border-left-color: var(--ncba-success);
        }

        .stat-card.pending-registrations {
            border-left-color: var(--ncba-warning);
        }

        .stat-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.2rem;
        }

        .stat-card.total-members .stat-card-icon {
            background: var(--ncba-light);
            color: var(--ncba-primary);
        }

        .stat-card.completed-registrations .stat-card-icon {
            background: #F0FFF4;
            color: var(--ncba-success);
        }

        .stat-card.pending-registrations .stat-card-icon {
            background: #FFFBF0;
            color: var(--ncba-warning);
        }

        .stat-card h3 {
            margin: 0 0 8px 0;
            font-size: 0.8rem;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .stat-card .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--ncba-text);
            margin: 0;
        }

        /* Content Sections */
        .content-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            padding: 25px;
            margin-bottom: 25px;
        }

        .section-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--ncba-border);
        }

        .section-header h2 {
            margin: 0;
            color: var(--ncba-primary);
            font-size: 1.4rem;
            font-weight: 700;
        }

        /* Search Bar Styles */
        .search-container {
            background: var(--ncba-light);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .search-input {
            flex: 1;
            position: relative;
        }

        .search-input .form-control {
            padding-left: 40px;
        }

        .search-input i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ncba-primary);
        }

        .btn-search {
            background: var(--ncba-primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-search:hover {
            background: var(--ncba-secondary);
        }

        .btn-clear {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-clear:hover {
            background: #5a6268;
            color: white;
        }

        .search-results-info {
            color: #666;
            font-size: 0.9rem;
            margin-top: 10px;
        }

        /* Customer Table */
        .customer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 5px rgba(0, 0, 0, 0.05);
            font-size: 0.9rem;
        }

        .customer-table th {
            background: var(--ncba-primary);
            color: white;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .customer-table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--ncba-border);
            color: var(--ncba-text);
        }

        .customer-table tr:hover {
            background: var(--ncba-light);
        }

        /* Form Styles */
        .vertical-form {
            max-width: 600px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: var(--ncba-primary);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--ncba-border);
            border-radius: 6px;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            background: white;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: var(--ncba-primary);
            outline: none;
            box-shadow: 0 0 0 2px rgba(30, 136, 229, 0.1);
        }

        .input-with-icon {
            position: relative;
        }

        .input-with-icon .form-control {
            padding-left: 40px;
        }

        .input-with-icon i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ncba-primary);
            font-size: 1rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--ncba-primary), var(--ncba-accent));
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--ncba-secondary), var(--ncba-primary));
            transform: translateY(-1px);
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .alert-success {
            background: #F0FFF4;
            border-color: var(--ncba-success);
            color: #2D5A3D;
        }

        .alert-error {
            background: #FFF5F5;
            border-color: var(--ncba-danger);
            color: #C53030;
        }

        .form-description {
            color: #666;
            font-size: 0.85rem;
            margin-top: 4px;
            margin-bottom: 10px;
            font-style: italic;
        }

        .required-field::after {
            content: " *";
            color: var(--ncba-danger);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-completed {
            background: #F0FFF4;
            color: var(--ncba-success);
        }

        .status-pending {
            background: #FFFBF0;
            color: var(--ncba-warning);
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-results i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 15px;
        }

        /* Signature Capture Styles */
        .signature-section {
            background: var(--ncba-light);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .signature-option {
            margin-bottom: 20px;
        }

        .signature-option input[type="radio"] {
            margin-right: 10px;
        }

        .signature-option label {
            font-weight: 600;
            color: var(--ncba-text);
        }

        .option-content {
            padding: 15px;
            background: white;
            border-radius: 6px;
            border: 2px dashed var(--ncba-border);
            margin-top: 10px;
        }

        #signatureCanvas {
            border: 1px solid var(--ncba-border);
            border-radius: 4px;
            background: white;
            cursor: crosshair;
        }

        #previewImage {
            max-width: 300px;
            max-height: 150px;
            border: 1px solid var(--ncba-border);
            border-radius: 4px;
        }

        .signature-instructions {
            color: #666;
            font-size: 0.85rem;
            margin-top: 5px;
            font-style: italic;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-university"></i> NCBA BANK</h3>
                <p>Customer Management</p>
            </div>
            <ul class="nav-links">
                <li><a href="?page=dashboard" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a></li>
                <li><a href="?page=register" class="<?php echo $current_page == 'register' ? 'active' : ''; ?>">
                        <i class="fas fa-user-plus"></i> Register Customer
                    </a></li>
                <li><a href="?page=customers" class="<?php echo $current_page == 'customers' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> All Customers
                    </a></li>
                <li><a href="?page=reports" class="<?php echo $current_page == 'reports' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a></li>
                <li><a href="?page=loans" class="<?php echo $current_page == 'loans' ? 'active' : ''; ?>">
                        <i class="fas fa-hand-holding-usd"></i> Loans
                    </a></li>
                <li><a href="?page=settings" class="<?php echo $current_page == 'settings' ? 'active' : ''; ?>">
                        <i class="fas fa-cogs"></i> Settings
                    </a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="welcome-text">
                        <h1>Dashboard</h1>
                        <p>Welcome <b><?php echo htmlspecialchars($_SESSION["username"]); ?></b></p>
                    </div>
                    <div class="user-info">
                        <a href="logout.php" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- Display Messages -->
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- Page Content Based on Navigation -->
            <?php if ($current_page == 'dashboard'): ?>
                <div class="content-section">
                    <div class="section-header">
                        <h2><i class="fas fa-chart-line"></i> Quick Overview</h2>
                    </div>
                    <p style="font-size: 0.95rem; color: #666; line-height: 1.5; margin-bottom: 30px;">
                        Welcome to the NCBA Bank Customer Management System. Monitor your customer base and manage customer relationships efficiently.
                    </p>

                    <div class="quick-actions">
                        <div class="action-card" onclick="window.location.href='?page=register'">
                            <i class="fas fa-user-plus"></i>
                            <h4>Register New Customer</h4>
                        </div>
                        <div class="action-card" onclick="window.location.href='?page=customers'">
                            <i class="fas fa-users"></i>
                            <h4>View All Customers</h4>
                        </div>
                        <div class="action-card" onclick="window.location.href='?page=reports'">
                            <i class="fas fa-file-alt"></i>
                            <h4>Generate Reports</h4>
                        </div>
                        <div class="action-card" onclick="window.location.href='?page=loans'">
                            <i class="fas fa-money-bill-wave"></i>
                            <h4>Loan Management</h4>
                        </div>
                    </div>
                </div>

                <!-- Reports & Analytics Section -->
                <div class="content-section">
                    <div class="section-header">
                        <h2><i class="fas fa-chart-bar"></i> Reports & Analytics</h2>
                    </div>

                    <div class="analytics-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                        <!-- Customer Status Distribution -->
                        <div class="analytics-card" style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                            <h4 style="margin: 0 0 15px 0; color: var(--ncba-primary); font-size: 1rem;">
                                <i class="fas fa-chart-pie"></i> Customer Status
                            </h4>
                            <canvas id="statusChart" height="200"></canvas>
                        </div>

                        <!-- Registration Trends -->
                        <div class="analytics-card" style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                            <h4 style="margin: 0 0 15px 0; color: var(--ncba-primary); font-size: 1rem;">
                                <i class="fas fa-chart-line"></i> Registration Trends
                            </h4>
                            <canvas id="registrationChart" height="200"></canvas>
                        </div>

                        <!-- Monthly Growth -->
                        <div class="analytics-card" style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                            <h4 style="margin: 0 0 15px 0; color: var(--ncba-primary); font-size: 1rem;">
                                <i class="fas fa-chart-bar"></i> Monthly Growth
                            </h4>
                            <canvas id="growthChart" height="200"></canvas>
                        </div>
                    </div>

                    <!-- Key Metrics Cards -->
                    <div class="metrics-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 25px;">
                        <div class="metric-card" style="background: linear-gradient(135deg, #1E88E5, #42A5F5); color: white; padding: 20px; border-radius: 8px; text-align: center;">
                            <div class="metric-value" style="font-size: 2rem; font-weight: 700; margin-bottom: 5px;">
                                <?php echo $total_customers; ?>
                            </div>
                            <div class="metric-label" style="font-size: 0.85rem; opacity: 0.9;">
                                Total Customers
                            </div>
                        </div>

                        <div class="metric-card" style="background: linear-gradient(135deg, #28A745, #20C997); color: white; padding: 20px; border-radius: 8px; text-align: center;">
                            <div class="metric-value" style="font-size: 2rem; font-weight: 700; margin-bottom: 5px;">
                                <?php echo $completed_registrations; ?>
                            </div>
                            <div class="metric-label" style="font-size: 0.85rem; opacity: 0.9;">
                                Active Accounts
                            </div>
                        </div>

                        <div class="metric-card" style="background: linear-gradient(135deg, #FFC107, #FFD54F); color: #000; padding: 20px; border-radius: 8px; text-align: center;">
                            <div class="metric-value" style="font-size: 2rem; font-weight: 700; margin-bottom: 5px;">
                                <?php echo $pending_registrations; ?>
                            </div>
                            <div class="metric-label" style="font-size: 0.85rem; opacity: 0.9;">
                                Pending Approval
                            </div>
                        </div>

                        <div class="metric-card" style="background: linear-gradient(135deg, #6F42C1, #E83E8C); color: white; padding: 20px; border-radius: 8px; text-align: center;">
                            <div class="metric-value" style="font-size: 2rem; font-weight: 700; margin-bottom: 5px;">
                                <?php
                                $completion_rate = $total_customers > 0 ? round(($completed_registrations / $total_customers) * 100) : 0;
                                echo $completion_rate . '%';
                                ?>
                            </div>
                            <div class="metric-label" style="font-size: 0.85rem; opacity: 0.9;">
                                Completion Rate
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity & Insights -->
                    <div class="insights-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
                        <!-- Recent Registrations -->
                        <div class="insight-card" style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                            <h4 style="margin: 0 0 15px 0; color: var(--ncba-primary); font-size: 1rem;">
                                <i class="fas fa-clock"></i> Recent Registrations
                            </h4>
                            <div class="recent-list" style="max-height: 200px; overflow-y: auto;">
                                <?php
                                $recent_sql = "SELECT name, account_number, registration_date FROM customers ORDER BY registration_date DESC LIMIT 5";
                                $recent_result = $conn->query($recent_sql);

                                if ($recent_result && $recent_result->num_rows > 0) {
                                    while ($recent = $recent_result->fetch_assoc()) {
                                        $time_ago = time_elapsed_string($recent['registration_date']);
                                        echo "
                        <div style='display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f0f0f0;'>
                            <div>
                                <div style='font-weight: 600;'>{$recent['name']}</div>
                                <div style='font-size: 0.8rem; color: #666;'>Acc: {$recent['account_number']}</div>
                            </div>
                            <div style='font-size: 0.8rem; color: #999;'>{$time_ago}</div>
                        </div>
                        ";
                                    }
                                } else {
                                    echo "<p style='color: #666; text-align: center;'>No recent registrations</p>";
                                }
                                ?>
                            </div>
                        </div>

                        <!-- Performance Insights -->
                        <div class="insight-card" style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                            <h4 style="margin: 0 0 15px 0; color: var(--ncba-primary); font-size: 1rem;">
                                <i class="fas fa-lightbulb"></i> Performance Insights
                            </h4>
                            <div class="insights-list">
                                <?php
                                // Calculate some insights
                                $today_count = $conn->query("SELECT COUNT(*) as count FROM customers WHERE DATE(registration_date) = CURDATE()")->fetch_assoc()['count'];
                                $week_count = $conn->query("SELECT COUNT(*) as count FROM customers WHERE registration_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['count'];
                                $month_count = $conn->query("SELECT COUNT(*) as count FROM customers WHERE registration_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch_assoc()['count'];

                                $insights = [
                                    "Today's Registrations" => $today_count,
                                    "Last 7 Days" => $week_count,
                                    "Last 30 Days" => $month_count,
                                    "Avg. Daily Rate" => round($month_count / 30, 1)
                                ];

                                foreach ($insights as $label => $value) {
                                    echo "
                    <div style='display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f0f0f0;'>
                        <span style='font-size: 0.9rem;'>{$label}</span>
                        <span style='font-weight: 600; color: var(--ncba-primary);'>{$value}</span>
                    </div>
                    ";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($current_page == 'register'): ?>
                <!-- Customer Registration Form -->
                <div style="background: var(--ncba-light); padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--ncba-primary);">
                    <h5 style="margin: 0 0 10px 0; color: var(--ncba-primary);">
                        <i class="fas fa-info-circle"></i> Account Creation
                    </h5>
                    <p style="margin: 0; font-size: 0.9rem; color: #666;">
                        Upon registration, the system will automatically generate:
                    </p>
                    <ul style="margin: 8px 0 0 0; font-size: 0.85rem; color: #666;">
                        <li>Unique NCBA Account Number</li>
                        <li>Temporary PIN</li>
                    </ul>
                </div>
                <div class="content-section">
                    <div class="section-header">
                        <h2><i class="fas fa-user-plus"></i> Register New Customer</h2>
                    </div>

                    <form action="includes/register_customer.inc.php" method="POST" class="vertical-form" enctype="multipart/form-data" id="registrationForm">
                        <!-- Personal Information Section -->
                        <div style="background: var(--ncba-light); padding: 20px; border-radius: 8px; margin-bottom: 25px;">
                            <h4 style="color: var(--ncba-primary); margin-bottom: 20px;">
                                <i class="fas fa-user-circle"></i> Personal Information
                            </h4>
                            
                            <div class="form-group">
                                <label for="name" class="required-field">Full Name</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control" id="name" name="name" placeholder="Enter customer's full name" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="email" class="required-field">Email Address</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-envelope"></i>
                                    <input type="email" class="form-control" id="email" name="email" placeholder="jack@abc.com" required>
                                </div>
                                <div class="form-description">For example, jack@abc.com</div>
                            </div>

                            <div class="form-group">
                                <label for="id_number" class="required-field">ID/Passport Number</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-id-card"></i>
                                    <input type="text" class="form-control" id="id_number" name="id_number" placeholder="Enter ID or Passport number" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="phone" class="required-field">Mobile Number</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-phone"></i>
                                    <input type="text" class="form-control" id="phone" name="phone" placeholder="+254 712 345 678" required>
                                </div>
                                <div class="form-description">E.g. +254 712 345 678</div>
                            </div>
                        </div>

                        <!-- Signature Capture Section (RIGHT AFTER MOBILE NUMBER) -->
                        <div class="form-group">
                            <label for="signature" class="required-field">Customer Signature</label>
                            <div style="background: var(--ncba-light); padding: 20px; border-radius: 8px; margin-bottom: 15px;">
                                <h6 style="color: var(--ncba-primary); margin-bottom: 15px;">
                                    <i class="fas fa-signature"></i> Signature Capture Options
                                </h6>

                                <!-- Option 1: Upload Signature Photo -->
                                <div style="margin-bottom: 20px;">
                                    <div style="display: flex; align-items: center; margin-bottom: 10px;">
                                        <input type="radio" id="uploadOption" name="signatureMethod" value="upload" checked style="margin-right: 10px;">
                                        <label for="uploadOption" style="font-weight: 600; color: var(--ncba-text);">
                                            Upload Signature Photo
                                        </label>
                                    </div>
                                    <div id="uploadSection" style="padding: 15px; background: white; border-radius: 6px; border: 2px dashed var(--ncba-border);">
                                        <div style="text-align: center; margin-bottom: 15px;">
                                            <i class="fas fa-camera" style="font-size: 2rem; color: var(--ncba-primary); margin-bottom: 10px;"></i>
                                            <p style="margin: 0; color: #666; font-size: 0.9rem;">
                                                Take a photo of the signed signature paper
                                            </p>
                                        </div>
                                        <div class="input-with-icon">
                                            <i class="fas fa-paperclip"></i>
                                            <input type="file" class="form-control" id="signature_photo" name="signature_photo" accept="image/*" capture="camera">
                                        </div>
                                        <div class="form-description">
                                            Supported formats: JPG, PNG, JPEG. Max size: 2MB
                                        </div>

                                        <!-- Preview Section -->
                                        <div id="signaturePreview" style="display: none; margin-top: 15px; text-align: center;">
                                            <h6 style="color: var(--ncba-primary); margin-bottom: 10px;">Signature Preview</h6>
                                            <img id="previewImage" src="#" alt="Signature Preview" style="max-width: 300px; max-height: 150px; border: 1px solid var(--ncba-border); border-radius: 4px;">
                                            <button type="button" id="removePreview" class="btn-clear" style="margin-top: 10px;">
                                                <i class="fas fa-times"></i> Remove Photo
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Option 2: Digital Signature Pad -->
                                <div>
                                    <div style="display: flex; align-items: center; margin-bottom: 10px;">
                                        <input type="radio" id="digitalOption" name="signatureMethod" value="digital" style="margin-right: 10px;">
                                        <label for="digitalOption" style="font-weight: 600; color: var(--ncba-text);">
                                            Digital Signature Pad
                                        </label>
                                    </div>
                                    <div id="digitalSection" style="padding: 15px; background: white; border-radius: 6px; border: 2px dashed var(--ncba-border); display: none;">
                                        <div style="text-align: center; margin-bottom: 15px;">
                                            <i class="fas fa-mouse-pointer" style="font-size: 2rem; color: var(--ncba-primary); margin-bottom: 10px;"></i>
                                            <p style="margin: 0; color: #666; font-size: 0.9rem;">
                                                Draw your signature using mouse or touch
                                            </p>
                                        </div>

                                        <!-- Signature Canvas -->
                                        <div style="text-align: center;">
                                            <canvas id="signatureCanvas" width="400" height="200" style="border: 1px solid var(--ncba-border); border-radius: 4px; background: white; cursor: crosshair;"></canvas>
                                            <div style="margin-top: 10px;">
                                                <button type="button" id="clearSignature" class="btn-clear" style="margin-right: 10px;">
                                                    <i class="fas fa-eraser"></i> Clear
                                                </button>
                                                <button type="button" id="saveSignature" class="btn-primary">
                                                    <i class="fas fa-save"></i> Save Signature
                                                </button>
                                            </div>
                                        </div>
                                        <input type="hidden" id="digitalSignature" name="digital_signature">
                                    </div>
                                </div>
                            </div>
                            <div class="form-description">
                                Customer must provide signature for account verification. Choose either photo upload or digital signature.
                            </div>
                        </div>

                        <!-- Passport Photo Section (AFTER SIGNATURE) -->
                        <div class="form-group">
                            <label for="passport_photo" class="required-field">Passport Photo</label>
                            <div style="background: var(--ncba-light); padding: 20px; border-radius: 8px; margin-bottom: 15px;">
                                <h6 style="color: var(--ncba-primary); margin-bottom: 15px;">
                                    <i class="fas fa-camera"></i> Passport Photo Requirements
                                </h6>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                    <div style="text-align: center;">
                                        <div style="background: white; padding: 20px; border-radius: 8px; border: 2px dashed var(--ncba-border);">
                                            <i class="fas fa-check-circle" style="color: var(--ncba-success); font-size: 2rem; margin-bottom: 10px;"></i>
                                            <p style="margin: 0; font-size: 0.85rem; font-weight: 600; color: var(--ncba-success);">Good Photo</p>
                                            <p style="margin: 5px 0 0 0; font-size: 0.8rem; color: #666;">Clear, front-facing, good lighting</p>
                                        </div>
                                    </div>
                                    <div style="text-align: center;">
                                        <div style="background: white; padding: 20px; border-radius: 8px; border: 2px dashed var(--ncba-danger);">
                                            <i class="fas fa-times-circle" style="color: var(--ncba-danger); font-size: 2rem; margin-bottom: 10px;"></i>
                                            <p style="margin: 0; font-size: 0.85rem; font-weight: 600; color: var(--ncba-danger);">Bad Photo</p>
                                            <p style="margin: 5px 0 0 0; font-size: 0.8rem; color: #666;">Blurry, side view, poor lighting</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="input-with-icon">
                                    <i class="fas fa-camera-retro"></i>
                                    <input type="file" class="form-control" id="passport_photo" name="passport_photo" accept="image/*" capture="camera" required>
                                </div>
                                <div class="form-description">
                                    Supported formats: JPG, PNG, JPEG. Max size: 2MB. Photo must be clear and front-facing.
                                </div>

                                <!-- Passport Photo Preview -->
                                <div id="passportPreview" style="display: none; margin-top: 20px; text-align: center;">
                                    <h6 style="color: var(--ncba-primary); margin-bottom: 15px;">Passport Photo Preview</h6>
                                    <img id="previewPassportImage" src="#" alt="Passport Photo Preview" style="max-width: 200px; max-height: 200px; border: 2px solid var(--ncba-primary); border-radius: 8px; object-fit: cover;">
                                    <div style="margin-top: 10px;">
                                        <button type="button" id="removePassportPreview" class="btn-clear">
                                            <i class="fas fa-times"></i> Remove Photo
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" name="register_customer" class="btn-primary" id="submitBtn">
                                <i class="fas fa-user-plus"></i> Register Customer
                            </button>
                        </div>
                    </form>
                </div>

            <?php elseif ($current_page == 'customers'): ?>
                <!-- Customers List with Search -->
                <div class="content-section">
                    <div class="section-header">
                        <h2><i class="fas fa-users"></i> All Customers</h2>
                    </div>

                    <!-- Search Bar -->
                    <div class="search-container">
                        <form method="GET" class="search-form">
                            <input type="hidden" name="page" value="customers">
                            <div class="search-input">
                                <i class="fas fa-search"></i>
                                <input type="text" class="form-control" name="search" placeholder="Search customers by name, email, phone, or ID number..." value="<?php echo htmlspecialchars($search_query); ?>">
                            </div>
                            <button type="submit" class="btn-search">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if (!empty($search_query)): ?>
                                <a href="?page=customers" class="btn-clear">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                            <?php endif; ?>
                        </form>

                        <?php if (!empty($search_query)): ?>
                            <div class="search-results-info">
                                <i class="fas fa-info-circle"></i>
                                Showing results for: "<strong><?php echo htmlspecialchars($search_query); ?></strong>"
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Customers Table -->
                    <?php
                    // Build the SQL query based on search
                    if (!empty($search_query)) {
                        $search_term = "%" . $search_query . "%";
                        $sql = "SELECT * FROM customers 
                                WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? OR id_number LIKE ? 
                                ORDER BY registration_date DESC";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("ssss", $search_term, $search_term, $search_term, $search_term);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $total_results = $result->num_rows;
                    } else {
                        $sql = "SELECT * FROM customers ORDER BY registration_date DESC";
                        $result = $conn->query($sql);
                        $total_results = $result->num_rows;
                    }
                    ?>

                    <?php if ($total_results > 0): ?>
                        <table class="customer-table">
                            <thead>
                                <tr>
                                    <th>Account No.</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>ID Number</th>
                                    <th>Status</th>
                                    <th>Registration Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <?php
                                    $status_class = $row['status'] == 'completed' ? 'status-completed' : 'status-pending';
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($row['account_number'])): ?>
                                                <span style="font-weight: 600; color: var(--ncba-primary);">
                                                    <?php echo htmlspecialchars($row['account_number']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #999; font-style: italic;">Generating...</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="customer_details.php?id=<?php echo htmlspecialchars($row['id']); ?>"
                                                style="color: var(--ncba-primary); text-decoration: none; font-weight: 600;">
                                                <?php echo htmlspecialchars($row['name']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($row['id_number']); ?></td>
                                        <td><span class='status-badge <?php echo $status_class; ?>'><?php echo ucfirst($row['status']); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['registration_date']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>

                        <?php if (!empty($search_query)): ?>
                            <div class="search-results-info" style="margin-top: 15px;">
                                <i class="fas fa-chart-bar"></i>
                                Found <strong><?php echo $total_results; ?></strong> customer(s) matching your search.
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="no-results">
                            <i class="fas fa-search"></i>
                            <h4>No customers found</h4>
                            <?php if (!empty($search_query)): ?>
                                <p>No customers found matching "<strong><?php echo htmlspecialchars($search_query); ?></strong>"</p>
                                <a href="?page=customers" class="btn-primary">
                                    <i class="fas fa-users"></i> View All Customers
                                </a>
                            <?php else: ?>
                                <p>No customers have been registered yet.</p>
                                <a href="?page=register" class="btn-primary">
                                    <i class="fas fa-user-plus"></i> Register First Customer
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php
                    // Close statement if it was prepared
                    if (!empty($search_query) && isset($stmt)) {
                        $stmt->close();
                    }
                    ?>
                </div>

            <?php else: ?>
                <!-- Other Sections -->
                <div class="content-section">
                    <div class="section-header">
                        <h2><i class="fas fa-cog"></i> <?php echo ucfirst($current_page); ?> Section</h2>
                    </div>
                    <p style="font-size: 0.95rem; color: #666;">
                        This section is under development. Please check back later for updates.
                    </p>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <?php $conn->close(); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.display = 'none';
            });
        }, 5000);

        // Phone number formatting for registration form
        document.getElementById('phone')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.startsWith('254')) {
                value = '+' + value;
            } else if (value.startsWith('0')) {
                value = '+254' + value.substring(1);
            }
            e.target.value = value;
        });

        // Focus search input when page loads if we're on customers page with search
        <?php if ($current_page == 'customers' && !empty($search_query)): ?>
            document.querySelector('input[name="search"]').focus();
        <?php endif; ?>

        // Quick search enhancement - submit on Enter key
        document.querySelector('input[name="search"]')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });

        // Initialize Charts when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Registration Trends Chart (Line Chart)
            const registrationCtx = document.getElementById('registrationChart').getContext('2d');
            const registrationChart = new Chart(registrationCtx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'New Registrations',
                        data: [12, 19, 8, 15, 22, 18],
                        borderColor: '#1E88E5',
                        backgroundColor: 'rgba(30, 136, 229, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            // Customer Status Distribution (Doughnut Chart)
            const statusCtx = document.getElementById('statusChart').getContext('2d');
            const statusChart = new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Active Accounts', 'Pending Approval'],
                    datasets: [{
                        data: [<?php echo $completed_registrations; ?>, <?php echo $pending_registrations; ?>],
                        backgroundColor: [
                            '#28A745',
                            '#FFC107'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Monthly Growth Chart (Bar Chart)
            const growthCtx = document.getElementById('growthChart').getContext('2d');
            const growthChart = new Chart(growthCtx, {
                type: 'bar',
                data: {
                    labels: ['Q1', 'Q2', 'Q3', 'Q4'],
                    datasets: [{
                        label: 'Customer Growth',
                        data: [45, 62, 78, 95],
                        backgroundColor: '#42A5F5',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        });

        // Add some interactivity to metric cards
        document.querySelectorAll('.metric-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
                this.style.transition = 'transform 0.3s ease';
            });

            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Signature Capture Functionality
        document.addEventListener('DOMContentLoaded', function() {
            const uploadOption = document.getElementById('uploadOption');
            const digitalOption = document.getElementById('digitalOption');
            const uploadSection = document.getElementById('uploadSection');
            const digitalSection = document.getElementById('digitalSection');
            const signaturePhoto = document.getElementById('signature_photo');
            const previewImage = document.getElementById('previewImage');
            const signaturePreview = document.getElementById('signaturePreview');
            const removePreview = document.getElementById('removePreview');
            const signatureCanvas = document.getElementById('signatureCanvas');
            const clearSignature = document.getElementById('clearSignature');
            const saveSignature = document.getElementById('saveSignature');
            const digitalSignature = document.getElementById('digitalSignature');
            const submitBtn = document.getElementById('submitBtn');

            // Toggle between upload and digital signature options
            uploadOption.addEventListener('change', function() {
                if (this.checked) {
                    uploadSection.style.display = 'block';
                    digitalSection.style.display = 'none';
                    signaturePhoto.required = true;
                }
            });

            digitalOption.addEventListener('change', function() {
                if (this.checked) {
                    uploadSection.style.display = 'none';
                    digitalSection.style.display = 'block';
                    signaturePhoto.required = false;
                }
            });

            // Handle signature photo preview
            signaturePhoto.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImage.src = e.target.result;
                        signaturePreview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });

            // Remove preview
            removePreview.addEventListener('click', function() {
                signaturePhoto.value = '';
                previewImage.src = '#';
                signaturePreview.style.display = 'none';
            });

            // Digital Signature Canvas
            const canvas = signatureCanvas;
            const ctx = canvas.getContext('2d');
            let isDrawing = false;
            let lastX = 0;
            let lastY = 0;

            // Set canvas background to white
            ctx.fillStyle = 'white';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            // Drawing functions
            function startDrawing(e) {
                isDrawing = true;
                [lastX, lastY] = getCoordinates(e);
            }

            function draw(e) {
                if (!isDrawing) return;

                ctx.strokeStyle = '#000';
                ctx.lineWidth = 2;
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';

                const [x, y] = getCoordinates(e);

                ctx.beginPath();
                ctx.moveTo(lastX, lastY);
                ctx.lineTo(x, y);
                ctx.stroke();

                [lastX, lastY] = [x, y];
            }

            function stopDrawing() {
                isDrawing = false;
            }

            function getCoordinates(e) {
                let x, y;
                if (e.type.includes('touch')) {
                    x = e.touches[0].clientX - canvas.getBoundingClientRect().left;
                    y = e.touches[0].clientY - canvas.getBoundingClientRect().top;
                } else {
                    x = e.offsetX;
                    y = e.offsetY;
                }
                return [x, y];
            }

            // Event listeners for drawing
            canvas.addEventListener('mousedown', startDrawing);
            canvas.addEventListener('mousemove', draw);
            canvas.addEventListener('mouseup', stopDrawing);
            canvas.addEventListener('mouseout', stopDrawing);

            // Touch events for mobile devices
            canvas.addEventListener('touchstart', startDrawing);
            canvas.addEventListener('touchmove', draw);
            canvas.addEventListener('touchend', stopDrawing);

            // Clear signature
            clearSignature.addEventListener('click', function() {
                ctx.fillStyle = 'white';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                digitalSignature.value = '';
            });

            // Save signature as base64
            saveSignature.addEventListener('click', function() {
                const dataURL = canvas.toDataURL('image/png');
                digitalSignature.value = dataURL;
                alert('Signature saved successfully!');
            });

            // Form validation
            document.getElementById('registrationForm').addEventListener('submit', function(e) {
                const signatureMethod = document.querySelector('input[name="signatureMethod"]:checked').value;

                if (signatureMethod === 'upload' && !signaturePhoto.files[0]) {
                    e.preventDefault();
                    alert('Please upload a signature photo or switch to digital signature.');
                    return;
                }

                if (signatureMethod === 'digital' && !digitalSignature.value) {
                    e.preventDefault();
                    alert('Please create and save your digital signature first.');
                    return;
                }
            });
        });

        // Passport photo preview functionality
        const passportPhoto = document.getElementById('passport_photo');
        const previewPassportImage = document.getElementById('previewPassportImage');
        const passportPreview = document.getElementById('passportPreview');
        const removePassportPreview = document.getElementById('removePassportPreview');

        // Handle passport photo preview
        passportPhoto.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewPassportImage.src = e.target.result;
                    passportPreview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });

        // Remove passport preview
        removePassportPreview.addEventListener('click', function() {
            passportPhoto.value = '';
            previewPassportImage.src = '#';
            passportPreview.style.display = 'none';
        });
    </script>
</body>
</html>