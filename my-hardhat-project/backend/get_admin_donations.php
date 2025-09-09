<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']);
session_start();


header('Content-Type: application/json; charset=utf-8');

require __DIR__.'/db.php';


if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'FORBIDDEN']);
  exit;
}

$page      = max(1, (int)($_GET['page'] ?? 1));
$pageSize  = min(100, max(10, (int)($_GET['page_size'] ?? 50)));
$offset    = ($page - 1) * $pageSize;
$q         = trim((string)($_GET['q'] ?? ''));
$method    = strtoupper(trim((string)($_GET['method'] ?? ''))); 
$status    = strtoupper(trim((string)($_GET['status'] ?? ''))); 

$where = [];
$args  = [];

if ($q !== '') {

  $where[] = "(p.title LIKE :q OR u.name LIKE :q OR u.email LIKE :q OR d.tx_hash LIKE :q)";
  $args[':q'] = "%{$q}%";
}
if (in_array($method, ['ETH','USD'], true)) {
  $where[] = "d.method = :m";
  $args[':m'] = $method;
}
if ($status !== '') {
  $where[] = "d.status = :s";
  $args[':s'] = $status;
}

$whereSql = $where ? ('WHERE '.implode(' AND ', $where)) : '';


$sqlCount = "
  SELECT COUNT(*)
  FROM donations d
  JOIN projects p ON p.id = d.project_id
  JOIN users u    ON u.id = d.donor_id
  $whereSql
";
$stmt = $pdo->prepare($sqlCount);
$stmt->execute($args);
$total = (int)$stmt->fetchColumn();


$sql = "
SELECT
  d.id, d.project_id, p.title AS project_title,
  d.donor_id, u.name AS donor_name, u.email AS donor_email,
  d.method, d.amount_eth, d.amount_usd, d.tx_hash, d.status, d.created_at,
  ac.risk_level, ac.reason AS aml_reason, ac.created_at AS aml_at
FROM donations d
JOIN projects p ON p.id = d.project_id
JOIN users u    ON u.id = d.donor_id
LEFT JOIN (
  SELECT x.user_id, x.project_id, x.risk_level, x.reason, x.created_at
  FROM aml_checks x
  JOIN (
    SELECT user_id, project_id, MAX(created_at) AS max_created
    FROM aml_checks
    WHERE action IN ('donate','donate_precheck')
    GROUP BY user_id, project_id
  ) m ON m.user_id=x.user_id AND m.project_id=x.project_id AND m.max_created=x.created_at
) ac ON ac.user_id = d.donor_id AND ac.project_id = d.project_id
$whereSql
ORDER BY d.created_at DESC
LIMIT :lim OFFSET :off
";

$stmt = $pdo->prepare($sql);
foreach ($args as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $pageSize, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset,  PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
  'ok'=>true,
  'total'=>$total,
  'page'=>$page,
  'page_size'=>$pageSize,
  'data'=>$rows,
]);
