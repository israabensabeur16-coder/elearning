-- ============================================================================
-- USTO Learning v2 — Nouvelle base indépendante (ne touche pas à usto_learning)
-- Importez ce fichier dans phpMyAdmin pour créer la base `usto_learning_v2`.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS usto_learning_v2
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE usto_learning_v2;

-- Paramètres de contrôle de capacité (0 = illimité)
CREATE TABLE IF NOT EXISTS platform_limits (
  id TINYINT PRIMARY KEY,
  max_faculties INT NOT NULL DEFAULT 0,
  max_departments_per_faculty INT NOT NULL DEFAULT 0,
  max_specialties_per_year INT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO platform_limits (id, max_faculties, max_departments_per_faculty, max_specialties_per_year)
VALUES (1, 0, 0, 0);

-- 1. Facultés (gérées par l'administrateur)
CREATE TABLE IF NOT EXISTS faculties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Départements dans chaque faculté (gérés par l'administrateur)
CREATE TABLE IF NOT EXISTS departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  name VARCHAR(190) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_dep_faculty (faculty_id, name),
  CONSTRAINT fk_dep_faculty FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Systèmes de formation dans chaque département (LMD ou Ingénieur)
CREATE TABLE IF NOT EXISTS training_systems (
  id INT AUTO_INCREMENT PRIMARY KEY,
  department_id INT NOT NULL,
  code ENUM('LMD','ING') NOT NULL,
  label VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sys_dep (department_id, code),
  CONSTRAINT fk_sys_dep FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Années académiques par système
-- LMD : Licence (L1, L2, L3) + Master (M1, M2)
-- Ingénieur : ING1, ING2, ING3, ING4, ING5
CREATE TABLE IF NOT EXISTS academic_years (
  id INT AUTO_INCREMENT PRIMARY KEY,
  system_id INT NOT NULL,
  cycle ENUM('Licence','Master','Ingénieur') NOT NULL,
  code ENUM('L1','L2','L3','M1','M2','ING1','ING2','ING3','ING4','ING5') NOT NULL,
  label VARCHAR(80) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_year_system (system_id, code),
  CONSTRAINT fk_years_system FOREIGN KEY (system_id) REFERENCES training_systems(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Spécialités propres à chaque année (gérées par l'administrateur)
CREATE TABLE IF NOT EXISTS specialties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year_id INT NOT NULL,
  name VARCHAR(190) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_spec_year (year_id, name),
  CONSTRAINT fk_spec_year FOREIGN KEY (year_id) REFERENCES academic_years(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Utilisateurs (admin deux niveaux, enseignants, étudiants)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  date_naissance DATE NULL,
  lieu_naissance VARCHAR(150) NULL,
  email VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('etudiant','enseignant','admin') NOT NULL,
  admin_level ENUM('super_admin','secondary_admin') NULL DEFAULT NULL,
  username VARCHAR(100) NULL,
  matricule_bac VARCHAR(100) NULL,
  matricule_enseignant VARCHAR(100) NULL,
  specialty_id INT NULL,
  status ENUM('pending','approved','rejected','disabled') NOT NULL DEFAULT 'pending',
  rejection_reason TEXT NULL,
  session_version INT NOT NULL DEFAULT 1,
  password_updated_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  validated_at DATETIME NULL,
  decided_by INT NULL,
  decided_at DATETIME NULL,
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_matricule_bac (matricule_bac),
  UNIQUE KEY uq_users_matricule_enseignant (matricule_enseignant),
  KEY idx_users_status (status),
  KEY idx_users_role (role),
  KEY idx_users_admin_level (admin_level),
  CONSTRAINT fk_users_specialty FOREIGN KEY (specialty_id) REFERENCES specialties(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6b. Permissions granulaires des administrateurs secondaires
CREATE TABLE IF NOT EXISTS admin_permissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  permission_key VARCHAR(64) NOT NULL,
  granted_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_perm (user_id, permission_key),
  KEY idx_admin_perm_key (permission_key),
  CONSTRAINT fk_perm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_perm_granter FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6c. Journal des activités administratives (insertion uniquement)
CREATE TABLE IF NOT EXISTS admin_activity_logs (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6d. Tentatives de connexion (protection anti-force brute)
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role VARCHAR(32) NOT NULL,
  identifier VARCHAR(190) NOT NULL,
  ip_address VARCHAR(64) NOT NULL,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_login_attempt (role, identifier, ip_address),
  KEY idx_login_locked (locked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Modules dans chaque spécialité (associés à l'enseignant créateur via enseignant_id)
CREATE TABLE IF NOT EXISTS modules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  specialty_id INT NOT NULL,
  title VARCHAR(190) NOT NULL,
  enseignant_id INT NULL,
  teacher_id INT NULL,
  teacher_name VARCHAR(190) NOT NULL DEFAULT 'Enseignant',
  enrollment_key VARCHAR(100) NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_module_spec_teacher (specialty_id, title, enseignant_id),
  KEY idx_modules_enseignant (enseignant_id),
  CONSTRAINT fk_modules_specialty FOREIGN KEY (specialty_id) REFERENCES specialties(id) ON DELETE CASCADE,
  CONSTRAINT fk_modules_enseignant FOREIGN KEY (enseignant_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_modules_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7b. Inscriptions des étudiants aux modules
CREATE TABLE IF NOT EXISTS module_enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  module_id INT NOT NULL,
  student_id INT NOT NULL,
  enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_enrollment (module_id, student_id),
  CONSTRAINT fk_enroll_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
  CONSTRAINT fk_enroll_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Cours dans chaque module (créés par l'enseignant)
CREATE TABLE IF NOT EXISTS courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  specialty_id INT NOT NULL,
  module_id INT NOT NULL,
  teacher_id INT NULL,
  title VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(150) NOT NULL,
  file_size BIGINT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  teacher_name VARCHAR(190) NOT NULL DEFAULT 'Enseignant',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_courses_specialty FOREIGN KEY (specialty_id) REFERENCES specialties(id) ON DELETE CASCADE,
  CONSTRAINT fk_courses_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
  CONSTRAINT fk_courses_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. Suivi de progression étudiant par cours
CREATE TABLE IF NOT EXISTS course_progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  course_id INT NOT NULL,
  completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_progress (student_id, course_id),
  CONSTRAINT fk_prog_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_prog_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Devoirs / TP par module
CREATE TABLE IF NOT EXISTS assignments (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Remises de TP par les étudiants
CREATE TABLE IF NOT EXISTS assignment_submissions (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Quiz / QCM par module
CREATE TABLE IF NOT EXISTS quizzes (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Tentatives / notes aux Quiz
CREATE TABLE IF NOT EXISTS quiz_attempts (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Événements du calendrier (optionnellement liés à un module et à l'enseignant créateur)
CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  module_id INT NULL DEFAULT NULL,
  enseignant_id INT NULL DEFAULT NULL,
  title VARCHAR(255) NOT NULL,
  type ENUM('test','examen','devoir','evenement') NOT NULL DEFAULT 'evenement',
  event_date DATE NOT NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  place VARCHAR(190) NOT NULL DEFAULT '',
  notes TEXT NULL,
  teacher_name VARCHAR(190) NOT NULL DEFAULT 'Enseignant',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_events_enseignant (enseignant_id),
  CONSTRAINT fk_events_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL,
  CONSTRAINT fk_events_enseignant FOREIGN KEY (enseignant_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 15. Annonces (optionnellement liées à un module et à l'auteur)
CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  module_id INT NULL DEFAULT NULL,
  enseignant_id INT NULL DEFAULT NULL,
  title VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  audience ENUM('etudiants','enseignants','tous') NOT NULL DEFAULT 'etudiants',
  importance ENUM('Normale','Importante','Urgente') NOT NULL DEFAULT 'Normale',
  pinned TINYINT(1) NOT NULL DEFAULT 0,
  author VARCHAR(190) NOT NULL DEFAULT 'Administration',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ann_enseignant (enseignant_id),
  CONSTRAINT fk_ann_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL,
  CONSTRAINT fk_ann_enseignant FOREIGN KEY (enseignant_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 16. Emplois du temps (PDF par année / spécialité et semestre impair ou pair)
CREATE TABLE IF NOT EXISTS timetables (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Données d'exemple pour démarrer immédiatement (faculté, département, systèmes)
-- ============================================================================
INSERT IGNORE INTO faculties (id, name, description) VALUES
(1, 'Faculté des Mathématiques et Informatique', 'Formation en informatique, mathématiques et sciences des données');

INSERT IGNORE INTO departments (id, faculty_id, name, description) VALUES
(1, 1, 'Département d’Informatique', 'Systèmes LMD et Ingénieur en informatique');

INSERT IGNORE INTO training_systems (id, department_id, code, label) VALUES
(1, 1, 'LMD', 'Système LMD'),
(2, 1, 'ING', 'Système Ingénieur');

INSERT IGNORE INTO academic_years (id, system_id, cycle, code, label) VALUES
(1, 1, 'Licence', 'L1', '1ère année Licence (L1)'),
(2, 1, 'Licence', 'L2', '2ème année Licence (L2)'),
(3, 1, 'Licence', 'L3', '3ème année Licence (L3)'),
(4, 1, 'Master', 'M1', '1ère année Master (M1)'),
(5, 1, 'Master', 'M2', '2ème année Master (M2)'),
(6, 2, 'Ingénieur', 'ING1', '1ère année ingénieur (ING1)'),
(7, 2, 'Ingénieur', 'ING2', '2ème année ingénieur (ING2)'),
(8, 2, 'Ingénieur', 'ING3', '3ème année ingénieur (ING3)'),
(9, 2, 'Ingénieur', 'ING4', '4ème année ingénieur (ING4)'),
(10, 2, 'Ingénieur', 'ING5', '5ème année ingénieur (ING5)');

INSERT IGNORE INTO specialties (id, year_id, name, description) VALUES
(1, 1, 'Tronc Commun Informatique', 'Première année Licence Informatique'),
(2, 3, 'Systèmes d’Information (SI)', 'Licence 3 Informatique - SI'),
(3, 4, 'Intelligence Artificielle (IA)', 'Master 1 IA'),
(4, 5, 'Réseaux et Systèmes Distribués (RSID)', 'Master 2 RSID'),
(5, 6, 'Tronc Commun Ingénieur Informatique', '1ère année Ingénieur');
