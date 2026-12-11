<?php require_once __DIR__ . '/init.php'; http_response_code(404); ?>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - الصفحة غير موجودة | <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>/assets/css/main.css?v=<?php echo $site_version ?? '1.0.0'; ?>">
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>/assets/css/header.css?v=<?php echo $site_version ?? '1.0.0'; ?>">
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>/assets/css/footer.css?v=<?php echo $site_version ?? '1.0.0'; ?>">
    
    <!-- Favicon -->
    <?php if (isset($site_favicon)): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version ?? '1.0.0'; ?>">
    <?php endif; ?>
    <style>
        .error-page {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 150px);
            padding: 4rem 1rem;
            text-align: center;
            background-color: var(--bg-color);
        }

        .error-container {
            max-width: 700px;
            width: 100%;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .error-code {
            font-size: clamp(100px, 20vw, 180px);
            font-weight: 800;
            color: var(--primary-color);
            line-height: 1;
            margin-bottom: 0.5rem;
            letter-spacing: -5px;
        }

        .error-title {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
        }

        .error-message {
            font-size: 1.15rem;
            color: var(--text-secondary);
            margin-bottom: 3rem;
            line-height: 1.8;
            max-width: 550px;
            margin-left: auto;
            margin-right: auto;
        }

        .error-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
            margin-bottom: 4rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .btn-404 {
            padding: 14px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
            border: 2px solid transparent;
            flex: 1 1 140px;
        }

        .btn-404.btn-primary {
            flex: 2 1 200px;
        }


        .btn-primary {
           
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        [data-theme="light"] .btn-primary {
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(57, 219, 191, 0.3);
            filter: brightness(1.05);
            color: #0e1019;
        }

        .btn-outline {
            background-color: transparent;
            border-color:  rgba(57, 219, 191, 0.3);
            color: var(--text-primary);
        }

        .btn-outline:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            transform: translateY(-5px);
            background-color: rgba(57, 219, 191, 0.05);
        }

        .error-url {
            font-size: 0.95rem;
            color: var(--text-secondary);
            background: rgba(255, 255, 255, 0.03);
            padding: 10px 20px;
            border-radius: 50px;
            display: inline-block;
        }

        [data-theme="light"] .error-url {
            background: rgba(0, 0, 0, 0.03);
        }

        .error-url span {
            color: var(--text-primary);
            font-family: 'Courier New', Courier, monospace;
            margin-right: 5px;
            direction: ltr;
            display: inline-block;
        }

        .theme-switcher {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        .action-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-md);
        }

        .action-btn:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            transform: scale(1.1);
        }

        @media (max-width: 600px) {
            .error-actions {
                flex-direction: column;
                align-items: stretch;
                padding: 0 2rem;
            }
            .btn-404 {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <main class="error-page">
        <div class="error-container">
            <div class="logo-top">
                <a href="<?php echo BASE_PATH; ?>/home">
                    <?php
                    $site_logo = BASE_PATH . '/assets/images/logo-font.png';
                    $site_favicon = BASE_PATH . '/assets/images/logo-font.png';
                    $site_version = '1.0.0';
                    require_once 'db.php';
                    if (isset($pdo)) {
                        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM api_settings WHERE setting_key IN ('site_logo', 'site_favicon', 'site_version')");
                        $stmt->execute();
                        $res = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                        if (isset($res['site_logo'])) $site_logo = BASE_PATH . '/assets/images/' . $res['site_logo'];
                        if (isset($res['site_favicon'])) $site_favicon = BASE_PATH . '/assets/images/' . $res['site_favicon'];
                        if (isset($res['site_version'])) $site_version = $res['site_version'];
                    }
                    ?>
                    <img src="<?php echo htmlspecialchars($site_logo); ?>?v=<?php echo $site_version; ?>" alt="Hayya Shout" class="site-logo" style="max-width: 150px; margin-bottom: 2rem;">
                </a>
            </div>
            <div class="error-code">404</div>
            <h1 class="error-title">عذرًا، الصفحة غير موجودة</h1>
            <p class="error-message">
                يبدو أن الرابط الذي تحاول الوصول إليه غير متوفر أو تم نقله.<br>
                يمكنك العودة للرئيسية أو متابعة صفحة المباريات، الأخبار، الفيديوهات<br>
                والإنتقالات.
            </p>

            <div class="error-actions">
                <a href="<?php echo BASE_PATH; ?>/home" class="btn-404 btn-primary">
                    الصفحة الرئيسية
                </a>
            </div>

            <div class="error-url">
                الرابط المطلوب: <span><?php 
                    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
                    $host = htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'localhost', ENT_QUOTES, 'UTF-8');
                    $uri = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8');
                    echo $protocol . "://" . $host . $uri;
                ?></span>
            </div>
        </div>
    </main>

    <!-- JS -->
    <script src="<?php echo BASE_PATH; ?>/api-config.php?v=<?php echo $site_version; ?>"></script>
    <script src="<?php echo BASE_PATH; ?>/assets/js/auth-helper.js?v=<?php echo $site_version; ?>"></script>
</body>

</html>
