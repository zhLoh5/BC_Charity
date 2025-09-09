<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__.'/db.php';

$pid     = (int)($_GET['project_id'] ?? 0);
$parent  = (int)($_GET['parent_id'] ?? 0);
$page    = max(1, (int)($_GET['page'] ?? 1));
$size    = min(100, max(1, (int)($_GET['page_size'] ?? 20)));
$off     = ($page-1)*$size;

if ($pid<=0 || $parent<=0){
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Bad params']);
  exit;
}

$chk = $pdo->prepare("SELECT id FROM comments WHERE id=:id AND project_id=:p AND status<>'deleted'");
$chk->execute([':id'=>$parent, ':p'=>$pid]);
if (!$chk->fetchColumn()){
  http_response_code(404);
  echo json_encode(['ok'=>false,'error'=>'Parent not found']);
  exit;
}

$cnt = $pdo->prepare("
  SELECT COUNT(*) FROM comments 
  WHERE project_id=:p AND parent_id=:pid AND status='visible'
");
$cnt->execute([':p'=>$pid, ':pid'=>$parent]);
$total = (int)$cnt->fetchColumn();

$stmt = $pdo->prepare("
  SELECT c.id,c.content,c.created_at,u.id AS uid,u.name AS user_name,u.role AS user_role
  FROM comments c 
  JOIN users u ON u.id=c.user_id
  WHERE c.project_id=:p AND c.parent_id=:pid AND c.status='visible'
  ORDER BY c.created_at ASC
  LIMIT :lim OFFSET :off
");
$stmt->bindValue(':p',$pid,PDO::PARAM_INT);
$stmt->bindValue(':pid',$parent,PDO::PARAM_INT);
$stmt->bindValue(':lim',$size,PDO::PARAM_INT);
$stmt->bindValue(':off',$off,PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$me = (int)($_SESSION['user_id'] ?? 0);
$role = $_SESSION['role'] ?? '';
foreach ($rows as &$r) {
  $r['can_delete'] = ($me && ($me==(int)$r['uid'] || $role==='admin'));
  unset($r['uid']);
}

echo json_encode(['ok'=>true,'data'=>$rows,'total'=>$total,'page'=>$page,'page_size'=>$size]);
