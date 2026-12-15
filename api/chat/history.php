<?php
/**
 * api/chat/history.php — Renvoie l'historique de conversation de
 * l'utilisateur connecté (affiché à l'ouverture du widget).
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();

// Ne renvoie que les 100 derniers messages (remis en ordre chronologique)
// pour éviter un payload illimité chez les utilisateurs très actifs.
$stmt = db()->prepare(
    'SELECT role, contenu, date_message FROM (
        SELECT role, contenu, date_message, id_message
        FROM chat_message WHERE id_user = ?
        ORDER BY date_message DESC, id_message DESC
        LIMIT 100
     ) AS recent
     ORDER BY date_message ASC, id_message ASC'
);
$stmt->execute([(int)$user['id_user']]);

json_response(['ok' => true, 'messages' => $stmt->fetchAll()]);
