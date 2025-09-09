<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__.'/db.php';

$pid   = (int)($_GET['project_id'] ?? 0);
$page  = max(1, (int)($_GET['page'] ?? 1));
$size  = min(50, max(1, (int)($_GET['page_size'] ?? 20)));
$off   = ($page-1)*$size;

if ($pid<=0){
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Bad project_id']);
  exit;
}


$cnt = $pdo->prepare("
  SELECT COUNT(*) 
  FROM comments 
  WHERE project_id=:p AND status='visible' AND parent_id IS NULL
");
$cnt->execute([':p'=>$pid]);
$total = (int)$cnt->fetchColumn();

$sql = "
  SELECT 
    c.id, c.content, c.created_at,
    u.id AS uid, u.name AS user_name, u.role AS user_role,
    COALESCE(rc.reply_count, 0) AS reply_count
  FROM comments c
  JOIN users u ON u.id=c.user_id
  LEFT JOIN (
    SELECT parent_id, COUNT(*) AS reply_count
    FROM comments
    WHERE project_id=:p AND status='visible' AND parent_id IS NOT NULL
    GROUP BY parent_id
  ) rc ON rc.parent_id = c.id
  WHERE c.project_id=:p AND c.status='visible' AND c.parent_id IS NULL
  ORDER BY c.created_at ASC
  LIMIT :lim OFFSET :off
";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':p',$pid,PDO::PARAM_INT);
$stmt->bindValue(':lim',$size,PDO::PARAM_INT);
$stmt->bindValue(':off',$off,PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$me   = (int)($_SESSION['user_id'] ?? 0);
$role = $_SESSION['role'] ?? '';
foreach ($rows as &$r) {
  $r['reply_count'] = (int)$r['reply_count'];
  $r['can_delete']  = ($me && ($me==(int)$r['uid'] || $role==='admin'));
  unset($r['uid']);
}

echo json_encode(['ok'=>true,'data'=>$rows,'total'=>$total,'page'=>$page,'page_size'=>$size]);
