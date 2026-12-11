<?php
require_once '../init.php';
require_once 'security.php';

// Initialize CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';
$client_ip = get_client_ip();

// Fetch dynamic settings from database
$site_logo = BASE_PATH . '/assets/images/logo-font.png'; 
$site_favicon = BASE_PATH . '/assets/images/logo-font.png';
$app_name = 'هيا شوت';

if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM api_settings WHERE setting_key IN ('site_logo', 'site_favicon', 'app_name_ar')");
        $id_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        if (isset($id_settings['site_logo'])) $site_logo = BASE_PATH . '/assets/images/' . $id_settings['site_logo'];
        if (isset($id_settings['site_favicon'])) $site_favicon = BASE_PATH . '/assets/images/' . $id_settings['site_favicon'];
        if (isset($id_settings['app_name_ar'])) $app_name = $id_settings['app_name_ar'];
    } catch (Exception $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        http_response_code(403);
        die('عملية غير صالحة. يرجى تحديث الصفحة والمحاولة مرة أخرى.');
    }
    
    // Rate Limiting Check
    if (!check_rate_limit($pdo, $client_ip, 3, 600)) {
        $error = 'تم تجاوز عدد المحاولات المسموح بها. يرجى المحاولة بعد 10 دقائق.';
    } else {
        $username = sanitize_input($_POST['username'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Input Validation
        if (empty($username) || empty($email) || empty($password)) {
            $error = 'يرجى ملء جميع الحقول';
        } elseif (!validate_username($username)) {
            $error = 'اسم المستخدم غير صالح. استخدم فقط الحروف والأرقام (3-20 حرف)';
        } elseif (!validate_email($email)) {
            $error = 'البريد الإلكتروني غير صالح';
        } elseif ($password !== $confirm_password) {
            $error = 'كلمات المرور غير متطابقة';
        } else {
            // Validate password strength
            $password_errors = validate_password($password);
            if (!empty($password_errors)) {
                $error = implode('. ', $password_errors);
            } else {
                try {
                    // Check if username or email exists
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                    $stmt->execute([$username, $email]);
                    
                    if ($stmt->rowCount() > 0) {
                        $error = 'اسم المستخدم أو البريد الإلكتروني مسجل مسبقاً';
                    } else {
                        // Create secure password hash
                        $hashed_password = hash_password($password);
                        
                        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
                        $stmt->execute([$username, $email, $hashed_password]);
                        
                        $success = 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول';
                        clear_login_attempts($pdo, $client_ip);
                    }
                } catch (PDOException $e) {
                    error_log("Registration error: " . $e->getMessage());
                    $error = 'خطأ في النظام، يرجى المحاولة لاحقاً';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب - <?php echo htmlspecialchars($app_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>/assets/css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>/assets/css/auth-style.css?v=<?php echo time(); ?>">
    
    <!-- Favicon -->
    <?php if (isset($site_favicon)): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo time(); ?>">
    <?php endif; ?>
    
    <script>
        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'dark';
            applyTheme(savedTheme);
        });
    </script>
</head>
<body>
    <div class="auth-screen">
        <div class="auth-split-wrapper">
            <!-- Side: Promotional Image -->
            <div class="promo-side" id="vanta-bg">
                <div class="promo-content">
                    <h2 class="promo-title">تحميل التطبيق</h2>
                    <p class="promo-text">موقع رياضي يهتم بتغطية أهم الأحداث الرياضية حول العالم بتغطية مميزة ولحظية</p>
                    
                    <div class="store-links">
                        <a href="<?php echo BASE_PATH; ?>/app" class="store-btn google-play">
                            <i class="fa-brands fa-google-play"></i>
                            <div class="store-text">
                                <span>GET IT ON</span>
                                <strong>Google Play</strong>
                            </div>
                        </a>
                        <a href="<?php echo BASE_PATH; ?>/app" class="store-btn app-store">
                            <i class="fa-brands fa-apple"></i>
                            <div class="store-text">
                                <span>Download on the</span>
                                <strong>App Store</strong>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Side: Register Form -->
            <div class="auth-side">
                <div class="auth-form-container">
                    <div class="auth-header">
                        <a href="<?php echo BASE_PATH; ?>/home" class="auth-logo">
                            <img src="<?php echo htmlspecialchars($site_logo); ?>?v=<?php echo time(); ?>" alt="<?php echo htmlspecialchars($app_name); ?>">
                        </a>
                        <h1 class="login-title">إنشاء حساب</h1>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" style="border: none;">
                            <i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fa-solid fa-circle-check"></i> <?php echo $success; ?>
                            <a href="<?php echo BASE_PATH; ?>/login" style="color: inherit; text-decoration: underline; margin-right: 10px;">تسجيل الدخول</a>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" class="auth-form" id="register-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        
                        <div class="form-group">
                            <div class="input-wrapper">
                                <i class="fa-solid fa-user"></i>
                                <input type="text" name="username" placeholder="اسم المستخدم" required 
                                       value="<?php echo htmlspecialchars($username ?? ''); ?>"
                                       onfocus="this.removeAttribute('readonly');" autocomplete="off">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="input-wrapper">
                                <i class="fa-solid fa-envelope"></i>
                                <input type="email" name="email" placeholder="البريد الإلكتروني" required 
                                       value="<?php echo htmlspecialchars($email ?? ''); ?>"
                                       onfocus="this.removeAttribute('readonly');" autocomplete="off">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="input-wrapper">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" name="password" id="reg-password" placeholder="كلمة المرور" required 
                                       readonly onfocus="this.removeAttribute('readonly');" autocomplete="new-password">
                                <i class="fa-solid fa-eye-slash toggle-password" onclick="togglePasswordVisibility('reg-password', this)"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="input-wrapper">
                                <i class="fa-solid fa-shield-halved"></i>
                                <input type="password" name="confirm_password" id="reg-confirm" placeholder="تأكيد كلمة المرور" required 
                                       readonly onfocus="this.removeAttribute('readonly');" autocomplete="new-password">
                                <i class="fa-solid fa-eye-slash toggle-password" onclick="togglePasswordVisibility('reg-confirm', this)"></i>
                            </div>
                        </div>

                        <button type="submit" class="auth-btn">إنشاء الحساب</button>
                    </form>

                    <div class="auth-footer">
                        لديك حساب بالفعل؟ <a href="<?php echo BASE_PATH; ?>/login">تسجيل الدخول</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => {
            
            
            // Password Visibility Toggle
            window.togglePasswordVisibility = function(inputId, icon) {
                const input = document.getElementById(inputId);
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                }
            };

            // Auto-hide alert after 3 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'all 0.5s ease';
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => alert.remove(), 500);
                }, 1500);
            });
        });
    </script>
</body>
</html>
