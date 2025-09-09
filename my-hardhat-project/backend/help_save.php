<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__.'/db.php';

if (($_SESSION['role'] ?? '') !== 'admin'){
  http_response_code(403); echo json_encode(['ok'=>false,'error'=>'No permission']); exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$csrf = (string)($in['csrf_token'] ?? '');
if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
  http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Bad CSRF token']); exit;
}

$id        = (int)($in['id'] ?? 0);
$title     = trim((string)($in['title'] ?? ''));
$slug      = trim((string)($in['slug'] ?? ''));
$category  = trim((string)($in['category'] ?? ''));
$keywords  = trim((string)($in['keywords'] ?? ''));
$content   = (string)($in['content_html'] ?? '');
$status    = (string)($in['status'] ?? 'draft');

if ($title==='' || $slug==='' || $category==='' || !in_array($status,['draft','published'],true)){
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Bad params']); exit;
}

$author = (int)($_SESSION['user_id'] ?? 0);

try{
  if ($id>0){
    $sql="UPDATE help_articles 
          SET title=:t, slug=:s, category=:c, keywords=:k, content_html=:h, status=:st, author_id=:a 
          WHERE id=:id";
    $stmt=$pdo->prepare($sql);
    $stmt->execute([':t'=>$title,':s'=>$slug,':c'=>$category,':k'=>$keywords,':h'=>$content,':st'=>$status,':a'=>$author,':id'=>$id]);
  }else{
    $sql="INSERT INTO help_articles(title,slug,category,keywords,content_html,status,author_id)
          VALUES(:t,:s,:c,:k,:h,:st,:a)";
    $stmt=$pdo->prepare($sql);
    $stmt->execute([':t'=>$title,':s'=>$slug,':c'=>$category,':k'=>$keywords,':h'=>$content,':st'=>$status,':a'=>$author]);
    $id = (int)$pdo->lastInsertId();
  }
  echo json_encode(['ok'=>true,'id'=>$id]);
}catch(PDOException $e){
  if (strpos($e->getMessage(),'Duplicate entry')!==false){
    http_response_code(409); echo json_encode(['ok'=>false,'error'=>'Slug already exists']); exit;
  }
  http_response_code(500); echo json_encode(['ok'=>false,'error'=>'DB error']);
}
