<?php
/**
 * Dynamic Sitemap Generator — hayachoout.space
 * 
 * Generates a sitemap.xml on-the-fly containing:
 *   1. Static pages (home, news, standings, etc.)
 *   2. Today's match URLs
 *   3. Tomorrow's match URLs
 * 
 * Match URLs are fetched from the external API using the same
 * credentials stored in the `api_settings` database table.
 * 
 * Slug format: live-{team1}-vs-{team2}-DD-MM-YYYY
 * 
 * Caching: Results are cached for 30 minutes to reduce API calls
 * while still keeping the sitemap fresh for search engine crawlers.
 */

// ─── Bootstrap (minimal — no session, no tracking, no HTML headers) ───
require_once __DIR__ . '/db.php';

// ─── Slug generation (same logic as init.php) ───
function sitemap_generate_slug($text) {
    if (!$text) return '';
    
    $map = [
        'أ' => 'a', 'إ' => 'i', 'آ' => 'a', 'ا' => 'a', 'ب' => 'b', 'ت' => 't',
        'ث' => 'th', 'ج' => 'j', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'dh',
        'ر' => 'r', 'ز' => 'z', 'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'd',
        'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f', 'ق' => 'q',
        'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'ه' => 'h', 'و' => 'w',
        'ي' => 'y', 'ة' => 't', 'ى' => 'a', 'ئ' => 'e', 'ؤ' => 'o', 'ء' => 'e'
    ];
    $processed = strtr($text, $map);
    
    $processed = strtolower($processed);
    $processed = preg_replace('/\s+/', '-', $processed);
    $processed = preg_replace('/[^\w\-]+/', '', $processed);
    $processed = preg_replace('/\-+/', '-', $processed);
    return trim($processed, '-');
}

// ─── Configuration ───
$site_url = 'https://hayachoout.space';
$cache_dir = __DIR__ . '/logs';
$cache_file = $cache_dir . '/sitemap_cache.xml';
$cache_ttl = 1800; // 30 minutes

// ─── Serve cached version if still fresh ───
if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_ttl) {
    header('Content-Type: application/xml; charset=utf-8');
    header('X-Robots-Tag: noindex');
    header('Cache-Control: public, max-age=' . $cache_ttl);
    readfile($cache_file);
    exit;
}

// ─── Load API credentials + app name from database ───
$api_key = '';
$api_url = '';
$app_name = 'هيا شوت';

if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM api_settings WHERE setting_key IN ('api_key', 'api_url', 'app_name_ar')");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $api_key = $settings['api_key'] ?? '';
        $api_url = $settings['api_url'] ?? '';
        $app_name = $settings['app_name_ar'] ?? 'هيا شوت';
    } catch (Exception $e) {
        // If DB fails, serve static pages only
    }
}

// ─── API Fetch Helper ───
function sitemap_fetch_matches($api_url, $api_key, $date) {
    if (empty($api_url) || empty($api_key)) {
        return [];
    }

    $params = http_build_query([
        'action'  => 'matches',
        'api_key' => $api_key,
        'date'    => $date
    ]);

    $url = $api_url . '?' . $params;
    $matches = [];

    // Try cURL first, then file_get_contents
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'User-Agent: HayyaSitemapBot/1.0',
                'Accept: application/json'
            ],
            CURLOPT_ENCODING       => '',
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1
        ]);

        if (stripos($url, 'https://') === 0) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        }

        $response = curl_exec($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method'        => 'GET',
                'timeout'       => 15,
                'ignore_errors' => true,
                'header'        => "User-Agent: HayyaSitemapBot/1.0\r\nAccept: application/json\r\n"
            ]
        ]);
        $response = @file_get_contents($url, false, $context);
    }

    if ($response) {
        $data = json_decode($response, true);
        if (!empty($data['data']) && is_array($data['data'])) {
            $matches = $data['data'];
        }
    }

    return $matches;
}

