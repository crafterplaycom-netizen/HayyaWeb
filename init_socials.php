<?php
require_once 'db.php';

try {
    $social_keys = [
        'social_tiktok' => 'https://tiktok.com',
        'social_instagram' => 'https://instagram.com',
        'social_facebook' => 'https://facebook.com',
        'social_whatsapp' => 'https://wa.me/'
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO api_settings (setting_key, setting_value) VALUES (:key, :value)");

    foreach ($social_keys as $key => $default_value) {
        // Check if key exists first to avoid overwriting if using INSERT IGNORE with unique constraint on key
        // Assuming setting_key is UNIQUE. If not, we should check.
        // But INSERT IGNORE usually works if unique index exists.
        // Let's use ON DUPLICATE KEY UPDATE just in case we want to ensure they exist, 
        // but actually we don't want to overwrite existing values if they are already set.
        // So INSERT IGNORE is best if we have a unique constraint.
        
        // Let's just check manually to be safe across all SQL modes
        $check = $pdo->prepare("SELECT COUNT(*) FROM api_settings WHERE setting_key = ?");
        $check->execute([$key]);
        if ($check->fetchColumn() == 0) {
            $stmt->execute([':key' => $key, ':value' => $default_value]);
            echo "Inserted $key\n";
        } else {
            echo "Skipped $key (already exists)\n";
        }
    }
    echo "Social media settings initialized successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
