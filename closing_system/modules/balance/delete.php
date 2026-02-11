<?php
// FILE LOCATION: modules/balance/delete.php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get entry ID from URL
$entry_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($entry_id === 0) {
    $_SESSION['error'] = 'Invalid entry ID';
    header('Location: index.php');
    exit();
}

// Check if entry exists
$check_query = "SELECT id FROM balance_entries WHERE id = ?";
$stmt = $conn->prepare($check_query);
$stmt->bind_param('i', $entry_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = 'Entry not found';
    header('Location: index.php');
    exit();
}

// Delete the entry
$delete_query = "DELETE FROM balance_entries WHERE id = ?";
$stmt = $conn->prepare($delete_query);
$stmt->bind_param('i', $entry_id);

if ($stmt->execute()) {
    $_SESSION['success'] = 'Balance entry deleted successfully!';
} else {
    $_SESSION['error'] = 'Failed to delete entry: ' . $conn->error;
}

$conn->close();
header('Location: index.php');
exit();
?>