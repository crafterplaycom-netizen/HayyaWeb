<?php
require_once 'init.php';

function normalize_match_request_value($candidate) {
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
            $normalized = normalize_match_request_value($part);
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

function resolve_match_request_ip() {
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
        $normalized = normalize_match_request_value($candidate);
        if ($normalized !== null && filter_var($normalized, FILTER_VALIDATE_IP)) {
            return $normalized;
        }
    }

    return null;
}

function resolve_match_country_code() {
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

function resolve_match_timezone() {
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

function resolve_match_slug_from_request() {
    $candidates = [];

    if (isset($_GET['slug'])) {
        $candidates[] = trim((string)$_GET['slug']);
    }

    $request_uri = $_SERVER['REQUEST_URI'] ?? '';
    if ($request_uri !== '') {
        $request_path = trim((string)parse_url($request_uri, PHP_URL_PATH), '/');
        if ($request_path !== '') {
            $segments = explode('/', $request_path);
            $last_segment = end($segments);
            if ($last_segment !== false && $last_segment !== '') {
                $candidates[] = trim((string)$last_segment);
            }
        }
    }

    foreach ($candidates as $candidate) {
        if ($candidate === '' || $candidate === 'live-') {
            continue;
        }

        if (preg_match('/^live-[a-z0-9\-]+-vs-[a-z0-9\-]+-\d{2}-\d{2}-\d{4}$/', $candidate)) {
            return $candidate;
        }
    }

    return null;
}

function build_match_api_context($timezone = null, $countryCode = null) {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $headers = [
        "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
        "Accept: application/json, text/plain, */*",
        "Accept-Language: en-US,en;q=0.9,ar;q=0.8",
        "Referer: {$scheme}://{$host}/",
        "Origin: {$scheme}://{$host}",
        "Connection: close"
    ];

    if ($timezone !== null) {
        $headers[] = "X-Timezone: {$timezone}";
        $headers[] = "Timezone: {$timezone}";
    }

    if ($countryCode !== null) {
        $headers[] = "X-Country-Code: {$countryCode}";
        $headers[] = "Country-Code: {$countryCode}";
        $headers[] = "CF-IPCountry: {$countryCode}";
        $headers[] = "CloudFront-Viewer-Country: {$countryCode}";
    }

    $client_ip = resolve_match_request_ip();
    if ($client_ip !== null) {
        $headers[] = "X-Forwarded-For: {$client_ip}";
        $headers[] = "X-Real-IP: {$client_ip}";
        $headers[] = "CF-Connecting-IP: {$client_ip}";
    }

    return stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 15,
            'ignore_errors' => true,
            'header' => implode("\r\n", $headers) . "\r\n"
        ]
    ]);
}

// Validate and sanitize match_id parameter
$match_id = null;
$match_slug = resolve_match_slug_from_request();

if (!$match_slug && isset($_GET['id'])) {
    $match_id = decrypt_match_id($_GET['id']);
}

// Redirect if neither id nor slug is provided
if (!$match_id && !$match_slug) {
    header('Location: home');
    exit;
}
// SEO Metadata Defaults
$seo_title = "تفاصيل المباراة - " . ($app_name ?? 'هيا شوت');
$seo_desc = "تفاصيل المباراة، التشكيلة، الأحداث، والترتيب على موقع " . ($app_name ?? 'هيا شوت') . ".";

