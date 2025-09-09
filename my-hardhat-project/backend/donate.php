<?php
declare(strict_types=1);

session_set_cookie_params(['path'=>'/']);
session_start();
header('Content-Type: application/json; charset=utf-8');

require __DIR__.'/db.php';
require __DIR__.'/aml_lib.php';

function fail(int $code, string $msg, array $debug = []) {
  http_response_code($code);
  echo json_encode(['ok'=>false,'error'=>$msg,'debug'=>$debug], JSON_UNESCAPED_UNICODE);
  exit;
}

if (empty($_SESSION['user_id'])) fail(401, 'NOT_LOGIN');
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['donor','admin'], true)) fail(403, 'ROLE_NOT_ALLOWED');
$userId = (int)$_SESSION['user_id'];


$raw   = file_get_contents('php://input') ?: '';
$input = json_decode($raw, true);
if (!is_array($input) || !$input) $input = $_POST ?: [];


$csrf = (string)($input['csrf_token'] ?? '');
if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
  fail(400, 'CSRF_FAIL');
}


$projectId  = (int)($input['project_id'] ?? $input['projectId'] ?? 0);
$method     = strtoupper(trim((string)($input['method'] ?? '')));
$amountEth  = trim((string)($input['amount_eth'] ?? $input['amountEth'] ?? ''));
$amountUsd  = trim((string)($input['amount_usd'] ?? $input['amountUsd'] ?? ''));
$txHash     = trim((string)($input['tx_hash']     ?? $input['txHash']     ?? ''));
$fromWallet = strtolower(trim((string)($input['from_wallet'] ?? $input['fromWallet'] ?? '')));
$isPrecheck = !empty($input['precheck']);


if ($method === '') {
  if ($amountEth !== '') $method = 'ETH';
  elseif ($amountUsd !== '') $method = 'USD';
}
if ($projectId <= 0 || !in_array($method, ['ETH','USD'], true)) {
  fail(400, 'BAD_INPUT', ['project_id'=>$projectId,'method'=>$method]);
}


$stmt = $pdo->prepare("SELECT id, charity_id, is_active, contract_id FROM projects WHERE id=? LIMIT 1");
$stmt->execute([$projectId]);
$proj = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$proj) fail(404, 'PROJECT_NOT_FOUND');
if ((int)$proj['charity_id'] === $userId) fail(403, 'OWNER_CANNOT_DONATE');
if ((int)$proj['is_active'] !== 1) fail(400, 'PROJECT_INACTIVE');

if ($method === 'ETH' && ((int)$proj['contract_id'] ?? 0) <= 0) {
  fail(400, 'CONTRACT_ID_MISSING');
}

$stmt = $pdo->prepare("SELECT metamask_address FROM users WHERE id=?");
$stmt->execute([$userId]);
$dbWallet = strtolower((string)$stmt->fetchColumn());


$amountWei = '0';
if ($method === 'ETH') {
  if ($amountEth === '' || !is_numeric($amountEth) || (float)$amountEth <= 0) {
    fail(400, 'BAD_AMOUNT_ETH');
  }
  $amountWei = ethToWeiString($amountEth);
} else {
  if ($amountUsd === '' || !is_numeric($amountUsd) || (float)$amountUsd <= 0) {
    fail(400, 'BAD_AMOUNT_USD');
  }
}


if ($isPrecheck) {
  
  if ($method === 'ETH' && donorKycRequired($pdo, $userId, $amountWei) && !kycApproved($pdo, $userId)) {
    fail(403, 'KYC_REQUIRED');
  }
  
  list($risk, $reason) = riskCheck($pdo, $userId, 'donate', $amountWei, $projectId, ($method==='ETH' ? $fromWallet : null));
  if ($risk === 'high') fail(403, 'AML_BLOCKED', ['reason'=>$reason]);
  echo json_encode(['ok'=>true, 'precheck'=>true, 'next'=>$method, 'contract_id'=>(int)$proj['contract_id']]);
  exit;
}


