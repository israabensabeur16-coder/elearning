<?php
declare(strict_types=1);
require_once __DIR__ . '/api/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Méthode invalide.'], 405);
}

$role          = (string)($_POST['role'] ?? '');
$nom           = trim((string)($_POST['nom'] ?? ''));
$prenom        = trim((string)($_POST['prenom'] ?? ''));
$dateNaissance = trim((string)($_POST['date_naissance'] ?? ''));
$lieuNaissance = trim((string)($_POST['lieu_naissance'] ?? ''));
$email         = strtolower(trim((string)($_POST['email'] ?? '')));
$password      = (string)($_POST['password'] ?? '');
$confirmPwd    = (string)($_POST['confirm_password'] ?? '');
$specialtyId   = (int)($_POST['specialty_id'] ?? 0);

if (!in_array($role, ['etudiant', 'enseignant'], true)) {
    json_response(['success' => false, 'message' => 'Rôle invalide.'], 422);
}
if ($nom === '' || $prenom === '' || $email === '' || $password === '') {
    json_response(['success' => false, 'message' => 'Veuillez remplir tous les champs obligatoires.'], 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['success' => false, 'message' => 'Adresse e-mail invalide.'], 422);
}

$matriculeBac = $role === 'etudiant' ? trim((string)($_POST['matricule_bac'] ?? '')) : null;
$matriculeEns = $role === 'enseignant' ? trim((string)($_POST['matricule_enseignant'] ?? '')) : null;

if ($role === 'etudiant' && ($matriculeBac === null || $matriculeBac === '')) {
    json_response(['success' => false, 'message' => 'Le matricule du bac est obligatoire.'], 422);
}
if ($role === 'enseignant' && ($matriculeEns === null || $matriculeEns === '')) {
    json_response(['success' => false, 'message' => 'Le matricule enseignant est obligatoire.'], 422);
}

if ($password !== $confirmPwd) {
    json_response(['success' => false, 'message' => 'Les mots de passe ne correspondent pas.'], 422);
}

$policyError = validate_password_policy($password, [
    'nom'                  => $nom,
    'prenom'               => $prenom,
    'email'                => $email,
    'matricule_bac'        => $matriculeBac ?? '',
    'matricule_enseignant' => $matriculeEns ?? '',
]);
if ($policyError !== null) {
    json_response(['success' => false, 'message' => $policyError], 422);
}

try {
    $pdo = db();

    // Empêcher la création de comptes actifs ou en attente en double
    $chkEmail = $pdo->prepare("SELECT id, status FROM users WHERE email = ? LIMIT 1");
    $chkEmail->execute([$email]);
    $dupEmail = $chkEmail->fetch();
    if ($dupEmail) {
        $msg = $dupEmail['status'] === 'pending'
            ? 'Une demande d’inscription est déjà en attente avec cette adresse e-mail.'
            : 'Un compte existe déjà avec cette adresse e-mail.';
        json_response(['success' => false, 'message' => $msg], 409);
    }

    if ($role === 'etudiant') {
        $chkMat = $pdo->prepare("SELECT id, status FROM users WHERE matricule_bac = ? LIMIT 1");
        $chkMat->execute([$matriculeBac]);
    } else {
        $chkMat = $pdo->prepare("SELECT id, status FROM users WHERE matricule_enseignant = ? LIMIT 1");
        $chkMat->execute([$matriculeEns]);
    }
    $dupMat = $chkMat->fetch();
    if ($dupMat) {
        $msg = $dupMat['status'] === 'pending'
            ? 'Une demande d’inscription avec ce matricule est déjà en attente.'
            : 'Ce matricule est déjà associé à un compte existant.';
        json_response(['success' => false, 'message' => $msg], 409);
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

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $q = $pdo->prepare(
        "INSERT INTO users (nom, prenom, date_naissance, lieu_naissance, email, password, role,
                            matricule_bac, matricule_enseignant, specialty_id, status, session_version)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 1)"
    );
    $q->execute([
        mb_substr($nom, 0, 100),
        mb_substr($prenom, 0, 100),
        $dobVal,
        $pobVal,
        $email,
        $hash,
        $role,
        $matriculeBac,
        $matriculeEns,
        $specVal,
    ]);

    json_response([
        'success' => true,
        'message' => 'Inscription enregistrée ! Votre compte est en attente de validation par l’administrateur.',
    ]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_response(['success' => false, 'message' => 'Cet e-mail ou ce matricule est déjà utilisé.'], 422);
    }
    error_log('register.php: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Erreur serveur lors de l’inscription.'], 500);
}
