<?php
/**
 * Visitor Geography API
 * Returns visitor counts per country for the last 24 hours
 */

header('Content-Type: application/json; charset=utf-8');
require_once '../db.php';

try {
    // Fetch unique visitors per country in the last 24 hours
    $stmt = $pdo->prepare("
        SELECT country_code, COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address))) as count 
        FROM site_visitors 
        WHERE last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR) 
          AND country_code IS NOT NULL 
        GROUP BY country_code 
        ORDER BY count DESC
    ");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'data' => $data
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'data' => []
    ]);
}
?>
