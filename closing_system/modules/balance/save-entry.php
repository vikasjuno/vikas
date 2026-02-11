<?php
// FILE LOCATION: modules/balance/save-entry.php

session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Please login first';
    header('Location: ../../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid request method';
    header('Location: entry-form.php');
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    $_SESSION['error'] = "Connection failed: " . $conn->connect_error;
    header('Location: entry-form.php');
    exit();
}

// Get and validate form data
$month_id = isset($_POST['month_id']) ? (int)$_POST['month_id'] : 0;
$week_id = isset($_POST['week_id']) ? (int)$_POST['week_id'] : 0;
$branch_id = isset($_POST['branch_id']) ? (int)$_POST['branch_id'] : 0;
$entry_date = isset($_POST['entry_date']) ? $_POST['entry_date'] : '';
$last_month_balance = isset($_POST['last_month_balance']) ? (float)$_POST['last_month_balance'] : 0;
$current_month_total = isset($_POST['current_month_total']) ? (float)$_POST['current_month_total'] : 0;
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
$created_by = $_SESSION['user_id'];

// Validate required fields
if ($month_id === 0) {
    $_SESSION['error'] = 'Please select a month';
    header('Location: entry-form.php');
    exit();
}

if ($week_id === 0) {
    $_SESSION['error'] = 'Please select a week';
    header('Location: entry-form.php');
    exit();
}

if ($branch_id === 0) {
    $_SESSION['error'] = 'Please select a branch';
    header('Location: entry-form.php');
    exit();
}

if (empty($entry_date)) {
    $_SESSION['error'] = 'Please select entry date';
    header('Location: entry-form.php');
    exit();
}

// Calculate difference and status
$difference = $current_month_total - $last_month_balance;
$difference = abs($difference); // Store as absolute value
$is_increased = ($current_month_total > $last_month_balance) ? 1 : 0;
$status_color = $is_increased ? '#28a745' : '#dc3545';

// Calculate percentage
$difference_percentage = 0;
if ($last_month_balance > 0) {
    $difference_percentage = (($current_month_total - $last_month_balance) / $last_month_balance) * 100;
}

// Set branch amounts (all same as current_month_total for compatibility)
$branch1_amount = $current_month_total;
$branch2_amount = 0.00;
$branch3_amount = 0.00;

// Next month balance is same as current month total
$next_month_balance = $current_month_total;

// Prepare SQL
$sql = "INSERT INTO balance_entries (
            month_id, 
            week_id, 
            branch_id, 
            entry_date,
            last_month_balance,
            branch1_amount,
            branch2_amount,
            branch3_amount,
            current_month_total,
            difference,
            difference_percentage,
            is_increased,
            status_color,
            transferred_to_next_month,
            next_month_balance,
            notes,
            created_by,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['error'] = "Database error: " . $conn->error;
    header('Location: entry-form.php');
    exit();
}

// Bind parameters
// Types: i=integer, d=decimal/double, s=string
$transferred = 0; // Default 0
$stmt->bind_param(
    'iiisddddddissdssi',
    $month_id,              // i
    $week_id,               // i
    $branch_id,             // i
    $entry_date,            // s
    $last_month_balance,    // d
    $branch1_amount,        // d
    $branch2_amount,        // d
    $branch3_amount,        // d
    $current_month_total,   // d
    $difference,            // d
    $difference_percentage, // d
    $is_increased,          // i
    $status_color,          // s
    $transferred,           // s (tinyint stored as string)
    $next_month_balance,    // d
    $notes,                 // s
    $created_by             // s (int stored as string)
);

// Execute query
if ($stmt->execute()) {
    $_SESSION['success'] = 'Balance entry saved successfully!';
    header('Location: index.php');
    exit();
} else {
    $_SESSION['error'] = 'Error saving entry: ' . $stmt->error;
    header('Location: entry-form.php');
    exit();
}

$stmt->close();
$conn->close();
?>