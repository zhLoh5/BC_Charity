<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$name = $data['name'] ?? '';
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';
$role = $data['role'] ?? '';
$metamask = $data['metamask'] ?? '';

if (!$name || !$email || !$password || !$role || !$metamask) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, metamask_address, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $name,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $metamask,
        $role
    ]);

    echo json_encode(['success' => 'User registered successfully']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Email or wallet address already exists']);
}
?>
