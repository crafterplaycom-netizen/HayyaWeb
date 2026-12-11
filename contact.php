<?php 
ob_start();
require_once 'init.php'; 

$success_msg = $_SESSION['contact_success'] ?? "";
$error_msg = $_SESSION['contact_error'] ?? "";
unset($_SESSION['contact_success'], $_SESSION['contact_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Detect AJAX
    $is_ajax = (isset($_POST['ajax']) && $_POST['ajax'] === '1');

    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
    
    $status = 'error';
    $msg = 'حدث خطأ غير متوقع';

    if ($name && $email && $message) {
        try {
            // Check if table exists or handle generic error
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $subject, $message])) {
                $status = 'success';
                $msg = "تم استلام رسالتك بنجاح! شكراً لتواصلك معنا.";
            } else {
                $msg = "عذراً، حدث خطأ أثناء إرسال الرسالة.";
            }
        } catch (PDOException $e) {
            $msg = "خطأ في قاعدة البيانات: " . $e->getMessage();
        }
    } else {
        $msg = "يرجى التأكد من ملء جميع الحقول بشكل صحيح.";
    }

    // Return JSON if AJAX
    if ($is_ajax) {
        if (ob_get_length()) ob_end_clean(); // Discard any previous output
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => $status, 'message' => $msg]);
        exit;
    }

    // Fallback for non-AJAX
    if ($status === 'success') {
        $_SESSION['contact_success'] = $msg;
    } else {
        $_SESSION['contact_error'] = $msg;
    }
    header("Location: contact.php");
    exit;
}

