<?php
require_once '../init.php';
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(404);
    include '../404.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $placement = $_POST['ad_placement'] ?? '';
    $code = $_POST['ad_code'] ?? '';
    $status = isset($_POST['ad_status']) ? 1 : 0;

    if (empty($placement)) {
        header("Location: index.php?status=error&msg=" . urlencode("يرجى اختيار موضع الإعلان"));
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE ads SET code = ?, updated_at = NOW() WHERE placement = ?");
        $stmt->execute([$code, $placement]);

        header("Location: index.php?status=success&msg=" . urlencode("تم تحديث إعدادات الإعلان بنجاح"));
    } catch (PDOException $e) {
        header("Location: index.php?status=error&msg=" . urlencode("خطأ أثناء التحديث: " . $e->getMessage()));
    }
} else {
    header("Location: index.php");
}
exit;
