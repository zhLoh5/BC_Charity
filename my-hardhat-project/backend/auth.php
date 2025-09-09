<?php
// backend/auth.php
declare(strict_types=1);

session_set_cookie_params([
  'path'     => '/',
  'httponly' => true,
  'samesite' => 'Lax',
  
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function redirect(string $url): void {
  header("Location: {$url}");
  exit;
}

function require_login(): void {
  if (!isset($_SESSION['user_id'])) {
    redirect('/BC_Charity/my-hardhat-project/frontend/login.html');
  }
}

function require_role($roles): void {
  require_login();
  $role  = $_SESSION['role'] ?? '';
  $roles = (array)$roles;
  if (!in_array($role, $roles, true)) {
    
    switch ($role) {
      case 'admin':   redirect('/BC_Charity/my-hardhat-project/backend/admin_dashboard.php');
      case 'charity': redirect('/BC_Charity/my-hardhat-project/backend/charity_dashboard.php');
      case 'donor':   redirect('/BC_Charity/my-hardhat-project/backend/donor_dashboard.php');
      default:        redirect('/BC_Charity/my-hardhat-project/frontend/login.html');
    }
  }
}


function require_ajax_role($roles): void {
  require_login();
  $role  = $_SESSION['role'] ?? '';
  $roles = (array)$roles;
  if (!in_array($role, $roles, true)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false, 'error'=>'FORBIDDEN']);
    exit;
  }
}
