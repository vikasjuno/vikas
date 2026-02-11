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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $month_number = $_POST['month_number'];
    $year = $_POST['year'];
    
    // Get month name
    $month_names = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
    ];
    $month_name = $month_names[$month_number];
    $month_year = $month_name . ' ' . $year;
    
    // Calculate start and end dates
    $start_date = date('Y-m-01', strtotime("$year-$month_number-01"));
    $end_date = date('Y-m-t', strtotime("$year-$month_number-01"));
    
    // Calculate total days
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $total_days = $end->diff($start)->days + 1;
    
    // Calculate total weeks (approx)
    $total_weeks = ceil($total_days / 7);
    
    $sql = "INSERT INTO financial_months 
            (month_year, month_name, year, month_number, start_date, end_date, total_days, total_weeks, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open')";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiissii", $month_year, $month_name, $year, $month_number, $start_date, $end_date, $total_days, $total_weeks);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Month added successfully!";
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
        <h2><i class="bi bi-plus-circle"></i> Add New Month</h2>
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
                        <label class="form-label">Month *</label>
                        <select class="form-select" name="month_number" required>
                            <option value="">Select Month</option>
                            <?php
                            $months = ['January','February','March','April','May','June',
                                      'July','August','September','October','November','December'];
                            for($i=1; $i<=12; $i++):
                            ?>
                                <option value="<?php echo $i; ?>"><?php echo $months[$i-1]; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Year *</label>
                        <select class="form-select" name="year" required>
                            <option value="">Select Year</option>
                            <?php for($y = date('Y') - 1; $y <= date('Y') + 2; $y++): ?>
                                <option value="<?php echo $y; ?>" <?php echo ($y == date('Y')) ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Start date, end date, total days, and total weeks will be calculated automatically based on the selected month and year.
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Month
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