<?php
declare(strict_types=1);
session_set_cookie_params(['path' => '/']); session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';

$project_id = (int)($_GET['project_id'] ?? 0);
if ($project_id <= 0) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'BAD_PROJECT']);
  exit;
}


$page     = max(1, (int)($_GET['page'] ?? 1));
$pageSize = (int)($_GET['page_size'] ?? 50);
if ($pageSize <= 0)   $pageSize = 50;
if ($pageSize > 200)  $pageSize = 200;
$offset   = ($page - 1) * $pageSize;


$stCount = $pdo->prepare("SELECT COUNT(*) FROM project_expenses WHERE project_id = :pid");
$stCount->execute([':pid'=>$project_id]);
$total = (int)$stCount->fetchColumn();


function fetchRows(PDO $pdo, int $project_id, int $limit, int $offset): array {
  $sql = "SELECT id, amount_wei, memo, proof_uri,
                 tx_hash, vendor_wallet, pay_tx_hash, source, created_at
          FROM project_expenses
          WHERE project_id = :pid
          ORDER BY id DESC
          LIMIT :lim OFFSET :off";
  $st = $pdo->prepare($sql);
  $st->bindValue(':pid', $project_id, PDO::PARAM_INT);
  $st->bindValue(':lim', $limit, PDO::PARAM_INT);
  $st->bindValue(':off', $offset, PDO::PARAM_INT);
  $st->execute();
  return $st->fetchAll(PDO::FETCH_ASSOC);
}
function fetchRowsFallback(PDO $pdo, int $project_id, int $limit, int $offset): array {
  $sql = "SELECT id, amount_wei, memo, proof_uri,
                 tx_hash, vendor_wallet, pay_tx_hash, created_at
          FROM project_expenses
          WHERE project_id = :pid
          ORDER BY id DESC
          LIMIT :lim OFFSET :off";
  $st = $pdo->prepare($sql);
  $st->bindValue(':pid', $project_id, PDO::PARAM_INT);
  $st->bindValue(':lim', $limit, PDO::PARAM_INT);
  $st->bindValue(':off', $offset, PDO::PARAM_INT);
  $st->execute();
  $rows = $st->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as &$r) { $r['source'] = 'manual'; }
  return $rows;
}

try {
  $rows = fetchRows($pdo, $project_id, $pageSize, $offset);
} catch (PDOException $e) {
  
  $rows = fetchRowsFallback($pdo, $project_id, $pageSize, $offset);
}


function weiToEth($wei) {
  $wei = (string)$wei;
  $wei = preg_replace('/^\s+|\s+$/', '', $wei);
  $wei = ltrim($wei, '0');
  if ($wei === '') return '0';
  $len = strlen($wei);
  if ($len <= 18) return '0.' . str_pad($wei, 18, '0', STR_PAD_LEFT);
  $int = substr($wei, 0, $len - 18);
  $dec = substr($wei, -18);
  $dec = rtrim($dec, '0');
  return $dec === '' ? $int : $int . '.' . $dec;
}


$out = [];
foreach ($rows as $r) {
  if (!empty($r['vendor_wallet'])) $r['vendor_wallet'] = strtolower($r['vendor_wallet']);
  $r['amount_eth'] = weiToEth($r['amount_wei']);
  $out[] = $r;
}

echo json_encode([
  'ok'     => true,
  'items'  => $out,
  'paging' => [
    'page'      => $page,
    'page_size' => $pageSize,
    'total'     => $total,
    'has_more'  => ($offset + $pageSize) < $total
  ]
]);
