<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$actor = require_admin_json();

try {
    $pdo    = db();
    $status = (string)($_GET['status'] ?? 'all');
    $perms  = get_admin_permissions($pdo, $actor);
    $isSuper = is_super_admin($actor);

    $allowedRoles = [];
    if ($isSuper) {
        $allowedRoles = ['etudiant', 'enseignant', 'admin'];
    } else {
        if (in_array('manage_students', $perms, true) || in_array('validate_registrations', $perms, true)) {
            $allowedRoles[] = 'etudiant';
        }
        if (in_array('manage_teachers', $perms, true) || in_array('validate_registrations', $perms, true)) {
            $allowedRoles[] = 'enseignant';
        }
    }

    $users = [];
    if ($allowedRoles) {
        $rolePlaceholders = implode(',', array_fill(0, count($allowedRoles), '?'));
        $sql = "SELECT u.id, u.nom, u.prenom, u.date_naissance, u.lieu_naissance, u.email,
                       u.role, u.admin_level, u.username, u.matricule_bac, u.matricule_enseignant,
                       u.specialty_id, s.name AS specialty_name,
                       u.status, u.rejection_reason, u.created_at, u.validated_at,
                       u.decided_by, u.decided_at, u.password_updated_at,
                       COALESCE(NULLIF(TRIM(CONCAT(decider.prenom, ' ', decider.nom)), ''), decider.username, '') AS decided_by_name
                FROM users u
                LEFT JOIN specialties s ON s.id = u.specialty_id
                LEFT JOIN users decider ON decider.id = u.decided_by
                WHERE u.role IN ($rolePlaceholders)";
        $params = $allowedRoles;

        if ($status !== 'all' && in_array($status, ['pending', 'approved', 'rejected', 'disabled'], true)) {
            $sql .= " AND u.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY u.created_at DESC, u.id DESC";

        $q = $pdo->prepare($sql);
        $q->execute($params);
        $users = $q->fetchAll();

        // Joindre les permissions des administrateurs uniquement pour le Super Administrateur
        if ($isSuper) {
            $permRows = $pdo->query("SELECT user_id, permission_key FROM admin_permissions")->fetchAll();
            $permMap = [];
            foreach ($permRows as $pr) {
                $permMap[(int)$pr['user_id']][] = (string)$pr['permission_key'];
            }
            $allPermKeys = array_keys(ADMIN_PERMISSIONS);
            foreach ($users as &$u) {
                if ($u['role'] === 'admin') {
                    $u['permissions'] = (($u['admin_level'] ?? '') === 'super_admin')
                        ? $allPermKeys
                        : ($permMap[(int)$u['id']] ?? []);
                } else {
                    $u['permissions'] = [];
                }
            }
            unset($u);
        } else {
            foreach ($users as &$u) {
                $u['permissions'] = [];
            }
            unset($u);
        }
    }

    json_response([
        'success'     => true,
        'csrf_token'  => ensure_csrf_token(),
        'admin_level' => $actor['admin_level'] ?? 'secondary_admin',
        'permissions' => $perms,
        'permission_catalog' => ADMIN_PERMISSIONS,
        'users'       => $users,
    ]);
} catch (Throwable $e) {
    error_log('admin_demandes.php: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Erreur serveur.'], 500);
}
