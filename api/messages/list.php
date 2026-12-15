<?php
/**
 * api/messages/list.php — Liste des conversations de l'utilisateur courant.
 * Administrateur : toutes les conversations (+ recherche par nom/email/objet).
 * Utilisateur / Client : uniquement ses propres conversations.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();
$isAdmin = $user['role_nom'] === 'Administrateur';
$q = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT c.*, u.nom AS u_nom, u.prenom AS u_prenom, u.email AS user_email,
               CONCAT(u.prenom, ' ', u.nom) AS user_nom,
               (SELECT m.contenu FROM messages m WHERE m.conversation_id = c.id_conversation AND m.deleted_at IS NULL
                ORDER BY m.created_at DESC LIMIT 1) AS dernier_message,
               (SELECT m.created_at FROM messages m WHERE m.conversation_id = c.id_conversation AND m.deleted_at IS NULL
                ORDER BY m.created_at DESC LIMIT 1) AS dernier_message_date,
               (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id_conversation
                AND m.receiver_id = ? AND m.is_read = 0 AND m.deleted_at IS NULL) AS non_lus
        FROM conversations c
        JOIN user u ON u.id_user = c.id_user";

$params = [(int)$user['id_user']];

if (!$isAdmin) {
    $sql .= ' WHERE c.id_user = ?';
    $params[] = (int)$user['id_user'];
} elseif ($q !== '') {
    $sql .= ' WHERE (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ? OR c.objet LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql .= ' ORDER BY COALESCE((SELECT MAX(m2.created_at) FROM messages m2 WHERE m2.conversation_id = c.id_conversation), c.created_at) DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$conversations = $stmt->fetchAll();

json_response(['ok' => true, 'conversations' => $conversations]);
