<?php
/**
 * Session Manager for Closing System
 * Handles session security, timeout, and user tracking
 */

class SessionManager {
    private $conn;
    private $timeout = 1800; // 30 minutes in seconds
    
    public function __construct($connection = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if ($connection) {
            $this->conn = $connection;
        } else {
            $this->conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
        }
        
        $this->init();
    }
    
    /**
     * Initialize session security
     */
    private function init() {
        // Set session cookie parameters
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => $_SERVER['HTTP_HOST'] ?? '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        
        // Regenerate session ID periodically
        $this->regenerateSession();
        
        // Check session timeout
        $this->checkTimeout();
        
        // Validate session
        $this->validateSession();
    }
    
    /**
     * Regenerate session ID for security
     */
    private function regenerateSession() {
        $regenerateInterval = 300; // 5 minutes
        
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        }
        
        if (time() - $_SESSION['last_regeneration'] > $regenerateInterval) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }
    
    /**
     * Check session timeout
     */
    private function checkTimeout() {
        if (isset($_SESSION['last_activity'])) {
            $session_life = time() - $_SESSION['last_activity'];
            
            if ($session_life > $this->timeout) {
                $this->destroySession();
                header("Location: ../modules/auth/login.php?timeout=1");
                exit();
            }
        }
        
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Validate session data
     */
    private function validateSession() {
        if (!isset($_SESSION['user_id'])) {
            return;
        }
        
        $user_id = $_SESSION['user_id'];
        $session_id = session_id();
        
        // Check if user exists and is active
        $sql = "SELECT id, username, status FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $this->destroySession();
            header("Location: ../modules/auth/login.php?expired=1");
            exit();
        }
        
        $user = $result->fetch_assoc();
        
        // Check if user is active
        if ($user['status'] !== 'active') {
            $this->destroySession();
            header("Location: ../modules/auth/login.php?inactive=1");
            exit();
        }
        
        // Store user agent for validation
        if (!isset($_SESSION['user_agent'])) {
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        } else {
            if ($_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
                $this->destroySession();
                header("Location: ../modules/auth/login.php?security=1");
                exit();
            }
        }
        
        // Store IP address (first 3 octets for privacy)
        if (!isset($_SESSION['ip_address'])) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $_SESSION['ip_address'] = $this->maskIP($ip);
        }
    }
    
    /**
     * Mask IP address (show only first 3 octets)
     */
    private function maskIP($ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            return $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.xxx';
        }
        return $ip;
    }
    
    /**
     * Create user session
     */
    public function createSession($user_id, $username, $full_name, $user_type = 'user') {
        $_SESSION['user_id'] = $user_id;
        $_SESSION['username'] = $username;
        $_SESSION['full_name'] = $full_name;
        $_SESSION['user_type'] = $user_type;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $_SESSION['ip_address'] = $this->maskIP($_SERVER['REMOTE_ADDR'] ?? '');
        
        // Log login activity
        $this->logActivity($user_id, 'login', 'User logged in');
        
        // Update last login in database
        $this->updateLastLogin($user_id);
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin($user_id) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
    }
    
    /**
     * Log user activity
     */
    public function logActivity($user_id, $action, $details = '') {
        $sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)";
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("issss", $user_id, $action, $details, $ip, $user_agent);
        $stmt->execute();
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Check user permission
     */
    public function hasPermission($required_role = 'user') {
        if (!isset($_SESSION['user_type'])) {
            return false;
        }
        
        $roles = ['user' => 1, 'admin' => 2];
        
        $user_role = $_SESSION['user_type'];
        $user_level = $roles[$user_role] ?? 0;
        $required_level = $roles[$required_role] ?? 0;
        
        return ($user_level >= $required_level);
    }
    
    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user data
     */
    public function getUserData() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        $user_id = $_SESSION['user_id'];
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    /**
     * Update session data
     */
    public function updateSessionData($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    /**
     * Get session data
     */
    public function getSessionData($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Destroy session
     */
    public function destroySession() {
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    /**
     * Get session status
     */
    public function getSessionStatus() {
        return [
            'is_logged_in' => $this->isLoggedIn(),
            'user_id' => $this->getUserId(),
            'login_duration' => isset($_SESSION['login_time']) ? 
                time() - $_SESSION['login_time'] : 0,
            'idle_time' => isset($_SESSION['last_activity']) ? 
                time() - $_SESSION['last_activity'] : 0,
            'timeout' => $this->timeout
        ];
    }
    
    /**
     * Set session timeout
     */
    public function setTimeout($seconds) {
        $this->timeout = $seconds;
        ini_set('session.gc_maxlifetime', $seconds);
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCsrfToken() {
        if (!isset($_SESSION['csrf_tokens'])) {
            $_SESSION['csrf_tokens'] = [];
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_tokens'][$token] = time();
        
        // Clean old tokens (older than 1 hour)
        foreach ($_SESSION['csrf_tokens'] as $stored_token => $timestamp) {
            if (time() - $timestamp > 3600) {
                unset($_SESSION['csrf_tokens'][$stored_token]);
            }
        }
        
        return $token;
    }
    
    /**
     * Validate CSRF token
     */
    public function validateCsrfToken($token) {
        if (!isset($_SESSION['csrf_tokens'][$token])) {
            return false;
        }
        
        $timestamp = $_SESSION['csrf_tokens'][$token];
        
        // Token expires after 1 hour
        if (time() - $timestamp > 3600) {
            unset($_SESSION['csrf_tokens'][$token]);
            return false;
        }
        
        // Remove used token
        unset($_SESSION['csrf_tokens'][$token]);
        
        return true;
    }
}

// Global session manager instance
function getSessionManager($conn = null) {
    static $sessionManager = null;
    
    if ($sessionManager === null) {
        $sessionManager = new SessionManager($conn);
    }
    
    return $sessionManager;
}

// Helper functions for backward compatibility
function requireLogin() {
    $session = getSessionManager();
    if (!$session->isLoggedIn()) {
        header("Location: ../modules/auth/login.php");
        exit();
    }
}

function requireAdmin() {
    $session = getSessionManager();
    if (!$session->isLoggedIn() || !$session->hasPermission('admin')) {
        header("Location: ../modules/auth/login.php?unauthorized=1");
        exit();
    }
}

function getCurrentUser() {
    $session = getSessionManager();
    return $session->getUserData();
}

function logActivity($action, $details = '') {
    $session = getSessionManager();
    $user_id = $session->getUserId();
    
    if ($user_id) {
        $session->logActivity($user_id, $action, $details);
    }
}
?>