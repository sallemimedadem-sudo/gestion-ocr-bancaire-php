-- =============================================================
-- sql/chatbot.sql — Table de l'historique du chatbot IA (Ollama)
-- À importer une seule fois (phpMyAdmin, ou `mysql -u root gestion_bancaire_ocr < sql/chatbot.sql`)
-- =============================================================

CREATE TABLE IF NOT EXISTS `chat_message` (
  `id_message`   INT AUTO_INCREMENT PRIMARY KEY,
  `id_user`      INT NOT NULL,
  `role`         ENUM('user','assistant') NOT NULL,
  `contenu`      TEXT NOT NULL,
  `date_message` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_chat_user_date` (`id_user`, `date_message`),
  CONSTRAINT `fk_chat_message_user`
    FOREIGN KEY (`id_user`) REFERENCES `user`(`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
