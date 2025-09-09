<?php
declare(strict_types=1);
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../db.php';

$sql = "SELECT id, title, category, goal_amount, amount_raised_eth, created_at
        FROM v_public_projects
        ORDER BY created_at DESC";


$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($rows, JSON_UNESCAPED_UNICODE);
