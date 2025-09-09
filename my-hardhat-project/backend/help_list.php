<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__.'/db.php';

$q        = trim((string)($_GET['q'] ?? ''));
$cat      = trim((string)($_GET['category'] ?? ''));
$status   = trim((string)($_GET['status'] ?? 'published')); 
$page     = max(1, (int)($_GET['page'] ?? 1));
$size     = min(50, max(1, (int)($_GET['page_size'] ?? 20)));
$off      = ($page-1)*$size;

$isAdmin  = (($_SESSION['role'] ?? '') === 'admin');

if (!$isAdmin && $status !== 'published') $status = 'published';

$where = [];
$bind  = [];

if ($status) { $where[] = "status=:status"; $bind[':status']=$status; }
if ($cat)    { $where[] = "category=:cat";  $bind[':cat']=$cat; }

if ($q !== '') {
  
  $where[] = "(title LIKE :q OR keywords LIKE :q OR content_html LIKE :q)";
  $bind[':q'] = '%'.$q.'%';
}

$sqlWhere = $where ? ('WHERE '.implode(' AND ', $where)) : '';

$cnt = $pdo->prepare("SELECT COUNT(*) FROM help_articles $sqlWhere");
$cnt->execute($bind);
$total = (int)$cnt->fetchColumn();

$sql = "SELECT id,title,slug,category,keywords,content_html,status,updated_at 
        FROM help_articles $sqlWhere
        ORDER BY updated_at DESC
        LIMIT :lim OFFSET :off";
$stmt = $pdo->prepare($sql);
foreach($bind as $k=>$v){ $stmt->bindValue($k,$v); }
$stmt->bindValue(':lim',$size,PDO::PARAM_INT);
$stmt->bindValue(':off',$off,PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['ok'=>true,'data'=>$rows,'total'=>$total,'page'=>$page,'page_size'=>$size]);
