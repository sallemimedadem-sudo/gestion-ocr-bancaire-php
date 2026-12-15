<?php
/**
 * api/messages/thread.php — Détail d'une conversation : infos + tous les
 * messages, avec marquage automatique "lu" des messages reçus par
 * l'utilisateur courant (et mise à jour de la notification liée).
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();
$isAdmin = $user['role_nom'] === 'Administrateur';
$id = (int)($_GET['id'] ?? 0);
if (!$id) json_response(['ok' => false, 'message' => 'Conversation invalide.'], 400);

$pdo = db();
$stmt = $pdo->prepare(
    "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS user_nom, u.email AS user_email
     FROM conversations c JOIN user u ON u.id_user = c.id_user
     WHERE c.id_conversation = ?"
);
$stmt->execute([$id]);
$conversation = $stmt->fetch();
if (!$conversation) json_response(['ok' => false, 'message' => 'Conversation introuvable.'], 404);
if (!$isAdmin && (int)$conversation['id_user'] !== (int)$user['id_user']) {
    json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
}

$msgStmt = $pdo->prepare(
    "SELECT m.*, CONCAT(s.prenom, ' ', s.nom) AS sender_nom
     FROM messages m JOIN user s ON s.id_user = m.sender_id
     WHERE m.conversation_id = ? AND m.deleted_at IS NULL
     ORDER BY m.created_at ASC"
);
$msgStmt->execute([$id]);
$messages = $msgStmt->fetchAll();

// Marque comme lus tous les messages reçus par l'utilisateur courant dans
// cette conversation, et met à jour les notifications liées.
$upd = $pdo->prepare(
    'UPDATE messages SET is_read = 1, read_at = NOW()
     WHERE conversation_id = ? AND receiver_id = ? AND is_read = 0'
);
$upd->execute([$id, $user['id_user']]);
if ($upd->rowCount() > 0) {
    $pdo->prepare(
        "UPDATE notification SET etat = 'lue', read_at = NOW()
         WHERE conversation_id = ? AND id_user = ? AND etat = 'non_lue'"
    )->execute([$id, $user['id_user']]);

    $type = $isAdmin ? 'admin' : 'client';
    log_action((int)$user['id_user'], 'MESSAGE_READ', "Lecture des messages de la conversation #$id", $type);
}

json_response(['ok' => true, 'conversation' => $conversation, 'messages' => $messages]);
