-- =====================================================================
-- migration_2026_messagerie.sql
-- Messagerie interne Administrateur <-> Utilisateur (conversations + messages)
-- + statut de connexion (en ligne/hors ligne, dernière IP/navigateur).
-- À exécuter sur votre base existante, APRÈS sql/database.sql et
-- sql/migration_2026_notifications_admin.sql.
--
-- DANS phpMyAdmin : sélectionnez VOTRE base de données, onglet "SQL",
-- collez tout, puis "Exécuter". Version idempotente (peut être relancée
-- sans erreur), compatible MySQL 5.7+ / MariaDB 10.3+.
-- =====================================================================

-- Une conversation regroupe l'échange entre UN utilisateur (non-admin) et
-- l'administration. `admin_id` = administrateur qui a répondu en premier,
-- mais n'importe quel administrateur peut consulter/répondre à n'importe
-- quelle conversation (contrôle d'accès géré côté applicatif).
CREATE TABLE IF NOT EXISTS `conversations` (
  `id_conversation` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user`         INT UNSIGNED NOT NULL COMMENT 'Utilisateur (non-admin) participant',
  `admin_id`        INT UNSIGNED DEFAULT NULL COMMENT 'Administrateur en charge de la conversation',
  `objet`           VARCHAR(150) NOT NULL,
  `statut`          ENUM('ouverte','fermee') NOT NULL DEFAULT 'ouverte',
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_conversation`),
  KEY `idx_conversation_user` (`id_user`),
  KEY `idx_conversation_admin` (`admin_id`),
  KEY `idx_conversation_updated` (`updated_at`),
  CONSTRAINT `fk_conversation_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_conversation_admin` FOREIGN KEY (`admin_id`) REFERENCES `user` (`id_user`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un message individuel au sein d'une conversation, avec pièce jointe
-- optionnelle et suppression logique (deleted_at).
CREATE TABLE IF NOT EXISTS `messages` (
  `id_message`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id`       INT UNSIGNED NOT NULL,
  `sender_id`             INT UNSIGNED NOT NULL,
  `receiver_id`           INT UNSIGNED NOT NULL,
  `contenu`               TEXT NOT NULL,
  `fichier_joint`         VARCHAR(255) DEFAULT NULL COMMENT 'Chemin relatif dans uploads/messages/',
  `fichier_nom_original`  VARCHAR(255) DEFAULT NULL COMMENT 'Nom original du fichier (affichage)',
  `is_read`               TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at`               DATETIME DEFAULT NULL,
  `deleted_at`            DATETIME DEFAULT NULL COMMENT 'Suppression logique',
  PRIMARY KEY (`id_message`),
  KEY `idx_message_conversation` (`conversation_id`, `created_at`),
  KEY `idx_message_receiver` (`receiver_id`, `is_read`),
  KEY `idx_message_sender` (`sender_id`),
  CONSTRAINT `fk_message_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id_conversation`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_message_sender` FOREIGN KEY (`sender_id`) REFERENCES `user` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_message_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `user` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extension de la table `notification` existante (réutilisée telle quelle
-- pour la cloche 🔔, le badge et le sondage AJAX) : on ajoute un lien
-- optionnel vers la conversation concernée, pour que la notification
-- puisse renvoyer directement vers messagerie.php.

-- --- Colonne conversation_id ------------------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND COLUMN_NAME = 'conversation_id');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `notification` ADD COLUMN `conversation_id` INT UNSIGNED DEFAULT NULL COMMENT ''Conversation liée (messagerie)'' AFTER `sender_id`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Index sur conversation_id ------------------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND INDEX_NAME = 'idx_notification_conversation');
SET @sql := IF(@exists = 0,
  'CREATE INDEX `idx_notification_conversation` ON `notification` (`conversation_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Clé étrangère conversation_id -> conversations(id_conversation) ------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND CONSTRAINT_NAME = 'fk_notification_conversation');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `notification` ADD CONSTRAINT `fk_notification_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id_conversation`) ON DELETE CASCADE ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- =====================================================================
-- Statut de connexion (en ligne/hors ligne) : extension de la table `user`.
-- =====================================================================

-- --- Colonne derniere_connexion_ip ---------------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'derniere_connexion_ip');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `user` ADD COLUMN `derniere_connexion_ip` VARCHAR(45) DEFAULT NULL AFTER `derniere_connexion`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Colonne derniere_connexion_navigateur -------------------------------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'derniere_connexion_navigateur');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `user` ADD COLUMN `derniere_connexion_navigateur` VARCHAR(60) DEFAULT NULL AFTER `derniere_connexion_ip`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --- Colonne derniere_activite (heartbeat, pour le badge 🟢/🔴) ----------
SET @exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'derniere_activite');
SET @sql := IF(@exists = 0,
  'ALTER TABLE `user` ADD COLUMN `derniere_activite` DATETIME DEFAULT NULL AFTER `derniere_connexion_navigateur`',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
