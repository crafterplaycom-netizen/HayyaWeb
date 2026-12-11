<?php
/**
 * Smart visitor tracking
 * Counts logical visits, not every page reload or page-to-page navigation.
 */

if (defined('VISITOR_TRACKED')) {
    return;
}
define('VISITOR_TRACKED', true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

const HAYYA_VISIT_COOKIE = 'hayya_visitor_id';
const HAYYA_VISIT_SESSION_MINUTES = 30;
const HAYYA_ONLINE_WINDOW_MINUTES = 5;
const HAYYA_LOG_RETENTION_DAYS = 30;

function ensureVisitorTrackingSchema(PDO $pdo): void {
    static $schemaReady = false;

    if ($schemaReady) {
        return;
    }

    try {
        $columns = $pdo->query("SHOW COLUMNS FROM site_visitors")->fetchAll(PDO::FETCH_COLUMN);
        $columnMap = array_flip($columns);

        if (!isset($columnMap['visitor_token'])) {
            $pdo->exec("ALTER TABLE site_visitors ADD COLUMN visitor_token VARCHAR(64) DEFAULT NULL AFTER ip_address");
        }

        if (!isset($columnMap['session_token'])) {
            $pdo->exec("ALTER TABLE site_visitors ADD COLUMN session_token VARCHAR(64) DEFAULT NULL AFTER visitor_token");
        }

        if (!isset($columnMap['last_seen_at'])) {
            $pdo->exec("ALTER TABLE site_visitors ADD COLUMN last_seen_at DATETIME DEFAULT NULL AFTER created_at");
        }

        if (!isset($columnMap['page_views'])) {
            $pdo->exec("ALTER TABLE site_visitors ADD COLUMN page_views INT NOT NULL DEFAULT 1 AFTER last_seen_at");
        }

        $indexNames = $pdo->query("SHOW INDEX FROM site_visitors")->fetchAll(PDO::FETCH_COLUMN, 2);
        $indexMap = array_flip($indexNames);

        if (!isset($indexMap['idx_site_visitors_last_seen'])) {
            $pdo->exec("ALTER TABLE site_visitors ADD INDEX idx_site_visitors_last_seen (last_seen_at)");
        }

        if (!isset($indexMap['idx_site_visitors_visitor_token'])) {
            $pdo->exec("ALTER TABLE site_visitors ADD INDEX idx_site_visitors_visitor_token (visitor_token)");
        }

        if (!isset($indexMap['idx_site_visitors_session_token'])) {
            $pdo->exec("ALTER TABLE site_visitors ADD INDEX idx_site_visitors_session_token (session_token)");
        }

        if (!isset($indexMap['idx_site_visitors_page_recent'])) {
            $pdo->exec("ALTER TABLE site_visitors ADD INDEX idx_site_visitors_page_recent (page_url(191), created_at)");
        }
    } catch (Throwable $e) {
        error_log('Visitor tracking schema error: ' . $e->getMessage());
    }

    $schemaReady = true;
}

function isTrackableRequest(): bool {
    if (php_sapi_name() === 'cli') {
        return false;
    }

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method !== 'GET') {
        return false;
    }

    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';

    $excludeFragments = [
        '/dashboard/',
        '/login/',
        '/logout',
        '/api',
        '/api-config',
        '/track_visitor',
        '/tmp_',
        '/404.php'
    ];

    foreach ($excludeFragments as $fragment) {
        if (stripos($path, $fragment) !== false) {
            return false;
        }
    }

    $userAgent = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $botSignatures = ['bot', 'spider', 'crawl', 'slurp', 'wget', 'curl', 'python-requests', 'headless'];
    foreach ($botSignatures as $signature) {
        if ($userAgent !== '' && strpos($userAgent, $signature) !== false) {
            return false;
        }
    }

    return true;
}

function normalizeTrackedPage(string $requestUri): string {
    $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
    $query = parse_url($requestUri, PHP_URL_QUERY) ?: '';

    if ($query === '') {
        return $path;
    }

    parse_str($query, $params);

    foreach (array_keys($params) as $key) {
        if (
            stripos($key, 'utm_') === 0 ||
            in_array($key, ['fbclid', 'gclid', 'msclkid', '_ga', '_gl'], true)
        ) {
            unset($params[$key]);
        }
    }

    if (empty($params)) {
        return $path;
    }

    ksort($params);
    return $path . '?' . http_build_query($params);
}

