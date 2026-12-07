<?php
declare(strict_types=1);
require_once __DIR__ . '/api/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_login_error('Méthode de connexion invalide.');
}

$role     = (string)($_POST['role'] ?? '');
$password = (string)($_POST['password'] ?? '');

$column     = null;
$identifier = '';
if ($role === 'etudiant') {
    $column     = 'matricule_bac';
    $identifier = trim((string)($_POST['matricule_bac'] ?? ''));
} elseif ($role === 'enseignant') {
    $column     = 'matricule_enseignant';
    $identifier = trim((string)($_POST['matricule_enseignant'] ?? ''));
} elseif ($role === 'admin') {
    $column     = 'username';
    $identifier = trim((string)($_POST['identifiant_admin'] ?? ''));
} else {
    redirect_login_error('Type de compte invalide.');
}

if ($identifier === '' || $password === '') {
    redirect_login_error('Veuillez remplir tous les champs.');
}

const MAX_LOGIN_FAILURES = 5;
const LOCK_DURATION_MINUTES = 15;

try {
    $pdo = db();
    $ip  = client_ip();
    $normId = mb_strtolower($identifier);

    // Vérifier le verrouillage temporaire anti-force brute
    $chkLock = $pdo->prepare(
        "SELECT failed_attempts, locked_until FROM login_attempts WHERE role = ? AND identifier = ? AND ip_address = ? LIMIT 1"
    );
    $chkLock->execute([$role, $normId, $ip]);
    $attempt = $chkLock->fetch();
    if ($attempt && !empty($attempt['locked_until']) && strtotime((string)$attempt['locked_until']) > time()) {
        $remainingMin = max(1, (int)ceil((strtotime((string)$attempt['locked_until']) - time()) / 60));
        redirect_login_error("Trop de tentatives infructueuses. Réessayez dans {$remainingMin} minute(s).");
    }

    $stmt = $pdo->prepare(
        "SELECT id, nom, prenom, email, password, role, admin_level, status, session_version
         FROM users WHERE role = :role AND {$column} = :identifier LIMIT 1"
    );
    $stmt->execute([':role' => $role, ':identifier' => $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password'])) {
        $fails = (int)($attempt['failed_attempts'] ?? 0) + 1;
        if ($attempt && !empty($attempt['locked_until']) && strtotime((string)$attempt['locked_until']) <= time()) {
            $fails = 1;
        }
        $lockUntil = ($fails >= MAX_LOGIN_FAILURES)
            ? date('Y-m-d H:i:s', time() + (LOCK_DURATION_MINUTES * 60))
            : null;

        $pdo->prepare(
            "INSERT INTO login_attempts (role, identifier, ip_address, failed_attempts, locked_until, last_attempt_at)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
               failed_attempts = VALUES(failed_attempts),
               locked_until = VALUES(locked_until),
               last_attempt_at = NOW()"
        )->execute([$role, $normId, $ip, $fails, $lockUntil]);

        if ($lockUntil !== null) {
            redirect_login_error('Trop de tentatives infructueuses. Compte temporairement verrouillé pendant 15 minutes.');
        }
        redirect_login_error('Identifiant ou mot de passe incorrect.');
    }

    if ($user['status'] === 'pending') {
        redirect_login_error('Votre compte est en attente de validation par l’administrateur.');
    }
    if ($user['status'] === 'rejected') {
        redirect_login_error('Votre demande a été refusée. Veuillez contacter l’administration.');
    }
    if ($user['status'] === 'disabled') {
        redirect_login_error('Votre compte est désactivé. Veuillez contacter l’administration.');
    }
    if ($user['status'] !== 'approved') {
        redirect_login_error('Votre compte ne peut pas être utilisé actuellement.');
    }

    // Réinitialiser le compteur d'échecs après authentification réussie
    $pdo->prepare("DELETE FROM login_attempts WHERE role = ? AND identifier = ? AND ip_address = ?")
        ->execute([$role, $normId, $ip]);

    // Mise à niveau automatique du hash si l'algorithme ou le coût PHP a évolué
    if (password_needs_rehash((string)$user['password'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, (int)$user['id']]);
    }

    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user_id']         = (int)$user['id'];
    $_SESSION['role']            = $user['role'];
    $_SESSION['admin_level']     = $user['admin_level'] ?? null;
    $_SESSION['nom']             = $user['nom'];
    $_SESSION['prenom']          = $user['prenom'];
    $_SESSION['email']           = $user['email'];
    $_SESSION['session_version'] = (int)($user['session_version'] ?? 1);
    $_SESSION['csrf_token']      = bin2hex(random_bytes(32));

    if ($role === 'admin') {
        log_admin_activity($pdo, $user, 'admin_login', 'session', (int)$user['id'], $identifier, 'success', 'Connexion administrateur');
        header('Location: ' . ADMIN_DASHBOARD);
    } elseif ($role === 'enseignant') {
        header('Location: ' . TEACHER_DASHBOARD);
    } else {
        header('Location: ' . STUDENT_DASHBOARD);
    }
    exit;
} catch (Throwable $e) {
    error_log('login.php: ' . $e->getMessage());
    redirect_login_error('Erreur serveur : vérifiez la connexion MySQL dans api/config.php.');
}
