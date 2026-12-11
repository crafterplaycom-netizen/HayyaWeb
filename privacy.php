<?php 
require_once 'init.php'; 
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سياسة الخصوصية - <?php echo htmlspecialchars($app_name); ?></title>
    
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
            padding: 3rem;
            line-height: 2;
        }

        .page-header {
            margin-bottom: 3rem;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .info-content h2 {
            color: var(--text-primary);
            margin-top: 2rem;
            margin-bottom: 1rem;
            font-size: 1.5rem;
            border-right: 4px solid var(--primary-color);
            padding-right: 15px;
        }

        .info-content p {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
            font-size: 1.05rem;
        }

        .info-content ul {
            margin-bottom: 1.5rem;
            padding-right: 1.5rem;
        }

        .info-content li {
            list-style: disc;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }

        @media (max-width: 768px) {
            .info-card {
                padding: 1.5rem;
            }
            .page-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <main class="info-page">
        <div class="container">
            <header class="page-header">
                <h1>سياسة الخصوصية</h1>
                <p class="text-secondary">التزامنا بحماية خصوصيتك وبياناتك</p>
            </header>

            <div class="info-card">
                <div class="info-content">
                    <p>في <?php echo htmlspecialchars($app_name); ?>، نولي خصوصية زوارنا أهمية بالغة. توضح وثيقة سياسة الخصوصية هذه أنواع المعلومات الشخصية التي نجمعها وكيفية استخدامها.</p>

                    <h2>1. المعلومات التي نجمعها</h2>
                    <p>نحن لا نجمع أي معلومات شخصية حساسة عنك إلا إذا قمت بتقديمها طواعية عبر نماذج الاتصال أو عند التسجيل في الموقع. قد تشمل هذه المعلومات:</p>
                    <ul>
                        <li>الاسم والبريد الإلكتروني.</li>
                        <li>معلومات تقنية مثل عنوان IP ونوع المتصفح (لأغراض إحصائية وتأمين الموقع).</li>
                        <li>بيانات ملفات تعريف الارتباط (Cookies) لتحسين تجربة التصفح.</li>
                    </ul>

                    <h2>2. كيف نستخدم معلوماتك</h2>
                    <p>نستخدم المعلومات التي نجمعها للأغراض التالية:</p>
                    <ul>
                        <li>تحسين وتطوير خدمات الموقع.</li>
                        <li>تخصيص تجربة المستخدم وتوفير محتوى رياضي ملائم.</li>
                        <li>التواصل معك بخصوص أي استفسارات أو تحديثات هامة.</li>
                        <li>حماية الموقع من الأنشطة الضارة أو الاحتيالية.</li>
                    </ul>

                    <h2>3. ملفات تعريف الارتباط (Cookies)</h2>
                    <p>يستخدم <?php echo htmlspecialchars($app_name); ?> ملفات تعريف الارتباط لتخزين تفضيلات الزوار وتخصيص محتوى صفحة الويب بناءً على نوع المتصفح أو أي معلومات أخرى يرسلها الزائر.</p>

                    <h2>4. خدمات الطرف الثالث</h2>
                    <p>قد نستعين بشركات إعلان تابعة لأطراف ثالثة (مثل Google AdSense) لعرض الإعلانات عند زيارتك لموقعنا. قد تستخدم هذه الشركات معلومات حول زياراتك لهذا الموقع وللمواقع الأخرى من أجل تقديم إعلانات حول السلع والخدمات التي تهمك.</p>

                    <h2>5. حماية البيانات</h2>
                    <p>نحن نطبق إجراءات أمنية صارمة لحماية بياناتك من الوصول غير المصرح به أو الكشف عنها أو تغييرها. يتم تشفير جميع البيانات الحساسة ونقلها بشكل آمن.</p>

                    <h2>6. الموافقة</h2>
                    <p>باستخدامك لموقعنا، فإنك توافق على سياسة الخصوصية الخاصة بنا وتلتزم بشروطها.</p>

                    <h2>7. التعديلات</h2>
                    <p>نحتفظ بالحق في تحديث هذه السياسة في أي وقت. سيتم نشر أي تغييرات هنا مع تحديث تاريخ التعديل.</p>
                </div>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

    <!-- JS -->
    <script src="assets/js/script.js?v=<?php echo $site_version; ?>"></script>

</body>
</html>
