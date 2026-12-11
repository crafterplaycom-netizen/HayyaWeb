<?php
/**
 * Visitors Statistics API
 * Returns visitor data for charts
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

require_once '../db.php';

// Get period parameter (default: 7d for 7 days)
$period = $_GET['period'] ?? '7d';

try {
    // Check if table exists
    $tableExists = $pdo->query("SHOW TABLES LIKE 'visitor_stats'")->rowCount() > 0;
    if (!$tableExists) {
        echo json_encode([
            'status' => 'error',
            'message' => 'جدول الإحصائيات غير موجود. قم بتشغيل setup_visitors_table.php أولاً',
            'data' => []
        ]);
        exit;
    }
    
    // Determine date range based on period
    $dateFormat = '%Y-%m-%d';
    $labelFormat = 'd M';
    
    switch ($period) {
        case '24h':
            // Last 24 hours - hourly breakdown
            $query = "
                SELECT 
                    DATE_FORMAT(hour_bucket, '%H:00') as label,
                    hour_bucket as sort_key,
                    COUNT(*) as total_visits,
                    COUNT(DISTINCT visitor_identity) as unique_visitors
                FROM (
                    SELECT 
                        DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') as hour_bucket,
                        COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address)) as visitor_identity
                    FROM site_visitors
                    WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)
                ) hourly_visitors
                GROUP BY hour_bucket, label
                ORDER BY sort_key ASC
            ";
            break;
            
        case '7d':
            // Last 7 days
            $query = "
                SELECT 
                    stat_date as label,
                    total_visits,
                    unique_visitors
                FROM visitor_stats 
                WHERE stat_date >= DATE_SUB(UTC_DATE(), INTERVAL 7 DAY)
                ORDER BY stat_date ASC
            ";
            break;
            
        case '30d':
            // Last 30 days
            $query = "
                SELECT 
                    stat_date as label,
                    total_visits,
                    unique_visitors
                FROM visitor_stats 
                WHERE stat_date >= DATE_SUB(UTC_DATE(), INTERVAL 30 DAY)
                ORDER BY stat_date ASC
            ";
            break;
            
        case '6m':
            // Last 6 months - monthly breakdown
            $query = "
                SELECT 
                    DATE_FORMAT(stat_date, '%Y-%m') as label,
                    SUM(total_visits) as total_visits,
                    SUM(unique_visitors) as unique_visitors
                FROM visitor_stats 
                WHERE stat_date >= DATE_SUB(UTC_DATE(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(stat_date, '%Y-%m')
                ORDER BY label ASC
            ";
            break;
            
        case '1y':
            // Last year - monthly breakdown
            $query = "
                SELECT 
                    DATE_FORMAT(stat_date, '%Y-%m') as label,
                    SUM(total_visits) as total_visits,
                    SUM(unique_visitors) as unique_visitors
                FROM visitor_stats 
                WHERE stat_date >= DATE_SUB(UTC_DATE(), INTERVAL 1 YEAR)
                GROUP BY DATE_FORMAT(stat_date, '%Y-%m')
                ORDER BY label ASC
            ";
            break;
            
        default:
            // Default to 7 days
            $query = "
                SELECT 
                    stat_date as label,
                    total_visits,
                    unique_visitors
                FROM visitor_stats 
                WHERE stat_date >= DATE_SUB(UTC_DATE(), INTERVAL 7 DAY)
                ORDER BY stat_date ASC
            ";
    }
    
    $stmt = $pdo->query($query);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format labels for Arabic days if needed
    $arabicDays = [
        'Sun' => 'الأحد',
        'Mon' => 'الاثنين', 
        'Tue' => 'الثلاثاء',
        'Wed' => 'الأربعاء',
        'Thu' => 'الخميس',
        'Fri' => 'الجمعة',
        'Sat' => 'السبت'
    ];
    
    $arabicMonths = [
        '01' => 'يناير',
        '02' => 'فبراير',
        '03' => 'مارس',
        '04' => 'أبريل',
        '05' => 'مايو',
        '06' => 'يونيو',
        '07' => 'يوليو',
        '08' => 'أغسطس',
        '09' => 'سبتمبر',
        '10' => 'أكتوبر',
        '11' => 'نوفمبر',
        '12' => 'ديسمبر'
    ];
    
    // Format labels
    foreach ($data as &$row) {
        unset($row['sort_key']);
        if ($period === '7d' || $period === '30d') {
            $date = new DateTime($row['label']);
            $dayName = $date->format('D');
            $day = $date->format('d');
            $row['label'] = ($arabicDays[$dayName] ?? $dayName) . ' ' . $day;
        } elseif ($period === '6m' || $period === '1y') {
            $parts = explode('-', $row['label']);
            if (count($parts) === 2) {
                $row['label'] = ($arabicMonths[$parts[1]] ?? $parts[1]) . ' ' . $parts[0];
            }
        }
        
        // Ensure numeric values
        $row['total_visits'] = (int)$row['total_visits'];
        $row['unique_visitors'] = (int)$row['unique_visitors'];
    }
    
    // --- Accurate Summary Calculation ---
    $currentTotal = 0;
    $previousTotal = 0;
    $todayDate = gmdate('Y-m-d');
    
    switch ($period) {
        case '24h':
            $currentTotal = (int)$pdo->query("SELECT COUNT(*) FROM site_visitors WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)")->fetchColumn();
            $previousTotal = (int)$pdo->query("SELECT COUNT(*) FROM site_visitors WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 48 HOUR) AND created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)")->fetchColumn();
            break;
            
        case '7d':
            // Current 7 days (including today)
            $currentTotal = (int)$pdo->query("SELECT SUM(total_visits) FROM visitor_stats WHERE stat_date > DATE_SUB(UTC_DATE(), INTERVAL 7 DAY)")->fetchColumn();
            // Previous 7 days (the 7 days before those)
            $previousTotal = (int)$pdo->query("SELECT SUM(total_visits) FROM visitor_stats WHERE stat_date > DATE_SUB(UTC_DATE(), INTERVAL 14 DAY) AND stat_date <= DATE_SUB(UTC_DATE(), INTERVAL 7 DAY)")->fetchColumn();
            break;
            
        case '30d':
            $currentTotal = (int)$pdo->query("SELECT SUM(total_visits) FROM visitor_stats WHERE stat_date > DATE_SUB(UTC_DATE(), INTERVAL 30 DAY)")->fetchColumn();
            $previousTotal = (int)$pdo->query("SELECT SUM(total_visits) FROM visitor_stats WHERE stat_date > DATE_SUB(UTC_DATE(), INTERVAL 60 DAY) AND stat_date <= DATE_SUB(UTC_DATE(), INTERVAL 30 DAY)")->fetchColumn();
            break;
            
        case '6m':
            $currentTotal = (int)$pdo->query("SELECT SUM(total_visits) FROM visitor_stats WHERE stat_date > DATE_SUB(UTC_DATE(), INTERVAL 6 MONTH)")->fetchColumn();
            $previousTotal = (int)$pdo->query("SELECT SUM(total_visits) FROM visitor_stats WHERE stat_date > DATE_SUB(UTC_DATE(), INTERVAL 12 MONTH) AND stat_date <= DATE_SUB(UTC_DATE(), INTERVAL 6 MONTH)")->fetchColumn();
            break;
            
        case '1y':
            $currentTotal = (int)$pdo->query("SELECT SUM(total_visits) FROM visitor_stats WHERE stat_date > DATE_SUB(UTC_DATE(), INTERVAL 1 YEAR)")->fetchColumn();
            $previousTotal = (int)$pdo->query("SELECT SUM(total_visits) FROM visitor_stats WHERE stat_date > DATE_SUB(UTC_DATE(), INTERVAL 2 YEAR) AND stat_date <= DATE_SUB(UTC_DATE(), INTERVAL 1 YEAR)")->fetchColumn();
            break;
    }

    $currentTotal = (int)($currentTotal ?? 0);
    $previousTotal = (int)($previousTotal ?? 0);

    // Get today's stats for the "Live" feel
    $todayCount = (int)$pdo->query("SELECT COUNT(*) FROM site_visitors WHERE visit_date = '$todayDate'")->fetchColumn();
    $todayUnique = (int)$pdo->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address))) FROM site_visitors WHERE visit_date = '$todayDate'")->fetchColumn();
    $periodUnique = 0;

    switch ($period) {
        case '24h':
            $periodUnique = (int)$pdo->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address))) FROM site_visitors WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)")->fetchColumn();
            break;

        case '7d':
            $periodUnique = (int)$pdo->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address))) FROM site_visitors WHERE visit_date > DATE_SUB(UTC_DATE(), INTERVAL 7 DAY)")->fetchColumn();
            break;

        case '30d':
            $periodUnique = (int)$pdo->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address))) FROM site_visitors WHERE visit_date > DATE_SUB(UTC_DATE(), INTERVAL 30 DAY)")->fetchColumn();
            break;

        case '6m':
            $periodUnique = (int)$pdo->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address))) FROM site_visitors WHERE visit_date > DATE_SUB(UTC_DATE(), INTERVAL 6 MONTH)")->fetchColumn();
            break;

        case '1y':
            $periodUnique = (int)$pdo->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(visitor_token, ''), CONCAT('ip:', ip_address))) FROM site_visitors WHERE visit_date > DATE_SUB(UTC_DATE(), INTERVAL 1 YEAR)")->fetchColumn();
            break;
    }
    
    // The total shown in the big number should match the selected period exactly.
    $displayTotal = $currentTotal;

    echo json_encode([
        'status' => 'success',
        'period' => $period,
        'data' => $data,
        'summary' => [
            'total_visits' => $displayTotal,
            'prev_total_visits' => $previousTotal,
            'unique_visitors' => $periodUnique,
            'today_visits' => $todayCount,
            'today_unique' => $todayUnique,
            'debug' => [
                'current' => $currentTotal,
                'previous' => $previousTotal,
                'period' => $period
            ]
        ]
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'data' => []
    ]);
}
?>
