-- ============================================================================
-- USTO Learning v2 -> v3 Audit & Security Migration (Idempotent)
-- ============================================================================
-- 1) SAUVEGARDE PRÉALABLE OBLIGATOIRE (Windows XAMPP Shell) :
--    C:\xampp\mysql\bin\mysqldump.exe -u root --routines --triggers usto_learning_v2 > C:\xampp\backup_usto_learning_v2.sql
--
-- 2) EXÉCUTION DE LA MIGRATION :
--    Importez ce fichier dans phpMyAdmin sur la base `usto_learning_v2`
--    ou via CLI : C:\xampp\mysql\bin\mysql.exe -u root usto_learning_v2 < migration_audit_v3.sql
-- ============================================================================

USE usto_learning_v2;

-- A. Colonnes administrateur deux niveaux et traçabilité de validation sur `users`
SET @col_admin_level := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'admin_level'
);
SET @sql_admin_level := IF(@col_admin_level = 0,
  "ALTER TABLE users ADD COLUMN admin_level ENUM('super_admin','secondary_admin') NULL DEFAULT NULL AFTER role",
  "SELECT 'admin_level already exists' AS info"
);
PREPARE stmt FROM @sql_admin_level; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_decided_by := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'decided_by'
);
SET @sql_decided_by := IF(@col_decided_by = 0,
  "ALTER TABLE users ADD COLUMN decided_by INT NULL AFTER validated_at",
  "SELECT 'decided_by already exists' AS info"
);
PREPARE stmt FROM @sql_decided_by; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_decided_at := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'decided_at'
);
SET @sql_decided_at := IF(@col_decided_at = 0,
  "ALTER TABLE users ADD COLUMN decided_at DATETIME NULL AFTER decided_by",
  "SELECT 'decided_at already exists' AS info"
);
PREPARE stmt FROM @sql_decided_at; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Promouvoir les administrateurs existants sans niveau défini en Super Administrateur pour éviter tout verrouillage
UPDATE users
SET admin_level = 'super_admin'
WHERE role = 'admin' AND admin_level IS NULL;

-- Synchroniser decided_at avec validated_at pour les demandes déjà validées
UPDATE users
SET decided_at = validated_at
WHERE decided_at IS NULL AND validated_at IS NOT NULL;

-- B. Statut d'activation des cours (`courses.is_active`)
SET @col_course_active := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'is_active'
);
SET @sql_course_active := IF(@col_course_active = 0,
  "ALTER TABLE courses ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER file_size",
  "SELECT 'courses.is_active already exists' AS info"
);
PREPARE stmt FROM @sql_course_active; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- C. Table des permissions des administrateurs secondaires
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

-- D. Journal des activités administratives (lecture seule applicative)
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

-- E. Protection anti-force brute sur la connexion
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

-- ============================================================================
-- 3) VÉRIFICATIONS POST-MIGRATION :
-- ============================================================================
SHOW COLUMNS FROM users;
SHOW COLUMNS FROM courses;
SELECT id, nom, prenom, email, role, admin_level, status FROM users WHERE role = 'admin';
SELECT COUNT(*) AS total_permissions FROM admin_permissions;
SELECT COUNT(*) AS total_logs FROM admin_activity_logs;
