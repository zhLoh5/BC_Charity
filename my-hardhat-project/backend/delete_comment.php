<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__.'/db.php';

if (!isset($_SESSION['user_id'])){
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'Not logged in']);
  exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$id  = (int)($in['id'] ?? 0);
$csrf = (string)($in['csrf_token'] ?? '');

if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Bad CSRF token']);
  exit;
}

if ($id<=0){
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Bad id']);
  exit;
}

$s = $pdo->prepare("SELECT user_id,status FROM comments WHERE id=:id");
$s->execute([':id'=>$id]);
$r = $s->fetch(PDO::FETCH_ASSOC);
if (!$r){
  http_response_code(404);
  echo json_encode(['ok'=>false,'error'=>'Not found']);
  exit;
}

$me = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

if ($me !== (int)$r['user_id'] && $role !== 'admin'){
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'No permission']);
  exit;
}

if ($r['status'] === 'deleted'){
  echo json_encode(['ok'=>true]); 
  exit;
}

$u = $pdo->prepare("UPDATE comments SET status='deleted' WHERE id=:id");
$u->execute([':id'=>$id]);

echo json_encode(['ok'=>true]);
