<?php
require_once '../init.php';
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(404);
    include '../404.php';
    exit;
}
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($pdo)) {
    $placement = $_POST['placement'] ?? '';
    $status = isset($_POST['status']) ? intval($_POST['status']) : 0;

    if (!empty($placement)) {
        try {
            $stmt = $pdo->prepare("UPDATE ads SET status = ? WHERE placement = ?");
            $success = $stmt->execute([$status, $placement]);
            
            echo json_encode(['success' => $success]);
            exit;
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
}

echo json_encode(['success' => false, 'error' => 'Invalid request']);
