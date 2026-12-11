<?php
function hayya_is_https_request(): bool
{
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    if ($https !== '' && $https !== 'off') {
        return true;
    }

    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($forwardedProto === 'https') {
        return true;
    }

    $requestScheme = strtolower((string) ($_SERVER['REQUEST_SCHEME'] ?? ''));
    if ($requestScheme === 'https') {
        return true;
    }

    return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function hayya_normalize_request_value($candidate): ?string
{
    $candidate = trim((string) $candidate);
    if ($candidate === '') {
        return null;
    }

    if (stripos($candidate, 'for=') === 0) {
        $candidate = preg_replace('/^for=/i', '', $candidate);
    }

    if (strpos($candidate, ';') !== false) {
        $candidate = strstr($candidate, ';', true);
    }

    $candidate = trim($candidate, " \t\n\r\0\x0B\"'");

    if (strpos($candidate, ',') !== false) {
        foreach (explode(',', $candidate) as $part) {
            $normalized = hayya_normalize_request_value($part);
            if ($normalized !== null) {
                return $normalized;
            }
        }
        return null;
    }

    if (preg_match('/^\d+\.\d+\.\d+\.\d+:\d+$/', $candidate)) {
        $candidate = preg_replace('/:\d+$/', '', $candidate);
    }

    if (str_starts_with($candidate, '[') && str_contains($candidate, ']')) {
        $candidate = substr($candidate, 1, strpos($candidate, ']') - 1);
    }

    return $candidate === '' ? null : $candidate;
}

function hayya_resolve_request_ip(): string
{
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? null,
        $_SERVER['HTTP_TRUE_CLIENT_IP'] ?? null,
        $_SERVER['HTTP_X_REAL_IP'] ?? null,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
        $_SERVER['HTTP_CLIENT_IP'] ?? null,
    ];

    foreach ($candidates as $candidate) {
        $normalized = hayya_normalize_request_value($candidate);
        if ($normalized !== null && filter_var($normalized, FILTER_VALIDATE_IP)) {
            return $normalized;
        }
    }

    return '0.0.0.0';
}

// Secure session settings (Only if headers not sent)
if (!headers_sent()) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Lax');

    if (hayya_is_https_request()) {
        ini_set('session.cookie_secure', '1');
    }

    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
}

// Security Headers (Only if headers not sent)
if (!headers_sent()) {
    header("X-Frame-Options: SAMEORIGIN");
    header("X-Content-Type-Options: nosniff");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
}

/**
 * Generate CSRF Token
 */
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Reversible ID Obfuscation (for more complex URLs)
 */
function encrypt_match_id($id) {
    if (!is_numeric($id)) return $id;
    return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($id . "mx" . ($id * 31)));
}

function decrypt_match_id($hash) {
    if (!$hash) return null;
    if (is_numeric($hash)) return (int)$hash; 
    
    $hash = str_replace(['-', '_'], ['+', '/'], $hash);
    $remainder = strlen($hash) % 4;
    if ($remainder) $hash .= str_repeat('=', 4 - $remainder);
    
    $decoded = base64_decode($hash);
    if (!$decoded) return null;
    $parts = explode("mx", $decoded);
    return !empty($parts[0]) && is_numeric($parts[0]) ? (int)$parts[0] : null;
}

/**
 * Reversible News ID Obfuscation
 */
function encrypt_news_id($id) {
    if (!is_numeric($id)) return $id;
    return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($id . "nx" . ($id * 27)));
}

function decrypt_news_id($hash) {
    if (!$hash) return null;
    if (is_numeric($hash)) return (int)$hash; 
    
    $hash = str_replace(['-', '_'], ['+', '/'], $hash);
    $remainder = strlen($hash) % 4;
    if ($remainder) $hash .= str_repeat('=', 4 - $remainder);
    
    $decoded = base64_decode($hash);
    if (!$decoded) return null;
    $parts = explode("nx", $decoded);
    return !empty($parts[0]) && is_numeric($parts[0]) ? (int)$parts[0] : null;
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token($token) {
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * PHP Slugification Helper (Sync with JS generateMatchSlug/generateNewsSlug)
 */
function generate_slug($text) {
    if (!$text) return '';
    
    $map = [
        'أ' => 'a', 'إ' => 'i', 'آ' => 'a', 'ا' => 'a', 'ب' => 'b', 'ت' => 't', 'ث' => 'th', 'ج' => 'j', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'dh', 'ر' => 'r', 'ز' => 'z', 'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'd', 'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f', 'ق' => 'q', 'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'ه' => 'h', 'و' => 'w', 'ي' => 'y', 'ة' => 't', 'ى' => 'a', 'ئ' => 'e', 'ؤ' => 'o', 'ء' => 'e'
    ];
    $processed = strtr($text, $map);
    
    $processed = strtolower($processed);
    $processed = preg_replace('/\s+/', '-', $processed);
    $processed = preg_replace('/[^\w\-]+/', '', $processed);
    $processed = preg_replace('/\-+/', '-', $processed);
    return trim($processed, '-');
}

// Define Base Path for URLs
$is_localhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1']);
define('BASE_PATH', $is_localhost ? '/HayyaWeb' : '');

// Get the current page filename
$current_page = basename($_SERVER['PHP_SELF']);

// Database connection
require_once __DIR__ . '/db.php';

// Track visitor
@include_once __DIR__ . '/track_visitor.php';

// Session Security (Anti-Hijacking)
require_once __DIR__ . '/session_security.php';

// Default settings
$site_logo = 'assets/images/logo-font.png'; 
$site_favicon = 'assets/images/logo-font.png'; 
$app_name = 'هيا شوت';
$maintenance_mode = 'off';

// Fetch dynamic settings from database
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM api_settings WHERE setting_key IN (
            'site_logo', 'site_favicon', 'app_name_ar', 'maintenance_mode', 'site_version',
            'social_tiktok', 'social_instagram', 'social_facebook', 'social_whatsapp', 'social_gmail',
            'api_key', 'api_url'
        )");
        $id_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (isset($id_settings['site_logo'])) $site_logo = 'assets/images/' . $id_settings['site_logo'];
        if (isset($id_settings['site_favicon'])) $site_favicon = 'assets/images/' . $id_settings['site_favicon'];
        if (isset($id_settings['app_name_ar'])) $app_name = $id_settings['app_name_ar'];
        if (isset($id_settings['maintenance_mode'])) $maintenance_mode = $id_settings['maintenance_mode'];
        $site_version = $id_settings['site_version'] ?? '1.0.0';
        $api_key = $id_settings['api_key'] ?? '';
        $api_url = $id_settings['api_url'] ?? '';
        
        // Social Media Links
        $social_links = [
            'tiktok' => $id_settings['social_tiktok'] ?? '',
            'instagram' => $id_settings['social_instagram'] ?? '',
            'facebook' => $id_settings['social_facebook'] ?? '',
            'whatsapp' => $id_settings['social_whatsapp'] ?? '',
            'gmail' => $id_settings['social_gmail'] ?? ''
        ];
    } catch (Exception $e) {}
}

// Maintenance Mode Logic
$is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$is_login_page = (strpos($current_page, 'login') !== false);

if ($maintenance_mode === 'on' && !$is_admin && !$is_login_page && $current_page !== 'maintenance.php') {
    include 'maintenance.php';
    exit;
}
