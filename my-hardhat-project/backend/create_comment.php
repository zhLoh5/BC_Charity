<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__.'/db.php';

if (!isset($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'Not logged in']);
  exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$pid = (int)($in['project_id'] ?? 0);
$content = trim((string)($in['content'] ?? ''));
$csrf = (string)($in['csrf_token'] ?? '');
$parent_id = isset($in['parent_id']) ? (int)$in['parent_id'] : null;

if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Bad CSRF token']);
  exit;
}

if ($pid<=0 || $content===''){
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Bad request']);
  exit;
}

if (mb_strlen($content) > 1000) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Too long']);
  exit;
}

$last = (int)($_SESSION['last_comment_at'] ?? 0);
if (time() - $last < 3) {
  http_response_code(429);
  echo json_encode(['ok'=>false,'error'=>'Too frequent']);
  exit;
}

$chk = $pdo->prepare("SELECT id FROM projects WHERE id=:id");
$chk->execute([':id'=>$pid]);
if (!$chk->fetchColumn()){
  http_response_code(404);
  echo json_encode(['ok'=>false,'error'=>'Project not found']);
  exit;
}

if ($parent_id){
  $s=$pdo->prepare("SELECT id FROM comments WHERE id=:cid AND project_id=:pid AND status<>'deleted'");
  $s->execute([':cid'=>$parent_id, ':pid'=>$pid]);
  if (!$s->fetchColumn()) $parent_id = null; 
}

$ip = inet_pton($_SERVER['REMOTE_ADDR'] ?? '') ?: null;
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
$uid = (int)$_SESSION['user_id'];


$hash = sha1(mb_strtolower(trim(preg_replace('/\s+/u',' ', $content))));
$dup = $pdo->prepare("
  SELECT id FROM comments 
  WHERE project_id=:p AND user_id=:u AND content_hash=:h 
    AND created_at >= (NOW() - INTERVAL 60 SECOND)
  LIMIT 1
");
$dup->execute([':p'=>$pid, ':u'=>$uid, ':h'=>$hash]);
if ($dup->fetchColumn()){
  http_response_code(409);
  echo json_encode(['ok'=>false,'error'=>'Duplicate comment (cooldown 60s)']);
  exit;
}

$stmt = $pdo->prepare("
  INSERT INTO comments(project_id,user_id,content,parent_id,status,content_hash)
  VALUES(:pid,:uid,:content,:parent,'visible',:hash)
");
$stmt->execute([
  ':pid'=>$pid,
  ':uid'=>$uid,
  ':content'=>$content,
  ':parent'=>$parent_id,
  ':hash'=>$hash
]);

$_SESSION['last_comment_at'] = time();
echo json_encode(['ok'=>true, 'id'=>(int)$pdo->lastInsertId()]);
