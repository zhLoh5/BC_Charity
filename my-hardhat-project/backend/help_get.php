<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__.'/db.php';

$id   = (int)($_GET['id'] ?? 0);
$slug = trim((string)($_GET['slug'] ?? ''));
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');

if (!$id && !$slug){ http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Bad params']); exit; }

if ($id) { $sql="SELECT * FROM help_articles WHERE id=:id"; $b=[':id'=>$id]; }
else     { $sql="SELECT * FROM help_articles WHERE slug=:slug"; $b=[':slug'=>$slug]; }

$stmt=$pdo->prepare($sql); $stmt->execute($b);
$row=$stmt->fetch(PDO::FETCH_ASSOC);
if(!$row){ http_response_code(404); echo json_encode(['ok'=>false,'error'=>'Not found']); exit; }

if(!$isAdmin && $row['status']!=='published'){
  http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Not published']); exit;
}

echo json_encode(['ok'=>true,'data'=>$row]);
