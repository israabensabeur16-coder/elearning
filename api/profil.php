<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$authUser = require_authenticated_user(['etudiant', 'enseignant', 'admin']);
$userId   = (int)$authUser['id'];
$role     = (string)$authUser['role'];

try {
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $raw  = file_get_contents('php://input');
        $body = json_decode((string)$raw, true);
        if (!is_array($body)) {
            $body = $_POST;
        }

        $csrfToken = extract_csrf_token($body);
        if (!verify_csrf_token($csrfToken)) {
            json_response([
                'success' => false,
                'message' => 'Jeton de sécurité CSRF invalide ou expiré. Rechargez la page.',
            ], 403);
        }

        // Bloquer toute tentative de ciblage d'un autre compte via manipulation de requête
        foreach (['id', 'user_id', 'target_id', 'target_user_id'] as $tamperKey) {
            if (array_key_exists($tamperKey, $body) && (int)$body[$tamperKey] !== 0 && (int)$body[$tamperKey] !== $userId) {
                json_response([
                    'success' => false,
                    'message' => 'Action non autorisée : vous ne pouvez modifier que votre propre mot de passe.',
                ], 403);
            }
        }
        if (array_key_exists('role', $body) && (string)$body['role'] !== '' && (string)$body['role'] !== $role) {
            json_response([
                'success' => false,
                'message' => 'Action non autorisée : rôle incohérent.',
            ], 403);
        }

        $action = (string)($body['action'] ?? 'change_password');
        if ($action === 'change_password') {
            $current = (string)($body['current_password'] ?? '');
            $next    = (string)($body['new_password'] ?? '');
            $confirm = (string)($body['confirm_password'] ?? '');

            if ($current === '' || $next === '' || $confirm === '') {
                json_response(['success' => false, 'message' => 'Veuillez remplir tous les champs (mot de passe actuel, nouveau et confirmation).'], 422);
            }
            if ($next !== $confirm) {
                json_response(['success' => false, 'message' => 'La confirmation ne correspond pas au nouveau mot de passe.'], 422);
            }

            $q = $pdo->prepare(
                "SELECT id, nom, prenom, email, username, matricule_bac, matricule_enseignant, password, session_version
                 FROM users WHERE id = ? LIMIT 1"
            );
            $q->execute([$userId]);
            $row = $q->fetch();

            if (!$row || (string)$row['password'] === '' || !password_verify($current, (string)$row['password'])) {
                json_response(['success' => false, 'message' => 'Le mot de passe actuel est incorrect.'], 422);
            }

            if (hash_equals($current, $next) || password_verify($next, (string)$row['password'])) {
                json_response(['success' => false, 'message' => 'Le nouveau mot de passe doit être différent du mot de passe actuel.'], 422);
            }

            $policyError = validate_password_policy($next, $row);
            if ($policyError !== null) {
                json_response(['success' => false, 'message' => $policyError], 422);
            }

            $newHash = password_hash($next, PASSWORD_DEFAULT);
            if (password_needs_rehash($newHash, PASSWORD_DEFAULT)) {
                $newHash = password_hash($next, PASSWORD_DEFAULT);
            }

            $newSessionVersion = ((int)($row['session_version'] ?? 1)) + 1;

            $up = $pdo->prepare(
                "UPDATE users
                 SET password = ?, session_version = ?, password_updated_at = NOW()
                 WHERE id = ?"
            );
            $up->execute([$newHash, $newSessionVersion, $userId]);

            session_regenerate_id(true);
            $_SESSION['session_version'] = $newSessionVersion;
            $_SESSION['csrf_token']      = bin2hex(random_bytes(32));

            if ($role === 'admin') {
                log_admin_activity($pdo, $authUser, 'admin_change_own_password', 'admin', $userId, $row['prenom'] . ' ' . $row['nom'], 'success', 'Mot de passe personnel modifié');
            }

            json_response([
                'success'    => true,
                'message'    => 'Mot de passe mis à jour avec succès. Toutes vos autres sessions actives ont été déconnectées.',
                'csrf_token' => $_SESSION['csrf_token'],
            ]);
        }

        json_response(['success' => false, 'message' => 'Action invalide.'], 400);
    }

    $q = $pdo->prepare(
        "SELECT u.id, u.nom, u.prenom, u.date_naissance, u.lieu_naissance, u.email, u.role, u.admin_level,
                u.username, u.matricule_bac, u.matricule_enseignant, u.specialty_id,
                u.password_updated_at, s.name AS specialty_name
         FROM users u
         LEFT JOIN specialties s ON s.id = u.specialty_id
         WHERE u.id = ? LIMIT 1"
    );
    $q->execute([$userId]);
    $profile = $q->fetch();

    if (!$profile) {
        json_response(['success' => false, 'message' => 'Profil introuvable.'], 404);
    }

    if ($role === 'admin') {
        $profile['permissions'] = get_admin_permissions($pdo, $authUser);
    }

    json_response([
        'success'    => true,
        'csrf_token' => ensure_csrf_token(),
        'profile'    => $profile,
    ]);
} catch (Throwable $e) {
    error_log('profil.php: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Erreur serveur.'], 500);
}
