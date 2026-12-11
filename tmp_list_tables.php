<?php
require_once 'db.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo implode(", ", $tables);
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
