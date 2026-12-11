<?php
require_once '../init.php';
require_once 'security.php';

// Initialize CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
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
    if (!check_rate_limit($pdo, $client_ip, 5, 900)) {
        $error = 'تم تجاوز عدد المحاولات المسموح بها. يرجى المحاولة بعد 15 دقيقة.';
    } else {
        $login_input = sanitize_input($_POST['login_input'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($login_input) || empty($password)) {
            $error = 'يرجى ملء جميع الحقول';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$login_input, $login_input]);
                $user = $stmt->fetch();

                if ($user && verify_password($password, $user['password'])) {
                    // Successful login
                    regenerate_session();
                    clear_login_attempts($pdo, $client_ip);
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['last_activity'] = time();
                    $_SESSION['ip_address'] = $client_ip;
                    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
                    
                    // Check if password needs rehashing
                    if (needs_rehash($user['password'])) {
                        $new_hash = hash_password($password);
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$new_hash, $user['id']]);
                    }

                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        header("Location: " . BASE_PATH . "/dashboard");
                    } else {
                        header("Location: " . BASE_PATH . "/home");
                    }
                    exit;
                } else {
                    $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
                }
            } catch (PDOException $e) {
                error_log("Login error: " . $e->getMessage());
                $error = 'خطأ في النظام، يرجى المحاولة لاحقاً';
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
    <title>تسجيل الدخول - <?php echo htmlspecialchars($app_name); ?></title>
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
            const icon = document.querySelector('#theme-toggle i');
            if (icon) {
                icon.className = theme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            }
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

            <!-- Side: Login Form -->
            <div class="auth-side">
                <div class="auth-form-container">
                    <div class="auth-header">
                        <a href="<?php echo BASE_PATH; ?>/home" class="auth-logo">
                            <img src="<?php echo htmlspecialchars($site_logo); ?>?v=<?php echo time(); ?>" alt="<?php echo htmlspecialchars($app_name); ?>">
                        </a>
                        <h1 class="login-title">دخول</h1>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" style="border: none;">
                            <i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" class="auth-form" id="login-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        
                        <div class="form-group">
                            <div class="input-wrapper">
                                <i class="fa-solid fa-user"></i>
                                <input type="text" name="login_input" placeholder="اسم المستخدم أو البريد" required 
                                       value="<?php echo htmlspecialchars($login_input ?? ''); ?>"
                                       onfocus="this.removeAttribute('readonly');" autocomplete="off">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="input-wrapper">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" name="password" id="login-password" placeholder="كلمة المرور" required 
                                       readonly onfocus="this.removeAttribute('readonly');" autocomplete="new-password">
                                <i class="fa-solid fa-eye-slash toggle-password" onclick="togglePasswordVisibility('login-password', this)"></i>
                            </div>
                        </div>

                        <div class="auth-actions">
                            <div class="forgot-pass">
                                <a href="<?php echo BASE_PATH; ?>/contact">نسيت كلمة المرور؟</a>
                            </div>
                        </div>

                        <button type="submit" class="auth-btn">تسجيل الدخول</button>
                    </form>

                    <div class="auth-footer">
                        ليس لديك حساب؟ <a href="<?php echo BASE_PATH; ?>/register">إنشاء حساب جديد</a>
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

            // Auto-hide alert after 1.5 seconds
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
