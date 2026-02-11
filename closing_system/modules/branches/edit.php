<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
$message = '';

// Get branch ID from URL
$branch_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($branch_id == 0) {
    header("Location: list.php");
    exit();
}

// Fetch branch details
$sql = "SELECT * FROM branches WHERE id = $branch_id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: list.php?error=branch_not_found");
    exit();
}

$branch = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $branch_code = $conn->real_escape_string($_POST['branch_code']);
    $branch_name = $conn->real_escape_string($_POST['branch_name']);
    $city_name = $conn->real_escape_string($_POST['city_name']);
    $address = $conn->real_escape_string($_POST['address']);
    $contact_person = $conn->real_escape_string($_POST['contact_person']);
    $contact_number = $conn->real_escape_string($_POST['contact_number']);
    $status = $_POST['status'];
    
    // Check if branch code already exists (excluding current branch)
    $check_sql = "SELECT id FROM branches WHERE branch_code = '$branch_code' AND id != $branch_id";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Branch code already exists for another branch!</div>";
    } else {
        // Update branch
        $update_sql = "UPDATE branches SET 
                      branch_code = '$branch_code',
                      branch_name = '$branch_name',
                      city_name = '$city_name',
                      address = '$address',
                      contact_person = '$contact_person',
                      contact_number = '$contact_number',
                      status = '$status'
                      WHERE id = $branch_id";
        
        if ($conn->query($update_sql)) {
            // Update local branch data
            $branch['branch_code'] = $branch_code;
            $branch['branch_name'] = $branch_name;
            $branch['city_name'] = $city_name;
            $branch['address'] = $address;
            $branch['contact_person'] = $contact_person;
            $branch['contact_number'] = $contact_number;
            $branch['status'] = $status;
            
            $message = "<div class='alert alert-success'>Branch updated successfully!</div>";
            
            // Log activity
            $log_sql = "INSERT INTO system_logs (user_id, action, details) 
                       VALUES ({$_SESSION['user_id']}, 'branch_updated', 'Branch ID: $branch_id')";
            $conn->query($log_sql);
        } else {
            $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Branch - Closing System</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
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
                    <a href="list.php" class="text-white p-3">📋 All Branches</a>
                    <a href="add.php" class="text-white p-3">➕ Add Branch</a>
                    <a href="edit.php?id=<?php echo $branch_id; ?>" class="text-white p-3 active">✏️ Edit Branch</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2>Edit Branch</h2>
                <p class="text-muted">Update branch information</p>
                
                <?php echo $message; ?>
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Branch Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label>Branch Code *</label>
                                                <input type="text" name="branch_code" class="form-control" 
                                                       value="<?php echo htmlspecialchars($branch['branch_code']); ?>" 
                                                       required maxlength="10">
                                                <small class="text-muted">Unique identifier (e.g., CH, BS)</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label>Branch Name *</label>
                                                <input type="text" name="branch_name" class="form-control" 
                                                       value="<?php echo htmlspecialchars($branch['branch_name']); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label>City Name *</label>
                                                <input type="text" name="city_name" class="form-control" 
                                                       value="<?php echo htmlspecialchars($branch['city_name']); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label>Status</label>
                                                <select name="status" class="form-control">
                                                    <option value="active" <?php echo $branch['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="inactive" <?php echo $branch['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label>Address</label>
                                        <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($branch['address'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label>Contact Person</label>
                                                <input type="text" name="contact_person" class="form-control" 
                                                       value="<?php echo htmlspecialchars($branch['contact_person'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label>Contact Number</label>
                                                <input type="text" name="contact_number" class="form-control" 
                                                       value="<?php echo htmlspecialchars($branch['contact_number'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <strong>Note:</strong> Branch code must be unique. Changing branch code may affect existing reports.
                                    </div>
                                    
                                    <div class="mt-3">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Update Branch
                                        </button>
                                        <a href="list.php" class="btn btn-secondary">Cancel</a>
                                        <a href="delete.php?id=<?php echo $branch_id; ?>" 
                                           class="btn btn-danger float-end"
                                           onclick="return confirm('Are you sure you want to delete this branch? This action cannot be undone!')">
                                            <i class="fas fa-trash"></i> Delete Branch
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Branch Statistics</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                // Get branch statistics
                                $stats_sql = "SELECT 
                                            COUNT(DISTINCT b.month_id) as total_months,
                                            COUNT(b.id) as total_entries,
                                            SUM(b.current_month_total) as total_amount,
                                            MAX(b.created_at) as last_entry
                                           FROM balance_entries b
                                           WHERE b.branch_id = $branch_id";
                                
                                $stats_result = $conn->query($stats_sql);
                                $stats = $stats_result->fetch_assoc();
                                ?>
                                
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Branch ID:</span>
                                        <strong>#<?php echo $branch_id; ?></strong>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Created On:</span>
                                        <span><?php echo date('d-m-Y', strtotime($branch['created_at'])); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Total Entries:</span>
                                        <span class="badge bg-info"><?php echo $stats['total_entries'] ?? 0; ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Total Months:</span>
                                        <span class="badge bg-primary"><?php echo $stats['total_months'] ?? 0; ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Total Amount:</span>
                                        <span class="text-success fw-bold">₹<?php echo number_format($stats['total_amount'] ?? 0, 2); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Last Entry:</span>
                                        <span><?php echo $stats['last_entry'] ? date('d-m-Y', strtotime($stats['last_entry'])) : 'Never'; ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Current Status:</span>
                                        <span class="badge <?php echo $branch['status'] == 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo ucfirst($branch['status']); ?>
                                        </span>
                                    </li>
                                </ul>
                                
                                <div class="mt-3">
                                    <a href="../balance/index.php?branch=<?php echo $branch_id; ?>" 
                                       class="btn btn-outline-primary w-100">
                                        <i class="fas fa-file-invoice-dollar"></i> Add Balance Entry
                                    </a>
                                </div>
                                
                                <div class="mt-2">
                                    <a href="../reports/generate-report.php?branch_id=<?php echo $branch_id; ?>" 
                                       class="btn btn-outline-success w-100">
                                        <i class="fas fa-chart-bar"></i> View Reports
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Actions -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6>Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="list.php" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-list"></i> View All Branches
                                    </a>
                                    <a href="add.php" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-plus"></i> Add New Branch
                                    </a>
                                    <a href="../dashboard/index.php" class="btn btn-sm btn-outline-info">
                                        <i class="fas fa-tachometer-alt"></i> Dashboard
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const branchCode = document.querySelector('[name="branch_code"]').value.trim();
            const branchName = document.querySelector('[name="branch_name"]').value.trim();
            const cityName = document.querySelector('[name="city_name"]').value.trim();
            
            if (!branchCode || !branchName || !cityName) {
                e.preventDefault();
                alert('Please fill all required fields (marked with *)');
                return false;
            }
            
            if (branchCode.length > 10) {
                e.preventDefault();
                alert('Branch code should not exceed 10 characters');
                return false;
            }
            
            return true;
        });
        
        // Status change confirmation
        document.querySelector('[name="status"]').addEventListener('change', function() {
            if (this.value === 'inactive') {
                if (!confirm('Setting branch to inactive will hide it from dropdowns. Continue?')) {
                    this.value = 'active';
                }
            }
        });
    </script>
</body>
</html>