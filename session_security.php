<?php
/**
 * Session Security Middleware
 * Protects against session hijacking and fixation attacks
 */

if (!defined('SESSION_SECURITY_LOADED')) {
    define('SESSION_SECURITY_LOADED', true);
}

/**
 * Validate Session Security
 * Checks if session is valid and hasn't been hijacked
 */
function validate_session_security() {
    // Only validate if user is logged in
    if (!isset($_SESSION['user_id'])) {
        return true; // No need to validate guest sessions
    }
    
    // Check if IP has changed (session hijacking detection)
    $current_ip = get_client_ip();
    if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $current_ip) {
        // VPN/proxy browsers can rotate the exit IP between requests.
        // Keep the session alive, but rotate the ID and record the change.
        error_log("Session IP changed. Original IP: {$_SESSION['ip_address']}, Current IP: {$current_ip}");

        $_SESSION['previous_ip_address'] = $_SESSION['ip_address'];
        $_SESSION['ip_address'] = $current_ip;

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
    
    // Check if User Agent has changed
    $current_ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $current_ua) {
        error_log("User agent mismatch detected");
        session_unset();
        session_destroy();
        return false;
    }
    
    // Session timeout (24 hours of inactivity)
    if (isset($_SESSION['last_activity'])) {
        $inactive_time = time() - $_SESSION['last_activity'];
        
        if ($inactive_time > 86400) { // 24 hours
            session_unset();
            session_destroy();
            return false;
        }
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    
    return true;
}

if (!function_exists('get_client_ip')) {
    /**
     * Get Client IP (handles proxies)
     */
    function get_client_ip() {
        if (function_exists('hayya_resolve_request_ip')) {
            return hayya_resolve_request_ip();
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}

// Auto-validate session on every page load
if (session_status() === PHP_SESSION_ACTIVE) {
    if (!validate_session_security()) {
        // Session was invalidated (timeout or hijacking), redirect to home with message
        // Since validate_session_security() only returns false if a trusted session failed,
        // we can safely assume this was a logged-in user being kicked out.
        header('Location: ' . BASE_PATH . '/home?msg=session_expired');
        exit;
    }
}