if ($match_slug || $match_id) {
    $target_match = null;
    $date_for_api = date('Y-m-d');
    $preferred_timezone = resolve_match_timezone();
    $preferred_country = resolve_match_country_code();

    // 1. Try to get match data
    if ($match_slug && preg_match('/^live-(.+)-vs-(.+)-(\d{2})-(\d{2})-(\d{4})$/', $match_slug, $matches)) {
        $date_for_api = "{$matches[5]}-{$matches[4]}-{$matches[3]}";
    }

    // 2. Fetch from API to get real names
    if (!empty($api_url) && !empty($api_key)) {
        $api_params = [
            'action' => 'matches',
            'api_key' => $api_key,
            'date' => $date_for_api
        ];
        if ($preferred_timezone !== null) {
            $api_params['timezone'] = $preferred_timezone;
        }
        if ($preferred_country !== null) {
            $api_params['country_code'] = $preferred_country;
        }

        $api_call_url = $api_url . '?' . http_build_query($api_params);
        $response = @file_get_contents($api_call_url, false, build_match_api_context($preferred_timezone, $preferred_country));
        if ($response) {
            $data = json_decode($response, true);
            if (!empty($data['data'])) {
                foreach ($data['data'] as $m) {
                    $m_id = $m['match_id'] ?? $m['id'];
                    // Logic to check if this is our match
                    if ($match_id && $m_id == $match_id) {
                        $target_match = $m;
                        break;
                    } else if ($match_slug) {
                        // Generate slug for this match to compare (minimal sync with JS logic)
                        $h = $m['localTeamName'] ?? $m['home_team'] ?? $m['home_team_en'] ?? '';
                        $a = $m['visitorTeamName'] ?? $m['away_team'] ?? $m['away_team_en'] ?? '';
                        $d = $m['match_date'] ?? $date_for_api;
                        $s = "live-" . generate_slug($h) . "-vs-" . generate_slug($a);
                        if ($d) {
                            $d_parts = explode('-', $d);
                            if (count($d_parts) == 3) {
                                $s .= "-" . ($d_parts[0] . "-" . $d_parts[1] . "-" . $d_parts[2] == $d ? "{$d_parts[2]}-{$d_parts[1]}-{$d_parts[0]}" : $d);
                            }
                        }
                        if ($s === $match_slug) {
                            $target_match = $m;
                            break;
                        }
                    }
                }
            }
        }
    }

    if ($target_match) {
        $home = $target_match['home_team_ar'] ?? $target_match['localTeamNameAr'] ?? $target_match['home_name_ar'] ?? $target_match['home_team'] ?? $target_match['localTeamName'] ?? 'فريق';
        $away = $target_match['away_team_ar'] ?? $target_match['visitorTeamNameAr'] ?? $target_match['away_name_ar'] ?? $target_match['away_team'] ?? $target_match['visitorTeamName'] ?? 'فريق';
        $m_date = '';
        if (isset($target_match['match_date'])) {
             $p = explode('-', $target_match['match_date']);
             if (count($p) == 3) $m_date = "{$p[2]}-{$p[1]}-{$p[0]}";
        }
        if (!$m_date && isset($date_for_api)) {
             $p = explode('-', $date_for_api);
             if (count($p) == 3) $m_date = "{$p[2]}-{$p[1]}-{$p[0]}";
        }

        $seo_title = "مشاهدة مباراة " . $home . " ضد " . $away . " بث مباشر اليوم " . $m_date . " - " . ($app_name ?? 'هيا شوت');
        $seo_desc = "شاهد مباراة " . $home . " ضد " . $away . " بث مباشر اليوم " . $m_date . " بتوقيت المغرب، تعرف على التشكيلة المتوقعة والقنوات الناقلة على " . ($app_name ?? 'هيا شوت') . ".";

        // Structured Data (Schema.org)
        $schema_data = [
            "@context" => "https://schema.org",
            "@type" => "SportsEvent",
            "name" => "{$home} ضد {$away}",
            "startDate" => ($target_match['match_date'] ?? date('Y-m-d')) . "T" . ($target_match['match_time'] ?? "00:00"),
            "sport" => "Soccer",
            "competitor" => [
                ["@type" => "SportsTeam", "name" => $home],
                ["@type" => "SportsTeam", "name" => $away]
            ],
            "location" => [
                "@type" => "Place",
                "name" => $target_match['venue_name'] ?? "ملعب المباراة"
            ]
        ];
        $json_schema = json_encode($schema_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title id="dynamic-title"><?php echo htmlspecialchars($seo_title); ?></title>
    <meta name="description" id="dynamic-desc" content="<?php echo htmlspecialchars($seo_desc); ?>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&family=Cairo:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/header.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/footer.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/match-details.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/lineup.css?v=<?php echo $site_version; ?>">
    <script>
        window.MATCH_ID = "<?php echo $match_id; ?>";
        window.MATCH_SLUG = "<?php echo $match_slug; ?>";
    </script>
    <meta name="csrf-token" content="<?php echo get_csrf_token(); ?>">
    <?php if (isset($json_schema)): ?>
    <script type="application/ld+json">
    <?php echo $json_schema; ?>
    </script>
    <?php endif; ?>
    
    <!-- Favicon -->
    <?php if (isset($site_favicon)): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <?php endif; ?>
</head>

<body>

    <?php include 'header.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">

            <!-- Match Hero Section -->
            <div class="match-hero" id="match-hero">
                <div class="loading-state">
                    <div class="spinner"></div>
                    <p>جاري تحميل تفاصيل المباراة...</p>
                </div>
            </div>

            <!-- Match Grid Layout -->
            <div class="match-layout-grid">

                <!-- Sidebar (Details) -->
                <aside class="match-sidebar">
                    <!-- Match Details Widget -->
                    <div class="widget details-widget">
                        <h3>تفاصيل</h3>
                        <ul class="details-list" id="match-info-list">
                            <li class="loading-item"></li>
                            <li class="loading-item"></li>
                            <li class="loading-item"></li>
                        </ul>
                    </div>
                    <div id="sidebar-chat-anchor"></div>
                    <!-- Latest News Widget -->
                    <div id="latest-news-widget-container"></div>
                    <!-- Advertisement -->
                    <div class="ads-widget" style="margin-top: 1.5rem;">
                        <div class="sidebar-ad-container">
                            <!-- الإعلان يظهر هنا -->
                        </div>
                    </div>
                </aside>

                <!-- Main Content (Tabs) -->
                <div class="match-center-column">
                    <div class="tabs-container">
                        <div class="match-tabs">
                            <button class="tab-btn active" data-tab="summary">التفاصيل</button>
                            <button class="tab-btn" data-tab="standings">ترتيب</button>
                            <button class="tab-btn" data-tab="live">بث مباشر</button>
                            <button class="tab-btn" data-tab="stats">الإحصائيات</button>
                            <button class="tab-btn" data-tab="events">الأحداث</button>
                            <button class="tab-btn" data-tab="lineup">التشكيلة</button>
                            <button class="tab-btn" data-tab="chat">الدردشة</button>
                        </div>
                    </div>

                    <div class="tab-content">
                        <!-- Standings Tab -->
                        <div id="standings" class="tab-pane">
                            <div class="section-card">
                                <h3 id="standings-header">
                                    <svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg" width="22" height="22" style="vertical-align: middle; margin-left: 8px;">
                                        <path fill-rule="evenodd" clip-rule="evenodd" d="M12 3.03449C11.9419 3.13513 11.8772 3.25103 11.801 3.38769L11.7027 3.56405C11.6958 3.5765 11.6884 3.59009 11.6804 3.60466C11.6019 3.74827 11.4718 3.9861 11.255 4.15071C11.0336 4.31877 10.7673 4.37659 10.6116 4.4104C10.596 4.41379 10.5815 4.41693 10.5683 4.41992L10.3774 4.46312C10.2022 4.50275 10.0595 4.53509 9.9375 4.56575C10.0169 4.66345 10.1199 4.78474 10.254 4.94154L10.3842 5.09372C10.3934 5.10452 10.4035 5.11609 10.4141 5.1284C10.5221 5.25273 10.6963 5.45346 10.7769 5.71261C10.8566 5.96869 10.8291 6.23243 10.8118 6.39882C10.81 6.41542 10.8084 6.43105 10.807 6.4456L10.7873 6.64866C10.7691 6.83692 10.7549 6.98718 10.7455 7.10937C10.8497 7.06347 10.9682 7.00894 11.109 6.9441L11.2878 6.8618C11.3001 6.85613 11.3136 6.84977 11.3281 6.8429C11.4716 6.77522 11.7213 6.65745 12 6.65745C12.2787 6.65745 12.5284 6.77522 12.6719 6.8429C12.6864 6.84977 12.6999 6.85613 12.7122 6.8618L12.891 6.9441C13.0318 7.00894 13.1503 7.06347 13.2546 7.10937C13.2451 6.98718 13.2309 6.83692 13.2127 6.64866L13.193 6.4456C13.1916 6.43105 13.19 6.41542 13.1882 6.39882C13.1709 6.23243 13.1434 5.96869 13.2231 5.71261C13.3037 5.45346 13.4779 5.25273 13.5859 5.1284C13.5966 5.11609 13.6066 5.10452 13.6158 5.09372L13.746 4.94153C13.8801 4.78474 13.9831 4.66345 14.0625 4.56575C13.9405 4.53509 13.7978 4.50275 13.6226 4.46312L13.4317 4.41992C13.4185 4.41693 13.404 4.41379 13.3884 4.4104C13.2327 4.37659 12.9664 4.31877 12.745 4.15071C12.5282 3.9861 12.3981 3.74827 12.3196 3.60466C12.3116 3.59009 12.3042 3.5765 12.2973 3.56405L12.199 3.38769C12.1228 3.25103 12.0581 3.13513 12 3.03449ZM11.0135 1.79963C11.1857 1.57481 11.4983 1.25 12 1.25C12.5017 1.25 12.8143 1.57481 12.9865 1.79963C13.1508 2.01421 13.3163 2.31124 13.486 2.61576C13.4937 2.62961 13.5014 2.64347 13.5091 2.65734L13.6075 2.83369C13.6303 2.87459 13.6482 2.90677 13.6639 2.93429C13.6912 2.94071 13.723 2.94792 13.7627 2.95691L13.9537 3.0001C13.9693 3.00364 13.9849 3.00717 14.0006 3.0107C14.3284 3.08478 14.6542 3.15839 14.9042 3.25695C15.1804 3.36577 15.5547 3.5777 15.6989 4.04161C15.8407 4.49734 15.6618 4.88336 15.5056 5.13146C15.3611 5.36108 15.1414 5.61786 14.9165 5.88075C14.9063 5.89263 14.8962 5.90452 14.886 5.91642L14.7558 6.06861C14.7213 6.10894 14.6954 6.13935 14.6735 6.16566C14.6764 6.202 14.6805 6.24433 14.686 6.30093L14.7057 6.50398C14.7072 6.51947 14.7087 6.53494 14.7102 6.55039C14.7444 6.90232 14.7774 7.24242 14.7653 7.51447C14.7526 7.79972 14.6841 8.23152 14.2969 8.52544C13.8975 8.82864 13.4564 8.76256 13.1767 8.68241C12.919 8.60856 12.6144 8.46823 12.3077 8.3269C12.293 8.32014 12.2783 8.31337 12.2636 8.30661L12.0849 8.22431C12.0514 8.20891 12.024 8.19626 12 8.18542C11.9761 8.19626 11.9486 8.20891 11.9151 8.22431L11.7364 8.30661C11.7217 8.31337 11.707 8.32014 11.6923 8.3269C11.3856 8.46823 11.0811 8.60856 10.8233 8.68241C10.5436 8.76256 10.1025 8.82864 9.70306 8.52544C9.3159 8.23153 9.24744 7.79972 9.23473 7.51447C9.22261 7.24242 9.25564 6.90232 9.28982 6.55039C9.29132 6.53494 9.29282 6.51947 9.29432 6.50398L9.314 6.30093C9.31948 6.24433 9.32356 6.202 9.32655 6.16567C9.30466 6.13935 9.27867 6.10894 9.24418 6.06861L9.11403 5.91642C9.10385 5.90452 9.09368 5.89262 9.08351 5.88074C8.8586 5.61786 8.63891 5.36108 8.49436 5.13146C8.33818 4.88336 8.15934 4.49734 8.30106 4.04161C8.44532 3.5777 8.81962 3.36577 9.09577 3.25695C9.34585 3.1584 9.67164 3.08478 9.99945 3.0107C10.0151 3.00717 10.0307 3.00364 10.0464 3.0001L10.2373 2.95691C10.277 2.94792 10.3088 2.94071 10.3361 2.9343C10.3518 2.90677 10.3698 2.87459 10.3926 2.83369L10.4909 2.65734C10.4986 2.64347 10.5063 2.62961 10.514 2.61576C10.6837 2.31124 10.8492 2.01421 11.0135 1.79963ZM10.9506 9.25H13.0494C13.7142 9.24996 14.2871 9.24993 14.7458 9.31161C15.2375 9.3777 15.7087 9.52676 16.091 9.90901C16.4732 10.2913 16.6223 10.7625 16.6884 11.2542C16.7501 11.7129 16.75 12.2858 16.75 12.9506L16.75 15.4174C16.9136 15.3678 17.0827 15.3347 17.2542 15.3116C17.7129 15.2499 18.2858 15.25 18.9506 15.25H19.0494C19.7142 15.25 20.2871 15.2499 20.7458 15.3116C21.2375 15.3777 21.7087 15.5268 22.091 15.909C22.4732 16.2913 22.6223 16.7625 22.6884 17.2542C22.7501 17.7129 22.75 18.2858 22.75 18.9506V22C22.75 22.4142 22.4142 22.75 22 22.75C21.5858 22.75 21.25 22.4142 21.25 22V19C21.25 18.2717 21.2484 17.8009 21.2018 17.454C21.158 17.1287 21.0874 17.0268 21.0303 16.9697C20.9732 16.9126 20.8713 16.842 20.546 16.7982C20.1991 16.7516 19.7283 16.75 19 16.75C18.2717 16.75 17.8009 16.7516 17.454 16.7982C17.1287 16.842 17.0268 16.9126 16.9697 16.9697C16.9126 17.0268 16.842 17.1287 16.7982 17.454C16.7516 17.8009 16.75 18.2717 16.75 19V22C16.75 22.4142 16.4142 22.75 16 22.75C15.5858 22.75 15.25 22.4142 15.25 22L15.25 18.9506C15.25 18.9179 15.25 18.8854 15.25 18.8531V13C15.25 12.2717 15.2484 11.8009 15.2018 11.454C15.158 11.1287 15.0874 11.0268 15.0303 10.9697C14.9732 10.9126 14.8713 10.842 14.546 10.7982C14.1991 10.7516 13.7283 10.75 13 10.75H11C10.2717 10.75 9.80091 10.7516 9.45403 10.7982C9.12873 10.842 9.02677 10.9126 8.96967 10.9697C8.91258 11.0268 8.84197 11.1287 8.79823 11.454C8.7516 11.8009 8.75 12.2717 8.75 13V21.8531C8.75001 21.8854 8.75001 21.9179 8.75001 21.9506L8.75 22C8.75 22.4142 8.41422 22.75 8 22.75C7.58579 22.75 7.25 22.4142 7.25 22C7.25 21.2717 7.24841 20.8009 7.20177 20.454C7.15804 20.1287 7.08743 20.0268 7.03033 19.9697C6.97324 19.9126 6.87128 19.842 6.54598 19.7982C6.1991 19.7516 5.72831 19.75 5 19.75C4.27169 19.75 3.80091 19.7516 3.45403 19.7982C3.12873 19.842 3.02677 19.9126 2.96967 19.9697C2.91258 20.0268 2.84197 20.1287 2.79823 20.454C2.7516 20.8009 2.75 21.2717 2.75 22C2.75 22.4142 2.41422 22.75 2 22.75C1.58579 22.75 1.25 22.4142 1.25 22L1.25 21.9506C1.24996 21.2858 1.24993 20.7129 1.31161 20.2542C1.37771 19.7625 1.52677 19.2913 1.90901 18.909C2.29126 18.5268 2.76252 18.3777 3.25416 18.3116C3.71291 18.2499 4.28577 18.25 4.95064 18.25H5.04937C5.71424 18.25 6.2871 18.2499 6.74585 18.3116C6.91735 18.3347 7.08637 18.3678 7.25 18.4174L7.25 12.9506C7.24996 12.2858 7.24993 11.7129 7.31161 11.2542C7.37771 10.7625 7.52677 10.2913 7.90901 9.90901C8.29126 9.52676 8.76252 9.3777 9.25416 9.31161C9.71291 9.24993 10.2858 9.24996 10.9506 9.25Z" />
                                    </svg>
                                    ترتيب الدوري
                                </h3>
                                <div class="table-responsive">
                                    <table class="standings-table">
                                        <thead>
                                            <tr>
                                                <th class="rank-col">#</th>
                                                <th class="team-cell">الفريق</th>
                                                <th class="played-col">لعب</th>
                                                <th class="win-col">فاز</th>
                                                <th class="draw-col">تعادل</th>
                                                <th class="lost-col">خسر</th>
                                                <th class="goals-col">أهداف</th>
                                                <th class="diff-col">+/-</th>
                                                <th class="pts-col">النقاط</th>
                                            </tr>
                                        </thead>
                                        <tbody id="standings-body">
                                            <tr>
                                                <td colspan="9" style="text-align:center; padding: 2rem;">جاري التحميل...</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Live Stream Tab -->
                        <div id="live" class="tab-pane">
                            <div class="section-card live-tab-card">
                                <div id="live-stream-container" style="margin: 0 !important;" class="live-stream-wrapper">
                                    <div class="stream-placeholder">
                                        <i class="fa-solid fa-tv"></i>
                                        <p>البث المباشر سيتوفر قبل بداية المباراة بـ 15 دقيقة</p>
                                    </div>
                                </div>
                                <div id="live-chat-anchor"></div>
                            </div>
                        </div>

                        <!-- Statistics Tab -->
                        <div id="stats" class="tab-pane">
                            <div class="section-card">
                                <div id="statistics-container">
                                    <div class="loading-state">جاري تحميل الإحصائيات...</div>
                                </div>
                            </div>
                        </div>

                        <!-- Summary Tab (Active by default) -->
                        <div id="summary" class="tab-pane active">
                            <div class="section-card">
                                <h3>تفاصيل المباراة</h3>
                                <div id="quick-events-section" class="quick-events-section">
                                    <!-- Quick events will be rendered here -->
                                </div>

                                <div id="match-summary-content">
                                    <p>لا يوجد ملخص متاح حالياً.</p>
                                </div>

                                <div class="h2h-section" id="h2h-section">
                                    <!-- H2H content will be rendered here -->
                                </div>

                                <div class="recent-form-section" id="recent-form-section">
                                    <!-- Recent form content will be rendered here -->
                                </div>

                                <div class="mini-standings-section" id="mini-standings-section">
                                    <!-- Mini standings content will be rendered here -->
                                </div>

                                <div id="tactics-managers-section" class="tactics-managers-section">
                                    <!-- Tactics and managers content will be rendered here -->
                                </div>
                            </div>
                        </div>

                        <!-- Events Tab -->
                        <div id="events" class="tab-pane">
                            <div class="section-card">
                                <h3>أحداث المباراة</h3>
                                <div id="match-events-list">
                                    <p>لا توجد بيانات للأحداث.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Lineup Tab -->
                        <div id="lineup" class="tab-pane">
                            <div class="section-card">
                                <h3>التشكيلة</h3>
                                <div id="match-lineup-content">
                                    <p>لا توجد تشكيلة متاحة.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Chat Tab -->
                        <div id="chat" class="tab-pane">
                            <div class="section-card chat-card" id="main-chat-card">
                                <div class="chat-view-wrapper">
                                    <div id="chat-messages" class="chat-messages-container">
                                        <div class="loading-state">جاري تحميل الرسائل...</div>
                                    </div>
                                </div>
                                <div class="chat-input-area" id="chat-input-wrapper">
                                    <!-- سيتم تحميل منطقة الإدخال برمجياً بناءً على حالة تسجيل الدخول -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <?php include 'footer.php'; ?>

    <!-- JS -->
    <script src="assets/js/lineup.js?v=<?php echo $site_version; ?>"></script>
    <script src="assets/js/match-details.js?v=<?php echo $site_version; ?>"></script>
</body>

</html>
