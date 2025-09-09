<?php
// backend/admin_update_kyc.php
declare(strict_types=1);

session_set_cookie_params(['path'=>'/']);
session_start();

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/db.php';


if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
  http_response_code(403); echo json_encode(['ok'=>false,'error'=>'NO_PERMISSION']); exit;
}

$raw = file_get_contents('php://input') ?: '';
$in  = json_decode($raw, true);
if (!is_array($in) || !$in) $in = $_POST ?: [];

$csrf   = (string)($in['csrf_token'] ?? '');
$userId = (int)($in['user_id'] ?? 0);
$status = (string)($in['status'] ?? 'approved'); 

if ($csrf === '' || $csrf !== ($_SESSION['csrf_token'] ?? '')) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'BAD_CSRF']); exit;
}
if ($userId <= 0 || !in_array($status, ['approved','rejected','pending'], true)) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'BAD_INPUT']); exit;
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE id=?");
$stmt->execute([$userId]);
$role = (string)$stmt->fetchColumn();
if ($role === '') { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'USER_NOT_FOUND']); exit; }
if (!in_array($role, ['charity','donor'], true)) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'ROLE_NOT_ALLOWED']); exit;
}

$pdo->prepare("
  REPLACE INTO kyc_status (user_id, role, status, provider, ref_id)
  VALUES (?, ?, ?, 'manual', CONCAT('ADMIN-', ?))
")->execute([$userId, $role, $status, (int)$_SESSION['user_id']]);

echo json_encode(['ok'=>true, 'user_id'=>$userId, 'status'=>$status]);
