<?php
// Use secure initialization
require_once '../init.php';
require_once '../db.php';

// Security Check: Only Admin can access dashboard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Log unauthorized access attempt
    error_log("Unauthorized dashboard access attempt from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    http_response_code(404);
    include '../404.php';
    exit;
}

// Regenerate session for extra security on admin panel
if (!isset($_SESSION['dashboard_init'])) {
    session_regenerate_id(true);
    $_SESSION['dashboard_init'] = true;
}

// Validate and sanitize GET parameters
$status = isset($_GET['status']) ? htmlspecialchars($_GET['status'], ENT_QUOTES, 'UTF-8') : '';
$msg = isset($_GET['msg']) ? htmlspecialchars($_GET['msg'], ENT_QUOTES, 'UTF-8') : '';

// Initialize variables
$api_url = '';
$api_key = '';
$ads_data = [];

if (isset($pdo)) {
    try {
        // Fetch API Settings
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM api_settings WHERE setting_key IN ('api_url', 'api_key', 'site_logo', 'site_favicon', 'app_name_ar', 'app_name_en', 'maintenance_mode', 'site_version', 'social_tiktok', 'social_instagram', 'social_facebook', 'social_whatsapp', 'social_gmail')");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $api_url = $settings['api_url'] ?? '';
        $api_key = $settings['api_key'] ?? '';
        $site_logo = '../assets/images/' . ($settings['site_logo'] ?? 'logo-font.png');
        $site_favicon = '../assets/images/' . ($settings['site_favicon'] ?? 'logo-font.png');
        $app_name_ar = $settings['app_name_ar'] ?? 'هيا شوت';
        $app_name_en = $settings['app_name_en'] ?? 'Hayya Shout';
        $maintenance_mode = $settings['maintenance_mode'] ?? 'off';
        
        $social_tiktok = $settings['social_tiktok'] ?? '';
        $social_instagram = $settings['social_instagram'] ?? '';
        $social_facebook = $settings['social_facebook'] ?? '';
        $social_whatsapp = $settings['social_whatsapp'] ?? '';
        $social_gmail = $settings['social_gmail'] ?? '';
        $site_version = $settings['site_version'] ?? '1.0.0';
        
        // Fetch Ads Settings
        $stmt = $pdo->query("SELECT * FROM ads");
        $ads_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Dashboard database error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - Hayya Shout</title>
    <base href="<?php echo htmlspecialchars((BASE_PATH ?: '') . '/dashboard/'); ?>">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/main.css?v=<?php echo $site_version; ?>">
    <link rel="stylesheet" href="dashboard.css?v=<?php echo $site_version; ?>">
    
    <!-- Favicon -->
    <?php if (isset($site_favicon)): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo $site_version; ?>">
    <?php endif; ?>

    <!-- Globe.gl Library -->
    <script src="https://unpkg.com/globe.gl/dist/globe.gl.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/echarts@5.4.3/dist/echarts.min.js"></script>
</head>
<body>
    <!-- Toast Notification -->
    <?php if (isset($_GET['status']) && isset($_GET['msg'])): ?>
    <div class="toast-notification <?php echo $_GET['status'] === 'success' ? 'toast-success' : 'toast-error'; ?>" id="toast-notification">
        <i class="fa-solid <?php echo $_GET['status'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <span><?php echo htmlspecialchars($_GET['msg']); ?></span>
        <button class="toast-close" onclick="closeToast()"><i class="fa-solid fa-times"></i></button>
    </div>
    <script>
        // Auto-hide toast after 5 seconds
        setTimeout(() => {
            closeToast();
        }, 5000);
        
        function closeToast() {
            const toast = document.getElementById('toast-notification');
            if (toast) {
                toast.classList.add('hiding');
                setTimeout(() => toast.remove(), 300);
            }
        }
        
        // Show toast with animation and clear URL params
        window.addEventListener('DOMContentLoaded', () => {
            const toast = document.getElementById('toast-notification');
            if (toast) {
                setTimeout(() => toast.classList.add('show'), 100);
                
                // Clear URL parameters to prevent toast from reappearing on reload
                if (window.history.replaceState) {
                    const url = window.location.protocol + "//" + window.location.host + window.location.pathname;
                    window.history.replaceState({path: url}, '', url);
                }
            }
        });
    </script>
    <?php endif; ?>

    <div class="dashboard-layout">
       

        <!-- Main Content -->
        <main class="dashboard-content">
            <!-- Header -->
            <header class="dashboard-header">
                <div class="header-right">
                    <h1>لوحة التحكم</h1>
                </div>
                
                <div class="header-center">
                    <div class="search-box">
                        <i class="fa-solid fa-search"></i>
                        <input type="text" placeholder="بحث...">
                    </div>
                </div>

                <div class="header-left">
                    <a href="../home" class="icon-btn" title="الرئيسية">
                        <i class="fa-solid fa-house"></i>
                    </a>
                    <div class="user-profile">
                        <span><?php echo htmlspecialchars($_SESSION['username'] ?? 'مدير النظام'); ?></span>
                        <div class="avatar">
                            <i class="fa-solid fa-user"></i>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Stats Overview -->
            <div class="stats-overview">
                <!-- Card 1: Leagues -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>عدد الدوريات</h3>
                        <div class="value" id="leagues-count">0</div>
                    </div>
                    <div class="stat-icon blue">
                        <i class="fa-solid fa-trophy"></i>
                    </div>
                </div>

                <!-- Card 2: Users -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>عدد المستخدمين</h3>
                        <div class="value" id="users-count">0</div>
                    </div>
                    <div class="stat-icon pink">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>

                <!-- Card 3: News -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>إجمالي الأخبار</h3>
                        <div class="value" id="news-count">0</div>
                    </div>
                    <div class="stat-icon yellow">
                        <i class="fa-regular fa-newspaper"></i>
                    </div>
                </div>

                <!-- Card 4: Online Visitors -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>المتصلون الآن</h3>
                        <div class="value" id="online-count">0</div>
                    </div>
                    <div class="stat-icon purple">
                        <i class="fa-solid fa-signal"></i>
                    </div>
                </div>

                <!-- Card 5: Matches -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>إجمالي المباريات</h3>
                        <div class="value" id="matches-count">0</div>
                    </div>
                    <div class="stat-icon cyan">
                        <i class="fa-solid fa-futbol"></i>
                    </div>
                </div>

                <!-- Card 6: Live -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>مباريات مباشرة</h3>
                        <div class="value" id="live-matches-count">0</div>
                    </div>
                    <div class="stat-icon teal">
                        <i class="fa-solid fa-wifi"></i>
                    </div>
                </div>
            </div>

            <!-- Visitors Chart Section -->
            <div class="visitors-chart-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">
                            <h3>إجمالي الزيارات</h3>
                        </div>
                        <div class="chart-total-count">
                            <span id="period-total">0</span>
                            <div id="period-trend" class="trend-indicator none">
                                <i class="fa-solid fa-caret-up"></i>
                                <span class="trend-value">0%</span>
                            </div>
                        </div>
                        <div class="chart-filters">
                            <button class="filter-btn active" data-period="24h">24 ساعة</button>
                            <button class="filter-btn" data-period="7d">7 أيام</button>
                            <button class="filter-btn" data-period="30d">شهر</button>
                            <button class="filter-btn" data-period="6m">6 أشهر</button>
                            <button class="filter-btn" data-period="1y">سنة</button>
                        </div>
                    </div>
                    <div class="chart-container" id="visitorsChart" style="width: 100%; height: 400px;"></div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="dashboard-grid">
                <!-- Left Column -->
                <div class="left-column">
                    <!-- Globe Card -->
                    <div class="globe-card" id="globeCard">
                        <div class="globe-header">
                            <h3><i class="fa-solid fa-earth-americas"></i> التوزيع الجغرافي للزوار</h3>
                            <button onclick="openGeoModal()" class="icon-btn" title="توسيع">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        </div>
                        <div id="globe_div" class="globe-container" style="opacity: 0; transition: opacity 0.6s ease;"></div>
                        <div class="globe-loader" id="main_globe_loader"></div>
                        <div id="globe-legend">
                            <div id="geoCountryList">جاري تحميل البيانات...</div>
                        </div>
                    </div>

                    <!-- Backup Widget -->
                    <div class="backup-widget">
                        <div class="backup-content">
                            <h3>أمان البيانات</h3>
                            <h2>نسخة احتياطية<br>لقاعدة البيانات</h2>
                            <button class="save-btn full-width" style="background: white; color: #ec4899;" onclick="window.location.href='backup_db.php'">
                                <i class="fa-solid fa-download"></i> تحميل SQL
                            </button>
                        </div>
                        <div class="backup-icon">
                            <i class="fa-solid fa-database"></i>
                        </div>
                    </div>



                   

                    <!-- Social Media Widget -->
                    <div class="status-widget" style="margin-top: 1.5rem;">
                        <div class="widget-header">
                            <h3><i class="fa-solid fa-share-nodes"></i> روابط التواصل الاجتماعي</h3>
                        </div>
                        <form id="social-settings-form" action="update_socials.php" method="POST" class="social-form">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                            <div class="social-input-group">
                                <div class="social-icon tiktok">
                                    <i class="fa-brands fa-tiktok"></i>
                                </div>
                                <input type="text" name="social_tiktok" value="<?php echo htmlspecialchars($social_tiktok); ?>" placeholder="رابط TikTok">
                            </div>

                            <div class="social-input-group">
                                <div class="social-icon instagram">
                                    <i class="fa-brands fa-instagram"></i>
                                </div>
                                <input type="text" name="social_instagram" value="<?php echo htmlspecialchars($social_instagram); ?>" placeholder="رابط Instagram">
                            </div>

                            <div class="social-input-group">
                                <div class="social-icon facebook">
                                    <i class="fa-brands fa-facebook-f"></i>
                                </div>
                                <input type="text" name="social_facebook" value="<?php echo htmlspecialchars($social_facebook); ?>" placeholder="رابط Facebook">
                            </div>

                            <div class="social-input-group">
                                <div class="social-icon whatsapp">
                                    <i class="fa-brands fa-whatsapp"></i>
                                </div>
                                <input type="text" name="social_whatsapp" value="<?php echo htmlspecialchars($social_whatsapp); ?>" placeholder="رابط WhatsApp">
                            </div>

                            <div class="social-input-group">
                                <div class="social-icon gmail">
                                    <i class="fa-solid fa-envelope"></i>
                                </div>
                                <input type="text" name="social_gmail" value="<?php echo htmlspecialchars($social_gmail); ?>" placeholder="رابط Gmail">
                            </div>

                            <button type="submit" class="save-btn full-width" style="margin-top: 1rem;">
                                <i class="fa-solid fa-floppy-disk"></i> حفظ الروابط
                            </button>
                        </form>
                    </div>

                    <!-- Ads Widget -->
                    <div class="ads-widget" style="margin-top: 1.5rem;">
                        <div class="widget-header">
                            <h3><i class="fa-solid fa-rectangle-ad"></i> إدارة الإعلانات</h3>
                        </div>
                        <div class="ads-list">
                            <?php foreach ($ads_data as $ad): 
                                $isActive = $ad['status'] == 1;
                                $statusClass = $isActive ? 'success' : 'warning';
                            ?>
                            <div class="ad-item">
                                <div class="ad-info">
                                    <span class="label"><?php echo htmlspecialchars($ad['name']); ?></span>
                                    <span class="status-dot <?php echo $statusClass; ?>" id="dot-<?php echo $ad['placement']; ?>"></span>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" <?php echo $isActive ? 'checked' : ''; ?> 
                                           onchange="toggleAdStatus('<?php echo $ad['placement']; ?>', this.checked)">
                                    <span class="slider round"></span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                            <button class="settings-btn-small" style="width: 100%; margin-top: 1rem;" onclick="showAdsSettings()">
                                <i class="fa-solid fa-gear"></i> إعدادات الإعلانات
                            </button>
                        </div>
                    </div>

                    <!-- Maintenance Widget -->
                    <div class="maintenance-widget">
                        <div class="maintenance-content">
                            <h3>حالة النظام</h3>
                            <h2>وضع الصيانة<br>للموقع</h2>
                            <button class="maintenance-btn <?php echo ($maintenance_mode === 'on') ? 'active' : ''; ?>" onclick="toggleMaintenance(this)">
                                <i class="fa-solid fa-power-off"></i>
                                <span class="btn-text" style="font-weight: 700;"><?php echo ($maintenance_mode === 'on') ? 'تعطيل الصيانة' : 'تفعيل الصيانة'; ?></span>
                            </button>
                        </div>
                        <div class="maintenance-icon-bg">
                            <i class="fa-solid fa-screwdriver-wrench"></i>
                        </div>
                    </div>
                </div>

                <!-- Right Column (Matches) -->
                <div class="right-column">
                    <div class="matches-table-container">
                        <div class="section-header-row">
                            <h3><i class="fa-solid fa-futbol"></i> مباريات اليوم</h3>
                            <a href="#" class="view-all">عرض الكل</a>
                        </div>
                        <table class="matches-table">
                            <thead>
                                <tr>
                                    <th>المباراة</th>
                                    <th>التوقيت</th>
                                    <th>الدوري</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="4" style="text-align:center; padding: 2rem;">
                                        <div class="loading-state" style="padding: 1rem;">
                                            <div class="spinner"></div>
                                            <p>جاري تحميل المباريات...</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
 <!-- System Status -->
                    <div class="status-widget">
                        <div class="widget-header">
                            <h3><i class="fa-solid fa-chart-simple"></i> الحالة العامة</h3>
                        </div>
                        <div class="status-list">
                            <div class="status-item">
                                <span class="label">قاعدة البيانات</span>
                                <span class="status-badge success" id="db-status-badge">متصل</span>
                            </div>
                            <div class="status-item">
                                <span class="label">API المصدر</span>
                                <span class="status-badge warning" id="api-status-badge">-- ms</span>
                            </div>
                            <div class="status-item">
                                <span class="label">الإشعارات</span>
                                <span class="status-badge success" id="notif-status-badge">نشط</span>
                            </div>
                        </div>
                    </div>

                    <!-- Users Management Widget -->
                    <div class="users-widget" style="margin-bottom: 2rem;"> 
                        <div class="widget-header"> 
                            <h3><i class="fa-solid fa-users"></i> آخر 8 مستخدمين</h3> 
                            <button id="toggle-users-btn" class="save-btn small" onclick="toggleUserView()"> 
                                <i class="fa-solid fa-user-shield"></i> عرض المشرفين 
                            </button> 
                        </div> 
                        
                        <div class="table-container" style="overflow-x: auto;"> 
                            <table class="users-table" style="width: 100%; border-collapse: collapse;"> 
                                <thead> 
                                    <tr> 
                                        <th>اسم المستخدم</th> 
                                        <th>البريد الإلكتروني</th> 
                                        <th>الصلاحية</th> 
                                        <th>الإجراءات</th> 
                                    </tr> 
                                </thead> 
                                <tbody id="users-table-body"> 
                                    <!-- Users will be loaded here --> 
                                    <tr><td colspan="4" style="text-align:center;">جاري التحميل...</td></tr>
                                </tbody> 
                            </table> 
                        </div> 
                    </div>

                    <!-- Edit User Modal -->
                    <div id="editUserModal" class="modal-overlay">
                        <div class="modal-content" style="max-width: 500px; height: auto;">
                            <div class="modal-close" onclick="closeEditUserModal()">
                                <i class="fa-solid fa-times"></i>
                            </div>
                            <div class="widget-header">
                                <h3><i class="fa-solid fa-user-pen"></i> تعديل بيانات المستخدم</h3>
                            </div>
                            <form id="edit-user-form" onsubmit="handleUserUpdate(event)">
                                <input type="hidden" id="edit_user_id" name="id">
                                
                                <div class="form-group">
                                    <label>اسم المستخدم</label>
                                    <div class="input-icon-wrapper">
                                        <i class="fa-solid fa-user"></i>
                                        <input type="text" id="edit_username" name="username" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label>البريد الإلكتروني</label>
                                    <div class="input-icon-wrapper">
                                        <i class="fa-solid fa-envelope"></i>
                                        <input type="email" id="edit_email" name="email" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label>الصلاحية</label>
                                    <div class="select-wrapper">
                                        <select id="edit_role" name="role" style="width: 100%; padding: 1rem; border-radius: 12px; background: var(--dashboard-bg); color: white; border: 1px solid rgba(255,255,255,0.1);">
                                            <option value="user">مستخدم عادي</option>
                                            <option value="premium">مستخدم فريد (Premium)</option>
                                            <option value="admin">مشرف (Admin)</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label>كلمة المرور (اتركه فارغاً للإبقاء عليها)</label>
                                    <div class="input-icon-wrapper">
                                        <i class="fa-solid fa-lock"></i>
                                        <input type="password" id="edit_password" name="password" placeholder="********">
                                    </div>
                                </div>
                                
                                <button type="submit" class="save-btn full-width">
                                    <i class="fa-solid fa-floppy-disk"></i> حفظ التغييرات
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- API Settings Section -->
                    <div class="api-settings-section">
                        <form id="api-settings-form" action="update_api.php" method="POST" class="api-form">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                            <div class="section-header-row">
                                <h3><i class="fa-solid fa-code"></i> إعدادات API</h3>
                                <button type="submit" class="save-btn small">
                                    <i class="fa-solid fa-floppy-disk"></i> حفظ
                                </button>
                            </div>
                            <div class="form-group">
                                <label for="api_url">رابط API</label>
                                <div class="input-icon-wrapper">
                                    <i class="fa-solid fa-link"></i>
                                    <input type="url" id="api_url" name="api_url" value="<?php echo htmlspecialchars($api_url); ?>" placeholder="أدخل رابط API..." required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="api_key">مفتاح API (Key)</label>
                                <div class="input-icon-wrapper">
                                    <i class="fa-solid fa-key"></i>
                                    <input type="text" id="api_key" name="api_key" value="<?php echo htmlspecialchars($api_key); ?>" placeholder="أدخل مفتاح API..." required>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Ads Settings Section -->
                    <div class="ads-settings-section">
                        <form id="ads-settings-form" action="update_ads.php" method="POST" class="api-form ads-form">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                            <div class="section-header-row">
                                <h3><i class="fa-solid fa-rectangle-ad"></i> إعدادات الإعلانات</h3>
                                <button type="submit" class="save-btn small">
                                    <i class="fa-solid fa-floppy-disk"></i> حفظ
                                </button>
                            </div>
                            <div class="form-group">
                                <label for="ad_placement">الموضع</label>
                                <div class="select-wrapper" id="custom-ad-select">
                                    <i class="fa-solid fa-layer-group"></i>
                                    <div class="custom-select-trigger">
                                        <span id="selected-ad-name">اختر الموضع</span>
                                    </div>
                                    <div class="custom-options">
                                        <?php foreach ($ads_data as $ad): ?>
                                            <div class="custom-option" data-value="<?php echo htmlspecialchars($ad['placement']); ?>">
                                                <?php echo htmlspecialchars($ad['name']); ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <select id="ad_placement" name="ad_placement" required>
                                        <?php foreach ($ads_data as $ad): ?>
                                            <option value="<?php echo htmlspecialchars($ad['placement']); ?>">
                                                <?php echo htmlspecialchars($ad['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <i class="fa-solid fa-chevron-down chevron"></i>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="ad_code">كود الإعلان</label>
                                <div class="textarea-wrapper">
                                    <textarea id="ad_code" name="ad_code" placeholder="أدخل كود الإعلان (HTML/JS)..." rows="6"></textarea>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Maintenance Mode Section -->

                    <!-- Logo & App Settings Section -->
                    <div class="logo-app-settings-section api-form">
                        <div class="widget-header">
                            <h3><i class="fa-solid fa-wand-magic-sparkles"></i> الهوية البصرية والتطبيقات</h3>
                            <button type="submit" form="logo-app-settings-form" class="save-btn small">
                                <i class="fa-solid fa-floppy-disk"></i> حفظ التغييرات
                            </button>
                        </div>
                        <form id="logo-app-settings-form" action="update_identity.php" method="POST" enctype="multipart/form-data" class="identity-form" style="padding: 0; background: transparent; border: none; box-shadow: none;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                            <div class="settings-horizontal-flex">
                                <!-- Logo Column -->
                                <div class="logo-config-column">
                                    <div class="logo-workflow-container">
                                        <div class="logo-box current">
                                            <span class="box-label">الشعار الحالي</span>
                                            <div class="logo-preview-wrapper">
                                                <img src="<?php echo htmlspecialchars($site_logo); ?>?v=<?php echo time(); ?>" alt="Logo">
                                            </div>
                                        </div>
                                        
                                        <div class="workflow-arrows">
                                            <i class="fa-solid fa-arrow-left"></i>
                                        </div>

                                        <div class="logo-box new">
                                            <span class="box-label">الشعار الجديد</span>
                                            <div class="logo-preview-wrapper canvas-wrapper">
                                                <canvas id="logo-canvas"></canvas>
                                                <div class="canvas-placeholder" id="canvas-placeholder">
                                                    <i class="fa-solid fa-image"></i>
                                                </div>
                                            </div>
                                            <div class="file-input-overlay">
                                                <input type="file" name="site_logo" id="site_logo_input" accept="image/*" onchange="previewToCanvas(this, 'logo-canvas', 'canvas-placeholder')">
                                                <button type="button" class="btn-select-mini">
                                                    <i class="fa-solid fa-camera"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <style>
                                        .favicon-preview {
                                            height: 60px !important;
                                            width: 60px !important;
                                            margin: 10px auto;
                                        }
                                        .logo-workflow-container.favicon-row {
                                            justify-content: center;
                                            flex-direction: column;
                                            gap: 0.5rem;
                                        }
                                    </style>

                                    <!-- Favicon Section -->
                                    <div class="logo-workflow-container favicon-row" style="margin-top: 2rem; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 2rem;">
                                        <div class="logo-box current">
                                            <span class="box-label">الأيقونة الحالية</span>
                                            <div class="logo-preview-wrapper favicon-preview">
                                                <img src="<?php echo htmlspecialchars($site_favicon); ?>?v=<?php echo time(); ?>" alt="Favicon">
                                            </div>
                                        </div>
                                        
                                        <div class="workflow-arrows" style="transform: rotate(90deg); margin: 0.5rem 0;">
                                            <i class="fa-solid fa-arrow-left"></i>
                                        </div>

                                        <div class="logo-box new">
                                            <span class="box-label">الأيقونة الجديدة</span>
                                            <div class="logo-preview-wrapper canvas-wrapper favicon-preview">
                                                <canvas id="favicon-canvas"></canvas>
                                                <div class="canvas-placeholder" id="favicon-placeholder">
                                                    <i class="fa-solid fa-icons"></i>
                                                </div>
                                            </div>
                                            <div class="file-input-overlay">
                                                <input type="file" name="site_favicon" id="site_favicon_input" accept="image/*" onchange="previewToCanvas(this, 'favicon-canvas', 'favicon-placeholder')">
                                                <button type="button" class="btn-select-mini">
                                                    <i class="fa-solid fa-camera"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- App Names Column -->
                                <div class="app-names-column">
                                    <div class="names-container">
                                        <div class="form-group current-display-group">
                                            <label>إسم التطبيق الحالى</label>
                                            <div class="input-icon-wrapper disabled">
                                                <i class="fa-solid fa-font"></i>
                                                <input type="text" value="<?php echo htmlspecialchars($app_name_ar); ?>" readonly>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label>إسم التطبيق الجديد</label>
                                            <div class="input-icon-wrapper">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                                <input type="text" name="app_name_new" value="<?php echo htmlspecialchars($app_name_ar); ?>" placeholder="أدخل الإسم الجديد...">
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label>نسخة الموقع (Version)</label>
                                            <div class="input-icon-wrapper">
                                                <i class="fa-solid fa-code-branch"></i>
                                                <input type="text" name="site_version" value="<?php echo htmlspecialchars($site_version); ?>" placeholder="مثال: 2.12">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <script>
                        function previewToCanvas(input, canvasId, placeholderId) {
                            const canvas = document.getElementById(canvasId);
                            const placeholder = document.getElementById(placeholderId);
                            const ctx = canvas.getContext('2d');
                            
                            if (input.files && input.files[0]) {
                                const reader = new FileReader();
                                reader.onload = function(e) {
                                    const img = new Image();
                                    img.onload = function() {
                                        // Set canvas size matching the CSS container
                                        if (canvasId === 'favicon-canvas') {
                                            canvas.width = 32;
                                            canvas.height = 32;
                                        } else {
                                            canvas.width = 150;
                                            canvas.height = 80;
                                        }
                                        
                                        // Clear canvas
                                        ctx.clearRect(0, 0, canvas.width, canvas.height);
                                        
                                        // Calculate scale to fit
                                        const scale = Math.min(canvas.width / img.width, canvas.height / img.height);
                                        const x = (canvas.width / 2) - (img.width / 2) * scale;
                                        const y = (canvas.height / 2) - (img.height / 2) * scale;
                                        
                                        ctx.drawImage(img, x, y, img.width * scale, img.height * scale);
                                        
                                        placeholder.style.display = 'none';
                                        canvas.style.display = 'block';
                                    }
                                    img.src = e.target.result;
                                }
                                reader.readAsDataURL(input.files[0]);
                            }
                        }
                    </script>

                    <script>
                        const adsData = <?php echo json_encode($ads_data); ?>;
                        
                        function updateAdFields(placement) {
                            const ad = adsData.find(a => a.placement === placement);
                            if (ad) {
                                document.getElementById('ad_code').value = ad.code || '';
                                
                                // Update Custom UI
                                document.getElementById('selected-ad-name').textContent = ad.name;
                                document.querySelectorAll('.custom-option').forEach(opt => {
                                    opt.classList.toggle('selected', opt.dataset.value === placement);
                                });
                                document.getElementById('ad_placement').value = placement;
                            }
                        }

                        // Custom Dropdown Interactivity
                        const selectWrapper = document.getElementById('custom-ad-select');
                        const trigger = selectWrapper.querySelector('.custom-select-trigger');
                        const options = selectWrapper.querySelectorAll('.custom-option');

                        trigger.addEventListener('click', () => {
                            selectWrapper.classList.toggle('active');
                        });

                        options.forEach(option => {
                            option.addEventListener('click', () => {
                                const val = option.dataset.value;
                                updateAdFields(val);
                                selectWrapper.classList.remove('active');
                            });
                        });

                        // Close dropdown when clicking outside
                        document.addEventListener('click', (e) => {
                            if (!selectWrapper.contains(e.target)) {
                                selectWrapper.classList.remove('active');
                            }
                        });


                        async function toggleMaintenance(btn) {
                            const isCurrentlyActive = btn.classList.contains('active');
                            const mode = isCurrentlyActive ? 'off' : 'on';
                            const btnText = btn.querySelector('.btn-text');
                            
                            // Optimistic UI update
                            btn.classList.toggle('active');
                            if (btnText) btnText.textContent = (mode === 'on') ? 'تعطيل الصيانة' : 'تفعيل الصيانة';

                            try {
                                const response = await fetch('update_maintenance.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                    body: `mode=${mode}`
                                });
                                const data = await response.json();
                                if (data.success) {
                                    console.log('Maintenance mode updated:', mode);
                                } else {
                                    alert('خطأ في تحديث وضع الصيانة');
                                    // Revert
                                    btn.classList.toggle('active');
                                    if (btnText) btnText.textContent = isCurrentlyActive ? 'تعطيل الصيانة' : 'تفعيل الصيانة';
                                }
                            } catch (e) {
                                console.error(e);
                                alert('فشل الاتصال بالخادم');
                                // Revert
                                btn.classList.toggle('active');
                                if (btnText) btnText.textContent = isCurrentlyActive ? 'تعطيل الصيانة' : 'تفعيل الصيانة';
                            }
                        }

                        async function toggleAdStatus(placement, isChecked) {
                            const status = isChecked ? 1 : 0;
                            const dot = document.getElementById('dot-' + placement);
                            
                            try {
                                const response = await fetch('toggle_ad_status.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                    body: `placement=${placement}&status=${status}`
                                });
                                
                                const data = await response.json();
                                if (data.success) {
                                    // Update dot color
                                    if (isChecked) {
                                        dot.classList.remove('warning');
                                        dot.classList.add('success');
                                    } else {
                                        dot.classList.remove('success');
                                        dot.classList.add('warning');
                                    }
                                    
                                    // Update local data array so it reflects in the code form if switched back
                                    const adIndex = adsData.findIndex(a => a.placement === placement);
                                    if (adIndex !== -1) adsData[adIndex].status = status;
                                    
                                } else {
                                    alert('خطأ في تحديث الحالة');
                                    // Revert checkbox if failed?
                                }
                            } catch (e) {
                                console.error(e);
                                alert('فشل الاتصال بالخادم');
                            }
                        }

                        function showAdsSettings() {
                            const section = document.querySelector('.ads-settings-section');
                            if (section) {
                                // Toggle visibility if already visible, or just show it? User said "show it"
                                // Let's toggle for better UX if they click again
                                if (section.classList.contains('visible')) {
                                    section.classList.remove('visible');
                                    setTimeout(() => {
                                        if(!section.classList.contains('visible')) section.style.display = 'none';
                                    }, 300);
                                } else {
                                    section.style.display = 'block';
                                    // Small delay to allow display:block to apply before opacity transition
                                    requestAnimationFrame(() => {
                                        section.classList.add('visible');
                                        section.scrollIntoView({behavior: 'smooth', block: 'start'});
                                    });
                                }
                            }
                        }

                        // Initialize first ad
                        if (adsData.length > 0) {
                            updateAdFields(adsData[0].placement);
                        }
                    </script>
                    <!-- Geo Modal -->
                    <div id="geoModal" class="modal-overlay" onclick="closeGeoModal()">
                        <div class="modal-content" onclick="event.stopPropagation()">
                            <div class="modal-close" onclick="closeGeoModal()">
                                <i class="fa-solid fa-times"></i>
                            </div>
                            <div class="widget-header">
                                <h3><i class="fa-solid fa-earth-americas"></i> التوزيع الجغرافي العالمي</h3>
                            </div>
                            <div id="modal_globe_div" style="width: 100%; flex: 1; height: 100%; position: relative; opacity: 0; transition: opacity 0.6s ease;"></div>
                            <div class="globe-loader" id="modal_globe_loader"></div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <!-- JS -->
    <script src="../api-config.php?v=<?php echo time(); ?>"></script>
    <script src="dashboard.js?v=<?php echo time(); ?>"></script>
    
    <!-- Visitors Chart Script -->
    <script>
        // Initialize Visitors Chart
        let visitorsChart = null;
        let currentPeriod = '24h';
        
        function initVisitorsChart() {
            const chartDom = document.getElementById('visitorsChart');
            if (!chartDom) return;
            
            visitorsChart = echarts.init(chartDom);
            
            // Initial load
            loadVisitorsData(currentPeriod);
            
            // Handle resize
            window.addEventListener('resize', () => {
                if (visitorsChart) visitorsChart.resize();
            });
        }
        
        async function loadVisitorsData(period) {
            if (!visitorsChart) return;
            
            visitorsChart.showLoading({
                text: 'جاري التحميل...',
                color: '#39DBBF',
                textColor: '#64748b',
                maskColor: 'rgba(14, 16, 25, 0.8)'
            });
            
            try {
                const response = await fetch(`api_visitors_stats.php?period=${period}`);
                const result = await response.json();
                
                visitorsChart.hideLoading();
                
                if (result.status === 'success') {
                    updateChart(result.data);
                    
                    // Update Total Count in header
                    const totalVisitsCount = result.summary.total_visits;
                    const prevTotalVisits = result.summary.prev_total_visits;
                    
                    const totalEl = document.getElementById('period-total');
                    if (totalEl) {
                        animateValue(totalEl, 0, totalVisitsCount, 1000);
                    }
                    
                    // Update Trend Indicator
                    updateTrend(totalVisitsCount, prevTotalVisits, period);
                } else {
                    console.error('Error loading visitors data:', result.message);
                    showEmptyChart();
                }
            } catch (error) {
                visitorsChart.hideLoading();
                console.error('Failed to load visitors data:', error);
                showEmptyChart();
            }
        }
        
        function updateChart(data) {
            const labels = data.map(item => item.label);
            const totalVisits = data.map(item => item.total_visits);
            
            const option = {
                tooltip: {
                    trigger: 'axis',
                    axisPointer: {
                        type: 'line',
                        lineStyle: {
                            color: 'rgba(57, 219, 191, 0.2)',
                            width: 1
                        }
                    },
                    backgroundColor: '#191D2D',
                    borderColor: 'rgba(255, 255, 255, 0.05)',
                    borderWidth: 1,
                    padding: [10, 15],
                    textStyle: {
                        color: '#f1f5f9',
                        fontFamily: 'Tajawal',
                        fontSize: 13
                    },
                    extraCssText: 'box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);'
                },
                grid: {
                    left: '2%',
                    right: '2%',
                    bottom: '2%',
                    top: '5%',
                    containLabel: true
                },
                xAxis: [
                    {
                        type: 'category',
                        boundaryGap: false,
                        data: labels,
                        axisLine: {
                            lineStyle: { color: 'rgba(255, 255, 255, 0.05)' }
                        },
                        axisLabel: {
                            color: '#9ca3af',
                            fontFamily: 'Tajawal',
                            margin: 15
                        },
                        axisTick: {
                            show: false
                        }
                    }
                ],
                yAxis: [
                    {
                        type: 'value',
                        axisLine: {
                            show: false
                        },
                        axisTick: {
                            show: false
                        },
                        splitLine: {
                            lineStyle: {
                                color: 'rgba(255, 255, 255, 0.03)',
                                type: 'solid'
                            }
                        },
                        axisLabel: {
                            color: '#9ca3af',
                            fontFamily: 'Tajawal',
                            margin: 15
                        }
                    }
                ],
                series: [
                    {
                        name: 'إجمالي الزيارات',
                        type: 'line',
                        smooth: true,
                        symbol: 'none',
                        lineStyle: {
                            width: 3,
                            color: '#39DBBF'
                        },
                        areaStyle: {
                            opacity: 0.6,
                            color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                { offset: 0, color: 'rgba(57, 219, 191, 0.8)' },
                                { offset: 0.5, color: 'rgba(57, 219, 191, 0.2)' },
                                { offset: 1, color: 'transparent' }
                            ])
                        },
                        data: totalVisits
                    }
                ]
            };
            
            visitorsChart.setOption(option, true);
        }
        
        function animateValue(element, start, end, duration) {
            const range = end - start;
            const startTime = performance.now();
            
            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easeProgress = 1 - Math.pow(1 - progress, 3);
                
                const current = Math.floor(start + range * easeProgress);
                element.textContent = formatNumber(current);
                
                if (progress < 1) {
                    requestAnimationFrame(update);
                }
            }
            requestAnimationFrame(update);
        }
        
        function updateTrend(current, previous, period) {
            const trendEl = document.getElementById('period-trend');
            if (!trendEl) return;
            
            // Console log for debugging values
            console.log(`Trend check for ${period}: Current(${current}), Previous(${previous})`);

            trendEl.classList.remove('none');
            trendEl.style.display = 'flex'; // Force display
            
            const labelsMap = {
                '24h': { up: 'أعلى من أمس', down: 'أقل من أمس' },
                '7d': { up: 'أعلى من الأسبوع الماضي', down: 'أقل من الأسبوع الماضي' },
                '30d': { up: 'أعلى من الشهر الماضي', down: 'أقل من الشهر الماضي' },
                '6m': { up: 'أعلى من 6 أشهر سابقة', down: 'أقل من 6 أشهر سابقة' },
                '1y': { up: 'أعلى من السنة الماضية', down: 'أقل من السنة الماضية' }
            };
            
            let percent = 0;
            let isUp = true;

            if (!previous || previous === 0) {
                percent = current > 0 ? 100 : 0;
                isUp = true;
            } else {
                const diff = current - previous;
                percent = Math.abs((diff / previous) * 100);
                isUp = diff >= 0;
            }

            trendEl.className = `trend-indicator ${isUp ? 'up' : 'down'}`;
            trendEl.querySelector('i').className = `fa-solid fa-caret-${isUp ? 'up' : 'down'}`;
            trendEl.querySelector('.trend-value').innerHTML = `
                <span dir="ltr" style="font-family: sans-serif;">${Math.round(percent)}%</span>
            `;
        }
        
        function showEmptyChart() {
            const option = {
                title: {
                    text: 'لا توجد بيانات متاحة',
                    left: 'center',
                    top: 'middle',
                    textStyle: {
                        color: '#94a3b8',
                        fontSize: 14,
                        fontFamily: 'Tajawal'
                    }
                }
            };
            visitorsChart.setOption(option);
        }
        
        function formatNumber(num) {
            if (num >= 1000000) {
                return (num / 1000000).toFixed(1) + 'M';
            }
            if (num >= 1000) {
                return (num / 1000).toFixed(1) + 'K';
            }
            return num.toLocaleString('en-US');
        }
        
        // Period filter buttons
        document.querySelectorAll('.chart-filters .filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.chart-filters .filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                currentPeriod = this.dataset.period;
                loadVisitorsData(currentPeriod);
            });
        });
        
        // Initialize chart when DOM is ready
        document.addEventListener('DOMContentLoaded', initVisitorsChart);
    </script>
</body>
</html>
