<?php
// backup_db.php - Optimized Script to Generate Full SQL Backup
require_once '../init.php';
require_once '../db.php';

// Security Check: Only Admin can backup
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die("Unauthorized Access");
}

// Configuration
$db_name = DB_NAME;
$filename = 'backup_' . $db_name . '_' . date('Y-m-d_H-i-s') . '.sql';

// Set Headers for Download
header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Disable output buffering to stream large files without memory issues
if (ob_get_level()) ob_end_clean();

try {
    echo "-- Database Backup: $db_name\n";
    echo "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    echo "-- Server Version: " . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . "\n\n";
    
    echo "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    echo "SET time_zone = \"+00:00\";\n";
    echo "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\n";
    echo "/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;\n";
    echo "/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;\n";
    echo "/*!40101 SET NAMES utf8mb4 */;\n\n";

    // Get All Tables
    $tables = [];
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }

    foreach ($tables as $table) {
        $num_fields = 0;
        
        echo "\n-- \n-- Structure for table `$table`\n-- \n";
        echo "DROP TABLE IF EXISTS `$table`;\n";
        
        $createStmt = $pdo->query("SHOW CREATE TABLE `$table`");
        $createRow = $createStmt->fetch(PDO::FETCH_NUM);
        echo $createRow[1] . ";\n\n";

        // Dump Data
        echo "-- \n-- Dumping data for table `$table`\n-- \n";
        
        $dataStmt = $pdo->query("SELECT * FROM `$table`");
        $rowCount = $dataStmt->rowCount();
        
        if ($rowCount > 0) {
            $insertHead = "INSERT INTO `$table` VALUES ";
            $values = [];
            $counter = 0;
            
            while ($row = $dataStmt->fetch(PDO::FETCH_ASSOC)) {
                $rowValues = array_map(function($value) use ($pdo) {
                    if ($value === null) return "NULL";
                    return $pdo->quote($value);
                }, array_values($row));
                
                $values[] = "(" . implode(", ", $rowValues) . ")";
                $counter++;
                
                // Flush every 500 rows to keep memory usage low
                if ($counter % 500 == 0) {
                    echo $insertHead . implode(", ", $values) . ";\n";
                    $values = [];
                }
            }
            
            // Flush remaining
            if (!empty($values)) {
                echo $insertHead . implode(", ", $values) . ";\n";
            }
        }
        echo "\n";
    }

    echo "\n/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;\n";
    echo "/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;\n";
    echo "/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;\n";
    echo "-- Backup completed successfully.";

} catch (PDOException $e) {
    echo "\n-- ERROR: " . $e->getMessage();
}

exit;
