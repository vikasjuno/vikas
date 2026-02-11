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

// Fetch all months
$query = "SELECT * FROM financial_months ORDER BY year DESC, month_number DESC";
$months = $conn->query($query);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h2><i class="bi bi-calendar3"></i> Financial Months</h2>
        <a href="add-month.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Month
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Month</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Total Weeks</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($months && $months->num_rows > 0): ?>
                            <?php while ($row = $months->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['month_year']); ?></strong></td>
                                    <td><?php echo date('d M Y', strtotime($row['start_date'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['end_date'])); ?></td>
                                    <td><span class="badge bg-info"><?php echo $row['total_weeks'] ?? 0; ?> weeks</span></td>
                                    <td>
                                        <?php if ($row['status'] == 'open'): ?>
                                            <span class="badge bg-success">Open</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Closed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="../weeks/manage-weeks.php?month_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-calendar-week"></i> Weeks
                                        </a>
                                        <a href="edit-month.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <a href="close-month.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Close this month?')">
                                            <i class="bi bi-lock"></i> Close
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    <i class="bi bi-inbox"></i> No months found. Add your first month!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
$conn->close();
require_once __DIR__ . '/../../includes/footer.php'; 
?>