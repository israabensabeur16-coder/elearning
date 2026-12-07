<?php
declare(strict_types=1);
require_once __DIR__ . '/api/config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

start_app_session();

$uploadDir = __DIR__ . '/uploads/cours/';
$submissionDir = __DIR__ . '/uploads/submissions/';
$timetableDir = __DIR__ . '/uploads/timetables/';

function respond($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function input(): array
{
    $raw = file_get_contents('php://input');
    $json = json_decode((string)$raw, true);
    return is_array($json) ? $json : $_POST;
}

function requireRoles(array $roles, int $userId, string $role): void
{
    if ($userId <= 0) {
        respond(['success' => false, 'message' => 'Session expirée ou non connecté. Veuillez vous reconnecter.'], 401);
    }
    if (!in_array($role, $roles, true)) {
        respond(['success' => false, 'message' => 'Action non autorisée pour votre rôle.'], 403);
    }
}

function requireAdminPerm(PDO $pdo, ?array $actor, string $permission): void
{
    if (!$actor || ($actor['role'] ?? '') !== 'admin') {
        return;
    }
    if (!has_admin_permission($pdo, $actor, $permission)) {
        log_admin_activity(
            $pdo,
            $actor,
            'unauthorized_' . $permission,
            'permission',
            null,
            $permission,
            'denied',
            'Permission manquante dans api.php : ' . $permission
        );
        respond([
            'success' => false,
            'message' => 'Accès refusé : vous ne disposez pas de la permission requise pour cette action.',
        ], 403);
    }
}

try {
    $pdo = db();
    ensureEnrollmentSchema($pdo);
} catch (Throwable $e) {
    respond([
        'success' => false,
        'message' => 'Connexion MySQL impossible à la base usto_learning_v2. Importez sql/database_v2.sql dans phpMyAdmin.',
    ], 500);
}

function ensureEnrollmentSchema(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $colEns = $pdo->query("SHOW COLUMNS FROM modules LIKE 'enseignant_id'")->fetch();
    if (!$colEns) {
        $pdo->exec("ALTER TABLE modules ADD COLUMN enseignant_id INT NULL AFTER title");
        $pdo->exec("UPDATE modules SET enseignant_id = teacher_id WHERE enseignant_id IS NULL AND teacher_id IS NOT NULL");
        $pdo->exec(
            "UPDATE modules m
             JOIN users u ON u.role = 'enseignant' AND TRIM(CONCAT(u.prenom, ' ', u.nom)) = TRIM(m.teacher_name)
             SET m.enseignant_id = u.id, m.teacher_id = COALESCE(m.teacher_id, u.id)
             WHERE m.enseignant_id IS NULL AND m.teacher_id IS NULL"
        );
        try {
            $pdo->exec("ALTER TABLE modules ADD INDEX idx_modules_enseignant (enseignant_id)");
        } catch (Throwable $e) {}
        try {
            $pdo->exec("ALTER TABLE modules ADD CONSTRAINT fk_modules_enseignant FOREIGN KEY (enseignant_id) REFERENCES users(id) ON DELETE SET NULL");
        } catch (Throwable $e) {}
    } else {
        $pdo->exec("UPDATE modules SET enseignant_id = teacher_id WHERE enseignant_id IS NULL AND teacher_id IS NOT NULL");
        $pdo->exec("UPDATE modules SET teacher_id = enseignant_id WHERE teacher_id IS NULL AND enseignant_id IS NOT NULL");
    }

    $newUq = $pdo->query("SHOW INDEX FROM modules WHERE Key_name = 'uq_module_spec_teacher'")->fetch();
    if (!$newUq) {
        try {
            $pdo->exec("ALTER TABLE modules ADD UNIQUE KEY uq_module_spec_teacher (specialty_id, title, enseignant_id)");
        } catch (Throwable $e) {}
    }
    $oldUq = $pdo->query("SHOW INDEX FROM modules WHERE Key_name = 'uq_module_spec'")->fetch();
    if ($oldUq) {
        try {
            $pdo->exec("ALTER TABLE modules DROP INDEX uq_module_spec");
        } catch (Throwable $e) {}
    }

    $col = $pdo->query("SHOW COLUMNS FROM modules LIKE 'enrollment_key'")->fetch();
    if (!$col) {
        $pdo->exec("ALTER TABLE modules ADD COLUMN enrollment_key VARCHAR(100) NULL DEFAULT NULL AFTER teacher_name");
    }

    $colEv = $pdo->query("SHOW COLUMNS FROM events LIKE 'module_id'")->fetch();
    if (!$colEv) {
        $pdo->exec("ALTER TABLE events ADD COLUMN module_id INT NULL DEFAULT NULL AFTER id");
    }
    $colEvEns = $pdo->query("SHOW COLUMNS FROM events LIKE 'enseignant_id'")->fetch();
    if (!$colEvEns) {
        $pdo->exec("ALTER TABLE events ADD COLUMN enseignant_id INT NULL DEFAULT NULL AFTER module_id");
        $pdo->exec(
            "UPDATE events e
             JOIN users u ON u.role = 'enseignant' AND TRIM(CONCAT(u.prenom, ' ', u.nom)) = TRIM(e.teacher_name)
             SET e.enseignant_id = u.id
             WHERE e.enseignant_id IS NULL"
        );
    }

    $colAnn = $pdo->query("SHOW COLUMNS FROM announcements LIKE 'module_id'")->fetch();
    if (!$colAnn) {
        $pdo->exec("ALTER TABLE announcements ADD COLUMN module_id INT NULL DEFAULT NULL AFTER id");
    }
    $colAnnEns = $pdo->query("SHOW COLUMNS FROM announcements LIKE 'enseignant_id'")->fetch();
    if (!$colAnnEns) {
        $pdo->exec("ALTER TABLE announcements ADD COLUMN enseignant_id INT NULL DEFAULT NULL AFTER module_id");
        $pdo->exec(
            "UPDATE announcements a
             JOIN users u ON u.role = 'enseignant' AND TRIM(CONCAT(u.prenom, ' ', u.nom)) = TRIM(a.author)
             SET a.enseignant_id = u.id
             WHERE a.enseignant_id IS NULL"
        );
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS module_enrollments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            module_id INT NOT NULL,
            student_id INT NOT NULL,
            enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_enrollment (module_id, student_id),
            CONSTRAINT fk_enroll_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
            CONSTRAINT fk_enroll_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS course_progress (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            course_id INT NOT NULL,
            completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_progress (student_id, course_id),
            CONSTRAINT fk_prog_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_prog_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            module_id INT NOT NULL,
            teacher_id INT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            due_date DATE NULL,
            teacher_name VARCHAR(190) NOT NULL DEFAULT 'Enseignant',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_assign_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
            CONSTRAINT fk_assign_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS assignment_submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT NOT NULL,
            student_id INT NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            stored_name VARCHAR(255) NOT NULL,
            file_size BIGINT NOT NULL DEFAULT 0,
            note TEXT NULL,
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_sub_assign_student (assignment_id, student_id),
            CONSTRAINT fk_sub_assign FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
            CONSTRAINT fk_sub_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS quizzes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            module_id INT NOT NULL,
            teacher_id INT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            duration_minutes INT NOT NULL DEFAULT 0,
            questions_json LONGTEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_quiz_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
            CONSTRAINT fk_quiz_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $colQuizDur = $pdo->query("SHOW COLUMNS FROM quizzes LIKE 'duration_minutes'")->fetch();
    if (!$colQuizDur) {
        $pdo->exec("ALTER TABLE quizzes ADD COLUMN duration_minutes INT NOT NULL DEFAULT 0 AFTER description");
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS quiz_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            quiz_id INT NOT NULL,
            student_id INT NOT NULL,
            score INT NOT NULL DEFAULT 0,
            total INT NOT NULL DEFAULT 0,
            answers_json TEXT NULL,
            completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_attempt_quiz_student (quiz_id, student_id),
            CONSTRAINT fk_att_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
            CONSTRAINT fk_att_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS timetables (
            id INT AUTO_INCREMENT PRIMARY KEY,
            specialty_id INT NOT NULL,
            semester ENUM('impair','pair') NOT NULL,
            title VARCHAR(255) NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            stored_name VARCHAR(255) NOT NULL,
            mime_type VARCHAR(150) NOT NULL DEFAULT 'application/pdf',
            file_size BIGINT NOT NULL DEFAULT 0,
            uploaded_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_timetable_spec_sem (specialty_id, semester),
            CONSTRAINT fk_tt_specialty FOREIGN KEY (specialty_id) REFERENCES specialties(id) ON DELETE CASCADE,
            CONSTRAINT fk_tt_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

const SYSTEM_DEFINITIONS = [
    'LMD' => [
        'label' => 'Système LMD',
        'years' => [
            ['code' => 'L1', 'cycle' => 'Licence', 'label' => '1ère année Licence (L1)'],
            ['code' => 'L2', 'cycle' => 'Licence', 'label' => '2ème année Licence (L2)'],
            ['code' => 'L3', 'cycle' => 'Licence', 'label' => '3ème année Licence (L3)'],
            ['code' => 'M1', 'cycle' => 'Master',  'label' => '1ère année Master (M1)'],
            ['code' => 'M2', 'cycle' => 'Master',  'label' => '2ème année Master (M2)'],
        ],
    ],
    'ING' => [
        'label' => 'Système Ingénieur',
        'years' => [
            ['code' => 'ING1', 'cycle' => 'Ingénieur', 'label' => '1ère année ingénieur (ING1)'],
            ['code' => 'ING2', 'cycle' => 'Ingénieur', 'label' => '2ème année ingénieur (ING2)'],
            ['code' => 'ING3', 'cycle' => 'Ingénieur', 'label' => '3ème année ingénieur (ING3)'],
            ['code' => 'ING4', 'cycle' => 'Ingénieur', 'label' => '4ème année ingénieur (ING4)'],
            ['code' => 'ING5', 'cycle' => 'Ingénieur', 'label' => '5ème année ingénieur (ING5)'],
        ],
    ],
];

function createSystemWithYears(PDO $pdo, int $departmentId, string $sysCode): int
{
    if (!isset(SYSTEM_DEFINITIONS[$sysCode])) {
        throw new InvalidArgumentException('Système de formation invalide.');
    }
    $def = SYSTEM_DEFINITIONS[$sysCode];

    $q = $pdo->prepare("INSERT INTO training_systems(department_id, code, label) VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE label = VALUES(label)");
    $q->execute([$departmentId, $sysCode, $def['label']]);

    $q = $pdo->prepare("SELECT id FROM training_systems WHERE department_id = ? AND code = ?");
    $q->execute([$departmentId, $sysCode]);
    $systemId = (int)$q->fetchColumn();

    $qy = $pdo->prepare("INSERT IGNORE INTO academic_years(system_id, cycle, code, label) VALUES (?, ?, ?, ?)");
    foreach ($def['years'] as $y) {
        $qy->execute([$systemId, $y['cycle'], $y['code'], $y['label']]);
    }
    return $systemId;
}

function getLimits(PDO $pdo): array
{
    $row = $pdo->query("SELECT max_faculties, max_departments_per_faculty, max_specialties_per_year FROM platform_limits WHERE id = 1")->fetch();
    if (!$row) {
        return ['max_faculties' => 0, 'max_departments_per_faculty' => 0, 'max_specialties_per_year' => 0];
    }
    return [
        'max_faculties' => (int)$row['max_faculties'],
        'max_departments_per_faculty' => (int)$row['max_departments_per_faculty'],
        'max_specialties_per_year' => (int)$row['max_specialties_per_year'],
    ];
}

function deleteCourseFiles(PDO $pdo, string $uploadDir, string $where, array $params): void
{
    $q = $pdo->prepare("SELECT stored_name FROM courses WHERE $where");
    $q->execute($params);
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $file) {
        $path = $uploadDir . basename((string)$file);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function deleteTimetableFiles(PDO $pdo, string $timetableDir, string $where, array $params): void
{
    $q = $pdo->prepare("SELECT stored_name FROM timetables WHERE $where");
    $q->execute($params);
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $file) {
        $path = $timetableDir . basename((string)$file);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function sessionDisplayName(PDO $pdo, int $userId): string
{
    $prenom = trim((string)($_SESSION['prenom'] ?? ''));
    $nom = trim((string)($_SESSION['nom'] ?? ''));
    $full = trim($prenom . ' ' . $nom);
    if ($full !== '' || $userId <= 0) {
        return $full;
    }
    $q = $pdo->prepare("SELECT prenom, nom FROM users WHERE id = ? LIMIT 1");
    $q->execute([$userId]);
    $u = $q->fetch();
    return $u ? trim(((string)$u['prenom']) . ' ' . ((string)$u['nom'])) : '';
}

function assertModuleAccess(PDO $pdo, int $moduleId, int $userId, string $role): array
{
    if ($moduleId <= 0) {
        respond(['success' => false, 'message' => 'Module invalide.'], 422);
    }
    $q = $pdo->prepare(
        "SELECT id, specialty_id, title, COALESCE(enseignant_id, teacher_id) AS enseignant_id, teacher_name, enrollment_key
         FROM modules WHERE id = ? LIMIT 1"
    );
    $q->execute([$moduleId]);
    $mod = $q->fetch();
    if (!$mod) {
        respond(['success' => false, 'message' => 'Module introuvable.'], 404);
    }
    if ($role === 'admin') {
        return $mod;
    }
    $ownerId = (int)($mod['enseignant_id'] ?? 0);
    if ($role !== 'enseignant' || $userId <= 0 || $ownerId !== $userId) {
        respond(['success' => false, 'message' => 'Accès refusé : vous ne pouvez gérer que vos propres modules.'], 403);
    }
    return $mod;
}

$action = (string)($_GET['action'] ?? '');
$data   = input();

$currentUserId   = 0;
$currentUserRole = '';
$currentUserName = '';
$validSessionUser = validate_active_session($pdo);
if ($validSessionUser !== null) {
    $currentUserId   = (int)$validSessionUser['id'];
    $currentUserRole = (string)$validSessionUser['role'];
    $currentUserName = sessionDisplayName($pdo, $currentUserId);
}

$mutatingActions = [
    'save_limits', 'save_faculty', 'delete_faculty', 'save_department', 'delete_department',
    'save_system', 'delete_system', 'delete_year', 'save_specialty', 'delete_specialty',
    'save_module', 'delete_module', 'enroll_module', 'unenroll_module', 'remove_module_student',
    'upload_course', 'toggle_course_status', 'delete_course', 'toggle_progress',
    'save_assignment', 'delete_assignment', 'submit_assignment',
    'save_quiz', 'delete_quiz', 'submit_quiz',
    'save_event', 'delete_event', 'save_announcement', 'delete_announcement',
    'upload_timetable', 'delete_timetable',
];

if (in_array($action, $mutatingActions, true)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['success' => false, 'message' => 'Méthode POST requise.'], 405);
    }
    if ($currentUserId <= 0) {
        respond(['success' => false, 'message' => 'Session expirée ou non connecté. Veuillez vous reconnecter.'], 401);
    }
    $csrfToken = extract_csrf_token($data);
    if (!verify_csrf_token($csrfToken)) {
        respond(['success' => false, 'message' => 'Jeton de sécurité CSRF invalide ou expiré. Rechargez la page.'], 403);
    }
}

try {
    /* ---------- LISTE PUBLIQUE DES SPÉCIALITÉS (POUR INSCRIPTION) ---------- */
    if ($action === 'public_specialties') {
        $rows = $pdo->query(
            "SELECT sp.id, sp.name, y.code AS year_code, d.name AS department_name
             FROM specialties sp
             JOIN academic_years y ON y.id = sp.year_id
             JOIN training_systems ts ON ts.id = y.system_id
             JOIN departments d ON d.id = ts.department_id
             ORDER BY d.name, FIELD(y.code,'L1','L2','L3','M1','M2','ING1','ING2','ING3','ING4','ING5'), sp.name"
        )->fetchAll();
        respond(['success' => true, 'specialties' => $rows]);
    }

    /* ---------- PROFIL CONNECTE ---------- */
    if ($action === 'me') {
        $userPayload = null;
        if ($currentUserId > 0) {
            $userPayload = [
                'id'    => $currentUserId,
                'role'  => $currentUserRole,
                'name'  => $currentUserName,
                'email' => (string)($validSessionUser['email'] ?? ''),
            ];
            if ($currentUserRole === 'admin') {
                $userPayload['admin_level'] = $validSessionUser['admin_level'] ?? 'secondary_admin';
                $userPayload['permissions'] = get_admin_permissions($pdo, $validSessionUser);
            }
        }
        respond([
            'success'       => true,
            'authenticated' => $currentUserId > 0,
            'csrf_token'    => $currentUserId > 0 ? ensure_csrf_token() : null,
            'user'          => $userPayload,
        ]);
    }

    /* ---------- CATALOGUE COMPLET : Facultés > Départements > Systèmes > Années > Spécialités > Modules ---------- */
    if ($action === 'catalog') {
        requireRoles(['admin', 'enseignant', 'etudiant'], $currentUserId, $currentUserRole);
        $faculties = $pdo->query("SELECT id, name, description FROM faculties ORDER BY name")->fetchAll();
        $deps      = $pdo->query("SELECT id, faculty_id, name, description FROM departments ORDER BY name")->fetchAll();
        $systems   = $pdo->query("SELECT id, department_id, code, label FROM training_systems ORDER BY FIELD(code,'LMD','ING')")->fetchAll();
        $years     = $pdo->query("SELECT id, system_id, cycle, code, label FROM academic_years ORDER BY FIELD(code,'L1','L2','L3','M1','M2','ING1','ING2','ING3','ING4','ING5')")->fetchAll();
        $specs     = $pdo->query("SELECT id, year_id, name, description FROM specialties ORDER BY name")->fetchAll();

        $modSql = "SELECT m.id, m.specialty_id, m.title,
                          COALESCE(m.enseignant_id, m.teacher_id) AS enseignant_id,
                          COALESCE(NULLIF(TRIM(CONCAT(u.prenom, ' ', u.nom)), ''), m.teacher_name, 'Enseignant') AS teacher_name,
                          m.enrollment_key, m.created_at
                   FROM modules m
                   LEFT JOIN users u ON u.id = COALESCE(m.enseignant_id, m.teacher_id)";
        $modParams = [];
        if ($currentUserRole === 'enseignant') {
            $modSql .= " WHERE COALESCE(m.enseignant_id, m.teacher_id) = ?";
            $modParams[] = $currentUserId;
        }
        $modSql .= " ORDER BY m.title";
        $qMods = $pdo->prepare($modSql);
        $qMods->execute($modParams);
        $mods = $qMods->fetchAll();

        $courseCounts = [];
        foreach ($pdo->query("SELECT module_id, COUNT(*) AS cnt FROM courses GROUP BY module_id")->fetchAll() as $cc) {
            $courseCounts[(int)$cc['module_id']] = (int)$cc['cnt'];
        }

        $enrolledCounts = [];
        foreach ($pdo->query("SELECT module_id, COUNT(*) AS cnt FROM module_enrollments GROUP BY module_id")->fetchAll() as $ec) {
            $enrolledCounts[(int)$ec['module_id']] = (int)$ec['cnt'];
        }

        $enrolledSet = [];
        if ($currentUserId > 0) {
            $qe = $pdo->prepare("SELECT module_id FROM module_enrollments WHERE student_id = ?");
            $qe->execute([$currentUserId]);
            foreach ($qe->fetchAll(PDO::FETCH_COLUMN) as $mid) {
                $enrolledSet[(int)$mid] = true;
            }
        }

        $modsBySpec = [];
        foreach ($mods as $m) {
            $mId = (int)$m['id'];
            $tId = $m['enseignant_id'] !== null ? (int)$m['enseignant_id'] : null;
            $rawKey = $m['enrollment_key'] !== null ? trim((string)$m['enrollment_key']) : '';
            $hasKey = $rawKey !== '';
            $canViewKey = ($currentUserRole === 'admin') || ($currentUserRole === 'enseignant' && $tId === $currentUserId);

            $modItem = [
                'id' => $mId,
                'specialty_id' => (int)$m['specialty_id'],
                'title' => $m['title'],
                'enseignant_id' => $tId,
                'teacher_id' => $tId,
                'teacher_name' => $m['teacher_name'] ?: 'Enseignant',
                'has_key' => $hasKey,
                'is_enrolled' => isset($enrolledSet[$mId]),
                'course_count' => $courseCounts[$mId] ?? 0,
                'enrolled_count' => $enrolledCounts[$mId] ?? 0,
                'created_at' => $m['created_at'],
            ];
            if ($canViewKey) {
                $modItem['enrollment_key'] = $rawKey;
            }
            $modsBySpec[(int)$m['specialty_id']][] = $modItem;
        }

        $specsByYear = [];
        foreach ($specs as $sp) {
            $spId = (int)$sp['id'];
            $specsByYear[(int)$sp['year_id']][] = [
                'id' => $spId,
                'year_id' => (int)$sp['year_id'],
                'name' => $sp['name'],
                'description' => $sp['description'] ?? '',
                'modules' => $modsBySpec[$spId] ?? [],
            ];
        }

        $yearsBySys = [];
        foreach ($years as $y) {
            $yId = (int)$y['id'];
            $yearsBySys[(int)$y['system_id']][] = [
                'id' => $yId,
                'system_id' => (int)$y['system_id'],
                'cycle' => $y['cycle'],
                'code' => $y['code'],
                'label' => $y['label'],
                'specialties' => $specsByYear[$yId] ?? [],
            ];
        }

        $sysByDep = [];
        foreach ($systems as $sy) {
            $syId = (int)$sy['id'];
            $sysByDep[(int)$sy['department_id']][] = [
                'id' => $syId,
                'department_id' => (int)$sy['department_id'],
                'code' => $sy['code'],
                'label' => $sy['label'],
                'years' => $yearsBySys[$syId] ?? [],
            ];
        }

        $depsByFac = [];
        foreach ($deps as $d) {
            $dId = (int)$d['id'];
            $depsByFac[(int)$d['faculty_id']][] = [
                'id' => $dId,
                'faculty_id' => (int)$d['faculty_id'],
                'name' => $d['name'],
                'description' => $d['description'] ?? '',
                'systems' => $sysByDep[$dId] ?? [],
            ];
        }

        $out = [];
        foreach ($faculties as $f) {
            $fId = (int)$f['id'];
            $out[] = [
                'id' => $fId,
                'name' => $f['name'],
                'description' => $f['description'] ?? '',
                'departments' => $depsByFac[$fId] ?? [],
            ];
        }

        respond([
            'success' => true,
            'limits' => getLimits($pdo),
            'faculties' => $out,
        ]);
    }

    /* ---------- LIMITES DE CONTROLE (ADMIN) ---------- */
    if ($action === 'save_limits') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $maxFac  = max(0, (int)($data['max_faculties'] ?? 0));
        $maxDep  = max(0, (int)($data['max_departments_per_faculty'] ?? 0));
        $maxSpec = max(0, (int)($data['max_specialties_per_year'] ?? 0));

        $q = $pdo->prepare(
            "INSERT INTO platform_limits (id, max_faculties, max_departments_per_faculty, max_specialties_per_year)
             VALUES (1, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               max_faculties = VALUES(max_faculties),
               max_departments_per_faculty = VALUES(max_departments_per_faculty),
               max_specialties_per_year = VALUES(max_specialties_per_year)"
        );
        $q->execute([$maxFac, $maxDep, $maxSpec]);
        log_admin_activity($pdo, $validSessionUser, 'save_pedagogy_limits', 'limits', 1, "Fac:$maxFac Dep:$maxDep Spec:$maxSpec", 'success');
        respond(['success' => true, 'limits' => getLimits($pdo), 'message' => 'Limites enregistrées.']);
    }

    /* ---------- FACULTES (ADMIN) ---------- */
    if ($action === 'save_faculty') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        if ($name === '') {
            respond(['success' => false, 'message' => 'Le nom de la faculté est obligatoire.'], 422);
        }
        $name = mb_substr($name, 0, 190);

        $limits = getLimits($pdo);
        if ($id === 0 && $limits['max_faculties'] > 0) {
            $cnt = (int)$pdo->query("SELECT COUNT(*) FROM faculties")->fetchColumn();
            if ($cnt >= $limits['max_faculties']) {
                respond(['success' => false, 'message' => "Limite atteinte : maximum {$limits['max_faculties']} faculté(s) autorisée(s)."], 422);
            }
        }

        try {
            if ($id > 0) {
                $q = $pdo->prepare("UPDATE faculties SET name = ?, description = ? WHERE id = ?");
                $q->execute([$name, $description, $id]);
            } else {
                $q = $pdo->prepare("INSERT INTO faculties (name, description) VALUES (?, ?)");
                $q->execute([$name, $description]);
                $id = (int)$pdo->lastInsertId();
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['success' => false, 'message' => 'Cette faculté existe déjà.'], 422);
            }
            throw $e;
        }
        log_admin_activity($pdo, $validSessionUser, 'save_faculty', 'faculty', $id, $name, 'success');
        respond(['success' => true, 'id' => $id]);
    }

    if ($action === 'delete_faculty') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $qDep = $pdo->prepare("SELECT COUNT(*) FROM departments WHERE faculty_id = ?");
        $qDep->execute([$id]);
        $depCount = (int)$qDep->fetchColumn();
        if ($depCount > 0) {
            respond(['success' => false, 'message' => "Suppression bloquée : cette faculté contient encore {$depCount} département(s). Supprimez d’abord les départements."], 409);
        }
        $pdo->prepare("DELETE FROM faculties WHERE id = ?")->execute([$id]);
        log_admin_activity($pdo, $validSessionUser, 'delete_faculty', 'faculty', $id, 'ID #' . $id, 'success');
        respond(['success' => true]);
    }

    /* ---------- DEPARTEMENTS (ADMIN) ---------- */
    if ($action === 'save_department') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $facultyId = (int)($data['faculty_id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $systemsToCreate = $data['systems'] ?? ['LMD', 'ING'];
        if (!is_array($systemsToCreate)) {
            $systemsToCreate = ['LMD', 'ING'];
        }

        if ($facultyId <= 0 || $name === '') {
            respond(['success' => false, 'message' => 'La faculté et le nom du département sont obligatoires.'], 422);
        }
        $name = mb_substr($name, 0, 190);

        $chk = $pdo->prepare("SELECT id FROM faculties WHERE id = ?");
        $chk->execute([$facultyId]);
        if (!$chk->fetch()) {
            respond(['success' => false, 'message' => 'Faculté introuvable.'], 404);
        }

        $limits = getLimits($pdo);
        if ($id === 0 && $limits['max_departments_per_faculty'] > 0) {
            $qCnt = $pdo->prepare("SELECT COUNT(*) FROM departments WHERE faculty_id = ?");
            $qCnt->execute([$facultyId]);
            if ((int)$qCnt->fetchColumn() >= $limits['max_departments_per_faculty']) {
                respond(['success' => false, 'message' => "Limite atteinte : maximum {$limits['max_departments_per_faculty']} département(s) dans cette faculté."], 422);
            }
        }

        try {
            if ($id > 0) {
                $q = $pdo->prepare("UPDATE departments SET name = ?, description = ? WHERE id = ?");
                $q->execute([$name, $description, $id]);
            } else {
                $q = $pdo->prepare("INSERT INTO departments (faculty_id, name, description) VALUES (?, ?, ?)");
                $q->execute([$facultyId, $name, $description]);
                $id = (int)$pdo->lastInsertId();

                foreach ($systemsToCreate as $sysCode) {
                    $code = strtoupper(trim((string)$sysCode));
                    if (isset(SYSTEM_DEFINITIONS[$code])) {
                        createSystemWithYears($pdo, $id, $code);
                    }
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['success' => false, 'message' => 'Ce département existe déjà dans cette faculté.'], 422);
            }
            throw $e;
        }
        log_admin_activity($pdo, $validSessionUser, 'save_department', 'department', $id, $name, 'success');
        respond(['success' => true, 'id' => $id]);
    }

    if ($action === 'delete_department') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $qSpCnt = $pdo->prepare(
            "SELECT COUNT(*) FROM specialties sp
             JOIN academic_years y ON y.id = sp.year_id
             JOIN training_systems ts ON ts.id = y.system_id
             WHERE ts.department_id = ?"
        );
        $qSpCnt->execute([$id]);
        $spCount = (int)$qSpCnt->fetchColumn();
        if ($spCount > 0) {
            respond(['success' => false, 'message' => "Suppression bloquée : ce département contient encore {$spCount} spécialité(s)."], 409);
        }
        $pdo->prepare("DELETE FROM departments WHERE id = ?")->execute([$id]);
        log_admin_activity($pdo, $validSessionUser, 'delete_department', 'department', $id, 'ID #' . $id, 'success');
        respond(['success' => true]);
    }

    /* ---------- SYSTEMES DE FORMATION (LMD / ING) ---------- */
    if ($action === 'save_system') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $departmentId = (int)($data['department_id'] ?? 0);
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        if ($departmentId <= 0 || !isset(SYSTEM_DEFINITIONS[$code])) {
            respond(['success' => false, 'message' => 'Département ou système invalide.'], 422);
        }
        $chk = $pdo->prepare("SELECT id FROM departments WHERE id = ?");
        $chk->execute([$departmentId]);
        if (!$chk->fetch()) {
            respond(['success' => false, 'message' => 'Département introuvable.'], 404);
        }
        $systemId = createSystemWithYears($pdo, $departmentId, $code);
        log_admin_activity($pdo, $validSessionUser, 'save_system', 'system', $systemId, $code, 'success');
        respond(['success' => true, 'system_id' => $systemId]);
    }

    if ($action === 'delete_system') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $qSp = $pdo->prepare("SELECT COUNT(*) FROM specialties sp JOIN academic_years y ON y.id = sp.year_id WHERE y.system_id = ?");
        $qSp->execute([$id]);
        if ((int)$qSp->fetchColumn() > 0) {
            respond(['success' => false, 'message' => 'Suppression bloquée : ce système contient encore des spécialités actives.'], 409);
        }
        $pdo->prepare("DELETE FROM training_systems WHERE id = ?")->execute([$id]);
        log_admin_activity($pdo, $validSessionUser, 'delete_system', 'system', $id, 'ID #' . $id, 'success');
        respond(['success' => true]);
    }

    /* ---------- ANNEES ---------- */
    if ($action === 'delete_year') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $qSp = $pdo->prepare("SELECT COUNT(*) FROM specialties WHERE year_id = ?");
        $qSp->execute([$id]);
        if ((int)$qSp->fetchColumn() > 0) {
            respond(['success' => false, 'message' => 'Suppression bloquée : cette année contient encore des spécialités.'], 409);
        }
        $pdo->prepare("DELETE FROM academic_years WHERE id = ?")->execute([$id]);
        log_admin_activity($pdo, $validSessionUser, 'delete_year', 'year', $id, 'ID #' . $id, 'success');
        respond(['success' => true]);
    }

    /* ---------- SPECIALITES DANS CHAQUE ANNEE (ADMIN) ---------- */
    if ($action === 'save_specialty') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $yearId = (int)($data['year_id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));

        if ($name === '') {
            respond(['success' => false, 'message' => 'Le nom de la spécialité est obligatoire.'], 422);
        }
        $name = mb_substr($name, 0, 190);

        if ($id === 0) {
            if ($yearId <= 0) {
                respond(['success' => false, 'message' => 'Année académique invalide.'], 422);
            }
            $chk = $pdo->prepare("SELECT id FROM academic_years WHERE id = ?");
            $chk->execute([$yearId]);
            if (!$chk->fetch()) {
                respond(['success' => false, 'message' => 'Année introuvable.'], 404);
            }

            $limits = getLimits($pdo);
            if ($limits['max_specialties_per_year'] > 0) {
                $qCnt = $pdo->prepare("SELECT COUNT(*) FROM specialties WHERE year_id = ?");
                $qCnt->execute([$yearId]);
                if ((int)$qCnt->fetchColumn() >= $limits['max_specialties_per_year']) {
                    respond(['success' => false, 'message' => "Limite atteinte : maximum {$limits['max_specialties_per_year']} spécialité(s) dans cette année."], 422);
                }
            }
        }

        try {
            if ($id > 0) {
                $q = $pdo->prepare("UPDATE specialties SET name = ?, description = ? WHERE id = ?");
                $q->execute([$name, $description, $id]);
            } else {
                $q = $pdo->prepare("INSERT INTO specialties (year_id, name, description) VALUES (?, ?, ?)");
                $q->execute([$yearId, $name, $description]);
                $id = (int)$pdo->lastInsertId();
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['success' => false, 'message' => 'Cette spécialité existe déjà dans cette année.'], 422);
            }
            throw $e;
        }
        log_admin_activity($pdo, $validSessionUser, 'save_specialty', 'specialty', $id, $name, 'success');
        respond(['success' => true, 'id' => $id]);
    }

    if ($action === 'delete_specialty') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);

        $qSpName = $pdo->prepare("SELECT name FROM specialties WHERE id = ? LIMIT 1");
        $qSpName->execute([$id]);
        $spName = (string)($qSpName->fetchColumn() ?: ('ID #' . $id));

        $cMods = $pdo->prepare("SELECT COUNT(*) FROM modules WHERE specialty_id = ?");
        $cMods->execute([$id]);
        $nMods = (int)$cMods->fetchColumn();

        $cCourses = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE specialty_id = ?");
        $cCourses->execute([$id]);
        $nCourses = (int)$cCourses->fetchColumn();

        $cTt = $pdo->prepare("SELECT COUNT(*) FROM timetables WHERE specialty_id = ?");
        $cTt->execute([$id]);
        $nTt = (int)$cTt->fetchColumn();

        $cUsers = $pdo->prepare("SELECT COUNT(*) FROM users WHERE specialty_id = ?");
        $cUsers->execute([$id]);
        $nUsers = (int)$cUsers->fetchColumn();

        if ($nMods > 0 || $nCourses > 0 || $nTt > 0 || $nUsers > 0) {
            $details = "{$nMods} module(s), {$nCourses} cours, {$nTt} emploi(s) du temps, {$nUsers} étudiant(s) lié(s)";
            log_admin_activity($pdo, $validSessionUser, 'delete_specialty_blocked', 'specialty', $id, $spName, 'denied', $details);
            respond([
                'success' => false,
                'message' => "Suppression bloquée pour éviter toute perte de données : cette spécialité est encore liée à {$details}.",
            ], 409);
        }

        $pdo->prepare("DELETE FROM specialties WHERE id = ?")->execute([$id]);
        log_admin_activity($pdo, $validSessionUser, 'delete_specialty', 'specialty', $id, $spName, 'success');
        respond(['success' => true]);
    }

    /* ---------- MODULES (CREES PAR L'ENSEIGNANT AVEC SON enseignant_id & CLE OPTIONNELLE) ---------- */
    if ($action === 'save_module') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $specialtyId = (int)($data['specialty_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        $hasKeyField = array_key_exists('enrollment_key', $data);
        $enrollmentKey = $hasKeyField ? trim((string)$data['enrollment_key']) : null;
        if ($enrollmentKey !== null) {
            $enrollmentKey = $enrollmentKey === '' ? null : mb_substr($enrollmentKey, 0, 100);
        }

        if ($title === '') {
            respond(['success' => false, 'message' => 'Le titre du module est obligatoire.'], 422);
        }
        $title = mb_substr($title, 0, 190);

        $teacherName = $currentUserName !== '' ? $currentUserName : 'Enseignant';
        $teacherName = mb_substr($teacherName, 0, 190);

        if ($id > 0) {
            assertModuleAccess($pdo, $id, $currentUserId, $currentUserRole);
            try {
                if ($hasKeyField) {
                    $q = $pdo->prepare("UPDATE modules SET title = ?, enrollment_key = ? WHERE id = ?");
                    $q->execute([$title, $enrollmentKey, $id]);
                } else {
                    $q = $pdo->prepare("UPDATE modules SET title = ? WHERE id = ?");
                    $q->execute([$title, $id]);
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    respond(['success' => false, 'message' => 'Ce module existe déjà dans cette spécialité.'], 422);
                }
                throw $e;
            }
            if ($currentUserRole === 'admin') {
                log_admin_activity($pdo, $validSessionUser, 'update_module', 'module', $id, $title, 'success');
            }
            respond(['success' => true, 'id' => $id, 'message' => 'Module modifié.']);
        }

        if ($specialtyId <= 0) {
            respond(['success' => false, 'message' => 'Spécialité invalide.'], 422);
        }
        $chk = $pdo->prepare("SELECT id FROM specialties WHERE id = ?");
        $chk->execute([$specialtyId]);
        if (!$chk->fetch()) {
            respond(['success' => false, 'message' => 'Spécialité introuvable.'], 404);
        }

        try {
            $q = $pdo->prepare(
                "INSERT INTO modules (specialty_id, title, enseignant_id, teacher_id, teacher_name, enrollment_key)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $q->execute([$specialtyId, $title, $currentUserId, $currentUserId, $teacherName, $enrollmentKey]);
            $id = (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(['success' => false, 'message' => 'Vous avez déjà créé un module avec ce titre dans cette spécialité.'], 422);
            }
            throw $e;
        }
        if ($currentUserRole === 'admin') {
            log_admin_activity($pdo, $validSessionUser, 'create_module', 'module', $id, $title, 'success');
        }
        respond(['success' => true, 'id' => $id, 'message' => 'Module créé avec succès.']);
    }

    if ($action === 'delete_module') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_pedagogy');
        $id = (int)($data['id'] ?? 0);
        $mod = assertModuleAccess($pdo, $id, $currentUserId, $currentUserRole);

        deleteCourseFiles($pdo, $uploadDir, 'module_id = ?', [$id]);
        $qs = $pdo->prepare(
            "SELECT s.stored_name
             FROM assignment_submissions s
             JOIN assignments a ON a.id = s.assignment_id
             WHERE a.module_id = ?"
        );
        $qs->execute([$id]);
        foreach ($qs->fetchAll(PDO::FETCH_COLUMN) as $subFile) {
            $subPath = $submissionDir . basename((string)$subFile);
            if (is_file($subPath)) {
                @unlink($subPath);
            }
        }
        $pdo->prepare("DELETE FROM modules WHERE id = ?")->execute([$id]);
        if ($currentUserRole === 'admin') {
            log_admin_activity($pdo, $validSessionUser, 'delete_module', 'module', $id, (string)$mod['title'], 'success');
        }
        respond(['success' => true]);
    }

    /* ---------- INSCRIPTION DES ETUDIANTS AUX MODULES ---------- */
    if ($action === 'enroll_module') {
        requireRoles(['etudiant', 'enseignant', 'admin'], $currentUserId, $currentUserRole);
        $moduleId = (int)($data['module_id'] ?? 0);
        $providedKey = trim((string)($data['enrollment_key'] ?? ''));
        if ($moduleId <= 0) {
            respond(['success' => false, 'message' => 'Module invalide.'], 422);
        }
        $qMod = $pdo->prepare("SELECT id, title, enrollment_key FROM modules WHERE id = ?");
        $qMod->execute([$moduleId]);
        $mod = $qMod->fetch();
        if (!$mod) {
            respond(['success' => false, 'message' => 'Module introuvable.'], 404);
        }

        $requiredKey = $mod['enrollment_key'] !== null ? trim((string)$mod['enrollment_key']) : '';
        if ($requiredKey !== '' && !hash_equals($requiredKey, $providedKey)) {
            respond(['success' => false, 'message' => 'Clé d’inscription incorrecte. Demandez la clé à votre enseignant.'], 422);
        }

        $qIns = $pdo->prepare("INSERT IGNORE INTO module_enrollments (module_id, student_id) VALUES (?, ?)");
        $qIns->execute([$moduleId, $currentUserId]);
        respond(['success' => true, 'module_id' => $moduleId, 'message' => 'Inscription réussie au module « ' . $mod['title'] . ' ».']);
    }

    if ($action === 'unenroll_module') {
        requireRoles(['etudiant', 'enseignant', 'admin'], $currentUserId, $currentUserRole);
        $moduleId = (int)($data['module_id'] ?? 0);
        $qDel = $pdo->prepare("DELETE FROM module_enrollments WHERE module_id = ? AND student_id = ?");
        $qDel->execute([$moduleId, $currentUserId]);
        respond(['success' => true, 'message' => 'Vous avez été désinscrit de ce module.']);
    }

    /* ---------- LISTE DES ETUDIANTS INSCRITS PAR MODULE (ENSEIGNANT PROPRIETAIRE / ADMIN) ---------- */
    if ($action === 'module_students') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $moduleId = (int)($_GET['module_id'] ?? 0);
        assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);
        $q = $pdo->prepare(
            "SELECT u.id, u.nom, u.prenom, u.email, u.matricule_bac, me.enrolled_at
             FROM module_enrollments me
             JOIN users u ON u.id = me.student_id
             WHERE me.module_id = ?
             ORDER BY u.nom, u.prenom"
        );
        $q->execute([$moduleId]);
        respond(['success' => true, 'students' => $q->fetchAll()]);
    }

    if ($action === 'remove_module_student') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $moduleId = (int)($data['module_id'] ?? 0);
        $studentId = (int)($data['student_id'] ?? 0);
        assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);
        $pdo->prepare("DELETE FROM module_enrollments WHERE module_id = ? AND student_id = ?")->execute([$moduleId, $studentId]);
        respond(['success' => true, 'message' => 'Étudiant retiré du module.']);
    }

    /* ---------- COURS (DANS CHAQUE MODULE) ---------- */
    if ($action === 'upload_course') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_courses');
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            respond(['success' => false, 'message' => 'Veuillez sélectionner un fichier valide.'], 422);
        }
        $title = trim((string)($_POST['title'] ?? ''));
        $moduleId = (int)($_POST['module_id'] ?? 0);
        if ($title === '' || $moduleId <= 0) {
            respond(['success' => false, 'message' => 'Titre et module obligatoires.'], 422);
        }

        $mod = assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);
        $specialtyId = (int)$mod['specialty_id'];

        $max = 100 * 1024 * 1024;
        if ($_FILES['file']['size'] > $max) {
            respond(['success' => false, 'message' => 'Fichier trop volumineux (maximum 100 Mo).'], 422);
        }
        $original = (string)$_FILES['file']['name'];
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $allowedMimes = [
            'pdf'  => ['application/pdf', 'application/x-pdf'],
            'doc'  => ['application/msword', 'application/cdfv2', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'ppt'  => ['application/vnd.ms-powerpoint', 'application/cdfv2', 'application/octet-stream'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
            'mp4'  => ['video/mp4', 'application/mp4'],
            'mp3'  => ['audio/mpeg', 'audio/mp3', 'application/octet-stream'],
        ];
        if (!isset($allowedMimes[$ext])) {
            respond(['success' => false, 'message' => 'Format non autorisé. Formats acceptés : PDF, Word, PPT, MP4, MP3.'], 422);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string)($finfo->file($_FILES['file']['tmp_name']) ?: ''));
        if ($mime === '' || !in_array($mime, $allowedMimes[$ext], true)) {
            respond(['success' => false, 'message' => 'Le contenu réel du fichier ne correspond pas à son extension (.' . $ext . ').'], 422);
        }
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
            respond(['success' => false, 'message' => 'Impossible de créer le dossier uploads/cours/.'], 500);
        }
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $stored)) {
            respond(['success' => false, 'message' => 'Échec de l’enregistrement du fichier.'], 500);
        }

        $teacher = $currentUserName !== '' ? $currentUserName : 'Enseignant';

        $q = $pdo->prepare(
            "INSERT INTO courses (specialty_id, module_id, teacher_id, title, original_name, stored_name, mime_type, file_size, is_active, teacher_name)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)"
        );
        $q->execute([
            $specialtyId,
            $moduleId,
            $currentUserId,
            mb_substr($title, 0, 255),
            $original,
            $stored,
            $mime,
            (int)$_FILES['file']['size'],
            mb_substr($teacher, 0, 190),
        ]);
        $courseId = (int)$pdo->lastInsertId();
        if ($currentUserRole === 'admin') {
            log_admin_activity($pdo, $validSessionUser, 'upload_course', 'course', $courseId, $title, 'success');
        }
        respond(['success' => true, 'message' => 'Cours déposé avec succès.', 'id' => $courseId]);
    }

    if ($action === 'courses') {
        requireRoles(['admin', 'enseignant', 'etudiant'], $currentUserId, $currentUserRole);
        if ($currentUserRole === 'admin') {
            requireAdminPerm($pdo, $validSessionUser, 'manage_courses');
        }
        $filterSpec    = (int)($_GET['specialty_id'] ?? 0);
        $filterMod     = (int)($_GET['module_id'] ?? 0);
        $filterTeacher = (int)($_GET['teacher_id'] ?? 0);
        $filterStatus  = trim((string)($_GET['status'] ?? ''));

        $sql = "SELECT
                    c.id,
                    c.specialty_id,
                    c.module_id,
                    COALESCE(c.teacher_id, m.enseignant_id, m.teacher_id) AS teacher_id,
                    c.title,
                    c.original_name,
                    c.stored_name,
                    c.mime_type,
                    c.file_size,
                    COALESCE(c.is_active, 1) AS is_active,
                    c.teacher_name,
                    c.created_at,
                    (c.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS is_new,
                    sp.name AS specialty_name,
                    y.code AS year_code,
                    y.label AS year_label,
                    ts.code AS system_code,
                    ts.label AS system_label,
                    d.name AS department_name,
                    f.name AS faculty_name,
                    m.title AS module_title,
                    m.teacher_name AS module_teacher_name";
        $params = [];
        if ($currentUserId > 0) {
            $sql .= ", IF(cp.id IS NOT NULL, 1, 0) AS completed";
        } else {
            $sql .= ", 0 AS completed";
        }
        $sql .= " FROM courses c
                JOIN modules m ON m.id = c.module_id
                JOIN specialties sp ON sp.id = c.specialty_id
                JOIN academic_years y ON y.id = sp.year_id
                JOIN training_systems ts ON ts.id = y.system_id
                JOIN departments d ON d.id = ts.department_id
                JOIN faculties f ON f.id = d.faculty_id";
        if ($currentUserId > 0) {
            $sql .= " LEFT JOIN course_progress cp ON cp.course_id = c.id AND cp.student_id = ?";
            $params[] = $currentUserId;
        }
        $where = [];
        if ($currentUserRole === 'etudiant' && $currentUserId > 0) {
            $sql .= " JOIN module_enrollments me ON me.module_id = c.module_id AND me.student_id = ?";
            $params[] = $currentUserId;
            $where[] = "COALESCE(c.is_active, 1) = 1";
        } elseif ($currentUserRole === 'enseignant') {
            $where[] = "COALESCE(m.enseignant_id, m.teacher_id) = ?";
            $params[] = $currentUserId;
        }
        if ($filterSpec > 0) {
            $where[] = "c.specialty_id = ?";
            $params[] = $filterSpec;
        }
        if ($filterMod > 0) {
            $where[] = "c.module_id = ?";
            $params[] = $filterMod;
        }
        if ($filterTeacher > 0) {
            $where[] = "COALESCE(c.teacher_id, m.enseignant_id, m.teacher_id) = ?";
            $params[] = $filterTeacher;
        }
        if ($currentUserRole === 'admin') {
            if ($filterStatus === 'active') {
                $where[] = "COALESCE(c.is_active, 1) = 1";
            } elseif ($filterStatus === 'disabled') {
                $where[] = "COALESCE(c.is_active, 1) = 0";
            }
        }
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY c.created_at DESC, c.id DESC";
        $q = $pdo->prepare($sql);
        $q->execute($params);
        respond(['success' => true, 'courses' => $q->fetchAll()]);
    }

    if ($action === 'toggle_course_status') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_courses');
        $id = (int)($data['id'] ?? 0);
        $q = $pdo->prepare(
            "SELECT c.id, c.title, COALESCE(c.is_active, 1) AS is_active, COALESCE(m.enseignant_id, m.teacher_id) AS module_owner_id
             FROM courses c JOIN modules m ON m.id = c.module_id WHERE c.id = ? LIMIT 1"
        );
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            respond(['success' => false, 'message' => 'Cours introuvable.'], 404);
        }
        if ($currentUserRole !== 'admin' && (int)($row['module_owner_id'] ?? 0) !== $currentUserId) {
            respond(['success' => false, 'message' => 'Action non autorisée sur ce cours.'], 403);
        }
        $nextActive = array_key_exists('is_active', $data)
            ? ((int)$data['is_active'] ? 1 : 0)
            : (((int)$row['is_active'] === 1) ? 0 : 1);
        $pdo->prepare("UPDATE courses SET is_active = ? WHERE id = ?")->execute([$nextActive, $id]);
        if ($currentUserRole === 'admin') {
            log_admin_activity(
                $pdo,
                $validSessionUser,
                $nextActive ? 'enable_course' : 'disable_course',
                'course',
                $id,
                (string)$row['title'],
                'success'
            );
        }
        respond([
            'success'   => true,
            'is_active' => $nextActive,
            'message'   => $nextActive ? 'Cours réactivé pour les étudiants.' : 'Cours désactivé (masqué aux étudiants).',
        ]);
    }

    if ($action === 'delete_course') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_courses');
        $id = (int)($data['id'] ?? 0);
        $q = $pdo->prepare(
            "SELECT c.title, c.stored_name, c.teacher_id, COALESCE(m.enseignant_id, m.teacher_id) AS module_owner_id
             FROM courses c
             JOIN modules m ON m.id = c.module_id
             WHERE c.id = ? LIMIT 1"
        );
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            respond(['success' => false, 'message' => 'Cours introuvable.'], 404);
        }
        if ($currentUserRole !== 'admin' && (int)($row['module_owner_id'] ?? 0) !== $currentUserId) {
            respond(['success' => false, 'message' => 'Vous ne pouvez supprimer que les cours de vos propres modules.'], 403);
        }
        $path = $uploadDir . basename((string)$row['stored_name']);
        if (is_file($path)) {
            @unlink($path);
        }
        $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$id]);
        if ($currentUserRole === 'admin') {
            log_admin_activity($pdo, $validSessionUser, 'delete_course', 'course', $id, (string)$row['title'], 'success');
        }
        respond(['success' => true]);
    }

    /* ---------- PROGRESSION ETUDIANT ---------- */
    if ($action === 'toggle_progress') {
        requireRoles(['etudiant', 'enseignant', 'admin'], $currentUserId, $currentUserRole);
        $courseId = (int)($data['course_id'] ?? 0);
        if ($courseId <= 0) {
            respond(['success' => false, 'message' => 'Cours invalide.'], 422);
        }
        $q = $pdo->prepare("SELECT id FROM course_progress WHERE student_id = ? AND course_id = ?");
        $q->execute([$currentUserId, $courseId]);
        if ($q->fetch()) {
            $pdo->prepare("DELETE FROM course_progress WHERE student_id = ? AND course_id = ?")->execute([$currentUserId, $courseId]);
            respond(['success' => true, 'completed' => false]);
        } else {
            $pdo->prepare("INSERT INTO course_progress (student_id, course_id) VALUES (?, ?)")->execute([$currentUserId, $courseId]);
            respond(['success' => true, 'completed' => true]);
        }
    }

    /* ---------- DEVOIRS / TP PAR MODULE ---------- */
    if ($action === 'assignments') {
        requireRoles(['admin', 'enseignant', 'etudiant'], $currentUserId, $currentUserRole);
        $moduleId = (int)($_GET['module_id'] ?? 0);
        if ($moduleId > 0 && $currentUserRole === 'enseignant') {
            assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);
        }
        $sql = "SELECT a.id, a.module_id, a.teacher_id, a.title, COALESCE(a.description,'') AS description,
                       COALESCE(DATE_FORMAT(a.due_date, '%Y-%m-%d'), '') AS due_date,
                       a.teacher_name, a.created_at, m.title AS module_title,
                       (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS submissions_count
                FROM assignments a
                JOIN modules m ON m.id = a.module_id";
        $params = [];
        $where = [];
        if ($moduleId > 0) {
            $where[] = "a.module_id = ?";
            $params[] = $moduleId;
        }
        if ($currentUserRole === 'enseignant') {
            $where[] = "COALESCE(m.enseignant_id, m.teacher_id) = ?";
            $params[] = $currentUserId;
        }
        if ($currentUserRole === 'etudiant' && $currentUserId > 0) {
            $sql .= " JOIN module_enrollments me ON me.module_id = a.module_id AND me.student_id = ?";
            array_unshift($params, $currentUserId);
        }
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY a.created_at DESC, a.id DESC";
        $q = $pdo->prepare($sql);
        $q->execute($params);
        $rows = $q->fetchAll();

        $mySubs = [];
        if ($currentUserId > 0 && $rows) {
            $qs = $pdo->prepare("SELECT assignment_id, id, original_name, note, submitted_at FROM assignment_submissions WHERE student_id = ?");
            $qs->execute([$currentUserId]);
            foreach ($qs->fetchAll() as $sub) {
                $mySubs[(int)$sub['assignment_id']] = $sub;
            }
        }
        foreach ($rows as &$r) {
            $r['submissions_count'] = (int)$r['submissions_count'];
            $r['my_submission'] = $mySubs[(int)$r['id']] ?? null;
        }
        respond(['success' => true, 'assignments' => $rows]);
    }

    if ($action === 'save_assignment') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $moduleId = (int)($data['module_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        $desc = trim((string)($data['description'] ?? ''));
        $due = trim((string)($data['due_date'] ?? ''));
        if ($moduleId <= 0 || $title === '') {
            respond(['success' => false, 'message' => 'Module et titre du devoir obligatoires.'], 422);
        }
        assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);
        $dueSql = ($due !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) ? $due : null;
        $teacher = $currentUserName !== '' ? $currentUserName : 'Enseignant';
        $q = $pdo->prepare("INSERT INTO assignments (module_id, teacher_id, title, description, due_date, teacher_name) VALUES (?, ?, ?, ?, ?, ?)");
        $q->execute([$moduleId, $currentUserId, mb_substr($title, 0, 255), $desc, $dueSql, mb_substr($teacher, 0, 190)]);
        respond(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Devoir / TP publié.']);
    }

    if ($action === 'delete_assignment') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $id = (int)($data['id'] ?? 0);
        $qa = $pdo->prepare(
            "SELECT a.id, COALESCE(m.enseignant_id, m.teacher_id) AS module_owner_id
             FROM assignments a
             JOIN modules m ON m.id = a.module_id
             WHERE a.id = ? LIMIT 1"
        );
        $qa->execute([$id]);
        $aRow = $qa->fetch();
        if (!$aRow) {
            respond(['success' => false, 'message' => 'Devoir introuvable.'], 404);
        }
        if ($currentUserRole !== 'admin' && (int)($aRow['module_owner_id'] ?? 0) !== $currentUserId) {
            respond(['success' => false, 'message' => 'Vous ne pouvez supprimer que les devoirs de vos propres modules.'], 403);
        }
        $qs = $pdo->prepare("SELECT stored_name FROM assignment_submissions WHERE assignment_id = ?");
        $qs->execute([$id]);
        foreach ($qs->fetchAll(PDO::FETCH_COLUMN) as $f) {
            $p = $submissionDir . basename((string)$f);
            if (is_file($p)) @unlink($p);
        }
        $pdo->prepare("DELETE FROM assignments WHERE id = ?")->execute([$id]);
        respond(['success' => true]);
    }

    if ($action === 'submit_assignment') {
        requireRoles(['etudiant', 'enseignant', 'admin'], $currentUserId, $currentUserRole);
        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $note = trim((string)($_POST['note'] ?? ''));
        if ($assignmentId <= 0 || !isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            respond(['success' => false, 'message' => 'Veuillez joindre un fichier valide.'], 422);
        }
        $qa = $pdo->prepare("SELECT id, module_id FROM assignments WHERE id = ?");
        $qa->execute([$assignmentId]);
        $assign = $qa->fetch();
        if (!$assign) {
            respond(['success' => false, 'message' => 'Devoir introuvable.'], 404);
        }
        if ($currentUserRole === 'etudiant') {
            $qe = $pdo->prepare("SELECT 1 FROM module_enrollments WHERE module_id = ? AND student_id = ?");
            $qe->execute([(int)$assign['module_id'], $currentUserId]);
            if (!$qe->fetch()) {
                respond(['success' => false, 'message' => 'Vous devez être inscrit au module pour rendre ce TP.'], 403);
            }
        }
        if ($_FILES['file']['size'] > 50 * 1024 * 1024) {
            respond(['success' => false, 'message' => 'Fichier trop volumineux (max 50 Mo).'], 422);
        }
        $original = (string)$_FILES['file']['name'];
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $allowedSubMimes = [
            'pdf'  => ['application/pdf', 'application/x-pdf'],
            'doc'  => ['application/msword', 'application/cdfv2', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'zip'  => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
            'rar'  => ['application/x-rar-compressed', 'application/vnd.rar', 'application/x-rar', 'application/octet-stream'],
            'ppt'  => ['application/vnd.ms-powerpoint', 'application/cdfv2', 'application/octet-stream'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
            'txt'  => ['text/plain', 'text/csv', 'application/octet-stream'],
        ];
        if (!isset($allowedSubMimes[$ext])) {
            respond(['success' => false, 'message' => 'Format accepté : PDF, Word, ZIP, RAR, PPT, TXT.'], 422);
        }
        $finfoSub = new finfo(FILEINFO_MIME_TYPE);
        $mimeSub = strtolower((string)($finfoSub->file($_FILES['file']['tmp_name']) ?: ''));
        if ($mimeSub === '' || !in_array($mimeSub, $allowedSubMimes[$ext], true)) {
            respond(['success' => false, 'message' => 'Le contenu du fichier ne correspond pas à son extension (.' . $ext . ').'], 422);
        }
        if (!is_dir($submissionDir) && !mkdir($submissionDir, 0775, true)) {
            respond(['success' => false, 'message' => 'Impossible de créer uploads/submissions/.'], 500);
        }

        $old = $pdo->prepare("SELECT stored_name FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?");
        $old->execute([$assignmentId, $currentUserId]);
        if ($oldFile = $old->fetchColumn()) {
            $oldPath = $submissionDir . basename((string)$oldFile);
            if (is_file($oldPath)) @unlink($oldPath);
        }

        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $submissionDir . $stored)) {
            respond(['success' => false, 'message' => 'Erreur lors de l’envoi du fichier.'], 500);
        }

        $qIns = $pdo->prepare(
            "INSERT INTO assignment_submissions (assignment_id, student_id, original_name, stored_name, file_size, note)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               original_name = VALUES(original_name),
               stored_name = VALUES(stored_name),
               file_size = VALUES(file_size),
               note = VALUES(note),
               submitted_at = CURRENT_TIMESTAMP"
        );
        $qIns->execute([$assignmentId, $currentUserId, $original, $stored, (int)$_FILES['file']['size'], $note]);
        respond(['success' => true, 'message' => 'TP remis avec succès !']);
    }

    if ($action === 'assignment_submissions') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $assignmentId = (int)($_GET['assignment_id'] ?? 0);
        $qa = $pdo->prepare(
            "SELECT a.id, COALESCE(m.enseignant_id, m.teacher_id) AS module_owner_id
             FROM assignments a
             JOIN modules m ON m.id = a.module_id
             WHERE a.id = ? LIMIT 1"
        );
        $qa->execute([$assignmentId]);
        $aRow = $qa->fetch();
        if (!$aRow) {
            respond(['success' => false, 'message' => 'Devoir introuvable.'], 404);
        }
        if ($currentUserRole !== 'admin' && (int)($aRow['module_owner_id'] ?? 0) !== $currentUserId) {
            respond(['success' => false, 'message' => 'Accès refusé : ce devoir appartient au module d’un autre enseignant.'], 403);
        }
        $q = $pdo->prepare(
            "SELECT s.id, s.original_name, s.file_size, COALESCE(s.note,'') AS note, s.submitted_at,
                    u.nom, u.prenom, u.matricule_bac, u.email
             FROM assignment_submissions s
             JOIN users u ON u.id = s.student_id
             WHERE s.assignment_id = ?
             ORDER BY s.submitted_at DESC"
        );
        $q->execute([$assignmentId]);
        respond(['success' => true, 'submissions' => $q->fetchAll()]);
    }

    /* ---------- QUIZ / QCM PAR MODULE ---------- */
    if ($action === 'quizzes') {
        requireRoles(['admin', 'enseignant', 'etudiant'], $currentUserId, $currentUserRole);
        $moduleId = (int)($_GET['module_id'] ?? 0);
        if ($moduleId > 0 && $currentUserRole === 'enseignant') {
            assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);
        }
        $sql = "SELECT qz.id, qz.module_id, qz.title, COALESCE(qz.description,'') AS description,
                       COALESCE(qz.duration_minutes, 0) AS duration_minutes,
                       qz.questions_json, qz.created_at, m.title AS module_title,
                       (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = qz.id) AS attempts_count
                FROM quizzes qz
                JOIN modules m ON m.id = qz.module_id";
        $params = [];
        $where = [];
        if ($moduleId > 0) {
            $where[] = "qz.module_id = ?";
            $params[] = $moduleId;
        }
        if ($currentUserRole === 'enseignant') {
            $where[] = "COALESCE(m.enseignant_id, m.teacher_id) = ?";
            $params[] = $currentUserId;
        }
        if ($currentUserRole === 'etudiant' && $currentUserId > 0) {
            $sql .= " JOIN module_enrollments me ON me.module_id = qz.module_id AND me.student_id = ?";
            array_unshift($params, $currentUserId);
        }
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY qz.created_at DESC, qz.id DESC";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();

        $myAtts = [];
        if ($currentUserId > 0 && $rows) {
            $qa = $pdo->prepare("SELECT quiz_id, score, total, completed_at FROM quiz_attempts WHERE student_id = ?");
            $qa->execute([$currentUserId]);
            foreach ($qa->fetchAll() as $a) {
                $myAtts[(int)$a['quiz_id']] = $a;
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $qs = json_decode((string)$r['questions_json'], true);
            if (!is_array($qs)) $qs = [];
            $cleanQs = [];
            foreach ($qs as $item) {
                $qItem = [
                    'question' => (string)($item['question'] ?? ''),
                    'options' => array_values((array)($item['options'] ?? [])),
                ];
                if ($currentUserRole !== 'etudiant' || isset($myAtts[(int)$r['id']])) {
                    $qItem['correct_index'] = (int)($item['correct_index'] ?? 0);
                }
                $cleanQs[] = $qItem;
            }
            $out[] = [
                'id' => (int)$r['id'],
                'module_id' => (int)$r['module_id'],
                'module_title' => $r['module_title'],
                'title' => $r['title'],
                'description' => $r['description'],
                'duration_minutes' => max(0, (int)($r['duration_minutes'] ?? 0)),
                'questions' => $cleanQs,
                'question_count' => count($cleanQs),
                'attempts_count' => (int)$r['attempts_count'],
                'my_attempt' => $myAtts[(int)$r['id']] ?? null,
                'created_at' => $r['created_at'],
            ];
        }
        respond(['success' => true, 'quizzes' => $out]);
    }

    if ($action === 'save_quiz') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $moduleId = (int)($data['module_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        $desc = trim((string)($data['description'] ?? ''));
        $duration = max(0, min(180, (int)($data['duration_minutes'] ?? 0)));
        $questions = $data['questions'] ?? [];

        if ($moduleId <= 0 || $title === '' || !is_array($questions) || count($questions) === 0) {
            respond(['success' => false, 'message' => 'Module, titre et au moins une question sont obligatoires.'], 422);
        }
        assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);

        $sanitized = [];
        foreach ($questions as $qItem) {
            $qt = trim((string)($qItem['question'] ?? ''));
            $opts = array_values(array_filter(array_map(fn($o) => trim((string)$o), (array)($qItem['options'] ?? [])), fn($o) => $o !== ''));
            $cIdx = (int)($qItem['correct_index'] ?? 0);
            if ($qt === '' || count($opts) < 2 || $cIdx < 0 || $cIdx >= count($opts)) {
                respond(['success' => false, 'message' => 'Chaque question doit contenir un texte, au moins 2 choix et une bonne réponse valide.'], 422);
            }
            $sanitized[] = ['question' => $qt, 'options' => $opts, 'correct_index' => $cIdx];
        }

        $q = $pdo->prepare("INSERT INTO quizzes (module_id, teacher_id, title, description, duration_minutes, questions_json) VALUES (?, ?, ?, ?, ?, ?)");
        $q->execute([$moduleId, $currentUserId, mb_substr($title, 0, 255), $desc, $duration, json_encode($sanitized, JSON_UNESCAPED_UNICODE)]);
        respond(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Quiz / QCM créé avec succès.']);
    }

    if ($action === 'delete_quiz') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $id = (int)($data['id'] ?? 0);
        $qq = $pdo->prepare(
            "SELECT qz.id, COALESCE(m.enseignant_id, m.teacher_id) AS module_owner_id
             FROM quizzes qz
             JOIN modules m ON m.id = qz.module_id
             WHERE qz.id = ? LIMIT 1"
        );
        $qq->execute([$id]);
        $qRow = $qq->fetch();
        if (!$qRow) {
            respond(['success' => false, 'message' => 'Quiz introuvable.'], 404);
        }
        if ($currentUserRole !== 'admin' && (int)($qRow['module_owner_id'] ?? 0) !== $currentUserId) {
            respond(['success' => false, 'message' => 'Vous ne pouvez supprimer que les quiz de vos propres modules.'], 403);
        }
        $pdo->prepare("DELETE FROM quizzes WHERE id = ?")->execute([$id]);
        respond(['success' => true]);
    }

    if ($action === 'submit_quiz') {
        requireRoles(['etudiant', 'enseignant', 'admin'], $currentUserId, $currentUserRole);
        $quizId = (int)($data['quiz_id'] ?? 0);
        $answers = $data['answers'] ?? [];
        if ($quizId <= 0 || !is_array($answers)) {
            respond(['success' => false, 'message' => 'Données du quiz invalides.'], 422);
        }
        $q = $pdo->prepare("SELECT id, module_id, questions_json FROM quizzes WHERE id = ?");
        $q->execute([$quizId]);
        $quiz = $q->fetch();
        if (!$quiz) {
            respond(['success' => false, 'message' => 'Quiz introuvable.'], 404);
        }
        $qs = json_decode((string)$quiz['questions_json'], true) ?: [];
        $score = 0;
        $total = count($qs);
        $correctAnswers = [];
        foreach ($qs as $idx => $item) {
            $corr = (int)($item['correct_index'] ?? 0);
            $correctAnswers[] = $corr;
            if (isset($answers[$idx]) && (int)$answers[$idx] === $corr) {
                $score++;
            }
        }
        $qIns = $pdo->prepare(
            "INSERT INTO quiz_attempts (quiz_id, student_id, score, total, answers_json)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               score = VALUES(score), total = VALUES(total), answers_json = VALUES(answers_json), completed_at = CURRENT_TIMESTAMP"
        );
        $qIns->execute([$quizId, $currentUserId, $score, $total, json_encode($answers)]);
        respond([
            'success' => true,
            'score' => $score,
            'total' => $total,
            'correct_answers' => $correctAnswers,
            'message' => "Résultat enregistré : {$score} / {$total}",
        ]);
    }

    if ($action === 'quiz_attempts') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $quizId = (int)($_GET['quiz_id'] ?? 0);
        $qq = $pdo->prepare(
            "SELECT qz.id, COALESCE(m.enseignant_id, m.teacher_id) AS module_owner_id
             FROM quizzes qz
             JOIN modules m ON m.id = qz.module_id
             WHERE qz.id = ? LIMIT 1"
        );
        $qq->execute([$quizId]);
        $qRow = $qq->fetch();
        if (!$qRow) {
            respond(['success' => false, 'message' => 'Quiz introuvable.'], 404);
        }
        if ($currentUserRole !== 'admin' && (int)($qRow['module_owner_id'] ?? 0) !== $currentUserId) {
            respond(['success' => false, 'message' => 'Accès refusé : ce quiz appartient au module d’un autre enseignant.'], 403);
        }
        $q = $pdo->prepare(
            "SELECT qa.score, qa.total, qa.completed_at, u.nom, u.prenom, u.matricule_bac
             FROM quiz_attempts qa
             JOIN users u ON u.id = qa.student_id
             WHERE qa.quiz_id = ?
             ORDER BY qa.completed_at DESC"
        );
        $q->execute([$quizId]);
        respond(['success' => true, 'attempts' => $q->fetchAll()]);
    }

    /* ---------- EVENEMENTS (OPTIONNELLEMENT CIBLES PAR MODULE) ---------- */
    if ($action === 'events') {
        requireRoles(['admin', 'enseignant', 'etudiant'], $currentUserId, $currentUserRole);
        $sql = "SELECT e.id, e.module_id, e.enseignant_id, COALESCE(m.title, '') AS module_title, e.title, e.type,
                       DATE_FORMAT(e.event_date, '%Y-%m-%d') AS `date`,
                       COALESCE(TIME_FORMAT(e.start_time, '%H:%i'), '') AS `start`,
                       COALESCE(TIME_FORMAT(e.end_time, '%H:%i'), '') AS `end`,
                       e.place, COALESCE(e.notes, '') AS notes, e.teacher_name
                FROM events e
                LEFT JOIN modules m ON m.id = e.module_id";
        $params = [];
        if ($currentUserRole === 'etudiant' && $currentUserId > 0) {
            $sql .= " WHERE e.module_id IS NULL OR e.module_id IN (SELECT module_id FROM module_enrollments WHERE student_id = ?)";
            $params[] = $currentUserId;
        } elseif ($currentUserRole === 'enseignant') {
            $sql .= " WHERE e.enseignant_id = ? OR (e.enseignant_id IS NULL AND (e.module_id IS NULL OR COALESCE(m.enseignant_id, m.teacher_id) = ?))";
            $params[] = $currentUserId;
            $params[] = $currentUserId;
        }
        $sql .= " ORDER BY e.event_date, e.start_time";
        $q = $pdo->prepare($sql);
        $q->execute($params);
        respond(['success' => true, 'events' => $q->fetchAll()]);
    }

    if ($action === 'save_event') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $id = (int)($data['id'] ?? 0);
        $moduleId = !empty($data['module_id']) ? (int)$data['module_id'] : null;
        $title = trim((string)($data['title'] ?? ''));
        $type = (string)($data['type'] ?? 'evenement');
        $date = (string)($data['date'] ?? '');
        $start = trim((string)($data['start'] ?? ''));
        $end = trim((string)($data['end'] ?? ''));
        $place = trim((string)($data['place'] ?? ''));
        $notes = trim((string)($data['notes'] ?? ''));
        $teacher = $currentUserName !== '' ? $currentUserName : 'Enseignant';

        if ($title === '') {
            respond(['success' => false, 'message' => 'Le titre est obligatoire.'], 422);
        }
        if (!in_array($type, ['test', 'examen', 'devoir', 'evenement'], true)) {
            respond(['success' => false, 'message' => 'Type invalide.'], 422);
        }
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            respond(['success' => false, 'message' => 'Date invalide.'], 422);
        }
        foreach ([$start, $end] as $t) {
            if ($t !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t)) {
                respond(['success' => false, 'message' => 'Heure invalide.'], 422);
            }
        }
        if ($start !== '' && $end !== '' && $end <= $start) {
            respond(['success' => false, 'message' => "L'heure de fin doit être après l'heure de début."], 422);
        }

        if ($moduleId !== null && $currentUserRole === 'enseignant') {
            assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);
        }

        $title = mb_substr($title, 0, 255);
        $place = mb_substr($place, 0, 190);
        $teacher = mb_substr($teacher !== '' ? $teacher : 'Enseignant', 0, 190);
        $startSql = $start !== '' ? $start . ':00' : null;
        $endSql = $end !== '' ? $end . ':00' : null;

        if ($id > 0) {
            $qe = $pdo->prepare("SELECT id, enseignant_id FROM events WHERE id = ? LIMIT 1");
            $qe->execute([$id]);
            $evRow = $qe->fetch();
            if (!$evRow) {
                respond(['success' => false, 'message' => 'Événement introuvable.'], 404);
            }
            if ($currentUserRole !== 'admin' && (int)($evRow['enseignant_id'] ?? 0) !== $currentUserId) {
                respond(['success' => false, 'message' => 'Vous ne pouvez modifier que vos propres événements.'], 403);
            }
            $q = $pdo->prepare("UPDATE events SET module_id=?, title=?, type=?, event_date=?, start_time=?, end_time=?, place=?, notes=?, teacher_name=? WHERE id=?");
            $q->execute([$moduleId, $title, $type, $date, $startSql, $endSql, $place, $notes, $teacher, $id]);
        } else {
            $q = $pdo->prepare("INSERT INTO events(module_id,enseignant_id,title,type,event_date,start_time,end_time,place,notes,teacher_name) VALUES(?,?,?,?,?,?,?,?,?,?)");
            $q->execute([$moduleId, $currentUserId, $title, $type, $date, $startSql, $endSql, $place, $notes, $teacher]);
            $id = (int)$pdo->lastInsertId();
        }
        respond(['success' => true, 'id' => $id]);
    }

    if ($action === 'delete_event') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        $id = (int)($data['id'] ?? 0);
        $qe = $pdo->prepare("SELECT id, enseignant_id FROM events WHERE id = ? LIMIT 1");
        $qe->execute([$id]);
        $evRow = $qe->fetch();
        if (!$evRow) {
            respond(['success' => false, 'message' => 'Événement introuvable.'], 404);
        }
        if ($currentUserRole !== 'admin' && (int)($evRow['enseignant_id'] ?? 0) !== $currentUserId) {
            respond(['success' => false, 'message' => 'Vous ne pouvez supprimer que vos propres événements.'], 403);
        }
        $pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$id]);
        respond(['success' => true]);
    }

    /* ---------- ANNONCES (OPTIONNELLEMENT CIBLEES PAR MODULE) ---------- */
    if ($action === 'announcements') {
        requireRoles(['admin', 'enseignant', 'etudiant'], $currentUserId, $currentUserRole);
        $audience = (string)($_GET['audience'] ?? '');
        $sql = "SELECT a.id, a.module_id, a.enseignant_id, COALESCE(m.title, '') AS module_title, a.title, a.body, a.audience,
                       a.importance AS imp, a.pinned AS pin, a.author,
                       UNIX_TIMESTAMP(a.created_at) * 1000 AS ts
                FROM announcements a
                LEFT JOIN modules m ON m.id = a.module_id";
        $params = [];
        $where = [];
        if (in_array($audience, ['etudiants', 'enseignants'], true)) {
            $where[] = "a.audience IN (?, 'tous')";
            $params[] = $audience;
        }
        if ($currentUserRole === 'etudiant' && $currentUserId > 0) {
            $where[] = "(a.module_id IS NULL OR a.module_id IN (SELECT module_id FROM module_enrollments WHERE student_id = ?))";
            $params[] = $currentUserId;
        } elseif ($currentUserRole === 'enseignant' && $audience === 'etudiants') {
            $where[] = "(a.enseignant_id = ? OR (a.enseignant_id IS NULL AND LOWER(TRIM(a.author)) = LOWER(TRIM(?))))";
            $params[] = $currentUserId;
            $params[] = $currentUserName;
        }
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY a.pinned DESC, a.created_at DESC, a.id DESC";
        $q = $pdo->prepare($sql);
        $q->execute($params);
        respond(['success' => true, 'announcements' => $q->fetchAll()]);
    }

    if ($action === 'save_announcement') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_announcements');
        $id = (int)($data['id'] ?? 0);
        $moduleId = !empty($data['module_id']) ? (int)$data['module_id'] : null;
        $title = trim((string)($data['title'] ?? ''));
        $body = trim((string)($data['body'] ?? ''));
        $audience = (string)($data['audience'] ?? 'etudiants');
        $imp = (string)($data['imp'] ?? 'Normale');
        $pin = !empty($data['pin']) ? 1 : 0;

        if ($currentUserRole === 'enseignant') {
            $audience = 'etudiants';
            $author = $currentUserName !== '' ? $currentUserName : 'Enseignant';
        } else {
            $authorInput = trim((string)($data['author'] ?? ''));
            $author = $authorInput !== '' ? $authorInput : ($currentUserName !== '' ? $currentUserName : 'Administration');
        }

        if ($title === '' || $body === '') {
            respond(['success' => false, 'message' => 'Le titre et le contenu sont obligatoires.'], 422);
        }
        if (!in_array($audience, ['etudiants', 'enseignants', 'tous'], true)) {
            respond(['success' => false, 'message' => 'Destinataire invalide.'], 422);
        }
        if (!in_array($imp, ['Normale', 'Importante', 'Urgente'], true)) {
            respond(['success' => false, 'message' => 'Importance invalide.'], 422);
        }

        if ($moduleId !== null && $currentUserRole === 'enseignant') {
            assertModuleAccess($pdo, $moduleId, $currentUserId, $currentUserRole);
        }

        $title = mb_substr($title, 0, 255);
        $author = mb_substr($author, 0, 190);

        if ($id > 0) {
            $qa = $pdo->prepare("SELECT id, enseignant_id, author FROM announcements WHERE id = ? LIMIT 1");
            $qa->execute([$id]);
            $aRow = $qa->fetch();
            if (!$aRow) {
                respond(['success' => false, 'message' => 'Annonce introuvable.'], 404);
            }
            if ($currentUserRole !== 'admin' && (int)($aRow['enseignant_id'] ?? 0) !== $currentUserId) {
                respond(['success' => false, 'message' => 'Vous ne pouvez modifier que vos propres annonces.'], 403);
            }
            $q = $pdo->prepare("UPDATE announcements SET module_id=?, title=?, body=?, audience=?, importance=?, pinned=?, author=? WHERE id=?");
            $q->execute([$moduleId, $title, $body, $audience, $imp, $pin, $author, $id]);
        } else {
            $q = $pdo->prepare("INSERT INTO announcements(module_id, enseignant_id, title, body, audience, importance, pinned, author) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $q->execute([$moduleId, $currentUserId, $title, $body, $audience, $imp, $pin, $author]);
            $id = (int)$pdo->lastInsertId();
        }
        if ($currentUserRole === 'admin') {
            log_admin_activity($pdo, $validSessionUser, 'save_announcement', 'announcement', $id, $title, 'success', 'Audience : ' . $audience);
        }
        respond(['success' => true, 'id' => $id, 'message' => 'Annonce publiée avec succès.']);
    }

    if ($action === 'delete_announcement') {
        requireRoles(['admin', 'enseignant'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_announcements');
        $id = (int)($data['id'] ?? 0);
        $qa = $pdo->prepare("SELECT id, title, enseignant_id FROM announcements WHERE id = ? LIMIT 1");
        $qa->execute([$id]);
        $aRow = $qa->fetch();
        if (!$aRow) {
            respond(['success' => false, 'message' => 'Annonce introuvable.'], 404);
        }
        if ($currentUserRole !== 'admin' && (int)($aRow['enseignant_id'] ?? 0) !== $currentUserId) {
            respond(['success' => false, 'message' => 'Vous ne pouvez supprimer que vos propres annonces.'], 403);
        }
        $pdo->prepare("DELETE FROM announcements WHERE id = ?")->execute([$id]);
        if ($currentUserRole === 'admin') {
            log_admin_activity($pdo, $validSessionUser, 'delete_announcement', 'announcement', $id, (string)$aRow['title'], 'success');
        }
        respond(['success' => true]);
    }

    /* ---------- EMPLOIS DU TEMPS PDF (PAR SPECIALITE / ANNEE ET SEMESTRE IMPAIR / PAIR) ---------- */
    if ($action === 'timetables') {
        requireRoles(['admin', 'enseignant', 'etudiant'], $currentUserId, $currentUserRole);
        $facultyId = (int)($_GET['faculty_id'] ?? 0);
        $departmentId = (int)($_GET['department_id'] ?? 0);
        $systemCode = strtoupper(trim((string)($_GET['system_code'] ?? '')));
        $yearId = (int)($_GET['year_id'] ?? 0);
        $specialtyId = (int)($_GET['specialty_id'] ?? 0);
        $semester = strtolower(trim((string)($_GET['semester'] ?? '')));

        $sql = "SELECT t.id, t.specialty_id, t.semester, t.title, t.original_name, t.mime_type, t.file_size,
                       t.created_at, t.updated_at,
                       sp.name AS specialty_name,
                       y.id AS year_id, y.code AS year_code, y.label AS year_label, y.cycle AS year_cycle,
                       ts.id AS system_id, ts.code AS system_code, ts.label AS system_label,
                       d.id AS department_id, d.name AS department_name,
                       f.id AS faculty_id, f.name AS faculty_name,
                       COALESCE(NULLIF(TRIM(CONCAT(u.prenom, ' ', u.nom)), ''), 'Administration') AS uploaded_by_name
                FROM timetables t
                JOIN specialties sp ON sp.id = t.specialty_id
                JOIN academic_years y ON y.id = sp.year_id
                JOIN training_systems ts ON ts.id = y.system_id
                JOIN departments d ON d.id = ts.department_id
                JOIN faculties f ON f.id = d.faculty_id
                LEFT JOIN users u ON u.id = t.uploaded_by";
        $where = [];
        $params = [];
        if ($facultyId > 0) {
            $where[] = "f.id = ?";
            $params[] = $facultyId;
        }
        if ($departmentId > 0) {
            $where[] = "d.id = ?";
            $params[] = $departmentId;
        }
        if (in_array($systemCode, ['LMD', 'ING'], true)) {
            $where[] = "ts.code = ?";
            $params[] = $systemCode;
        }
        if ($yearId > 0) {
            $where[] = "y.id = ?";
            $params[] = $yearId;
        }
        if ($specialtyId > 0) {
            $where[] = "sp.id = ?";
            $params[] = $specialtyId;
        }
        if (in_array($semester, ['impair', 'pair'], true)) {
            $where[] = "t.semester = ?";
            $params[] = $semester;
        }
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY f.name, d.name, FIELD(y.code,'L1','L2','L3','M1','M2','ING1','ING2','ING3','ING4','ING5'), sp.name, FIELD(t.semester,'impair','pair')";
        $q = $pdo->prepare($sql);
        $q->execute($params);
        respond(['success' => true, 'timetables' => $q->fetchAll()]);
    }

    if ($action === 'upload_timetable') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_timetables');
        $specialtyId = (int)($_POST['specialty_id'] ?? 0);
        $semester = strtolower(trim((string)($_POST['semester'] ?? '')));
        $customTitle = trim((string)($_POST['title'] ?? ''));

        if ($specialtyId <= 0 || !in_array($semester, ['impair', 'pair'], true)) {
            respond(['success' => false, 'message' => 'Veuillez choisir une spécialité et un semestre (Impair ou Pair).'], 422);
        }
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            respond(['success' => false, 'message' => 'Veuillez sélectionner un fichier PDF valide.'], 422);
        }
        if ($_FILES['file']['size'] > 30 * 1024 * 1024) {
            respond(['success' => false, 'message' => 'Le fichier PDF dépasse la limite autorisée (30 Mo).'], 422);
        }

        $original = (string)$_FILES['file']['name'];
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            respond(['success' => false, 'message' => 'Seuls les fichiers au format PDF (.pdf) sont acceptés pour les emplois du temps.'], 422);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string)($finfo->file($_FILES['file']['tmp_name']) ?: ''));
        if ($mime === '' || !in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            respond(['success' => false, 'message' => 'Le fichier sélectionné n’est pas un document PDF valide.'], 422);
        }

        $qs = $pdo->prepare(
            "SELECT sp.id, sp.name AS specialty_name, y.code AS year_code
             FROM specialties sp
             JOIN academic_years y ON y.id = sp.year_id
             WHERE sp.id = ? LIMIT 1"
        );
        $qs->execute([$specialtyId]);
        $specRow = $qs->fetch();
        if (!$specRow) {
            respond(['success' => false, 'message' => 'Spécialité introuvable.'], 404);
        }

        if (!is_dir($timetableDir) && !mkdir($timetableDir, 0775, true)) {
            respond(['success' => false, 'message' => 'Impossible de créer le dossier uploads/timetables/.'], 500);
        }

        $semLabel = $semester === 'impair' ? 'Semestre Impair' : 'Semestre Pair';
        $finalTitle = $customTitle !== ''
            ? mb_substr($customTitle, 0, 255)
            : mb_substr("Emploi du temps — {$specRow['year_code']} {$specRow['specialty_name']} ({$semLabel})", 0, 255);

        $oldStmt = $pdo->prepare("SELECT id, stored_name FROM timetables WHERE specialty_id = ? AND semester = ? LIMIT 1");
        $oldStmt->execute([$specialtyId, $semester]);
        $oldRow = $oldStmt->fetch();

        $stored = bin2hex(random_bytes(16)) . '.pdf';
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $timetableDir . $stored)) {
            respond(['success' => false, 'message' => 'Échec de l’enregistrement du fichier PDF.'], 500);
        }

        if ($oldRow) {
            $oldPath = $timetableDir . basename((string)$oldRow['stored_name']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
            $up = $pdo->prepare(
                "UPDATE timetables
                 SET title = ?, original_name = ?, stored_name = ?, mime_type = 'application/pdf', file_size = ?, uploaded_by = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ?"
            );
            $up->execute([$finalTitle, $original, $stored, (int)$_FILES['file']['size'], $currentUserId, (int)$oldRow['id']]);
            $ttId = (int)$oldRow['id'];
            $msg = 'Emploi du temps PDF mis à jour avec succès.';
        } else {
            $ins = $pdo->prepare(
                "INSERT INTO timetables (specialty_id, semester, title, original_name, stored_name, mime_type, file_size, uploaded_by)
                 VALUES (?, ?, ?, ?, ?, 'application/pdf', ?, ?)"
            );
            $ins->execute([$specialtyId, $semester, $finalTitle, $original, $stored, (int)$_FILES['file']['size'], $currentUserId]);
            $ttId = (int)$pdo->lastInsertId();
            $msg = 'Emploi du temps PDF publié avec succès.';
        }

        log_admin_activity($pdo, $validSessionUser, 'upload_timetable', 'timetable', $ttId, $finalTitle, 'success');
        respond(['success' => true, 'id' => $ttId, 'message' => $msg]);
    }

    if ($action === 'delete_timetable') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        requireAdminPerm($pdo, $validSessionUser, 'manage_timetables');
        $id = (int)($data['id'] ?? 0);
        $q = $pdo->prepare("SELECT id, title, stored_name FROM timetables WHERE id = ? LIMIT 1");
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            respond(['success' => false, 'message' => 'Emploi du temps introuvable.'], 404);
        }
        $path = $timetableDir . basename((string)$row['stored_name']);
        if (is_file($path)) {
            @unlink($path);
        }
        $pdo->prepare("DELETE FROM timetables WHERE id = ?")->execute([$id]);
        log_admin_activity($pdo, $validSessionUser, 'delete_timetable', 'timetable', $id, (string)$row['title'], 'success');
        respond(['success' => true, 'message' => 'Emploi du temps supprimé.']);
    }

    /* ---------- STATISTIQUES GLOBALES (ADMIN) ---------- */
    if ($action === 'admin_stats') {
        requireRoles(['admin'], $currentUserId, $currentUserRole);
        $mode = (string)($_GET['mode'] ?? 'summary');
        if ($mode === 'detailed') {
            requireAdminPerm($pdo, $validSessionUser, 'view_stats');
        }

        $stats = [
            'students_total'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'etudiant'")->fetchColumn(),
            'students_approved' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'etudiant' AND status = 'approved'")->fetchColumn(),
            'teachers_total'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'enseignant'")->fetchColumn(),
            'teachers_approved' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'enseignant' AND status = 'approved'")->fetchColumn(),
            'admins_total'      => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
            'super_admins'      => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND admin_level = 'super_admin' AND status = 'approved'")->fetchColumn(),
            'secondary_admins'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND admin_level = 'secondary_admin'")->fetchColumn(),
            'pending_total'     => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn(),
            'rejected_total'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'rejected'")->fetchColumn(),
            'disabled_total'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'disabled'")->fetchColumn(),
            'faculties_total'   => (int)$pdo->query("SELECT COUNT(*) FROM faculties")->fetchColumn(),
            'departments_total' => (int)$pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn(),
            'specialties_total' => (int)$pdo->query("SELECT COUNT(*) FROM specialties")->fetchColumn(),
            'modules_total'     => (int)$pdo->query("SELECT COUNT(*) FROM modules")->fetchColumn(),
            'courses_total'     => (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn(),
            'courses_active'    => (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE COALESCE(is_active, 1) = 1")->fetchColumn(),
            'courses_disabled'  => (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE COALESCE(is_active, 1) = 0")->fetchColumn(),
            'timetables_total'  => (int)$pdo->query("SELECT COUNT(*) FROM timetables")->fetchColumn(),
            'announcements_total' => (int)$pdo->query("SELECT COUNT(*) FROM announcements")->fetchColumn(),
            'enrollments_total' => (int)$pdo->query("SELECT COUNT(*) FROM module_enrollments")->fetchColumn(),
            'assignments_total' => (int)$pdo->query("SELECT COUNT(*) FROM assignments")->fetchColumn(),
            'quizzes_total'     => (int)$pdo->query("SELECT COUNT(*) FROM quizzes")->fetchColumn(),
        ];

        $specialtyBreakdown = [];
        if (has_admin_permission($pdo, $validSessionUser, 'view_stats')) {
            $specialtyBreakdown = $pdo->query(
                "SELECT sp.id, sp.name AS specialty_name, y.code AS year_code, d.name AS department_name,
                        (SELECT COUNT(*) FROM users u WHERE u.specialty_id = sp.id AND u.role = 'etudiant') AS students_count,
                        (SELECT COUNT(*) FROM modules m WHERE m.specialty_id = sp.id) AS modules_count,
                        (SELECT COUNT(*) FROM courses c WHERE c.specialty_id = sp.id) AS courses_count
                 FROM specialties sp
                 JOIN academic_years y ON y.id = sp.year_id
                 JOIN training_systems ts ON ts.id = y.system_id
                 JOIN departments d ON d.id = ts.department_id
                 ORDER BY courses_count DESC, modules_count DESC, sp.name ASC
                 LIMIT 12"
            )->fetchAll();
        }

        $recentLogs = [];
        if (has_admin_permission($pdo, $validSessionUser, 'view_logs')) {
            $recentLogs = $pdo->query(
                "SELECT id, admin_name, admin_level, action, target_type, target_label, result, details, created_at
                 FROM admin_activity_logs ORDER BY id DESC LIMIT 10"
            )->fetchAll();
        }

        respond([
            'success'             => true,
            'stats'               => $stats,
            'specialty_breakdown' => $specialtyBreakdown,
            'recent_logs'         => $recentLogs,
        ]);
    }

    respond(['success' => false, 'message' => 'Action inconnue.'], 404);
} catch (Throwable $e) {
    error_log('api.php: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Erreur serveur interne.'], 500);
}
