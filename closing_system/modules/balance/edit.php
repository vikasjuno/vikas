<?php
// FILE LOCATION: modules/balance/edit.php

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
$query = "SELECT * FROM balance_entries WHERE id = ?";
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $month_id = (int)$_POST['month_id'];
    $week_id = (int)$_POST['week_id'];
    $branch_id = (int)$_POST['branch_id'];
    $entry_date = $_POST['entry_date'];
    $last_month_balance = (float)$_POST['last_month_balance'];
    $current_month_total = (float)$_POST['current_month_total'];
    
    // Calculate difference and status
    $difference = abs($current_month_total - $last_month_balance);
    $is_increased = $current_month_total > $last_month_balance ? 1 : 0;
    $status_color = $is_increased ? '#28a745' : '#dc3545';
    
    // Update entry
    $update_query = "UPDATE balance_entries SET 
                     month_id = ?,
                     week_id = ?,
                     branch_id = ?,
                     entry_date = ?,
                     last_month_balance = ?,
                     current_month_total = ?,
                     difference = ?,
                     is_increased = ?,
                     status_color = ?
                     WHERE id = ?";
    
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param('iiisdddisi', 
        $month_id, 
        $week_id, 
        $branch_id, 
        $entry_date,
        $last_month_balance,
        $current_month_total,
        $difference,
        $is_increased,
        $status_color,
        $entry_id
    );
    
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Balance entry updated successfully!';
        header('Location: view.php?id=' . $entry_id);
        exit();
    } else {
        $_SESSION['error'] = 'Failed to update entry: ' . $conn->error;
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="page-header">
        <h2><i class="bi bi-pencil"></i> Edit Balance Entry</h2>
        <div>
            <a href="view.php?id=<?php echo $entry_id; ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to View
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-list"></i> Back to List
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <!-- Month Selection -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Month <span class="text-danger">*</span></label>
                        <select class="form-select" name="month_id" required>
                            <option value="">Select Month</option>
                            <?php
                            $months = $conn->query("SELECT * FROM financial_months ORDER BY year DESC, month_number DESC");
                            while($m = $months->fetch_assoc()):
                            ?>
                                <option value="<?php echo $m['id']; ?>" <?php echo ($entry['month_id'] == $m['id']) ? 'selected' : ''; ?>>
                                    <?php echo $m['month_year']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Week Selection -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Week <span class="text-danger">*</span></label>
                        <select class="form-select" name="week_id" required>
                            <option value="">Select Week</option>
                            <?php
                            $weeks = $conn->query("SELECT * FROM weeks ORDER BY id");
                            while($w = $weeks->fetch_assoc()):
                            ?>
                                <option value="<?php echo $w['id']; ?>" <?php echo ($entry['week_id'] == $w['id']) ? 'selected' : ''; ?>>
                                    <?php echo $w['week_label']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Branch Selection -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-select" name="branch_id" required>
                            <option value="">Select Branch</option>
                            <?php
                            $branches = $conn->query("SELECT * FROM branches WHERE status='active' ORDER BY branch_name");
                            while($br = $branches->fetch_assoc()):
                            ?>
                                <option value="<?php echo $br['id']; ?>" <?php echo ($entry['branch_id'] == $br['id']) ? 'selected' : ''; ?>>
                                    <?php echo $br['branch_code'] . ' - ' . $br['branch_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Entry Date -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Entry Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="entry_date" 
                               value="<?php echo $entry['entry_date']; ?>" required>
                    </div>

                    <!-- Last Month Balance -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Month Balance <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" name="last_month_balance" 
                               value="<?php echo $entry['last_month_balance']; ?>" required>
                    </div>

                    <!-- Current Month Total -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Current Month Total <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" name="current_month_total" 
                               value="<?php echo $entry['current_month_total']; ?>" required>
                    </div>
                </div>

                <div class="text-end mt-4">
                    <a href="view.php?id=<?php echo $entry_id; ?>" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Update Entry
                    </button>
                </div>
            </form>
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
</style>

<?php 
$conn->close();
require_once __DIR__ . '/../../includes/footer.php'; 
?>