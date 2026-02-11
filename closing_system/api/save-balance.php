<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No data received']);
    exit();
}

$month_id = $data['month_id'] ?? 0;
$week_id = $data['week_id'] ?? 0;
$branch_id = $data['branch_id'] ?? 0;
$branch1 = $data['branch1'] ?? 0;
$branch2 = $data['branch2'] ?? 0;
$branch3 = $data['branch3'] ?? 0;

// Calculate
$current_total = $branch1 + $branch2 + $branch3;

// Get last month balance
$last_balance = 0;
$last_sql = "SELECT next_month_balance FROM balance_entries 
             WHERE branch_id = $branch_id 
             ORDER BY id DESC LIMIT 1";
$last_result = $conn->query($last_sql);
if ($last_result->num_rows > 0) {
    $last_row = $last_result->fetch_assoc();
    $last_balance = $last_row['next_month_balance'];
}

$difference = $current_total - $last_balance;
$is_increased = ($difference >= 0) ? 1 : 0;
$status_color = ($difference >= 0) ? 'green' : 'red';
$next_balance = $current_total;

// Check if entry already exists
$check_sql = "SELECT id FROM balance_entries 
              WHERE month_id = $month_id 
              AND week_id = $week_id 
              AND branch_id = $branch_id";
$check_result = $conn->query($check_sql);

if ($check_result->num_rows > 0) {
    // Update existing entry
    $row = $check_result->fetch_assoc();
    $entry_id = $row['id'];
    
    $sql = "UPDATE balance_entries SET 
            branch1_amount = $branch1,
            branch2_amount = $branch2,
            branch3_amount = $branch3,
            current_month_total = $current_total,
            difference = $difference,
            is_increased = $is_increased,
            status_color = '$status_color',
            next_month_balance = $next_balance,
            updated_at = NOW()
            WHERE id = $entry_id";
} else {
    // Insert new entry
    $sql = "INSERT INTO balance_entries 
            (month_id, week_id, branch_id, 
             last_month_balance, branch1_amount, branch2_amount, branch3_amount,
             current_month_total, difference, is_increased, status_color,
             next_month_balance, entry_date, created_by, created_at) 
            VALUES 
            ($month_id, $week_id, $branch_id,
             $last_balance, $branch1, $branch2, $branch3,
             $current_total, $difference, $is_increased, '$status_color',
             $next_balance, CURDATE(), {$_SESSION['user_id']}, NOW())";
}

if ($conn->query($sql)) {
    echo json_encode([
        'success' => true,
        'message' => 'Balance saved successfully',
        'data' => [
            'total' => $current_total,
            'difference' => $difference,
            'color' => $status_color
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $conn->error
    ]);
}
?>