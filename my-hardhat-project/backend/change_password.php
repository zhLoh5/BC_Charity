<?php
declare(strict_types=1);
session_set_cookie_params(['path' => '/']);
session_start();
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'Not logged in']); exit;
}

$in         = json_decode(file_get_contents('php://input'), true) ?? [];
$csrfBody   = trim((string)($in['csrf_token'] ?? ''));
$csrfHeader = trim((string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
$csrf       = $csrfBody !== '' ? $csrfBody : $csrfHeader;

if ($csrf === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Bad CSRF token']); exit;
}

$current = trim((string)($in['current_password'] ?? ''));
$new     = trim((string)($in['new_password'] ?? ''));

if ($current === '' || $new === '' || strlen($new) < 8) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Bad request']); exit;
}
if (hash_equals($current, $new)) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'New password equals current']); exit;
}

$uid = (int)$_SESSION['user_id'];

try {
  
  $hasPassword = (bool)$pdo->query("SHOW COLUMNS FROM users LIKE 'password'")->fetch();
  $hasHash     = (bool)$pdo->query("SHOW COLUMNS FROM users LIKE 'password_hash'")->fetch();
  if (!$hasPassword && !$hasHash) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'No password column']); exit;
  }

  if ($hasPassword && $hasHash) {
    $sql = "SELECT `password`, password_hash FROM users WHERE id=:id LIMIT 1";
  } elseif ($hasPassword) {
    $sql = "SELECT `password` FROM users WHERE id=:id LIMIT 1";
  } else {
    $sql = "SELECT password_hash FROM users WHERE id=:id LIMIT 1";
  }

  $stmt = $pdo->prepare($sql);
  $stmt->execute([':id'=>$uid]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'User not found']); exit; }

  $stored = '';
  if ($hasPassword) $stored = (string)($row['password'] ?? '');
  if ($stored === '' && $hasHash) $stored = (string)($row['password_hash'] ?? '');

  $ok = false;
  if ($stored !== '') {
    $info = password_get_info($stored);
    if (!empty($info['algo'])) $ok = password_verify($current, $stored);
    if (!$ok && hash_equals($stored, $current))                $ok = true;
    if (!$ok && hash_equals($stored, md5($current)))           $ok = true;
    if (!$ok && hash_equals($stored, hash('sha256',$current))) $ok = true;
  }
  if (!$ok) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Current password is incorrect']); exit;
  }

 
  $newHash = password_hash($new, PASSWORD_DEFAULT);

  if ($hasPassword && $hasHash) {
    
    $upd = $pdo->prepare("UPDATE users SET `password`=:h, password_hash=NULL WHERE id=:id");
    $upd->execute([':h'=>$newHash, ':id'=>$uid]);
  } elseif ($hasPassword) {
    $upd = $pdo->prepare("UPDATE users SET `password`=:h WHERE id=:id");
    $upd->execute([':h'=>$newHash, ':id'=>$uid]);
  } else { 
    $upd = $pdo->prepare("UPDATE users SET password_hash=:h WHERE id=:id");
    $upd->execute([':h'=>$newHash, ':id'=>$uid]);
  }

  echo json_encode(['ok'=>true]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Server error']);
}
