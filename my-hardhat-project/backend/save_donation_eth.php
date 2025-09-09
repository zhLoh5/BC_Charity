<?php
// backend/save_donation_eth.php
declare(strict_types=1);
session_set_cookie_params(['path' => '/']);
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'Unauthorized']); exit; }

require __DIR__ . '/db.php';
require __DIR__ . '/aml_lib.php';


$in = $_POST;
if (empty($in)) {
  $raw = file_get_contents('php://input');
  if ($raw) { $in = json_decode($raw, true) ?: []; }
}

$csrf        = (string)($in['csrf_token']   ?? '');
$project_id  = (int)($in['project_id']      ?? 0);
$amount_wei  = preg_replace('/\D/','', (string)($in['amount_wei'] ?? '')); 
$tx_hash     = (string)($in['tx_hash']      ?? '');
$from_wallet = strtolower(trim((string)($in['from_wallet'] ?? '')));

if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'BAD_CSRF']); exit;
}


if ($project_id <= 0 || $amount_wei === '' || bccomp($amount_wei,'0')<=0) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'MISSING_FIELDS']); exit;
}
if (!preg_match('/^0x[a-fA-F0-9]{64}$/', $tx_hash)) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'BAD_TX_HASH']); exit;
}


$st = $pdo->prepare("SELECT id,is_active FROM projects WHERE id=? LIMIT 1");
$st->execute([$project_id]);
$proj = $st->fetch(PDO::FETCH_ASSOC);
if (!$proj || (int)$proj['is_active'] !== 1) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'PROJECT_INVALID']); exit;
}

$donor_id = (int)$_SESSION['user_id'];
$st = $pdo->prepare("SELECT metamask_address FROM users WHERE id=? LIMIT 1");
$st->execute([$donor_id]);
$dbWallet = strtolower(trim((string)$st->fetchColumn()));
if ($dbWallet && $from_wallet && $dbWallet !== strtolower($from_wallet)) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'WALLET_MISMATCH']); exit;
}



$kycNeed = donorKycRequired($pdo, $donor_id, $amount_wei);
if ($kycNeed && !kycApproved($pdo, $donor_id)) {
 
  logAml($pdo, $donor_id, 'donate', $amount_wei, $project_id, 'high', 'kyc_required_not_approved');
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'KYC_REQUIRED']); exit;
}


list($risk, $reason) = riskCheck($pdo, $donor_id, 'donate', $amount_wei, $project_id, $from_wallet);
logAml($pdo, $donor_id, 'donate', $amount_wei, $project_id, $risk, $reason);
if ($risk === 'high') {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'AML_BLOCKED','reason'=>$reason]); exit;
}


$amount_eth = bcdiv($amount_wei, bcpow('10','18'), 18); 


try {
  $stmt = $pdo->prepare("
    INSERT INTO donations (donor_id, project_id, method, amount_eth, tx_hash, status)
    VALUES (?, ?, 'ETH', ?, ?, 'COMPLETED')
  ");
  $stmt->execute([$donor_id, $project_id, $amount_eth, $tx_hash]);

  echo json_encode(['ok'=>true, 'amount_eth'=>$amount_eth, 'tx_hash'=>$tx_hash]);
} catch (Throwable $e) {
  http_response_code(500); echo json_encode(['ok'=>false,'error'=>'DB_ERROR','detail'=>$e->getMessage()]);
}
