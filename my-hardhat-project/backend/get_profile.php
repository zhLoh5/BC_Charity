<?php
// backend/get_profile.php
declare(strict_types=1);

session_set_cookie_params(['path' => '/']); 
session_start();
header('Content-Type: application/json; charset=utf-8');

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require __DIR__ . '/db.php';

$user_id = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT
            u.id,
            u.name,
            u.email,
            u.role,
            u.metamask_address AS wallet_address,
            COALESCE(k.status, 'pending') AS kyc_status,
            k.provider AS kyc_provider,
            k.ref_id   AS kyc_ref_id
        FROM users u
        LEFT JOIN kyc_status k ON k.user_id = u.id
        WHERE u.id = ?
        LIMIT 1
    ");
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
