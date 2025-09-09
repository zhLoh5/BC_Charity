<?php
require 'db.php';

$stmt = $pdo->query("SELECT id, name, email, role, metamask_address, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($users);
?>
