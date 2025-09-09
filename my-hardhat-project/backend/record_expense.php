<?php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']); session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors','0');

require __DIR__.'/db.php';

$raw = file_get_contents('php://input') ?: '';
$in  = json_decode($raw, true) ?: [];

$pid    = (int)($in['project_id'] ?? 0);
$wei    = trim((string)($in['amount_wei'] ?? '0'));      
$memo   = trim((string)($in['memo'] ?? ''));
$proof  = trim((string)($in['proof_uri'] ?? ''));
$tx     = strtolower(trim((string)($in['tx_hash'] ?? '')));          
$vendor = strtolower(trim((string)($in['vendor_wallet'] ?? '')));
$paytx  = strtolower(trim((string)($in['pay_tx_hash'] ?? '')));      

$sourceIn = trim((string)($in['source'] ?? ''));
$allowed  = ['onchain_vendor_payment','manual'];
$source   = in_array($sourceIn, $allowed, true) ? $sourceIn : 'manual';


if ($pid <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'BAD_INPUT:project_id']); exit; }

if (!preg_match('/^[0-9]+$/', $wei) || $wei === '0') {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'BAD_INPUT:amount_wei']);
  exit;
}

if ($source === 'onchain_vendor_payment' && $paytx === '') {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'REQUIRE:pay_tx_hash']);
  exit;
}


$stmt = $pdo->prepare("SELECT charity_id FROM projects WHERE id=?");
$stmt->execute([$pid]);
$charityId = (int)$stmt->fetchColumn();
if ($charityId !== (int)($_SESSION['user_id'] ?? 0)) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'NO_PERMISSION']);
  exit;
}

$st = $pdo->prepare("SELECT status FROM kyc_status WHERE user_id=? AND role='charity'");
$st->execute([$charityId]);
$kyc = (string)$st->fetchColumn();
if ($kyc !== 'approved') {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'KYC_REQUIRED']);
  exit;
}

if ($vendor !== '' && !preg_match('/^0x[a-fA-F0-9]{40}$/', $vendor)) $vendor = '';
if ($paytx  !== '' && !preg_match('/^0x[a-fA-F0-9]{64}$/', $paytx))   $paytx  = '';
if ($tx     !== '' && !preg_match('/^0x[a-fA-F0-9]{64}$/', $tx))      $tx     = '';

try {
  $pdo->beginTransaction();

  
  $sql = "
    INSERT INTO project_expenses
      (project_id, amount_wei, memo, proof_uri,
       tx_hash, vendor_wallet, pay_tx_hash, source, created_by)
    VALUES
      (:pid, :wei, :memo, :proof,
       :tx, :vendor, :paytx, :source, :uid)
  ";
  $st = $pdo->prepare($sql);
  $st->bindValue(':pid',    $pid, PDO::PARAM_INT);
  $st->bindValue(':wei',    $wei); 
  $st->bindValue(':memo',   $memo);
  $st->bindValue(':proof',  $proof);
  $st->bindValue(':tx',     $tx);
  $st->bindValue(':vendor', $vendor);
  $st->bindValue(':paytx',  $paytx);
  $st->bindValue(':source', $source);
  $st->bindValue(':uid',    (int)$_SESSION['user_id'], PDO::PARAM_INT);
  $st->execute();
  $expId = (int)$pdo->lastInsertId();

 
  $upd = $pdo->prepare("UPDATE projects SET amount_spent_wei = amount_spent_wei + :wei WHERE id = :pid");
  $upd->execute([':wei'=>$wei, ':pid'=>$pid]);
    if ($upd->rowCount() !== 1) {
      throw new RuntimeException('PROJECT_NOT_FOUND');
    }


  $pdo->commit();
  echo json_encode(['ok'=>true,'id'=>$expId]);
  exit;

} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'DB_ERROR','msg'=>$e->getMessage()]);
  exit;
}
