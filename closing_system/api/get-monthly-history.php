<?php
session_start();
header('Content-Type: application/json');

$branch_id = $_GET['branch_id'] ?? 0;

if (!$branch_id) {
    echo json_encode(['error' => 'Branch ID required']);
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    echo json_encode(['error' => 'Connection failed: ' . $conn->connect_error]);
    exit();
}

// Get monthly history for the branch
$sql = "SELECT be.*, fm.month_year, w.week_label, 
               DATE_FORMAT(be.entry_date, '%d %b, %Y') as entry_date_formatted
        FROM balance_entries be
        LEFT JOIN financial_months fm ON be.month_id = fm.id
        LEFT JOIN weeks w ON be.week_id = w.id
        WHERE be.branch_id = ? 
        ORDER BY fm.year DESC, fm.month_number DESC, be.entry_date DESC
        LIMIT 12"; // Last 12 months

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
while ($row = $result->fetch_assoc()) {
    $history[] = [
        'month_year' => $row['month_year'],
        'week_label' => $row['week_label'],
        'entry_date' => $row['entry_date_formatted'],
        'last_month_balance' => $row['last_month_balance'],
        'current_month_total' => $row['current_month_total'],
        'difference' => $row['difference']
    ];
}

echo json_encode($history);

$conn->close();
?>