<?php
// paypal_create_order.php
declare(strict_types=1);
session_set_cookie_params(['path' => '/']);
session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';
require __DIR__ . '/paypal_config.php';

if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'Not logged in']); exit; }

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$amount = (string)($in['amount'] ?? '');
$project_id = (int)($in['project_id'] ?? 0);
$csrf = (string)($in['csrf_token'] ?? '');

if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Bad CSRF']); exit; }

if ($project_id <= 0 || !preg_match('/^\d+(\.\d{1,2})?$/', $amount) || (float)$amount <= 0) {
  http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Invalid input']); exit;
}

$stmt = $pdo->prepare("SELECT id FROM projects WHERE id=? LIMIT 1");
$stmt->execute([$project_id]);
if (!$stmt->fetch()) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'Project not found']); exit; }

try {
  $token = paypal_get_access_token($PAYPAL_CLIENT_ID, $PAYPAL_SECRET, $PAYPAL_API_BASE);

  $body = [
    'intent' => 'CAPTURE',
    'purchase_units' => [[
      'amount' => ['currency_code' => 'USD', 'value' => number_format((float)$amount, 2, '.', '')],

      'custom_id' => 'project_'.$project_id
    ]],
    'application_context' => [
      'brand_name' => 'DonorLink Demo',
      'shipping_preference' => 'NO_SHIPPING',
      'user_action' => 'PAY_NOW',
      
    ],
  ];

  $ch = curl_init();
  curl_setopt_array($ch, [
    CURLOPT_URL => $PAYPAL_API_BASE . '/v2/checkout/orders',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
      'Content-Type: application/json',
      'Authorization: Bearer ' . $token
    ],
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($body)
  ]);
  $resp = curl_exec($ch);
  if ($resp === false) { throw new Exception('Create order curl error: '.curl_error($ch)); }
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $json = json_decode($resp, true);
  if ($code !== 201 || empty($json['id'])) {
    throw new Exception('Create order error: '.$resp);
  }

  echo json_encode(['ok'=>true, 'orderID'=>$json['id']]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false, 'error'=>$e->getMessage()]);
}
