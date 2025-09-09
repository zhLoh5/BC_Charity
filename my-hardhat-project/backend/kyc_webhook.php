// kyc_webhook.php
<?php
declare(strict_types=1);
require __DIR__.'/db.php';
header('Content-Type: application/json; charset=utf-8');

$userId = (int)($_POST['user_id'] ?? 0);
$status = (string)($_POST['status'] ?? 'rejected'); 
if ($userId<=0 || !in_array($status,['approved','rejected'],true)) { http_response_code(400); echo json_encode(['ok'=>false]); exit; }

$pdo->prepare("UPDATE kyc_status SET status=?, updated_at=NOW() WHERE user_id=?")->execute([$status, $userId]);
echo json_encode(['ok'=>true]);
