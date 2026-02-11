<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Build WHERE clause based on filters
$where_conditions = [];
$params = [];
$types = '';

if (isset($_GET['month_id']) && $_GET['month_id'] !== '') {
    $where_conditions[] = "be.month_id = ?";
    $params[] = $_GET['month_id'];
    $types .= 'i';
}

if (isset($_GET['branch_id']) && $_GET['branch_id'] !== '') {
    $where_conditions[] = "be.branch_id = ?";
    $params[] = $_GET['branch_id'];
    $types .= 'i';
}

// Build the query with filters
$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$query = "SELECT be.*, 
          fm.month_year, 
          w.week_label, 
          b.branch_name, b.branch_code,
          u.full_name as created_by_name
          FROM balance_entries be
          LEFT JOIN financial_months fm ON be.month_id = fm.id
          LEFT JOIN weeks w ON be.week_id = w.id
          LEFT JOIN branches b ON be.branch_id = b.id
          LEFT JOIN users u ON be.created_by = u.id
          $where_clause
          ORDER BY be.entry_date DESC, be.id DESC
          LIMIT 50";

// Execute query with prepared statement if there are filters
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $entries = $stmt->get_result();
} else {
    $entries = $conn->query($query);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="page-header">
        <h2><i class="bi bi-wallet2"></i> Balance Entries</h2>
        <a href="entry-form.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> New Entry
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filter Section -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Month</label>
                    <select class="form-select" name="month_id" id="month_filter">
                        <option value="">All Months</option>
                        <?php
                        $months = $conn->query("SELECT * FROM financial_months ORDER BY year DESC, month_number DESC");
                        while($m = $months->fetch_assoc()):
                        ?>
                            <option value="<?php echo $m['id']; ?>" <?php echo (isset($_GET['month_id']) && $_GET['month_id'] == $m['id']) ? 'selected' : ''; ?>>
                                <?php echo $m['month_year']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Branch</label>
                    <select class="form-select" name="branch_id" id="branch_filter">
                        <option value="">All Branches</option>
                        <?php
                        $branches = $conn->query("SELECT * FROM branches WHERE status='active' ORDER BY branch_name");
                        while($br = $branches->fetch_assoc()):
                        ?>
                            <option value="<?php echo $br['id']; ?>" <?php echo (isset($_GET['branch_id']) && $_GET['branch_id'] == $br['id']) ? 'selected' : ''; ?>>
                                <?php echo $br['branch_code'] . ' - ' . $br['branch_name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-filter"></i> Filter
                    </button>
                </div>

                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <a href="index.php" class="btn btn-secondary w-100">
                        <i class="bi bi-x-circle"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards (if filtered) -->
    <?php if (!empty($where_conditions) && $entries && $entries->num_rows > 0): ?>
        <?php 
        // Reset pointer to calculate totals
        $entries->data_seek(0);
        $total_last_balance = 0;
        $total_current_balance = 0;
        $count = 0;
        
        while($summary = $entries->fetch_assoc()) {
            $total_last_balance += $summary['last_month_balance'];
            $total_current_balance += $summary['current_month_total'];
            $count++;
        }
        
        $total_difference = $total_current_balance - $total_last_balance;
        $entries->data_seek(0); // Reset pointer again for table display
        ?>
        
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6>Total Entries</h6>
                        <h3><?php echo $count; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6>Total Last Balance</h6>
                        <h3>₹<?php echo number_format($total_last_balance, 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6>Total Current Balance</h6>
                        <h3>₹<?php echo number_format($total_current_balance, 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card <?php echo $total_difference >= 0 ? 'bg-success' : 'bg-danger'; ?> text-white">
                    <div class="card-body">
                        <h6>Total Difference</h6>
                        <h3>
                            <i class="bi bi-arrow-<?php echo $total_difference >= 0 ? 'up' : 'down'; ?>"></i>
                            ₹<?php echo number_format(abs($total_difference), 2); ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Entries Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Month</th>
                            <th>Week</th>
                            <th>Branch</th>
                            <th class="text-end">Last Balance</th>
                            <th class="text-end">Current Total</th>
                            <th class="text-center">Difference</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($entries && $entries->num_rows > 0): ?>
                            <?php while ($row = $entries->fetch_assoc()): ?>
                                <tr>
                                    <td><strong>#<?php echo $row['id']; ?></strong></td>
                                    <td>
                                        <i class="bi bi-calendar3"></i>
                                        <?php echo date('d M Y', strtotime($row['entry_date'])); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">
                                            <?php echo $row['month_year']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo $row['week_label']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo $row['branch_code']; ?></strong><br>
                                        <small class="text-muted"><?php echo $row['branch_name']; ?></small>
                                    </td>
                                    <td class="text-end">
                                        <strong>₹<?php echo number_format($row['last_month_balance'], 2); ?></strong>
                                    </td>
                                    <td class="text-end">
                                        <strong>₹<?php echo number_format($row['current_month_total'], 2); ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['is_increased']): ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-arrow-up"></i> ₹<?php echo number_format($row['difference'], 2); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">
                                                <i class="bi bi-arrow-down"></i> ₹<?php echo number_format($row['difference'], 2); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge" style="background-color: <?php echo $row['status_color']; ?>">
                                            <?php echo $row['is_increased'] ? 'Increased' : 'Decreased'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group" role="group">
                                            <a href="view.php?id=<?php echo $row['id']; ?>" 
                                               class="btn btn-sm btn-info" 
                                               title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="edit.php?id=<?php echo $row['id']; ?>" 
                                               class="btn btn-sm btn-warning" 
                                               title="Edit Entry">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="delete.php?id=<?php echo $row['id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               title="Delete Entry"
                                               onclick="return confirm('⚠️ WARNING!\n\nAre you sure you want to delete this entry?\n\nEntry ID: <?php echo $row['id']; ?>\nBranch: <?php echo $row['branch_name']; ?>\nAmount: ₹<?php echo number_format($row['current_month_total'], 2); ?>\n\nThis action cannot be undone!')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox" style="font-size: 4rem; opacity: 0.3;"></i>
                                    <h5 class="mt-3">No balance entries found</h5>
                                    <p class="text-muted">
                                        <?php if (!empty($where_conditions)): ?>
                                            Try adjusting your filters or 
                                            <a href="index.php">clear all filters</a>
                                        <?php else: ?>
                                            Get started by creating your first entry
                                        <?php endif; ?>
                                    </p>
                                    <a href="entry-form.php" class="btn btn-primary mt-2">
                                        <i class="bi bi-plus-circle"></i> Create New Entry
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($entries && $entries->num_rows > 0): ?>
                <div class="mt-3 text-muted">
                    <small>
                        <i class="bi bi-info-circle"></i> 
                        Showing latest 50 entries. Use filters to narrow down results.
                    </small>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e9ecef;
}

.btn-group .btn {
    margin: 0 !important;
}

.table th {
    background-color: #f8f9fa;
    font-weight: 600;
    white-space: nowrap;
}

.table td {
    vertical-align: middle;
}

.badge {
    font-weight: 500;
    padding: 0.4em 0.65em;
}
</style>

<?php 
$conn->close();
require_once __DIR__ . '/../../includes/footer.php'; 
?>