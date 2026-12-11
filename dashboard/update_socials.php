<?php
session_start();
require_once '../db.php';

// Check admin permission
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(404);
    include '../404.php';
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $social_tiktok = $_POST['social_tiktok'] ?? '';
    $social_instagram = $_POST['social_instagram'] ?? '';
    $social_facebook = $_POST['social_facebook'] ?? '';
    $social_whatsapp = $_POST['social_whatsapp'] ?? '';
    $social_gmail = $_POST['social_gmail'] ?? '';

    try {
        $updates = [
            'social_tiktok' => $social_tiktok,
            'social_instagram' => $social_instagram,
            'social_facebook' => $social_facebook,
            'social_whatsapp' => $social_whatsapp,
            'social_gmail' => $social_gmail
        ];

        $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = :value WHERE setting_key = :key");

        foreach ($updates as $key => $value) {
            $stmt->execute([':key' => $key, ':value' => $value]);
            if ($stmt->rowCount() == 0) {
                 // Try insert if update failed (meaning key didn't exist)
                 $insert = $pdo->prepare("INSERT IGNORE INTO api_settings (setting_key, setting_value) VALUES (:key, :value)");
                 $insert->execute([':key' => $key, ':value' => $value]);
            }
        }

        header("Location: index.php?status=success&msg=تم تحديث روابط التواصل الاجتماعي بنجاح");
        exit;

    } catch (PDOException $e) {
        // Log error
        header("Location: index.php?status=error&msg=حدث خطأ أثناء التحديث: " . $e->getMessage());
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>
