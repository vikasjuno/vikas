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

$month_id = $_GET['month_id'] ?? 0;

// Get month details
$month_query = "SELECT * FROM financial_months WHERE id = ?";
$stmt = $conn->prepare($month_query);
$stmt->bind_param("i", $month_id);
$stmt->execute();
$month = $stmt->get_result()->fetch_assoc();

if (!$month) {
    header('Location: ../months/list-months.php');
    exit();
}

// Get weeks for this month
$weeks_query = "SELECT * FROM weeks WHERE month_id = ? ORDER BY week_number ASC";
$stmt = $conn->prepare($weeks_query);
$stmt->bind_param("i", $month_id);
$stmt->execute();
$weeks = $stmt->get_result();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h2>
            <i class="bi bi-calendar-week"></i> Weeks - <?php echo $month['month_year']; ?>
        </h2>
        <div>
            <a href="generate-weeks.php?month_id=<?php echo $month_id; ?>" class="btn btn-success">
                <i class="bi bi-gear"></i> Auto Generate Weeks
            </a>
            <a href="../months/list-months.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Months
            </a>
        </div>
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
                            <th>Week #</th>
                            <th>Week Label</th>
                            <th>Week Name</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($weeks && $weeks->num_rows > 0): ?>
                            <?php while ($row = $weeks->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo $row['week_number']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['week_label']); ?></td>
                                    <td><?php echo htmlspecialchars($row['week_name'] ?? '-'); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['start_date'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['end_date'])); ?></td>
                                    <td>
                                        <?php if ($row['status'] == 'active'): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Closed</span>
                                        <?php endif; ?>
                                        
                                        <?php if ($row['is_closing_week']): ?>
                                            <span class="badge bg-warning text-dark">Closing Week</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                    <p class="mt-2">No weeks found for this month.</p>
                                    <p class="text-muted">Click "Auto Generate Weeks" button to create weeks automatically.</p>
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