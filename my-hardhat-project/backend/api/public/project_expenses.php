<?php
declare(strict_types=1);
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../db.php';

$pid   = (int)($_GET['project_id'] ?? 0);
$limit = min(max((int)($_GET['limit'] ?? 200), 1), 2000);

$q = $pdo->prepare("
  SELECT amount_wei, memo, proof_uri, vendor_wallet, pay_tx_hash, tx_hash, created_at
  FROM v_public_expenses
  WHERE project_id=?
  ORDER BY created_at DESC
  LIMIT $limit
");
$q->execute([$pid]);
$rows = $q->fetchAll(PDO::FETCH_ASSOC);

if (($_GET['format'] ?? '') === 'csv') {
  header('Content-Type: text/csv; charset=utf-8');
  header("Content-Disposition: attachment; filename=\"expenses_$pid.csv\"");
  $out = fopen('php://output','w');
  if (!empty($rows)) fputcsv($out, array_keys($rows[0]));
  foreach($rows as $r) fputcsv($out, $r);
  fclose($out); exit;
}
echo json_encode(['ok'=>true, 'items'=>$rows], JSON_UNESCAPED_UNICODE);
