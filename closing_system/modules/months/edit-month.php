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

$id = $_GET['id'] ?? 0;

// Fetch month details
$query = "SELECT * FROM financial_months WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$month = $stmt->get_result()->fetch_assoc();

if (!$month) {
    header('Location: list-months.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $notes = $_POST['notes'];
    $status = $_POST['status'];
    
    $sql = "UPDATE financial_months SET notes = ?, status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $notes, $status, $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Month updated successfully!";
        header('Location: list-months.php');
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h2><i class="bi bi-pencil"></i> Edit Month</h2>
        <a href="list-months.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Month Year</label>
                        <input type="text" class="form-control" value="<?php echo $month['month_year']; ?>" readonly>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="open" <?php echo ($month['status'] == 'open') ? 'selected' : ''; ?>>Open</option>
                            <option value="closed" <?php echo ($month['status'] == 'closed') ? 'selected' : ''; ?>>Closed</option>
                            <option value="pending" <?php echo ($month['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        </select>
                    </div>

                    <div class="col-md-12 mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="3"><?php echo htmlspecialchars($month['notes'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Month
                    </button>
                    <a href="list-months.php" class="btn btn-secondary">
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