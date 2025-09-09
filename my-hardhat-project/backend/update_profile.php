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

function read_input(): array {
  $raw = file_get_contents('php://input');
  $json = json_decode($raw, true);
  if (is_array($json)) return $json;     
  if (!empty($_POST)) return $_POST;     
  parse_str($raw, $out);                 
  return is_array($out) ? $out : [];
}

$in    = read_input();
$name  = trim((string)($in['name']  ?? ''));
$email = trim((string)($in['email'] ?? ''));
$csrf  = (string)($in['csrf_token'] ?? '');


if (($_SESSION['csrf_token'] ?? '') !== '' && !hash_equals($_SESSION['csrf_token'], $csrf)) {
  http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Bad CSRF token']); exit;
}

if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Bad request']); exit;
}

$uid = (int)$_SESSION['user_id'];

try {
  
  $q = $pdo->prepare('SELECT id FROM users WHERE email = :e AND id <> :id LIMIT 1');
  $q->execute([':e'=>$email, ':id'=>$uid]);
  if ($q->fetch()) {
    http_response_code(409);
    echo json_encode(['ok'=>false,'error'=>'Email already in use']); exit;
  }

  $stmt = $pdo->prepare('UPDATE users SET name=:n, email=:e WHERE id=:id');
  $stmt->execute([':n'=>$name, ':e'=>$email, ':id'=>$uid]);

  echo json_encode(['ok'=>true, 'user'=>['name'=>$name,'email'=>$email]]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Server error']);
}
