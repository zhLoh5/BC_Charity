<?php
session_start();


if (!isset($_SESSION['user_id'])) { http_response_code(401); exit('Unauthorized'); }
require'db.php';

$donor_id = (int)$_SESSION['user_id'];

$sql = "SELECT d.*, p.title AS project_title
        FROM donations d
        JOIN projects p ON p.id = d.project_id
        WHERE d.donor_id = ?
        ORDER BY d.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$donor_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($rows);
