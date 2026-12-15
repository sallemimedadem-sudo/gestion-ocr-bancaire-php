<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);
$id = (int)($b['id'] ?? 0);
if (!$id) json_response(['ok' => false], 400);

$stmt = db()->prepare(
    "UPDATE notification SET etat = 'lue', read_at = COALESCE(read_at, NOW())
     WHERE id_notification = ? AND id_user = ?"
);
$stmt->execute([$id, $user['id_user']]);
json_response(['ok' => true]);
