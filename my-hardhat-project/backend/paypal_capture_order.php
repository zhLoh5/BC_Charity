<?php
// paypal_capture_order.php
declare(strict_types=1);
session_set_cookie_params(['path' => '/']);
session_start();
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/db.php';
require __DIR__ . '/paypal_config.php';

try {
  if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Not logged in']);
    exit;
  }
  $userId = (int)$_SESSION['user_id'];

  $in = json_decode(file_get_contents('php://input'), true) ?? [];
  $orderID   = (string)($in['orderID'] ?? '');
  $projectId = (int)($in['project_id'] ?? 0);
  $csrf      = (string)($in['csrf_token'] ?? '');

  if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Bad CSRF']);
    exit;
  }
  if ($projectId <= 0 || $orderID === '') {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Invalid input']);
    exit;
  }

  $token = paypal_get_access_token($PAYPAL_CLIENT_ID, $PAYPAL_SECRET, $PAYPAL_API_BASE);

  $url = rtrim($PAYPAL_API_BASE, '/') . '/v2/checkout/orders/' . rawurlencode($orderID) . '/capture';
  $ch = curl_init();
  curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
      'Content-Type: application/json',
      'Authorization: Bearer ' . $token
    ],
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => '{}' 
  ]);
  $resp = curl_exec($ch);
  if ($resp === false) throw new Exception('Capture curl error: ' . curl_error($ch));
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $json = json_decode($resp, true);
  if ($code !== 201 || empty($json['status'])) {
    throw new Exception('Capture error: ' . $resp);
  }

  $status     = $json['status']; 
  $pu         = $json['purchase_units'][0] ?? [];
  $capture    = $pu['payments']['captures'][0] ?? [];
  $captureId  = $capture['id'] ?? '';
  $amountVal  = $capture['amount']['value'] ?? '0.00';
  $currency   = $capture['amount']['currency_code'] ?? 'USD';
  $payerEmail = $json['payer']['email_address'] ?? null;

  if ($status !== 'COMPLETED' || $captureId === '') {
    throw new Exception('Payment not completed: ' . $resp);
  }

  $pdo->beginTransaction();

  $stmt = $pdo->prepare("
    INSERT INTO donations
      (project_id, donor_id, method, amount_eth, amount_usd, tx_hash, status, payer_email, created_at)
    VALUES
      (?, ?, 'USD', NULL, ?, ?, 'COMPLETED', ?, NOW())
  ");
  
  $ok = $stmt->execute([
    $projectId,              
    $userId,                  
    (float)$amountVal,       
    $captureId,               
    $payerEmail,              
  ]);
  if (!$ok) throw new Exception('DB insert failed');

  $stmt = $pdo->prepare("UPDATE projects SET amount_raised = amount_raised + ? WHERE id=?");
  $stmt->execute([(float)$amountVal, $projectId]);

  $pdo->commit();

  echo json_encode([
    'ok' => true,
    'capture_id' => $captureId,
    'amount' => $amountVal,
    'currency' => $currency
  ]);

} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok'=>false, 'error'=>$e->getMessage()]);
  $pdo->prepare("UPDATE donations SET paypal_order_id=?, paypal_capture_id=? WHERE id=?")
    ->execute([$orderId, $captureId, $donationId]);
}
