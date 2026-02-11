<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');

// Get filter parameters
$month_id = $_GET['month_id'] ?? 0;
$branch_id = $_GET['branch_id'] ?? 0;
$week_id = $_GET['week_id'] ?? 0;

// Build query
$sql = "SELECT b.*, m.month_year, w.week_label, br.city_name, br.branch_code,
               u.full_name as entered_by
        FROM balance_entries b
        JOIN financial_months m ON b.month_id = m.id
        JOIN weeks w ON b.week_id = w.id
        JOIN branches br ON b.branch_id = br.id
        JOIN users u ON b.created_by = u.id
        WHERE 1=1";

if ($month_id > 0) {
    $sql .= " AND b.month_id = $month_id";
}

if ($branch_id > 0) {
    $sql .= " AND b.branch_id = $branch_id";
}

if ($week_id > 0) {
    $sql .= " AND b.week_id = $week_id";
}

$sql .= " ORDER BY b.created_at DESC";

$result = $conn->query($sql);
$total_entries = $result->num_rows;

// Get filter options
$months = $conn->query("SELECT * FROM financial_months ORDER BY year DESC, month_number DESC");
$branches = $conn->query("SELECT * FROM branches WHERE status='active' ORDER BY city_name");
$weeks = $conn->query("SELECT w.*, m.month_year FROM weeks w 
                       JOIN financial_months m ON w.month_id = m.id 
                       ORDER BY w.month_id DESC, w.week_number DESC");

// Calculate totals
$totals_sql = "SELECT 
                SUM(last_month_balance) as total_last,
                SUM(branch1_amount) as total_branch1,
                SUM(branch2_amount) as total_branch2,
                SUM(branch3_amount) as total_branch3,
                SUM(current_month_total) as total_current,
                SUM(difference) as total_difference,
                SUM(next_month_balance) as total_next
               FROM balance_entries WHERE 1=1";

if ($month_id > 0) $totals_sql .= " AND month_id = $month_id";
if ($branch_id > 0) $totals_sql .= " AND branch_id = $branch_id";
if ($week_id > 0) $totals_sql .= " AND week_id = $week_id";

$totals_result = $conn->query($totals_sql);
$totals = $totals_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Balance Entries - Closing System</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .filter-card {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
        }
        .entry-card {
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        .entry-card.increased {
            border-left-color: #28a745;
        }
        .entry-card.decreased {
            border-left-color: #dc3545;
        }
        .stat-badge {
            font-size: 0.9em;
            padding: 5px 10px;
        }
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
                    <a href="index.php" class="text-white p-3">📝 Enter Balance</a>
                    <a href="view-entries.php" class="text-white p-3 active">👁️ View Entries</a>
                    <a href="save-entry.php" class="text-white p-3">💾 Single Entry</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2>Balance Entries</h2>
                <p class="text-muted">View and manage all balance entries</p>
                
                <!-- Filter Card -->
                <div class="card filter-card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label>Month</label>
                                <select name="month_id" class="form-control">
                                    <option value="0">All Months</option>
                                    <?php while($month = $months->fetch_assoc()): ?>
                                    <option value="<?php echo $month['id']; ?>" 
                                            <?php echo $month_id == $month['id'] ? 'selected' : ''; ?>>
                                        <?php echo $month['month_year']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label>Branch</label>
                                <select name="branch_id" class="form-control">
                                    <option value="0">All Branches</option>
                                    <?php 
                                    $branches->data_seek(0);
                                    while($branch = $branches->fetch_assoc()): ?>
                                    <option value="<?php echo $branch['id']; ?>"
                                            <?php echo $branch_id == $branch['id'] ? 'selected' : ''; ?>>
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
                                    <option value="<?php echo $week['id']; ?>"
                                            <?php echo $week_id == $week['id'] ? 'selected' : ''; ?>>
                                        <?php echo $week['month_year'] . ' - ' . $week['week_label']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label>&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="view-entries.php" class="btn btn-secondary">
                                        <i class="fas fa-redo"></i>
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Summary Stats -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-2 text-center">
                                        <h4><?php echo $total_entries; ?></h4>
                                        <small class="text-muted">Total Entries</small>
                                    </div>
                                    <div class="col-md-2 text-center">
                                        <h4 class="text-success">₹<?php echo number_format($totals['total_current'] ?? 0, 2); ?></h4>
                                        <small class="text-muted">Current Total</small>
                                    </div>
                                    <div class="col-md-2 text-center">
                                        <h4 class="<?php echo ($totals['total_difference'] ?? 0) >= 0 ? 'text-success' : 'text-danger'; ?>">
                                            ₹<?php echo number_format($totals['total_difference'] ?? 0, 2); ?>
                                        </h4>
                                        <small class="text-muted">Net Difference</small>
                                    </div>
                                    <div class="col-md-2 text-center">
                                        <h4>₹<?php echo number_format($totals['total_branch1'] ?? 0, 2); ?></h4>
                                        <small class="text-muted">Branch 1 Total</small>
                                    </div>
                                    <div class="col-md-2 text-center">
                                        <h4>₹<?php echo number_format($totals['total_branch2'] ?? 0, 2); ?></h4>
                                        <small class="text-muted">Branch 2 Total</small>
                                    </div>
                                    <div class="col-md-2 text-center">
                                        <h4>₹<?php echo number_format($totals['total_branch3'] ?? 0, 2); ?></h4>
                                        <small class="text-muted">Branch 3 Total</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Entries Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">All Entries</h5>
                        <div>
                            <a href="../../api/export-entries.php?<?php echo http_build_query($_GET); ?>" 
                               class="btn btn-sm btn-success">
                                <i class="fas fa-file-excel"></i> Export
                            </a>
                            <a href="index.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i> Add New
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($total_entries > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Date</th>
                                            <th>Branch</th>
                                            <th>Month/Week</th>
                                            <th>Last Balance</th>
                                            <th>Branch 1</th>
                                            <th>Branch 2</th>
                                            <th>Branch 3</th>
                                            <th>Total</th>
                                            <th>Difference</th>
                                            <th>Next Balance</th>
                                            <th>Entered By</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $result->data_seek(0);
                                        while($entry = $result->fetch_assoc()): 
                                            $is_increased = $entry['is_increased'] == 1;
                                        ?>
                                        <tr class="entry-card <?php echo $is_increased ? 'increased' : 'decreased'; ?>">
                                            <td><small class="text-muted">#<?php echo $entry['id']; ?></small></td>
                                            <td><?php echo date('d-m-Y', strtotime($entry['entry_date'])); ?></td>
                                            <td>
                                                <strong><?php echo $entry['city_name']; ?></strong><br>
                                                <small class="text-muted"><?php echo $entry['branch_code']; ?></small>
                                            </td>
                                            <td>
                                                <?php echo $entry['month_year']; ?><br>
                                                <small class="text-muted"><?php echo $entry['week_label']; ?></small>
                                            </td>
                                            <td class="text-end">₹<?php echo number_format($entry['last_month_balance'], 2); ?></td>
                                            <td class="text-end">₹<?php echo number_format($entry['branch1_amount'], 2); ?></td>
                                            <td class="text-end">₹<?php echo number_format($entry['branch2_amount'], 2); ?></td>
                                            <td class="text-end">₹<?php echo number_format($entry['branch3_amount'], 2); ?></td>
                                            <td class="text-end fw-bold">₹<?php echo number_format($entry['current_month_total'], 2); ?></td>
                                            <td class="text-end">
                                                <span class="badge <?php echo $is_increased ? 'bg-success' : 'bg-danger'; ?> stat-badge">
                                                    <?php echo $is_increased ? '▲' : '▼'; ?>
                                                    ₹<?php echo number_format($entry['difference'], 2); ?>
                                                </span>
                                            </td>
                                            <td class="text-end">₹<?php echo number_format($entry['next_month_balance'], 2); ?></td>
                                            <td><small><?php echo $entry['entered_by']; ?></small></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="edit-entry.php?id=<?php echo $entry['id']; ?>" 
                                                       class="btn btn-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="delete-entry.php?id=<?php echo $entry['id']; ?>" 
                                                       class="btn btn-danger" 
                                                       onclick="return confirm('Delete this entry?')" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                    <button class="btn btn-info" 
                                                            onclick="viewEntryDetails(<?php echo $entry['id']; ?>)" 
                                                            title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination (if needed) -->
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="text-muted">
                                    Showing <?php echo $total_entries; ?> entries
                                </div>
                                <nav>
                                    <ul class="pagination pagination-sm mb-0">
                                        <li class="page-item disabled">
                                            <a class="page-link" href="#">Previous</a>
                                        </li>
                                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                                        <li class="page-item">
                                            <a class="page-link" href="#">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h5>No entries found</h5>
                                <p class="text-muted">No balance entries match your filters.</p>
                                <a href="index.php" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Your First Entry
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Export Options -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6>Export Options</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <a href="../../api/export-entries.php?format=csv&<?php echo http_build_query($_GET); ?>" 
                                   class="btn btn-outline-success w-100">
                                    <i class="fas fa-file-csv"></i> CSV Format
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="../../api/export-entries.php?format=excel&<?php echo http_build_query($_GET); ?>" 
                                   class="btn btn-outline-primary w-100">
                                    <i class="fas fa-file-excel"></i> Excel Format
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="../../api/export-entries.php?format=pdf&<?php echo http_build_query($_GET); ?>" 
                                   class="btn btn-outline-danger w-100">
                                    <i class="fas fa-file-pdf"></i> PDF Format
                                </a>
                            </div>
                            <div class="col-md-3">
                                <button onclick="window.print()" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-print"></i> Print View
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewEntryDetails(id) {
            // AJAX call to get entry details
            fetch(`../../api/get-entry-details.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Entry Details:\n
                               Branch: ${data.data.city_name}\n
                               Month: ${data.data.month_year}\n
                               Week: ${data.data.week_label}\n
                               Last Balance: ₹${data.data.last_month_balance}\n
                               Current Total: ₹${data.data.current_month_total}\n
                               Difference: ₹${data.data.difference}\n
                               Entered On: ${data.data.created_at}`);
                    }
                });
        }
        
        // Auto-refresh every 30 seconds if on filtered view
        <?php if ($month_id > 0 || $branch_id > 0 || $week_id > 0): ?>
        setTimeout(() => {
            window.location.reload();
        }, 30000);
        <?php endif; ?>
    </script>
</body>
</html>