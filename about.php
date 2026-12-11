<?php 
require_once 'init.php'; 
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>من نحن - <?php echo htmlspecialchars($app_name); ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/header.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="assets/css/footer.css?v=<?php echo $site_version; ?>">
    
    <!-- Favicon -->
    <?php if (isset($site_favicon)): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <?php endif; ?>
    
    <style>
        .info-page {
            padding: 4rem 0;
            min-height: 70vh;
        }

        .info-card {
            background: var(--card-bg);
            border-radius: var(--radius-lg);
            padding: 3.5rem;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        }

        .page-header {
            margin-bottom: 4rem;
            text-align: center;
        }

        .page-header h1 {
            font-size: 3rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }

        .page-header h1 span {
            color: var(--primary-color);
        }

        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .about-text h2 {
            font-size: 2rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
        }

        .about-text p {
            color: var(--text-secondary);
            font-size: 1.15rem;
            line-height: 1.9;
            margin-bottom: 1.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.03);
            padding: 2rem;
            border-radius: var(--radius-md);
            text-align: center;
            transition: var(--transition);
        }

        .stat-item:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateY(-5px);
            border-color: var(--primary-color);
        }

        .stat-item i {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .stat-item h3 {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .stat-item p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin: 0;
        }

        @media (max-width: 1024px) {
            .about-content {
                grid-template-columns: 1fr;
                gap: 3rem;
            }
        }

        @media (max-width: 768px) {
            .info-card {
                padding: 2rem 1.5rem;
            }
            .page-header h1 {
                font-size: 2.2rem;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <main class="info-page">
        <div class="container">
            <header class="page-header">
                <h1>من نحن في <span><?php echo htmlspecialchars($app_name); ?></span></h1>
                <p class="text-secondary">قصتنا، رؤيتنا، وشغفنا بكرة القدم</p>
            </header>

            <div class="info-card">
                <div class="about-content">
                    <div class="about-text">
                        <h2>وجهتكم الأولى لعالم الرياضة</h2>
                        <p>تأسس موقع <?php echo htmlspecialchars($app_name); ?> ليكون المنصة الرياضية الرائدة في الوطن العربي، حيث نسعى جاهدين لتقديم تجربة فريدة ومميزة لكل عشاق كرة القدم.</p>
                        <p>نحن نؤمن بأن المعلومة الرياضية يجب أن تكون دقيقة، سريعة، ومتاحة للجميع بشكل مجاني. فريقنا يعمل على مدار الساعة لتغطية كافة الدوريات العالمية والمحلية بلحظة بلحظة.</p>
                        <p>رؤيتنا هي بناء أكبر مجتمع رياضي تفاعلي، حيث يمكن للمشاهد متابعة فرقه المفضلة، معرفة إحصائيات اللاعبين، والحصول على تنبيهات الأهداف مباشرة دون أي تأخير.</p>
                    </div>

                    <div class="about-stats">
                        <div class="stats-grid">
                            <div class="stat-item">
                                <i class="fa-solid fa-ranking-star"></i>
                                <h3>+150</h3>
                                <p>دوري وبطولة</p>
                            </div>
                            <div class="stat-item">
                                <i class="fa-solid fa-users"></i>
                                <h3>+1M</h3>
                                <p>زائر شهري</p>
                            </div>
                            <div class="stat-item">
                                <i class="fa-solid fa-bell"></i>
                                <h3>+500K</h3>
                                <p>تنبيه هدف يومي</p>
                            </div>
                            <div class="stat-item">
                                <i class="fa-solid fa-tv"></i>
                                <h3>24/7</h3>
                                <p>تغطية مباشرة</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

    <!-- JS -->
    <script src="assets/js/script.js?v=<?php echo $site_version; ?>"></script>

</body>
</html>
