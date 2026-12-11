<?php
require_once 'init.php';

// Agent Discovery - Link response headers (RFC 8288, RFC 9727)
if (!headers_sent()) {
    header('Link: </.well-known/api-catalog>; rel="api-catalog"', false);
    header('Link: </free-api>; rel="service-doc"', false);
    header('Link: </sitemap.xml>; rel="describedby"', false);
}

// Markdown Content Negotiation (Accept: text/markdown)
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
if (stripos($accept, 'text/markdown') !== false) {
    $md = "# " . htmlspecialchars($app_name ?? 'Hayya Shoot') . "\n\n";
    $md .= "> Live football match streaming, scores, standings, and news.\n\n";
    $md .= "## Navigation\n\n";
    $md .= "- [Matches (Home)](/home)\n";
    $md .= "- [News](/news)\n";
    $md .= "- [Standings](/standings)\n";
    $md .= "- [Free API for Developers](/free-api)\n";
    $md .= "- [Download App](/app)\n";
    $md .= "- [About](/about)\n";
    $md .= "- [Contact](/contact)\n";
    $md .= "- [Privacy Policy](/privacy)\n\n";
    $md .= "## API\n\n";
    $md .= "Hayya Sports API provides live match data, standings, and news.\n\n";
    $md .= "### Endpoints\n\n";
    $md .= "- `GET /api?action=matches&date=YYYY-MM-DD` — Today's matches\n";
    $md .= "- `GET /api?action=leagues` — Available leagues\n";
    $md .= "- `GET /api?action=leagues_standings&id=ID` — League standings\n";
    $md .= "- `GET /api?action=news&limit=N` — Latest news\n";
    $md .= "- `GET /api?action=match&id=ID` — Match details\n\n";
    $md .= "## Discovery\n\n";
    $md .= "- [API Catalog](/.well-known/api-catalog)\n";
    $md .= "- [API Documentation](/free-api)\n";
    $md .= "- [Sitemap](/sitemap.xml)\n";
    $md .= "- [MCP Server Card](/.well-known/mcp/server-card.json)\n";
    $md .= "- [Agent Skills](/.well-known/agent-skills/index.json)\n";

    $token_count = count(explode(' ', $md));
    header('Content-Type: text/markdown; charset=utf-8');
    header('X-Markdown-Tokens: ' . $token_count);
    echo $md;
    exit;
}

// Generate Base URL for Schema
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $domainName . str_replace('index.php', '', $_SERVER['PHP_SELF']);

// 1. WebSite + SearchAction Schema
$website_schema = [
    "@context" => "https://schema.org",
    "@type" => "WebSite",
    "url" => $base_url,
    "name" => $app_name,
    "description" => "موقع متخصص في البث المباشر لأهم مباريات اليوم، نتائج، ترتيب الدوريات، وأخبار كرة القدم.",
    "potentialAction" => [
        "@type" => "SearchAction",
        "target" => [
            "@type" => "EntryPoint",
            "urlTemplate" => $base_url . "index.php?search={search_term_string}"
        ],
        "query-input" => "required name=search_term_string"
    ]
];

// 2. Organization Schema
$org_schema = [
    "@context" => "https://schema.org",
    "@type" => "Organization",
    "name" => $app_name,
    "url" => $base_url,
    "logo" => $base_url . $site_logo,
    "description" => "منصة رياضية متكاملة تقدم تغطية لحظية لكافة الأحداث الرياضية.",
    "sameAs" => array_filter([
        $social_links['facebook'] ?? '',
        $social_links['instagram'] ?? '',
        $social_links['tiktok'] ?? ''
    ])
];

