<?php
/**
 * Online Visitors Count API
 * Returns the number of visitors in the last 5 minutes
 */

header('Content-Type: application/json; charset=utf-8');
require_once '../db.php';

try {
    // We consider someone "online" if they had activity in the last 5 minutes
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address)))
        FROM site_visitors 
        WHERE last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)
    ");
    $count = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'count' => (int)$count
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'count' => 0
    ]);
}
?>
