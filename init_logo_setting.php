<?php
require_once 'db.php';

try {
    // Check if site_logo exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM api_settings WHERE setting_key = 'site_logo'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO api_settings (setting_key, setting_value) VALUES ('site_logo', 'assets/images/logo-font.png')");
        $stmt->execute();
        echo "Successfully added site_logo setting.\n";
    } else {
        echo "site_logo setting already exists.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
