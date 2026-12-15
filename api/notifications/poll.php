<?php
/**
 * api/notifications/poll.php — Interrogé toutes les 30s par le navigateur
 * pour actualiser le badge de la cloche et signaler les nouvelles
 * notifications (toast + son) sans recharger la page.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();

$countStmt = db()->prepare(
    "SELECT COUNT(*) FROM notification WHERE id_user = ? AND etat = 'non_lue' AND is_deleted = 0"
);
$countStmt->execute([$user['id_user']]);
$unread = (int)$countStmt->fetchColumn();

$lastStmt = db()->prepare(
    "SELECT id_notification, titre, priorite, conversation_id, date_notification FROM notification
     WHERE id_user = ? AND is_deleted = 0
     ORDER BY id_notification DESC LIMIT 1"
);
$lastStmt->execute([$user['id_user']]);
$last = $lastStmt->fetch();

$unreadMessages = unread_messages_count((int)$user['id_user']);

json_response([
    'ok' => true,
    'unread' => $unread,
    'unread_messages' => $unreadMessages,
    'last_id' => $last ? (int)$last['id_notification'] : 0,
    'last_titre' => $last ? $last['titre'] : null,
    'last_priorite' => $last ? $last['priorite'] : null,
    'last_conversation_id' => $last && $last['conversation_id'] ? (int)$last['conversation_id'] : null,
]);
