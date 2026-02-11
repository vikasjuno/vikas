<?php
// FILE LOCATION: modules/reports/index.php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Build filters
$where_conditions = [];
$params = [];
$types = '';

// Month filter
if (isset($_GET['month_id']) && !empty($_GET['month_id'])) {
    $where_conditions[] = "be.month_id = ?";
    $params[] = (int)$_GET['month_id'];
    $types .= 'i';
}

// Week filter
if (isset($_GET['week_id']) && !empty($_GET['week_id'])) {
    $where_conditions[] = "be.week_id = ?";
    $params[] = (int)$_GET['week_id'];
    $types .= 'i';
}

// Multiple branch filter
if (isset($_GET['branch_ids']) && is_array($_GET['branch_ids']) && count($_GET['branch_ids']) > 0) {
    $branch_placeholders = str_repeat('?,', count($_GET['branch_ids']) - 1) . '?';
    $where_conditions[] = "be.branch_id IN ($branch_placeholders)";
    foreach ($_GET['branch_ids'] as $bid) {
        $params[] = (int)$bid;
        $types .= 'i';
    }
}

// Status filter
if (isset($_GET['status']) && $_GET['status'] !== '') {
    $status_value = $_GET['status'] === 'increased' ? 1 : 0;
    $where_conditions[] = "be.is_increased = ?";
    $params[] = $status_value;
    $types .= 'i';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Main query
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
          ORDER BY be.entry_date DESC, be.id DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $entries = $stmt->get_result();
    } else {
        die("Query preparation failed: " . $conn->error);
    }
} else {
    $entries = $conn->query($query);
}

// Calculate summary
$total_entries = 0;
$total_last_balance = 0;
$total_current_balance = 0;
$total_increased = 0;
$total_decreased = 0;

$data_array = [];
if ($entries && $entries->num_rows > 0) {
    while($row = $entries->fetch_assoc()) {
        $data_array[] = $row;
        $total_entries++;
        $total_last_balance += $row['last_month_balance'];
        $total_current_balance += $row['current_month_total'];
        if ($row['is_increased']) {
            $total_increased++;
        } else {
            $total_decreased++;
        }
    }
}

$total_difference = $total_current_balance - $total_last_balance;

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="page-header">
        <h2><i class="bi bi-file-earmark-bar-graph"></i> Balance Reports</h2>
        <div class="btn-group">
            <?php if ($total_entries > 0): ?>
                <a href="export-excel.php?<?php echo http_build_query($_GET); ?>" class="btn btn-success">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </a>
                <a href="print-report.php?<?php echo http_build_query($_GET); ?>" class="btn btn-danger" target="_blank">
                    <i class="bi bi-file-earmark-pdf"></i> Export PDF
                </a>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer"></i> Print
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="card mb-4 no-print">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-funnel"></i> Report Filters</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="" id="filterForm">
                <div class="row g-3">
                    <!-- Month Filter -->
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

                    <!-- Week Filter -->
                    <div class="col-md-3">
                        <label class="form-label">Week</label>
                        <select class="form-select" name="week_id" id="week_filter">
                            <option value="">All Weeks</option>
                            <?php
                            $weeks = $conn->query("SELECT * FROM weeks ORDER BY id");
                            while($w = $weeks->fetch_assoc()):
                            ?>
                                <option value="<?php echo $w['id']; ?>" <?php echo (isset($_GET['week_id']) && $_GET['week_id'] == $w['id']) ? 'selected' : ''; ?>>
                                    <?php echo $w['week_label']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Status Filter -->
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="increased" <?php echo (isset($_GET['status']) && $_GET['status'] == 'increased') ? 'selected' : ''; ?>>Increased</option>
                            <option value="decreased" <?php echo (isset($_GET['status']) && $_GET['status'] == 'decreased') ? 'selected' : ''; ?>>Decreased</option>
                        </select>
                    </div>

                    <!-- Branches Filter (Multiple Select) -->
                    <div class="col-md-3">
                        <label class="form-label">Branches</label>
                        <button type="button" class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#branchModal">
                            <i class="bi bi-building"></i> Select Branches
                            <?php 
                            if (isset($_GET['branch_ids']) && is_array($_GET['branch_ids'])) {
                                echo ' (' . count($_GET['branch_ids']) . ' selected)';
                            }
                            ?>
                        </button>
                    </div>

                    <!-- Action Buttons -->
                    <div class="col-md-6">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Generate Report
                        </button>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">&nbsp;</label>
                        <a href="index.php" class="btn btn-secondary w-100">
                            <i class="bi bi-x-circle"></i> Clear All Filters
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h6 class="text-uppercase">Total Entries</h6>
                    <h2 class="mb-0"><?php echo $total_entries; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h6 class="text-uppercase">Total Last Balance</h6>
                    <h4 class="mb-0">₹<?php echo number_format($total_last_balance, 2); ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6 class="text-uppercase">Total Current Balance</h6>
                    <h4 class="mb-0">₹<?php echo number_format($total_current_balance, 2); ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card <?php echo $total_difference >= 0 ? 'bg-success' : 'bg-danger'; ?> text-white">
                <div class="card-body text-center">
                    <h6 class="text-uppercase">Net Difference</h6>
                    <h4 class="mb-0">
                        <i class="bi bi-arrow-<?php echo $total_difference >= 0 ? 'up' : 'down'; ?>"></i>
                        ₹<?php echo number_format(abs($total_difference), 2); ?>
                    </h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Summary -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-success">
                <div class="card-body text-center">
                    <h5><i class="bi bi-arrow-up-circle text-success"></i> Increased Entries</h5>
                    <h2 class="text-success"><?php echo $total_increased; ?></h2>
                    <small class="text-muted"><?php echo $total_entries > 0 ? round(($total_increased/$total_entries)*100, 1) : 0; ?>% of total</small>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-danger">
                <div class="card-body text-center">
                    <h5><i class="bi bi-arrow-down-circle text-danger"></i> Decreased Entries</h5>
                    <h2 class="text-danger"><?php echo $total_decreased; ?></h2>
                    <small class="text-muted"><?php echo $total_entries > 0 ? round(($total_decreased/$total_entries)*100, 1) : 0; ?>% of total</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Title -->
    <div class="card mb-3 print-only" style="display: none;">
        <div class="card-body text-center">
            <h3>Balance Entries Report</h3>
            <p class="mb-0">Generated on: <?php echo date('d M Y h:i A'); ?></p>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>S.No</th>
                            <th>Entry ID</th>
                            <th>Date</th>
                            <th>Month</th>
                            <th>Week</th>
                            <th>Branch</th>
                            <th class="text-end">Last Balance</th>
                            <th class="text-end">Current Total</th>
                            <th class="text-end">Difference</th>
                            <th class="text-center">Status</th>
                            <th class="no-print text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($data_array)): ?>
                            <?php 
                            $sno = 1;
                            foreach ($data_array as $row): 
                            ?>
                                <tr>
                                    <td><?php echo $sno++; ?></td>
                                    <td><strong>#<?php echo $row['id']; ?></strong></td>
                                    <td><?php echo date('d M Y', strtotime($row['entry_date'])); ?></td>
                                    <td><?php echo $row['month_year']; ?></td>
                                    <td><?php echo $row['week_label']; ?></td>
                                    <td>
                                        <strong><?php echo $row['branch_code']; ?></strong><br>
                                        <small><?php echo $row['branch_name']; ?></small>
                                    </td>
                                    <td class="text-end">₹<?php echo number_format($row['last_month_balance'], 2); ?></td>
                                    <td class="text-end">₹<?php echo number_format($row['current_month_total'], 2); ?></td>
                                    <td class="text-end">
                                        <span class="badge <?php echo $row['is_increased'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <i class="bi bi-arrow-<?php echo $row['is_increased'] ? 'up' : 'down'; ?>"></i>
                                            ₹<?php echo number_format($row['difference'], 2); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge" style="background-color: <?php echo $row['status_color']; ?>">
                                            <?php echo $row['is_increased'] ? 'Increased' : 'Decreased'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center no-print">
                                        <a href="../balance/view.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-secondary fw-bold">
                                <td colspan="6" class="text-end">TOTAL:</td>
                                <td class="text-end">₹<?php echo number_format($total_last_balance, 2); ?></td>
                                <td class="text-end">₹<?php echo number_format($total_current_balance, 2); ?></td>
                                <td class="text-end">
                                    <span class="badge <?php echo $total_difference >= 0 ? 'bg-success' : 'bg-danger'; ?>">
                                        ₹<?php echo number_format(abs($total_difference), 2); ?>
                                    </span>
                                </td>
                                <td colspan="2" class="text-center">
                                    <?php echo $total_entries; ?> Entries
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="text-center py-5">
                                    <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                                    <p class="mt-3">No data found. Please apply filters and click "Generate Report"</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Branch Selection Modal -->
