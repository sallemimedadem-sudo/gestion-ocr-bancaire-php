<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);
$id = (int)($b['id'] ?? 0);
if (!$id) json_response(['ok' => false], 400);

// Suppression logique : on garde la ligne (utile pour l'historique admin
// et le statut Lu/Non lu) mais elle disparaît de la liste du destinataire.
$stmt = db()->prepare('UPDATE notification SET is_deleted = 1 WHERE id_notification = ? AND id_user = ?');
$stmt->execute([$id, $user['id_user']]);
json_response(['ok' => true]);
