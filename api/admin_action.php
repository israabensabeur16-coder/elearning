<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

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
$reason = trim((string)($body['reason'] ?? ''));

$allowedActions = [
    'approve', 'reject', 'reset_password', 'create_user', 'update_user', 'delete_user',
    'create_admin', 'update_admin', 'update_admin_permissions', 'delete_admin',
];
if (!in_array($action, $allowedActions, true)) {
    json_response(['success' => false, 'message' => 'Action invalide.'], 422);
}

try {
    $pdo     = db();
    $actorId = (int)$actor['id'];

    /* ========================================================================
       GESTION DES ADMINISTRATEURS (STRICTEMENT RÉSERVÉE AU SUPER ADMIN)
       ======================================================================== */
    if (in_array($action, ['create_admin', 'update_admin', 'update_admin_permissions', 'delete_admin'], true)) {
        require_super_admin_json($action);

        $parsePermissions = static function ($rawPerms): array {
            if (is_string($rawPerms)) {
                $decoded = json_decode($rawPerms, true);
                $rawPerms = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $rawPerms)));
            }
            if (!is_array($rawPerms)) {
                return [];
            }
            $validKeys = array_keys(ADMIN_PERMISSIONS);
            $clean = [];
            foreach ($rawPerms as $p) {
                $key = trim((string)$p);
                if (in_array($key, $validKeys, true) && !in_array($key, $clean, true)) {
                    $clean[] = $key;
                }
            }
            return $clean;
        };

        if ($action === 'create_admin') {
            $nom      = trim((string)($body['nom'] ?? ''));
            $prenom   = trim((string)($body['prenom'] ?? ''));
            $email    = strtolower(trim((string)($body['email'] ?? '')));
            $username = trim((string)($body['username'] ?? ''));
            $password = (string)($body['password'] ?? '');
            $perms    = $parsePermissions($body['permissions'] ?? []);

            if ($nom === '' || $prenom === '' || $email === '' || $username === '' || $password === '') {
                json_response(['success' => false, 'message' => 'Nom, prénom, e-mail, identifiant et mot de passe sont obligatoires.'], 422);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_response(['success' => false, 'message' => 'Adresse e-mail invalide.'], 422);
            }
            if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
                json_response(['success' => false, 'message' => 'Identifiant invalide (3 à 50 caractères : lettres, chiffres, . _ -).'], 422);
            }

            $policyErr = validate_password_policy($password, [
                'nom'      => $nom,
                'prenom'   => $prenom,
                'email'    => $email,
                'username' => $username,
            ]);
            if ($policyErr !== null) {
                json_response(['success' => false, 'message' => $policyErr], 422);
            }

            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
            $chk->execute([$email, $username]);
            if ($chk->fetchColumn()) {
                json_response(['success' => false, 'message' => 'Cet e-mail ou identifiant est déjà utilisé.'], 409);
            }

            $pdo->beginTransaction();
            $ins = $pdo->prepare(
                "INSERT INTO users (nom, prenom, email, password, role, admin_level, username, status, session_version, password_updated_at, validated_at, decided_by, decided_at)
                 VALUES (?, ?, ?, ?, 'admin', 'secondary_admin', ?, 'approved', 1, NOW(), NOW(), ?, NOW())"
            );
            $ins->execute([
                mb_substr($nom, 0, 100),
                mb_substr($prenom, 0, 100),
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $username,
                $actorId,
            ]);
            $newAdminId = (int)$pdo->lastInsertId();

            $insPerm = $pdo->prepare("INSERT INTO admin_permissions (user_id, permission_key, granted_by) VALUES (?, ?, ?)");
            foreach ($perms as $pk) {
                $insPerm->execute([$newAdminId, $pk, $actorId]);
            }
            $pdo->commit();

            log_admin_activity(
                $pdo,
                $actor,
                'create_secondary_admin',
                'admin',
                $newAdminId,
                $prenom . ' ' . $nom . ' (' . $username . ')',
                'success',
                'Permissions accordées : ' . ($perms ? implode(', ', $perms) : 'aucune')
            );

            json_response(['success' => true, 'id' => $newAdminId, 'message' => 'Administrateur secondaire créé avec succès.']);
        }

        if ($id <= 0) {
            json_response(['success' => false, 'message' => 'Identifiant administrateur invalide.'], 422);
        }

        $qa = $pdo->prepare("SELECT id, nom, prenom, email, username, role, admin_level, status FROM users WHERE id = ? LIMIT 1");
        $qa->execute([$id]);
        $targetAdmin = $qa->fetch();
        if (!$targetAdmin || $targetAdmin['role'] !== 'admin') {
            json_response(['success' => false, 'message' => 'Compte administrateur introuvable.'], 404);
        }

        if (($targetAdmin['admin_level'] ?? '') === 'super_admin') {
            log_admin_activity(
                $pdo,
                $actor,
                $action,
                'admin',
                $id,
                (string)$targetAdmin['username'],
                'denied',
                'Tentative de modification ou suppression sur un Super Administrateur protégé'
            );
            json_response([
                'success' => false,
                'message' => 'Le compte Super Administrateur principal est protégé contre cette opération.',
            ], 403);
        }

        if ($id === $actorId) {
            json_response(['success' => false, 'message' => 'Vous ne pouvez pas modifier vos propres privilèges ou supprimer votre propre compte.'], 403);
        }

        if ($action === 'update_admin_permissions') {
            $perms = $parsePermissions($body['permissions'] ?? []);
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM admin_permissions WHERE user_id = ?")->execute([$id]);
            $insPerm = $pdo->prepare("INSERT INTO admin_permissions (user_id, permission_key, granted_by) VALUES (?, ?, ?)");
            foreach ($perms as $pk) {
                $insPerm->execute([$id, $pk, $actorId]);
            }
            $pdo->commit();

            log_admin_activity(
                $pdo,
                $actor,
                'update_admin_permissions',
                'admin',
                $id,
                $targetAdmin['prenom'] . ' ' . $targetAdmin['nom'],
                'success',
                'Permissions : ' . ($perms ? implode(', ', $perms) : 'aucune')
            );
            json_response(['success' => true, 'permissions' => $perms, 'message' => 'Permissions mises à jour avec succès.']);
        }

        if ($action === 'update_admin') {
            $nom      = trim((string)($body['nom'] ?? ''));
            $prenom   = trim((string)($body['prenom'] ?? ''));
            $email    = strtolower(trim((string)($body['email'] ?? '')));
            $username = trim((string)($body['username'] ?? ''));
            $hasPerms = array_key_exists('permissions', $body);
            $perms    = $hasPerms ? $parsePermissions($body['permissions']) : null;

            if ($nom === '' || $prenom === '' || $email === '' || $username === '') {
                json_response(['success' => false, 'message' => 'Nom, prénom, e-mail et identifiant sont obligatoires.'], 422);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_response(['success' => false, 'message' => 'Adresse e-mail invalide.'], 422);
            }
            if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
                json_response(['success' => false, 'message' => 'Identifiant invalide.'], 422);
            }

            $chk = $pdo->prepare("SELECT id FROM users WHERE (email = ? OR username = ?) AND id <> ? LIMIT 1");
            $chk->execute([$email, $username, $id]);
            if ($chk->fetchColumn()) {
                json_response(['success' => false, 'message' => 'Cet e-mail ou identifiant appartient déjà à un autre compte.'], 409);
            }

            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ?, username = ? WHERE id = ? AND role = 'admin' AND admin_level = 'secondary_admin'")
                ->execute([mb_substr($nom, 0, 100), mb_substr($prenom, 0, 100), $email, $username, $id]);

            if ($hasPerms) {
                $pdo->prepare("DELETE FROM admin_permissions WHERE user_id = ?")->execute([$id]);
                $insPerm = $pdo->prepare("INSERT INTO admin_permissions (user_id, permission_key, granted_by) VALUES (?, ?, ?)");
                foreach ($perms as $pk) {
                    $insPerm->execute([$id, $pk, $actorId]);
                }
            }
            $pdo->commit();

            log_admin_activity(
                $pdo,
                $actor,
                'update_secondary_admin',
                'admin',
                $id,
                $prenom . ' ' . $nom . ' (' . $username . ')',
                'success',
                $hasPerms ? ('Permissions : ' . ($perms ? implode(', ', $perms) : 'aucune')) : 'Informations mises à jour'
            );
            json_response(['success' => true, 'message' => 'Administrateur secondaire mis à jour.']);
        }

        if ($action === 'delete_admin') {
            if (count_active_super_admins($pdo) < 1) {
                json_response(['success' => false, 'message' => 'Sécurité : un Super Administrateur actif est requis.'], 409);
            }
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'admin' AND admin_level = 'secondary_admin'")->execute([$id]);

            log_admin_activity(
                $pdo,
                $actor,
                'delete_secondary_admin',
                'admin',
                $id,
                $targetAdmin['prenom'] . ' ' . $targetAdmin['nom'] . ' (' . $targetAdmin['username'] . ')',
                'success',
                'Compte administrateur secondaire supprimé'
            );
            json_response(['success' => true, 'message' => 'Administrateur secondaire supprimé.']);
        }
    }

    /* ========================================================================
       CRÉATION D'UN ÉTUDIANT OU ENSEIGNANT
       ======================================================================== */
    if ($action === 'create_user') {
        $role          = (string)($_POST['role'] ?? $body['role'] ?? 'etudiant');
        $nom           = trim((string)($body['nom'] ?? ''));
        $prenom        = trim((string)($body['prenom'] ?? ''));
        $email         = strtolower(trim((string)($body['email'] ?? '')));
        $matricule     = trim((string)($body['matricule'] ?? ''));
        $password      = (string)($body['password'] ?? '');
        $dateNaissance = trim((string)($body['date_naissance'] ?? ''));
        $lieuNaissance = trim((string)($body['lieu_naissance'] ?? ''));
        $specialtyId   = (int)($body['specialty_id'] ?? 0);

        if (!in_array($role, ['etudiant', 'enseignant'], true)) {
            json_response(['success' => false, 'message' => 'Rôle invalide.'], 422);
        }
        $reqPerm = $role === 'etudiant' ? 'manage_students' : 'manage_teachers';
        require_admin_permission($reqPerm);

        if ($nom === '' || $prenom === '' || $email === '' || $matricule === '') {
            json_response(['success' => false, 'message' => 'Veuillez remplir nom, prénom, e-mail et matricule.'], 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_response(['success' => false, 'message' => 'Adresse e-mail invalide.'], 422);
        }

        $policyErr = validate_password_policy($password, [
            'nom'       => $nom,
            'prenom'    => $prenom,
            'email'     => $email,
            'matricule' => $matricule,
        ]);
        if ($policyErr !== null) {
            json_response(['success' => false, 'message' => $policyErr], 422);
        }

        $chkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $chkEmail->execute([$email]);
        if ($chkEmail->fetchColumn()) {
            json_response(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.'], 409);
        }

        if ($role === 'etudiant') {
            $chkMat = $pdo->prepare("SELECT id FROM users WHERE matricule_bac = ? LIMIT 1");
            $chkMat->execute([$matricule]);
        } else {
            $chkMat = $pdo->prepare("SELECT id FROM users WHERE matricule_enseignant = ? LIMIT 1");
            $chkMat->execute([$matricule]);
        }
        if ($chkMat->fetchColumn()) {
            json_response(['success' => false, 'message' => 'Ce matricule est déjà attribué à un autre compte.'], 409);
        }

        $specVal = null;
        if ($role === 'etudiant' && $specialtyId > 0) {
            $chkSpec = $pdo->prepare("SELECT id FROM specialties WHERE id = ? LIMIT 1");
            $chkSpec->execute([$specialtyId]);
            if ($chkSpec->fetchColumn()) {
                $specVal = $specialtyId;
            }
        }

        $dobVal = ($dateNaissance !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateNaissance)) ? $dateNaissance : null;
        $pobVal = $lieuNaissance !== '' ? mb_substr($lieuNaissance, 0, 150) : null;

        $ins = $pdo->prepare(
            "INSERT INTO users (nom, prenom, date_naissance, lieu_naissance, email, password, role,
                                matricule_bac, matricule_enseignant, specialty_id, status, session_version, password_updated_at, validated_at, decided_by, decided_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', 1, NOW(), NOW(), ?, NOW())"
        );
        $ins->execute([
            mb_substr($nom, 0, 100),
            mb_substr($prenom, 0, 100),
            $dobVal,
            $pobVal,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $role,
            $role === 'etudiant' ? $matricule : null,
            $role === 'enseignant' ? $matricule : null,
            $specVal,
            $actorId,
        ]);
        $newId = (int)$pdo->lastInsertId();

        log_admin_activity(
            $pdo,
            $actor,
            'create_' . $role,
            $role,
            $newId,
            $prenom . ' ' . $nom . ' (' . $matricule . ')',
            'success',
            'Création manuelle et activation immédiate'
        );

        json_response(['success' => true, 'id' => $newId, 'message' => 'Compte utilisateur créé et activé.']);
    }

    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'Identifiant utilisateur invalide.'], 422);
    }

    $q = $pdo->prepare(
        "SELECT id, nom, prenom, email, role, admin_level, username, matricule_bac, matricule_enseignant, status, session_version
         FROM users WHERE id = ? LIMIT 1"
    );
    $q->execute([$id]);
    $user = $q->fetch();

    if (!$user) {
        json_response(['success' => false, 'message' => 'Compte introuvable.'], 404);
    }

    // Bloquer toute action générique sur un Super Admin ou sur un admin par un secondaire
    if ($user['role'] === 'admin') {
        if (!is_super_admin($actor) || ($user['admin_level'] ?? '') === 'super_admin' || $action !== 'reset_password') {
            log_admin_activity(
                $pdo,
                $actor,
                $action . '_admin_blocked',
                'admin',
                $id,
                (string)($user['username'] ?? $user['email']),
                'denied',
                'Action non autorisée sur un compte administrateur'
            );
            json_response(['success' => false, 'message' => 'Action non autorisée sur ce compte administrateur.'], 403);
        }
    }

    if ($action === 'reset_password') {
        if ($user['role'] === 'admin') {
            require_super_admin_json('reset_admin_password');
        } else {
            require_admin_permission('reset_passwords');
        }

        $newPwd     = (string)($body['new_password'] ?? '');
        $confirmPwd = (string)($body['confirm_password'] ?? '');
        if ($confirmPwd !== '' && $newPwd !== $confirmPwd) {
            json_response(['success' => false, 'message' => 'Les deux mots de passe ne correspondent pas.'], 422);
        }

        $policyErr = validate_password_policy($newPwd, $user);
        if ($policyErr !== null) {
            json_response(['success' => false, 'message' => $policyErr], 422);
        }

        $newHash    = password_hash($newPwd, PASSWORD_DEFAULT);
        $newVersion = ((int)($user['session_version'] ?? 1)) + 1;

        $pdo->prepare(
            "UPDATE users SET password = ?, session_version = ?, password_updated_at = NOW() WHERE id = ?"
        )->execute([$newHash, $newVersion, $id]);

        log_admin_activity(
            $pdo,
            $actor,
            'reset_password',
            (string)$user['role'],
            $id,
            $user['prenom'] . ' ' . $user['nom'],
            'success',
            'Mot de passe réinitialisé et sessions invalidées'
        );

        json_response([
            'success' => true,
            'message' => 'Mot de passe réinitialisé avec succès. Toutes les sessions actives de cet utilisateur ont été déconnectées.',
        ]);
    }

    if ($action === 'approve') {
        require_admin_permission('validate_registrations');

        // Empêcher la validation si un autre compte actif possède déjà le même e-mail ou matricule
        $chkDup = $pdo->prepare(
            "SELECT id FROM users
             WHERE id <> ? AND status = 'approved' AND (email = ? OR (? IS NOT NULL AND matricule_bac = ?) OR (? IS NOT NULL AND matricule_enseignant = ?))
             LIMIT 1"
        );
        $chkDup->execute([
            $id,
            $user['email'],
            $user['matricule_bac'], $user['matricule_bac'],
            $user['matricule_enseignant'], $user['matricule_enseignant'],
        ]);
        if ($chkDup->fetchColumn()) {
            json_response(['success' => false, 'message' => 'Impossible de valider : un autre compte actif utilise déjà cet e-mail ou ce matricule.'], 409);
        }

        $pdo->prepare(
            "UPDATE users SET status = 'approved', validated_at = NOW(), decided_by = ?, decided_at = NOW(), rejection_reason = NULL WHERE id = ?"
        )->execute([$actorId, $id]);

        log_admin_activity(
            $pdo,
            $actor,
            'approve_registration',
            (string)$user['role'],
            $id,
            $user['prenom'] . ' ' . $user['nom'],
            'success',
            'Inscription acceptée'
        );
        json_response(['success' => true, 'message' => 'Compte validé avec succès.']);
    }

    if ($action === 'reject') {
        require_admin_permission('validate_registrations');
        if ($reason === '') {
            json_response(['success' => false, 'message' => 'Le motif du refus est obligatoire.'], 422);
        }
        $pdo->prepare(
            "UPDATE users SET status = 'rejected', rejection_reason = ?, decided_by = ?, decided_at = NOW() WHERE id = ?"
        )->execute([$reason, $actorId, $id]);

        log_admin_activity(
            $pdo,
            $actor,
            'reject_registration',
            (string)$user['role'],
            $id,
            $user['prenom'] . ' ' . $user['nom'],
            'success',
            'Motif : ' . $reason
        );
        json_response(['success' => true, 'message' => 'Demande refusée.']);
    }

    if ($action === 'update_user') {
        $reqPerm = $user['role'] === 'etudiant' ? 'manage_students' : 'manage_teachers';
        require_admin_permission($reqPerm);

        $nom           = trim((string)($body['nom'] ?? ''));
        $prenom        = trim((string)($body['prenom'] ?? ''));
        $email         = strtolower(trim((string)($body['email'] ?? '')));
        $matricule     = trim((string)($body['matricule'] ?? ''));
        $dateNaissance = trim((string)($body['date_naissance'] ?? ''));
        $lieuNaissance = trim((string)($body['lieu_naissance'] ?? ''));
        $specialtyId   = (int)($body['specialty_id'] ?? 0);

        if ($nom === '' || $prenom === '' || $email === '' || $matricule === '') {
            json_response(['success' => false, 'message' => 'Nom, prénom, e-mail et matricule sont obligatoires.'], 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_response(['success' => false, 'message' => 'Adresse e-mail invalide.'], 422);
        }

        $chkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
        $chkEmail->execute([$email, $id]);
        if ($chkEmail->fetchColumn()) {
            json_response(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.'], 409);
        }

        $role = $user['role'];
        if ($role === 'etudiant') {
            $chkMat = $pdo->prepare("SELECT id FROM users WHERE matricule_bac = ? AND id <> ? LIMIT 1");
            $chkMat->execute([$matricule, $id]);
        } else {
            $chkMat = $pdo->prepare("SELECT id FROM users WHERE matricule_enseignant = ? AND id <> ? LIMIT 1");
            $chkMat->execute([$matricule, $id]);
        }
        if ($chkMat->fetchColumn()) {
            json_response(['success' => false, 'message' => 'Ce matricule appartient déjà à un autre compte.'], 409);
        }

        $specVal = null;
        if ($role === 'etudiant' && $specialtyId > 0) {
            $chkSpec = $pdo->prepare("SELECT id FROM specialties WHERE id = ? LIMIT 1");
            $chkSpec->execute([$specialtyId]);
            if ($chkSpec->fetchColumn()) {
                $specVal = $specialtyId;
            }
        }

        $dobVal = ($dateNaissance !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateNaissance)) ? $dateNaissance : null;
        $pobVal = $lieuNaissance !== '' ? mb_substr($lieuNaissance, 0, 150) : null;

        $up = $pdo->prepare(
            "UPDATE users
             SET nom = ?, prenom = ?, date_naissance = ?, lieu_naissance = ?, email = ?,
                 matricule_bac = ?, matricule_enseignant = ?, specialty_id = ?
             WHERE id = ?"
        );
        $up->execute([
            mb_substr($nom, 0, 100),
            mb_substr($prenom, 0, 100),
            $dobVal,
            $pobVal,
            $email,
            $role === 'etudiant' ? $matricule : null,
            $role === 'enseignant' ? $matricule : null,
            $specVal,
            $id,
        ]);

        log_admin_activity(
            $pdo,
            $actor,
            'update_' . $role,
            $role,
            $id,
            $prenom . ' ' . $nom . ' (' . $matricule . ')',
            'success',
            'Informations personnelles mises à jour'
        );
        json_response(['success' => true, 'message' => 'Informations du compte mises à jour.']);
    }

    if ($action === 'delete_user') {
        $reqPerm = $user['role'] === 'etudiant' ? 'manage_students' : 'manage_teachers';
        require_admin_permission($reqPerm);

        if ($id === $actorId) {
            json_response(['success' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte.'], 403);
        }
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);

        log_admin_activity(
            $pdo,
            $actor,
            'delete_' . $user['role'],
            (string)$user['role'],
            $id,
            $user['prenom'] . ' ' . $user['nom'],
            'success',
            'Suppression du compte utilisateur'
        );
        json_response(['success' => true, 'message' => 'Compte supprimé définitivement.']);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('admin_action.php: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Erreur serveur.'], 500);
}
