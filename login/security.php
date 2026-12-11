<?php
/**
 * Security Functions - Advanced Protection Layer
 * Protects against: XSS, CSRF, Brute Force, SQL Injection, Session Hijacking
 */

if (!defined('SECURITY_LOADED')) {
    define('SECURITY_LOADED', true);
}

/**
 * Check Rate Limiting for Login Attempts
 * Prevents brute force attacks
 */
function check_rate_limit($pdo, $ip, $max_attempts = 5, $timeframe = 900) {
    try {
        // Clean old attempts (older than timeframe)
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL ? SECOND)");
        $stmt->execute([$timeframe]);
        
        // Count recent attempts from this IP
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND)");
        $stmt->execute([$ip, $timeframe]);
        $attempts = $stmt->fetchColumn();
        
        if ($attempts >= $max_attempts) {
            return false; // Rate limit exceeded
        }
        
        // Log this attempt
        $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address) VALUES (?)");
        $stmt->execute([$ip]);
        
        return true;
    } catch (PDOException $e) {
        // If table doesn't exist, allow access but log error
        error_log("Rate limit check failed: " . $e->getMessage());
        return true;
    }
}

/**
 * Sanitize Input Data
 * Prevents XSS attacks
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate Email Format
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate Username
 * Only alphanumeric, underscore, and dash allowed
 */
function validate_username($username) {
    return preg_match('/^[a-zA-Z0-9_-]{3,20}$/', $username);
}

/**
 * Validate Password Strength
 * Min 6 chars, must include letters and numbers
 */
function validate_password($password) {
    $errors = [];
    
    if (strlen($password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    }
    
    if (!preg_match('/[a-zA-Z]/', $password)) {
        $errors[] = 'كلمة المرور يجب أن تحتوي على حروف';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'كلمة المرور يجب أن تحتوي على أرقام';
    }
    
    return $errors;
}

if (!function_exists('get_client_ip')) {
    /**
     * Get Client IP Address
     * Handles proxies and load balancers
     */
    function get_client_ip() {
        if (function_exists('hayya_resolve_request_ip')) {
            return hayya_resolve_request_ip();
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}

/**
 * Regenerate Session ID
 * Prevents session fixation attacks
 */
function regenerate_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Clear Failed Login Attempts
 * Called after successful login
 */
function clear_login_attempts($pdo, $ip) {
    try {
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
        $stmt->execute([$ip]);
    } catch (PDOException $e) {
        error_log("Failed to clear login attempts: " . $e->getMessage());
    }
}

/**
 * Hash Password Securely
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_ARGON2ID, [
        'memory_cost' => 65536,
        'time_cost' => 4,
        'threads' => 2
    ]);
}

/**
 * Verify Password
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Check if password needs rehashing
 */
function needs_rehash($hash) {
    return password_needs_rehash($hash, PASSWORD_ARGON2ID, [
        'memory_cost' => 65536,
        'time_cost' => 4,
        'threads' => 2
    ]);
}

/**
 * Block suspicious requests
 */
function check_suspicious_activity() {
    // Block common attack patterns
    $patterns = [
        '/(\<|%3C)script/i',
        '/(\<|%3C)iframe/i',
        '/union.*select/i',
        '/base64_decode/i',
        '/eval\(/i',
        '/system\(/i',
    ];
    
    $request_uri = $_SERVER['REQUEST_URI'] ?? '';
    $query_string = $_SERVER['QUERY_STRING'] ?? '';
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $request_uri) || preg_match($pattern, $query_string)) {
            http_response_code(403);
            die('Forbidden: Suspicious activity detected');
        }
    }
}

// Run automatic security checks
check_suspicious_activity();
