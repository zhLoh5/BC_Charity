<?php
// backend/get_projects.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    require 'db.php';

    $id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;     
    $active = isset($_GET['active']) ? (int)$_GET['active'] : null;
    $q      = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

    $where  = [];
    $params = [];

    if ($id > 0)            { $where[] = 'p.id = ?';        $params[] = $id; }
    if ($active !== null)   { $where[] = 'p.is_active = ?'; $params[] = $active; }
    if ($q !== '') {
      $where[] = '(p.title LIKE ? OR u.name LIKE ?)';
      $kw = '%'.$q.'%';
      $params[] = $kw; $params[] = $kw;
    }

    $whereSql = $where ? 'WHERE '.implode(' AND ', $where) : '';

    $sql = "
      SELECT
        p.id,
        p.contract_id,
        p.title,
        p.description,
        COALESCE(p.goal_amount, 0)       AS goal_amount,
        COALESCE(p.amount_raised, 0)     AS amount_raised,
        COALESCE(p.amount_raised_eth, 0) AS amount_raised_eth,
        p.category,
        p.is_active,
        p.charity_id,
        u.name AS owner_username,
        u.metamask_address AS wallet_address,
        u.metamask_address AS owner_wallet    
      FROM projects p
      LEFT JOIN users u ON u.id = p.charity_id
      $whereSql
      ORDER BY p.id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$p) {
      $p['id']                = (int)$p['id'];
      $p['contract_id']       = (int)($p['contract_id'] ?? 0);
      $p['goal_amount']       = (float)($p['goal_amount'] ?? 0);
      $p['amount_raised']     = (float)($p['amount_raised'] ?? 0);
      $p['amount_raised_eth'] = (float)($p['amount_raised_eth'] ?? 0);
      $p['is_active']         = (int)$p['is_active'];
      $p['charity_id']        = (int)$p['charity_id'];
    }
    unset($p);

    if ($id > 0) {
      $one = $rows[0] ?? null;
      if (!$one) { http_response_code(404); echo json_encode(['error'=>'not found']); exit; }
      echo json_encode($one, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
      exit;
    }

    echo json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'msg' => $e->getMessage()]);
}
