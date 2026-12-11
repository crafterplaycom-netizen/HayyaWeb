<?php 
require_once 'init.php';
// Include advanced security library
require_once 'login/security.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Haya Cloud APIs للمطورين - بيانات مباريات ونتائج حية Api مجاني - <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?></title>
    <meta name="description" content="احصل على خدمة Haya Cloud APIs من <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?>.Api مجاني بيانات حية للمباريات بث مباشر، جداول الترتيب، ونتائج لحظية لجميع البطولات. خطط تبدأ من مجاناً. Api مجاني <?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?>">

    <!-- Structured Data (JSON-LD) -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [{
        "@type": "ListItem",
        "position": 1,
        "name": "الرئيسية",
        "item": "<?php echo (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']); ?>/"
      },{
        "@type": "ListItem",
        "position": 2,
        "name": "API للمطورين"
      }]
    }
    </script>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "<?php echo htmlspecialchars($app_name); ?> Sports API",
      "operatingSystem": "Web, iOS, Android",
      "applicationCategory": "DeveloperApplication",
      "offers": [
        { "@type": "Offer", "price": "0", "priceCurrency": "USD", "name": "Free" },
        { "@type": "Offer", "price": "3", "priceCurrency": "USD", "name": "Pro" },
        { "@type": "Offer", "price": "5", "priceCurrency": "USD", "name": "Premium" }
      ],
      "description": "واجهة برمجة تطبيقات (API) رياضية توفر بيانات كرة القدم المباشرة والنتائج والجداول للمطورين."
    }
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&family=Outfit:wght@700;900&display=swap" rel="stylesheet">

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
        /* ========== API Page ========== */
        .api-page {
            padding: 3rem 0 5rem;
            min-height: calc(100vh - 200px);
            overflow-x: hidden;
        }

        /* Hero Header */
        .api-hero {
            text-align: center;
            margin-bottom: 4rem;
            animation: fadeInUp 0.7s ease-out;
        }

        .api-hero-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), #2ebd85);
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            box-shadow: 0 8px 30px rgba(57, 219, 191, 0.3);
        }

        .api-hero-icon i {
            font-size: 2.2rem;
            color: #0e1019;
        }

        .api-hero h1 {
            font-size: 2.8rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 1rem;
            line-height: 1.3;
        }

        .api-hero h1 span {
            background: linear-gradient(135deg, var(--primary-color), #2ebd85);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .api-hero p {
            font-size: 1.15rem;
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.8;
        }

        /* ========== Pricing Grid ========== */
        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            max-width: 1100px;
            margin: 0 auto;
            align-items: stretch;
        }

        /* Pricing Card */
        .pricing-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: fadeInUp 0.7s ease-out backwards;
        }

        .pricing-card:nth-child(1) { animation-delay: 0.1s; }
        .pricing-card:nth-child(2) { animation-delay: 0.25s; }
        .pricing-card:nth-child(3) { animation-delay: 0.4s; }

        .pricing-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }

        /* Popular / Recommended Card */
        .pricing-card.popular {
            border-color: var(--yssColor);        }

        .pricing-card.popular::before {
            content: 'الأكثر طلباً';
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--yssColor);
            color: #fff;
            font-size: 0.75rem;
            font-weight: 800;
            padding: 4px 18px;
            border-radius: 50px;
            white-space: nowrap;
            z-index: 10;        }

        /* ========== New Card Header Styles ========== */
        .pricing-card {
            padding-top: 0 !important;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .card-header-v2 {
            position: relative;
            height: 100px; /* Increased height */
            display: flex;
            align-items: center;
            margin-top: 1rem; /* Space from top */
            margin-right: -2rem;
            margin-left: -2rem;
            margin-bottom: 1rem;
            overflow: hidden;
            border-radius: 20px 20px 0 0;
        }

        .plan-badge-v2 {
            position: relative;
            z-index: 2;
            padding: 12px 30px 12px 45px;
            font-weight: 800;
            font-size: 1.15rem;
            color: #0e1019;
            border-radius: 0 50px 50px 0;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 10px 0 20px rgba(0, 0, 0, 0.15);
        }

        [dir="rtl"] .plan-badge-v2 {
            border-radius: 50px 0 0 50px;
            padding: 12px 45px 12px 30px;
            box-shadow: -10px 0 20px rgba(0, 0, 0, 0.15);
        }

        .bg-number-v2 {
            position: absolute;
            right: 20px; /* Moved to right */
            top: 50%;
            transform: translateY(-50%) skewX(15deg); /* Flipped skew */
            font-size: 9rem;
            font-weight: 900;
            color: var(--text-primary);
            opacity: 0.04;
            line-height: 1;
            z-index: 1;
            pointer-events: none;
            font-family: 'Outfit', sans-serif;
            letter-spacing: -5px;
        }

        [dir="rtl"] .bg-number-v2 {
            right: auto;
            left: 20px; /* Moved to left for RTL */
            transform: translateY(-50%) skewX(-15deg); /* Flipped skew for RTL */
        }

        .plan-free .plan-badge-v2 {
            background: linear-gradient(135deg, var(--primary-color), #2ebd85);
        }

        .plan-pro .plan-badge-v2 {
            background: var(--yssColor);
            color: #fff;
        }

        .plan-premium .plan-badge-v2 {
            background: linear-gradient(135deg, #f59e0b, #fbbf24);
            color: #ffffffff;
        }

        .plan-desc-v2 {
            font-size: 0.95rem;
            color: var(--text-secondary);
            margin-bottom: 2rem;
            font-weight: 500;
        }

        /* Price Style Update */
        .price-row-v2 {
            display: flex;
            align-items: baseline;
            gap: 10px;
            margin-bottom: 0.2rem;
        }

        .price-amount-v2 {
            font-size: 3rem;
            font-weight: 900;
            color: var(--text-primary);
            line-height: 1;
        }

        .price-currency-v2 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-secondary);
        }

        .price-period-v2 {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        /* Features List */
        .features-list {
            list-style: none;
            padding: 0;
            margin: 0 0 2rem 0;
            flex-grow: 1;
        }

        .features-list li {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.6rem 0;
            font-size: 0.9rem;
            color: var(--text-secondary);
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        }

        [data-theme="light"] .features-list li {
            border-bottom-color: rgba(0, 0, 0, 0.04);
        }

        .features-list li:last-child {
            border-bottom: none;
        }

        .features-list li i {
            font-size: 0.75rem;
            width: 20px;
            text-align: center;
            flex-shrink: 0;
        }

        .features-list li i.fa-check {
            color: #2ebd85;
        }

        .features-list li i.fa-xmark {
            color: #f6465d;
            opacity: 0.5;
        }

        .features-list li.disabled {
            opacity: 0.4;
            text-decoration: line-through;
        }

        .token-badge {
            display: inline-block;
            background: rgba(57, 219, 191, 0.1);
            color: var(--primary-color);
            font-size: 0.75rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 6px;
            margin-left: 0.3rem;
        }

        .plan-pro .token-badge {
            background: rgba(99, 102, 241, 0.1);
            color: #818cf8;
        }

        .plan-premium .token-badge {
            background: rgba(251, 191, 36, 0.1);
            color: #fbbf24;
        }

        .live-badge {
            display: inline-block;
            background: rgba(246, 70, 93, 0.1);
            color: #f6465d;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 4px;
            margin-left: 0.3rem;
            text-transform: uppercase;
        }

        /* CTA Button */
        .plan-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            width: 100%;
            padding: 1rem;
            border-radius: 12px;
            border: none;
            font-size: 1rem;
            font-weight: 700;
            font-family: var(--font-family);
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .plan-btn.btn-outline-primary {
            background: transparent;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
        }

        .plan-btn.btn-outline-primary:hover {
            background: var(--primary-color);
            color: #0e1019;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(57, 219, 191, 0.3);
        }

        .plan-btn.btn-primary {
            background: var(--yssColor);
            color: #fff;
            border: 2px solid transparent;
        }

        .plan-btn.btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px var(--yssColor);
            filter: brightness(1.08);
        }

        .plan-btn.btn-premium {
            background: linear-gradient(135deg, #f59e0b, #fbbf24);
            color: #ffffffff;
            border: 2px solid transparent;
        }

        .plan-btn.btn-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(251, 191, 36, 0.4);
            filter: brightness(1.08);
        }

        /* ========== Info Section ========== */
        .api-info-header {
            text-align: center;
            margin: 6rem auto 3rem;
        }

        .api-info-header h2 {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--text-primary);
        }

        .api-stats {
            background: linear-gradient(135deg, var(--yssColor), #2ebd85);
            padding: 4rem 0;
            width: 100%;
            margin-top: 2rem;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            display: flex;
            align-items: center;
            position: relative;
        }

        .api-stats::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect fill="white" fill-opacity="0.03" x="0" y="0" width="100" height="100"/></svg>');
            opacity: 0.15;
            pointer-events: none;
            z-index: 1;
        }

        .api-stats-inner {
            display: flex;
            align-items: center;
            justify-content: space-around;
            max-width: 1100px; /* Matches pricing grid */
            width: 100%;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
            z-index: 2;
        }

        .api-stat {
            flex: 1;
            text-align: center;
            position: relative;
        }

        .api-stat:not(:first-child)::before {
            content: '';
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            width: 1px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
        }

        [dir="ltr"] .api-stat:not(:first-child)::before {
            right: auto;
            left: 0;
        }

        .api-stat-value {
            font-size: 3.5rem;
            font-weight: 900;
            color: #fff;
            line-height: 1;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-family: 'Outfit', sans-serif;
            direction: ltr; /* Ensure symbols like < and % stay in place */
        }

        .api-stat-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.9);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        @media (max-width: 768px) {
            .api-stats-inner {
                flex-direction: column;
                gap: 3rem;
            }
            .api-stat:not(:first-child)::before {
                width: 80px;
                height: 1px;
                top: -1.5rem;
                right: 50%;
                transform: translateX(50%);
            }
        }

        /* ========== Animations ========== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ========== Responsive ========== */
        @media (max-width: 1024px) {
            .pricing-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 1rem;
            }

            .pricing-card {
                padding: 2rem 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .pricing-grid {
                grid-template-columns: 1fr;
                max-width: 420px;
            }

            .api-hero h1 {
                font-size: 2rem;
            }

            .pricing-card.popular {
                order: -1;
            }

            .api-stats {
                gap: 2rem;
            }
        }

        @media (max-width: 480px) {
            .api-page {
                padding: 2rem 0 3rem;
            }

            .api-hero {
                margin-bottom: 2.5rem;
            }

            .api-hero h1 {
                font-size: 1.7rem;
            }

            .pricing-card {
                padding: 1.8rem 1.3rem;
                border-radius: 16px;
            }

            .price-amount {
                font-size: 2.5rem;
            }

            .api-stats {
                gap: 1.5rem;
            }
        }

        /* ========== Contact Modal Styles ========== */
        .contact-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(14, 16, 25, 0.85);
            backdrop-filter: blur(10px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .contact-modal-overlay.active {
            display: flex;
            opacity: 1;
        }

        .contact-modal {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 30px;
            padding: 3rem;
            max-width: 450px;
            width: 100%;
            text-align: center;
            position: relative;
            transform: translateY(30px);
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .contact-modal-overlay.active .contact-modal {
            transform: translateY(0);
        }

        .contact-modal-close {
            position: absolute;
            top: 20px;
            left: 20px;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.3s ease;
        }

        .contact-modal-close:hover {
            background: rgba(246, 70, 93, 0.1);
            color: #f6465d;
            transform: rotate(90deg);
        }

        .contact-modal h3 {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }

        .contact-modal p {
            color: var(--text-secondary);
            font-size: 1rem;
            margin-bottom: 2.5rem;
            line-height: 1.6;
        }

        .contact-options {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.2rem;
        }

        .contact-option {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding: 1.2rem 2rem;
            border-radius: 20px;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.03);
        }

        .contact-option::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: currentColor;
            opacity: 0.05;
            transition: opacity 0.3s ease;
        }

        .contact-option:hover::before {
            opacity: 0.1;
        }

        .contact-option:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .contact-option i {
            font-size: 2rem;
        }

        .contact-option .option-info {
            text-align: right;
        }

        .contact-option .option-title {
            display: block;
            font-weight: 800;
            font-size: 1.1rem;
            color: var(--text-primary);
        }

        .contact-option .option-desc {
            display: block;
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-top: 2px;
        }

        .option-whatsapp {
            color: #25D366;
            background: rgba(37, 211, 102, 0.02);
        }

        .option-telegram {
            color: #0088cc;
            background: rgba(0, 136, 204, 0.02);
        }

        /* ========== API Extra Sections ========== */
        .api-extra-info {
            padding: 6rem 0;
            background: var(--body-bg);
        }

        .section-title-v3 {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-title-v3 h2 {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 1.2rem;
        }

        .section-title-v3 p {
            color: var(--text-secondary);
            font-size: 1.1rem;
            max-width: 650px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .features-grid-v2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            max-width: 1100px;
            margin: 0 auto;
        }

        .feature-box-v2 {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            padding: 2rem 1.8rem;
            border-radius: 20px;
            transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }

        .feature-box-v2:hover {
            transform: translateY(-5px);
            border-color: var(--yssColor);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .feature-icon-v2 {
            width: 50px;
            height: 50px;
            background: rgba(57, 219, 191, 0.1);
            color: var(--yssColor);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 0.2rem;
        }

        .feature-box-v2 h3 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .feature-box-v2 p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            line-height: 1.6;
        }

        /* FAQ Section */
        .faq-section {
            max-width: 850px;
            margin: 8rem auto 0;
        }

        .faq-item {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            margin-bottom: 1.2rem;
            transition: all 0.3s ease;
        }

        .faq-question {
            padding: 1.8rem;
            font-weight: 700;
            color: var(--text-primary);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.1rem;
        }

        .faq-question i {
            transition: transform 0.3s ease;
            font-size: 0.9rem;
            opacity: 0.6;
        }

        .faq-answer {
            padding: 0 1.8rem 1.8rem;
            color: var(--text-secondary);
            font-size: 1rem;
            line-height: 1.7;
            display: none;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding-top: 1.5rem;
        }

        .faq-item.active {
            border-color: rgba(57, 219, 191, 0.3);
            background: rgba(57, 219, 191, 0.02);
        }

        .faq-item.active .faq-answer {
            display: block;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        @media (max-width: 768px) {
            .section-title-v3 h2 { font-size: 1.8rem; }
            .feature-box-v2 { padding: 2rem; }
            .api-extra-info { padding: 4rem 0; }
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <main class="api-page">
        <div class="container">

            <!-- Hero -->
            <div class="api-hero">
                <div class="api-hero-icon">
                    <i class="fa-solid fa-code"></i>
                </div>
                <h1>خدمة <span>Haya Cloud APIs</span> للمطورين</h1>
                <p>بيانات رياضية دقيقة ومباشرة لتطبيقاتك ومشاريعك. اختر الخطة المناسبة وابدأ الآن.</p>
            </div>

            <!-- Pricing Cards -->
            <div class="pricing-grid">

                <!-- Plan 1: Free -->
                <div class="pricing-card plan-free">
                    <div class="card-header-v2">
                        <div class="plan-badge-v2">
                            <i class="fa-solid fa-rocket"></i>
                            <span>المجانية</span>
                        </div>
                        <div class="bg-number-v2">01</div>
                    </div>
                    
                    <div class="price-row-v2">
                        <span class="price-amount-v2" style="color: var(--primary-color);">0</span>
                        <span class="price-currency-v2">USD</span>
                    </div>
                    <div class="price-period-v2">صلاحية 48 ساعة</div>

                    <ul class="features-list">
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span><span class="token-badge">4,500</span> توكن / 48 ساعة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>مباريات اليوم</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>تفاصيل المباراة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>تغطية 90% من المباريات العالمية</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>مباريات الأيام القادمة</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>التشكيلة (Lineups)</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>أحداث المباراة</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>جداول الترتيب</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>إحصائيات المباراة</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>المواجهات السابقة (H2H)</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>الأخبار الرياضية</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>فيديو البث المباشر للمباريات</span>
                        </li>
                    </ul>

                    <a href="javascript:void(0)" onclick="openContactModal()" class="plan-btn btn-outline-primary">
                        ابدأ مجاناً
                    </a>
                </div>

                <!-- Plan 2: Pro -->
                <div class="pricing-card plan-pro popular">
                    <div class="card-header-v2">
                        <div class="plan-badge-v2">
                            <i class="fa-solid fa-bolt-lightning"></i>
                            <span>الاحترافية</span>
                        </div>
                        <div class="bg-number-v2">02</div>
                    </div>

                    <div class="price-row-v2">
                        <span class="price-amount-v2">3</span>
                        <span class="price-currency-v2">USD</span>
                    </div>
                    <div class="price-period-v2">شهرياً</div>

                    <ul class="features-list">
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span><span class="token-badge">∞</span> توكن غير محدود</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>مباريات اليوم</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>مباريات الأيام القادمة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>تفاصيل المباراة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>التشكيلة (Lineups)</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>أحداث المباراة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>جداول الترتيب</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>إحصائيات المباراة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>المواجهات السابقة (H2H)</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>الأخبار الرياضية</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>تغطية 90% من المباريات العالمية</span>
                        </li>
                        <li class="disabled">
                            <i class="fa-solid fa-xmark"></i>
                            <span>فيديو البث المباشر للمباريات</span>
                        </li>
                    </ul>

                    <a href="javascript:void(0)" onclick="openContactModal()" class="plan-btn btn-primary">
                        اشترك الآن
                    </a>
                </div>

                <!-- Plan 3: Premium -->
                <div class="pricing-card plan-premium">
                    <div class="card-header-v2">
                        <div class="plan-badge-v2">
                            <i class="fa-solid fa-gem"></i>
                            <span>المميزة</span>
                        </div>
                        <div class="bg-number-v2">03</div>
                    </div>

                    <div class="price-row-v2">
                        <span class="price-amount-v2">5</span>
                        <span class="price-currency-v2">USD</span>
                    </div>
                    <div class="price-period-v2">شهرياً</div>

                    <ul class="features-list">
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span><span class="token-badge">∞</span> توكن غير محدود</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>مباريات اليوم</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>مباريات الأيام القادمة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>تفاصيل المباراة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>التشكيلة (Lineups)</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>أحداث المباراة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>جداول الترتيب</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>إحصائيات المباراة</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>المواجهات السابقة (H2H)</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>الأخبار الرياضية</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>تغطية 90% من المباريات العالمية</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span><span class="live-badge"><i class="fa-solid fa-circle" style="font-size: 0.5rem;"></i> Live</span> فيديو البث المباشر للمباريات</span>
                        </li>
                    </ul>

                    <a href="javascript:void(0)" onclick="openContactModal()" class="plan-btn btn-premium">
                        اشترك الآن
                    </a>
                </div>

            </div>
        </div> <!-- End container -->

        <!-- Info Header -->
        <div class="api-info-header container">
            <h2>لماذا تختار مجموعتنا؟</h2>
        </div>

        <!-- Info Section (Full Width Bar) -->
        <div class="api-stats">
            <div class="api-stats-inner">
                <div class="api-stat">
                    <div class="api-stat-value">
                        <span>+</span><span class="stat-counter" data-target="150">0</span>
                    </div>
                    <div class="api-stat-label">دوري وبطولة</div>
                </div>
                <div class="api-stat">
                    <div class="api-stat-value">
                        <span>-</span><span class="stat-counter" data-target="200">0</span><span>ms</span>
                    </div>
                    <div class="api-stat-label">زمن الاستجابة</div>
                </div>
                <div class="api-stat">
                    <div class="api-stat-value">
                        <span class="stat-counter" data-target="99" data-decimals="1">0</span><span>.9%</span>
                    </div>
                    <div class="api-stat-label">وقت التشغيل</div>
                </div>
                <div class="api-stat">
                    <div class="api-stat-value">
                        <span class="stat-counter" data-target="24">0</span><span>/7</span>
                    </div>
                    <div class="api-stat-label">دعم فني</div>
                </div>
            </div>
        </div>

        <!-- Extra Content Section -->
        <section class="api-extra-info">
            <div class="container">
                
                <!-- Features Grid -->
                <div class="section-title-v3">
                    <h2>ماذا ستحصل عليه أيضاً؟</h2>
                    <p>أدوات قوية وتقنيات متطورة مصممة لمساعدتك على بناء تطبيقات رياضية استثنائية.</p>
                </div>

                <div class="features-grid-v2">
                    <div class="feature-box-v2">
                        <div class="feature-icon-v2"><i class="fa-solid fa-bolt"></i></div>
                        <h3>تحديثات لحظية</h3>
                        <p>بيانات متدفقة بسرعة فائقة تضمن حصول مستخدميك على النتائج فور حدوثها في الملعب، مع زمن تأخير شبه معدوم.</p>
                    </div>
                    <div class="feature-box-v2">
                        <div class="feature-icon-v2"><i class="fa-solid fa-shield-halved"></i></div>
                        <h3>استقرار 99.9%</h3>
                        <p>بنية تحتية سحابية موزعة تضمن تشغيل خدمتك على مدار الساعة، حتى في أوقات الذروة وأكثر المباريات شهرة.</p>
                    </div>
                    <div class="feature-box-v2">
                        <div class="feature-icon-v2"><i class="fa-solid fa-file-code"></i></div>
                        <h3>تنسيق JSON سهل</h3>
                        <p>بيانات منظمة وواضحة بتنسيق JSON، مما يسهل عليك دمجها في مشروعك باستخدام أي لغة برمجة تفضلها.</p>
                    </div>
                    <div class="feature-box-v2">
                        <div class="feature-icon-v2"><i class="fa-solid fa-headset"></i></div>
                        <h3>دعم فني متخصص</h3>
                        <p>فريقنا التقني متواجد دائماً لمساعدتك في استكشاف الأخطاء وتقديم النصائح البرمجية لتحسين أداء تطبيقك.</p>
                    </div>
                </div>

                <!-- FAQ -->
                <div class="faq-section">
                    <div class="section-title-v3">
                        <h2>الأسئلة الشائعة</h2>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">هل يمكنني تجربة الخدمة قبل الاشتراك؟ <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="faq-answer">نعم، نوفر خطة مجانية تتيح لك تجربة الميزات الأساسية للـ API لمدة 48 ساعة للتأكد من جودة البيانات وسرعتها قبل الالتزام بأي خطة مدفوعة.</div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">كيف أحصل على مفتاح الـ API الخاص بي؟ <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="faq-answer">بعد اختيار الخطة المناسبة، تواصل معنا عبر واتساب أو تليجرام. يقوم فريقنا بتفعيل حسابك وتزويدك بمفتاح API فريد بلوحة تحكم خاصة.</div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">ما هي الدوريات التي تغطيها خدمة الـ API؟ <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="faq-answer">نغطي أكثر من 150 دوري وبطولة حول العالم، بما في ذلك الدوريات الخمس الكبرى، دوري أبطال أوروبا، والبطولات العربية والآسيوية الرئيسية.</div>
                    </div>
                </div>

            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>

    <!-- JS -->
    <script src="assets/js/script.js?v=<?php echo $site_version; ?>"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const counters = document.querySelectorAll('.stat-counter');
            
            const animateCounter = (counter) => {
                const target = +counter.getAttribute('data-target');
                const duration = 1500; // 1.5 seconds
                const start = 0;
                let startTime = null;

                const step = (timestamp) => {
                    if (!startTime) startTime = timestamp;
                    const progress = Math.min((timestamp - startTime) / duration, 1);
                    const current = Math.floor(progress * (target - start) + start);
                    counter.innerText = current;
                    
                    if (progress < 1) {
                        window.requestAnimationFrame(step);
                    } else {
                        counter.innerText = target;
                    }
                };
                
                window.requestAnimationFrame(step);
            };

            const observerOptions = {
                threshold: 0.5
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            counters.forEach(counter => observer.observe(counter));
        });

        // FAQ Toggle Logic
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const item = question.parentElement;
                
                // Optional: Close other items
                document.querySelectorAll('.faq-item').forEach(otherItem => {
                    if (otherItem !== item) otherItem.classList.remove('active');
                });

                item.classList.toggle('active');
            });
        });
    </script>

    <!-- Contact Modal -->
    <div id="contact-modal" class="contact-modal-overlay">
        <div class="contact-modal">
            <div class="contact-modal-close" onclick="closeContactModal()">
                <i class="fa-solid fa-xmark"></i>
            </div>
            
            <h3>تواصل معنا للاشتراك</h3>
            <p>اختر الوسيلة المفضلة لديك للتواصل مع فريقنا وتفعيل حسابك فوراً.</p>
            
            <?php 
                $wa_raw = $id_settings['social_whatsapp'] ?? '';
                $wa_clean = preg_replace('/[^0-9]/', '', $wa_raw);
                $whatsapp_url = "https://wa.me/" . $wa_clean;
                $telegram_url = "https://t.me/+" . $wa_clean;
            ?>

            <div class="contact-options">
                <a href="<?php echo htmlspecialchars($whatsapp_url); ?>" target="_blank" class="contact-option option-whatsapp">
                    <i class="fa-brands fa-whatsapp"></i>
                    <div class="option-info">
                        <span class="option-title">تواصل عبر واتساب</span>
                        <span class="option-desc">رد سريع وتفعيل فوري</span>
                    </div>
                </a>

                <a href="<?php echo htmlspecialchars($telegram_url); ?>" target="_blank" class="contact-option option-telegram">
                    <i class="fa-brands fa-telegram"></i>
                    <div class="option-info">
                        <span class="option-title">تواصل عبر تليجرام</span>
                        <span class="option-desc">دعم فني متخصص</span>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script>
        function openContactModal() {
            const modal = document.getElementById('contact-modal');
            modal.style.display = 'flex';
            setTimeout(() => modal.classList.add('active'), 10);
            document.body.style.overflow = 'hidden';
        }

        function closeContactModal() {
            const modal = document.getElementById('contact-modal');
            modal.classList.remove('active');
            setTimeout(() => {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }, 300);
        }

        // Close on overlay click
        document.getElementById('contact-modal').addEventListener('click', function(e) {
            if (e.target === this) closeContactModal();
        });
    </script>

</body>

</html>
