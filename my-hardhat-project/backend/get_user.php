<?php
// backend/get_profile.php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['error' => 'Unauthorized']);
  exit;
}

require'db.php';

$user_id = (int)$_SESSION['user_id'];

try {
  
  $sql  = "SELECT name, email, metamask_address AS wallet_address
           FROM users WHERE id = ? LIMIT 1";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$user_id]);
  $data = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$data) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit;
  }

  echo json_encode($data, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['error' => 'Server error', 'msg' => $e->getMessage()]);
}