// Flush buffer for normal page load
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اتصل بنا - <?php echo htmlspecialchars($app_name); ?></title>
    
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
</head>    
    <style>
        .contact-page {
            padding: 4rem 0;
            min-height: 80vh;
        }

        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 3rem;
            margin-top: 2rem;
        }

        /* Side Info Card */
        .contact-info-card {
            background: linear-gradient(135deg, var(--card-bg), #1e293b);
            border-radius: var(--radius-lg);
            padding: 3rem;
            color: white;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            box-shadow: var(--shadow-lg);
        }

        .contact-info-card h2 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: var(--primary-color);
        }

        .info-detail {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .info-detail i {
            width: 50px;
            height: 50px;
            background: rgba(57, 219, 191, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            font-size: 1.5rem;
        }

        .info-detail div h4 {
            margin: 0;
            font-size: 1.1rem;
            color: var(--text-primary);
        }

        .info-detail div p {
            margin: 0;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        /* Form Card */
        .contact-form-card {
            background: var(--card-bg);
            border-radius: var(--radius-lg);
            padding: 3rem;
            box-shadow: var(--shadow-lg);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1.2rem;
            background: var(--bg-color);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            color: var(--text-primary);
            font-family: var(--font-family);
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(57, 219, 191, 0.1);
        }

        .submit-btn {
            width: 100%;
            padding: 1.2rem;
            background: var(--primary-color);
            color: #0e1019;
            border: none;
            border-radius: var(--radius-md);
            font-size: 1.1rem;
            font-weight: 800;
            font-family: var(--font-family);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            margin-top: 1rem;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(57, 219, 191, 0.3);
            filter: brightness(1.1);
        }

        .alert {
            padding: 1.2rem;
            border-radius: var(--radius-md);
            margin-bottom: 2rem;
            font-weight: 600;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #4ade80;
            border: 1px solid #22c55e;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid #ef4444;
        }

        .social-links-contact {
            margin-top: auto;
            display: flex;
            gap: 1rem;
        }

        .social-links-contact a {
            width: 45px;
            height: 45px;
            background: var(--bg-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            transition: var(--transition);
            border: 1px solid var(--border-color);
        }

        .social-links-contact a:hover {
            background: var(--primary-color);
            color: #0e1019;
            transform: translateY(-5px);
        }

        @media (max-width: 992px) {
            .contact-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .contact-form-card, .contact-info-card {
                padding: 1.5rem;
            }
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <main class="contact-page">
        <div class="container">
            <header style="text-align: center; margin-bottom: 3rem;">
                <h1 style="font-size: 2.5rem; font-weight: 800; color: var(--text-primary); margin-bottom: 1rem;">اتصل بنا</h1>
                <p class="text-secondary">يسعدنا دائماً سماع تعليقاتكم واقتراحاتكم</p>
            </header>

            <div class="contact-container">
                <!-- Info Section -->
                <div class="contact-info-card">
                    <div>
                        <h2>لنبقى على اتصال</h2>
                        <p style="color: var(--text-secondary); opacity: 0.8;">فريقنا متاح للرد على أي استفسارات تخص الشراكات، الإعلانات، أو المساعدة التقنية.</p>
                    </div>

                    <div class="info-detail">
                        <i class="fa-solid fa-envelope"></i>
                        <div>
                            <h4>البريد الإلكتروني</h4>
                            <p><?php echo !empty($social_links['gmail']) ? htmlspecialchars($social_links['gmail']) : 'support@' . $_SERVER['HTTP_HOST']; ?></p>
                        </div>
                    </div>

                    <div class="info-detail">
                        <i class="fa-solid fa-clock"></i>
                        <div>
                            <h4>ساعات العمل</h4>
                            <p>طوال أيام الأسبوع (تغطية 24 ساعة)</p>
                        </div>
                    </div>

                    <div class="social-links-contact">
                        <?php if (!empty($social_links['whatsapp'])): ?>
                            <a href="<?php echo htmlspecialchars($social_links['whatsapp']); ?>" target="_blank"><i class="fa-brands fa-whatsapp"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($social_links['tiktok'])): ?>
                            <a href="<?php echo htmlspecialchars($social_links['tiktok']); ?>" target="_blank"><i class="fa-brands fa-tiktok"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($social_links['instagram'])): ?>
                            <a href="<?php echo htmlspecialchars($social_links['instagram']); ?>" target="_blank"><i class="fa-brands fa-instagram"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($social_links['facebook'])): ?>
                            <a href="<?php echo htmlspecialchars($social_links['facebook']); ?>" target="_blank"><i class="fa-brands fa-facebook-f"></i></a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Form Section -->
                <div class="contact-form-card">
                    <form id="contactForm" action="contact.php" method="POST">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="form-group">
                                <label for="name">الاسم الكامل</label>
                                <input type="text" id="name" name="name" class="form-control" placeholder="أدخل اسمك" required>
                            </div>
                            <div class="form-group">
                                <label for="email">البريد الإلكتروني</label>
                                <input type="email" id="email" name="email" class="form-control" placeholder="example@mail.com" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="subject">الموضوع</label>
                            <input type="text" id="subject" name="subject" class="form-control" placeholder="كيف يمكننا مساعدتك؟">
                        </div>

                        <div class="form-group">
                            <label for="message">الرسالة</label>
                            <textarea id="message" name="message" class="form-control" rows="6" placeholder="اكتب رسالتك هنا..." required></textarea>
                        </div>

                        <button type="submit" class="submit-btn">
                            <span>إرسال الرسالة</span> <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

    <!-- JS -->
    <script src="assets/js/script.js?v=<?php echo $site_version; ?>"></script>

    <!-- AJAX Form Logic -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('contactForm');
            const submitBtn = form.querySelector('.submit-btn');
            const originalBtnContent = submitBtn.innerHTML;

            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                // Check if notificationManager is ready
                if (!window.notificationManager) {
                    console.error('Notification Manager not loaded');
                    alert('جاري تحميل الخدمات، يرجى المحاولة مرة أخرى.');
                    return;
                }

                // UI Loading State
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري الإرسال...';

                const formData = new FormData(form);
                formData.append('ajax', '1'); // Force AJAX detection

                try {
                    const response = await fetch('contact', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    // Parse JSON safely
                    const text = await response.text();
                    let result;
                    try {
                        result = JSON.parse(text);
                    } catch (e) {
                        console.error('Invalid JSON:', text);
                        throw new Error('استجابة غير صالحة من الخادم');
                    }

                    if (result.status === 'success') {
                        window.notificationManager.showToast(result.message, 'success');
                        form.reset();
                    } else {
                        window.notificationManager.showToast(result.message, 'error');
                    }

                } catch (error) {
                    console.error('Error:', error);
                    window.notificationManager.showToast('حدث خطأ في الاتصال، يرجى المحاولة لاحقاً.', 'error');
                } finally {
                    // Reset Button
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnContent;
                }
            });

            // Handle Server-Side Flash Messages (for fallback or first load)
            <?php if ($success_msg): ?>
                setTimeout(() => window.notificationManager && window.notificationManager.showToast("<?php echo $success_msg; ?>", 'success'), 500);
            <?php endif; ?>

            <?php if ($error_msg): ?>
                setTimeout(() => window.notificationManager && window.notificationManager.showToast("<?php echo $error_msg; ?>", 'error'), 500);
            <?php endif; ?>
        });
    </script>

</body>
</html>
