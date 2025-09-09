<?php
require 'db.php';
header('Content-Type: application/json');

$charityId = (int)($_GET['id'] ?? 0);

$sql = "SELECT
          p.id,
          p.contract_id,            
          p.title,
          p.description,
          p.goal_amount,
          p.amount_raised,        
          p.amount_raised_eth,
          p.category, 
          p.is_active,    
          p.created_at
        FROM projects p
        WHERE p.charity_id = ?
        ORDER BY p.created_at DESC, p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$charityId]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

echo json_encode($rows);
