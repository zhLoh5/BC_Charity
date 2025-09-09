// start_kyc.php
<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__.'/db.php';
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['ok'=>false]); exit; }
$userId = (int)$_SESSION['user_id'];
$role   = (string)($_SESSION['role'] ?? 'donor');

$ref = 'DEMO-'.bin2hex(random_bytes(6)); 
$pdo->prepare("INSERT INTO kyc_status (user_id, role, status, provider, ref_id)
               VALUES (?,?,?,?,?)
               ON DUPLICATE KEY UPDATE role=VALUES(role), status='pending', provider=VALUES(provider), ref_id=VALUES(ref_id)")
    ->execute([$userId, $role, 'pending', 'demo', $ref]);

echo json_encode(['ok'=>true, 'ref_id'=>$ref]);