// ─── News Fetch Helper ───
function sitemap_fetch_news($api_url, $api_key, $limit = 50) {
    if (empty($api_url) || empty($api_key)) {
        return [];
    }

    $params = http_build_query([
        'action'  => 'news',
        'api_key' => $api_key,
        'limit'   => $limit
    ]);

    $url = $api_url . '?' . $params;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'User-Agent: HayyaSitemapBot/1.0',
                'Accept: application/json'
            ],
            CURLOPT_ENCODING       => '',
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1
        ]);

        if (stripos($url, 'https://') === 0) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        }

        $response = curl_exec($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method'        => 'GET',
                'timeout'       => 15,
                'ignore_errors' => true,
                'header'        => "User-Agent: HayyaSitemapBot/1.0\r\nAccept: application/json\r\n"
            ]
        ]);
        $response = @file_get_contents($url, false, $context);
    }

    if ($response) {
        $data = json_decode($response, true);
        if (!empty($data['data']) && is_array($data['data'])) {
            return $data['data'];
        }
    }

    return [];
}

// ─── Build News URLs (yesterday + today only) ───
function sitemap_build_news_urls($news_items, $site_url, $app_name) {
    $urls = [];
    $seen_slugs = [];
    $site_slug = sitemap_generate_slug($app_name ?: 'hayya-shoot');

    // Define cutoff: yesterday at 00:00:00
    $yesterday_start = date('Y-m-d', strtotime('-1 day')) . ' 00:00:00';
    $today_end = date('Y-m-d') . ' 23:59:59';

    foreach ($news_items as $n) {
        $title = $n['title'] ?? '';
        if (empty($title)) {
            continue;
        }

        // Filter by date: only yesterday and today
        $created_at = $n['created_at'] ?? '';
        if (!empty($created_at)) {
            // Handle various date formats
            $news_time = strtotime($created_at);
            if ($news_time === false) {
                continue;
            }
            if ($news_time < strtotime($yesterday_start) || $news_time > strtotime($today_end)) {
                continue;
            }
        }

        // Build slug: news-{title-slug}-{site-name-slug}
        $title_slug = sitemap_generate_slug($title);
        if (empty($title_slug)) {
            continue;
        }

        $slug = 'news-' . $title_slug . '-' . $site_slug;

        // Deduplicate
        if (isset($seen_slugs[$slug])) {
            continue;
        }
        $seen_slugs[$slug] = true;

        // lastmod from created_at or now
        $lastmod = !empty($created_at) ? date('c', strtotime($created_at)) : date('c');

        $urls[] = [
            'loc'        => $site_url . '/' . $slug,
            'lastmod'    => $lastmod,
            'changefreq' => 'hourly',
            'priority'   => '0.80'
        ];
    }

    return $urls;
}

// ─── Build Match URLs ───
function sitemap_build_match_urls($matches, $date_iso, $site_url) {
    $urls = [];
    $seen_slugs = [];

    foreach ($matches as $m) {
        // Extract team names (prefer English for cleaner slugs, fallback to any available)
        $home = $m['home_team_en'] ?? $m['localTeamName'] ?? $m['home_team'] ?? '';
        $away = $m['away_team_en'] ?? $m['visitorTeamName'] ?? $m['away_team'] ?? '';

        if (empty($home) || empty($away)) {
            continue;
        }

        // Use the match's own date if available, otherwise use the requested date
        $match_date = $m['match_date'] ?? $date_iso;

        // Convert YYYY-MM-DD → DD-MM-YYYY for the slug
        $date_parts = explode('-', $match_date);
        if (count($date_parts) !== 3) {
            continue;
        }
        $slug_date = "{$date_parts[2]}-{$date_parts[1]}-{$date_parts[0]}";

        // Build the slug: live-{home}-vs-{away}-DD-MM-YYYY
        $slug = 'live-' . sitemap_generate_slug($home) . '-vs-' . sitemap_generate_slug($away) . '-' . $slug_date;

        // Deduplicate
        if (isset($seen_slugs[$slug])) {
            continue;
        }
        $seen_slugs[$slug] = true;

        // Extract match time for lastmod precision
        $match_time = $m['match_time'] ?? '00:00';

        $urls[] = [
            'loc'        => $site_url . '/' . $slug,
            'lastmod'    => $match_date . 'T' . $match_time . ':00+00:00',
            'changefreq' => 'hourly',
            'priority'   => '0.90'
        ];
    }

    return $urls;
}