<div class="modal fade" id="branchModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Branches</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllBranches()">Select All</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearAllBranches()">Clear All</button>
                </div>
                <?php
                $branches = $conn->query("SELECT * FROM branches WHERE status='active' ORDER BY city_name, branch_name");
                $current_city = '';
                while($br = $branches->fetch_assoc()):
                    if ($current_city != $br['city_name']) {
                        if ($current_city != '') echo '</div>';
                        $current_city = $br['city_name'];
                        echo '<h6 class="mt-3 mb-2 text-primary"><i class="bi bi-geo-alt"></i> ' . $current_city . '</h6>';
                        echo '<div class="ms-3">';
                    }
                    $checked = (isset($_GET['branch_ids']) && in_array($br['id'], $_GET['branch_ids'])) ? 'checked' : '';
                ?>
                    <div class="form-check">
                        <input class="form-check-input branch-checkbox" type="checkbox" name="branch_ids[]" 
                               value="<?php echo $br['id']; ?>" id="branch<?php echo $br['id']; ?>" <?php echo $checked; ?>>
                        <label class="form-check-label" for="branch<?php echo $br['id']; ?>">
                            <?php echo $br['branch_code'] . ' - ' . $br['branch_name']; ?>
                        </label>
                    </div>
                <?php 
                endwhile;
                if ($current_city != '') echo '</div>';
                ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="applyBranchFilter()">Apply Filter</button>
            </div>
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

@media print {
    .no-print {
        display: none !important;
    }
    
    .print-only {
        display: block !important;
    }
    
    body {
        font-size: 12px;
    }
    
    .card {
        border: 1px solid #000;
        page-break-inside: avoid;
    }
}
</style>

<script>
function selectAllBranches() {
    document.querySelectorAll('.branch-checkbox').forEach(cb => cb.checked = true);
}

function clearAllBranches() {
    document.querySelectorAll('.branch-checkbox').forEach(cb => cb.checked = false);
}

function applyBranchFilter() {
    // Close modal
    bootstrap.Modal.getInstance(document.getElementById('branchModal')).hide();
    
    // Submit form
    document.getElementById('filterForm').submit();
}
</script>

<?php 
$conn->close();
require_once __DIR__ . '/../../includes/footer.php'; 
?>