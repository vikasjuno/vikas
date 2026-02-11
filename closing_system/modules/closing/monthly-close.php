<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
$message = '';

// Get open months
$months = $conn->query("SELECT * FROM financial_months WHERE status = 'open' ORDER BY year DESC, month_number DESC");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $month_id = $_POST['month_id'];
    
    // Get all balance entries for this month
    $entries_sql = "SELECT b.*, br.city_name 
                   FROM balance_entries b
                   JOIN branches br ON b.branch_id = br.id
                   WHERE b.month_id = $month_id";
    $entries = $conn->query($entries_sql);
    
    if ($entries->num_rows == 0) {
        $message = "<div class='alert alert-danger'>No balance entries found for this month!</div>";
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update month status to closed
            $update_month = "UPDATE financial_months SET 
                            status = 'closed',
                            closing_date = CURDATE(),
                            closed_by = {$_SESSION['user_id']}
                            WHERE id = $month_id";
            $conn->query($update_month);
            
            // Create closing records for each branch
            while($entry = $entries->fetch_assoc()) {
                $branch_id = $entry['branch_id'];
                $opening_balance = $entry['last_month_balance'];
                $closing_balance = $entry['next_month_balance'];
                $difference = $entry['difference'];
                
                $increase = ($difference > 0) ? $difference : 0;
                $decrease = ($difference < 0) ? abs($difference) : 0;
                
                $closing_sql = "INSERT INTO monthly_closing 
                               (month_id, branch_id, opening_balance, closing_balance, 
                                total_increase, total_decrease, net_difference, 
                                closed_by, closed_at)
                               VALUES 
                               ($month_id, $branch_id, $opening_balance, $closing_balance,
                                $increase, $decrease, $difference,
                                {$_SESSION['user_id']}, NOW())";
                $conn->query($closing_sql);
            }
            
            // Log activity
            $log_sql = "INSERT INTO system_logs (user_id, action, details) 
                       VALUES ({$_SESSION['user_id']}, 'month_closed', 'Month ID: $month_id')";
            $conn->query($log_sql);
            
            // Commit transaction
            $conn->commit();
            
            $message = "<div class='alert alert-success'>Month closed successfully! All data has been saved.</div>";
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $message = "<div class='alert alert-danger'>Error closing month: " . $e->getMessage() . "</div>";
        }
    }
}

// Get statistics
$total_months = $conn->query("SELECT COUNT(*) as count FROM financial_months")->fetch_assoc()['count'];
$open_months = $conn->query("SELECT COUNT(*) as count FROM financial_months WHERE status = 'open'")->fetch_assoc()['count'];
$closed_months = $conn->query("SELECT COUNT(*) as count FROM financial_months WHERE status = 'closed'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Closing - Closing System</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <style>
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
        }
        .stat-open { color: #28a745; }
        .stat-closed { color: #dc3545; }
        .stat-total { color: #007bff; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0" style="background: #2c3e50; min-height: 100vh;">
                <div class="p-3 text-white">
                    <h4>Closing System</h4>
                </div>
                <nav class="nav flex-column">
                    <a href="../dashboard/index.php" class="text-white p-3">← Dashboard</a>
                    <a href="monthly-close.php" class="text-white p-3 active">🔒 Close Month</a>
                    <a href="closing-history.php" class="text-white p-3">📋 Closing History</a>
                    <a href="../reports/index.php" class="text-white p-3">📊 Reports</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2>Monthly Closing</h2>
                <p class="text-muted">Close a financial month and generate final reports</p>
                
                <?php echo $message; ?>
                
                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value stat-total"><?php echo $total_months; ?></div>
                            <div>Total Months</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value stat-open"><?php echo $open_months; ?></div>
                            <div>Open Months</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value stat-closed"><?php echo $closed_months; ?></div>
                            <div>Closed Months</div>
                        </div>
                    </div>
                </div>
                
                <!-- Close Month Form -->
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5>Close Financial Month</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" onsubmit="return confirm('Are you sure you want to close this month? This action cannot be undone!')">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label>Select Month to Close *</label>
                                        <select name="month_id" class="form-control" required>
                                            <option value="">-- Select Open Month --</option>
                                            <?php while($month = $months->fetch_assoc()): ?>
                                            <option value="<?php echo $month['id']; ?>">
                                                <?php echo $month['month_year']; ?> 
                                                (<?php echo date('d-m-Y', strtotime($month['start_date'])); ?> to <?php echo date('d-m-Y', strtotime($month['end_date'])); ?>)
                                            </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <small class="text-muted">Only open months are shown</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label>&nbsp;</label>
                                        <button type="submit" class="btn btn-danger w-100" style="padding: 10px;">
                                            <i class="fas fa-lock"></i> CLOSE MONTH
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <strong>Warning:</strong> Closing a month will:
                                <ul class="mb-0 mt-2">
                                    <li>Mark the month as closed (cannot be edited)</li>
                                    <li>Generate closing reports</li>
                                    <li>Carry forward balances to next month</li>
                                    <li>Create permanent records</li>
                                </ul>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Open Months List -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5>Open Months</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Reset pointer
                        $months->data_seek(0);
                        
                        if ($months->num_rows > 0): ?>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Month/Year</th>
                                        <th>Period</th>
                                        <th>Entries Count</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($month = $months->fetch_assoc()): 
                                        $entry_count = $conn->query("SELECT COUNT(*) as count FROM balance_entries WHERE month_id = {$month['id']}")->fetch_assoc()['count'];
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $month['month_year']; ?></strong><br>
                                            <small><?php echo $month['month_name']; ?></small>
                                        </td>
                                        <td>
                                            <?php echo date('d-m-Y', strtotime($month['start_date'])); ?><br>
                                            <small>to</small><br>
                                            <?php echo date('d-m-Y', strtotime($month['end_date'])); ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $entry_count; ?> entries</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">Open</span><br>
                                            <a href="../balance/index.php?month=<?php echo $month['id']; ?>" class="btn btn-sm btn-primary mt-1">
                                                Add Entries
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="alert alert-info">
                                No open months found. All months are closed.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>