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
    $_SESSION['error'] = "Month not found!";
    header('Location: ../months/list-months.php');
    exit();
}

// Delete existing weeks for this month
$conn->query("DELETE FROM weeks WHERE month_id = $month_id");

// Generate weeks for the month
$start_date = new DateTime($month['start_date']);
$end_date = new DateTime($month['end_date']);

$week_number = 1;
$current_date = clone $start_date;

while ($current_date <= $end_date) {
    // Start of week
    $week_start = clone $current_date;
    
    // End of week (6 days later or end of month)
    $week_end = clone $current_date;
    $week_end->modify('+6 days');
    
    if ($week_end > $end_date) {
        $week_end = clone $end_date;
    }
    
    $week_label = "Week " . $week_number;
    $week_name = $week_label . " (" . $week_start->format('d M') . " - " . $week_end->format('d M') . ")";
    $start = $week_start->format('Y-m-d');
    $end = $week_end->format('Y-m-d');
    
    // Check if it's the last week
    $is_closing = ($week_end >= $end_date) ? 1 : 0;
    
    // Insert week
    $sql = "INSERT INTO weeks (month_id, week_number, week_label, week_name, start_date, end_date, is_closing_week, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iissssi", $month_id, $week_number, $week_label, $week_name, $start, $end, $is_closing);
    $stmt->execute();
    
    // Move to next week
    $current_date->modify('+7 days');
    $week_number++;
}

// Update total_weeks in financial_months
$total_weeks = $week_number - 1;
$conn->query("UPDATE financial_months SET total_weeks = $total_weeks WHERE id = $month_id");

$_SESSION['success'] = "$total_weeks weeks generated successfully for " . $month['month_year'] . "!";
$conn->close();

header('Location: manage-weeks.php?month_id=' . $month_id);
exit();
?>