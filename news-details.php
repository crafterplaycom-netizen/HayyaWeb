<?php
require_once 'init.php';

// Validate and sanitize news_id parameter
$news_id = null;
$news_slug = null;

if (isset($_GET['slug'])) {
    $news_slug = $_GET['slug'];
} elseif (isset($_GET['id'])) {
    $news_id = decrypt_news_id($_GET['id']);
}

if (!$news_id && !$news_slug) {
    header('Location: news.php');
    exit;
}
// SEO Metadata Defaults
$seo_title = "تفاصيل الخبر - " . ($app_name ?? 'هيا شوت');
$seo_desc = "تفاصيل الخبر الرياضي على " . ($app_name ?? 'هيا شوت') . ".";

if ($news_slug || $news_id) {
    if (!empty($api_url) && !empty($api_key)) {
        // Fetch news pool
        $api_call_url = $api_url . "?action=news&api_key=" . $api_key . "&limit=50";
        $response = @file_get_contents($api_call_url);
        if ($response) {
            $data = json_decode($response, true);
            if (!empty($data['data'])) {
                foreach ($data['data'] as $news) {
                    $n_id = $news['id'] ?? '';
                    if ($news_id && $n_id == $news_id) {
                        $target_news = $news;
                        $seo_title = $news['title'] . " - " . ($app_name ?? 'هيا شوت');
                        $seo_desc = "اقرأ الخبر: " . $news['title'] . ". تغطية حصرية ومباشرة لكل أحداث الرياضة العالمية والعربية على موقع " . ($app_name ?? 'هيا شوت') . ".";
                        break;
                    } else if ($news_slug) {
                        // Compare with generated slug logic
                        $t_slug = generate_slug($news['title'] ?? 'news');
                        $s_slug = generate_slug($app_name ?? 'hayya-shoot');
                        if ("news-{$t_slug}-{$s_slug}" === $news_slug) {
                             $target_news = $news;
                             $seo_title = $news['title'] . " - " . ($app_name ?? 'هيا شوت');
                             $seo_desc = "اقرأ الخبر: " . $news['title'] . ". تغطية حصرية ومباشرة لكل أحداث الرياضة العالمية والعربية على موقع " . ($app_name ?? 'هيا شوت') . ".";
                             break;
                        }
                    }
                }
            }
        }
    }

    if (isset($target_news)) {
        $news_schema = [
            "@context" => "https://schema.org",
            "@type" => "NewsArticle",
            "headline" => $target_news['title'],
            "image" => [$target_news['image'] ?? $target_news['img'] ?? ''],
            "datePublished" => $target_news['created_at'] ?? date('c'),
            "author" => [
                "@type" => "Organization",
                "name" => $app_name ?? 'هيا شوت'
            ]
        ];
        $json_news_schema = json_encode($news_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title id="news-dynamic-title"><?php echo htmlspecialchars($seo_title); ?></title>
    <meta name="description" id="news-dynamic-desc" content="<?php echo htmlspecialchars($seo_desc); ?>">
    <script>
        window.NEWS_ID = "<?php echo $news_id; ?>";
        window.NEWS_SLUG = "<?php echo $news_slug; ?>";
    </script>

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
    <link rel="stylesheet" href="assets/css/news.css?v=<?php echo $site_version; ?>">
    <?php if (isset($json_news_schema)): ?>
    <script type="application/ld+json">
    <?php echo $json_news_schema; ?>
    </script>
    <?php endif; ?>
    
    <!-- Favicon -->
    <?php if (isset($site_favicon)): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <?php endif; ?>
</head>

<body class="news-details-page">

    <?php include 'header.php'; ?>



    <!-- News Ticker -->
    <div class="news-ticker-top">
        <div class="container">
            <div class="news-ticker">
                <div class="ticker-label">تحديثات مباشرة</div>
                <div class="ticker-content">
                    <div class="ticker-items" id="news-ticker-items">
                        <span>جاري تحميل التحديثات...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="news-container">
        <div class="container">
            <div class="featured-news-grid">
                <!-- Article Content -->
                <div class="article-main-content">
                    <nav class="breadcrumb">
                        <a href="home">الرئيسية</a> <i class="fa-solid fa-chevron-left"></i>
                        <a href="news.php">الأخبار</a> <i class="fa-solid fa-chevron-left"></i>
                        <span id="breadcrumb-title" class="skeleton skeleton-text" style="width: 150px; display: inline-block; vertical-align: middle;"></span>
                    </nav>

                    <article class="news-article">
                        <header class="article-header">
                            <h1 class="article-title skeleton skeleton-title" id="article-title" style="height: 3rem;"></h1>
                            <div class="article-meta">
                                <span class="skeleton skeleton-text" style="width: 100px;"></span>
                                <span class="skeleton skeleton-text" style="width: 80px;"></span>
                                <span class="skeleton skeleton-text" style="width: 120px;"></span>
                            </div>
                        </header>

                        <div class="article-image skeleton" style="height: 450px;">
                            <div class="skeleton-img" id="article-img-placeholder"></div>
                        </div>

                        <div class="article-body" id="article-body" style="margin-top: 2rem;">
                            <p class="skeleton skeleton-text"></p>
                            <p class="skeleton skeleton-text"></p>
                            <p class="skeleton skeleton-text" style="width: 80%;"></p>
                            <p class="skeleton skeleton-text" style="width: 90%;"></p>
                            <p class="skeleton skeleton-text" style="width: 70%;"></p>
                        </div>

                        <!-- Ad Middle Article -->
                        <div class="article-ad-wrapper" style="margin: 2rem 0; text-align: center;">
                            <div class="article-ad-container">
                                <!-- الإعلان يظهر هنا -->
                            </div>
                        </div>

                        <footer class="article-footer">
                            <div class="share-article">
                                <span>مشاركة الخبر:</span>
                                <div class="share-buttons">
                                    <a href="#" class="share-btn fb" title="فيسبوك"><i class="fa-brands fa-facebook-f"></i></a>
                                    <a href="#" class="share-btn x" title="إكس (تويتر سابقاً)"><i class="fa-brands fa-twitter"></i></a>
                                    <a href="#" class="share-btn wa" title="واتساب"><i class="fa-brands fa-whatsapp"></i></a>
                                </div>
                            </div>
                        </footer>
                    </article>
                </div>

                <!-- Sidebar -->
                <aside class="news-sidebar">
                    <div class="sidebar-widget">
                        <h3 class="widget-title">أحدث الأخبار</h3>
                        <div class="sidebar-news-list" id="sidebar-latest-news">
                            <!-- Sidebar news items - default Skeletons -->
                            <!-- Card 1 -->
                            <article class="news-card-mini" id="side-card-1">
                                <div class="news-card-mini__image skeleton">
                                    <div class="skeleton-img"></div>
                                </div>
                                <div class="news-card-mini__content">
                                    <div class="news-card-mini__meta">
                                        <div class="news-card-mini__logo skeleton" style="width: 16px; height: 16px; border-radius: 50%;"></div>
                                        <span class="news-card-mini__source skeleton skeleton-text" style="width: 50px;"></span>
                                    </div>
                                    <h3 class="news-card-mini__title skeleton skeleton-title" id="side-title-1" style="height: 1.2rem;"></h3>
                                    <p class="news-card-mini__desc skeleton skeleton-text" id="side-desc-1"></p>
                                </div>
                            </article>
                            <!-- Card 2 -->
                            <article class="news-card-mini" id="side-card-2">
                                <div class="news-card-mini__image skeleton">
                                    <div class="skeleton-img"></div>
                                </div>
                                <div class="news-card-mini__content">
                                    <div class="news-card-mini__meta">
                                        <div class="news-card-mini__logo skeleton" style="width: 16px; height: 16px; border-radius: 50%;"></div>
                                        <span class="news-card-mini__source skeleton skeleton-text" style="width: 50px;"></span>
                                    </div>
                                    <h3 class="news-card-mini__title skeleton skeleton-title" id="side-title-2" style="height: 1.2rem;"></h3>
                                    <p class="news-card-mini__desc skeleton skeleton-text" id="side-desc-2"></p>
                                </div>
                            </article>
                            <!-- Card 3 -->
                            <article class="news-card-mini" id="side-card-3">
                                <div class="news-card-mini__image skeleton">
                                    <div class="skeleton-img"></div>
                                </div>
                                <div class="news-card-mini__content">
                                    <div class="news-card-mini__meta">
                                        <div class="news-card-mini__logo skeleton" style="width: 16px; height: 16px; border-radius: 50%;"></div>
                                        <span class="news-card-mini__source skeleton skeleton-text" style="width: 50px;"></span>
                                    </div>
                                    <h3 class="news-card-mini__title skeleton skeleton-title" id="side-title-3" style="height: 1.2rem;"></h3>
                                    <p class="news-card-mini__desc skeleton skeleton-text" id="side-desc-3"></p>
                                </div>
                            </article>
                        </div>
                    </div>

                    <!-- Advertisement Placeholder -->
                    <div class="sidebar-widget sticky-widget">
                        <h3 class="widget-title">مساحة إعلانية</h3>
                        <div class="ad-placeholder sidebar-ad-container">
                            <!-- الإعلان يظهر هنا -->
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

    <!-- JS -->
    <script src="api-config.php?v=<?php echo $site_version; ?>"></script>
    <script src="assets/js/auth-helper.js?v=<?php echo $site_version; ?>"></script>
    <script src="assets/js/notification.js?v=<?php echo $site_version; ?>"></script>
    <script src="assets/js/news-details.js?v=<?php echo $site_version; ?>"></script>
</body>

</html>
