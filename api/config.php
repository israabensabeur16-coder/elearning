<?php
declare(strict_types=1);

/*
 * Configuration de la base de données USTO Learning.
 * Par défaut connectée à `usto_learning_v2` (compatible XAMPP).
 */
define('DB_HOST', getenv('USTO_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('USTO_DB_NAME') ?: 'usto_learning_v2');
define('DB_USER', getenv('USTO_DB_USER') ?: 'root');
define('DB_PASS', getenv('USTO_DB_PASS') !== false ? (string)getenv('USTO_DB_PASS') : '');

const ADMIN_DASHBOARD   = 'espace_administrateur_ustoo.html';
const TEACHER_DASHBOARD = 'platf.html';
const STUDENT_DASHBOARD = 'espace_etudiant_xx.html';

const ADMIN_PERMISSIONS = [
    'manage_students'        => 'Gestion des étudiants',
    'manage_teachers'        => 'Gestion des enseignants',
    'validate_registrations' => 'Validation des inscriptions',
    'manage_pedagogy'        => 'Spécialités et modules',
    'manage_courses'         => 'Gestion des cours',
    'manage_timetables'      => 'Emplois du temps',
    'manage_announcements'   => 'Annonces',
    'view_stats'             => 'Statistiques',
    'view_logs'              => 'Journal des activités',
    'reset_passwords'        => 'Réinitialisation des mots de passe',
];

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    ensure_security_schema($pdo);
    return $pdo;
}

/*
 * Ajoute automatiquement les colonnes et tables de sécurité/audit sur une base existante.
 */
function ensure_security_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $colVer = $pdo->query("SHOW COLUMNS FROM users LIKE 'session_version'")->fetch();
        if (!$colVer) {
            $pdo->exec("ALTER TABLE users ADD COLUMN session_version INT NOT NULL DEFAULT 1 AFTER status");
        }
        $colPwdAt = $pdo->query("SHOW COLUMNS FROM users LIKE 'password_updated_at'")->fetch();
        if (!$colPwdAt) {
            $pdo->exec("ALTER TABLE users ADD COLUMN password_updated_at DATETIME NULL AFTER session_version");
        }
        $colLevel = $pdo->query("SHOW COLUMNS FROM users LIKE 'admin_level'")->fetch();
        if (!$colLevel) {
            $pdo->exec("ALTER TABLE users ADD COLUMN admin_level ENUM('super_admin','secondary_admin') NULL DEFAULT NULL AFTER role");
        }
        $colDecBy = $pdo->query("SHOW COLUMNS FROM users LIKE 'decided_by'")->fetch();
        if (!$colDecBy) {
            $pdo->exec("ALTER TABLE users ADD COLUMN decided_by INT NULL AFTER validated_at");
        }
        $colDecAt = $pdo->query("SHOW COLUMNS FROM users LIKE 'decided_at'")->fetch();
        if (!$colDecAt) {
            $pdo->exec("ALTER TABLE users ADD COLUMN decided_at DATETIME NULL AFTER decided_by");
        }

        // Promouvoir les comptes administrateurs historiques sans niveau vers super_admin
        $pdo->exec("UPDATE users SET admin_level = 'super_admin' WHERE role = 'admin' AND admin_level IS NULL");
        $pdo->exec("UPDATE users SET decided_at = validated_at WHERE decided_at IS NULL AND validated_at IS NOT NULL");

        $colCourseActive = $pdo->query("SHOW COLUMNS FROM courses LIKE 'is_active'")->fetch();
        if (!$colCourseActive) {
            $pdo->exec("ALTER TABLE courses ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER file_size");
        }

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS admin_permissions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                permission_key VARCHAR(64) NOT NULL,
                granted_by INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_admin_perm (user_id, permission_key),
                KEY idx_admin_perm_key (permission_key),
                CONSTRAINT fk_perm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_perm_granter FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS admin_activity_logs (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                admin_id INT NULL,
                admin_name VARCHAR(190) NOT NULL DEFAULT 'Système',
                admin_level VARCHAR(32) NOT NULL DEFAULT '',
                action VARCHAR(80) NOT NULL,
                target_type VARCHAR(60) NOT NULL DEFAULT '',
                target_id INT NULL,
                target_label VARCHAR(255) NOT NULL DEFAULT '',
                result ENUM('success','denied','error') NOT NULL DEFAULT 'success',
                details TEXT NULL,
                ip_address VARCHAR(64) NOT NULL DEFAULT '',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_logs_created (created_at),
                KEY idx_logs_admin (admin_id),
                KEY idx_logs_action (action),
                KEY idx_logs_result (result)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                role VARCHAR(32) NOT NULL,
                identifier VARCHAR(190) NOT NULL,
                ip_address VARCHAR(64) NOT NULL,
                failed_attempts INT NOT NULL DEFAULT 0,
                locked_until DATETIME NULL,
                last_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_login_attempt (role, identifier, ip_address),
                KEY idx_login_locked (locked_until)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        // Ignorer si la base ou les tables initiales ne sont pas encore importées
    }
}

