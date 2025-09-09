<?php
declare(strict_types=1);

session_set_cookie_params(['path' => '/']);
session_start();
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');


$ALLOWED_CATEGORIES = [
  'Animal welfare','Hospitals and healthcare','Education','Disaster relief',
  'Environment & conservation','Poverty & hunger','Arts & culture','Human rights',
  'Children & youth','Elderly care','Community development','International aid',
  'Mental health','Disability support','Science & research','Sports & recreation','Other'
];


if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error' => 'Unauthorized']);
  exit;
}
$userId = (int)$_SESSION['user_id'];
$role   = (string)($_SESSION['role'] ?? '');
if ($role !== 'charity' && $role !== 'admin') {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error' => 'Forbidden']);
  exit;
}


$title       = trim((string)($_POST['title']       ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$goal_amount = trim((string)($_POST['goal_amount'] ?? ''));
$category    = trim((string)($_POST['category']    ?? 'Other'));
$charity_id  = (int)($_POST['charity_id']          ?? 0);
$contract_id = (int)($_POST['contract_id']         ?? 0);
$fromWallet  = strtolower(trim((string)($_POST['from_wallet'] ?? '')));


if ($title === '' || $goal_amount === '' || $charity_id <= 0 || $contract_id <= 0) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error' => 'Missing/invalid fields']);
  exit;
}
if (!is_numeric($goal_amount) || (float)$goal_amount <= 0) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error' => 'Invalid goal_amount']);
  exit;
}
if (!in_array($category, $ALLOWED_CATEGORIES, true)) {
  $category = 'Other';
}
if (mb_strlen($title) > 80) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error' => 'Title too long (max 80)']);
  exit;
}
if (mb_strlen($description) > 1000) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error' => 'Description too long (max 1000)']);
  exit;
}
if ($charity_id !== $userId) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error' => 'charity_id mismatch with current session']);
  exit;
}


$stmt = $pdo->prepare("SELECT metamask_address FROM users WHERE id = ?");
$stmt->execute([$userId]);
$dbWallet = strtolower(trim((string)$stmt->fetchColumn()));
if ($dbWallet === '') {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error' => 'No wallet bound in profile']);
  exit;
}
if ($fromWallet === '' || $fromWallet !== $dbWallet) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error' => 'Wallet mismatch: please use your bound wallet to create projects']);
  exit;
}


$kycStmt = $pdo->prepare("SELECT status FROM kyc_status WHERE user_id = ? AND role = 'charity'");
$kycStmt->execute([$charity_id]);
$kycStatus = (string)$kycStmt->fetchColumn();
$isActive  = ($kycStatus === 'approved') ? 1 : 0; 

try {
 
  $stmt = $pdo->prepare("SELECT 1 FROM projects WHERE contract_id = ? LIMIT 1");
  $stmt->execute([$contract_id]);
  if ($stmt->fetchColumn()) {
    http_response_code(409);
    echo json_encode(['ok'=>false,'error' => 'This on-chain projectId already exists in DB']);
    exit;
  }


  $stmt = $pdo->prepare("
    INSERT INTO projects
      (title, description, goal_amount, charity_id, contract_id, category, is_active)
    VALUES
      (:title, :description, :goal, :charity_id, :contract_id, :category, :is_active)
  ");
  $stmt->execute([
    ':title'       => $title,
    ':description' => $description,
    ':goal'        => (float)$goal_amount,
    ':charity_id'  => $charity_id,
    ':contract_id' => $contract_id,
    ':category'    => $category,
    ':is_active'   => $isActive
  ]);

  $pid = (int)$pdo->lastInsertId();


  $notice = null;
  if (!$isActive) {
    $notice = 'Project created but set to Inactive because KYC is not approved. Activate after KYC approval.';
  }

  echo json_encode([
    'ok'          => true,
    'project_id'  => $pid,
    'contract_id' => $contract_id,
    'is_active'   => $isActive,
    'kyc_status'  => $kycStatus ?: 'pending',
    'notice'      => $notice
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error' => 'Database error', 'detail' => $e->getMessage()]);
}
