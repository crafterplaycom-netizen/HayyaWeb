<?php require_once 'init.php'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحميل التطبيق - <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?></title>
    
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
        .app-page {
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4rem 1rem;
            text-align: center;
            position: relative;
            background-image: url("data:image/svg+xml,%3Csvg width='200' height='200' viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Ctext x='50%25' y='50%25' font-family='Tajawal, sans-serif' font-size='24' fill='rgba(57, 219, 191, 0.04)' text-anchor='middle' transform='rotate(-35 100 100)'%3EAlmoust%3C/text%3E%3C/svg%3E");
            background-repeat: repeat;
        }

        .app-container {
            max-width: 800px;
            width: 100%;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .app-icon img {
            max-width: 250px;
            width: 100%;
            height: auto;
            margin-bottom: 2rem;
            filter: drop-shadow(0 10px 20px rgba(0,0,0,0.2));
            animation: float 4s infinite ease-in-out;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }

        .app-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }


        .app-message {
            font-size: 1.2rem;
            color: var(--text-secondary);
            margin-bottom: 3rem;
            line-height: 1.8;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .app-platforms {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .platform-btn {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            padding: 1rem 2rem;
            border-radius: 12px;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            text-decoration: none;
            opacity: 0.5;
            cursor: not-allowed;
        }

        .platform-btn i {
            font-size: 1.5rem;
        }

        .platform-btn .btn-text {
            text-align: right;
        }

        .platform-btn .btn-text small {
            display: block;
            font-size: 0.7rem;
            opacity: 0.7;
        }

        .platform-btn .btn-text span {
            font-weight: 700;
            font-size: 1.1rem;
        }

        .coming-soon-tag {
            font-size: 0.7rem;
            background: var(--primary-color);
            color: #000;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 800;
            margin-right: 8px;
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <main class="app-page">
        <div class="app-container">
            <div class="app-icon">
                <img src="assets/images/MDM.png" alt="App Icon">
            </div>
            
            <h1 class="app-title">تطبيق <?php echo htmlspecialchars($app_name); ?> للهواتف الذكية</h1>
            
            <p class="app-message">
                نعمل حالياً على تطوير تطبيقنا الرسمي لنوفر لكم تجربة متابعة مباريات مباشرة أسرع وأسهل.<br>
                سيتم إطلاق التطبيق قريباً لأجهزة الأندرويد والآيفون.
            </p>

            <div class="app-platforms">
                <div class="platform-btn">
                    <i class="fa-brands fa-google-play"></i>
                    <div class="btn-text">
                        <small>متوفر قريباً على</small>
                        <span>Google Play</span>
                    </div>
                </div>
                
                <div class="platform-btn">
                    <i class="fa-brands fa-apple"></i>
                    <div class="btn-text">
                        <small>متوفر قريباً على</small>
                        <span>App Store</span>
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
