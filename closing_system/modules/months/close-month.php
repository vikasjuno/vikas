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

$id = $_GET['id'] ?? 0;

// Update month status to closed
$sql = "UPDATE financial_months SET status = 'closed', closing_date = CURDATE(), closed_by = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $_SESSION['user_id'], $id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Month closed successfully!";
} else {
    $_SESSION['error'] = "Error closing month!";
}

$conn->close();
header('Location: list-months.php');
exit();
?>