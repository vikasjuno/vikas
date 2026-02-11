<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Database connection
$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $branch_code = $_POST['branch_code'];
    $branch_name = $_POST['branch_name'];
    $city_name = $_POST['city_name'];
    $status = $_POST['status'];

    $sql = "INSERT INTO branches (branch_code, branch_name, city_name, status) 
            VALUES (?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $branch_code, $branch_name, $city_name, $status);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Branch added successfully!";
        header('Location: list.php');
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h2><i class="bi bi-plus-circle"></i> Add New Branch</h2>
        <a href="list.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to List
        </a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="branch_code" class="form-label">Branch Code *</label>
                        <input type="text" class="form-control" id="branch_code" name="branch_code" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="branch_name" class="form-label">Branch Name *</label>
                        <input type="text" class="form-control" id="branch_name" name="branch_name" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="city_name" class="form-label">City *</label>
                        <input type="text" class="form-control" id="city_name" name="city_name" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Branch
                    </button>
                    <a href="list.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
$conn->close();
require_once __DIR__ . '/../../includes/footer.php'; 
?>