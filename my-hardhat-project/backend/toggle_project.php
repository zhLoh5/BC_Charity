<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$project_id = $data['project_id'] ?? '';
$is_active = $data['is_active'] ?? '';

if ($project_id === '' || $is_active === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Missing project ID or status']);
    exit;
}

$stmt = $pdo->prepare("UPDATE projects SET is_active = ? WHERE id = ?");
$stmt->execute([$is_active, $project_id]);

echo json_encode(['success' => 'Project status updated']);
?>