function has_active_super_admin(PDO $pdo): bool
{
    try {
        $cnt = (int)$pdo->query(
            "SELECT COUNT(*) FROM users WHERE role = 'admin' AND admin_level = 'super_admin' AND status = 'approved'"
        )->fetchColumn();
        return $cnt > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function count_active_super_admins(PDO $pdo): int
{
    return (int)$pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin' AND admin_level = 'super_admin' AND status = 'approved'"
    )->fetchColumn();
}

function client_ip(): string
{
    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
    return mb_substr($ip !== '' ? $ip : '0.0.0.0', 0, 64);
}

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'secure'   => $isHttps,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function destroy_app_session(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }
    session_destroy();
}

function ensure_csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    start_app_session();
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    $candidate    = (string)($token ?? '');
    if ($sessionToken === '' || $candidate === '') {
        return false;
    }
    return hash_equals($sessionToken, $candidate);
}

function extract_csrf_token(array $body = []): string
{
    $headerToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($headerToken !== '') {
        return $headerToken;
    }
    if (isset($body['csrf_token']) && is_string($body['csrf_token'])) {
        return $body['csrf_token'];
    }
    return (string)($_POST['csrf_token'] ?? '');
}

function validate_active_session(PDO $pdo): ?array
{
    start_app_session();
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $role   = (string)($_SESSION['role'] ?? '');
    if ($userId <= 0 || !in_array($role, ['etudiant', 'enseignant', 'admin'], true)) {
        return null;
    }

    $q = $pdo->prepare(
        "SELECT id, nom, prenom, email, role, admin_level, username, matricule_bac, matricule_enseignant, status, session_version
         FROM users WHERE id = ? LIMIT 1"
    );
    $q->execute([$userId]);
    $user = $q->fetch();

    if (!$user || $user['role'] !== $role || $user['status'] !== 'approved') {
        destroy_app_session();
        return null;
    }

    if ($role === 'admin' && empty($user['admin_level'])) {
        $user['admin_level'] = 'secondary_admin';
    }

    $dbVersion = (int)($user['session_version'] ?? 1);
    if (!isset($_SESSION['session_version']) || (int)$_SESSION['session_version'] !== $dbVersion) {
        destroy_app_session();
        return null;
    }

    $_SESSION['admin_level'] = $user['admin_level'] ?? null;
    return $user;
}

function is_super_admin(array $user): bool
{
    return ($user['role'] ?? '') === 'admin' && ($user['admin_level'] ?? '') === 'super_admin';
}

function get_admin_permissions(PDO $pdo, array $user): array
{
    if (($user['role'] ?? '') !== 'admin') {
        return [];
    }
    if (is_super_admin($user)) {
        return array_keys(ADMIN_PERMISSIONS);
    }
    static $cache = [];
    $uid = (int)($user['id'] ?? 0);
    if ($uid <= 0) {
        return [];
    }
    if (isset($cache[$uid])) {
        return $cache[$uid];
    }
    $q = $pdo->prepare("SELECT permission_key FROM admin_permissions WHERE user_id = ? ORDER BY permission_key");
    $q->execute([$uid]);
    $valid = array_keys(ADMIN_PERMISSIONS);
    $perms = [];
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $k) {
        if (in_array((string)$k, $valid, true)) {
            $perms[] = (string)$k;
        }
    }
    $cache[$uid] = $perms;
    return $perms;
}

function has_admin_permission(PDO $pdo, array $user, string $permission): bool
{
    if (($user['role'] ?? '') !== 'admin') {
        return false;
    }
    if (is_super_admin($user)) {
        return true;
    }
    return in_array($permission, get_admin_permissions($pdo, $user), true);
}

