-- ============================================================================
-- USTO Learning — Utilisateur MySQL à privilèges réduits (Moindre Privilège)
-- À exécuter dans phpMyAdmin (onglet SQL) en tant que root avant la mise en production.
-- Remplacez 'Votre_MotDePasse_Fort_ICI' par un mot de passe robuste puis mettez
-- à jour DB_USER = 'usto_app' et DB_PASS dans api/config.php.
-- ============================================================================

CREATE USER IF NOT EXISTS 'usto_app'@'localhost'
  IDENTIFIED BY 'ChangezMoi_MotDePasse_USTO_2026!';

-- Accorder uniquement les opérations applicatives nécessaires (pas de DROP/CREATE/GRANT/SUPER)
GRANT SELECT, INSERT, UPDATE, DELETE
  ON usto_learning_v2.*
  TO 'usto_app'@'localhost';

-- Facultatif pour les vérifications de colonnes au démarrage dans ensure_security_schema() :
-- GRANT ALTER, INDEX ON usto_learning_v2.* TO 'usto_app'@'localhost';
-- (Recommandé en production : exécuter migration_audit_v3.sql manuellement et ne garder que SELECT, INSERT, UPDATE, DELETE.)

FLUSH PRIVILEGES;

-- Vérification des droits accordés :
SHOW GRANTS FOR 'usto_app'@'localhost';
