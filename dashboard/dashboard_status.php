<?php
header('Content-Type: application/json');
require_once '../db.php';

$response = [
    'db_status' => 'disconnected',
    'api_status' => 'offline',
    'api_latency' => 0,
    'notification_status' => 'active' // Hardcoded for now as per previous logic
];

// 1. Check DB
if (isset($pdo)) {
    try {
        // Simple query to ensure connection is valid
        $pdo->query("SELECT 1");
        $response['db_status'] = 'connected';
    } catch (PDOException $e) {
        $response['db_status'] = 'disconnected';
    }
}

// 2. Check API
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM api_settings WHERE setting_key IN ('api_url', 'api_key')");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $apiUrl = $settings['api_url'] ?? '';
        $apiKey = $settings['api_key'] ?? '';
        
        if ($apiUrl) {
            $start = microtime(true);
            
            // Use stream context for timeout and to ignore errors (so we get content even on 404/500)
            // Replicate headers from api_proxy.php to avoid 403 Forbidden
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $referer = "$scheme://$host/";
            $origin = "$scheme://$host";
            
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'ignore_errors' => true,
                    'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36\r\n" .
                                "Referer: $referer\r\n" .
                                "Origin: $origin\r\n" .
                                "Accept: application/json, text/plain, */*\r\n" .
                                "Accept-Language: en-US,en;q=0.9,ar;q=0.8\r\n" .
                                "Connection: close\r\n"
                ]
            ]);
            
            // Use 'leagues' action as a lightweight valid check
            $checkUrl = $apiUrl . "?action=leagues&api_key=" . $apiKey; 
            
            // Suppress warnings
            $content = @file_get_contents($checkUrl, false, $ctx);
            $end = microtime(true);
            
            $headers = $http_response_header ?? [];
            $response['debug_url'] = $checkUrl; // Debug info
            
            if ($content !== false) {
                 // Check if it's a valid 200 OK response
                 if (isset($headers[0]) && strpos($headers[0], '200') !== false) {
                     $latency = round(($end - $start) * 1000); // ms
                     $response['api_latency'] = $latency;
                     $response['api_status'] = 'connected';
                 } else {
                     // It connected but returned an error status (e.g. 404, 500)
                     $response['api_status'] = 'error';
                     $response['debug_header'] = $headers[0] ?? 'unknown';
                 }
            } else {
                 $response['api_status'] = 'error';
                 $response['debug_error'] = 'file_get_contents returned false';
            }
        } else {
             $response['api_status'] = 'not_configured';
        }
    } catch (Exception $e) {
        $response['api_status'] = 'error';
        $response['debug_exception'] = $e->getMessage();
    }
}

echo json_encode($response);
?>