function log_admin_activity(
    PDO $pdo,
    ?array $actor,
    string $action,
    string $targetType = '',
    ?int $targetId = null,
    string $targetLabel = '',
    string $result = 'success',
    string $details = ''
): void {
    try {
        $adminId = $actor ? (int)($actor['id'] ?? 0) : null;
        if ($adminId === 0) {
            $adminId = null;
        }
        $adminName = $actor
            ? trim(((string)($actor['prenom'] ?? '')) . ' ' . ((string)($actor['nom'] ?? '')))
            : 'Système';
        if ($adminName === '') {
            $adminName = (string)($actor['username'] ?? $actor['email'] ?? 'Administrateur');
        }
        $adminLevel = (string)($actor['admin_level'] ?? ($actor['role'] ?? ''));
        if (!in_array($result, ['success', 'denied', 'error'], true)) {
            $result = 'success';
        }
        $stmt = $pdo->prepare(
            "INSERT INTO admin_activity_logs
             (admin_id, admin_name, admin_level, action, target_type, target_id, target_label, result, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $adminId,
            mb_substr($adminName, 0, 190),
            mb_substr($adminLevel, 0, 32),
            mb_substr($action, 0, 80),
            mb_substr($targetType, 0, 60),
            $targetId,
            mb_substr($targetLabel, 0, 255),
            $result,
            $details !== '' ? mb_substr($details, 0, 2000) : null,
            client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('log_admin_activity: ' . $e->getMessage());
    }
}

function require_authenticated_user(array $allowedRoles = ['etudiant', 'enseignant', 'admin']): array
{
    $user = validate_active_session(db());
    if (!$user) {
        json_response([
            'success'             => false,
            'session_invalidated' => true,
            'message'             => 'Votre session a expiré ou a été invalidée. Veuillez vous reconnecter.',
        ], 401);
    }
    if (!in_array($user['role'], $allowedRoles, true)) {
        json_response(['success' => false, 'message' => 'Accès refusé pour votre rôle.'], 403);
    }
    return $user;
}

function require_admin_json(): array
{
    return require_authenticated_user(['admin']);
}

function require_admin_permission(string $permission = ''): array
{
    $actor = require_authenticated_user(['admin']);
    $pdo   = db();
    if ($permission !== '' && !has_admin_permission($pdo, $actor, $permission)) {
        log_admin_activity(
            $pdo,
            $actor,
            'unauthorized_' . $permission,
            'permission',
            null,
            $permission,
            'denied',
            'Permission requise : ' . $permission
        );
        json_response([
            'success' => false,
            'message' => 'Accès refusé : votre compte administrateur secondaire ne dispose pas de cette permission.',
        ], 403);
    }
    return $actor;
}

function require_super_admin_json(string $attemptedAction = 'super_admin_only'): array
{
    $actor = require_authenticated_user(['admin']);
    $pdo   = db();
    if (!is_super_admin($actor)) {
        log_admin_activity(
            $pdo,
            $actor,
            $attemptedAction,
            'admin_security',
            null,
            'super_admin_required',
            'denied',
            'Action réservée au Super Administrateur'
        );
        json_response([
            'success' => false,
            'message' => 'Accès refusé : cette opération est strictement réservée au Super Administrateur.',
        ], 403);
    }
    return $actor;
}

function validate_password_policy(string $password, array $context = []): ?string
{
    if (preg_match('/[\x00-\x1F\x7F]/', $password)) {
        return 'Le mot de passe contient des caractères non autorisés.';
    }
    $len = mb_strlen($password);
    if ($len < 8) {
        return 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($len > 128) {
        return 'Le mot de passe ne doit pas dépasser 128 caractères.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Le mot de passe doit contenir au moins une lettre majuscule (A-Z).';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Le mot de passe doit contenir au moins une lettre minuscule (a-z).';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Le mot de passe doit contenir au moins un chiffre (0-9).';
    }
    if (!preg_match('/[^a-zA-Z0-9\s]/', $password)) {
        return 'Le mot de passe doit contenir au moins un caractère spécial (!@#$%^&*...).';
    }

    $lowerPwd       = mb_strtolower($password);
    $forbiddenParts = [];
    foreach (['username', 'matricule_bac', 'matricule_enseignant', 'matricule', 'nom', 'prenom'] as $k) {
        $val = trim((string)($context[$k] ?? ''));
        if ($val !== '' && mb_strlen($val) >= 3) {
            $forbiddenParts[] = mb_strtolower($val);
        }
    }
    $email = trim((string)($context['email'] ?? ''));
    if ($email !== '' && str_contains($email, '@')) {
        $local = trim(explode('@', $email, 2)[0]);
        if (mb_strlen($local) >= 3) {
            $forbiddenParts[] = mb_strtolower($local);
        }
    }
    foreach ($forbiddenParts as $part) {
        if ($part !== '' && str_contains($lowerPwd, $part)) {
            return 'Le mot de passe ne doit pas contenir votre nom, e-mail ou matricule.';
        }
    }

    return null;
}

function json_response(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function redirect_login_error(string $message): void
{
    header('Location: connecter.html?error=' . rawurlencode($message));
    exit;
}
