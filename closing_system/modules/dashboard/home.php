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

// Get statistics
$total_branches = $conn->query("SELECT COUNT(*) as count FROM branches")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'] ?? 0;

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <h2 class="mb-4">
        <i class="bi bi-speedometer2"></i> Dashboard
    </h2>

    <div class="row">
        <div class="col-md-4">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-building"></i> Total Branches
                    </h5>
                    <h2><?php echo $total_branches; ?></h2>
                    <a href="../branches/list.php" class="text-white">View All →</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-people"></i> Total Users
                    </h5>
                    <h2><?php echo $total_users; ?></h2>
                    <a href="../users/list.php" class="text-white">View All →</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-info mb-3">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-calendar-check"></i> Active Branches
                    </h5>
                    <h2>
                        <?php 
                        $active = $conn->query("SELECT COUNT(*) as count FROM branches WHERE status='active'")->fetch_assoc()['count'];
                        echo $active;
                        ?>
                    </h2>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-grid-3x3-gap"></i> Quick Actions</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <a href="../branches/list.php" class="btn btn-outline-primary w-100 mb-2">
                        <i class="bi bi-building"></i><br>Manage Branches
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="../users/list.php" class="btn btn-outline-success w-100 mb-2">
                        <i class="bi bi-people"></i><br>Manage Users
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="../balance/index.php" class="btn btn-outline-info w-100 mb-2">
                        <i class="bi bi-wallet2"></i><br>Balance
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="../reports/index.php" class="btn btn-outline-warning w-100 mb-2">
                        <i class="bi bi-file-earmark-bar-graph"></i><br>Reports
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="card mt-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Branches</h5>
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Branch Code</th>
                        <th>Branch Name</th>
                        <th>City</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $recent = $conn->query("SELECT * FROM branches ORDER BY id DESC LIMIT 5");
                    if ($recent && $recent->num_rows > 0):
                        while($row = $recent->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?php echo $row['branch_code']; ?></td>
                            <td><?php echo $row['branch_name']; ?></td>
                            <td><?php echo $row['city_name']; ?></td>
                            <td>
                                <span class="badge bg-<?php echo $row['status']=='active' ? 'success' : 'danger'; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <tr><td colspan="4" class="text-center">No branches yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 
$conn->close();
require_once __DIR__ . '/../../includes/footer.php'; 
?>