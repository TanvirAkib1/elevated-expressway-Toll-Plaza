<?php
require_once '../config/database.php';
startSession();

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    logout();
}

// Get admin info
$admin_name = $_SESSION['admin_name'];
$admin_role = $_SESSION['admin_role'];

// Get statistics
try {
    // Today's transactions count
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_today FROM Toll_Transaction WHERE DATE(TxnDateTime) = CURDATE()");
    $stmt->execute();
    $today_count = $stmt->fetch()['total_today'];
    
    // Today's revenue
    $stmt = $pdo->prepare("SELECT SUM(Amount) as total_revenue FROM Toll_Transaction WHERE DATE(TxnDateTime) = CURDATE()");
    $stmt->execute();
    $today_revenue = $stmt->fetch()['total_revenue'] ?? 0;
    
    // Total operators
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_operators FROM Operator");
    $stmt->execute();
    $total_operators = $stmt->fetch()['total_operators'];
    
    // Active toll rates
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_rates FROM Toll_Rate");
    $stmt->execute();
    $total_rates = $stmt->fetch()['total_rates'];
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Toll Plaza Management</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-container {
            min-height: 100vh;
            background: #f8f9fa;
            padding-top: 80px;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .dashboard-nav {
            background: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .nav-tabs {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            gap: 2rem;
        }
        
        .nav-tab {
            padding: 0.8rem 1.5rem;
            background: #e9ecef;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            color: #495057;
        }
        
        .nav-tab.active,
        .nav-tab:hover {
            background: #3498db;
            color: white;
        }
        
        .dashboard-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
            border-top: 4px solid #3498db;
        }
        
        .stat-card:nth-child(2) { border-top-color: #27ae60; }
        .stat-card:nth-child(3) { border-top-color: #f39c12; }
        .stat-card:nth-child(4) { border-top-color: #e74c3c; }
        
        .stat-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #3498db;
        }
        
        .stat-card:nth-child(2) i { color: #27ae60; }
        .stat-card:nth-child(3) i { color: #f39c12; }
        .stat-card:nth-child(4) i { color: #e74c3c; }
        
        .stat-card h3 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .stat-card p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .content-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .logout-btn {
            padding: 0.5rem 1rem;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div class="header-content">
                <div>
                    <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
                    <p>Welcome back, <?php echo htmlspecialchars($admin_name); ?> (<?php echo htmlspecialchars($admin_role); ?>)</p>
                </div>
                <div>
                    <a href="?logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
        
        <div class="dashboard-nav">
            <div class="nav-tabs">
                <button class="nav-tab active" onclick="showTab('overview')">
                    <i class="fas fa-chart-line"></i> Overview
                </button>
                <button class="nav-tab" onclick="showTab('operators')">
                    <i class="fas fa-users"></i> Manage Operators
                </button>
                <button class="nav-tab" onclick="showTab('rates')">
                    <i class="fas fa-money-bill-wave"></i> Toll Rates
                </button>
                <button class="nav-tab" onclick="showTab('reports')">
                    <i class="fas fa-chart-bar"></i> Reports
                </button>
            </div>
        </div>
        
        <div class="dashboard-content">
            <!-- Overview Tab -->
            <div id="overview" class="tab-content active">
                <div class="stats-grid">
                    <div class="stat-card">
                        <i class="fas fa-calendar-day"></i>
                        <h3><?php echo number_format($today_count); ?></h3>
                        <p>Today's Transactions</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-money-bill-wave"></i>
                        <h3>৳<?php echo number_format($today_revenue); ?></h3>
                        <p>Today's Revenue</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-users"></i>
                        <h3><?php echo number_format($total_operators); ?></h3>
                        <p>Total Operators</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-cog"></i>
                        <h3><?php echo number_format($total_rates); ?></h3>
                        <p>Active Toll Rates</p>
                    </div>
                </div>
            </div>
            
            <!-- Operators Tab -->
            <div id="operators" class="tab-content">
                <div class="content-card">
                    <h2><i class="fas fa-user-plus"></i> Create New Operator</h2>
                    <div id="operator-form-container">
                        <!-- Operator form will be loaded here -->
                    </div>
                </div>
                <div class="content-card">
                    <h2><i class="fas fa-list"></i> Existing Operators</h2>
                    <div id="operators-list-container">
                        <!-- Operators list will be loaded here -->
                    </div>
                </div>
            </div>
            
            <!-- Rates Tab -->
            <div id="rates" class="tab-content">
                <div class="content-card">
                    <h2><i class="fas fa-plus-circle"></i> Add New Toll Rate</h2>
                    <div id="rates-form-container">
                        <!-- Rates form will be loaded here -->
                    </div>
                </div>
                <div class="content-card">
                    <h2><i class="fas fa-list"></i> Current Toll Rates</h2>
                    <div id="rates-list-container">
                        <!-- Rates list will be loaded here -->
                    </div>
                </div>
            </div>
            
            <!-- Reports Tab -->
            <div id="reports" class="tab-content">
                <div class="content-card">
                    <h2><i class="fas fa-chart-bar"></i> Transaction Reports</h2>
                    <div id="reports-container">
                        <!-- Reports will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(tab => tab.classList.remove('active'));
            
            // Remove active class from all nav tabs
            const navTabs = document.querySelectorAll('.nav-tab');
            navTabs.forEach(tab => tab.classList.remove('active'));
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
            
            // Load content for specific tabs
            if (tabName === 'operators') {
                loadOperators();
            } else if (tabName === 'rates') {
                loadRates();
            } else if (tabName === 'reports') {
                loadReports();
            }
        }
        
        function loadOperators() {
            // Load operator form
            fetch('forms/operator_form.php')
                .then(response => response.text())
                .then(html => {
                    document.getElementById('operator-form-container').innerHTML = html;
                });
            
            // Load operators list
            fetch('forms/operators_list.php')
                .then(response => response.text())
                .then(html => {
                    document.getElementById('operators-list-container').innerHTML = html;
                });
        }
        
        function loadRates() {
            // Load rates form
            fetch('forms/rates_form.php')
                .then(response => response.text())
                .then(html => {
                    document.getElementById('rates-form-container').innerHTML = html;
                });
            
            // Load rates list
            fetch('forms/rates_list.php')
                .then(response => response.text())
                .then(html => {
                    document.getElementById('rates-list-container').innerHTML = html;
                });
        }
        
        function loadReports() {
            // Load reports
            fetch('forms/reports.php')
                .then(response => response.text())
                .then(html => {
                    document.getElementById('reports-container').innerHTML = html;
                });
        }
    </script>
</body>
</html>