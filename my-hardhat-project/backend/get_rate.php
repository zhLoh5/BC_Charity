<?php
// backend/get_rate.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
session_start(); 

require 'db.php';
require 'fx.php';

try {
  
  $usdPerEth = getEthUsdRate($pdo, 300);
  echo json_encode(['ok' => true, 'rate_usd_per_eth' => (float)$usdPerEth], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'Failed to load rate']);
}
