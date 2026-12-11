<?php 
require_once 'init.php'; 

// Validate and sanitize URL parameters
$page = 1;
$search_query = '';

if (isset($_GET['page'])) {
    $page = filter_var($_GET['page'], FILTER_VALIDATE_INT);
    if ($page === false || $page < 1) {
        $page = 1;
    }
}

if (isset($_GET['search'])) {
    $search_query = htmlspecialchars(trim($_GET['search']), ENT_QUOTES, 'UTF-8');
    // Limit search query length to prevent abuse
    $search_query = substr($search_query, 0, 100);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اخر اخبار كرة القدم - <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?></title>
    <meta name="description" content="آخر أخبار كرة القدم العالمية والعربية، تحليلات، وتقارير حصرية على <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?>.">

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
    
    <!-- Favicon -->
    <?php if (isset($site_favicon)): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <?php endif; ?>
</head>

<body>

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

            <!-- Featured News Section -->
            <section class="featured-news-section">
                <div class="featured-news-grid">
                    <!-- Main Featured News - يتم ملؤها بـ JS -->
                    <div class="main-featured-card skeleton" id="main-featured-card">
                        <div class="featured-overlay">
                            <span class="featured-tag skeleton skeleton-text" style="width: 80px;"></span>
                            <h2 class="featured-title skeleton skeleton-title" id="main-title"></h2>
                            <div class="featured-meta">
                                <span class="skeleton skeleton-text" style="width: 100px;"></span>
                                <span class="skeleton skeleton-text" style="width: 80px;"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Side News Cards - هيكل HTML ثابت -->
                    <div class="news-sidebar">
                        <!-- Card 1 -->
                        <article class="news-card-mini" id="side-card-1">
                            <div class="news-card-mini__image skeleton">
                                <div class="skeleton-img" id="side-img-1"></div>
                            </div>
                            <div class="news-card-mini__content">
                                <div class="news-card-mini__meta">
                                    <div class="news-card-mini__logo skeleton" style="width: 16px; height: 16px; border-radius: 50%;"></div>
                                    <span class="news-card-mini__source skeleton skeleton-text" style="width: 50px;"></span>
                                </div>
                                <h3 class="news-card-mini__title skeleton skeleton-title" id="side-title-1" style="height: 1.2rem;"></h3>
                                <p class="news-card-mini__desc skeleton skeleton-text" id="side-desc-1"></p>
                                <p class="news-card-mini__desc skeleton skeleton-text" style="width: 60%;"></p>
                            </div>
                        </article>

                        <!-- Card 2 -->
                        <article class="news-card-mini" id="side-card-2">
                            <div class="news-card-mini__image skeleton">
                                <div class="skeleton-img" id="side-img-2"></div>
                            </div>
                            <div class="news-card-mini__content">
                                <div class="news-card-mini__meta">
                                    <div class="news-card-mini__logo skeleton" style="width: 16px; height: 16px; border-radius: 50%;"></div>
                                    <span class="news-card-mini__source skeleton skeleton-text" style="width: 50px;"></span>
                                </div>
                                <h3 class="news-card-mini__title skeleton skeleton-title" id="side-title-2" style="height: 1.2rem;"></h3>
                                <p class="news-card-mini__desc skeleton skeleton-text" id="side-desc-2"></p>
                                <p class="news-card-mini__desc skeleton skeleton-text" style="width: 60%;"></p>
                            </div>
                        </article>

                        <!-- Card 3 -->
                        <article class="news-card-mini" id="side-card-3">
                            <div class="news-card-mini__image skeleton">
                                <div class="skeleton-img" id="side-img-3"></div>
                            </div>
                            <div class="news-card-mini__content">
                                <div class="news-card-mini__meta">
                                    <div class="news-card-mini__logo skeleton" style="width: 16px; height: 16px; border-radius: 50%;"></div>
                                    <span class="news-card-mini__source skeleton skeleton-text" style="width: 50px;"></span>
                                </div>
                                <h3 class="news-card-mini__title skeleton skeleton-title" id="side-title-3" style="height: 1.2rem;"></h3>
                                <p class="news-card-mini__desc skeleton skeleton-text" id="side-desc-3"></p>
                                <p class="news-card-mini__desc skeleton skeleton-text" style="width: 60%;"></p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Trending News -->
            <section class="trending-section">
                <div class="section-header">
                    <h2><i class="fa-solid fa-fire"></i> أخبار رائجة</h2>
                    <a href="#" class="see-more">مشاهدة الكل <i class="fa-solid fa-chevron-left"></i></a>
                </div>
                <div class="trending-grid" id="trending-news-container">
                    <!-- Default Trending Skeletons -->
                    <?php for($i=0; $i<8; $i++): ?>
                    <article class="news-card-mini skeleton">
                        <div class="news-card-mini__image skeleton">
                            <div class="skeleton-img"></div>
                        </div>
                        <div class="news-card-mini__content">
                            <div class="news-card-mini__meta">
                                <div class="news-card-mini__logo skeleton" style="width: 16px; height: 16px; border-radius: 50%;"></div>
                                <span class="news-card-mini__source skeleton skeleton-text" style="width: 50px;"></span>
                            </div>
                            <h3 class="news-card-mini__title skeleton skeleton-title" style="height: 1.2rem;"></h3>
                            <p class="news-card-mini__desc skeleton skeleton-text"></p>
                            <p class="news-card-mini__desc skeleton skeleton-text" style="width: 60%;"></p>
                        </div>
                    </article>
                    <?php endfor; ?>
                </div>
            </section>

        </div>
    </main>

    <?php include 'footer.php'; ?>

    <!-- JS -->
    <script src="assets/js/news.js?v=<?php echo $site_version; ?>"></script>
</body>

</html>
