<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(404);
    include '../404.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = 'success';
    $msg = 'تم تحديث البيانات بنجاح';

    // 1. Handle App Names
    if (isset($_POST['app_name_new'])) {
        $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = ? WHERE setting_key = 'app_name_ar'");
        $stmt->execute([$_POST['app_name_new']]);
    }

    // 1.1 Handle Site Version
    if (isset($_POST['site_version'])) {
        // Check if exists first (optional but safer)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM api_settings WHERE setting_key = 'site_version'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $stmt = $pdo->prepare("INSERT INTO api_settings (setting_key, setting_value) VALUES ('site_version', ?)");
            $stmt->execute([$_POST['site_version']]);
        } else {
            $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = ? WHERE setting_key = 'site_version'");
            $stmt->execute([$_POST['site_version']]);
        }
    }

    // 2. Handle Logo Upload
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['site_logo'];
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_extensions)) {
            $filename = "logo-" . time() . "." . $ext;
            $target_path = __DIR__ . "/../assets/images/" . $filename;

            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                try {
                    // Fetch old logo to delete it
                    $stmt = $pdo->prepare("SELECT setting_value FROM api_settings WHERE setting_key = 'site_logo'");
                    $stmt->execute();
                    $old_logo = $stmt->fetchColumn();

                    // Update database
                    $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = ? WHERE setting_key = 'site_logo'");
                    $stmt->execute([$filename]);

                    // Delete old file
                    if ($old_logo && !str_contains($old_logo, 'logo-font.png') && $old_logo !== $filename) {
                        $old_file_path = __DIR__ . "/../assets/images/" . $old_logo;
                        if (file_exists($old_file_path)) {
                            unlink($old_file_path);
                        }
                    }
                } catch (PDOException $e) { $status = 'error'; $msg = 'خطأ: ' . $e->getMessage(); }
            }
        }
    }

    // 3. Handle Favicon Upload
    if (isset($_FILES['site_favicon']) && $_FILES['site_favicon']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['site_favicon'];
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'ico', 'svg', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_extensions)) {
            $filename = "favicon-" . time() . "." . $ext;
            $target_path = __DIR__ . "/../assets/images/" . $filename;

            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                try {
                    // Check if exists first
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM api_settings WHERE setting_key = 'site_favicon'");
                    $stmt->execute();
                    $exists = $stmt->fetchColumn();

                    $old_favicon = null;
                    if ($exists) {
                        $stmt = $pdo->prepare("SELECT setting_value FROM api_settings WHERE setting_key = 'site_favicon'");
                        $stmt->execute();
                        $old_favicon = $stmt->fetchColumn();
                        
                        $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = ? WHERE setting_key = 'site_favicon'");
                        $stmt->execute([$filename]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO api_settings (setting_key, setting_value) VALUES ('site_favicon', ?)");
                        $stmt->execute([$filename]);
                    }

                    // Delete old file
                    if ($old_favicon && !str_contains($old_favicon, 'logo-font.png') && $old_favicon !== $filename) {
                        $old_file_path = __DIR__ . "/../assets/images/" . $old_favicon;
                        if (file_exists($old_file_path)) {
                            unlink($old_file_path);
                        }
                    }
                } catch (PDOException $e) { $status = 'error'; $msg = 'خطأ: ' . $e->getMessage(); }
            }
        }
    }

    header("Location: index.php?status=$status&msg=" . urlencode($msg));
    exit;
} else {
    header("Location: index.php");
    exit;
}
?>
