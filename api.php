<?php
/**
 * API Proxy - Hides API_KEY and API_ENDPOINT from browser source code.
 * All frontend JS files call this proxy instead of the external API directly.
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once 'db.php';

function normalizeProxyValue($candidate) {
    $candidate = trim((string)$candidate);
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
            $normalized = normalizeProxyValue($part);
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

function resolveProxyClientIp() {
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? null,
        $_SERVER['HTTP_TRUE_CLIENT_IP'] ?? null,
        $_SERVER['HTTP_X_CLIENT_IP'] ?? null,
        $_SERVER['HTTP_CLIENT_IP'] ?? null,
        $_SERVER['HTTP_FASTLY_CLIENT_IP'] ?? null,
        $_SERVER['HTTP_X_CLUSTER_CLIENT_IP'] ?? null,
        $_SERVER['HTTP_FORWARDED'] ?? null,
        $_SERVER['HTTP_X_REAL_IP'] ?? null,
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
        $_SERVER['REMOTE_ADDR'] ?? null
    ];

    foreach ($candidates as $candidate) {
        $normalized = normalizeProxyValue($candidate);
        if ($normalized !== null && filter_var($normalized, FILTER_VALIDATE_IP)) {
            return $normalized;
        }
    }

    return null;
}

function resolveProxyCountryCode() {
    $candidates = [
        $_GET['country_code'] ?? null,
        $_GET['country'] ?? null,
        $_SERVER['HTTP_CF_IPCOUNTRY'] ?? null,
        $_SERVER['HTTP_CLOUDFRONT_VIEWER_COUNTRY'] ?? null,
        $_SERVER['HTTP_X_COUNTRY_CODE'] ?? null,
        $_SERVER['HTTP_COUNTRY_CODE'] ?? null,
        $_SERVER['HTTP_X_VIEWER_COUNTRY'] ?? null,
        $_SERVER['HTTP_X_APPENGINE_COUNTRY'] ?? null,
        $_SERVER['HTTP_X_GEO_COUNTRY'] ?? null,
        $_SERVER['GEOIP_COUNTRY_CODE'] ?? null
    ];

    foreach ($candidates as $candidate) {
        $candidate = strtoupper(trim((string)$candidate));
        if (preg_match('/^[A-Z]{2}$/', $candidate)) {
            return $candidate;
        }
    }

    return null;
}

function resolveProxyTimezone() {
    $candidates = [
        $_GET['timezone'] ?? null,
        $_GET['tz'] ?? null,
        $_SERVER['HTTP_X_TIMEZONE'] ?? null,
        $_SERVER['HTTP_TIMEZONE'] ?? null,
        $_COOKIE['user_timezone_zone'] ?? null
    ];

    foreach ($candidates as $candidate) {
        $candidate = trim((string)$candidate);
        if ($candidate === '') {
            continue;
        }

        try {
            return (new DateTimeZone($candidate))->getName();
        } catch (Exception $e) {
            continue;
        }
    }

    return null;
}

function buildProxyUpstreamRequest($baseUrl, $queryString) {
    $parsed = parse_url($baseUrl);
    $host = strtolower((string)($parsed['host'] ?? ''));
    $path = (string)($parsed['path'] ?? '/');
    $currentHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $isLocalRuntime = $currentHost === 'localhost' || $currentHost === '127.0.0.1' || str_starts_with($currentHost, 'localhost:') || str_starts_with($currentHost, '127.0.0.1:');

    $internalHosts = [
        'api.hayachoout.space',
        'dashboard.hayachoout.space',
        'hayachoout.space',
        'www.hayachoout.space',
        '204.168.181.228',
        '127.0.0.1',
        'localhost'
    ];

    // On localhost/XAMPP, avoid the production loopback optimization.
    // It rewrites external API hosts to 127.0.0.1 with a virtual Host header,
    // which only works on the production server that actually serves those hosts.
    if ($isLocalRuntime) {
        return [$baseUrl . '?' . $queryString, []];
    }

    if (!in_array($host, $internalHosts, true)) {
        return [$baseUrl . '?' . $queryString, []];
    }

    $internalPath = ($path !== '' && $path !== '/') ? $path : '/get.php';
    $virtualHost = $host !== '' ? $host : 'api.hayachoout.space';

    return [
        'http://127.0.0.1' . $internalPath . '?' . $queryString,
        [
            'Host: ' . $virtualHost,
            'X-Forwarded-Proto: https',
            'X-Forwarded-Host: ' . $virtualHost,
            'X-Internal-Proxy: hayyaweb'
        ]
    ];
}

function parseProxyStatusCode($headers) {
    if (!is_array($headers) || empty($headers[0])) {
        return 0;
    }

    if (preg_match('#HTTP/\S+\s+(\d{3})#', $headers[0], $matches)) {
        return (int)$matches[1];
    }

    return 0;
}

function shouldRetryProxyRequest($statusCode, $errorMessage) {
    if ($errorMessage !== '') {
        return true;
    }

    return in_array((int)$statusCode, [0, 429, 502, 503, 504], true);
}

function fetchProxyResponse($url, $headerLines) {
    $attempts = 2;
    $lastBody = false;
    $lastStatusCode = 0;
    $lastError = '';

    for ($attempt = 1; $attempt <= $attempts; $attempt++) {
        $body = false;
        $statusCode = 0;
        $errorMessage = '';

        if (function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_HTTPHEADER => $headerLines,
                CURLOPT_ENCODING => '',
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
            ]);

            if (stripos($url, 'https://') === 0) {
                curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
            }

            $body = curl_exec($curl);
            $statusCode = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            if ($body === false) {
                $errorMessage = curl_error($curl);
            }
            curl_close($curl);
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => 20,
                    'ignore_errors' => true,
                    'header' => implode("\r\n", $headerLines) . "\r\n"
                ]
            ]);

            $body = @file_get_contents($url, false, $context);
            $statusCode = parseProxyStatusCode($http_response_header ?? []);
            if ($body === false) {
                $errorMessage = 'stream_request_failed';
            }
        }

        $lastBody = $body;
        $lastStatusCode = $statusCode;
        $lastError = $errorMessage;

        if ($body !== false && ($statusCode < 500 || $statusCode === 0)) {
            break;
        }

        if ($attempt < $attempts && shouldRetryProxyRequest($statusCode, $errorMessage)) {
            usleep(200000 * $attempt);
            continue;
        }

        break;
    }

    return [$lastBody, $lastStatusCode, $lastError];
}

// --- Load API settings from DB ---
$api_key = '';
$api_url = '';

if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM api_settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $api_key = $settings['api_key'] ?? '';
        $api_url = $settings['api_url'] ?? '';
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
        exit;
    }
}

if (empty($api_key) || empty($api_url)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'API not configured']);
    exit;
}

// --- Whitelist allowed actions ---
$allowed_actions = [
    'matches',
    'match',
    'leagues',
    'leagues_standings',
    'news',
    'news_details'
];

$action = $_GET['action'] ?? '';

if (empty($action) || !in_array($action, $allowed_actions)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing action']);
    exit;
}

// --- Build the real API URL ---
$params = [];
$params['action'] = $action;
$params['api_key'] = $api_key;
$viewer_timezone = resolveProxyTimezone();
$viewer_country = resolveProxyCountryCode();

if ($viewer_timezone !== null) {
    $params['timezone'] = $viewer_timezone;
}

if ($viewer_country !== null) {
    $params['country_code'] = $viewer_country;
}

// Forward allowed query parameters
$forwarded_params = ['date', 'id', 'limit', 'include_standings', 'include_statistics', 'include_news', 'include_previous_meetings'];
foreach ($forwarded_params as $p) {
    if (isset($_GET[$p])) {
        $params[$p] = $_GET[$p];
    }
}

$query_string = http_build_query($params);
[$full_url, $internal_header_lines] = buildProxyUpstreamRequest($api_url, $query_string);

// Get the current domain to send as Referer and Origin
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$referer = "$scheme://$host/";
$origin = "$scheme://$host";
$viewer_ip = resolveProxyClientIp();

$header_lines = [
    "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
    "Referer: $referer",
    "Origin: $origin",
    "Accept: application/json, text/plain, */*",
    "Accept-Language: en-US,en;q=0.9,ar;q=0.8",
    "Connection: close"
];

if ($viewer_timezone !== null) {
    $header_lines[] = "X-Timezone: $viewer_timezone";
    $header_lines[] = "Timezone: $viewer_timezone";
}

if ($viewer_country !== null) {
    $header_lines[] = "X-Country-Code: $viewer_country";
    $header_lines[] = "Country-Code: $viewer_country";
    $header_lines[] = "CF-IPCountry: $viewer_country";
    $header_lines[] = "CloudFront-Viewer-Country: $viewer_country";
}

if ($viewer_ip !== null) {
    $header_lines[] = "X-Forwarded-For: $viewer_ip";
    $header_lines[] = "X-Real-IP: $viewer_ip";
    $header_lines[] = "CF-Connecting-IP: $viewer_ip";
}

$header_lines = array_merge($header_lines, $internal_header_lines);
[$response, $upstream_status, $upstream_error] = fetchProxyResponse($full_url, $header_lines);

if ($response === false) {
    http_response_code(502);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to reach API server',
        'upstream_status' => $upstream_status
    ]);
    exit;
}

if ($upstream_status >= 400) {
    http_response_code($upstream_status);
}

// --- Return the response as-is ---
echo $response;
