<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

try {
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $needsSetup = !has_active_super_admin($pdo);
        json_response([
            'success'     => true,
            'needs_setup' => $needsSetup,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Méthode invalide.'], 405);
    }

    if (has_active_super_admin($pdo)) {
        json_response([
            'success' => false,
            'message' => 'Un Super Administrateur existe déjà. Utilisez la console de connexion.',
        ], 403);
    }

    $raw  = file_get_contents('php://input');
    $body = json_decode((string)$raw, true);
    if (!is_array($body)) {
        $body = $_POST;
    }

    $nom      = trim((string)($body['nom'] ?? ''));
    $prenom   = trim((string)($body['prenom'] ?? ''));
    $email    = strtolower(trim((string)($body['email'] ?? '')));
    $username = trim((string)($body['username'] ?? ''));
    $password = (string)($body['password'] ?? '');
    $confirm  = (string)($body['confirm_password'] ?? '');

    if ($nom === '' || $prenom === '' || $email === '' || $username === '' || $password === '') {
        json_response(['success' => false, 'message' => 'Tous les champs sont obligatoires.'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['success' => false, 'message' => 'Adresse e-mail invalide.'], 422);
    }
    if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
        json_response(['success' => false, 'message' => 'Identifiant invalide (3 à 50 caractères alphanumériques, . _ -).'], 422);
    }
    if ($password !== $confirm) {
        json_response(['success' => false, 'message' => 'Les deux mots de passe ne correspondent pas.'], 422);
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

    $pdo->beginTransaction();
    // Double vérification atomique dans la transaction
    $existing = (int)$pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin' AND admin_level = 'super_admin' AND status = 'approved' FOR UPDATE"
    )->fetchColumn();
    if ($existing > 0) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Initialisation déjà effectuée.'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare(
        "INSERT INTO users (nom, prenom, email, password, role, admin_level, username, status, session_version, password_updated_at, validated_at, decided_at)
         VALUES (?, ?, ?, ?, 'admin', 'super_admin', ?, 'approved', 1, NOW(), NOW(), NOW())"
    );
    $ins->execute([$nom, $prenom, $email, $hash, $username]);
    $newId = (int)$pdo->lastInsertId();
    $pdo->commit();

    log_admin_activity(
        $pdo,
        ['id' => $newId, 'nom' => $nom, 'prenom' => $prenom, 'admin_level' => 'super_admin'],
        'init_super_admin',
        'admin',
        $newId,
        $username . ' (' . $email . ')',
        'success',
        'Initialisation du Super Administrateur principal'
    );

    json_response([
        'success' => true,
        'message' => 'Compte Super Administrateur créé avec succès. Vous pouvez maintenant vous connecter.',
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        json_response(['success' => false, 'message' => 'Cet e-mail ou identifiant existe déjà.'], 409);
    }
    error_log('setup_admin.php: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Erreur serveur lors de l’initialisation.'], 500);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('setup_admin.php: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Erreur serveur.'], 500);
}
