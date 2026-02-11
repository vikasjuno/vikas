<?php
// FILE LOCATION: modules/balance/view.php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get entry ID from URL
$entry_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($entry_id === 0) {
    $_SESSION['error'] = 'Invalid entry ID';
    header('Location: index.php');
    exit();
}

// Fetch entry details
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
          WHERE be.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $entry_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = 'Entry not found';
    header('Location: index.php');
    exit();
}

$entry = $result->fetch_assoc();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="page-header">
        <h2><i class="bi bi-eye"></i> View Balance Entry</h2>
        <div>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
            <a href="edit.php?id=<?php echo $entry['id']; ?>" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit Entry
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Entry Information -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Entry Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th width="40%">Entry ID:</th>
                            <td><span class="badge bg-dark">#<?php echo $entry['id']; ?></span></td>
                        </tr>
                        <tr>
                            <th>Entry Date:</th>
                            <td>
                                <i class="bi bi-calendar3"></i> 
                                <?php echo date('d M Y', strtotime($entry['entry_date'])); ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Month:</th>
                            <td><span class="badge bg-primary"><?php echo $entry['month_year']; ?></span></td>
                        </tr>
                        <tr>
                            <th>Week:</th>
                            <td><span class="badge bg-info"><?php echo $entry['week_label']; ?></span></td>
                        </tr>
                        <tr>
                            <th>Branch:</th>
                            <td>
                                <strong><?php echo $entry['branch_code']; ?></strong> - 
                                <?php echo $entry['branch_name']; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Created By:</th>
                            <td>
                                <i class="bi bi-person-circle"></i> 
                                <?php echo $entry['created_by_name']; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Created At:</th>
                            <td>
                                <i class="bi bi-clock"></i> 
                                <?php echo date('d M Y h:i A', strtotime($entry['created_at'])); ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Financial Details -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-wallet2"></i> Financial Details</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th width="40%">Last Month Balance:</th>
                            <td>
                                <h5 class="mb-0">₹<?php echo number_format($entry['last_month_balance'], 2); ?></h5>
                            </td>
                        </tr>
                        <tr>
                            <th>Current Month Total:</th>
                            <td>
                                <h5 class="mb-0">₹<?php echo number_format($entry['current_month_total'], 2); ?></h5>
                            </td>
                        </tr>
                        <tr>
                            <th>Difference:</th>
                            <td>
                                <?php if ($entry['is_increased']): ?>
                                    <h4 class="mb-0">
                                        <span class="badge bg-success" style="font-size: 1rem;">
                                            <i class="bi bi-arrow-up"></i> ₹<?php echo number_format($entry['difference'], 2); ?>
                                        </span>
                                    </h4>
                                <?php else: ?>
                                    <h4 class="mb-0">
                                        <span class="badge bg-danger" style="font-size: 1rem;">
                                            <i class="bi bi-arrow-down"></i> ₹<?php echo number_format($entry['difference'], 2); ?>
                                        </span>
                                    </h4>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Status:</th>
                            <td>
                                <h5 class="mb-0">
                                    <span class="badge" style="background-color: <?php echo $entry['status_color']; ?>; font-size: 1rem;">
                                        <?php echo $entry['is_increased'] ? 'Increased ↑' : 'Decreased ↓'; ?>
                                    </span>
                                </h5>
                            </td>
                        </tr>
                        <tr>
                            <th>Percentage Change:</th>
                            <td>
                                <?php 
                                $percentage = $entry['last_month_balance'] > 0 
                                    ? (($entry['difference'] / $entry['last_month_balance']) * 100) 
                                    : 0;
                                ?>
                                <span class="badge <?php echo $entry['is_increased'] ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo number_format($percentage, 2); ?>%
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body text-center">
                    <a href="index.php" class="btn btn-secondary btn-lg">
                        <i class="bi bi-list"></i> Back to All Entries
                    </a>
                    <a href="edit.php?id=<?php echo $entry['id']; ?>" class="btn btn-warning btn-lg">
                        <i class="bi bi-pencil"></i> Edit This Entry
                    </a>
                    <a href="delete.php?id=<?php echo $entry['id']; ?>" 
                       class="btn btn-danger btn-lg" 
                       onclick="return confirm('⚠️ WARNING!\n\nAre you sure you want to delete this entry?\n\nEntry ID: <?php echo $entry['id']; ?>\nBranch: <?php echo $entry['branch_name']; ?>\nAmount: ₹<?php echo number_format($entry['current_month_total'], 2); ?>\n\nThis action cannot be undone!')">
                        <i class="bi bi-trash"></i> Delete Entry
                    </a>
                </div>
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

.card-header {
    font-weight: 600;
}

.table th {
    color: #6c757d;
    font-weight: 600;
}

.table td {
    color: #212529;
    font-weight: 500;
}
</style>

<?php 
$conn->close();
require_once __DIR__ . '/../../includes/footer.php'; 
?>