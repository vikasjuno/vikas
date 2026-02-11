<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['branch_id'])) {
    echo json_encode(['error' => 'Branch ID required']);
    exit();
}

$branch_id = intval($_GET['branch_id']);
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

// Get the latest entry for this branch
$sql = "SELECT * FROM balance_entries 
        WHERE branch_id = ? 
        ORDER BY entry_date DESC, id DESC 
        LIMIT 1";
    
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $data = [
        'last_month_balance' => $row['next_month_balance'],
        'branch1_amount' => $row['branch1_amount'],
        'branch2_amount' => $row['branch2_amount'],
        'branch3_amount' => $row['branch3_amount']
    ];
} else {
    // No previous data found
    $data = [
        'last_month_balance' => 0,
        'branch1_amount' => 0,
        'branch2_amount' => 0,
        'branch3_amount' => 0
    ];
}

$conn->close();
echo json_encode($data);
?>