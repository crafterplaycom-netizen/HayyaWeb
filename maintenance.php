<!DOCTYPE html>
<?php http_response_code(503); ?>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموقع تحت الصيانة | <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        .maintenance-page {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            text-align: center;
            background-color: var(--bg-color, #0f172a);
        }

        .maintenance-container {
            max-width: 700px;
            width: 100%;
            animation: fadeIn 0.8s ease-out;
            position: relative;
            z-index: 1000000;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .maintenance-icon {
            font-size: clamp(80px, 15vw, 120px);
            color: var(--primary-color);
            margin-bottom: 2rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }

        .maintenance-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
        }

        .maintenance-message {
            font-size: 1.2rem;
            color: var(--text-secondary);
            margin-bottom: 3rem;
            line-height: 1.8;
            max-width: 550px;
            margin-left: auto;
            margin-right: auto;
        }

        .social-links {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 2rem;
        }

        .social-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s ease;
            text-decoration: none;
            border: 1px solid var(--border-color);
        }

        .social-btn:hover {
            background: var(--primary-color);
            color: #111;
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(57, 219, 191, 0.3);
        }
    </style>
</head>

<body>

    <main class="maintenance-page">
        <div class="maintenance-container">
            <div class="logo-top">
                <?php
                if (!isset($pdo)) {
                    require_once 'db.php';
                }
                
                // Fetch settings if not already available (standalone mode)
                if (!isset($site_logo) || !isset($app_name) || !isset($site_version)) {
                    $site_logo = 'assets/images/logo-font.png'; 
                    $app_name = 'هيا شوت';
                    $site_version = '1.0.0';
                    if (isset($pdo)) {
                        try {
                            $stmt = $pdo->query("SELECT setting_key, setting_value FROM api_settings WHERE setting_key IN ('site_logo', 'app_name_ar', 'site_version')");
                            $id_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                            if (isset($id_settings['site_logo'])) $site_logo = $id_settings['site_logo'];
                            if (isset($id_settings['app_name_ar'])) $app_name = $id_settings['app_name_ar'];
                            $site_version = $id_settings['site_version'] ?? '1.0.0';
                        } catch (Exception $e) {}
                    }
                }
                ?>
                <img src="<?php echo htmlspecialchars($site_logo ?? 'assets/images/logo-font.png'); ?>?v=<?php echo $site_version; ?>" alt="Logo" class="site-logo" style="max-width: 180px; margin-bottom: 3rem;">
            </div>
            
            <div class="maintenance-icon">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>
            
            <h1 class="maintenance-title">عذراً، الموقع تحت الصيانة</h1>
            <p class="maintenance-message">
                نحن نجري بعض التحسينات لتقديم تجربة أفضل لكم.<br>
                سنعود قريباً جداً، شكراً لتفهمكم وصبركم.
            </p>

            <div class="social-links">
                <a href="#" class="social-btn"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" class="social-btn"><i class="fa-brands fa-twitter"></i></a>
                <a href="#" class="social-btn"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" class="social-btn"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>
    </main>

</body>

</html>
