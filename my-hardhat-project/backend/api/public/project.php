<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']);
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'bad id']); exit; }

$stmt = $pdo->prepare("SELECT * FROM v_public_projects WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'not found']); exit; }

if (($_GET['format'] ?? '') === 'csv') {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="project_'.$id.'.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, array_keys($row));
  fputcsv($out, array_values($row));
  fclose($out);
  exit;
}
echo json_encode(['ok'=>true, 'data'=>$row], JSON_UNESCAPED_UNICODE);