// 3. BreadcrumbList Schema
$breadcrumb_schema = [
    "@context" => "https://schema.org",
    "@type" => "BreadcrumbList",
    "itemListElement" => [
        [
            "@type" => "ListItem",
            "position" => 1,
            "name" => "الرئيسية",
            "item" => $base_url
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Haya Shoot | <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?> | بث مباشر لمباريات اليوم </title>
    <meta name="description"
        content="تابع أهم مباريات اليوم بث مباشر عبر موقع <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?>. نتائج، جداول ترتيب، وأخبار كرة القدم.">

    <!-- Structured Data (JSON-LD) -->
    <script
        type="application/ld+json"><?php echo json_encode($website_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
    <script
        type="application/ld+json"><?php echo json_encode($org_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
    <script
        type="application/ld+json"><?php echo json_encode($breadcrumb_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&family=Cairo:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/index.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/header.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/footer.css?v=<?php echo $site_version; ?>">

    <!-- Favicon -->
    <?php if (isset($site_favicon)): ?>
        <link rel="icon" type="image/x-icon"
            href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
        <link rel="shortcut icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
        <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <?php endif; ?>
</head>

<body>

    <?php include 'header.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <div class="layout-grid">
                <!-- Matches Column -->
                <div class="matches-column">
                    <div class="section-header">
                        <div class="title-wrapper">
                            <h2 id="matches-header-title"> اليوم</h2>
                            <div class="mobile-actions">
                                <button id="open-filter-sheet" class="action-icon-btn" aria-label="تصفية"><i
                                        class="fa-solid fa-filter"></i></button>
                                <span class="action-divider">|</span>
                                <button id="open-calendar-sheet" class="action-icon-btn" aria-label="التقويم"><i
                                        class="fa-regular fa-calendar"></i></button>
                            </div>
                        </div>

                        <!-- New Date Navigation (Desktop) -->
                        <div class="header-date-nav">
                            <button id="next-date" class="date-nav-btn" aria-label="اليوم التالي">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                            <span id="current-date-display" class="date-display">1 فبراير 2026</span>
                            <button id="prev-date" class="date-nav-btn" aria-label="اليوم السابق">
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                        </div>

                        <!-- Mobile Date Strip (Mobile Only) -->
                        <div class="mobile-date-strip-wrapper">
                            <div id="mobile-date-strip" class="mobile-date-strip">
                                <!-- Days will be generated by JS -->
                            </div>
                        </div>

                        <div class="matches-filters premium-selector glass">
                            <div class="selector-pill"></div>
                            <button class="filter-btn selector-item active" data-filter="all">الكل</button>
                            <button class="filter-btn selector-item" data-filter="live">مباشر</button>
                            <button class="filter-btn selector-item" data-filter="upcoming">قريبة</button>
                            <button class="filter-btn selector-item" data-filter="finished">انتهت</button>
                        </div>
                    </div>

                    <?php if (isset($_GET['session_expired']) && $_GET['session_expired'] == '1'): ?>
                        <div class="alert alert-warning"
                            style="background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3); color: #ffc107; padding: 12px 18px; border-radius: 10px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-clock"></i>
                            <span>انتهت صلاحية الجلسة. يرجى تسجيل الدخول مرة أخرى.</span>
                        </div>
                    <?php endif; ?>

                    <div id="matches-container" class="matches-list">
                        <!-- Loading State -->
                        <div class="loading-state">
                            <div class="spinner"></div>
                            <p>جاري تحميل المباريات...</p>
                        </div>
                    </div>
                </div>

                <!-- Sidebar (Top Leagues, News) -->
                <aside class="sidebar">
                    <div class="widget leagues-widget">
                        <h3> أهم الدوريات</h3>
                        <ul id="leagues-list">
                            <!-- Leagues injected by JS -->
                            <li class="loading-item"></li>
                            <li class="loading-item"></li>
                            <li class="loading-item"></li>
                        </ul>
                    </div>

                    <!-- Latest News Widget -->
                    <div id="latest-news-widget-container" style="margin-bottom: 1rem;"></div>

                    <div class="ads-widget sticky-widget">
                        <div class="ad-placeholder sidebar-ad-container">
                            <!-- الإعلان يظهر هنا -->
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

    <!-- Bottom Sheet Filters -->
    <div id="filter-sheet-overlay" class="sheet-overlay"></div>
    <div id="filter-sheet" class="bottom-sheet">
        <div class="sheet-handle"></div>
        <div class="sheet-header">
            <h3>تصفية المباريات</h3>
        </div>
        <div class="sheet-content">
            <div class="filter-options-list">
                <button class="filter-btn active" data-filter="all">
                    <div class="filter-label">
                        <i class="fa-solid fa-list"></i>
                        <span>الكل</span>
                    </div>
                    <i class="fa-solid fa-check check-icon"></i>
                </button>
                <button class="filter-btn" data-filter="live">
                    <div class="filter-label">
                        <i class="fa-solid fa-circle-play"></i>
                        <span>مباشر</span>
                    </div>
                    <i class="fa-solid fa-check check-icon"></i>
                </button>
                <button class="filter-btn" data-filter="upcoming">
                    <div class="filter-label">
                        <i class="fa-solid fa-clock"></i>
                        <span>قريبة</span>
                    </div>
                    <i class="fa-solid fa-check check-icon"></i>
                </button>
                <button class="filter-btn" data-filter="finished">
                    <div class="filter-label">
                        <i class="fa-solid fa-flag-checkered"></i>
                        <span>انتهت</span>
                    </div>
                    <i class="fa-solid fa-check check-icon"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Calendar Bottom Sheet -->
    <div id="calendar-sheet" class="bottom-sheet">
        <div class="sheet-handle"></div>
        <div class="sheet-content">
            <div class="calendar-container">
                <div class="calendar-nav">
                    <button class="cal-nav-btn prev-month"><i class="fa-solid fa-chevron-right"></i></button>
                    <span class="current-month-year">فبراير 2026</span>
                    <button class="cal-nav-btn next-month"><i class="fa-solid fa-chevron-left"></i></button>
                </div>
                <div class="calendar-weekdays">
                    <span>جمعة</span>
                    <span>سبت</span>
                    <span>أحد</span>
                    <span>إثنين</span>
                    <span>ثلاثاء</span>
                    <span>أربعاء</span>
                    <span>خميس</span>
                </div>
                <div class="calendar-days" id="calendar-days-grid">
                    <!-- Days will be generated by JS -->
                </div>
                <div class="calendar-footer">
                    <button class="apply-date-btn" id="apply-calendar-date">الفلترة</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JS -->
    <script src="assets/js/script.js?v=<?php echo $site_version; ?>"></script>
</body>

</html>