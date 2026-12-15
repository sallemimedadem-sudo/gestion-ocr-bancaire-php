-- =====================================================================
-- Migration — Notifications envoyées par l'Administrateur aux utilisateurs
-- À exécuter sur votre base existante (celle utilisée par
-- config/database.php), APRÈS migration_2026_securite_audit.sql.
--
-- DANS phpMyAdmin : sélectionnez VOTRE base de données dans le panneau
-- de gauche, onglet "SQL", collez tout, puis "Exécuter".
--
-- Version IDEMPOTENTE (peut être relancée sans erreur) qui n'utilise
-- PAS de DELIMITER ni de procédures stockées, pour éviter les erreurs
-- "#2006 - MySQL server has gone away" que provoque parfois le bloc
-- DELIMITER $$ ... $$ dans la boîte SQL de phpMyAdmin. À la place, on
-- construit chaque ALTER TABLE dynamiquement avec PREPARE/EXECUTE,
-- déclenché uniquement si la colonne/l'index n'existe pas encore.
-- Compatible MySQL 5.7+ / MariaDB 10.3+.
-- =====================================================================

-- La table `notification` existante (alertes système : import, OCR, analyse...)
-- est étendue pour porter aussi les messages envoyés manuellement par un
-- Administrateur à un utilisateur, afin de réutiliser telle quelle toute
-- l'interface déjà en place (cloche, badge, page Notifications).

-- --- Colonne sender_id ------------------------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND COLUMN_NAME = 'sender_id');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `notification` ADD COLUMN `sender_id` INT UNSIGNED DEFAULT NULL COMMENT ''Administrateur émetteur (NULL = notification système)'' AFTER `id_user`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Colonne priorite ---------------------------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND COLUMN_NAME = 'priorite');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `notification` ADD COLUMN `priorite` ENUM(''normale'',''importante'') NOT NULL DEFAULT ''normale'' AFTER `type`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Colonne read_at -----------------------------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND COLUMN_NAME = 'read_at');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `notification` ADD COLUMN `read_at` DATETIME DEFAULT NULL AFTER `date_notification`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Colonne is_deleted ---------------------------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND COLUMN_NAME = 'is_deleted');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `notification` ADD COLUMN `is_deleted` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''Suppression logique côté destinataire'' AFTER `read_at`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Index sur sender_id ---------------------------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND INDEX_NAME = 'idx_notification_sender');
SET @sql := IF(@exists = 0,
  'CREATE INDEX `idx_notification_sender` ON `notification` (`sender_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Clé étrangère sender_id -> user(id_user) ------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND CONSTRAINT_NAME = 'fk_notification_sender');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `notification` ADD CONSTRAINT `fk_notification_sender` FOREIGN KEY (`sender_id`) REFERENCES `user` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
