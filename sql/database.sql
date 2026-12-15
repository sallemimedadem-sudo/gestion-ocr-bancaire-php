-- =====================================================================
-- GestionOCR — Base de données MySQL complète
-- Gestion bancaire avec reconnaissance OCR de relevés de compte + Chatbot IA
-- Compatible MySQL 5.7+ / MariaDB 10.3+ (phpMyAdmin, XAMPP/WAMP/Laragon)
--
-- COMMENT L'IMPORTER DANS phpMyAdmin :
-- 1) Ouvrez phpMyAdmin
-- 2) Cliquez sur l'onglet "SQL" (pas besoin de créer la base avant,
--    ce script la crée lui-même avec CREATE DATABASE IF NOT EXISTS)
-- 3) Collez tout le contenu de ce fichier, ou utilisez l'onglet
--    "Importer" en sélectionnant directement ce fichier .sql
-- 4) Cliquez sur "Exécuter"
--
-- Les 3 comptes de démonstration sont déjà prêts avec le mot de passe :
--    password
-- (plus besoin de passer par install.php)
-- =====================================================================

-- On supprime toute la base si elle existe déjà, pour repartir d'une base
-- 100% propre. C'est plus fiable qu'un DROP TABLE table par table, qui peut
-- échouer (#1451) si d'anciennes tables (d'une autre version du projet)
-- référencent encore `user` par une clé étrangère.
DROP DATABASE IF EXISTS `gestion_bancaire_ocr`;

CREATE DATABASE `gestion_bancaire_ocr`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `gestion_bancaire_ocr`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
CREATE TABLE `role` (
  `id_role`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom_role`    VARCHAR(50)  NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_role`),
  UNIQUE KEY `uq_role_nom` (`nom_role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
CREATE TABLE `user` (
  `id_user`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom`                VARCHAR(100) NOT NULL,
  `prenom`             VARCHAR(100) NOT NULL,
  `email`              VARCHAR(190) NOT NULL,
  `mot_de_passe`       VARCHAR(255) NOT NULL COMMENT 'Hash password_hash()',
  `doit_changer_mdp`   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Force le changement de mot de passe a la prochaine connexion',
  `reset_token`        VARCHAR(64) DEFAULT NULL COMMENT 'Jeton de reinitialisation (hache sha256)',
  `reset_token_expire` DATETIME DEFAULT NULL COMMENT 'Expiration du jeton de reinitialisation',
  `echecs_connexion`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Compteur de tentatives de connexion echouees consecutives',
  `bloque_jusqu_a`     DATETIME DEFAULT NULL COMMENT 'Compte verrouille temporairement jusqu a cette date (anti brute-force)',
  `telephone`          VARCHAR(30)  DEFAULT NULL,
  `adresse`            VARCHAR(255) DEFAULT NULL,
  `statut`             ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
  `id_role`            INT UNSIGNED NOT NULL,
  `photo_profil`       MEDIUMTEXT DEFAULT NULL COMMENT 'Data URL de la photo (base64)',
  `date_inscription`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `derniere_connexion` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `fk_user_role` (`id_role`),
  KEY `idx_user_reset_token` (`reset_token`),
  CONSTRAINT `fk_user_role` FOREIGN KEY (`id_role`) REFERENCES `role` (`id_role`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
CREATE TABLE `releve_compte_ocr` (
  `id_relev`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom_fichier`       VARCHAR(255) NOT NULL,
  `type_fichier`      VARCHAR(10)  NOT NULL DEFAULT 'PDF',
  `numero_releve`     VARCHAR(60)  DEFAULT NULL,
  `banque`            VARCHAR(100) DEFAULT NULL,
  `agence`            VARCHAR(100) DEFAULT NULL,
  `titulaire_compte`  VARCHAR(150) DEFAULT NULL,
  `numero_compte`     VARCHAR(60)  DEFAULT NULL,
  `rib_iban`          VARCHAR(60)  DEFAULT NULL,
  `devise`            VARCHAR(10)  NOT NULL DEFAULT 'TND',
  `date_debut`        DATE DEFAULT NULL,
  `date_fin`          DATE DEFAULT NULL,
  `date_edition`      DATE DEFAULT NULL,
  `solde_initial`     DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `total_debit`       DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `total_credit`      DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `solde_final`       DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `texte_ocr`         MEDIUMTEXT DEFAULT NULL,
  `confiance_ocr`     DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `statut`            ENUM('importe','traite','valide','rejete') NOT NULL DEFAULT 'importe',
  `taille_octets`     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `contenu_fichier`   LONGTEXT DEFAULT NULL COMMENT 'Data URL du fichier (aperçu, option)',
  `id_user`           INT UNSIGNED NOT NULL,
  `date_creation`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_relev`),
  KEY `fk_relev_user` (`id_user`),
  KEY `idx_relev_statut` (`statut`),
  KEY `idx_relev_banque` (`banque`),
  KEY `idx_relev_date_creation` (`date_creation`),
  CONSTRAINT `fk_relev_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
CREATE TABLE `mouvement_releve_ocr` (
  `id_mouvement`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_relev`              INT UNSIGNED NOT NULL,
  `numero_ligne`          INT UNSIGNED NOT NULL DEFAULT 1,
  `date_operation`        DATE DEFAULT NULL,
  `date_valeur`           DATE DEFAULT NULL,
  `reference_operation`   VARCHAR(80)  DEFAULT NULL,
  `libelle_operation`     VARCHAR(255) DEFAULT NULL,
  `mode_paiement`         VARCHAR(50)  DEFAULT NULL,
  `montant_debit`         DECIMAL(14,3) DEFAULT NULL,
  `montant_credit`        DECIMAL(14,3) DEFAULT NULL,
  `solde_apres_operation` DECIMAL(14,3) DEFAULT NULL,
  `categorie_comptable`   VARCHAR(60) NOT NULL DEFAULT 'Divers',
  `observation`           VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_mouvement`),
  KEY `fk_mouvement_relev` (`id_relev`),
  KEY `idx_mouvement_date` (`date_operation`),
  CONSTRAINT `fk_mouvement_relev` FOREIGN KEY (`id_relev`) REFERENCES `releve_compte_ocr` (`id_relev`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
CREATE TABLE `notification` (
  `id_notification`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user`          INT UNSIGNED NOT NULL COMMENT 'Destinataire',
  `sender_id`        INT UNSIGNED DEFAULT NULL COMMENT 'Administrateur émetteur (NULL = notification système)',
  `titre`            VARCHAR(150) NOT NULL,
  `message`          VARCHAR(500) NOT NULL,
  `type`             VARCHAR(30)  NOT NULL DEFAULT 'import',
  `priorite`         ENUM('normale','importante') NOT NULL DEFAULT 'normale',
  `etat`             ENUM('lue','non_lue') NOT NULL DEFAULT 'non_lue',
  `date_notification` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at`          DATETIME DEFAULT NULL,
  `is_deleted`       TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Suppression logique côté destinataire',
  PRIMARY KEY (`id_notification`),
  KEY `fk_notification_user` (`id_user`),
  KEY `idx_notification_sender` (`sender_id`),
  KEY `idx_notification_etat` (`etat`),
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notification_sender` FOREIGN KEY (`sender_id`) REFERENCES `user` (`id_user`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
CREATE TABLE `audit_log` (
  `id_log`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user`          INT UNSIGNED DEFAULT NULL,
  `action`           VARCHAR(30)  NOT NULL,
  `description`      VARCHAR(255) DEFAULT NULL,
  `date_action`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `adresse_ip`       VARCHAR(45) DEFAULT NULL,
  `type_utilisateur` VARCHAR(20) DEFAULT NULL,
  PRIMARY KEY (`id_log`),
  KEY `fk_log_user` (`id_user`),
  KEY `idx_log_date` (`date_action`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
CREATE TABLE `message_contact` (
  `id_message`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom`         VARCHAR(150) NOT NULL,
  `email`       VARCHAR(190) NOT NULL,
  `sujet`       VARCHAR(200) DEFAULT NULL,
  `message`     TEXT NOT NULL,
  `date_envoi`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_message`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table du chatbot IA (auparavant dans sql/chatbot.sql, fusionnée ici)
CREATE TABLE `chat_message` (
  `id_message`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user`      INT UNSIGNED NOT NULL,
  `role`         ENUM('user','assistant') NOT NULL,
  `contenu`      TEXT NOT NULL,
  `date_message` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_message`),
  KEY `idx_chat_user_date` (`id_user`, `date_message`),
  CONSTRAINT `fk_chat_message_user`
    FOREIGN KEY (`id_user`) REFERENCES `user`(`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- Données de démonstration
-- =====================================================================

INSERT INTO `role` (`id_role`, `nom_role`, `description`) VALUES
(1, 'Administrateur', 'Accès complet'),
(2, 'Utilisateur', 'Gestion de ses relevés'),
(3, 'Client', 'Accès simplifié à ses relevés');

-- Mot de passe démo pour les 3 comptes ci-dessous : "password"
-- Le hash est déjà valide (format bcrypt reconnu par password_verify()),
-- donc plus besoin d'ouvrir install.php après cet import.
INSERT INTO `user` (`id_user`, `nom`, `prenom`, `email`, `mot_de_passe`, `telephone`, `adresse`, `statut`, `id_role`, `photo_profil`, `date_inscription`, `derniere_connexion`) VALUES
(1, 'Admin', 'Super', 'admin@ocr.com', '$2b$10$OsnM7lk8QcEEjhayrVa78eK0vNyvbzm/R5Lddvh9TNSRU1auHy5uW', '20000000', 'Sfax, Tunisie', 'actif', 1, NULL, NOW(), NULL),
(2, 'Ben Ali', 'Sami', 'user1@ocr.com', '$2b$10$OsnM7lk8QcEEjhayrVa78eK0vNyvbzm/R5Lddvh9TNSRU1auHy5uW', '21111111', 'Sfax, Tunisie', 'actif', 2, NULL, NOW(), NULL),
(3, 'Trabelsi', 'Amira', 'user2@ocr.com', '$2b$10$OsnM7lk8QcEEjhayrVa78eK0vNyvbzm/R5Lddvh9TNSRU1auHy5uW', '22222222', 'Monastir, Tunisie', 'actif', 2, NULL, NOW(), NULL);

INSERT INTO `releve_compte_ocr`
(`id_relev`, `nom_fichier`, `type_fichier`, `numero_releve`, `banque`, `agence`, `titulaire_compte`, `numero_compte`, `rib_iban`, `devise`, `date_debut`, `date_fin`, `date_edition`, `solde_initial`, `total_debit`, `total_credit`, `solde_final`, `texte_ocr`, `confiance_ocr`, `statut`, `taille_octets`, `id_user`, `date_creation`) VALUES
(1, 'releve_janvier.pdf', 'PDF', 'REL-2026-001', 'BIAT', 'Sfax Centre', 'Sami Ben Ali', '01234567890', 'TN59 0100 1234 5678 9012 3456', 'TND', '2026-01-01', '2026-01-31', '2026-02-01', 1500.000, 850.000, 1200.000, 1850.000, 'Texte extrait par OCR (démo)...', 96.40, 'valide', 184320, 2, '2026-02-01 09:12:00'),
(2, 'releve_fevrier.jpg', 'JPG', 'REL-2026-002', 'BNA', 'Monastir', 'Amira Trabelsi', '03987654321', 'TN59 0300 9876 5432 1098 7654', 'TND', '2026-02-01', '2026-02-28', '2026-03-01', 2000.000, 600.000, 400.000, 1800.000, 'Texte extrait par OCR (démo)...', 91.10, 'traite', 512000, 3, '2026-03-02 14:40:00'),
(3, 'releve_mars.png', 'PNG', 'REL-2026-003', 'STB', 'Sfax Route Tunis', 'Sami Ben Ali', '01234567890', 'TN59 0100 1234 5678 9012 3456', 'TND', '2026-03-01', '2026-03-31', '2026-04-01', 1850.000, 300.000, 700.000, 2250.000, 'Texte extrait par OCR (démo)...', 88.70, 'importe', 298000, 2, '2026-04-01 08:05:00');

INSERT INTO `mouvement_releve_ocr`
(`id_mouvement`, `id_relev`, `numero_ligne`, `date_operation`, `date_valeur`, `reference_operation`, `libelle_operation`, `mode_paiement`, `montant_debit`, `montant_credit`, `solde_apres_operation`, `categorie_comptable`, `observation`) VALUES
(1, 1, 1, '2026-01-05', '2026-01-05', 'VIR-00123', 'Virement salaire', 'Virement', NULL, 1200.000, 2700.000, 'Revenu', ''),
(2, 1, 2, '2026-01-12', '2026-01-12', 'PRLV-00456', 'Prélèvement facture STEG', 'Prélèvement', 150.000, NULL, 2550.000, 'Charges', ''),
(3, 1, 3, '2026-01-20', '2026-01-21', 'CB-00789', 'Achat carte bancaire', 'Carte', 700.000, NULL, 1850.000, 'Divers', ''),
(4, 2, 1, '2026-02-03', '2026-02-03', 'VIR-00234', 'Virement reçu', 'Virement', NULL, 400.000, 2400.000, 'Revenu', ''),
(5, 2, 2, '2026-02-15', '2026-02-16', 'PRLV-00567', 'Prélèvement loyer', 'Prélèvement', 600.000, NULL, 1800.000, 'Charges', '');

INSERT INTO `notification` (`id_notification`, `id_user`, `titre`, `message`, `type`, `etat`, `date_notification`) VALUES
(1, 2, 'Import terminé', 'Votre relevé releve_janvier.pdf a été importé avec succès.', 'import', 'lue', '2026-02-01 09:13:00'),
(2, 2, 'OCR terminé', "L'analyse OCR de votre relevé est disponible.", 'ocr', 'non_lue', '2026-02-01 09:20:00'),
(3, 2, 'Relevé validé', 'Votre relevé REL-2026-001 a été validé par un administrateur.', 'admin', 'non_lue', '2026-02-03 11:00:00'),
(4, 3, 'Import terminé', 'Votre relevé releve_fevrier.jpg a été importé avec succès.', 'import', 'non_lue', '2026-03-02 14:41:00');

INSERT INTO `audit_log` (`id_log`, `id_user`, `action`, `description`, `date_action`, `adresse_ip`, `type_utilisateur`) VALUES
(1, 1, 'LOGIN', 'Connexion réussie', NOW(), '127.0.0.1', 'admin');