function getOrCreateVisitorToken(): string {
    $token = trim((string)($_COOKIE[HAYYA_VISIT_COOKIE] ?? ''));
    if ($token !== '' && preg_match('/^[a-f0-9]{32,64}$/', $token)) {
        return $token;
    }

    $token = bin2hex(random_bytes(16));
    $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    setcookie(HAYYA_VISIT_COOKIE, $token, [
        'expires' => time() + (86400 * 365),
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    $_COOKIE[HAYYA_VISIT_COOKIE] = $token;
    return $token;
}

function getOrCreateSessionToken(): string {
    $token = trim((string)($_SESSION['hayya_session_token'] ?? ''));
    if ($token !== '' && preg_match('/^[a-f0-9]{32,64}$/', $token)) {
        return $token;
    }

    $token = bin2hex(random_bytes(16));
    $_SESSION['hayya_session_token'] = $token;
    return $token;
}

function getClientIP(): string {
    $ipKeys = [
        'HTTP_CF_CONNECTING_IP',
        'HTTP_TRUE_CLIENT_IP',
        'HTTP_X_REAL_IP',
        'HTTP_X_FORWARDED_FOR',
        'REMOTE_ADDR'
    ];

    foreach ($ipKeys as $key) {
        if (empty($_SERVER[$key])) {
            continue;
        }

        $candidate = trim((string)$_SERVER[$key]);
        if (strpos($candidate, ',') !== false) {
            $candidate = trim(explode(',', $candidate)[0]);
        }

        if (filter_var($candidate, FILTER_VALIDATE_IP)) {
            return $candidate;
        }
    }

    return '0.0.0.0';
}

function resolveVisitorCountryCode(string $ipAddress): ?string {
    $countryCode = strtoupper(trim((string)($_SESSION['visitor_country_code'] ?? '')));
    if (preg_match('/^[A-Z]{2}$/', $countryCode)) {
        return $countryCode;
    }

    if (in_array($ipAddress, ['0.0.0.0', '127.0.0.1', '::1'], true)) {
        return null;
    }

    try {
        $ctx = stream_context_create(['http' => ['timeout' => 2]]);
        $geoInfo = @file_get_contents("http://ip-api.com/json/{$ipAddress}?fields=status,countryCode", false, $ctx);
        if ($geoInfo) {
            $geoData = json_decode($geoInfo, true);
            if (($geoData['status'] ?? '') === 'success') {
                $countryCode = strtoupper(trim((string)($geoData['countryCode'] ?? '')));
                if (preg_match('/^[A-Z]{2}$/', $countryCode)) {
                    $_SESSION['visitor_country_code'] = $countryCode;
                    return $countryCode;
                }
            }
        }
    } catch (Throwable $e) {
        // Ignore geo lookup errors.
    }

    return null;
}

function updateDailyStats(PDO $pdo, string $date): void {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM site_visitors WHERE visit_date = ?");
    $stmt->execute([$date]);
    $totalVisits = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address)))
        FROM site_visitors
        WHERE visit_date = ?
    ");
    $stmt->execute([$date]);
    $uniqueVisitors = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        INSERT INTO visitor_stats (stat_date, total_visits, unique_visitors)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            total_visits = VALUES(total_visits),
            unique_visitors = VALUES(unique_visitors)
    ");
    $stmt->execute([$date, $totalVisits, $uniqueVisitors]);
}

function trackVisitor(PDO $pdo): void {
    if (!isTrackableRequest()) {
        return;
    }

    try {
        $tableExists = $pdo->query("SHOW TABLES LIKE 'site_visitors'")->rowCount() > 0;
        if (!$tableExists) {
            return;
        }

        ensureVisitorTrackingSchema($pdo);

        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $pageUrl = normalizeTrackedPage($requestUri);
        $ipAddress = getClientIP();
        $userAgent = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $referrer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
        $today = gmdate('Y-m-d');
        $currentTime = gmdate('H:i:s');
        $visitorToken = getOrCreateVisitorToken();
        $sessionToken = getOrCreateSessionToken();
        $countryCode = resolveVisitorCountryCode($ipAddress);

        $cleanupDate = $_SESSION['hayya_last_cleanup_date'] ?? '';
        if ($cleanupDate !== $today) {
            $stmt = $pdo->prepare("DELETE FROM site_visitors WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? DAY)");
            $stmt->execute([HAYYA_LOG_RETENTION_DAYS]);
            $_SESSION['hayya_last_cleanup_date'] = $today;
        }

        $dedupeStmt = $pdo->prepare("
            SELECT id
            FROM site_visitors
            WHERE last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? MINUTE)
              AND (
                    visitor_token = ?
                 OR session_token = ?
                 OR (ip_address = ? AND user_agent = ?)
              )
            ORDER BY last_seen_at DESC, id DESC
            LIMIT 1
        ");
        $dedupeStmt->execute([
            HAYYA_VISIT_SESSION_MINUTES,
            $visitorToken,
            $sessionToken,
            $ipAddress,
            $userAgent
        ]);
        $existingVisitId = $dedupeStmt->fetchColumn();

        if ($existingVisitId) {
            $updateStmt = $pdo->prepare("
                UPDATE site_visitors
                SET visitor_token = ?,
                    session_token = ?,
                    country_code = COALESCE(?, country_code),
                    referrer = CASE WHEN ? <> '' THEN ? ELSE referrer END,
                    last_seen_at = UTC_TIMESTAMP(),
                    page_views = page_views + 1
                WHERE id = ?
            ");
            $updateStmt->execute([
                $visitorToken,
                $sessionToken,
                $countryCode,
                $referrer,
                $referrer,
                $existingVisitId
            ]);
            return;
        }

        $insertStmt = $pdo->prepare("
            INSERT INTO site_visitors (
                ip_address,
                visitor_token,
                session_token,
                country_code,
                user_agent,
                page_url,
                referrer,
                visit_date,
                visit_time,
                last_seen_at,
                page_views
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), 1)
        ");
        $insertStmt->execute([
            $ipAddress,
            $visitorToken,
            $sessionToken,
            $countryCode,
            $userAgent,
            $pageUrl,
            $referrer,
            $today,
            $currentTime
        ]);

        updateDailyStats($pdo, $today);
    } catch (Throwable $e) {
        error_log('Visitor tracking error: ' . $e->getMessage());
    }
}

if (isset($pdo)) {
    trackVisitor($pdo);
}
?>
