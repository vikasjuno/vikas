<?php
// FORCE SESSION RESET
session_start();
session_unset();

// Clear all session data
$_SESSION = array();

// Destroy session
if (session_id() != "") {
    session_destroy();
}

// Start fresh session
session_start();

// Rest of your code...
?>
<?php
// Start session
session_start();

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    // Redirect to dashboard
    header("Location: modules/dashboard/index.php");
    exit();
} else {
    // Redirect to login
    header("Location: modules/auth/login.php");
    exit();
}
?>