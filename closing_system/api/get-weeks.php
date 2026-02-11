<?php
session_start();
header('Content-Type: application/json');

// Allow access without session for now
/*
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}
*/

$month_id = $_GET['month_id'] ?? 0;

if (!$month_id) {
    echo json_encode(['error' => 'Month ID required']);
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    echo json_encode(['error' => 'Connection failed: ' . $conn->connect_error]);
    exit();
}

// First get month details
$month_sql = "SELECT * FROM financial_months WHERE id = ?";
$month_stmt = $conn->prepare($month_sql);
$month_stmt->bind_param("i", $month_id);
$month_stmt->execute();
$month_result = $month_stmt->get_result();

if ($month_result->num_rows == 0) {
    echo json_encode(['error' => 'Month not found']);
    $conn->close();
    exit();
}

$month_data = $month_result->fetch_assoc();
$month_year = $month_data['month_year'];
$month_number = $month_data['month_number'];
$year = $month_data['year'];

// Parse month name and year
$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

$month_name = $month_names[$month_number] ?? 'Unknown';

// Get total days in month
$total_days = cal_days_in_month(CAL_GREGORIAN, $month_number, $year);

// Generate weeks for the month (Monday to Sunday)
$weeks = [];
$current_week = 1;
$week_start = 1;

while ($week_start <= $total_days) {
    $week_end = min($week_start + 6, $total_days);
    
    // Check if this is the last week and handle remaining days
    if ($week_end == $total_days) {
        // Last week of the month
        $remaining_days = $total_days - $week_start + 1;
        
        if ($remaining_days <= 3) {
            // If less than or equal to 3 days, mark as "Month End"
            $week_label = "Month End ($week_start - $week_end)";
            $week_name = "$month_name $year - Month End";
        } else {
            // Normal week
            $week_label = "Week $current_week ($week_start - $week_end)";
            $week_name = "$month_name $year - Week $current_week";
        }
    } else {
        // Normal week
        $week_label = "Week $current_week ($week_start - $week_end)";
        $week_name = "$month_name $year - Week $current_week";
    }
    
    $weeks[] = [
        'id' => $current_week,
        'week_number' => $current_week,
        'week_label' => $week_label,
        'week_name' => $week_name,
        'start_day' => $week_start,
        'end_day' => $week_end,
        'is_month_end' => ($week_end == $total_days && ($total_days - $week_start + 1) <= 3) ? 1 : 0
    ];
    
    $week_start = $week_end + 1;
    $current_week++;
}

echo json_encode($weeks);

$conn->close();
?>