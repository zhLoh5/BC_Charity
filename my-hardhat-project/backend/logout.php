<?php
// backend/logout.php
declare(strict_types=1);
session_set_cookie_params(['path'=>'/']);  
session_start();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
  $p = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000, '/', $p['domain'] ?? '', $p['secure'] ?? false, $p['httponly'] ?? true);
}

session_destroy();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

echo json_encode(['ok' => true]);
