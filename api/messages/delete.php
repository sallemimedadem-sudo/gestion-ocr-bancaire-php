<?php
/**
 * api/messages/delete.php — Suppression logique d'un message (par son
 * expéditeur uniquement). Le fichier joint reste sur le disque (pas de
 * risque juridique/traçabilité) mais n'est plus visible dans le fil.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();

$b = read_json_body();
api_verify_csrf($b);
$id = (int)($b['id'] ?? 0);
if (!$id) json_response(['ok' => false, 'message' => 'Message invalide.'], 400);

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM messages WHERE id_message = ? AND deleted_at IS NULL');
$stmt->execute([$id]);
$message = $stmt->fetch();
if (!$message) json_response(['ok' => false, 'message' => 'Message introuvable.'], 404);

if ((int)$message['sender_id'] !== (int)$user['id_user']) {
    json_response(['ok' => false, 'message' => 'Vous ne pouvez supprimer que vos propres messages.'], 403);
}

$pdo->prepare('UPDATE messages SET deleted_at = NOW() WHERE id_message = ?')->execute([$id]);

$type = $user['role_nom'] === 'Administrateur' ? 'admin' : 'client';
log_action((int)$user['id_user'], 'MESSAGE_DELETE', "Suppression du message #$id (conversation #{$message['conversation_id']})", $type);

json_response(['ok' => true]);