// ─── Static Pages ───
$now_iso = date('c');  // Full ISO 8601 with timezone

$static_pages = [
    ['loc' => $site_url . '/',          'changefreq' => 'always',  'priority' => '1.00'],
    ['loc' => $site_url . '/news',      'changefreq' => 'hourly',  'priority' => '0.90'],
    ['loc' => $site_url . '/standings', 'changefreq' => 'daily',   'priority' => '0.85'],
    ['loc' => $site_url . '/free-api',  'changefreq' => 'weekly',  'priority' => '0.70'],
    ['loc' => $site_url . '/app',       'changefreq' => 'monthly', 'priority' => '0.60'],
    ['loc' => $site_url . '/about',     'changefreq' => 'monthly', 'priority' => '0.40'],
    ['loc' => $site_url . '/contact',   'changefreq' => 'monthly', 'priority' => '0.40'],
    ['loc' => $site_url . '/privacy',   'changefreq' => 'monthly', 'priority' => '0.30'],
];

// ─── Fetch Today's & Tomorrow's Matches ───
$today    = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$today_matches    = sitemap_fetch_matches($api_url, $api_key, $today);
$tomorrow_matches = sitemap_fetch_matches($api_url, $api_key, $tomorrow);

$match_urls = array_merge(
    sitemap_build_match_urls($today_matches, $today, $site_url),
    sitemap_build_match_urls($tomorrow_matches, $tomorrow, $site_url)
);

// ─── Fetch News (yesterday + today) ───
$all_news = sitemap_fetch_news($api_url, $api_key, 50);
$news_urls = sitemap_build_news_urls($all_news, $site_url, $app_name);

// ─── Generate XML ───
$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
$xml .= '        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"' . "\n";
$xml .= '        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">' . "\n";

// Static pages
foreach ($static_pages as $page) {
    $xml .= "  <url>\n";
    $xml .= "    <loc>" . htmlspecialchars($page['loc']) . "</loc>\n";
    $xml .= "    <lastmod>" . $now_iso . "</lastmod>\n";
    $xml .= "    <changefreq>" . $page['changefreq'] . "</changefreq>\n";
    $xml .= "    <priority>" . $page['priority'] . "</priority>\n";
    $xml .= "  </url>\n";
}

// Match pages
foreach ($match_urls as $match) {
    $xml .= "  <url>\n";
    $xml .= "    <loc>" . htmlspecialchars($match['loc']) . "</loc>\n";
    $xml .= "    <lastmod>" . $match['lastmod'] . "</lastmod>\n";
    $xml .= "    <changefreq>" . $match['changefreq'] . "</changefreq>\n";
    $xml .= "    <priority>" . $match['priority'] . "</priority>\n";
    $xml .= "  </url>\n";
}

// News pages (yesterday + today)
foreach ($news_urls as $news) {
    $xml .= "  <url>\n";
    $xml .= "    <loc>" . htmlspecialchars($news['loc']) . "</loc>\n";
    $xml .= "    <lastmod>" . $news['lastmod'] . "</lastmod>\n";
    $xml .= "    <changefreq>" . $news['changefreq'] . "</changefreq>\n";
    $xml .= "    <priority>" . $news['priority'] . "</priority>\n";
    $xml .= "  </url>\n";
}

$xml .= '</urlset>' . "\n";

// ─── Cache the result ───
if (is_dir($cache_dir)) {
    @file_put_contents($cache_file, $xml, LOCK_EX);
}

// ─── Output ───
header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: public, max-age=' . $cache_ttl);
echo $xml;
