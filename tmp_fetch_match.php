<?php
require_once 'db.php';
$stmt = $pdo->prepare("SELECT * FROM matches WHERE id = ? OR api_id = ?");
$stmt->execute([87, 87]);
$match = $stmt->fetch();
if ($match) {
    echo json_encode($match, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} else {
    echo "Match not found";
}
?>
