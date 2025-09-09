<?php
session_set_cookie_params(['path' => '/']);
session_start();
header('Content-Type: application/json; charset=utf-8');

require 'db.php' ;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Use POST']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if ($email === '' || $password === '') {
    echo json_encode(['error' => 'Missing email or password']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, name, role, password FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode(['error' => 'Invalid credentials']);
        exit;
    }

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role'] = $user['role'];

    echo json_encode([
        'ok'   => true,
        'user' => [
            'id'    => (int)$user['id'],
            'name'  => $user['name'],
            'role'  => $user['role'],
            'email' => $email
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
