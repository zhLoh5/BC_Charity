<?php
require 'db.php';

$id = $_GET['id'] ?? '';

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing donor ID']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.title, d.amount 
    FROM donations d 
    JOIN projects p ON d.project_id = p.id 
    WHERE d.donor_id = ?
    ORDER BY d.donated_at DESC
");
$stmt->execute([$id]);

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($results);
?>
