<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(404);
    include '../404.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['site_logo'])) {
    $file = $_FILES['site_logo'];
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_extensions)) {
        header("Location: index.php?status=error&msg=" . urlencode("نوع الملف غير مسموح به"));
        exit;
    }

    $filename = "logo-" . time() . "." . $ext;
    $target_path = __DIR__ . "/assets/images/" . $filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        try {
            // Fetch old logo to delete it
            $stmt = $pdo->prepare("SELECT setting_value FROM api_settings WHERE setting_key = 'site_logo'");
            $stmt->execute();
            $old_logo = $stmt->fetchColumn();

            // Update database with new logo
            $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = ? WHERE setting_key = 'site_logo'");
            $stmt->execute([$filename]);

            // Delete old file if it's not the default one
            if ($old_logo && $old_logo !== 'logo-font.png' && $old_logo !== $filename) {
                $old_file_path = __DIR__ . "/assets/images/" . $old_logo;
                if (file_exists($old_file_path)) {
                    unlink($old_file_path);
                }
            }

            header("Location: index.php?status=success&msg=" . urlencode("تم تحديث الشعار بنجاح"));
            exit;
        } catch (PDOException $e) {
            header("Location: index.php?status=error&msg=" . urlencode("خطأ في قاعدة البيانات: " . $e->getMessage()));
            exit;
        }
    } else {
        header("Location: index.php?status=error&msg=" . urlencode("فشل في رفع الملف"));
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>
