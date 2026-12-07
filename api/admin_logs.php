<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/*
 * Journal des activités administratives — strictement en lecture seule (aucune modification ni suppression).
 */
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['success' => false, 'message' => 'Méthode non autorisée : le journal d’audit est en lecture seule.'], 405);
}

$actor = require_admin_permission('view_logs');

try {
    $pdo    = db();
    $result = trim((string)($_GET['result'] ?? ''));
    $action = trim((string)($_GET['action_filter'] ?? ''));
    $search = trim((string)($_GET['q'] ?? ''));
    $limit  = max(10, min(300, (int)($_GET['limit'] ?? 100)));

    $sql = "SELECT id, admin_id, admin_name, admin_level, action, target_type, target_id,
                   target_label, result, COALESCE(details, '') AS details, ip_address, created_at
            FROM admin_activity_logs";
    $where  = [];
    $params = [];

    if (in_array($result, ['success', 'denied', 'error'], true)) {
        $where[]  = 'result = ?';
        $params[] = $result;
    }
    if ($action !== '') {
        $where[]  = 'action = ?';
        $params[] = $action;
    }
    if ($search !== '') {
        $like     = '%' . $search . '%';
        $where[]  = '(admin_name LIKE ? OR action LIKE ? OR target_label LIKE ? OR details LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id DESC LIMIT ' . $limit;

    $q = $pdo->prepare($sql);
    $q->execute($params);
    $logs = $q->fetchAll();

    $actionsList = $pdo->query("SELECT DISTINCT action FROM admin_activity_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

    json_response([
        'success' => true,
        'logs'    => $logs,
        'actions' => $actionsList,
    ]);
} catch (Throwable $e) {
    error_log('admin_logs.php: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Erreur serveur lors de la lecture du journal.'], 500);
}
