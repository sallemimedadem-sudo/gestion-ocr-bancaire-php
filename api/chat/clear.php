<?php
/**
 * api/chat/clear.php — Vide la conversation de l'utilisateur connecté.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$stmt = db()->prepare('DELETE FROM chat_message WHERE id_user = ?');
$stmt->execute([(int)$user['id_user']]);

json_response(['ok' => true]);
