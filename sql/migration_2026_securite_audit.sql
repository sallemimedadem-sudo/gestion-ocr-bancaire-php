-- =====================================================================
-- Migration — Sécurité des comptes, mot de passe oublié, audit enrichi
-- À exécuter sur votre base existante (celle utilisée par
-- config/database.php, ex : "gestion_bancaire_ocr").
--
-- DANS phpMyAdmin : sélectionnez d'abord VOTRE base de données dans le
-- panneau de gauche, puis onglet "SQL", collez tout, et cliquez sur
-- "Exécuter".
--
-- Version IDEMPOTENTE (peut être relancée sans erreur) qui n'utilise
-- PAS de DELIMITER ni de procédures stockées, pour éviter les erreurs
-- "#2006 - MySQL server has gone away" que provoque parfois le bloc
-- DELIMITER $$ ... $$ dans la boîte SQL de phpMyAdmin. À la place, on
-- construit chaque ALTER TABLE dynamiquement avec PREPARE/EXECUTE,
-- déclenché uniquement si la colonne/l'index n'existe pas encore.
-- Compatible MySQL 5.7+ / MariaDB 10.3+.
-- =====================================================================

-- Compte utilisateur : mot de passe temporaire + réinitialisation + anti brute-force

SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'doit_changer_mdp');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `user` ADD COLUMN `doit_changer_mdp` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''Force le changement de mot de passe a la prochaine connexion'' AFTER `mot_de_passe`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'reset_token');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `user` ADD COLUMN `reset_token` VARCHAR(64) DEFAULT NULL COMMENT ''Jeton de reinitialisation (hache sha256)'' AFTER `doit_changer_mdp`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'reset_token_expire');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `user` ADD COLUMN `reset_token_expire` DATETIME DEFAULT NULL COMMENT ''Expiration du jeton de reinitialisation'' AFTER `reset_token`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'echecs_connexion');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `user` ADD COLUMN `echecs_connexion` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT ''Compteur de tentatives de connexion echouees consecutives'' AFTER `reset_token_expire`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'bloque_jusqu_a');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `user` ADD COLUMN `bloque_jusqu_a` DATETIME DEFAULT NULL COMMENT ''Compte verrouille temporairement jusqu a cette date (anti brute-force)'' AFTER `echecs_connexion`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Journal d'audit : IP + type d'utilisateur (demandé dans le cahier des charges)

SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND COLUMN_NAME = 'adresse_ip');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `audit_log` ADD COLUMN `adresse_ip` VARCHAR(45) DEFAULT NULL AFTER `date_action`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND COLUMN_NAME = 'type_utilisateur');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `audit_log` ADD COLUMN `type_utilisateur` VARCHAR(20) DEFAULT NULL AFTER `adresse_ip`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND INDEX_NAME = 'idx_user_reset_token');
SET @sql := IF(@exists = 0,
  'CREATE INDEX `idx_user_reset_token` ON `user` (`reset_token`)',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
