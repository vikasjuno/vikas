<?php
/**
 * Authentication Check
 * Include this file in any page that requires login
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Store current URL for redirect after login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    
    // Redirect to login page
    header("Location: ../modules/auth/login.php");
    exit();
}

// Check if user still exists in database (optional security)
function validateUserSession($conn) {
    if (!isset($_SESSION['user_id'])) return false;
    
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT id FROM users WHERE id = $user_id AND status = 'active'";
    $result = $conn->query($sql);
    
    if ($result->num_rows == 0) {
        // User no longer exists or is inactive
        session_destroy();
        header("Location: ../modules/auth/login.php?expired=1");
        exit();
    }
    return true;
}

// Get current user info
function getCurrentUser($conn) {
    if (!isset($_SESSION['user_id'])) return null;
    
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM users WHERE id = $user_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows == 1) {
        return $result->fetch_assoc();
    }
    return null;
}

// Check user permission
function checkPermission($required_role = 'user') {
    $roles = ['user' => 1, 'admin' => 2];
    
    if (!isset($_SESSION['user_type'])) {
        return false;
    }
    
    $user_role = $_SESSION['user_type'];
    $user_level = $roles[$user_role] ?? 0;
    $required_level = $roles[$required_role] ?? 0;
    
    return ($user_level >= $required_level);
}

// Log user activity
function logActivity($conn, $action, $details = '') {
    if (!isset($_SESSION['user_id'])) return;
    
    $user_id = $_SESSION['user_id'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent) 
            VALUES ($user_id, '$action', '$details', '$ip_address', '$user_agent')";
    $conn->query($sql);
}

// Redirect if not authenticated
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../modules/auth/login.php");
        exit();
    }
}

// Redirect if already logged in (for login page)
function redirectIfLoggedIn() {
    if (isset($_SESSION['user_id'])) {
        header("Location: ../dashboard/index.php");
        exit();
    }
}

// Generate CSRF token
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF token
function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>