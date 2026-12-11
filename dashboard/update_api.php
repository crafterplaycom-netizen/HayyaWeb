<?php
require_once '../init.php';
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(404);
    include '../404.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $api_url = $_POST['api_url'] ?? '';
    $api_key = $_POST['api_key'] ?? '';

    if (isset($pdo)) {
        try {
            // Update API URL
            $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = :value WHERE setting_key = 'api_url'");
            $stmt->execute([':value' => $api_url]);

            // Update API Key
            $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = :value WHERE setting_key = 'api_key'");
            $stmt->execute([':value' => $api_key]);

            // Success redirect
            header("Location: index.php?status=success&msg=تم تحديث إعدادات API بنجاح");
            exit;

        } catch (PDOException $e) {
            // Error redirect
            header("Location: index.php?status=error&msg=حدث خطأ أثناء التحديث: " . urlencode($e->getMessage()));
            exit;
        }
    } else {
        header("Location: index.php?status=error&msg=فشل الاتصال بقاعدة البيانات");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>
