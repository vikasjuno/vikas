<?php
// Start session and check login
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Database connection
$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get counts for dashboard
$branches_count = $conn->query("SELECT COUNT(*) as count FROM branches")->fetch_assoc()['count'];
$months_count = $conn->query("SELECT COUNT(*) as count FROM financial_months")->fetch_assoc()['count'];
$entries_count = $conn->query("SELECT COUNT(*) as count FROM balance_entries")->fetch_assoc()['count'];
$closed_months = $conn->query("SELECT COUNT(*) as count FROM financial_months WHERE status = 'closed'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Closing System</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .dashboard-card {
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            color: white;
            text-align: center;
            transition: transform 0.3s;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .card-branch { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card-month { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .card-entry { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .card-closed { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .nav-sidebar {
            background: #a978f1;
            min-height: 100vh;
            padding-top: 20px;
        }
        .nav-sidebar a {
            color: #ecf0f1;
            padding: 12px 20px;
            display: block;
            text-decoration: none;
            border-left: 4px solid transparent;
        }
        .nav-sidebar a:hover {
            background: #5fe62f;
            border-left: 4px solid #3498db;
        }
        .nav-sidebar a.active {
            background: #34495e;
            border-left: 4px solid #3498db;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 nav-sidebar">
                <div class="p-3 text-white">
                    <h4>Closing System</h4>
                    <p class="text-muted">Welcome, <?php echo $_SESSION['full_name']; ?></p>
                </div>
                <nav class="nav flex-column">
                    <a href="index.php" class="active">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                    <a href="../balance/index.php">
                        <i class="fas fa-file-invoice-dollar me-2"></i> Balance Entry
                    </a>
                    <a href="../months/list-months.php">
                        <i class="fas fa-calendar-alt me-2"></i> Months
                    </a>
                    <a href="../branches/list.php">
                        <i class="fas fa-city me-2"></i> Branches
                    </a>
                    <a href="../reports/index.php">
                        <i class="fas fa-chart-bar me-2"></i> Reports
                    </a>
                    <a href="../closing/monthly-close.php">
                        <i class="fas fa-lock me-2"></i> Monthly Closing
                    </a>
                    <a href="../settings/profile.php">
                        <i class="fas fa-user me-2"></i> Profile
                    </a>
                    <a href="../auth/logout.php" class="mt-5">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2>Dashboard</h2>
                <p class="text-muted">Overview of your closing system</p>
                
                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="dashboard-card card-branch">
                            <i class="fas fa-building fa-3x mb-3"></i>
                            <h3><?php echo $branches_count; ?></h3>
                            <p>Total Branches</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card card-month">
                            <i class="fas fa-calendar fa-3x mb-3"></i>
                            <h3><?php echo $months_count; ?></h3>
                            <p>Financial Months</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card card-entry">
                            <i class="fas fa-file-alt fa-3x mb-3"></i>
                            <h3><?php echo $entries_count; ?></h3>
                            <p>Balance Entries</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card card-closed">
                            <i class="fas fa-check-circle fa-3x mb-3"></i>
                            <h3><?php echo $closed_months; ?></h3>
                            <p>Closed Months</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mt-5">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 text-center">
                                        <a href="../balance/index.php" class="btn btn-primary btn-lg p-3">
                                            <i class="fas fa-plus-circle fa-2x d-block mb-2"></i>
                                            Add Balance Entry
                                        </a>
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <a href="../months/add-month.php" class="btn btn-success btn-lg p-3">
                                            <i class="fas fa-calendar-plus fa-2x d-block mb-2"></i>
                                            Add New Month
                                        </a>
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <a href="../reports/generate-report.php" class="btn btn-info btn-lg p-3">
                                            <i class="fas fa-chart-pie fa-2x d-block mb-2"></i>
                                            Generate Report
                                        </a>
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <a href="../closing/monthly-close.php" class="btn btn-warning btn-lg p-3">
                                            <i class="fas fa-lock fa-2x d-block mb-2"></i>
                                            Close Month
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<div class="col-md-3">
    <div class="dashboard-card card-branch">
        <i class="fas fa-building fa-3x mb-3"></i>
        <h3><?php echo $branches_count; ?></h3>
        <p>Total Branches</p>
        
        <!-- 🆕 Button Group with Icons -->
        <div class="d-grid gap-2 mt-3">
            <a href="../branches/list.php" class="btn btn-light btn-sm">
                <i class="fas fa-city me-2"></i> Manage Branches
            </a>
            <a href="../branches/add.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-plus-circle me-2"></i> Add New Branch
            </a>
        </div>
    </div>
</div>
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>