if ($method === 'ETH') {
  
  if (!preg_match('/^0x[a-fA-F0-9]{40}$/', $fromWallet) || $dbWallet === '' || $fromWallet !== $dbWallet) {
    fail(403, 'WALLET_NOT_MATCH');
  }
  if ($txHash === '' || !preg_match('/^0x[a-fA-F0-9]{64}$/', $txHash)) {
    fail(400, 'BAD_TX_HASH');
  }
 
  if (donorKycRequired($pdo, $userId, $amountWei) && !kycApproved($pdo, $userId)) {
    fail(403, 'KYC_REQUIRED');
  }
}


list($risk, $reason) = riskCheck($pdo, $userId, 'donate', $amountWei, $projectId, ($method==='ETH' ? $fromWallet : null));
logAml($pdo, $userId, 'donate', $amountWei, $projectId, $risk, $reason);
if ($risk === 'high') fail(403, 'AML_BLOCKED', ['reason'=>$reason]);

try {
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
  $pdo->beginTransaction();


  $stmt = $pdo->prepare("SELECT id, is_active FROM projects WHERE id=:pid FOR UPDATE");
  $stmt->execute(['pid'=>$projectId]);
  $p2 = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$p2) throw new RuntimeException('Project not found');
  if ((int)$p2['is_active'] !== 1) throw new RuntimeException('Project is closed');

  if ($method === 'ETH') {
    $pdo->prepare("
      INSERT INTO donations (project_id, donor_id, method, amount_eth, amount_usd, tx_hash, status, payer_email, created_at)
      VALUES (:pid, :uid, 'ETH', :aeth, NULL, :tx, 'COMPLETED', NULL, NOW())
    ")->execute([
      'pid'=>$projectId, 'uid'=>$userId, 'aeth'=>(float)$amountEth, 'tx'=>($txHash!==''?$txHash:null)
    ]);
    $pdo->prepare("UPDATE projects SET amount_raised_eth = amount_raised_eth + :inc WHERE id = :pid")
        ->execute(['inc'=>(float)$amountEth, 'pid'=>$projectId]);
  } else {
    $pdo->prepare("
      INSERT INTO donations (project_id, donor_id, method, amount_eth, amount_usd, tx_hash, status, payer_email, created_at)
      VALUES (:pid, :uid, 'USD', NULL, :ausd, :tx, 'COMPLETED', NULL, NOW())
    ")->execute([
      'pid'=>$projectId, 'uid'=>$userId, 'ausd'=>(float)$amountUsd, 'tx'=>($txHash!==''?$txHash:null)
    ]);
    $pdo->prepare("UPDATE projects SET amount_raised = amount_raised + :inc WHERE id = :pid")
        ->execute(['inc'=>(float)$amountUsd, 'pid'=>$projectId]);
  }

  $stmt = $pdo->prepare("SELECT goal_amount, amount_raised_eth FROM projects WHERE id=:pid");
  $stmt->execute(['pid'=>$projectId]);
  $now = $stmt->fetch(PDO::FETCH_ASSOC);
  if ($now) {
    $goal   = (float)($now['goal_amount'] ?? 0);
    $raised = (float)($now['amount_raised_eth'] ?? 0);
    if ($goal > 0 && $raised >= $goal) {
      $pdo->prepare("UPDATE projects SET is_active=0 WHERE id=:pid")->execute(['pid'=>$projectId]);
    }
  }

  $pdo->commit();


  $stmt = $pdo->prepare("SELECT is_active, goal_amount, amount_raised_eth, amount_raised FROM projects WHERE id=:pid");
  $stmt->execute(['pid'=>$projectId]);
  $totals = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

  echo json_encode([
    'ok'=>true,
    'project_id'=>$projectId,
    'method'=>$method,
    'tx_hash'=>($txHash!==''?$txHash:null),
    'totals'=>[
      'is_active'=>(int)($totals['is_active'] ?? 0),
      'goal_amount'=>(float)($totals['goal_amount'] ?? 0),
      'amount_raised_eth'=>(float)($totals['amount_raised_eth'] ?? 0),
      'amount_raised'=>(float)($totals['amount_raised'] ?? 0),
    ],
  ]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  fail(400, $e->getMessage());
}
