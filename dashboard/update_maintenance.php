<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(404);
    include '../404.php';
    exit;
}

if (isset($_POST['mode'])) {
    $mode = $_POST['mode'] === 'on' ? 'on' : 'off';
    
    try {
        $stmt = $pdo->prepare("UPDATE api_settings SET setting_value = ? WHERE setting_key = 'maintenance_mode'");
        $stmt->execute([$mode]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Missing mode parameter']);
}
?>
