<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');

// Get filter parameters
$report_type = $_GET['report_type'] ?? 'balance_sheet';
$month_id = $_GET['month_id'] ?? 0;
$branch_id = $_GET['branch_id'] ?? 'all';
$week_id = $_GET['week_id'] ?? 0;

// Get filter options
$months = $conn->query("SELECT * FROM financial_months ORDER BY year DESC, month_number DESC");
$branches = $conn->query("SELECT * FROM branches WHERE status='active' ORDER BY city_name");
$weeks = $conn->query("SELECT w.*, m.month_year FROM weeks w 
                       JOIN financial_months m ON w.month_id = m.id 
                       ORDER BY w.month_id DESC, w.week_number DESC");

// Build query based on report type
$sql = "";
$report_title = "";
$columns = [];

switch($report_type) {
    case 'balance_sheet':
        $report_title = "Balance Sheet Report";
        $columns = ['Branch', 'Month', 'Week', 'Last Balance', 'Branch 1', 'Branch 2', 'Branch 3', 'Total', 'Difference', 'Next Balance'];
        
        $sql = "SELECT b.*, m.month_year, w.week_label, br.city_name, br.branch_code
                FROM balance_entries b
                JOIN financial_months m ON b.month_id = m.id
                JOIN weeks w ON b.week_id = w.id
                JOIN branches br ON b.branch_id = br.id
                WHERE 1=1";
        break;
        
    case 'difference':
        $report_title = "Difference Report";
        $columns = ['Branch', 'Month', 'Last Balance', 'Current Total', 'Difference', 'Status', 'Percentage'];
        
        $sql = "SELECT br.city_name, m.month_year, 
                       SUM(b.last_month_balance) as total_last,
                       SUM(b.current_month_total) as total_current,
                       SUM(b.difference) as total_difference,
                       CASE WHEN SUM(b.difference) >= 0 THEN 'Increased' ELSE 'Decreased' END as status,
                       ROUND((SUM(b.difference) / NULLIF(SUM(b.last_month_balance), 0)) * 100, 2) as percentage
                FROM balance_entries b
                JOIN financial_months m ON b.month_id = m.id
                JOIN branches br ON b.branch_id = br.id
                WHERE 1=1";
        $sql .= " GROUP BY b.branch_id, b.month_id";
        break;
        
    case 'summary':
        $report_title = "Monthly Summary Report";
        $columns = ['Month', 'Total Branches', 'Total Amount', 'Average per Branch', 'Max Amount', 'Min Amount'];
        
        $sql = "SELECT m.month_year,
                       COUNT(DISTINCT b.branch_id) as total_branches,
                       SUM(b.current_month_total) as total_amount,
                       ROUND(AVG(b.current_month_total), 2) as avg_amount,
                       MAX(b.current_month_total) as max_amount,
                       MIN(b.current_month_total) as min_amount
                FROM balance_entries b
                JOIN financial_months m ON b.month_id = m.id
                WHERE 1=1";
        $sql .= " GROUP BY b.month_id";
        break;
        
    case 'detailed':
        $report_title = "Detailed Transaction Report";
        $columns = ['Date', 'Branch', 'Month', 'Week', 'Branch 1', 'Branch 2', 'Branch 3', 'Total', 'Entered By'];
        
        $sql = "SELECT b.entry_date, br.city_name, m.month_year, w.week_label,
                       b.branch1_amount, b.branch2_amount, b.branch3_amount,
                       b.current_month_total, u.full_name as entered_by
                FROM balance_entries b
                JOIN financial_months m ON b.month_id = m.id
                JOIN weeks w ON b.week_id = w.id
                JOIN branches br ON b.branch_id = br.id
                JOIN users u ON b.created_by = u.id
                WHERE 1=1";
        break;
}

// Add filters
if ($month_id > 0) {
    $sql .= " AND b.month_id = $month_id";
}

if ($branch_id != 'all' && $branch_id > 0) {
    $sql .= " AND b.branch_id = $branch_id";
}

if ($week_id > 0) {
    $sql .= " AND b.week_id = $week_id";
}

// Add ordering
if ($report_type == 'balance_sheet' || $report_type == 'detailed') {
    $sql .= " ORDER BY br.city_name, m.year, m.month_number, w.week_number";
} elseif ($report_type == 'difference') {
    $sql .= " ORDER BY total_difference DESC";
} elseif ($report_type == 'summary') {
    $sql .= " ORDER BY m.year DESC, m.month_number DESC";
}

$result = $conn->query($sql);
$total_rows = $result->num_rows;

// Calculate totals
$totals_sql = "SELECT 
                SUM(last_month_balance) as total_last,
                SUM(branch1_amount) as total_branch1,
                SUM(branch2_amount) as total_branch2,
                SUM(branch3_amount) as total_branch3,
                SUM(current_month_total) as total_current,
                SUM(difference) as total_difference,
                SUM(next_month_balance) as total_next,
                COUNT(*) as total_entries
               FROM balance_entries WHERE 1=1";

if ($month_id > 0) $totals_sql .= " AND month_id = $month_id";
if ($branch_id != 'all' && $branch_id > 0) $totals_sql .= " AND branch_id = $branch_id";
if ($week_id > 0) $totals_sql .= " AND week_id = $week_id";

$totals_result = $conn->query($totals_sql);
$totals = $totals_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $report_title; ?> - Closing System</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .report-header {
            background: linear-gradient(135deg, #2c3e50 0%, #4a6491 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 15px;
            border-top: 4px solid #007bff;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        .table-report th {
            background: #f8f9fa;
            font-weight: 600;
        }
        .increase-cell {
            color: #28a745;
            font-weight: bold;
        }
        .decrease-cell {
            color: #dc3545;
            font-weight: bold;
        }
        .print-only {
            display: none;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            .table-report {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 no-print" style="background: #2c3e50; min-height: 100vh;">
                <div class="p-3 text-white">
                    <h4>Closing System</h4>
                </div>
                <nav class="nav flex-column">
                    <a href="../dashboard/index.php" class="text-white p-3">← Dashboard</a>
                    <a href="index.php" class="text-white p-3">📊 Reports</a>
                    <a href="generate-report.php" class="text-white p-3 active">📈 Generate Report</a>
                    <a href="filter-report.php" class="text-white p-3">🔍 Filter Reports</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <!-- Report Header -->
                <div class="report-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2><?php echo $report_title; ?></h2>
                            <p class="mb-0">Generated on <?php echo date('d F Y, h:i A'); ?></p>
                        </div>
                        <div class="no-print">
                            <button onclick="window.print()" class="btn btn-light">
                                <i class="fas fa-print"></i> Print
                            </button>
                            <a href="export-excel.php?<?php echo http_build_query($_GET); ?>" class="btn btn-success">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </a>
                        </div>
                    </div>
                    
                    <!-- Filters Summary -->
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <div class="bg-white text-dark p-3 rounded">
                                <h6>Report Filters:</h6>
                                <div class="row">
                                    <div class="col-md-3">
                                        <strong>Report Type:</strong> <?php echo ucwords(str_replace('_', ' ', $report_type)); ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Month:</strong> 
                                        <?php 
                                        if ($month_id > 0) {
                                            $month_name = $conn->query("SELECT month_year FROM financial_months WHERE id = $month_id")->fetch_assoc()['month_year'];
                                            echo $month_name;
                                        } else {
                                            echo 'All Months';
                                        }
                                        ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Branch:</strong> 
                                        <?php 
                                        if ($branch_id != 'all' && $branch_id > 0) {
                                            $branch_name = $conn->query("SELECT city_name FROM branches WHERE id = $branch_id")->fetch_assoc()['city_name'];
                                            echo $branch_name;
                                        } else {
                                            echo 'All Branches';
                                        }
                                        ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Total Records:</strong> <?php echo $total_rows; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4 no-print">
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $total_rows; ?></div>
                            <div class="stat-label">Total Records</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-value text-success">₹<?php echo number_format($totals['total_current'] ?? 0, 2); ?></div>
                            <div class="stat-label">Current Total</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-value <?php echo ($totals['total_difference'] ?? 0) >= 0 ? 'text-success' : 'text-danger'; ?>">
                                ₹<?php echo number_format($totals['total_difference'] ?? 0, 2); ?>
                            </div>
                            <div class="stat-label">Net Difference</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-value">₹<?php echo number_format($totals['total_branch1'] ?? 0, 2); ?></div>
                            <div class="stat-label">Branch 1 Total</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-value">₹<?php echo number_format($totals['total_branch2'] ?? 0, 2); ?></div>
                            <div class="stat-label">Branch 2 Total</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-value">₹<?php echo number_format($totals['total_branch3'] ?? 0, 2); ?></div>
                            <div class="stat-label">Branch 3 Total</div>
                        </div>
                    </div>
                </div>

                <!-- Report Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center no-print">
                        <h5 class="mb-0">Report Data</h5>
                        <div>
                            <button class="btn btn-sm btn-outline-secondary" onclick="toggleFilters()">
                                <i class="fas fa-filter"></i> Change Filters
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filter Form (Collapsible) -->
                        <div class="card mb-4 no-print" id="filterForm" style="display: none;">
                            <div class="card-body">
                                <form method="GET" class="row g-3">
                                    <div class="col-md-3">
                                        <label>Report Type</label>
                                        <select name="report_type" class="form-control">
                                            <option value="balance_sheet" <?php echo $report_type == 'balance_sheet' ? 'selected' : ''; ?>>Balance Sheet</option>
                                            <option value="difference" <?php echo $report_type == 'difference' ? 'selected' : ''; ?>>Difference Report</option>
                                            <option value="summary" <?php echo $report_type == 'summary' ? 'selected' : ''; ?>>Monthly Summary</option>
                                            <option value="detailed" <?php echo $report_type == 'detailed' ? 'selected' : ''; ?>>Detailed Report</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <label>Month</label>
                                        <select name="month_id" class="form-control">
                                            <option value="0">All Months</option>
                                            <?php 
                                            $months->data_seek(0);
                                            while($month = $months->fetch_assoc()): ?>
                                            <option value="<?php echo $month['id']; ?>" <?php echo $month_id == $month['id'] ? 'selected' : ''; ?>>
                                                <?php echo $month['month_year']; ?>
                                            </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <label>Branch</label>
                                        <select name="branch_id" class="form-control">
                                            <option value="all">All Branches</option>
                                            <?php 
                                            $branches->data_seek(0);
                                            while($branch = $branches->fetch_assoc()): ?>
                                            <option value="<?php echo $branch['id']; ?>" <?php echo $branch_id == $branch['id'] ? 'selected' : ''; ?>>
                                                <?php echo $branch['city_name']; ?>
                                            </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <label>Week</label>
                                        <select name="week_id" class="form-control">
                                            <option value="0">All Weeks</option>
                                            <?php 
                                            $weeks->data_seek(0);
                                            while($week = $weeks->fetch_assoc()): ?>
                                            <option value="<?php echo $week['id']; ?>" <?php echo $week_id == $week['id'] ? 'selected' : ''; ?>>
                                                <?php echo $week['month_year'] . ' - ' . $week['week_label']; ?>
                                            </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-12 mt-3">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-sync"></i> Generate Report
                                        </button>
                                        <a href="generate-report.php" class="btn btn-secondary">Clear Filters</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <?php if ($total_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-report">
                                    <thead class="table-light">
                                        <tr>
                                            <?php foreach($columns as $column): ?>
                                            <th><?php echo $column; ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $result->data_seek(0);
                                        while($row = $result->fetch_assoc()): 
                                        ?>
                                        <tr>
                                            <?php switch($report_type): 
                                                case 'balance_sheet': ?>
                                                    <td><?php echo $row['city_name']; ?></td>
                                                    <td><?php echo $row['month_year']; ?></td>
                                                    <td><?php echo $row['week_label']; ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['last_month_balance'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['branch1_amount'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['branch2_amount'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['branch3_amount'], 2); ?></td>
                                                    <td class="text-end fw-bold">₹<?php echo number_format($row['current_month_total'], 2); ?></td>
                                                    <td class="text-end <?php echo $row['difference'] >= 0 ? 'increase-cell' : 'decrease-cell'; ?>">
                                                        ₹<?php echo number_format($row['difference'], 2); ?>
                                                    </td>
                                                    <td class="text-end">₹<?php echo number_format($row['next_month_balance'], 2); ?></td>
                                                    <?php break; ?>
                                                    
                                                <?php case 'difference': ?>
                                                    <td><?php echo $row['city_name']; ?></td>
                                                    <td><?php echo $row['month_year']; ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['total_last'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['total_current'], 2); ?></td>
                                                    <td class="text-end <?php echo $row['total_difference'] >= 0 ? 'increase-cell' : 'decrease-cell'; ?>">
                                                        ₹<?php echo number_format($row['total_difference'], 2); ?>
                                                    </td>
                                                    <td><span class="badge <?php echo $row['status'] == 'Increased' ? 'bg-success' : 'bg-danger'; ?>">
                                                        <?php echo $row['status']; ?>
                                                    </span></td>
                                                    <td class="text-end <?php echo $row['percentage'] >= 0 ? 'increase-cell' : 'decrease-cell'; ?>">
                                                        <?php echo $row['percentage']; ?>%
                                                    </td>
                                                    <?php break; ?>
                                                    
                                                <?php case 'summary': ?>
                                                    <td><?php echo $row['month_year']; ?></td>
                                                    <td class="text-center"><?php echo $row['total_branches']; ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['total_amount'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['avg_amount'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['max_amount'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['min_amount'], 2); ?></td>
                                                    <?php break; ?>
                                                    
                                                <?php case 'detailed': ?>
                                                    <td><?php echo date('d-m-Y', strtotime($row['entry_date'])); ?></td>
                                                    <td><?php echo $row['city_name']; ?></td>
                                                    <td><?php echo $row['month_year']; ?></td>
                                                    <td><?php echo $row['week_label']; ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['branch1_amount'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['branch2_amount'], 2); ?></td>
                                                    <td class="text-end">₹<?php echo number_format($row['branch3_amount'], 2); ?></td>
                                                    <td class="text-end fw-bold">₹<?php echo number_format($row['current_month_total'], 2); ?></td>
                                                    <td><?php echo $row['entered_by']; ?></td>
                                                    <?php break; ?>
                                            <?php endswitch; ?>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                    <?php if ($report_type == 'balance_sheet'): ?>
                                    <tfoot class="table-dark">
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>GRAND TOTALS:</strong></td>
                                            <td class="text-end">₹<?php echo number_format($totals['total_last'] ?? 0, 2); ?></td>
                                            <td class="text-end">₹<?php echo number_format($totals['total_branch1'] ?? 0, 2); ?></td>
                                            <td class="text-end">₹<?php echo number_format($totals['total_branch2'] ?? 0, 2); ?></td>
                                            <td class="text-end">₹<?php echo number_format($totals['total_branch3'] ?? 0, 2); ?></td>
                                            <td class="text-end">₹<?php echo number_format($totals['total_current'] ?? 0, 2); ?></td>
                                            <td class="text-end <?php echo ($totals['total_difference'] ?? 0) >= 0 ? 'increase-cell' : 'decrease-cell'; ?>">
                                                ₹<?php echo number_format($totals['total_difference'] ?? 0, 2); ?>
                                            </td>
                                            <td class="text-end">₹<?php echo number_format($totals['total_next'] ?? 0, 2); ?></td>
                                        </tr>
                                    </tfoot>
                                    <?php endif; ?>
                                </table>
                            </div>
                            
                            <div class="row mt-4 no-print">
                                <div class="col-md-12">
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> 
                                        <strong>Report Summary:</strong> 
                                        This report contains <?php echo $total_rows; ?> records. 
                                        Total Current Amount: <strong>₹<?php echo number_format($totals['total_current'] ?? 0, 2); ?></strong>
                                        | Net Difference: 
                                        <strong class="<?php echo ($totals['total_difference'] ?? 0) >= 0 ? 'text-success' : 'text-danger'; ?>">
                                            ₹<?php echo number_format($totals['total_difference'] ?? 0, 2); ?>
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                <h4>No Data Found</h4>
                                <p class="text-muted">No records match your selected filters.</p>
                                <a href="generate-report.php" class="btn btn-primary">
                                    <i class="fas fa-redo"></i> Try Different Filters
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Print Footer -->
                <div class="print-only mt-5">
                    <hr>
                    <div class="text-center text-muted">
                        <p>Report generated by Closing System on <?php echo date('d F Y, h:i A'); ?></p>
                        <p>This is a computer-generated report. No signature required.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleFilters() {
            const filterForm = document.getElementById('filterForm');
            filterForm.style.display = filterForm.style.display === 'none' ? 'block' : 'none';
        }
        
        // Auto-hide filters on print
        window.addEventListener('beforeprint', () => {
            document.getElementById('filterForm').style.display = 'none';
        });
        
        // Keyboard shortcut for printing (Ctrl+P)
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>