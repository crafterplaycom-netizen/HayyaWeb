<?php
// إعدادات لوحة التحكم بالإعلانات
require_once '../db.php';

// تعريف مواضع الإعلانات
$ad_placements = [
    'header' => 'إعلان الهيدر',
    'sidebar' => 'إعلان الجانب',
    'article' => 'إعلان المقال'
];

$message = '';
$message_type = '';
$dashboardBasePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/dashboard')), '/') . '/';

// معالجة النموذج عند الإرسال
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($pdo)) {
        try {
            foreach ($ad_placements as $key => $label) {
                // جلب القيم من النموذج
                $code = $_POST['ad_code_' . $key] ?? '';
                $status = isset($_POST['ad_status_' . $key]) ? 1 : 0;
                
                // التحقق مما إذا كان الإعداد موجودًا مسبقًا
                $stmt = $pdo->prepare("SELECT id FROM ads WHERE placement = ?");
                $stmt->execute([$key]);
                $exists = $stmt->fetch();
                
                if ($exists) {
                    // تحديث
                    $update = $pdo->prepare("UPDATE ads SET code = ?, status = ?, updated_at = NOW() WHERE placement = ?");
                    $update->execute([$code, $status, $key]);
                } else {
                    // إدراج جديد
                    $insert = $pdo->prepare("INSERT INTO ads (placement, name, code, status) VALUES (?, ?, ?, ?)");
                    $insert->execute([$key, $label, $code, $status]);
                }
            }
            $message = "تم حفظ إعدادات الإعلانات بنجاح";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "حدث خطأ أثناء الحفظ: " . $e->getMessage();
            $message_type = "danger";
        }
    } else {
        $message = "فشل الاتصال بقاعدة البيانات";
        $message_type = "danger";
    }
}

// جلب الإعدادات الحالية لعرضها
$current_ads = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT * FROM ads");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $current_ads[$row['placement']] = $row;
        }
    } catch (PDOException $e) {
        // Handle error silently
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات الإعلانات - Hayya Shout</title>
    <base href="<?php echo htmlspecialchars($dashboardBasePath); ?>">
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="dashboard.css">
    
    <style>
        .ads-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            color: white;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .back-btn {
            background-color: var(--card-dark);
            color: var(--text-muted);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid rgba(255,255,255,0.05);
            transition: all 0.3s;
        }
        
        .back-btn:hover {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }
        
        .ad-card {
            background-color: var(--card-dark);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255,255,255,0.05);
        }
        
        .ad-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        .ad-title {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .code-area {
            width: 100%;
            background-color: #0f111a;
            border: 1px solid rgba(255,255,255,0.1);
            color: #a5b4fc;
            padding: 1rem;
            border-radius: 8px;
            font-family: monospace;
            min-height: 100px;
            resize: vertical;
            margin-bottom: 1rem;
        }
        
        .code-area:focus {
            outline: none;
            border-color: var(--accent-blue);
        }
        
        .save-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: var(--card-dark);
            padding: 1rem;
            display: flex;
            justify-content: center;
            border-top: 1px solid rgba(255,255,255,0.1);
            z-index: 100;
        }
        
        /* Using existing dashboard classes for buttons/switches where possible */
    </style>
</head>
<body>
    <div class="ads-container">
        <div class="page-header">
            <h1><i class="fa-solid fa-rectangle-ad" style="color: var(--accent-blue);"></i> إعدادات الإعلانات</h1>
            <a href="index.php" class="back-btn">
                <i class="fa-solid fa-arrow-right"></i> عودة للوحة التحكم
            </a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?php foreach ($ad_placements as $key => $label): 
                $ad = $current_ads[$key] ?? [];
                $code = $ad['code'] ?? '';
                $isActive = isset($ad['status']) && $ad['status'] == 1;
            ?>
            <div class="ad-card">
                <div class="ad-header">
                    <div class="ad-title">
                        <i class="fa-solid fa-code"></i> <?php echo htmlspecialchars($label); ?>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="ad_status_<?php echo $key; ?>" <?php echo $isActive ? 'checked' : ''; ?>>
                        <span class="slider round"></span>
                    </label>
                </div>
                
                <div class="form-group">
                    <label for="code_<?php echo $key; ?>" style="display:block; margin-bottom:0.5rem; color:var(--text-muted);">كود الإعلان (HTML/JS)</label>
                    <textarea id="code_<?php echo $key; ?>" 
                              name="ad_code_<?php echo $key; ?>" 
                              class="code-area" 
                              placeholder="أدخل كود الإعلان هنا..."><?php echo htmlspecialchars($code); ?></textarea>
                </div>
            </div>
            <?php endforeach; ?>
            
            <div style="height: 80px;"></div> <!-- Spacer -->
            
            <div class="save-bar">
                <button type="submit" class="save-btn">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ التغييرات
                </button>
            </div>
        </form>
    </div>
</body>
</html>
