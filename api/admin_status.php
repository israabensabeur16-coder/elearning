<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/*
 * Activer / désactiver un compte étudiant, enseignant ou administrateur secondaire.
 * POST : id, action = disable | enable, csrf_token
 */
$actor = require_admin_json();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Méthode invalide.'], 405);
}

$raw  = file_get_contents('php://input');
$json = json_decode((string)$raw, true);
$body = is_array($json) ? $json : $_POST;

$token = extract_csrf_token($body);
if (!verify_csrf_token($token)) {
    json_response(['success' => false, 'message' => 'Jeton CSRF invalide ou session expirée. Rechargez la page.'], 403);
}

$id     = (int)($body['id'] ?? 0);
$action = (string)($body['action'] ?? '');
if ($id <= 0 || !in_array($action, ['disable', 'enable'], true)) {
    json_response(['success' => false, 'message' => 'Requête invalide.'], 422);
}

try {
    $pdo = db();
    $q   = $pdo->prepare("SELECT id, nom, prenom, role, admin_level, username, status, session_version FROM users WHERE id = ?");
    $q->execute([$id]);
    $user = $q->fetch();

    if (!$user || !in_array($user['role'], ['etudiant', 'enseignant', 'admin'], true)) {
        json_response(['success' => false, 'message' => 'Compte introuvable.'], 404);
    }

    $targetRole = (string)$user['role'];
    if ($targetRole === 'admin') {
        require_super_admin_json($action . '_admin_status');
        if (($user['admin_level'] ?? '') === 'super_admin') {
            log_admin_activity($pdo, $actor, $action . '_super_admin', 'admin', $id, (string)$user['username'], 'denied', 'Protection Super Administrateur');
            json_response(['success' => false, 'message' => 'Le Super Administrateur principal ne peut pas être désactivé.'], 403);
        }
        if ($id === (int)$actor['id']) {
            json_response(['success' => false, 'message' => 'Vous ne pouvez pas désactiver votre propre compte.'], 403);
        }
    } else {
        require_admin_permission($targetRole === 'etudiant' ? 'manage_students' : 'manage_teachers');
    }

    $targetLabel = trim(((string)$user['prenom']) . ' ' . ((string)$user['nom']));

    if ($action === 'disable') {
        if ($user['status'] !== 'approved') {
            json_response(['success' => false, 'message' => 'Seul un compte actif peut être désactivé.'], 422);
        }
        $newVer = ((int)($user['session_version'] ?? 1)) + 1;
        $pdo->prepare("UPDATE users SET status = 'disabled', session_version = ? WHERE id = ?")->execute([$newVer, $id]);
        log_admin_activity($pdo, $actor, 'disable_' . $targetRole, $targetRole, $id, $targetLabel, 'success', 'Compte désactivé et sessions invalidées');
        json_response(['success' => true, 'message' => 'Compte désactivé.']);
    }

    if (!in_array($user['status'], ['disabled', 'rejected'], true)) {
        json_response(['success' => false, 'message' => 'Ce compte ne peut pas être activé.'], 422);
    }
    $pdo->prepare(
        "UPDATE users SET status = 'approved', validated_at = NOW(), decided_by = ?, decided_at = NOW(), rejection_reason = NULL WHERE id = ?"
    )->execute([(int)$actor['id'], $id]);
    log_admin_activity($pdo, $actor, 'enable_' . $targetRole, $targetRole, $id, $targetLabel, 'success', 'Compte réactivé');
    json_response(['success' => true, 'message' => 'Compte activé.']);
} catch (Throwable $e) {
    error_log('admin_status.php: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Erreur serveur.'], 500);
}
